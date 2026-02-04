<?php
/**
 * Tests for LLM Provider classes.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use Soderlind\DesignSystem\Providers\OpenAI;
use Soderlind\DesignSystem\Providers\Anthropic;
use Soderlind\DesignSystem\Providers\Azure_OpenAI;
use Soderlind\DesignSystem\Providers\Provider_Interface;
use Soderlind\DesignSystem\Settings;

describe( 'OpenAI Provider', function () {

	beforeEach( function () {
		// Reset singleton
		$reflection = new ReflectionClass( Settings::class);
		$prop       = $reflection->getProperty( 'instance' );
		$prop->setValue( null, null );
	} );

	describe( 'get_name', function () {

		it( 'returns OpenAI', function () {
			Functions\expect( 'get_option' )
				->andReturn( [] );

			$provider = new OpenAI();

			expect( $provider->get_name() )->toBe( 'OpenAI' );
		} );

	} );

	describe( 'is_configured', function () {

		it( 'returns false when no API key', function () {
			Functions\expect( 'get_option' )
				->andReturn( [] );

			$provider = new OpenAI();

			expect( $provider->is_configured() )->toBeFalse();
		} );

	} );

	describe( 'class structure', function () {

		it( 'is final readonly', function () {
			$reflection = new ReflectionClass( OpenAI::class);

			expect( $reflection->isFinal() )->toBeTrue();
			expect( $reflection->isReadOnly() )->toBeTrue();
		} );

		it( 'implements Provider_Interface', function () {
			expect( OpenAI::class)->toImplement( Provider_Interface::class);
		} );

	} );

} );

describe( 'Anthropic Provider', function () {

	beforeEach( function () {
		// Reset singleton
		$reflection = new ReflectionClass( Settings::class);
		$prop       = $reflection->getProperty( 'instance' );
		$prop->setValue( null, null );
	} );

	describe( 'get_name', function () {

		it( 'returns Anthropic', function () {
			Functions\expect( 'get_option' )
				->andReturn( [] );

			$provider = new Anthropic();

			expect( $provider->get_name() )->toBe( 'Anthropic Claude' );
		} );

	} );

	describe( 'is_configured', function () {

		it( 'returns false when no API key', function () {
			Functions\expect( 'get_option' )
				->andReturn( [] );

			$provider = new Anthropic();

			expect( $provider->is_configured() )->toBeFalse();
		} );

	} );

	describe( 'class structure', function () {

		it( 'is final readonly', function () {
			$reflection = new ReflectionClass( Anthropic::class);

			expect( $reflection->isFinal() )->toBeTrue();
			expect( $reflection->isReadOnly() )->toBeTrue();
		} );

		it( 'implements Provider_Interface', function () {
			expect( Anthropic::class)->toImplement( Provider_Interface::class);
		} );

	} );

} );

describe( 'Azure OpenAI Provider', function () {

	beforeEach( function () {
		// Reset singleton
		$reflection = new ReflectionClass( Settings::class);
		$prop       = $reflection->getProperty( 'instance' );
		$prop->setValue( null, null );
	} );

	describe( 'get_name', function () {

		it( 'returns Azure OpenAI', function () {
			Functions\expect( 'get_option' )
				->andReturn( [] );

			$provider = new Azure_OpenAI();

			expect( $provider->get_name() )->toBe( 'Azure OpenAI' );
		} );

	} );

	describe( 'is_configured', function () {

		it( 'returns false when no API key or endpoint', function () {
			Functions\expect( 'get_option' )
				->andReturn( [] );

			$provider = new Azure_OpenAI();

			expect( $provider->is_configured() )->toBeFalse();
		} );

	} );

	describe( 'class structure', function () {

		it( 'is final readonly', function () {
			$reflection = new ReflectionClass( Azure_OpenAI::class);

			expect( $reflection->isFinal() )->toBeTrue();
			expect( $reflection->isReadOnly() )->toBeTrue();
		} );

		it( 'implements Provider_Interface', function () {
			expect( Azure_OpenAI::class)->toImplement( Provider_Interface::class);
		} );

	} );

} );

describe( 'Provider Interface', function () {

	it( 'defines required methods', function () {
		$reflection = new ReflectionClass( Provider_Interface::class);
		$methods    = array_map( fn( $m ) => $m->getName(), $reflection->getMethods() );

		expect( $methods )->toContain( 'get_name' );
		expect( $methods )->toContain( 'is_configured' );
		expect( $methods )->toContain( 'complete' );
	} );

} );
