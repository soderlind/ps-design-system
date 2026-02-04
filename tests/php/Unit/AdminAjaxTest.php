<?php
/**
 * Admin AJAX Handler Tests
 *
 * Tests that AJAX handler field names match what the frontend sends.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

namespace Tests\php\Unit;

use Soderlind\DesignSystem\Admin;
use Brain\Monkey\Functions;

// Define plugin directory for tests if not already defined.
$plugin_dir = dirname( __DIR__, 3 ) . '/';

beforeEach( function () use ($plugin_dir): void {
	$this->pluginDir = $plugin_dir;

	// Reset singleton.
	$reflection = new \ReflectionClass( Admin::class);
	$instance   = $reflection->getProperty( 'instance' );
	$instance->setAccessible( true );
	$instance->setValue( null, null );
} );

describe( 'Admin AJAX Handlers', function (): void {

	describe( 'ajax_save_settings', function (): void {

		it( 'expects correct field names from frontend', function (): void {
			// These are the field names the frontend sends (from admin-settings.php template)
			$frontend_fields = [
				'action'             => 'ps_ds_save_settings',
				'nonce'              => 'test_nonce',
				'default_provider'   => 'openai',
				'default_scope'      => 'tokens-components',
				'include_styleguide' => '1',
				'azure_endpoint'     => 'https://example.openai.azure.com',
				'azure_deployment'   => 'gpt-4',
				'azure_api_version'  => '2024-10-21',
				'openai_key'         => 'sk-test',
				'azure_openai_key'   => 'azure-test',
				'anthropic_key'      => 'anthropic-test',
			];

			// Read the Admin class to verify these field names are expected
			$admin_file = file_get_contents( $this->pluginDir . 'includes/Admin.php' );

			// Check that PHP expects the same field names the frontend sends
			expect( $admin_file )->toContain( "\$_POST['default_provider']" )
				->and( $admin_file )->toContain( "\$_POST['default_scope']" )
				->and( $admin_file )->toContain( "\$_POST['include_styleguide']" )
				->and( $admin_file )->toContain( "\$_POST['azure_endpoint']" )
				->and( $admin_file )->toContain( "\$_POST['azure_deployment']" )
				->and( $admin_file )->toContain( "\$_POST['azure_api_version']" );
		} );

		it( 'registers the wp_ajax action hook', function (): void {
			$admin_file = file_get_contents( $this->pluginDir . 'includes/Admin.php' );

			expect( $admin_file )->toContain( "add_action( 'wp_ajax_ps_ds_save_settings'" );
		} );

		it( 'template field names match AJAX handler field names', function (): void {
			$template_file = file_get_contents( $this->pluginDir . 'templates/admin-settings.php' );
			$admin_file    = file_get_contents( $this->pluginDir . 'includes/Admin.php' );

			// Extract field names from template
			preg_match_all( '/name="([^"]+)"/', $template_file, $template_matches );
			$template_fields = array_unique( $template_matches[ 1 ] );

			// Fields the template sends (excluding nonce which is handled separately)
			$expected_in_php = [
				'default_provider',
				'default_scope',
				'include_styleguide',
				'azure_endpoint',
				'azure_deployment',
				'azure_api_version',
				'openai_key',
				'azure_openai_key',
				'anthropic_key',
			];

			foreach ( $expected_in_php as $field ) {
				if ( $field === 'ps_ds_nonce' ) {
					continue; // Skip the WP nonce field
				}

				// Check field exists in template
				expect( $template_fields )->toContain( $field );

				// Check field is referenced in Admin.php (in $_POST)
				// API keys use a loop, so check those separately
				if ( str_ends_with( $field, '_key' ) ) {
					continue; // API keys are handled via loop
				}

				expect( $admin_file )->toContain( "\$_POST['{$field}']" );
			}
		} );

	} );

	describe( 'ajax_job_status', function (): void {

		it( 'uses POST for job_id since JS sends via $.post()', function (): void {
			$admin_file = file_get_contents( $this->pluginDir . 'includes/Admin.php' );

			// The ajax_job_status handler should use $_POST since JS uses $.post()
			// Find the ajax_job_status method and check it uses $_POST for job_id
			expect( $admin_file )->toContain( "add_action( 'wp_ajax_ps_ds_job_status'" );

			// Check that job_id is read from POST, not GET
			// The pattern should be $_POST['job_id'] in the job_status method context
			preg_match( '/function ajax_job_status.*?\$job_id\s*=\s*absint\(\s*\$_(POST|GET)/s', $admin_file, $matches );
			expect( $matches[ 1 ] ?? '' )->toBe( 'POST' );
		} );

	} );

	describe( 'ajax_delete_job', function (): void {

		it( 'uses POST for job_id since JS sends via $.post()', function (): void {
			$admin_file = file_get_contents( $this->pluginDir . 'includes/Admin.php' );

			// Check that job_id is read from POST
			preg_match( '/function ajax_delete_job.*?\$job_id\s*=\s*absint\(\s*\$_(POST|GET)/s', $admin_file, $matches );
			expect( $matches[ 1 ] ?? '' )->toBe( 'POST' );
		} );

	} );

} );
