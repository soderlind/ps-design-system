<?php
/**
 * Admin UI for the Design System plugin.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

use Soderlind\DesignSystem\Enums\Provider;
use Soderlind\DesignSystem\Enums\Scope;

/**
 * Handles admin interface and AJAX endpoints.
 */
class Admin {

	/**
	 * Singleton instance.
	 */
	private static ?Admin $instance = null;

	/**
	 * Menu slug.
	 */
	private const MENU_SLUG = 'ps-design-system';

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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_ps_ds_start_job', array( $this, 'ajax_start_job' ) );
		add_action( 'wp_ajax_ps_ds_job_status', array( $this, 'ajax_job_status' ) );
		add_action( 'wp_ajax_ps_ds_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_ps_ds_delete_job', array( $this, 'ajax_delete_job' ) );
		add_action( 'wp_ajax_ps_ds_download_file', array( $this, 'ajax_download_file' ) );
	}

	/**
	 * Register admin menu.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'Design System', 'ps-design-system' ),
			__( 'Design System', 'ps-design-system' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_generate_page' ),
			'dashicons-art',
			80
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Generate', 'ps-design-system' ),
			__( 'Generate', 'ps-design-system' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_generate_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'History', 'ps-design-system' ),
			__( 'History', 'ps-design-system' ),
			'manage_options',
			self::MENU_SLUG . '-history',
			array( $this, 'render_history_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'ps-design-system' ),
			__( 'Settings', 'ps-design-system' ),
			'manage_options',
			self::MENU_SLUG . '-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( string $hook ): void {
		// Only load on our pages.
		if ( ! str_contains( $hook, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'ps-design-system-admin',
			PS_DS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			PS_DS_VERSION
		);

		wp_enqueue_script(
			'ps-design-system-admin',
			PS_DS_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			PS_DS_VERSION,
			true
		);

		wp_localize_script(
			'ps-design-system-admin',
			'psDesignSystem',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ps_ds_nonce' ),
				'i18n'    => array(
					'starting'           => __( 'Starting...', 'ps-design-system' ),
					'generate'           => __( 'Generate Design System', 'ps-design-system' ),
					'selectTheme'        => __( 'Please select a theme.', 'ps-design-system' ),
					'selectProvider'     => __( 'Please select a provider.', 'ps-design-system' ),
					'unknownError'       => __( 'An unknown error occurred.', 'ps-design-system' ),
					'networkError'       => __( 'Network error. Please try again.', 'ps-design-system' ),
					'jobFailed'          => __( 'Job failed.', 'ps-design-system' ),
					'statusPending'      => __( 'Pending...', 'ps-design-system' ),
					'statusExtracting'   => __( 'Extracting tokens...', 'ps-design-system' ),
					'statusNormalizing'  => __( 'Normalizing...', 'ps-design-system' ),
					'statusSynthesizing' => __( 'AI Synthesis...', 'ps-design-system' ),
					'statusComplete'     => __( 'Complete!', 'ps-design-system' ),
					'chunkProgress'      => __( 'Chunk %1$d of %2$d', 'ps-design-system' ),
					'aiProcessing'       => __( 'Processing with AI...', 'ps-design-system' ),
					'downloadTokens'     => __( 'Tokens', 'ps-design-system' ),
					'downloadFull'       => __( 'Design System', 'ps-design-system' ),
					'downloadStyleguide' => __( 'Styleguide', 'ps-design-system' ),
					'downloadExtraction' => __( 'Extraction', 'ps-design-system' ),
					'downloadFigma'      => __( 'Figma Tokens', 'ps-design-system' ),
					'downloadError'      => __( 'Download failed.', 'ps-design-system' ),
					'confirmDelete'      => __( 'Are you sure you want to delete this job?', 'ps-design-system' ),
					'deleteError'        => __( 'Failed to delete job.', 'ps-design-system' ),
					'settingsSaved'      => __( 'Settings saved.', 'ps-design-system' ),
					'saveError'          => __( 'Failed to save settings.', 'ps-design-system' ),
					'configured'         => __( 'Configured', 'ps-design-system' ),
				),
			)
		);
	}

	/**
	 * Render generate page.
	 */
	public function render_generate_page(): void {
		$settings  = Settings::get_instance();
		$themes    = $this->get_available_themes();
		$providers = $settings->get_available_providers();
		$defaults  = $settings->get_general_settings();

		include PS_DS_PLUGIN_DIR . 'templates/admin-generate.php';
	}

	/**
	 * Render history page.
	 */
	public function render_history_page(): void {
		$job_manager    = Job_Manager::get_instance();
		$jobs           = $job_manager->get_jobs( array( 'limit' => 50 ) );
		$outputs_by_job = array();

		foreach ( $jobs as $job ) {
			$outputs = $job_manager->get_outputs( (int) $job->id );
			foreach ( $outputs as $output ) {
				$outputs_by_job[ $job->id ][ $output->file_type ] = true;
			}
		}

		include PS_DS_PLUGIN_DIR . 'templates/admin-history.php';
	}

	/**
	 * Render settings page.
	 */
	public function render_settings_page(): void {
		$settings_instance = Settings::get_instance();
		$providers         = $settings_instance->get_available_providers();
		$defaults          = $settings_instance->get_general_settings();
		$settings          = $settings_instance->get_all_settings();

		include PS_DS_PLUGIN_DIR . 'templates/admin-settings.php';
	}

	/**
	 * Get available themes.
	 *
	 * @return array<string, array{name: string, version: string, is_block_theme: bool}>
	 */
	private function get_available_themes(): array {
		$themes     = wp_get_themes();
		$theme_list = array();

		foreach ( $themes as $slug => $theme ) {
			$theme_list[ $slug ] = array(
				'name'           => $theme->get( 'Name' ),
				'version'        => $theme->get( 'Version' ),
				'is_block_theme' => $theme->is_block_theme(),
				'is_child'       => (bool) $theme->parent(),
			);
		}

		return $theme_list;
	}

	/**
	 * AJAX: Start a new job.
	 */
	public function ajax_start_job(): void {
		check_ajax_referer( 'ps_ds_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$theme_slug         = sanitize_text_field( wp_unslash( $_POST[ 'theme' ] ?? '' ) );
		$scope              = sanitize_text_field( wp_unslash( $_POST[ 'scope' ] ?? 'tokens-components' ) );
		$provider           = sanitize_text_field( wp_unslash( $_POST[ 'provider' ] ?? 'openai' ) );
		$include_styleguide = ! empty( $_POST[ 'include_styleguide' ] );

		if ( empty( $theme_slug ) ) {
			wp_send_json_error( array( 'message' => 'Theme is required.' ), 400 );
		}

		// Check theme exists.
		$theme = wp_get_theme( $theme_slug );
		if ( ! $theme->exists() ) {
			wp_send_json_error( array( 'message' => 'Theme not found.' ), 404 );
		}

		// Validate scope and provider against enums.
		if ( ! Scope::tryFrom( $scope ) ) {
			wp_send_json_error( array( 'message' => 'Invalid scope.' ), 400 );
		}

		if ( ! Provider::tryFrom( $provider ) ) {
			wp_send_json_error( array( 'message' => 'Invalid provider.' ), 400 );
		}

		// Check provider is configured.
		$settings  = Settings::get_instance();
		$providers = $settings->get_available_providers();

		if ( ! isset( $providers[ $provider ] ) || ! $providers[ $provider ][ 'configured' ] ) {
			wp_send_json_error(
				array( 'message' => 'Selected provider is not configured. Please add API keys in Settings.' ),
				400
			);
		}

		// Create job.
		$job_manager = Job_Manager::get_instance();
		$job_id      = $job_manager->create_job( $theme_slug, $scope, $provider, $include_styleguide );

		if ( ! $job_id ) {
			wp_send_json_error( array( 'message' => 'Failed to create job.' ), 500 );
		}

		// Start extraction.
		$started = $job_manager->start_extraction( $job_id );

		if ( ! $started ) {
			wp_send_json_error( array( 'message' => 'Failed to start extraction.' ), 500 );
		}

		wp_send_json_success(
			array(
				'job_id'  => $job_id,
				'message' => 'Job started successfully.',
			)
		);
	}

	/**
	 * AJAX: Get job status.
	 */
	public function ajax_job_status(): void {
		check_ajax_referer( 'ps_ds_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$job_id = absint( $_POST[ 'job_id' ] ?? 0 );

		if ( ! $job_id ) {
			wp_send_json_error( array( 'message' => 'Job ID is required.' ), 400 );
		}

		$job_manager = Job_Manager::get_instance();
		$job         = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			wp_send_json_error( array( 'message' => 'Job not found.' ), 404 );
		}

		$progress = 0;
		if ( $job->total_chunks > 0 ) {
			$extraction_progress = ( $job->completed_chunks / $job->total_chunks ) * 50;
			$progress            = match ( $job->status ) {
				Job_Manager::STATUS_PENDING      => 0,
				Job_Manager::STATUS_EXTRACTING   => $extraction_progress,
				Job_Manager::STATUS_NORMALIZING  => 60,
				Job_Manager::STATUS_SYNTHESIZING => 80,
				Job_Manager::STATUS_COMPLETE     => 100,
				Job_Manager::STATUS_FAILED       => 0,
				default                          => 0,
			};
		}

		$outputs = array();
		if ( Job_Manager::STATUS_COMPLETE === $job->status ) {
			$output_records = $job_manager->get_outputs( $job_id );
			foreach ( $output_records as $output ) {
				$outputs[] = array(
					'type' => $output->file_type,
					'url'  => admin_url( 'admin-ajax.php?action=ps_ds_download_file&job_id=' . $job_id . '&type=' . $output->file_type . '&nonce=' . wp_create_nonce( 'ps_ds_nonce' ) ),
				);
			}
		}

		wp_send_json_success(
			array(
				'job_id'           => $job_id,
				'status'           => $job->status,
				'progress'         => round( $progress ),
				'completed_chunks' => $job->completed_chunks,
				'total_chunks'     => $job->total_chunks,
				'current_chunk'    => min( $job->completed_chunks + 1, max( 1, $job->total_chunks ) ),
				'error'            => $job->error_message,
				'outputs'          => $outputs,
			)
		);
	}

	/**
	 * AJAX: Save settings.
	 */
	public function ajax_save_settings(): void {
		check_ajax_referer( 'ps_ds_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$settings = Settings::get_instance();

		// Save API keys if provided.
		$api_keys = array( 'openai', 'azure_openai', 'anthropic' );
		foreach ( $api_keys as $provider ) {
			$key_field = $provider . '_key';
			if ( isset( $_POST[ $key_field ] ) ) {
				$key = sanitize_text_field( wp_unslash( $_POST[ $key_field ] ) );
				// Only save if not empty (don't clear existing keys on empty input).
				if ( ! empty( $key ) ) {
					$settings->save_api_key( $provider, $key );
				}
			}
		}

		// Save general settings.
		// Note: Template uses shorter field names, we map them to internal storage names.
		$general = array(
			'default_provider'        => sanitize_text_field( wp_unslash( $_POST[ 'default_provider' ] ?? 'openai' ) ),
			'default_scope'           => sanitize_text_field( wp_unslash( $_POST[ 'default_scope' ] ?? 'tokens-components' ) ),
			'include_styleguide'      => ! empty( $_POST[ 'include_styleguide' ] ),
			'azure_openai_endpoint'   => esc_url_raw( wp_unslash( $_POST[ 'azure_endpoint' ] ?? '' ) ),
			'azure_openai_deployment' => sanitize_text_field( wp_unslash( $_POST[ 'azure_deployment' ] ?? '' ) ),
			'azure_api_version'       => sanitize_text_field( wp_unslash( $_POST[ 'azure_api_version' ] ?? '2024-10-21' ) ),
		);

		update_option( 'ps_ds_general_settings', $general );

		// Return provider configuration status for UI updates.
		$providers_status = array(
			'openai'       => $settings->has_api_key( 'openai' ),
			'azure_openai' => $settings->has_api_key( 'azure_openai' ),
			'anthropic'    => $settings->has_api_key( 'anthropic' ),
		);

		wp_send_json_success( array(
			'message'   => 'Settings saved successfully.',
			'providers' => $providers_status,
		) );
	}

	/**
	 * AJAX: Delete a job.
	 */
	public function ajax_delete_job(): void {
		check_ajax_referer( 'ps_ds_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		$job_id = absint( $_POST[ 'job_id' ] ?? 0 );

		if ( ! $job_id ) {
			wp_send_json_error( array( 'message' => 'Job ID is required.' ), 400 );
		}

		$job_manager = Job_Manager::get_instance();
		$deleted     = $job_manager->delete_job( $job_id );

		if ( ! $deleted ) {
			wp_send_json_error( array( 'message' => 'Failed to delete job.' ), 500 );
		}

		wp_send_json_success( array( 'message' => 'Job deleted successfully.' ) );
	}

	/**
	 * AJAX: Download output file.
	 */
	public function ajax_download_file(): void {
		// Verify nonce from query string.
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET[ 'nonce' ] ?? '' ) ), 'ps_ds_nonce' ) ) {
			wp_die( 'Invalid nonce.' );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		$job_id = absint( $_GET[ 'job_id' ] ?? 0 );
		$type   = sanitize_text_field( wp_unslash( $_GET[ 'type' ] ?? '' ) );

		if ( ! $job_id || ! $type ) {
			wp_die( 'Missing parameters.' );
		}

		$job_manager = Job_Manager::get_instance();
		$outputs     = $job_manager->get_outputs( $job_id );

		foreach ( $outputs as $output ) {
			if ( $output->file_type === $type && file_exists( $output->file_path ) ) {
				$filename = basename( $output->file_path );
				$content  = file_get_contents( $output->file_path );

				// Determine content type.
				$content_type = match ( pathinfo( $filename, PATHINFO_EXTENSION ) ) {
					'json'  => 'application/json',
					'html'  => 'text/html',
					'md'    => 'text/markdown',
					default => 'text/plain',
				};

				header( 'Content-Type: ' . $content_type );
				header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
				header( 'Content-Length: ' . strlen( $content ) );

				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $content;
				exit;
			}
		}

		wp_die( 'File not found.' );
	}
}
