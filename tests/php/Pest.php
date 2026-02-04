<?php
/**
 * Pest PHP configuration.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

use Brain\Monkey;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend( Soderlind\DesignSystem\Tests\TestCase::class)->in( 'Unit' );

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend( 'toBeValidJson', function () {
	return $this->toBeString()->and( json_validate( $this->value ) )->toBeTrue();
} );

expect()->extend( 'toHaveConfidence', function ( float $min = 0.0, float $max = 1.0 ) {
	return $this->toBeFloat()->toBeGreaterThanOrEqual( $min )->toBeLessThanOrEqual( $max );
} );

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

/**
 * Get a fixture file path.
 * Note: Named ps_fixture to avoid conflict with Pest 4.x built-in fixture() function.
 */
function ps_fixture( string $name ): string {
	return __DIR__ . '/fixtures/' . $name;
}

/**
 * Get fixture file contents.
 */
function ps_fixture_content( string $name ): string {
	return file_get_contents( ps_fixture( $name ) );
}

/**
 * Get fixture JSON decoded.
 *
 * @return array<string, mixed>
 */
function ps_fixture_json( string $name ): array {
	return json_decode( ps_fixture_content( $name ), true );
}
