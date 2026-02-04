<?php
/**
 * Uninstall script for PS Design System.
 *
 * Runs when the plugin is deleted via WordPress admin.
 * Removes all plugin data including database tables, options, and uploaded files.
 *
 * @package Soderlind\DesignSystem
 */

// Prevent direct access.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Load autoloader for Database class.
$autoloader = __DIR__ . '/vendor/autoload.php';
if ( file_exists( $autoloader ) ) {
	require_once $autoloader;
}

// Drop custom database tables.
if ( class_exists( 'Soderlind\DesignSystem\Database' ) ) {
	Soderlind\DesignSystem\Database::drop_tables();
}

// Delete plugin options.
delete_option( 'ps_ds_settings' );
delete_option( 'ps_ds_general_settings' );
delete_option( 'ps_ds_db_version' );

// Delete transients (if any).
delete_transient( 'ps_ds_cache' );

// Remove uploaded files.
$upload_dir = wp_upload_dir();
$ds_dir     = $upload_dir[ 'basedir' ] . '/ps-design-system';

if ( is_dir( $ds_dir ) ) {
	// Recursively delete directory contents.
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $ds_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $files as $file ) {
		if ( $file->isDir() ) {
			rmdir( $file->getRealPath() );
		} else {
			unlink( $file->getRealPath() );
		}
	}

	rmdir( $ds_dir );
}

// Clear Action Scheduler actions (if available).
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'ps_ds_extract_chunk' );
	as_unschedule_all_actions( 'ps_ds_normalize' );
	as_unschedule_all_actions( 'ps_ds_synthesize' );
}
