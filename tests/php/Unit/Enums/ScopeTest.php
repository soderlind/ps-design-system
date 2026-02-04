<?php
/**
 * Tests for Scope enum.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

use Soderlind\DesignSystem\Enums\Scope;

describe( 'Scope enum', function () {

	it( 'has all expected cases', function () {
		$cases = Scope::cases();

		expect( $cases )->toHaveCount( 3 );
		expect( array_column( $cases, 'value' ) )->toBe( [
			'tokens-only',
			'tokens-components',
			'full-system',
		] );
	} );

	it( 'provides human-readable labels', function () {
		expect( Scope::TokensOnly->label() )->toBe( 'Tokens Only' );
		expect( Scope::TokensComponents->label() )->toBe( 'Tokens + Components' );
		expect( Scope::FullSystem->label() )->toBe( 'Full System' );
	} );

	it( 'provides descriptions', function () {
		expect( Scope::TokensOnly->description() )->toContain( 'Colors' );
		expect( Scope::TokensComponents->description() )->toContain( 'component' );
		expect( Scope::FullSystem->description() )->toContain( 'template' );
	} );

	it( 'correctly identifies component inclusion', function () {
		expect( Scope::TokensOnly->includesComponents() )->toBeFalse();
		expect( Scope::TokensComponents->includesComponents() )->toBeTrue();
		expect( Scope::FullSystem->includesComponents() )->toBeTrue();
	} );

	it( 'correctly identifies template inclusion', function () {
		expect( Scope::TokensOnly->includesTemplates() )->toBeFalse();
		expect( Scope::TokensComponents->includesTemplates() )->toBeFalse();
		expect( Scope::FullSystem->includesTemplates() )->toBeTrue();
	} );

	it( 'has a sensible default', function () {
		expect( Scope::default() )->toBe( Scope::TokensComponents );
	} );

	it( 'can be created from string value', function () {
		expect( Scope::from( 'tokens-only' ) )->toBe( Scope::TokensOnly );
		expect( Scope::from( 'full-system' ) )->toBe( Scope::FullSystem );
		expect( Scope::tryFrom( 'invalid' ) )->toBeNull();
	} );

} );
