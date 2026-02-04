<?php
/**
 * Tests for Provider enum.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

use Soderlind\DesignSystem\Enums\Provider;
use Soderlind\DesignSystem\Providers\OpenAI;
use Soderlind\DesignSystem\Providers\Azure_OpenAI;
use Soderlind\DesignSystem\Providers\Anthropic;

describe( 'Provider enum', function () {

	it( 'has all expected cases', function () {
		$cases = Provider::cases();

		expect( $cases )->toHaveCount( 3 );
		expect( array_column( $cases, 'value' ) )->toBe( [
			'openai',
			'azure_openai',
			'anthropic',
		] );
	} );

	it( 'provides human-readable labels', function () {
		expect( Provider::OpenAI->label() )->toBe( 'OpenAI' );
		expect( Provider::AzureOpenAI->label() )->toBe( 'Azure OpenAI' );
		expect( Provider::Anthropic->label() )->toBe( 'Anthropic Claude' );
	} );

	it( 'provides correct class names', function () {
		expect( Provider::OpenAI->className() )->toBe( OpenAI::class);
		expect( Provider::AzureOpenAI->className() )->toBe( Azure_OpenAI::class);
		expect( Provider::Anthropic->className() )->toBe( Anthropic::class);
	} );

	it( 'provides default models', function () {
		expect( Provider::OpenAI->defaultModel() )->toBe( 'gpt-4.1' );
		expect( Provider::AzureOpenAI->defaultModel() )->toBe( 'gpt-4.1' );
		expect( Provider::Anthropic->defaultModel() )->toContain( 'claude' );
	} );

	it( 'has a sensible default', function () {
		expect( Provider::default() )->toBe( Provider::OpenAI );
	} );

	it( 'provides options array', function () {
		$options = Provider::options();

		expect( $options )->toBeArray();
		expect( $options )->toHaveKey( 'openai' );
		expect( $options )->toHaveKey( 'azure_openai' );
		expect( $options )->toHaveKey( 'anthropic' );
		expect( $options[ 'openai' ] )->toBe( 'OpenAI' );
	} );

	it( 'can be created from string value', function () {
		expect( Provider::from( 'openai' ) )->toBe( Provider::OpenAI );
		expect( Provider::from( 'anthropic' ) )->toBe( Provider::Anthropic );
		expect( Provider::tryFrom( 'invalid' ) )->toBeNull();
	} );

} );
