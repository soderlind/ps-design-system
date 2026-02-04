<?php
/**
 * Job status enum.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Enums;

/**
 * Enum representing job statuses.
 */
enum JobStatus: string {

	case Pending      = 'pending';
	case Extracting   = 'extracting';
	case Normalizing  = 'normalizing';
	case Synthesizing = 'synthesizing';
	case Complete     = 'complete';
	case Failed       = 'failed';

	/**
	 * Get human-readable label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::Pending      => __( 'Pending', 'ps-design-system' ),
			self::Extracting   => __( 'Extracting', 'ps-design-system' ),
			self::Normalizing  => __( 'Normalizing', 'ps-design-system' ),
			self::Synthesizing => __( 'Synthesizing', 'ps-design-system' ),
			self::Complete     => __( 'Complete', 'ps-design-system' ),
			self::Failed       => __( 'Failed', 'ps-design-system' ),
		};
	}

	/**
	 * Check if job is in a processing state.
	 */
	public function isProcessing(): bool {
		return match ( $this ) {
			self::Extracting, self::Normalizing, self::Synthesizing => true,
			default                                                 => false,
		};
	}

	/**
	 * Check if job is terminal (complete or failed).
	 */
	public function isTerminal(): bool {
		return $this === self::Complete || $this === self::Failed;
	}

	/**
	 * Get CSS class for status badge.
	 */
	public function cssClass(): string {
		return 'status-' . $this->value;
	}

	/**
	 * Get progress percentage estimate.
	 */
	public function progressPercent(): int {
		return match ( $this ) {
			self::Pending      => 5,
			self::Extracting   => 30,
			self::Normalizing  => 55,
			self::Synthesizing => 75,
			self::Complete     => 100,
			self::Failed       => 0,
		};
	}
}
