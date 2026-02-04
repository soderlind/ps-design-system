<?php
/**
 * Extraction scope enum.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Enums;

/**
 * Enum representing extraction scope levels.
 */
enum Scope: string {

	case TokensOnly       = 'tokens-only';
	case TokensComponents = 'tokens-components';
	case FullSystem       = 'full-system';

	/**
	 * Get human-readable label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::TokensOnly       => __( 'Tokens Only', 'ps-design-system' ),
			self::TokensComponents => __( 'Tokens + Components', 'ps-design-system' ),
			self::FullSystem       => __( 'Full System', 'ps-design-system' ),
		};
	}

	/**
	 * Get description.
	 */
	public function description(): string {
		return match ( $this ) {
			self::TokensOnly       => __( 'Colors, typography, spacing tokens only.', 'ps-design-system' ),
			self::TokensComponents => __( 'Tokens plus component detection.', 'ps-design-system' ),
			self::FullSystem       => __( 'Complete analysis including templates.', 'ps-design-system' ),
		};
	}

	/**
	 * Check if scope includes component detection.
	 */
	public function includesComponents(): bool {
		return $this !== self::TokensOnly;
	}

	/**
	 * Check if scope includes template analysis.
	 */
	public function includesTemplates(): bool {
		return $this === self::FullSystem;
	}

	/**
	 * Get default scope.
	 */
	public static function default(): self {
		return self::TokensComponents;
	}
}
