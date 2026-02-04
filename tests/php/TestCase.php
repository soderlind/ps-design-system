<?php
/**
 * Base test case with Brain Monkey setup.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base test case class.
 */
abstract class TestCase extends PHPUnitTestCase {

	use MockeryPHPUnitIntegration;

	/**
	 * Set up Brain Monkey before each test.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		// Mock common WordPress functions.
		$this->mockWordPressFunctions();
	}

	/**
	 * Tear down Brain Monkey after each test.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Mock common WordPress functions.
	 */
	protected function mockWordPressFunctions(): void {
		// Sanitization functions.
		Functions\stubs( [
			'sanitize_text_field' => fn( $str ) => trim( strip_tags( $str ) ),
			'esc_html'            => fn( $str ) => htmlspecialchars( $str, ENT_QUOTES, 'UTF-8' ),
			'esc_attr'            => fn( $str ) => htmlspecialchars( $str, ENT_QUOTES, 'UTF-8' ),
			'esc_url'             => fn( $str ) => filter_var( $str, FILTER_SANITIZE_URL ),
			'esc_url_raw'         => fn( $str ) => filter_var( $str, FILTER_SANITIZE_URL ),
			'wp_kses_post'        => fn( $str ) => $str,
			'absint'              => fn( $val ) => abs( (int) $val ),
		] );

		// Translation functions (passthrough).
		Functions\stubs( [
			'__'         => fn( $text, $domain = 'default' ) => $text,
			'_e'         => fn( $text, $domain = 'default' ) => print $text,
			'esc_html__' => fn( $text, $domain = 'default' ) => htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ),
			'esc_attr__' => fn( $text, $domain = 'default' ) => htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ),
			'esc_html_e' => fn( $text, $domain = 'default' ) => print htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ),
		] );

		// Option functions.
		Functions\stubs( [
			'get_option'    => fn( $key, $default = false ) => $default,
			'update_option' => fn( $key, $value ) => true,
			'delete_option' => fn( $key ) => true,
		] );

		// Transient functions.
		Functions\stubs( [
			'get_transient'    => fn( $key ) => false,
			'set_transient'    => fn( $key, $value, $expiration = 0 ) => true,
			'delete_transient' => fn( $key ) => true,
		] );

		// Path/URL functions.
		Functions\stubs( [
			'plugin_dir_path' => fn( $file ) => dirname( $file ) . '/',
			'plugin_dir_url'  => fn( $file ) => 'https://example.com/wp-content/plugins/' . basename( dirname( $file ) ) . '/',
			'plugin_basename' => fn( $file ) => basename( dirname( $file ) ) . '/' . basename( $file ),
		] );

		// Nonce functions.
		Functions\stubs( [
			'wp_create_nonce'    => fn( $action ) => 'nonce_' . $action,
			'wp_verify_nonce'    => fn( $nonce, $action ) => str_starts_with( $nonce, 'nonce_' ) ? 1 : false,
			'check_ajax_referer' => fn( $action, $query_arg = false, $stop = true ) => true,
		] );

		// Capability functions.
		Functions\stubs( [
			'current_user_can' => fn( $capability ) => true,
		] );

		// Time functions.
		Functions\stubs( [
			'current_time' => fn( $type = 'mysql' ) => $type === 'mysql' ? date( 'Y-m-d H:i:s' ) : time(),
		] );

		// Upload directory.
		Functions\stubs( [
			'wp_upload_dir' => fn() => [
				'path'    => sys_get_temp_dir() . '/uploads',
				'url'     => 'https://example.com/wp-content/uploads',
				'subdir'  => '',
				'basedir' => sys_get_temp_dir() . '/uploads',
				'baseurl' => 'https://example.com/wp-content/uploads',
				'error'   => false,
			],
			'wp_mkdir_p'    => fn( $path ) => @mkdir( $path, 0755, true ) || is_dir( $path ),
		] );

		// JSON functions.
		Functions\stubs( [
			'wp_json_encode' => fn( $data, $flags = 0 ) => json_encode( $data, $flags ),
		] );

		// Array/Utility functions.
		Functions\stubs( [
			'wp_parse_args' => fn( $args, $defaults = [] ) => array_merge( $defaults, (array) $args ),
			'wp_list_pluck' => fn( $list, $field, $index_key = null ) => array_column( $list, $field, $index_key ),
		] );

		// Define ABSPATH if not defined.
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', sys_get_temp_dir() . '/wordpress/' );
		}
	}

	/**
	 * Mock the global $wpdb object.
	 *
	 * @return \Mockery\MockInterface
	 */
	protected function mockWpdb(): \Mockery\MockInterface {
		global $wpdb;

		$wpdb            = \Mockery::mock( 'wpdb' );
		$wpdb->prefix    = 'wp_';
		$wpdb->insert_id = 1;

		return $wpdb;
	}
}
