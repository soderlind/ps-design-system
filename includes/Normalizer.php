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
		if ( empty( $meta['raw_tokens'] ) ) {
			$job_manager->fail_job( $job_id, 'No raw tokens to normalize.' );
			return;
		}

		try {
			$normalizer = new self( $job_id, $meta['raw_tokens'], $meta );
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
			$meta['extraction_path'] = $file_path;
			$job_manager->update_job_meta( $job_id, $meta );

			// Schedule synthesis.
			$job_manager->schedule_synthesis( $job_id );

		} catch ( \Throwable $e ) {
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
				'strictNoInvent'   => true,
				'preferredNaming'  => 'semantic',
				'targetPlatforms'  => array( 'web' ),
			),
		);
	}

	/**
	 * Build meta section.
	 *
	 * @return array<string, mixed>
	 */
	private function build_meta(): array {
		return $this->meta['meta'] ?? array(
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
		if ( ! empty( $this->meta['theme_json'] ) ) {
			$path = $this->meta['theme_json'];
			$sources['themeJson'] = array(
				'present' => true,
				'path'    => $path,
				'hash'    => file_exists( $path ) ? 'sha256:' . hash_file( 'sha256', $path ) : null,
			);
		}

		// CSS files from chunks.
		$css_files = $this->meta['css_files'] ?? array();
		foreach ( $css_files as $file ) {
			if ( file_exists( $file ) ) {
				$sources['cssFiles'][] = array(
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
		);
	}

	/**
	 * Normalize colors into semantic roles.
	 *
	 * @return array<string, array{value: string, confidence: float, sources: array}>
	 */
	private function normalize_colors(): array {
		$colors     = $this->raw_tokens['colors'] ?? array();
		$normalized = array();

		// Sort by count (most frequent first).
		usort( $colors, fn( $a, $b ) => $b['count'] <=> $a['count'] );

		// Find background (light color on body/html).
		$background = $this->find_color_for_role( $colors, array( 'body', 'html', '.site', '.wp-site-blocks' ), 'light' );
		if ( $background ) {
			$normalized['background'] = $background;
		}

		// Find text (dark color on body/p).
		$text = $this->find_color_for_role( $colors, array( 'body', 'p', '.wp-block-paragraph' ), 'dark' );
		if ( $text ) {
			$normalized['text'] = $text;
		}

		// Find primary (non-gray color on links/buttons).
		$primary = $this->find_color_for_role( $colors, array_merge( self::BUTTON_SELECTORS, array( 'a' ) ), 'primary' );
		if ( $primary ) {
			$normalized['primary'] = $primary;
		}

		// Find primaryHover (hover state of primary).
		$hover = $this->find_color_for_role( $colors, array( ':hover', 'hover' ), 'primary' );
		if ( $hover && ( ! isset( $normalized['primary'] ) || $hover['value'] !== $normalized['primary']['value'] ) ) {
			$normalized['primaryHover'] = $hover;
		}

		// Find border color.
		$border = $this->find_color_for_role( $colors, array( 'border' ), 'muted' );
		if ( $border ) {
			$normalized['border'] = $border;
		}

		// Find surface (card/panel background).
		$surface = $this->find_color_for_role( $colors, self::CARD_SELECTORS, 'light' );
		if ( $surface ) {
			$normalized['surface'] = $surface;
		}

		// Find muted text.
		$muted = $this->find_muted_color( $colors, $normalized );
		if ( $muted ) {
			$normalized['muted'] = $muted;
		}

		return $normalized;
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
			foreach ( $color['sampleSelectors'] as $sample ) {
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
				'light'   => $this->is_light_color( $color['value'] ),
				'dark'    => $this->is_dark_color( $color['value'] ),
				'primary' => $this->is_primary_color( $color['value'] ),
				'muted'   => $this->is_muted_color( $color['value'] ),
				default   => true,
			};

			if ( $is_valid ) {
				return array(
					'value'      => $color['value'],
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
			$value = $color['value'];
			foreach ( $normalized as $norm ) {
				if ( $norm['value'] === $value ) {
					continue 2;
				}
			}

			// Check for muted-like selectors.
			$is_muted_selector = false;
			foreach ( $color['sampleSelectors'] as $sample ) {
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

		$luminance = ( 0.299 * $rgb['r'] + 0.587 * $rgb['g'] + 0.114 * $rgb['b'] ) / 255;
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

		$luminance = ( 0.299 * $rgb['r'] + 0.587 * $rgb['g'] + 0.114 * $rgb['b'] ) / 255;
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
		$max_diff = max( $rgb['r'], $rgb['g'], $rgb['b'] ) - min( $rgb['r'], $rgb['g'], $rgb['b'] );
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

		$luminance = ( 0.299 * $rgb['r'] + 0.587 * $rgb['g'] + 0.114 * $rgb['b'] ) / 255;
		$max_diff  = max( $rgb['r'], $rgb['g'], $rgb['b'] ) - min( $rgb['r'], $rgb['g'], $rgb['b'] );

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
			$hex = $m[1];
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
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
				'r' => (int) $m[1],
				'g' => (int) $m[2],
				'b' => (int) $m[3],
			);
		}

		return null;
	}

	/**
	 * Normalize typography tokens.
	 *
	 * @return array<string, array>
	 */
	private function normalize_typography(): array {
		$normalized = array();

		// Font families.
		$families = $this->raw_tokens['fontFamilies'] ?? array();
		usort( $families, fn( $a, $b ) => $b['count'] <=> $a['count'] );

		foreach ( $families as $family ) {
			$type = $this->detect_font_type( $family['value'] );
			if ( $type && ! isset( $normalized["fontFamily.{$type}"] ) ) {
				$normalized["fontFamily.{$type}"] = array(
					'value'      => $family['value'],
					'confidence' => $this->calculate_confidence( $family ),
					'sources'    => $this->build_sources_array( $family ),
				);
			}
		}

		// Font sizes (build scale 1-6).
		$sizes = $this->raw_tokens['fontSizes'] ?? array();
		$size_values = $this->build_font_scale( $sizes );
		foreach ( $size_values as $index => $size ) {
			$key = 'fontSize.' . ( $index + 1 );
			$normalized[ $key ] = $size;
		}

		// Font weights.
		$weights = $this->raw_tokens['fontWeights'] ?? array();
		$weight_map = $this->normalize_font_weights( $weights );
		foreach ( $weight_map as $name => $weight ) {
			$normalized["fontWeight.{$name}"] = $weight;
		}

		// Line heights.
		$line_heights = $this->raw_tokens['lineHeights'] ?? array();
		$lh_normalized = $this->normalize_line_heights( $line_heights );
		foreach ( $lh_normalized as $name => $lh ) {
			$normalized["lineHeight.{$name}"] = $lh;
		}

		return $normalized;
	}

	/**
	 * Detect font type (sans, serif, mono).
	 *
	 * @param string $family Font family string.
	 * @return string|null
	 */
	private function detect_font_type( string $family ): ?string {
		$lower = strtolower( $family );

		if ( preg_match( '/(mono|consolas|courier|menlo|source code)/i', $lower ) ) {
			return 'mono';
		}

		if ( preg_match( '/(serif|georgia|times|palatino|garamond)/i', $lower ) ) {
			// Check if it's sans-serif.
			if ( preg_match( '/sans-serif/i', $lower ) ) {
				return 'sans';
			}
			return 'serif';
		}

		if ( preg_match( '/(sans|arial|helvetica|roboto|inter|system-ui)/i', $lower ) ) {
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
		// Convert to numeric values for sorting.
		$numeric_sizes = array();
		foreach ( $sizes as $size ) {
			$numeric = $this->size_to_px( $size['value'] );
			if ( null !== $numeric ) {
				$numeric_sizes[] = array(
					'original'   => $size,
					'numeric'    => $numeric,
				);
			}
		}

		// Sort by size.
		usort( $numeric_sizes, fn( $a, $b ) => $a['numeric'] <=> $b['numeric'] );

		// Remove duplicates and select 6 representative sizes.
		$unique = array();
		$prev   = null;
		foreach ( $numeric_sizes as $size ) {
			if ( null === $prev || abs( $size['numeric'] - $prev ) > 2 ) {
				$unique[] = $size;
				$prev     = $size['numeric'];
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
				'value'      => $s['original']['value'],
				'confidence' => $this->calculate_confidence( $s['original'] ),
				'sources'    => $this->build_sources_array( $s['original'] ),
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
			return (float) $m[1];
		}

		// rem value (assume 16px base).
		if ( preg_match( '/^([\d.]+)rem$/', $value, $m ) ) {
			return (float) $m[1] * 16;
		}

		// em value (assume 16px base).
		if ( preg_match( '/^([\d.]+)em$/', $value, $m ) ) {
			return (float) $m[1] * 16;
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
			'400'      => 'regular',
			'normal'   => 'regular',
			'500'      => 'medium',
			'600'      => 'semibold',
			'700'      => 'bold',
			'bold'     => 'bold',
		);

		foreach ( $weights as $weight ) {
			$value = strtolower( trim( $weight['value'] ) );
			$name  = $mapping[ $value ] ?? null;

			if ( $name && ! isset( $normalized[ $name ] ) ) {
				$normalized[ $name ] = array(
					'value'      => $weight['value'],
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
		$normalized = array();

		foreach ( $line_heights as $lh ) {
			// Determine if it's for body or heading based on selectors.
			$is_heading = false;
			foreach ( $lh['sampleSelectors'] as $selector ) {
				if ( preg_match( '/h[1-6]|heading/i', $selector ) ) {
					$is_heading = true;
					break;
				}
			}

			$key = $is_heading ? 'heading' : 'body';

			if ( ! isset( $normalized[ $key ] ) ) {
				$normalized[ $key ] = array(
					'value'      => $lh['value'],
					'confidence' => $this->calculate_confidence( $lh ),
					'sources'    => $this->build_sources_array( $lh ),
				);
			}
		}

		return $normalized;
	}

	/**
	 * Normalize spacing into scale.
	 *
	 * @return array<string, array>
	 */
	private function normalize_spacing(): array {
		$spacing = $this->raw_tokens['spacing'] ?? array();

		// Convert to numeric and sort.
		$numeric = array();
		foreach ( $spacing as $space ) {
			$px = $this->size_to_px( $space['value'] );
			if ( null !== $px && $px > 0 ) {
				$numeric[] = array(
					'original' => $space,
					'numeric'  => $px,
				);
			}
		}

		usort( $numeric, fn( $a, $b ) => $a['numeric'] <=> $b['numeric'] );

		// Remove near-duplicates.
		$unique = array();
		$prev   = null;
		foreach ( $numeric as $space ) {
			if ( null === $prev || abs( $space['numeric'] - $prev ) > 2 ) {
				$unique[] = $space;
				$prev     = $space['numeric'];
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
			$key = (string) ( $index + 1 );
			$normalized[ $key ] = array(
				'value'      => $space['original']['value'],
				'confidence' => $this->calculate_confidence( $space['original'] ),
				'sources'    => $this->build_sources_array( $space['original'] ),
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
		$radii = $this->raw_tokens['radii'] ?? array();
		usort( $radii, fn( $a, $b ) => $b['count'] <=> $a['count'] );

		$normalized = array();
		$sizes      = array( 'sm', 'md', 'lg' );
		$index      = 0;

		foreach ( $radii as $radius ) {
			if ( $index >= 3 ) {
				break;
			}

			$normalized[ $sizes[ $index ] ] = array(
				'value'      => $radius['value'],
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
		$shadows = $this->raw_tokens['shadows'] ?? array();
		usort( $shadows, fn( $a, $b ) => $b['count'] <=> $a['count'] );

		$normalized = array();
		$index      = 1;

		foreach ( $shadows as $shadow ) {
			if ( $index > 2 ) {
				break;
			}

			if ( 'none' !== strtolower( trim( $shadow['value'] ) ) ) {
				$normalized[ (string) $index ] = array(
					'value'      => $shadow['value'],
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
		$borders = $this->raw_tokens['borders'] ?? array();
		usort( $borders, fn( $a, $b ) => $b['count'] <=> $a['count'] );

		$normalized = array();

		foreach ( $borders as $border ) {
			if ( 'none' !== strtolower( trim( $border['value'] ) ) ) {
				$normalized['default'] = array(
					'value'      => $border['value'],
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
		$breakpoints = $this->raw_tokens['breakpoints'] ?? array();

		// Extract min-width values.
		$min_widths = array();
		foreach ( $breakpoints as $bp ) {
			if ( preg_match( '/min-width:\s*([\d.]+)(px|em|rem)/i', $bp['value'], $m ) ) {
				$px = (float) $m[1];
				if ( 'em' === $m[2] || 'rem' === $m[2] ) {
					$px *= 16;
				}

				$min_widths[] = array(
					'original' => $bp,
					'numeric'  => $px,
				);
			}
		}

		usort( $min_widths, fn( $a, $b ) => $a['numeric'] <=> $b['numeric'] );

		// Map to sm, md, lg, xl.
		$sizes      = array( 'sm', 'md', 'lg', 'xl' );
		$normalized = array();

		foreach ( $min_widths as $index => $bp ) {
			if ( $index >= 4 ) {
				break;
			}

			$normalized[ $sizes[ $index ] ] = array(
				'value'      => $bp['original']['value'],
				'confidence' => $this->calculate_confidence( $bp['original'] ),
				'sources'    => $this->build_sources_array( $bp['original'] ),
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
			foreach ( $tokens as $token ) {
				foreach ( $token['sampleSelectors'] as $selector ) {
					if ( isset( $seen[ $selector ] ) ) {
						$selectors[ $seen[ $selector ] ]['count'] += $token['count'];
						continue;
					}

					$role = $this->determine_selector_role( $selector );

					$seen[ $selector ]    = count( $selectors );
					$selectors[] = array(
						'selector'   => $selector,
						'count'      => $token['count'],
						'files'      => $token['files'],
						'likelyRole' => $role,
					);
				}
			}
		}

		// Sort by count.
		usort( $selectors, fn( $a, $b ) => $b['count'] <=> $a['count'] );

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
			foreach ( $tokens as $token ) {
				foreach ( $token['sampleSelectors'] as $selector ) {
					foreach ( $patterns as $pattern ) {
						if ( stripos( $selector, $pattern ) !== false ) {
							++$matches;
							$properties += $token['count'];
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

		foreach ( $this->raw_tokens as $tokens ) {
			foreach ( $tokens as $token ) {
				foreach ( $token['sampleSelectors'] as $selector ) {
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
		foreach ( $token['sampleSelectors'] as $selector ) {
			if ( str_starts_with( $selector, 'theme.json:' ) ) {
				return min( 0.95, $confidence + 0.4 );
			}
		}

		// Boost for high count.
		if ( $token['count'] > 50 ) {
			$confidence += 0.2;
		} elseif ( $token['count'] > 20 ) {
			$confidence += 0.1;
		}

		// Boost for multiple files.
		if ( count( $token['files'] ) > 2 ) {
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
		$sources = array();

		foreach ( $token['sampleSelectors'] as $selector ) {
			if ( str_starts_with( $selector, 'theme.json:' ) ) {
				$sources[] = array(
					'type'    => 'theme.json',
					'path'    => $token['files'][0] ?? 'theme.json',
					'locator' => $selector,
				);
			} else {
				$sources[] = array(
					'type'    => 'css',
					'path'    => $token['files'][0] ?? '',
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
