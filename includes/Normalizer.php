<?php
/**
 * Token normalizer with deterministic heuristics.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

/**
 * Normalizes raw tokens into semantic design tokens.
 */
class Normalizer {

	/**
	 * Job ID.
	 */
	private int $job_id;

	/**
	 * Raw tokens from extraction.
	 *
	 * @var array<string, array>
	 */
	private array $raw_tokens;

	/**
	 * Job meta data.
	 *
	 * @var array<string, mixed>
	 */
	private array $meta;

	/**
	 * Preset resolution map (slug => value).
	 *
	 * @var array<string, string>
	 */
	private array $presets = array();

	/**
	 * Selector patterns for component detection.
	 */
	private const BUTTON_SELECTORS = array( '.btn', '.button', '.wp-block-button__link', 'button', '[type="submit"]' );
	private const INPUT_SELECTORS  = array( 'input', 'textarea', 'select', '.form-control', '.wp-block-search__input' );
	private const CARD_SELECTORS   = array( '.card', '.panel', '.is-style-card', '.wp-block-group' );
	private const NAV_SELECTORS    = array( '.nav', '.menu', '.wp-block-navigation', 'nav' );

	/**
	 * Constructor.
	 *
	 * @param int                  $job_id     Job ID.
	 * @param array<string, array> $raw_tokens Raw tokens.
	 * @param array<string, mixed> $meta       Job meta.
	 */
	public function __construct( int $job_id, array $raw_tokens, array $meta ) {
		$this->job_id     = $job_id;
		$this->raw_tokens = $raw_tokens;
		$this->meta       = $meta;
		// Extract presets map from raw tokens (ensure it's an array).
		$presets       = $raw_tokens[ 'presets' ] ?? array();
		$this->presets = is_array( $presets ) ? $presets : array();
	}

	/**
	 * Process normalization for a job.
	 *
	 * @param int $job_id Job ID.
	 */
	public static function process( int $job_id ): void {
		$job_manager = Job_Manager::get_instance();
		$job         = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			return;
		}

		$meta = $job_manager->get_job_meta( $job_id );
		if ( empty( $meta[ 'raw_tokens' ] ) ) {
			$job_manager->fail_job( $job_id, 'No raw tokens to normalize.' );
			return;
		}

		try {
			$normalizer = new self( $job_id, $meta[ 'raw_tokens' ], $meta );
			$extraction = $normalizer->normalize();

			// Save extraction.json.
			$output_dir = $job_manager->ensure_output_dir( $job_id );
			$file_path  = $output_dir . '/extraction.json';

			file_put_contents(
				$file_path,
				wp_json_encode( $extraction, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES )
			);

			$job_manager->save_output( $job_id, 'extraction', $file_path );

			// Update meta with extraction path.
			$meta[ 'extraction_path' ] = $file_path;
			$job_manager->update_job_meta( $job_id, $meta );

			// Schedule synthesis.
			$job_manager->schedule_synthesis( $job_id );

		} catch (\Throwable $e) {
			error_log( 'PS Design System Normalizer error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
			error_log( 'Stack trace: ' . $e->getTraceAsString() );
			$job_manager->fail_job( $job_id, $e->getMessage() );
		}
	}

	/**
	 * Normalize raw tokens into extraction.json structure.
	 *
	 * @return array<string, mixed>
	 */
	public function normalize(): array {
		return array(
			'meta'      => $this->build_meta(),
			'sources'   => $this->build_sources(),
			'tokens'    => array(
				'raw'        => $this->raw_tokens,
				'normalized' => $this->normalize_tokens(),
			),
			'inventory' => $this->build_inventory(),
			'evidence'  => $this->build_evidence(),
			'aiHints'   => array(
				'strictNoInvent'  => true,
				'preferredNaming' => 'semantic',
				'targetPlatforms' => array( 'web' ),
			),
		);
	}

	/**
	 * Build meta section.
	 *
	 * @return array<string, mixed>
	 */
	private function build_meta(): array {
		return $this->meta[ 'meta' ] ?? array(
			'schemaVersion' => '1.0',
			'generatedAt'   => gmdate( 'c' ),
		);
	}

	/**
	 * Build sources section.
	 *
	 * @return array<string, mixed>
	 */
	private function build_sources(): array {
		$sources = array(
			'cssFiles'      => array(),
			'templateFiles' => array(),
			'phpFiles'      => array(),
		);

		// Theme.json.
		if ( ! empty( $this->meta[ 'theme_json' ] ) ) {
			$path                 = $this->meta[ 'theme_json' ];
			$sources[ 'themeJson' ] = array(
				'present' => true,
				'path'    => $path,
				'hash'    => file_exists( $path ) ? 'sha256:' . hash_file( 'sha256', $path ) : null,
			);
		}

		// CSS files from chunks.
		$css_files = $this->meta[ 'css_files' ] ?? array();
		foreach ( $css_files as $file ) {
			if ( file_exists( $file ) ) {
				$sources[ 'cssFiles' ][] = array(
					'path'  => $this->get_relative_path( $file ),
					'hash'  => 'sha256:' . hash_file( 'sha256', $file ),
					'bytes' => filesize( $file ),
					'role'  => $this->determine_css_role( $file ),
				);
			}
		}

		return $sources;
	}

	/**
	 * Determine CSS file role.
	 *
	 * @param string $file File path.
	 * @return string Role.
	 */
	private function determine_css_role( string $file ): string {
		$filename = basename( $file );
		$path     = strtolower( $file );

		if ( 'style.css' === $filename ) {
			return 'style-css';
		}

		if ( preg_match( '/(vendor|bootstrap|tailwind|fontawesome|normalize)/i', $path ) ) {
			return 'vendor';
		}

		if ( preg_match( '/(button|card|form|nav|header|footer|component)/i', $filename ) ) {
			return 'component';
		}

		if ( preg_match( '/(global|main|theme|base)/i', $filename ) ) {
			return 'global';
		}

		return 'unknown';
	}

	/**
	 * Normalize tokens into semantic roles.
	 *
	 * @return array<string, mixed>
	 */
	private function normalize_tokens(): array {
		return array(
			'color'      => $this->normalize_colors(),
			'typography' => $this->normalize_typography(),
			'space'      => $this->normalize_spacing(),
			'radius'     => $this->normalize_radii(),
			'shadow'     => $this->normalize_shadows(),
			'border'     => $this->normalize_borders(),
			'breakpoint' => $this->normalize_breakpoints(),
			'layout'     => $this->normalize_layout(),
		);
	}

	/**
	 * Normalize layout tokens (content width, wide width).
	 *
	 * @return array<string, array>
	 */
	private function normalize_layout(): array {
		$layout     = $this->raw_tokens[ 'layout' ] ?? array();
		$normalized = array();

		foreach ( $layout as $token ) {
			// Skip malformed tokens.
			if ( ! is_array( $token ) || ! isset( $token[ 'sampleSelectors' ] ) || ! is_array( $token[ 'sampleSelectors' ] ) ) {
				continue;
			}

			foreach ( $token[ 'sampleSelectors' ] as $selector ) {
				// contentSize => maxContentWidth.
				if ( strpos( $selector, 'contentSize' ) !== false ) {
					$normalized[ 'maxContentWidth' ] = array(
						'value'      => $token[ 'value' ],
						'confidence' => 0.95,
						'sources'    => $this->build_sources_array( $token ),
					);
				}

				// wideSize => maxWideWidth.
				if ( strpos( $selector, 'wideSize' ) !== false ) {
					$normalized[ 'maxWideWidth' ] = array(
						'value'      => $token[ 'value' ],
						'confidence' => 0.95,
						'sources'    => $this->build_sources_array( $token ),
					);
				}
			}
		}

		return $normalized;
	}

	/**
	 * Normalize colors into semantic roles.
	 *
	 * @return array<string, array{value: string, confidence: float, sources: array}>
	 */
	private function normalize_colors(): array {
		$colors     = $this->raw_tokens[ 'colors' ] ?? array();
		$normalized = array();

		// First, try to find colors from theme.json semantic mapping.
		// In block themes, styles.color.background and styles.color.text are authoritative.
		$normalized = $this->find_semantic_colors_from_theme_json( $colors );

		// Prefer primary from palette if missing or if primary matches background/text.
		$palette_primary = $this->find_primary_from_palette( $colors );
		if ( $palette_primary ) {
			$existing_primary = $normalized['primary']['value'] ?? null;
			$background       = $normalized['background']['value'] ?? null;
			$text             = $normalized['text']['value'] ?? null;

			if ( empty( $existing_primary ) || $existing_primary === $background || $existing_primary === $text ) {
				$normalized['primary'] = $palette_primary;
			}
		}

		// Fallback: sort by count and use heuristics.
		usort( $colors, fn( $a, $b ) => $b[ 'count' ] <=> $a[ 'count' ] );

		// Find background (light color on body/html) if not found.
		if ( empty( $normalized[ 'background' ] ) ) {
			$background = $this->find_color_for_role( $colors, array( 'body', 'html', '.site', '.wp-site-blocks' ), 'light' );
			if ( $background ) {
				$normalized[ 'background' ] = $background;
			}
		}

		// Find text (dark color on body/p) if not found.
		if ( empty( $normalized[ 'text' ] ) ) {
			$text = $this->find_color_for_role( $colors, array( 'body', 'p', '.wp-block-paragraph' ), 'dark' );
			if ( $text ) {
				$normalized[ 'text' ] = $text;
			}
		}

		// Find primary (non-gray color on links/buttons) if not found.
		if ( empty( $normalized[ 'primary' ] ) ) {
			$primary = $this->find_color_for_role( $colors, array_merge( self::BUTTON_SELECTORS, array( 'a' ) ), 'primary' );
			if ( $primary ) {
				$normalized[ 'primary' ] = $primary;
			}
		}

		// Find primaryHover (hover state of primary).
		$hover = $this->find_color_for_role( $colors, array( ':hover', 'hover' ), 'primary' );
		if ( $hover && ( ! isset( $normalized[ 'primary' ] ) || $hover[ 'value' ] !== $normalized[ 'primary' ][ 'value' ] ) ) {
			$normalized[ 'primaryHover' ] = $hover;
		}

		// Find border color.
		$border = $this->find_color_for_role( $colors, array( 'border' ), 'muted' );
		if ( $border ) {
			$normalized[ 'border' ] = $border;
		}

		// Find surface (card/panel background).
		if ( empty( $normalized[ 'surface' ] ) ) {
			$surface = $this->find_color_for_role( $colors, self::CARD_SELECTORS, 'light' );
			if ( $surface ) {
				$normalized[ 'surface' ] = $surface;
			}
		}

		// Find muted text.
		$muted = $this->find_muted_color( $colors, $normalized );
		if ( $muted ) {
			$normalized[ 'muted' ] = $muted;
		}

		return $normalized;
	}

	/**
	 * Find semantic colors from theme.json styles section.
	 *
	 * Block themes define background/text in styles.color.background/text,
	 * often as preset references (var:preset|color|base).
	 *
	 * @param array<array> $colors Available colors.
	 * @return array<string, array>
	 */
	private function find_semantic_colors_from_theme_json( array $colors ): array {
		$normalized = array();

		foreach ( $colors as $color ) {
			foreach ( $color[ 'sampleSelectors' ] as $selector ) {
				// Only process main theme.json selectors, not variations.
				if ( ! $this->is_main_theme_selector( $selector ) ) {
					continue;
				}

				// styles:color.background => background role.
				if ( preg_match( '/^styles:color\.background$/', $selector ) ) {
					$value                    = $this->resolve_preset( $color[ 'value' ] );
					$normalized[ 'background' ] = array(
						'value'      => $value,
						'confidence' => 0.95,
						'sources'    => $this->build_sources_array( $color ),
					);
				}

				// styles:color.text => text role.
				if ( preg_match( '/^styles:color\.text$/', $selector ) ) {
					$value              = $this->resolve_preset( $color[ 'value' ] );
					$normalized[ 'text' ] = array(
						'value'      => $value,
						'confidence' => 0.95,
						'sources'    => $this->build_sources_array( $color ),
					);
				}

				// styles:elements.button:color.background => primary role.
				if ( preg_match( '/elements\.button:color\.background/', $selector ) ) {
					$value = $this->resolve_preset( $color[ 'value' ] );
					if ( empty( $normalized[ 'primary' ] ) ) {
						$normalized[ 'primary' ] = array(
							'value'      => $value,
							'confidence' => 0.85,
							'sources'    => $this->build_sources_array( $color ),
						);
					}
				}
			}
		}

		return $normalized;
	}

	/**
	 * Find primary color from accent palette entries.
	 *
	 * In block themes, accent-1 or accent-2 are typically primary colors.
	 *
	 * @param array<array> $colors Available colors.
	 * @return array{value: string, confidence: float, sources: array}|null
	 */
	private function find_primary_from_palette( array $colors ): ?array {
		// First pass: look for explicitly named primary/brand colors.
		$primary_slugs = array( 'primary', 'brand', 'link', 'action', 'cta' );
		// Second pass: look for accent colors (common in block themes).
		$accent_pattern = '/^accent[-_]?\d*$/i';

		// Collect candidates with scores.
		$candidates = array();

		foreach ( $colors as $color ) {
			$selectors = $color[ 'sampleSelectors' ] ?? array();
			if ( ! is_array( $selectors ) ) {
				continue;
			}

			foreach ( $selectors as $selector ) {
				// Only check main theme.json palette.
				if ( ! $this->is_main_theme_selector( $selector ) ) {
					continue;
				}

				// Extract slug from selector (e.g., theme.json:settings.color.palette.primary).
				if ( ! preg_match( '/\\.palette\\.([a-z0-9_-]+)$/i', $selector, $m ) ) {
					continue;
				}

				$slug = strtolower( $m[ 1 ] );

				// Skip base/contrast/background/foreground (these are semantic, not accent).
				if ( in_array( $slug, array( 'base', 'contrast', 'background', 'foreground', 'white', 'black' ), true ) ) {
					continue;
				}

				// Make sure it's a visible, saturated color.
				if ( ! $this->is_primary_color( $color[ 'value' ] ) ) {
					continue;
				}

				$saturation = $this->get_color_saturation( $color[ 'value' ] );
				$score      = $saturation * 100;

				// Boost explicitly named primary colors.
				if ( in_array( $slug, $primary_slugs, true ) ) {
					$score += 50;
				} elseif ( preg_match( $accent_pattern, $slug ) ) {
					// Accent colors get moderate boost, lower numbers preferred.
					$accent_num  = (int) preg_replace( '/[^0-9]/', '', $slug ) ?: 1;
					$score      += 20 - ( $accent_num * 2 );
				}

				$candidates[] = array(
					'color' => $color,
					'score' => $score,
					'slug'  => $slug,
				);
			}
		}

		// Return highest scoring candidate.
		if ( ! empty( $candidates ) ) {
			usort( $candidates, fn( $a, $b ) => $b[ 'score' ] <=> $a[ 'score' ] );
			$best = $candidates[ 0 ][ 'color' ];
			return array(
				'value'      => $best[ 'value' ],
				'confidence' => 0.75,
				'sources'    => $this->build_sources_array( $best ),
			);
		}

		return null;
	}

	/**
	 * Get color saturation (0-1).
	 *
	 * @param string $color Color value.
	 * @return float Saturation value.
	 */
	private function get_color_saturation( string $color ): float {
		$rgb = $this->color_to_rgb( $color );
		if ( ! $rgb ) {
			return 0.0;
		}

		$max = max( $rgb[ 'r' ], $rgb[ 'g' ], $rgb[ 'b' ] );
		$min = min( $rgb[ 'r' ], $rgb[ 'g' ], $rgb[ 'b' ] );

		if ( 0 === $max ) {
			return 0.0;
		}

		return ( $max - $min ) / $max;
	}

	/**
	 * Find a color for a semantic role.
	 *
	 * @param array<array>  $colors    Available colors.
	 * @param array<string> $selectors Relevant selectors.
	 * @param string        $type      Color type: light, dark, primary, muted.
	 * @return array{value: string, confidence: float, sources: array}|null
	 */
	private function find_color_for_role( array $colors, array $selectors, string $type ): ?array {
		foreach ( $colors as $color ) {
			// Check if color appears in relevant selectors.
			$matches = false;
			foreach ( $color[ 'sampleSelectors' ] as $sample ) {
				foreach ( $selectors as $selector ) {
					if ( stripos( $sample, $selector ) !== false ) {
						$matches = true;
						break 2;
					}
				}
			}

			if ( ! $matches ) {
				continue;
			}

			// Check color type.
			$is_valid = match ( $type ) {
				'light'   => $this->is_light_color( $color[ 'value' ] ),
				'dark'    => $this->is_dark_color( $color[ 'value' ] ),
				'primary' => $this->is_primary_color( $color[ 'value' ] ),
				'muted'   => $this->is_muted_color( $color[ 'value' ] ),
				default   => true,
			};

			if ( $is_valid ) {
				return array(
					'value'      => $color[ 'value' ],
					'confidence' => $this->calculate_confidence( $color ),
					'sources'    => $this->build_sources_array( $color ),
				);
			}
		}

		return null;
	}

	/**
	 * Find muted text color.
	 *
	 * @param array<array>         $colors     Available colors.
	 * @param array<string, array> $normalized Already normalized colors.
	 * @return array{value: string, confidence: float, sources: array}|null
	 */
	private function find_muted_color( array $colors, array $normalized ): ?array {
		foreach ( $colors as $color ) {
			// Skip if it's already used.
			$value = $color[ 'value' ];
			foreach ( $normalized as $norm ) {
				if ( $norm[ 'value' ] === $value ) {
					continue 2;
				}
			}

			// Check for muted-like selectors.
			$is_muted_selector = false;
			foreach ( $color[ 'sampleSelectors' ] as $sample ) {
				if ( preg_match( '/(muted|secondary|meta|caption|small|subtle)/i', $sample ) ) {
					$is_muted_selector = true;
					break;
				}
			}

			if ( $is_muted_selector && $this->is_muted_color( $value ) ) {
				return array(
					'value'      => $value,
					'confidence' => $this->calculate_confidence( $color ) * 0.8, // Lower confidence.
					'sources'    => $this->build_sources_array( $color ),
				);
			}
		}

		return null;
	}

	/**
	 * Check if color is light (high luminance).
	 *
	 * @param string $color Color value.
	 * @return bool
	 */
	private function is_light_color( string $color ): bool {
		$rgb = $this->color_to_rgb( $color );
		if ( ! $rgb ) {
			return false;
		}

		$luminance = ( 0.299 * $rgb[ 'r' ] + 0.587 * $rgb[ 'g' ] + 0.114 * $rgb[ 'b' ] ) / 255;
		return $luminance > 0.8;
	}

	/**
	 * Check if color is dark (low luminance).
	 *
	 * @param string $color Color value.
	 * @return bool
	 */
	private function is_dark_color( string $color ): bool {
		$rgb = $this->color_to_rgb( $color );
		if ( ! $rgb ) {
			return false;
		}

		$luminance = ( 0.299 * $rgb[ 'r' ] + 0.587 * $rgb[ 'g' ] + 0.114 * $rgb[ 'b' ] ) / 255;
		return $luminance < 0.3;
	}

	/**
	 * Check if color is a primary color (saturated, non-gray).
	 *
	 * @param string $color Color value.
	 * @return bool
	 */
	private function is_primary_color( string $color ): bool {
		$rgb = $this->color_to_rgb( $color );
		if ( ! $rgb ) {
			return false;
		}

		// Check if it's gray (all channels similar).
		$max_diff = max( $rgb[ 'r' ], $rgb[ 'g' ], $rgb[ 'b' ] ) - min( $rgb[ 'r' ], $rgb[ 'g' ], $rgb[ 'b' ] );
		return $max_diff > 30; // Not gray if channels differ by more than 30.
	}

	/**
	 * Check if color is muted (mid-luminance gray-ish).
	 *
	 * @param string $color Color value.
	 * @return bool
	 */
	private function is_muted_color( string $color ): bool {
		$rgb = $this->color_to_rgb( $color );
		if ( ! $rgb ) {
			return false;
		}

		$luminance = ( 0.299 * $rgb[ 'r' ] + 0.587 * $rgb[ 'g' ] + 0.114 * $rgb[ 'b' ] ) / 255;
		$max_diff  = max( $rgb[ 'r' ], $rgb[ 'g' ], $rgb[ 'b' ] ) - min( $rgb[ 'r' ], $rgb[ 'g' ], $rgb[ 'b' ] );

		return $luminance > 0.3 && $luminance < 0.7 && $max_diff < 50;
	}

	/**
	 * Convert color string to RGB array.
	 *
	 * @param string $color Color value.
	 * @return array{r: int, g: int, b: int}|null
	 */
	private function color_to_rgb( string $color ): ?array {
		$color = trim( strtolower( $color ) );

		// Hex color.
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color, $m ) ) {
			$hex = $m[ 1 ];
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[ 0 ] . $hex[ 0 ] . $hex[ 1 ] . $hex[ 1 ] . $hex[ 2 ] . $hex[ 2 ];
			}

			return array(
				'r' => hexdec( substr( $hex, 0, 2 ) ),
				'g' => hexdec( substr( $hex, 2, 2 ) ),
				'b' => hexdec( substr( $hex, 4, 2 ) ),
			);
		}

		// RGB/RGBA.
		if ( preg_match( '/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/', $color, $m ) ) {
			return array(
				'r' => (int) $m[ 1 ],
				'g' => (int) $m[ 2 ],
				'b' => (int) $m[ 3 ],
			);
		}

		return null;
	}

	/**
	 * Resolve WordPress preset reference to actual value.
	 *
	 * Handles formats like:
	 * - var:preset|color|base
	 * - var:preset|font-family|manrope
	 * - var(--wp--preset--color--base)
	 *
	 * @param string $value Value that might be a preset reference.
	 * @return string Resolved value or original if not a preset.
	 */
	private function resolve_preset( string $value ): string {
		// Handle var:preset|type|slug format.
		if ( preg_match( '/^var:preset\|([^|]+)\|([^|]+)$/', $value, $matches ) ) {
			$type = $matches[ 1 ];
			$slug = $matches[ 2 ];
			$key  = "{$type}.{$slug}";

			if ( isset( $this->presets[ $key ] ) ) {
				return $this->presets[ $key ];
			}
		}

		// Handle var(--wp--preset--type--slug) format.
		if ( preg_match( '/var\(--wp--preset--([^-]+)--([^)]+)\)/', $value, $matches ) ) {
			$type = $matches[ 1 ];
			$slug = $matches[ 2 ];
			$key  = "{$type}.{$slug}";

			if ( isset( $this->presets[ $key ] ) ) {
				return $this->presets[ $key ];
			}
		}

		return $value;
	}

	/**
	 * Check if a selector is from the main theme.json (not a variation).
	 *
	 * @param string $selector Selector string.
	 * @return bool True if from main theme.json.
	 */
	private function is_main_theme_selector( string $selector ): bool {
		return strpos( $selector, 'variation:' ) === false;
	}

	/**
	 * Normalize typography tokens.
	 *
	 * @return array<string, array>
	 */
	private function normalize_typography(): array {
		$normalized = array();

		// Font families - prioritize main theme.json over variations.
		$families = $this->raw_tokens[ 'fontFamilies' ] ?? array();

		// First, find the main theme.json default font family.
		$main_body_font = $this->find_main_body_font( $families );
		if ( $main_body_font ) {
			$normalized[ 'fontFamily.sans' ] = $main_body_font;
		}

		// Sort remaining by count, but prefer non-preset values when presets are unresolved.
		usort( $families, fn( $a, $b ) => $b[ 'count' ] <=> $a[ 'count' ] );
		$resolved_families = array();
		$unresolved_presets = array();

		foreach ( $families as $family ) {
			$resolved_value = $this->resolve_preset( $family[ 'value' ] );
			if ( $this->is_preset_reference( $family[ 'value' ] ) && $resolved_value === $family[ 'value' ] ) {
				$unresolved_presets[] = $family;
				continue;
			}
			$resolved_families[] = $family;
		}

		$families = array_merge( $resolved_families, $unresolved_presets );

		foreach ( $families as $family ) {
			// Resolve preset references.
			$resolved_value = $this->resolve_preset( $family[ 'value' ] );
			$type           = $this->detect_font_type( $resolved_value );

			if ( $type && ! isset( $normalized[ "fontFamily.{$type}" ] ) ) {
				$normalized[ "fontFamily.{$type}" ] = array(
					'value'      => $resolved_value,
					'confidence' => $this->calculate_confidence( $family ),
					'sources'    => $this->build_sources_array( $family ),
				);
			}
		}

		// Font sizes (build scale 1-6).
		$sizes       = $this->raw_tokens[ 'fontSizes' ] ?? array();
		$size_values = $this->build_font_scale( $sizes );
		foreach ( $size_values as $index => $size ) {
			$key                = 'fontSize.' . ( $index + 1 );
			$normalized[ $key ] = $size;
		}

		// Font weights.
		$weights    = $this->raw_tokens[ 'fontWeights' ] ?? array();
		$weight_map = $this->normalize_font_weights( $weights );
		foreach ( $weight_map as $name => $weight ) {
			$normalized[ "fontWeight.{$name}" ] = $weight;
		}

		// Line heights.
		$line_heights  = $this->raw_tokens[ 'lineHeights' ] ?? array();
		$lh_normalized = $this->normalize_line_heights( $line_heights );
		foreach ( $lh_normalized as $name => $lh ) {
			$normalized[ "lineHeight.{$name}" ] = $lh;
		}

		return $normalized;
	}

	/**
	 * Check if a value is a WordPress preset reference.
	 *
	 * @param string $value Value to check.
	 * @return bool
	 */
	private function is_preset_reference( string $value ): bool {
		return (bool) preg_match( '/^var:preset\|[^|]+\|[^|]+$/', $value )
			|| (bool) preg_match( '/var\(--wp--preset--[^)]+\)/', $value );
	}

	/**
	 * Find the main body font from theme.json styles.typography.fontFamily.
	 *
	 * @param array<array> $families Available font families.
	 * @return array{value: string, confidence: float, sources: array}|null
	 */
	private function find_main_body_font( array $families ): ?array {
		foreach ( $families as $family ) {
			foreach ( $family[ 'sampleSelectors' ] as $selector ) {
				// Only check main theme.json.
				if ( ! $this->is_main_theme_selector( $selector ) ) {
					continue;
				}

				// styles:typography.fontFamily is the global body font.
				if ( preg_match( '/^styles:typography\.fontFamily$/', $selector ) ) {
					$resolved = $this->resolve_preset( $family[ 'value' ] );
					return array(
						'value'      => $resolved,
						'confidence' => 0.95,
						'sources'    => $this->build_sources_array( $family ),
					);
				}
			}
		}

		return null;
	}

	/**
	 * Detect font type (sans, serif, mono).
	 *
	 * @param string $family Font family string.
	 * @return string|null
	 */
	private function detect_font_type( string $family ): ?string {
		$lower = strtolower( $family );

		// Check for mono/code fonts first (most specific).
		if ( preg_match( '/(mono|consolas|courier|menlo|fira\s*code|source\s*code|jetbrains|inconsolata|monaco|ibm\s*plex\s*mono)/i', $lower ) ) {
			return 'mono';
		}

		if ( preg_match( '/(serif|georgia|times|palatino|garamond|literata|playfair|merriweather|lora)/i', $lower ) ) {
			// Check if it's sans-serif.
			if ( preg_match( '/sans-serif/i', $lower ) ) {
				return 'sans';
			}
			return 'serif';
		}

		if ( preg_match( '/(sans|arial|helvetica|roboto|inter|system-ui|manrope|open\s*sans|lato|poppins|nunito)/i', $lower ) ) {
			return 'sans';
		}

		return 'sans'; // Default to sans.
	}

	/**
	 * Build font size scale from raw sizes.
	 *
	 * @param array<array> $sizes Raw font sizes.
	 * @return array<array>
	 */
	private function build_font_scale( array $sizes ): array {
		// Prioritize theme.json fontSizes over CSS values.
		$theme_json_sizes = array();
		$css_sizes        = array();

		foreach ( $sizes as $size ) {
			$is_theme_json = false;
			$selectors     = $size['sampleSelectors'] ?? array();

			if ( is_array( $selectors ) ) {
				foreach ( $selectors as $selector ) {
					if ( strpos( $selector, 'theme.json:settings.typography.fontSizes' ) !== false ) {
						$is_theme_json = true;
						break;
					}
				}
			}

			if ( $is_theme_json ) {
				$theme_json_sizes[] = $size;
			} else {
				$css_sizes[] = $size;
			}
		}

		$use_sizes = count( $theme_json_sizes ) >= 3 ? $theme_json_sizes : $sizes;

		$numeric_sizes = array();
		foreach ( $use_sizes as $size ) {
			$numeric = $this->size_to_px( $size['value'] );
			if ( null !== $numeric ) {
				$numeric_sizes[] = array(
					'original'   => $size,
					'numeric'    => $numeric,
				);
			}
		}

		// Sort by size.
		usort( $numeric_sizes, fn( $a, $b ) => $a[ 'numeric' ] <=> $b[ 'numeric' ] );

		// Remove duplicates and select 6 representative sizes.
		$unique = array();
		$prev   = null;
		foreach ( $numeric_sizes as $size ) {
			$threshold = count( $theme_json_sizes ) >= 3 ? 0.5 : 1.0;
			if ( null === $prev || abs( $size['numeric'] - $prev ) > $threshold ) {
				$unique[] = $size;
				$prev     = $size[ 'numeric' ];
			}
		}

		// Select 6 evenly distributed sizes.
		$count  = count( $unique );
		$scale  = array();
		$target = min( 6, $count );

		if ( $count <= 6 ) {
			$scale = $unique;
		} else {
			$step = ( $count - 1 ) / ( $target - 1 );
			for ( $i = 0; $i < $target; $i++ ) {
				$index   = (int) round( $i * $step );
				$scale[] = $unique[ $index ];
			}
		}

		// Format output.
		return array_map(
			fn( $s ) => array(
				'value'      => $s[ 'original' ][ 'value' ],
				'confidence' => $this->calculate_confidence( $s[ 'original' ] ),
				'sources'    => $this->build_sources_array( $s[ 'original' ] ),
			),
			$scale
		);
	}

	/**
	 * Convert size value to pixels.
	 *
	 * @param string $value Size value.
	 * @return float|null
	 */
	private function size_to_px( string $value ): ?float {
		$value = trim( strtolower( $value ) );

		// px value.
		if ( preg_match( '/^([\d.]+)px$/', $value, $m ) ) {
			return (float) $m[ 1 ];
		}

		// rem value (assume 16px base).
		if ( preg_match( '/^([\d.]+)rem$/', $value, $m ) ) {
			return (float) $m[ 1 ] * 16;
		}

		// em value (assume 16px base).
		if ( preg_match( '/^([\d.]+)em$/', $value, $m ) ) {
			return (float) $m[ 1 ] * 16;
		}

		// clamp(min, preferred, max) - use middle (preferred) value.
		if ( preg_match( '/clamp\s*\(\s*([^,]+),\s*([^,]+),\s*([^)]+)\s*\)/i', $value, $m ) ) {
			// Try preferred value first, then max.
			$preferred = trim( $m[ 2 ] );
			$max       = trim( $m[ 3 ] );

			// If preferred is vw-based, use max instead.
			if ( preg_match( '/vw/', $preferred ) ) {
				return $this->size_to_px( $max );
			}
			return $this->size_to_px( $preferred );
		}

		return null;
	}

	/**
	 * Normalize font weights.
	 *
	 * @param array<array> $weights Raw weights.
	 * @return array<string, array>
	 */
	private function normalize_font_weights( array $weights ): array {
		$normalized = array();
		$mapping    = array(
			'400'    => 'regular',
			'normal' => 'regular',
			'500'    => 'medium',
			'600'    => 'semibold',
			'700'    => 'bold',
			'bold'   => 'bold',
		);

		foreach ( $weights as $weight ) {
			$value = strtolower( trim( $weight[ 'value' ] ) );
			$name  = $mapping[ $value ] ?? null;

			if ( $name && ! isset( $normalized[ $name ] ) ) {
				$normalized[ $name ] = array(
					'value'      => $weight[ 'value' ],
					'confidence' => $this->calculate_confidence( $weight ),
					'sources'    => $this->build_sources_array( $weight ),
				);
			}
		}

		return $normalized;
	}

	/**
	 * Normalize line heights.
	 *
	 * @param array<array> $line_heights Raw line heights.
	 * @return array<string, array>
	 */
	private function normalize_line_heights( array $line_heights ): array {
		$normalized      = array();
		$body_candidate  = null;
		$head_candidate  = null;
		$fallback_head   = null;

		foreach ( $line_heights as $lh ) {
			$selectors   = $lh[ 'sampleSelectors' ] ?? array();
			$is_body     = false;
			$is_heading  = false;

			foreach ( $selectors as $selector ) {
				if ( preg_match( '/^styles:typography\.lineHeight$/', $selector ) || preg_match( '/paragraph|body|caption|content|text/i', $selector ) ) {
					$is_body = true;
				}
				if ( preg_match( '/h[1-6]|elements\.heading|heading|site-title|post-title/i', $selector ) ) {
					$is_heading = true;
				}
			}

			if ( $is_heading && ! $fallback_head ) {
				$fallback_head = $lh;
			}

			if ( $is_body && ! $body_candidate ) {
				$body_candidate = $lh;
			}

			if ( $is_heading && ! $is_body && ! $head_candidate ) {
				$head_candidate = $lh;
			}
		}

		if ( ! $head_candidate ) {
			$head_candidate = $fallback_head;
		}

		if ( ! $body_candidate && ! empty( $line_heights ) ) {
			$body_candidate = $line_heights[0];
		}

		if ( $body_candidate ) {
			$normalized['body'] = array(
				'value'      => $body_candidate[ 'value' ],
				'confidence' => $this->calculate_confidence( $body_candidate ),
				'sources'    => $this->build_sources_array( $body_candidate ),
			);
		}

		if ( $head_candidate ) {
			$normalized['heading'] = array(
				'value'      => $head_candidate[ 'value' ],
				'confidence' => $this->calculate_confidence( $head_candidate ),
				'sources'    => $this->build_sources_array( $head_candidate ),
			);
		}

		return $normalized;
	}

	/**
	 * Normalize spacing into scale.
	 *
	 * @return array<string, array>
	 */
	private function normalize_spacing(): array {
		$spacing = $this->raw_tokens[ 'spacing' ] ?? array();

		// Prioritize theme.json spacingSizes over CSS values.
		$theme_json_spacing = array();
		$css_spacing        = array();

		foreach ( $spacing as $space ) {
			$is_theme_json = false;
			$selectors     = $space[ 'sampleSelectors' ] ?? array();

			if ( is_array( $selectors ) ) {
				foreach ( $selectors as $selector ) {
					if ( strpos( $selector, 'theme.json:settings.spacing.spacingSizes' ) !== false ) {
						$is_theme_json = true;
						break;
					}
				}
			}

			if ( $is_theme_json ) {
				$theme_json_spacing[] = $space;
			} else {
				$css_spacing[] = $space;
			}
		}

		// Use theme.json spacing if we have enough, otherwise fall back to all.
		$use_spacing = count( $theme_json_spacing ) >= 5 ? $theme_json_spacing : $spacing;

		// Convert to numeric and sort.
		$numeric = array();
		foreach ( $use_spacing as $space ) {
			$px = $this->size_to_px( $space[ 'value' ] );
			if ( null !== $px && $px > 0 ) {
				$numeric[] = array(
					'original' => $space,
					'numeric'  => $px,
				);
			}
		}

		usort( $numeric, fn( $a, $b ) => $a[ 'numeric' ] <=> $b[ 'numeric' ] );

		// Remove near-duplicates.
		$unique = array();
		$prev   = null;
		foreach ( $numeric as $space ) {
			if ( null === $prev || abs( $space[ 'numeric' ] - $prev ) > 2 ) {
				$unique[] = $space;
				$prev     = $space[ 'numeric' ];
			}
		}

		// Select 7 representative values.
		$count  = count( $unique );
		$target = min( 7, $count );
		$scale  = array();

		if ( $count <= 7 ) {
			$scale = $unique;
		} else {
			$step = ( $count - 1 ) / ( $target - 1 );
			for ( $i = 0; $i < $target; $i++ ) {
				$index   = (int) round( $i * $step );
				$scale[] = $unique[ $index ];
			}
		}

		$normalized = array();
		foreach ( $scale as $index => $space ) {
			$key                = (string) ( $index + 1 );
			$normalized[ $key ] = array(
				'value'      => $space[ 'original' ][ 'value' ],
				'confidence' => $this->calculate_confidence( $space[ 'original' ] ),
				'sources'    => $this->build_sources_array( $space[ 'original' ] ),
			);
		}

		return $normalized;
	}

	/**
	 * Normalize border radii.
	 *
	 * @return array<string, array>
	 */
	private function normalize_radii(): array {
		$radii = $this->raw_tokens[ 'radii' ] ?? array();
		usort( $radii, fn( $a, $b ) => $b[ 'count' ] <=> $a[ 'count' ] );

		$normalized = array();
		$sizes      = array( 'sm', 'md', 'lg' );
		$index      = 0;

		foreach ( $radii as $radius ) {
			if ( $index >= 3 ) {
				break;
			}

			$normalized[ $sizes[ $index ] ] = array(
				'value'      => $radius[ 'value' ],
				'confidence' => $this->calculate_confidence( $radius ),
				'sources'    => $this->build_sources_array( $radius ),
			);
			++$index;
		}

		return $normalized;
	}

	/**
	 * Normalize shadows.
	 *
	 * @return array<string, array>
	 */
	private function normalize_shadows(): array {
		$shadows = $this->raw_tokens[ 'shadows' ] ?? array();
		usort( $shadows, fn( $a, $b ) => $b[ 'count' ] <=> $a[ 'count' ] );

		$normalized = array();
		$index      = 1;

		foreach ( $shadows as $shadow ) {
			if ( $index > 2 ) {
				break;
			}

			if ( 'none' !== strtolower( trim( $shadow[ 'value' ] ) ) ) {
				$normalized[ (string) $index ] = array(
					'value'      => $shadow[ 'value' ],
					'confidence' => $this->calculate_confidence( $shadow ),
					'sources'    => $this->build_sources_array( $shadow ),
				);
				++$index;
			}
		}

		return $normalized;
	}

	/**
	 * Normalize borders.
	 *
	 * @return array<string, array>
	 */
	private function normalize_borders(): array {
		$borders = $this->raw_tokens[ 'borders' ] ?? array();
		usort( $borders, fn( $a, $b ) => $b[ 'count' ] <=> $a[ 'count' ] );

		$normalized = array();

		foreach ( $borders as $border ) {
			if ( 'none' !== strtolower( trim( $border[ 'value' ] ) ) ) {
				$normalized[ 'default' ] = array(
					'value'      => $border[ 'value' ],
					'confidence' => $this->calculate_confidence( $border ),
					'sources'    => $this->build_sources_array( $border ),
				);
				break;
			}
		}

		return $normalized;
	}

	/**
	 * Normalize breakpoints.
	 *
	 * @return array<string, array>
	 */
	private function normalize_breakpoints(): array {
		$breakpoints = $this->raw_tokens[ 'breakpoints' ] ?? array();

		// Extract min-width values.
		$min_widths = array();
		foreach ( $breakpoints as $bp ) {
			if ( preg_match( '/min-width:\s*([\d.]+)(px|em|rem)/i', $bp[ 'value' ], $m ) ) {
				$px = (float) $m[ 1 ];
				if ( 'em' === $m[ 2 ] || 'rem' === $m[ 2 ] ) {
					$px *= 16;
				}

				$min_widths[] = array(
					'original' => $bp,
					'numeric'  => $px,
				);
			}
		}

		usort( $min_widths, fn( $a, $b ) => $a[ 'numeric' ] <=> $b[ 'numeric' ] );

		// Map to sm, md, lg, xl.
		$sizes      = array( 'sm', 'md', 'lg', 'xl' );
		$normalized = array();

		foreach ( $min_widths as $index => $bp ) {
			if ( $index >= 4 ) {
				break;
			}

			$normalized[ $sizes[ $index ] ] = array(
				'value'      => $bp[ 'original' ][ 'value' ],
				'confidence' => $this->calculate_confidence( $bp[ 'original' ] ),
				'sources'    => $this->build_sources_array( $bp[ 'original' ] ),
			);
		}

		return $normalized;
	}

	/**
	 * Build inventory section.
	 *
	 * @return array<string, mixed>
	 */
	private function build_inventory(): array {
		return array(
			'selectors'       => $this->extract_selectors(),
			'blocks'          => array(
				'used'   => array(),
				'styles' => array(),
			),
			'componentsGuess' => $this->detect_components(),
		);
	}

	/**
	 * Extract selectors from raw tokens.
	 *
	 * @return array<array>
	 */
	private function extract_selectors(): array {
		$selectors = array();
		$seen      = array();

		foreach ( $this->raw_tokens as $category => $tokens ) {
			// Skip presets and layout - they have different structure.
			if ( in_array( $category, array( 'presets', 'layout' ), true ) ) {
				continue;
			}

			// Ensure tokens is an array.
			if ( ! is_array( $tokens ) ) {
				continue;
			}

			foreach ( $tokens as $token ) {
				// Skip malformed tokens.
				if ( ! is_array( $token ) || ! isset( $token[ 'sampleSelectors' ] ) || ! is_array( $token[ 'sampleSelectors' ] ) ) {
					continue;
				}

				foreach ( $token[ 'sampleSelectors' ] as $selector ) {
					if ( isset( $seen[ $selector ] ) ) {
						$selectors[ $seen[ $selector ] ][ 'count' ] += $token[ 'count' ] ?? 1;
						continue;
					}

					$role = $this->determine_selector_role( $selector );

					$seen[ $selector ] = count( $selectors );
					$selectors[]       = array(
						'selector'   => $selector,
						'count'      => $token[ 'count' ] ?? 1,
						'files'      => $token[ 'files' ] ?? array(),
						'likelyRole' => $role,
					);
				}
			}
		}

		// Sort by count.
		usort( $selectors, fn( $a, $b ) => $b[ 'count' ] <=> $a[ 'count' ] );

		return array_slice( $selectors, 0, 50 );
	}

	/**
	 * Determine selector role.
	 *
	 * @param string $selector CSS selector.
	 * @return string
	 */
	private function determine_selector_role( string $selector ): string {
		$lower = strtolower( $selector );

		if ( preg_match( '/(\.btn|\.button|button|submit)/i', $lower ) ) {
			return 'button';
		}

		if ( preg_match( '/(input|textarea|select|\.form)/i', $lower ) ) {
			return 'input';
		}

		if ( preg_match( '/(\.nav|\.menu|navigation)/i', $lower ) ) {
			return 'nav';
		}

		if ( preg_match( '/(\.card|\.panel)/i', $lower ) ) {
			return 'card';
		}

		if ( preg_match( '/^h[1-6]|heading/i', $lower ) ) {
			return 'heading';
		}

		if ( preg_match( '/^a\b|\.link/i', $lower ) ) {
			return 'link';
		}

		if ( preg_match( '/(\.u-|\.is-|\.has-)/i', $lower ) ) {
			return 'utility';
		}

		return 'unknown';
	}

	/**
	 * Detect components from selectors.
	 *
	 * @return array<array>
	 */
	private function detect_components(): array {
		$components = array();

		// Check for Button.
		$button_confidence = $this->calculate_component_confidence( self::BUTTON_SELECTORS );
		if ( $button_confidence > 0.4 ) {
			$components[] = array(
				'name'              => 'Button',
				'confidence'        => $button_confidence,
				'evidenceSelectors' => $this->find_matching_selectors( self::BUTTON_SELECTORS ),
			);
		}

		// Check for Input.
		$input_confidence = $this->calculate_component_confidence( self::INPUT_SELECTORS );
		if ( $input_confidence > 0.4 ) {
			$components[] = array(
				'name'              => 'Input',
				'confidence'        => $input_confidence,
				'evidenceSelectors' => $this->find_matching_selectors( self::INPUT_SELECTORS ),
			);
		}

		// Check for Card.
		$card_confidence = $this->calculate_component_confidence( self::CARD_SELECTORS );
		if ( $card_confidence > 0.4 ) {
			$components[] = array(
				'name'              => 'Card',
				'confidence'        => $card_confidence,
				'evidenceSelectors' => $this->find_matching_selectors( self::CARD_SELECTORS ),
			);
		}

		// Check for Navbar.
		$nav_confidence = $this->calculate_component_confidence( self::NAV_SELECTORS );
		if ( $nav_confidence > 0.4 ) {
			$components[] = array(
				'name'              => 'Navbar',
				'confidence'        => $nav_confidence,
				'evidenceSelectors' => $this->find_matching_selectors( self::NAV_SELECTORS ),
			);
		}

		return $components;
	}

	/**
	 * Calculate component confidence based on selector matches.
	 *
	 * @param array<string> $patterns Selector patterns.
	 * @return float
	 */
	private function calculate_component_confidence( array $patterns ): float {
		$matches    = 0;
		$properties = 0;

		foreach ( $this->raw_tokens as $category => $tokens ) {
			// Skip presets and layout - different structure.
			if ( in_array( $category, array( 'presets', 'layout' ), true ) ) {
				continue;
			}

			if ( ! is_array( $tokens ) ) {
				continue;
			}

			foreach ( $tokens as $token ) {
				if ( ! is_array( $token ) || ! isset( $token[ 'sampleSelectors' ] ) || ! is_array( $token[ 'sampleSelectors' ] ) ) {
					continue;
				}

				foreach ( $token[ 'sampleSelectors' ] as $selector ) {
					foreach ( $patterns as $pattern ) {
						if ( stripos( $selector, $pattern ) !== false ) {
							++$matches;
							$properties += $token[ 'count' ] ?? 1;
							break 2;
						}
					}
				}
			}
		}

		if ( 0 === $matches ) {
			return 0.0;
		}

		// Base confidence on number of matches and property usage.
		$confidence = min( 0.5 + ( $matches * 0.1 ) + ( $properties / 100 ), 0.95 );

		return round( $confidence, 2 );
	}

	/**
	 * Find selectors matching patterns.
	 *
	 * @param array<string> $patterns Patterns to match.
	 * @return array<string>
	 */
	private function find_matching_selectors( array $patterns ): array {
		$matches = array();

		foreach ( $this->raw_tokens as $category => $tokens ) {
			// Skip presets - different structure.
			if ( 'presets' === $category ) {
				continue;
			}

			if ( ! is_array( $tokens ) ) {
				continue;
			}

			foreach ( $tokens as $token ) {
				if ( ! is_array( $token ) || ! isset( $token[ 'sampleSelectors' ] ) || ! is_array( $token[ 'sampleSelectors' ] ) ) {
					continue;
				}

				foreach ( $token[ 'sampleSelectors' ] as $selector ) {
					foreach ( $patterns as $pattern ) {
						if ( stripos( $selector, $pattern ) !== false && ! in_array( $selector, $matches, true ) ) {
							$matches[] = $selector;
							if ( count( $matches ) >= 5 ) {
								return $matches;
							}
						}
					}
				}
			}
		}

		return $matches;
	}

	/**
	 * Build evidence section.
	 *
	 * @return array<string, array>
	 */
	private function build_evidence(): array {
		return array(
			'tokenEvidence'     => array(),
			'componentEvidence' => array(),
		);
	}

	/**
	 * Calculate confidence score for a token.
	 *
	 * @param array{value: string, count: int, files: array, sampleSelectors: array} $token Token data.
	 * @return float
	 */
	private function calculate_confidence( array $token ): float {
		$confidence = 0.5;

		// Boost for theme.json source.
		$selectors = $token[ 'sampleSelectors' ] ?? array();
		if ( ! is_array( $selectors ) ) {
			return $confidence;
		}

		foreach ( $selectors as $selector ) {
			if ( str_starts_with( $selector, 'theme.json:' ) ) {
				return min( 0.95, $confidence + 0.4 );
			}
		}

		// Boost for high count.
		if ( $token[ 'count' ] > 50 ) {
			$confidence += 0.2;
		} elseif ( $token[ 'count' ] > 20 ) {
			$confidence += 0.1;
		}

		// Boost for multiple files.
		if ( count( $token[ 'files' ] ) > 2 ) {
			$confidence += 0.1;
		}

		return min( 0.89, round( $confidence, 2 ) );
	}

	/**
	 * Build sources array for a token.
	 *
	 * @param array{value: string, count: int, files: array, sampleSelectors: array} $token Token data.
	 * @return array<array{type: string, path: string, locator: string}>
	 */
	private function build_sources_array( array $token ): array {
		$sources   = array();
		$selectors = $token[ 'sampleSelectors' ] ?? array();

		if ( ! is_array( $selectors ) ) {
			return $sources;
		}

		foreach ( $selectors as $selector ) {
			if ( str_starts_with( $selector, 'theme.json:' ) ) {
				$sources[] = array(
					'type'    => 'theme.json',
					'path'    => $token[ 'files' ][ 0 ] ?? 'theme.json',
					'locator' => $selector,
				);
			} else {
				$sources[] = array(
					'type'    => 'css',
					'path'    => $token[ 'files' ][ 0 ] ?? '',
					'locator' => $selector,
				);
			}

			if ( count( $sources ) >= 3 ) {
				break;
			}
		}

		return $sources;
	}

	/**
	 * Get relative path from WP content directory.
	 *
	 * @param string $absolute_path Absolute path.
	 * @return string
	 */
	private function get_relative_path( string $absolute_path ): string {
		$wp_content = WP_CONTENT_DIR;
		if ( str_starts_with( $absolute_path, $wp_content ) ) {
			return substr( $absolute_path, strlen( $wp_content ) + 1 );
		}
		return basename( $absolute_path );
	}
}
