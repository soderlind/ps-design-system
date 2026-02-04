<?php
/**
 * Plugin Name: PS Design System
 * Plugin URI: https://github.com/soderlind/ps-design-system
 * Description: Extract design tokens from WordPress themes and generate portable design systems using AI.
 * Version: 0.2.0
 * Requires at least: 6.8
 * Requires PHP: 8.3
 * Author: Per Soderlind
 * Author URI: https://soderlind.no
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ps-design-system
 * Domain Path: /languages
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'PS_DS_VERSION', '0.2.0' );
define( 'PS_DS_PLUGIN_FILE', __FILE__ );
define( 'PS_DS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PS_DS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PS_DS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load Composer autoloader.
 */
if ( file_exists( PS_DS_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	require_once PS_DS_PLUGIN_DIR . 'vendor/autoload.php';
} else {
	add_action(
		'admin_notices',
		function (): void {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'PS Design System requires Composer dependencies. Please run: composer install', 'ps-design-system' );
			echo '</p></div>';
		}
	);
	return;
}

/**
 * Initialize Action Scheduler if not already loaded.
 */
function init_action_scheduler(): void {
	$action_scheduler_path = PS_DS_PLUGIN_DIR . 'vendor/woocommerce/action-scheduler/action-scheduler.php';
	if ( file_exists( $action_scheduler_path ) && ! class_exists( 'ActionScheduler' ) ) {
		require_once $action_scheduler_path;
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init_action_scheduler', 1 );

/**
 * Plugin activation hook.
 */
function activate(): void {
	// Create custom database tables.
	Database::create_tables();

	// Create upload directory.
	$upload_dir = wp_upload_dir();
	$ds_dir     = $upload_dir[ 'basedir' ] . '/ps-design-system';
	if ( ! file_exists( $ds_dir ) ) {
		wp_mkdir_p( $ds_dir );
	}

	// Flush rewrite rules.
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );

/**
 * Plugin deactivation hook.
 */
function deactivate(): void {
	// Unschedule all plugin actions.
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'ps_ds_extract_chunk' );
		as_unschedule_all_actions( 'ps_ds_normalize' );
		as_unschedule_all_actions( 'ps_ds_synthesize' );
	}

	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate' );

/**
 * Initialize the plugin.
 */
function init(): void {
	// Check capabilities.
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Load text domain.
	load_plugin_textdomain( 'ps-design-system', false, dirname( PS_DS_PLUGIN_BASENAME ) . '/languages' );

	// Initialize components.
	Settings::get_instance();
	Job_Manager::get_instance();
	Admin::get_instance();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init', 10 );

/**
 * Register Action Scheduler hooks.
 */
function register_scheduled_actions(): void {
	add_action( 'ps_ds_extract_chunk', array( Extractor::class, 'process_chunk' ), 10, 2 );
	add_action( 'ps_ds_normalize', array( Normalizer::class, 'process' ), 10, 1 );
	add_action( 'ps_ds_synthesize', array( LLM_Client::class, 'process' ), 10, 1 );
}
add_action( 'init', __NAMESPACE__ . '\\register_scheduled_actions' );
