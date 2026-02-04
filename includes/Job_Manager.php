<?php
/**
 * Job manager for Action Scheduler integration.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

use Soderlind\DesignSystem\Enums\JobStatus;
use Soderlind\DesignSystem\Enums\Scope;
use Soderlind\DesignSystem\Enums\Provider;

/**
 * Manages extraction and synthesis jobs using Action Scheduler.
 */
final class Job_Manager {

	/**
	 * Singleton instance.
	 */
	private static ?self $instance = null;

	/**
	 * Files per extraction chunk.
	 */
	private const int FILES_PER_CHUNK = 5;

	/**
	 * Job statuses - kept for backward compatibility.
	 *
	 * @deprecated Use JobStatus enum instead.
	 */
	public const string STATUS_PENDING      = 'pending';
	public const string STATUS_EXTRACTING   = 'extracting';
	public const string STATUS_NORMALIZING  = 'normalizing';
	public const string STATUS_SYNTHESIZING = 'synthesizing';
	public const string STATUS_COMPLETE     = 'complete';
	public const string STATUS_FAILED       = 'failed';

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Check for table upgrades.
		add_action( 'admin_init', array( Database::class, 'maybe_upgrade' ) );
	}

	/**
	 * Create a new extraction job.
	 *
	 * @param string $theme_slug       Theme directory name.
	 * @param string $scope            Extraction scope.
	 * @param string $provider         LLM provider.
	 * @param bool   $include_styleguide Whether to generate styleguide.
	 * @return int|false Job ID or false on failure.
	 */
	public function create_job(
		string $theme_slug,
		string $scope = 'tokens-components',
		string $provider = 'openai',
		bool $include_styleguide = false
	): int|false {
		global $wpdb;

		$result = $wpdb->insert(
			Database::jobs_table(),
			array(
				'theme_slug'         => sanitize_text_field( $theme_slug ),
				'scope'              => sanitize_text_field( $scope ),
				'provider'           => sanitize_text_field( $provider ),
				'status'             => self::STATUS_PENDING,
				'include_styleguide' => $include_styleguide ? 1 : 0,
				'created_at'         => current_time( 'mysql' ),
				'updated_at'         => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		if ( false === $result ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Start extraction job (schedule first chunk).
	 *
	 * @param int $job_id Job ID.
	 * @return bool Success.
	 */
	public function start_extraction( int $job_id ): bool {
		$job = $this->get_job( $job_id );
		if ( ! $job ) {
			return false;
		}

		// Initialize extractor to build manifest.
		$extractor = new Extractor( $job_id, $job->theme_slug, $job->scope );
		$manifest  = $extractor->build_manifest();

		if ( empty( $manifest[ 'chunks' ] ) ) {
			$this->update_job_status( $job_id, self::STATUS_FAILED, 'No files found to extract.' );
			return false;
		}

		// Update job with chunk count.
		$this->update_job_meta( $job_id, $manifest );
		$this->update_job_chunks( $job_id, count( $manifest[ 'chunks' ] ), 0 );
		$this->update_job_status( $job_id, self::STATUS_EXTRACTING );

		// Schedule first chunk.
		as_enqueue_async_action(
			'ps_ds_extract_chunk',
			array( $job_id, 0 ),
			'ps-design-system'
		);

		return true;
	}

	/**
	 * Schedule the next chunk or normalization.
	 *
	 * @param int $job_id     Job ID.
	 * @param int $chunk_index Current chunk index.
	 */
	public function schedule_next_chunk( int $job_id, int $chunk_index ): void {
		$job = $this->get_job( $job_id );
		if ( ! $job ) {
			return;
		}

		$completed    = $chunk_index + 1;
		$total_chunks = (int) $job->total_chunks;
		$this->update_job_chunks( $job_id, $total_chunks, $completed );

		if ( $completed >= $total_chunks ) {
			// All chunks done, schedule normalization.
			$this->update_job_status( $job_id, self::STATUS_NORMALIZING );
			as_enqueue_async_action(
				'ps_ds_normalize',
				array( $job_id ),
				'ps-design-system'
			);
		} else {
			// Schedule next chunk.
			as_enqueue_async_action(
				'ps_ds_extract_chunk',
				array( $job_id, $completed ),
				'ps-design-system'
			);
		}
	}

	/**
	 * Schedule synthesis after normalization.
	 *
	 * @param int $job_id Job ID.
	 */
	public function schedule_synthesis( int $job_id ): void {
		$this->update_job_status( $job_id, self::STATUS_SYNTHESIZING );
		as_enqueue_async_action(
			'ps_ds_synthesize',
			array( $job_id ),
			'ps-design-system'
		);
	}

	/**
	 * Mark job as complete.
	 *
	 * @param int $job_id Job ID.
	 */
	public function complete_job( int $job_id ): void {
		global $wpdb;

		$wpdb->update(
			Database::jobs_table(),
			array(
				'status'       => self::STATUS_COMPLETE,
				'completed_at' => current_time( 'mysql' ),
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Mark job as failed.
	 *
	 * @param int    $job_id Job ID.
	 * @param string $error  Error message.
	 */
	public function fail_job( int $job_id, string $error ): void {
		global $wpdb;

		$wpdb->update(
			Database::jobs_table(),
			array(
				'status'        => self::STATUS_FAILED,
				'error_message' => sanitize_text_field( $error ),
				'completed_at'  => current_time( 'mysql' ),
				'updated_at'    => current_time( 'mysql' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Get a job by ID.
	 *
	 * @param int $job_id Job ID.
	 * @return object|null Job row or null.
	 */
	public function get_job( int $job_id ): ?object {
		global $wpdb;

		$job = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE id = %d",
				Database::jobs_table(),
				$job_id
			)
		);

		return $job ?: null;
	}

	/**
	 * Get jobs with optional filters.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<object>
	 */
	public function get_jobs( array $args = array() ): array {
		global $wpdb;

		$defaults = array(
			'status'   => null,
			'theme'    => null,
			'limit'    => 20,
			'offset'   => 0,
			'order_by' => 'created_at',
			'order'    => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		$where_clauses = array();
		$where_values  = array();

		if ( $args[ 'status' ] ) {
			$where_clauses[] = 'status = %s';
			$where_values[]  = $args[ 'status' ];
		}

		if ( $args[ 'theme' ] ) {
			$where_clauses[] = 'theme_slug = %s';
			$where_values[]  = $args[ 'theme' ];
		}

		$where_sql = '';
		if ( ! empty( $where_clauses ) ) {
			$where_sql = 'WHERE ' . implode( ' AND ', $where_clauses );
		}

		$order_by = in_array( $args[ 'order_by' ], array( 'created_at', 'updated_at', 'status' ), true )
			? $args[ 'order_by' ]
			: 'created_at';

		$order = 'DESC' === strtoupper( $args[ 'order' ] ) ? 'DESC' : 'ASC';

		$query = "SELECT * FROM %i {$where_sql} ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";

		$query_args = array_merge(
			array( Database::jobs_table() ),
			$where_values,
			array( absint( $args[ 'limit' ] ), absint( $args[ 'offset' ] ) )
		);

		return $wpdb->get_results(
			$wpdb->prepare( $query, ...$query_args )
		);
	}

	/**
	 * Update job status.
	 *
	 * @param int    $job_id Job ID.
	 * @param string $status New status.
	 * @param string $error  Optional error message for failed status.
	 */
	public function update_job_status( int $job_id, string $status, string $error = '' ): void {
		global $wpdb;

		$data = array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		);

		if ( ! empty( $error ) ) {
			$data[ 'error_message' ] = sanitize_text_field( $error );
		}

		$wpdb->update(
			Database::jobs_table(),
			$data,
			array( 'id' => $job_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Update job chunk progress.
	 *
	 * @param int $job_id           Job ID.
	 * @param int $total_chunks     Total chunks.
	 * @param int $completed_chunks Completed chunks.
	 */
	public function update_job_chunks( int $job_id, int $total_chunks, int $completed_chunks ): void {
		global $wpdb;

		$wpdb->update(
			Database::jobs_table(),
			array(
				'total_chunks'     => $total_chunks,
				'completed_chunks' => $completed_chunks,
				'updated_at'       => current_time( 'mysql' ),
			),
			array( 'id' => $job_id ),
			array( '%d', '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Update job meta (manifest, intermediate results).
	 *
	 * @param int                  $job_id Job ID.
	 * @param array<string, mixed> $meta   Meta data.
	 */
	public function update_job_meta( int $job_id, array $meta ): void {
		global $wpdb;

		$wpdb->update(
			Database::jobs_table(),
			array(
				'job_meta'   => wp_json_encode( $meta ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Get job meta.
	 *
	 * @param int $job_id Job ID.
	 * @return array<string, mixed>
	 */
	public function get_job_meta( int $job_id ): array {
		$job = $this->get_job( $job_id );
		if ( ! $job || empty( $job->job_meta ) ) {
			return array();
		}

		$meta = json_decode( $job->job_meta, true );
		return is_array( $meta ) ? $meta : array();
	}

	/**
	 * Save output file reference.
	 *
	 * @param int    $job_id    Job ID.
	 * @param string $file_type File type (extraction, design-system, tokens, styleguide).
	 * @param string $file_path Absolute file path.
	 * @return bool Success.
	 */
	public function save_output( int $job_id, string $file_type, string $file_path ): bool {
		global $wpdb;

		$file_hash = '';
		if ( file_exists( $file_path ) ) {
			$file_hash = hash_file( 'sha256', $file_path );
		}

		$result = $wpdb->insert(
			Database::outputs_table(),
			array(
				'job_id'     => $job_id,
				'file_type'  => sanitize_text_field( $file_type ),
				'file_path'  => sanitize_text_field( $file_path ),
				'file_hash'  => $file_hash,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);

		return false !== $result;
	}

	/**
	 * Get outputs for a job.
	 *
	 * @param int $job_id Job ID.
	 * @return array<object>
	 */
	public function get_outputs( int $job_id ): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE job_id = %d ORDER BY created_at ASC",
				Database::outputs_table(),
				$job_id
			)
		);
	}

	/**
	 * Get output directory for a job.
	 *
	 * @param int $job_id Job ID.
	 * @return string Absolute path to output directory.
	 */
	public function get_output_dir( int $job_id ): string {
		$upload_dir = wp_upload_dir();
		return $upload_dir[ 'basedir' ] . '/ps-design-system/' . $job_id;
	}

	/**
	 * Ensure output directory exists.
	 *
	 * @param int $job_id Job ID.
	 * @return string Path to output directory.
	 */
	public function ensure_output_dir( int $job_id ): string {
		$dir = $this->get_output_dir( $job_id );
		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		return $dir;
	}

	/**
	 * Delete a job and its outputs.
	 *
	 * @param int $job_id Job ID.
	 * @return bool Success.
	 */
	public function delete_job( int $job_id ): bool {
		global $wpdb;

		// Delete output files.
		$output_dir = $this->get_output_dir( $job_id );
		if ( is_dir( $output_dir ) ) {
			$this->delete_directory( $output_dir );
		}

		// Delete from database (outputs cascade deleted via FK).
		$result = $wpdb->delete(
			Database::jobs_table(),
			array( 'id' => $job_id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Recursively delete a directory.
	 *
	 * @param string $dir Directory path.
	 */
	private function delete_directory( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$files = array_diff( scandir( $dir ), array( '.', '..' ) );
		foreach ( $files as $file ) {
			$path = $dir . '/' . $file;
			is_dir( $path ) ? $this->delete_directory( $path ) : unlink( $path );
		}
		rmdir( $dir );
	}
}
