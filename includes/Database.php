<?php
/**
 * Database table management.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

/**
 * Handles database table creation and management.
 */
class Database {

	/**
	 * Database version for migrations.
	 */
	private const DB_VERSION = '1.0.0';

	/**
	 * Option key for tracking database version.
	 */
	private const DB_VERSION_OPTION = 'ps_ds_db_version';

	/**
	 * Create custom database tables.
	 */
	public static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$jobs_table      = $wpdb->prefix . 'ps_ds_jobs';
		$outputs_table   = $wpdb->prefix . 'ps_ds_outputs';

		$sql = "CREATE TABLE {$jobs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			theme_slug varchar(200) NOT NULL,
			scope varchar(50) NOT NULL DEFAULT 'tokens-only',
			provider varchar(50) NOT NULL DEFAULT 'openai',
			status varchar(50) NOT NULL DEFAULT 'pending',
			total_chunks int(11) NOT NULL DEFAULT 0,
			completed_chunks int(11) NOT NULL DEFAULT 0,
			include_styleguide tinyint(1) NOT NULL DEFAULT 0,
			job_meta longtext,
			error_message text,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			completed_at datetime DEFAULT NULL,
			PRIMARY KEY (id),
			KEY theme_slug (theme_slug),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};

		CREATE TABLE {$outputs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			job_id bigint(20) unsigned NOT NULL,
			file_type varchar(50) NOT NULL,
			file_path varchar(500) NOT NULL,
			file_hash varchar(64) DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY job_id (job_id),
			KEY file_type (file_type),
			CONSTRAINT fk_job_id FOREIGN KEY (job_id) REFERENCES {$jobs_table}(id) ON DELETE CASCADE
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Check if tables need to be upgraded.
	 */
	public static function maybe_upgrade(): void {
		$installed_version = get_option( self::DB_VERSION_OPTION, '0' );

		if ( version_compare( $installed_version, self::DB_VERSION, '<' ) ) {
			self::create_tables();
		}
	}

	/**
	 * Get the jobs table name.
	 */
	public static function jobs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'ps_ds_jobs';
	}

	/**
	 * Get the outputs table name.
	 */
	public static function outputs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'ps_ds_outputs';
	}

	/**
	 * Drop all plugin tables (for uninstall).
	 */
	public static function drop_tables(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ps_ds_outputs" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ps_ds_jobs" );

		delete_option( self::DB_VERSION_OPTION );
	}
}
