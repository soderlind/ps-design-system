<?php
/**
 * Tests for JobStatus enum.
 *
 * @package Soderlind\DesignSystem\Tests
 */

declare(strict_types=1);

use Soderlind\DesignSystem\Enums\JobStatus;

describe( 'JobStatus enum', function () {

	it( 'has all expected cases', function () {
		$cases = JobStatus::cases();

		expect( $cases )->toHaveCount( 6 );
		expect( array_column( $cases, 'value' ) )->toBe( [
			'pending',
			'extracting',
			'normalizing',
			'synthesizing',
			'complete',
			'failed',
		] );
	} );

	it( 'provides human-readable labels', function () {
		expect( JobStatus::Pending->label() )->toBe( 'Pending' );
		expect( JobStatus::Extracting->label() )->toBe( 'Extracting' );
		expect( JobStatus::Complete->label() )->toBe( 'Complete' );
		expect( JobStatus::Failed->label() )->toBe( 'Failed' );
	} );

	it( 'identifies processing states correctly', function () {
		expect( JobStatus::Pending->isProcessing() )->toBeFalse();
		expect( JobStatus::Extracting->isProcessing() )->toBeTrue();
		expect( JobStatus::Normalizing->isProcessing() )->toBeTrue();
		expect( JobStatus::Synthesizing->isProcessing() )->toBeTrue();
		expect( JobStatus::Complete->isProcessing() )->toBeFalse();
		expect( JobStatus::Failed->isProcessing() )->toBeFalse();
	} );

	it( 'identifies terminal states correctly', function () {
		expect( JobStatus::Pending->isTerminal() )->toBeFalse();
		expect( JobStatus::Extracting->isTerminal() )->toBeFalse();
		expect( JobStatus::Complete->isTerminal() )->toBeTrue();
		expect( JobStatus::Failed->isTerminal() )->toBeTrue();
	} );

	it( 'provides CSS classes', function () {
		expect( JobStatus::Pending->cssClass() )->toBe( 'status-pending' );
		expect( JobStatus::Complete->cssClass() )->toBe( 'status-complete' );
		expect( JobStatus::Failed->cssClass() )->toBe( 'status-failed' );
	} );

	it( 'provides progress percentages', function () {
		expect( JobStatus::Pending->progressPercent() )->toBe( 5 );
		expect( JobStatus::Extracting->progressPercent() )->toBe( 30 );
		expect( JobStatus::Normalizing->progressPercent() )->toBe( 55 );
		expect( JobStatus::Synthesizing->progressPercent() )->toBe( 75 );
		expect( JobStatus::Complete->progressPercent() )->toBe( 100 );
		expect( JobStatus::Failed->progressPercent() )->toBe( 0 );
	} );

	it( 'can be created from string value', function () {
		expect( JobStatus::from( 'pending' ) )->toBe( JobStatus::Pending );
		expect( JobStatus::from( 'complete' ) )->toBe( JobStatus::Complete );
		expect( JobStatus::tryFrom( 'invalid' ) )->toBeNull();
	} );

} );
