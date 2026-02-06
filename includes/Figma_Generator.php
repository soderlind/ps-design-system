<?php
/**
 * Figma Tokens Studio file generator.
 *
 * Converts the flat tokens.json into the W3C DTCG / Tokens Studio format
 * that can be imported directly into Figma via the Tokens Studio plugin.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

/**
 * Generates a Figma Tokens Studio compatible JSON file from design tokens.
 */
class Figma_Generator {

	/**
	 * Generate Figma Tokens Studio JSON from a flat tokens object.
	 *
	 * @param array<string, mixed> $tokens Flat tokens from tokens.json.
	 * @return string JSON string in Figma Tokens Studio format.
	 */
	public static function generate( array $tokens ): string {
		$global = array();

		// Colors.
		if ( ! empty( $tokens[ 'color' ] ) && is_array( $tokens[ 'color' ] ) ) {
			$global[ 'color' ] = self::build_color_group( $tokens[ 'color' ] );
		}

		// Typography → font.
		if ( ! empty( $tokens[ 'typography' ] ) && is_array( $tokens[ 'typography' ] ) ) {
			$global[ 'font' ] = self::build_font_group( $tokens[ 'typography' ] );
		}

		// Spacing.
		if ( ! empty( $tokens[ 'space' ] ) && is_array( $tokens[ 'space' ] ) ) {
			$global[ 'space' ] = self::build_dimension_group( $tokens[ 'space' ] );
		}

		// Border radius.
		if ( ! empty( $tokens[ 'radius' ] ) && is_array( $tokens[ 'radius' ] ) ) {
			$global[ 'radius' ] = self::build_radius_group( $tokens[ 'radius' ] );
		}

		// Shadows.
		if ( ! empty( $tokens[ 'shadow' ] ) && is_array( $tokens[ 'shadow' ] ) ) {
			$global[ 'shadow' ] = self::build_shadow_group( $tokens[ 'shadow' ] );
		}

		// Borders.
		if ( ! empty( $tokens[ 'border' ] ) && is_array( $tokens[ 'border' ] ) ) {
			$global[ 'border' ] = self::build_border_group( $tokens[ 'border' ] );
		}

		// Layout.
		if ( ! empty( $tokens[ 'layout' ] ) && is_array( $tokens[ 'layout' ] ) ) {
			$global[ 'layout' ] = self::build_dimension_group( $tokens[ 'layout' ] );
		}

		// Breakpoints.
		if ( ! empty( $tokens[ 'breakpoint' ] ) && is_array( $tokens[ 'breakpoint' ] ) ) {
			$global[ 'breakpoint' ] = self::build_dimension_group( $tokens[ 'breakpoint' ] );
		}

		$output = array( 'global' => $global );

		return wp_json_encode( $output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ?: '{}';
	}

	/**
	 * Build color token group.
	 *
	 * @param array<string, string> $colors Token colors.
	 * @return array<string, array{$type: string, $value: string}>
	 */
	private static function build_color_group( array $colors ): array {
		$group = array();
		foreach ( $colors as $key => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}
			$group[ $key ] = array(
				'$type'  => 'color',
				'$value' => $value,
			);
		}
		return $group;
	}

	/**
	 * Build font token group from typography tokens.
	 *
	 * Maps:
	 *   typography.fontFamily → font.family
	 *   typography.fontSize   → font.size
	 *   typography.fontWeight → font.weight
	 *   typography.lineHeight → font.lineHeight
	 *
	 * @param array<string, mixed> $typography Typography tokens.
	 * @return array<string, mixed>
	 */
	private static function build_font_group( array $typography ): array {
		$group = array();

		if ( ! empty( $typography[ 'fontFamily' ] ) && is_array( $typography[ 'fontFamily' ] ) ) {
			$family = array();
			foreach ( $typography[ 'fontFamily' ] as $key => $value ) {
				if ( ! is_string( $value ) ) {
					continue;
				}
				$family[ $key ] = array(
					'$type'  => 'fontFamily',
					'$value' => $value,
				);
			}
			if ( ! empty( $family ) ) {
				$group[ 'family' ] = $family;
			}
		}

		if ( ! empty( $typography[ 'fontSize' ] ) && is_array( $typography[ 'fontSize' ] ) ) {
			$size = array();
			foreach ( $typography[ 'fontSize' ] as $key => $value ) {
				if ( ! is_string( $value ) ) {
					continue;
				}
				$size[ (string) $key ] = array(
					'$type'  => 'dimension',
					'$value' => $value,
				);
			}
			if ( ! empty( $size ) ) {
				$group[ 'size' ] = $size;
			}
		}

		if ( ! empty( $typography[ 'fontWeight' ] ) && is_array( $typography[ 'fontWeight' ] ) ) {
			$weight = array();
			foreach ( $typography[ 'fontWeight' ] as $key => $value ) {
				if ( ! is_string( $value ) ) {
					continue;
				}
				$weight[ $key ] = array(
					'$type'  => 'fontWeight',
					'$value' => $value,
				);
			}
			if ( ! empty( $weight ) ) {
				$group[ 'weight' ] = $weight;
			}
		}

		if ( ! empty( $typography[ 'lineHeight' ] ) && is_array( $typography[ 'lineHeight' ] ) ) {
			$line_height = array();
			foreach ( $typography[ 'lineHeight' ] as $key => $value ) {
				if ( ! is_string( $value ) ) {
					continue;
				}
				$line_height[ $key ] = array(
					'$type'  => 'number',
					'$value' => $value,
				);
			}
			if ( ! empty( $line_height ) ) {
				$group[ 'lineHeight' ] = $line_height;
			}
		}

		return $group;
	}

	/**
	 * Build a dimension token group (spacing, layout, breakpoints).
	 *
	 * @param array<string, string> $tokens Dimension tokens.
	 * @return array<string, array{$type: string, $value: string}>
	 */
	private static function build_dimension_group( array $tokens ): array {
		$group = array();
		foreach ( $tokens as $key => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}
			$group[ (string) $key ] = array(
				'$type'  => 'dimension',
				'$value' => $value,
			);
		}
		return $group;
	}

	/**
	 * Build border-radius token group.
	 *
	 * @param array<string, string> $radii Radius tokens.
	 * @return array<string, array{$type: string, $value: string}>
	 */
	private static function build_radius_group( array $radii ): array {
		$group = array();
		foreach ( $radii as $key => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}
			$group[ $key ] = array(
				'$type'  => 'borderRadius',
				'$value' => $value,
			);
		}
		return $group;
	}

	/**
	 * Build shadow token group.
	 *
	 * @param array<string|int, string> $shadows Shadow tokens.
	 * @return array<string, array{$type: string, $value: string}>
	 */
	private static function build_shadow_group( array $shadows ): array {
		$group = array();
		foreach ( $shadows as $key => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}
			$group[ (string) $key ] = array(
				'$type'  => 'boxShadow',
				'$value' => $value,
			);
		}
		return $group;
	}

	/**
	 * Build border token group.
	 *
	 * @param array<string, string> $borders Border tokens.
	 * @return array<string, array{$type: string, $value: string}>
	 */
	private static function build_border_group( array $borders ): array {
		$group = array();
		foreach ( $borders as $key => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}
			$group[ $key ] = array(
				'$type'  => 'border',
				'$value' => $value,
			);
		}
		return $group;
	}
}
