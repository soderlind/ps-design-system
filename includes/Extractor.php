<?php
/**
 * Theme extractor with chunked processing.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

use Sabberworm\CSS\Parser as CSSParser;
use Sabberworm\CSS\CSSList\Document;
use Sabberworm\CSS\RuleSet\DeclarationBlock;
use Sabberworm\CSS\Rule\Rule;
use Sabberworm\CSS\Value\Color;
use Sabberworm\CSS\Value\Size;
use Sabberworm\CSS\Value\CSSString;
use Sabberworm\CSS\Value\URL;
use Sabberworm\CSS\Property\AtRule;
use Sabberworm\CSS\CSSList\AtRuleBlockList;

/**
 * Extracts design tokens from WordPress themes.
 */
class Extractor {

	/**
	 * Files per chunk for CSS processing.
	 */
	private const FILES_PER_CHUNK = 5;

	/**
	 * Maximum inline CSS size (bytes) before switching to streaming parsing.
	 */
	private const MAX_CSS_INLINE_BYTES = 1048576;

	/**
	 * Job ID.
	 */
	private int $job_id;

	/**
	 * Theme slug.
	 */
	private string $theme_slug;

	/**
	 * Extraction scope.
	 */
	private string $scope;

	/**
	 * Theme directory path.
	 */
	private string $theme_dir;

	/**
	 * Child theme directory path (if applicable).
	 */
	private ?string $child_theme_dir = null;

	/**
	 * Constructor.
	 *
	 * @param int    $job_id     Job ID.
	 * @param string $theme_slug Theme slug.
	 * @param string $scope      Extraction scope.
	 */
	public function __construct( int $job_id, string $theme_slug, string $scope ) {
		$this->job_id     = $job_id;
		$this->theme_slug = $theme_slug;
		$this->scope      = $scope;

		// Determine theme directories.
		$this->resolve_theme_paths();
	}

	/**
	 * Resolve theme and child theme paths.
	 */
	private function resolve_theme_paths(): void {
		$theme = wp_get_theme( $this->theme_slug );

		if ( ! $theme->exists() ) {
			throw new \RuntimeException( "Theme '{$this->theme_slug}' not found." );
		}

		$this->theme_dir = $theme->get_stylesheet_directory();

		// Check if this is a child theme.
		if ( $theme->parent() ) {
			$this->child_theme_dir = $this->theme_dir;
			$this->theme_dir       = $theme->parent()->get_stylesheet_directory();
		}
	}

	/**
	 * Build manifest of files to extract.
	 *
	 * @return array{chunks: array<array<string>>, theme_json: ?string, meta: array<string, mixed>}
	 */
	public function build_manifest(): array {
		$files = array();

		// Collect CSS files.
		$css_files = $this->discover_css_files();
		$files     = array_merge( $files, $css_files );

		// Create chunks.
		$chunks = array_chunk( $files, self::FILES_PER_CHUNK );

		// Build meta.
		$theme = wp_get_theme( $this->theme_slug );
		$meta  = array(
			'schemaVersion' => '1.0',
			'generatedAt'   => gmdate( 'c' ),
			'theme'         => array(
				'name'         => $theme->get( 'Name' ),
				'version'      => $theme->get( 'Version' ),
				'author'       => $theme->get( 'Author' ),
				'stylesheet'   => $theme->get_stylesheet(),
				'template'     => $theme->get_template(),
				'isChildTheme' => null !== $this->child_theme_dir,
				'paths'        => array(
					'themeRoot'      => $this->theme_dir,
					'childThemeRoot' => $this->child_theme_dir,
				),
			),
			'site'          => array(
				'wpVersion'  => get_bloginfo( 'version' ),
				'phpVersion' => PHP_VERSION,
				'locale'     => get_locale(),
			),
			'scope'         => $this->scope,
		);

		// Check for theme.json.
		$theme_json_path = null;
		if ( $this->child_theme_dir && file_exists( $this->child_theme_dir . '/theme.json' ) ) {
			$theme_json_path = $this->child_theme_dir . '/theme.json';
		} elseif ( file_exists( $this->theme_dir . '/theme.json' ) ) {
			$theme_json_path = $this->theme_dir . '/theme.json';
		}

		// Discover style variations (styles/*.json).
		$style_variations = $this->discover_style_variations();

		return array(
			'chunks'           => $chunks,
			'theme_json'       => $theme_json_path,
			'style_variations' => $style_variations,
			'meta'             => $meta,
			'css_files'        => $css_files,
		);
	}

	/**
	 * Discover style variation JSON files.
	 *
	 * @return array<string>
	 */
	private function discover_style_variations(): array {
		$variations = array();

		// Check styles directory in theme.
		$styles_dir = $this->theme_dir . '/styles';
		if ( is_dir( $styles_dir ) ) {
			$variations = array_merge( $variations, $this->find_json_in_directory( $styles_dir ) );
		}

		// Check child theme styles directory.
		if ( $this->child_theme_dir ) {
			$child_styles_dir = $this->child_theme_dir . '/styles';
			if ( is_dir( $child_styles_dir ) ) {
				$variations = array_merge( $variations, $this->find_json_in_directory( $child_styles_dir ) );
			}
		}

		return array_unique( $variations );
	}

	/**
	 * Find JSON files in a directory (non-recursive for styles).
	 *
	 * @param string $directory Directory path.
	 * @return array<string>
	 */
	private function find_json_in_directory( string $directory ): array {
		$files = array();

		if ( ! is_dir( $directory ) ) {
			return $files;
		}

		$iterator = new \DirectoryIterator( $directory );
		foreach ( $iterator as $file ) {
			if ( $file->isDot() || $file->isDir() ) {
				continue;
			}

			if ( 'json' === strtolower( $file->getExtension() ) ) {
				$files[] = $file->getPathname();
			}
		}

		return $files;
	}

	/**
	 * Discover CSS files in theme directories.
	 *
	 * @return array<string>
	 */
	private function discover_css_files(): array {
		$files = array();

		// Always include style.css.
		$style_css = $this->theme_dir . '/style.css';
		if ( file_exists( $style_css ) ) {
			$files[] = $style_css;
		}

		// Child theme style.css.
		if ( $this->child_theme_dir ) {
			$child_style = $this->child_theme_dir . '/style.css';
			if ( file_exists( $child_style ) ) {
				$files[] = $child_style;
			}
		}

		// Common CSS directories.
		$css_dirs = array( 'assets/css', 'css', 'dist', 'build', 'assets/dist' );

		foreach ( $css_dirs as $dir ) {
			$files = array_merge(
				$files,
				$this->find_css_in_directory( $this->theme_dir . '/' . $dir )
			);

			if ( $this->child_theme_dir ) {
				$files = array_merge(
					$files,
					$this->find_css_in_directory( $this->child_theme_dir . '/' . $dir )
				);
			}
		}

		// Remove duplicates and non-existent files.
		$files = array_unique( $files );
		$files = array_filter( $files, 'file_exists' );

		return array_values( $files );
	}

	/**
	 * Find CSS files in a directory.
	 *
	 * @param string $directory Directory path.
	 * @return array<string>
	 */
	private function find_css_in_directory( string $directory ): array {
		if ( ! is_dir( $directory ) ) {
			return array();
		}

		$files    = array();
		$minified = array();
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $directory, \RecursiveDirectoryIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::LEAVES_ONLY
		);

		foreach ( $iterator as $file ) {
			if ( $file->isFile() && 'css' === strtolower( $file->getExtension() ) ) {
				// Skip vendor/minified files unless they're the only option.
				$filename = $file->getFilename();
				if ( preg_match( '/(vendor|node_modules|\.min\.css)/i', $file->getPathname() ) ) {
					$minified[] = $file->getPathname();
				} else {
					$files[] = $file->getPathname();
				}
			}
		}

		if ( empty( $files ) && ! empty( $minified ) ) {
			return $minified;
		}

		return $files;
	}

	/**
	 * Process a single chunk of CSS files.
	 *
	 * @param int $job_id      Job ID.
	 * @param int $chunk_index Chunk index.
	 */
	public static function process_chunk( int $job_id, int $chunk_index ): void {
		$job_manager = Job_Manager::get_instance();
		$job         = $job_manager->get_job( $job_id );

		if ( ! $job ) {
			return;
		}

		$meta = $job_manager->get_job_meta( $job_id );
		if ( empty( $meta[ 'chunks' ] ) || ! isset( $meta[ 'chunks' ][ $chunk_index ] ) ) {
			$job_manager->fail_job( $job_id, "Invalid chunk index: {$chunk_index}" );
			return;
		}

		try {
			$extractor   = new self( $job_id, $job->theme_slug, $job->scope );
			$chunk_files = $meta[ 'chunks' ][ $chunk_index ];

			// Process this chunk.
			$chunk_tokens = $extractor->extract_from_files( $chunk_files );

			// Merge with existing raw tokens.
			$raw_tokens = $meta[ 'raw_tokens' ] ?? array();
			$raw_tokens = $extractor->merge_raw_tokens( $raw_tokens, $chunk_tokens );

			// If first chunk, also process theme.json and style variations.
			if ( 0 === $chunk_index ) {
				// Process main theme.json.
				if ( ! empty( $meta[ 'theme_json' ] ) ) {
					$theme_json_tokens = $extractor->extract_from_theme_json( $meta[ 'theme_json' ] );
					$raw_tokens        = $extractor->merge_raw_tokens( $raw_tokens, $theme_json_tokens );
				}

				// Process style variations (styles/*.json).
				if ( ! empty( $meta[ 'style_variations' ] ) ) {
					foreach ( $meta[ 'style_variations' ] as $variation_path ) {
						$variation_tokens = $extractor->extract_from_style_variation( $variation_path );
						$raw_tokens       = $extractor->merge_raw_tokens( $raw_tokens, $variation_tokens );
					}
				}
			}

			// Update meta with merged tokens.
			$meta[ 'raw_tokens' ] = $raw_tokens;
			$job_manager->update_job_meta( $job_id, $meta );

			// Schedule next chunk or normalization.
			$job_manager->schedule_next_chunk( $job_id, $chunk_index );

		} catch (\Throwable $e) {
			error_log( 'PS Design System Extractor error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
			error_log( 'Stack trace: ' . $e->getTraceAsString() );
			$job_manager->fail_job( $job_id, $e->getMessage() );
		}
	}

	/**
	 * Extract tokens from CSS files.
	 *
	 * @param array<string> $files File paths.
	 * @return array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>>
	 */
	public function extract_from_files( array $files ): array {
		$tokens = array(
			'colors'       => array(),
			'fontFamilies' => array(),
			'fontSizes'    => array(),
			'fontWeights'  => array(),
			'lineHeights'  => array(),
			'spacing'      => array(),
			'radii'        => array(),
			'shadows'      => array(),
			'borders'      => array(),
			'breakpoints'  => array(),
			'layout'       => array(),
			'presets'      => array(),
		);

		foreach ( $files as $file_path ) {
			if ( ! file_exists( $file_path ) ) {
				continue;
			}

			$relative_path = $this->get_relative_path( $file_path );
			$filesize      = filesize( $file_path );
			if ( false === $filesize ) {
				continue;
			}

			if ( $filesize > self::MAX_CSS_INLINE_BYTES ) {
				$file_tokens = $this->parse_css_streaming( $file_path, $relative_path );
			} else {
				$css_content = file_get_contents( $file_path );
				if ( false === $css_content ) {
					continue;
				}
				$file_tokens = $this->parse_css( $css_content, $relative_path );
			}

			$tokens = $this->merge_raw_tokens( $tokens, $file_tokens );
		}

		return $tokens;
	}

	/**
	 * Parse CSS content and extract tokens.
	 *
	 * @param string $css_content  CSS content.
	 * @param string $relative_path Relative file path.
	 * @return array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>>
	 */
	private function parse_css( string $css_content, string $relative_path ): array {
		$tokens = array(
			'colors'       => array(),
			'fontFamilies' => array(),
			'fontSizes'    => array(),
			'fontWeights'  => array(),
			'lineHeights'  => array(),
			'spacing'      => array(),
			'radii'        => array(),
			'shadows'      => array(),
			'borders'      => array(),
			'breakpoints'  => array(),
			'layout'       => array(),
			'presets'      => array(),
		);

		try {
			$parser   = new CSSParser( $css_content );
			$document = $parser->parse();

			$this->extract_from_document( $document, $relative_path, $tokens, '' );

		} catch (\Throwable $e) {
			// If parsing fails, fall back to regex extraction.
			$tokens = $this->extract_with_regex( $css_content, $relative_path );
		}

		return $tokens;
	}

	/**
	 * Extract tokens from parsed CSS document.
	 *
	 * @param Document                                                                                                    $document      CSS document.
	 * @param string                                                                                                      $relative_path File path.
	 * @param array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>> &$tokens       Tokens array.
	 * @param string                                                                                                      $media_query   Current media query context.
	 */
	private function extract_from_document( $document, string $relative_path, array &$tokens, string $media_query ): void {
		foreach ( $document->getContents() as $item ) {
			// Handle media queries.
			if ( $item instanceof AtRuleBlockList && 'media' === $item->atRuleName() ) {
				$query = $item->atRuleArgs();
				if ( is_string( $query ) ) {
					$this->add_token( $tokens[ 'breakpoints' ], $query, $relative_path, '@media' );
				}

				// Recurse into media query contents.
				$this->extract_from_document( $item, $relative_path, $tokens, $query );
				continue;
			}

			// Handle declaration blocks (selectors with rules).
			if ( $item instanceof DeclarationBlock ) {
				$selectors = $item->getSelectors();
				if ( empty( $selectors ) ) {
					continue;
				}

				foreach ( $selectors as $selector ) {
					$selector_text = (string) $selector;
					foreach ( $item->getRules() as $rule ) {
						$this->extract_from_rule( $rule, $relative_path, $selector_text, $tokens );
					}
				}
			}
		}
	}

	/**
	 * Extract tokens from a CSS rule.
	 *
	 * @param Rule                                                                                                         $rule          CSS rule.
	 * @param string                                                                                                       $relative_path File path.
	 * @param string                                                                                                       $selector      CSS selector.
	 * @param array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>> &$tokens       Tokens array.
	 */
	private function extract_from_rule( Rule $rule, string $relative_path, string $selector, array &$tokens ): void {
		$property = strtolower( $rule->getRule() );
		$value    = (string) $rule->getValue();

		// Normalize value.
		$value = trim( $value );
		if ( empty( $value ) || 'inherit' === $value || 'initial' === $value || 'unset' === $value ) {
			return;
		}

		// Color properties.
		$color_props = array( 'color', 'background-color', 'border-color', 'outline-color', 'fill', 'stroke' );
		if ( in_array( $property, $color_props, true ) || str_contains( $property, 'color' ) ) {
			$colors = $this->extract_colors_from_value( $value );
			foreach ( $colors as $color ) {
				$this->add_token( $tokens[ 'colors' ], $color, $relative_path, "{$selector} {$property}" );
			}
		}

		// Font family.
		if ( 'font-family' === $property ) {
			$this->add_token( $tokens[ 'fontFamilies' ], $value, $relative_path, "{$selector} font-family" );
		}

		// Font size.
		if ( 'font-size' === $property ) {
			$this->add_token( $tokens[ 'fontSizes' ], $value, $relative_path, "{$selector} font-size" );
		}

		// Font weight.
		if ( 'font-weight' === $property ) {
			$this->add_token( $tokens[ 'fontWeights' ], $value, $relative_path, "{$selector} font-weight" );
		}

		// Line height.
		if ( 'line-height' === $property ) {
			$this->add_token( $tokens[ 'lineHeights' ], $value, $relative_path, "{$selector} line-height" );
		}

		// Spacing (padding, margin, gap).
		$spacing_props = array( 'padding', 'margin', 'gap', 'row-gap', 'column-gap' );
		$is_spacing    = in_array( $property, $spacing_props, true )
			|| str_starts_with( $property, 'padding-' )
			|| str_starts_with( $property, 'margin-' );

		if ( $is_spacing ) {
			$spacing_values = $this->extract_spacing_values( $value );
			foreach ( $spacing_values as $spacing ) {
				$this->add_token( $tokens[ 'spacing' ], $spacing, $relative_path, "{$selector} {$property}" );
			}
		}

		// Border radius.
		if ( 'border-radius' === $property || str_starts_with( $property, 'border-' ) && str_ends_with( $property, '-radius' ) ) {
			$this->add_token( $tokens[ 'radii' ], $value, $relative_path, "{$selector} {$property}" );
		}

		// Box shadow.
		if ( 'box-shadow' === $property ) {
			$this->add_token( $tokens[ 'shadows' ], $value, $relative_path, "{$selector} box-shadow" );
		}

		// Border.
		if ( 'border' === $property || preg_match( '/^border-(top|right|bottom|left)$/', $property ) ) {
			$this->add_token( $tokens[ 'borders' ], $value, $relative_path, "{$selector} {$property}" );
		}
	}

	/**
	 * Extract color values from a CSS value string.
	 *
	 * @param string $value CSS value.
	 * @return array<string>
	 */
	private function extract_colors_from_value( string $value ): array {
		$colors = array();

		// Hex colors.
		if ( preg_match_all( '/#[0-9a-fA-F]{3,8}/', $value, $matches ) ) {
			$colors = array_merge( $colors, array_map( 'strtolower', $matches[ 0 ] ) );
		}

		// RGB/RGBA.
		if ( preg_match_all( '/rgba?\([^)]+\)/i', $value, $matches ) ) {
			$colors = array_merge( $colors, $matches[ 0 ] );
		}

		// HSL/HSLA.
		if ( preg_match_all( '/hsla?\([^)]+\)/i', $value, $matches ) ) {
			$colors = array_merge( $colors, $matches[ 0 ] );
		}

		// Named colors (common ones).
		$named = array( 'transparent', 'currentcolor', 'white', 'black' );
		$lower = strtolower( $value );
		if ( in_array( $lower, $named, true ) ) {
			$colors[] = $lower;
		}

		return array_unique( $colors );
	}

	/**
	 * Extract individual spacing values from shorthand.
	 *
	 * @param string $value CSS value.
	 * @return array<string>
	 */
	private function extract_spacing_values( string $value ): array {
		$values = array();

		if ( preg_match_all( '/(calc\([^)]*\)|var\([^)]*\)|-?\d*\.?\d+(?:px|rem|em|%|vh|vw|vmin|vmax)|0)/i', $value, $matches ) ) {
			foreach ( $matches[ 0 ] as $part ) {
				$part = trim( $part );
				if ( '' === $part || '0' === $part || 'auto' === $part ) {
					continue;
				}
				$values[] = $part;
			}
		}

		if ( empty( $values ) ) {
			$parts = preg_split( '/\s+/', $value );
			foreach ( $parts as $part ) {
				$part = trim( $part );
				if ( '' !== $part && '0' !== $part && 'auto' !== $part ) {
					$values[] = $part;
				}
			}
		}

		return array_values( array_unique( $values ) );
	}

	/**
	 * Stream and parse CSS content for large files.
	 *
	 * @param string $file_path     File path.
	 * @param string $relative_path Relative file path.
	 * @return array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>>
	 */
	private function parse_css_streaming( string $file_path, string $relative_path ): array {
		$tokens = array(
			'colors'       => array(),
			'fontFamilies' => array(),
			'fontSizes'    => array(),
			'fontWeights'  => array(),
			'lineHeights'  => array(),
			'spacing'      => array(),
			'radii'        => array(),
			'shadows'      => array(),
			'borders'      => array(),
			'breakpoints'  => array(),
			'layout'       => array(),
			'presets'      => array(),
		);

		$handle = fopen( $file_path, 'rb' );
		if ( false === $handle ) {
			return $tokens;
		}

		$carry = '';
		while ( ! feof( $handle ) ) {
			$chunk = fread( $handle, 262144 );
			if ( false === $chunk ) {
				break;
			}

			$buffer = $carry . $chunk;
			$this->extract_with_regex_buffer( $buffer, $relative_path, $tokens );

			// Keep a small tail to handle tokens that span chunk boundaries.
			$carry = substr( $buffer, -2048 );
		}

		fclose( $handle );

		return $tokens;
	}

	/**
	 * Extract regex-based tokens from a buffer into an existing token collection.
	 *
	 * @param string                                                                                                       $buffer        CSS buffer.
	 * @param string                                                                                                       $relative_path File path.
	 * @param array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>> &$tokens       Tokens array.
	 */
	private function extract_with_regex_buffer( string $buffer, string $relative_path, array &$tokens ): void {
		// Colors.
		if ( preg_match_all( '/#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)|hsla?\([^)]+\)/i', $buffer, $matches ) ) {
			foreach ( $matches[ 0 ] as $color ) {
				$this->add_token( $tokens[ 'colors' ], strtolower( $color ), $relative_path, 'regex' );
			}
		}

		// Font families.
		if ( preg_match_all( '/font-family\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $family ) {
				$this->add_token( $tokens[ 'fontFamilies' ], trim( $family ), $relative_path, 'regex' );
			}
		}

		// Font sizes.
		if ( preg_match_all( '/font-size\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $size ) {
				$this->add_token( $tokens[ 'fontSizes' ], trim( $size ), $relative_path, 'regex' );
			}
		}

		// Font weights.
		if ( preg_match_all( '/font-weight\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $weight ) {
				$this->add_token( $tokens[ 'fontWeights' ], trim( $weight ), $relative_path, 'regex' );
			}
		}

		// Line heights.
		if ( preg_match_all( '/line-height\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $height ) {
				$this->add_token( $tokens[ 'lineHeights' ], trim( $height ), $relative_path, 'regex' );
			}
		}

		// Spacing values.
		if ( preg_match_all( '/(?:padding|margin|gap|row-gap|column-gap)\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $spacing ) {
				foreach ( $this->extract_spacing_values( $spacing ) as $value ) {
					$this->add_token( $tokens[ 'spacing' ], $value, $relative_path, 'regex' );
				}
			}
		}

		// Radius.
		if ( preg_match_all( '/border-radius\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $radius ) {
				$this->add_token( $tokens[ 'radii' ], trim( $radius ), $relative_path, 'regex' );
			}
		}

		// Shadows.
		if ( preg_match_all( '/box-shadow\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $shadow ) {
				$this->add_token( $tokens[ 'shadows' ], trim( $shadow ), $relative_path, 'regex' );
			}
		}

		// Borders.
		if ( preg_match_all( '/border(?:-(?:top|right|bottom|left))?\s*:\s*([^;]+);/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $border ) {
				$this->add_token( $tokens[ 'borders' ], trim( $border ), $relative_path, 'regex' );
			}
		}

		// Media queries.
		if ( preg_match_all( '/@media\s*([^{]+)\s*\{/i', $buffer, $matches ) ) {
			foreach ( $matches[ 1 ] as $query ) {
				$this->add_token( $tokens[ 'breakpoints' ], trim( $query ), $relative_path, '@media' );
			}
		}
	}

	/**
	 * Add token to collection.
	 *
	 * @param array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}> &$collection Token collection.
	 * @param string                                                                                        $value      Token value.
	 * @param string                                                                                        $file       File path.
	 * @param string                                                                                        $selector   Sample selector.
	 */
	private function add_token( array &$collection, string $value, string $file, string $selector ): void {
		// Normalize value for matching.
		$normalized = $this->normalize_value( $value );

		foreach ( $collection as &$token ) {
			if ( $this->normalize_value( $token[ 'value' ] ) === $normalized ) {
				++$token[ 'count' ];

				if ( ! in_array( $file, $token[ 'files' ], true ) && count( $token[ 'files' ] ) < 10 ) {
					$token[ 'files' ][] = $file;
				}

				if ( ! in_array( $selector, $token[ 'sampleSelectors' ], true ) && count( $token[ 'sampleSelectors' ] ) < 5 ) {
					$token[ 'sampleSelectors' ][] = $selector;
				}

				return;
			}
		}

		// Add new token.
		$collection[] = array(
			'value'           => $value,
			'count'           => 1,
			'files'           => array( $file ),
			'sampleSelectors' => array( $selector ),
		);
	}

	/**
	 * Normalize a value for comparison.
	 *
	 * @param string $value CSS value.
	 * @return string Normalized value.
	 */
	private function normalize_value( string $value ): string {
		// Lowercase.
		$value = strtolower( $value );

		// Normalize whitespace.
		$value = preg_replace( '/\s+/', ' ', $value );

		// Normalize hex colors.
		if ( preg_match( '/^#([0-9a-f]{3})$/', $value, $m ) ) {
			$value = '#' . $m[ 1 ][ 0 ] . $m[ 1 ][ 0 ] . $m[ 1 ][ 1 ] . $m[ 1 ][ 1 ] . $m[ 1 ][ 2 ] . $m[ 1 ][ 2 ];
		}

		return trim( $value );
	}

	/**
	 * Fallback regex extraction when CSS parsing fails.
	 *
	 * @param string $css_content  CSS content.
	 * @param string $relative_path File path.
	 * @return array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>>
	 */
	private function extract_with_regex( string $css_content, string $relative_path ): array {
		$tokens = array(
			'colors'       => array(),
			'fontFamilies' => array(),
			'fontSizes'    => array(),
			'fontWeights'  => array(),
			'lineHeights'  => array(),
			'spacing'      => array(),
			'radii'        => array(),
			'shadows'      => array(),
			'borders'      => array(),
			'breakpoints'  => array(),
			'layout'       => array(),
			'presets'      => array(),
		);

		// Extract colors.
		if ( preg_match_all( '/#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)|hsla?\([^)]+\)/i', $css_content, $matches ) ) {
			foreach ( $matches[ 0 ] as $color ) {
				$this->add_token( $tokens[ 'colors' ], strtolower( $color ), $relative_path, 'regex' );
			}
		}

		// Extract font sizes.
		if ( preg_match_all( '/font-size:\s*([^;]+);/i', $css_content, $matches ) ) {
			foreach ( $matches[ 1 ] as $size ) {
				$this->add_token( $tokens[ 'fontSizes' ], trim( $size ), $relative_path, 'regex' );
			}
		}

		// Extract media queries.
		if ( preg_match_all( '/@media\s*([^{]+)\s*\{/i', $css_content, $matches ) ) {
			foreach ( $matches[ 1 ] as $query ) {
				$this->add_token( $tokens[ 'breakpoints' ], trim( $query ), $relative_path, '@media' );
			}
		}

		return $tokens;
	}

	/**
	 * Extract tokens from theme.json.
	 *
	 * @param string $theme_json_path Path to theme.json.
	 * @return array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>>
	 */
	public function extract_from_theme_json( string $theme_json_path ): array {
		$tokens = array(
			'colors'       => array(),
			'fontFamilies' => array(),
			'fontSizes'    => array(),
			'fontWeights'  => array(),
			'lineHeights'  => array(),
			'spacing'      => array(),
			'radii'        => array(),
			'shadows'      => array(),
			'borders'      => array(),
			'breakpoints'  => array(),
			'layout'       => array(),
			'presets'      => array(),
		);

		if ( ! file_exists( $theme_json_path ) ) {
			return $tokens;
		}

		$content = file_get_contents( $theme_json_path );
		if ( false === $content ) {
			return $tokens;
		}

		$theme_json = json_decode( $content, true );
		if ( ! is_array( $theme_json ) ) {
			return $tokens;
		}

		$relative_path = $this->get_relative_path( $theme_json_path );
		$settings      = $theme_json[ 'settings' ] ?? array();

		// Color palette.
		$colors = $settings[ 'color' ][ 'palette' ] ?? array();
		foreach ( $colors as $color ) {
			if ( isset( $color[ 'color' ] ) ) {
				$this->add_token(
					$tokens[ 'colors' ],
					$color[ 'color' ],
					$relative_path,
					'theme.json:settings.color.palette.' . ( $color[ 'slug' ] ?? 'unknown' )
				);
			}
		}

		// Font families.
		$families = $settings[ 'typography' ][ 'fontFamilies' ] ?? array();
		foreach ( $families as $family ) {
			if ( isset( $family[ 'fontFamily' ] ) ) {
				$this->add_token(
					$tokens[ 'fontFamilies' ],
					$family[ 'fontFamily' ],
					$relative_path,
					'theme.json:settings.typography.fontFamilies.' . ( $family[ 'slug' ] ?? 'unknown' )
				);
			}
		}

		// Font sizes.
		$sizes = $settings[ 'typography' ][ 'fontSizes' ] ?? array();
		foreach ( $sizes as $size ) {
			if ( isset( $size[ 'size' ] ) ) {
				$this->add_token(
					$tokens[ 'fontSizes' ],
					$size[ 'size' ],
					$relative_path,
					'theme.json:settings.typography.fontSizes.' . ( $size[ 'slug' ] ?? 'unknown' )
				);
			}
		}

		// Spacing sizes.
		$spacing_sizes = $settings[ 'spacing' ][ 'spacingSizes' ] ?? array();
		foreach ( $spacing_sizes as $space ) {
			if ( isset( $space[ 'size' ] ) ) {
				$this->add_token(
					$tokens[ 'spacing' ],
					$space[ 'size' ],
					$relative_path,
					'theme.json:settings.spacing.spacingSizes.' . ( $space[ 'slug' ] ?? 'unknown' )
				);
			}
		}

		// Extract layout settings (contentSize, wideSize).
		$layout = $settings[ 'layout' ] ?? array();
		if ( isset( $layout[ 'contentSize' ] ) ) {
			$this->add_token(
				$tokens[ 'layout' ],
				$layout[ 'contentSize' ],
				$relative_path,
				'theme.json:settings.layout.contentSize'
			);
		}
		if ( isset( $layout[ 'wideSize' ] ) ) {
			$this->add_token(
				$tokens[ 'layout' ],
				$layout[ 'wideSize' ],
				$relative_path,
				'theme.json:settings.layout.wideSize'
			);
		}

		// Build color preset resolution map (slug => hex value).
		foreach ( $colors as $color ) {
			if ( isset( $color[ 'slug' ], $color[ 'color' ] ) ) {
				$tokens[ 'presets' ][ 'color.' . $color[ 'slug' ] ] = $color[ 'color' ];
			}
		}

		// Build font family preset resolution map.
		foreach ( $families as $family ) {
			if ( isset( $family[ 'slug' ], $family[ 'fontFamily' ] ) ) {
				$tokens[ 'presets' ][ 'font-family.' . $family[ 'slug' ] ] = $family[ 'fontFamily' ];
			}
		}

		// Extract custom CSS properties from settings.custom.
		$custom = $settings[ 'custom' ] ?? array();
		$this->extract_custom_properties( $tokens, $custom, $relative_path, 'settings.custom' );

		// Extract styles section (global styles, elements, blocks).
		$styles = $theme_json[ 'styles' ] ?? array();
		$this->extract_styles_section( $tokens, $styles, $relative_path );

		return $tokens;
	}

	/**
	 * Extract tokens from a style variation file.
	 *
	 * @param string $variation_path Path to style variation JSON file.
	 * @return array<string, array<array{value: string, count: int, files: array<string>, sampleSelectors: array<string>}>>
	 */
	public function extract_from_style_variation( string $variation_path ): array {
		$tokens = array(
			'colors'       => array(),
			'fontFamilies' => array(),
			'fontSizes'    => array(),
			'fontWeights'  => array(),
			'lineHeights'  => array(),
			'spacing'      => array(),
			'radii'        => array(),
			'shadows'      => array(),
			'borders'      => array(),
			'breakpoints'  => array(),
			'layout'       => array(),
			'presets'      => array(),
		);

		if ( ! file_exists( $variation_path ) ) {
			return $tokens;
		}

		$content = file_get_contents( $variation_path );
		if ( false === $content ) {
			return $tokens;
		}

		$variation = json_decode( $content, true );
		if ( ! is_array( $variation ) ) {
			return $tokens;
		}

		$relative_path   = $this->get_relative_path( $variation_path );
		$variation_title = $variation[ 'title' ] ?? basename( $variation_path, '.json' );

		// Extract settings (same structure as theme.json).
		$settings = $variation[ 'settings' ] ?? array();

		// Color palette from variation.
		$colors = $settings[ 'color' ][ 'palette' ] ?? array();
		foreach ( $colors as $color ) {
			if ( isset( $color[ 'color' ] ) ) {
				$this->add_token(
					$tokens[ 'colors' ],
					$color[ 'color' ],
					$relative_path,
					"variation:{$variation_title}:color.palette." . ( $color[ 'slug' ] ?? 'unknown' )
				);
			}
		}

		// Font families from variation.
		$families = $settings[ 'typography' ][ 'fontFamilies' ] ?? array();
		foreach ( $families as $family ) {
			if ( isset( $family[ 'fontFamily' ] ) ) {
				$this->add_token(
					$tokens[ 'fontFamilies' ],
					$family[ 'fontFamily' ],
					$relative_path,
					"variation:{$variation_title}:typography.fontFamilies." . ( $family[ 'slug' ] ?? 'unknown' )
				);
			}
		}

		// Extract styles section from variation.
		$styles = $variation[ 'styles' ] ?? array();
		$this->extract_styles_section( $tokens, $styles, $relative_path, "variation:{$variation_title}" );

		return $tokens;
	}

	/**
	 * Extract tokens from styles section of theme.json.
	 *
	 * @param array<string, array> $tokens        Tokens array to populate.
	 * @param array<string, mixed> $styles        Styles section from theme.json.
	 * @param string               $relative_path Relative file path.
	 * @param string               $prefix        Selector prefix for context.
	 */
	private function extract_styles_section( array &$tokens, array $styles, string $relative_path, string $prefix = 'styles' ): void {
		// Global color values.
		if ( isset( $styles[ 'color' ][ 'background' ] ) ) {
			$this->add_token( $tokens[ 'colors' ], $styles[ 'color' ][ 'background' ], $relative_path, "{$prefix}:color.background" );
		}
		if ( isset( $styles[ 'color' ][ 'text' ] ) ) {
			$this->add_token( $tokens[ 'colors' ], $styles[ 'color' ][ 'text' ], $relative_path, "{$prefix}:color.text" );
		}

		// Global typography.
		if ( isset( $styles[ 'typography' ][ 'fontFamily' ] ) ) {
			$this->add_token( $tokens[ 'fontFamilies' ], $styles[ 'typography' ][ 'fontFamily' ], $relative_path, "{$prefix}:typography.fontFamily" );
		}
		if ( isset( $styles[ 'typography' ][ 'fontSize' ] ) ) {
			$this->add_token( $tokens[ 'fontSizes' ], $styles[ 'typography' ][ 'fontSize' ], $relative_path, "{$prefix}:typography.fontSize" );
		}
		if ( isset( $styles[ 'typography' ][ 'fontWeight' ] ) ) {
			$this->add_token( $tokens[ 'fontWeights' ], $styles[ 'typography' ][ 'fontWeight' ], $relative_path, "{$prefix}:typography.fontWeight" );
		}
		if ( isset( $styles[ 'typography' ][ 'lineHeight' ] ) ) {
			$this->add_token( $tokens[ 'lineHeights' ], $styles[ 'typography' ][ 'lineHeight' ], $relative_path, "{$prefix}:typography.lineHeight" );
		}

		// Global spacing.
		if ( isset( $styles[ 'spacing' ][ 'padding' ] ) ) {
			$this->extract_spacing_value( $tokens[ 'spacing' ], $styles[ 'spacing' ][ 'padding' ], $relative_path, "{$prefix}:spacing.padding" );
		}
		if ( isset( $styles[ 'spacing' ][ 'margin' ] ) ) {
			$this->extract_spacing_value( $tokens[ 'spacing' ], $styles[ 'spacing' ][ 'margin' ], $relative_path, "{$prefix}:spacing.margin" );
		}
		if ( isset( $styles[ 'spacing' ][ 'blockGap' ] ) ) {
			$this->add_token( $tokens[ 'spacing' ], $styles[ 'spacing' ][ 'blockGap' ], $relative_path, "{$prefix}:spacing.blockGap" );
		}

		// Border radius.
		if ( isset( $styles[ 'border' ][ 'radius' ] ) ) {
			$this->add_token( $tokens[ 'radii' ], $styles[ 'border' ][ 'radius' ], $relative_path, "{$prefix}:border.radius" );
		}

		// Shadow.
		if ( isset( $styles[ 'shadow' ] ) ) {
			$this->add_token( $tokens[ 'shadows' ], $styles[ 'shadow' ], $relative_path, "{$prefix}:shadow" );
		}

		// Elements (h1, h2, link, button, etc.).
		$elements = $styles[ 'elements' ] ?? array();
		foreach ( $elements as $element => $element_styles ) {
			$this->extract_element_styles( $tokens, $element_styles, $relative_path, "{$prefix}:elements.{$element}" );
		}

		// Blocks.
		$blocks = $styles[ 'blocks' ] ?? array();
		foreach ( $blocks as $block => $block_styles ) {
			$this->extract_element_styles( $tokens, $block_styles, $relative_path, "{$prefix}:blocks.{$block}" );
		}
	}

	/**
	 * Extract tokens from element/block styles.
	 *
	 * @param array<string, array> $tokens        Tokens array to populate.
	 * @param array<string, mixed> $element_styles Element/block style definitions.
	 * @param string               $relative_path Relative file path.
	 * @param string               $selector      Selector context.
	 */
	private function extract_element_styles( array &$tokens, array $element_styles, string $relative_path, string $selector ): void {
		// Color.
		if ( isset( $element_styles[ 'color' ][ 'background' ] ) ) {
			$this->add_token( $tokens[ 'colors' ], $element_styles[ 'color' ][ 'background' ], $relative_path, "{$selector}:color.background" );
		}
		if ( isset( $element_styles[ 'color' ][ 'text' ] ) ) {
			$this->add_token( $tokens[ 'colors' ], $element_styles[ 'color' ][ 'text' ], $relative_path, "{$selector}:color.text" );
		}

		// Typography.
		if ( isset( $element_styles[ 'typography' ][ 'fontFamily' ] ) ) {
			$this->add_token( $tokens[ 'fontFamilies' ], $element_styles[ 'typography' ][ 'fontFamily' ], $relative_path, "{$selector}:typography.fontFamily" );
		}
		if ( isset( $element_styles[ 'typography' ][ 'fontSize' ] ) ) {
			$this->add_token( $tokens[ 'fontSizes' ], $element_styles[ 'typography' ][ 'fontSize' ], $relative_path, "{$selector}:typography.fontSize" );
		}
		if ( isset( $element_styles[ 'typography' ][ 'fontWeight' ] ) ) {
			$this->add_token( $tokens[ 'fontWeights' ], $element_styles[ 'typography' ][ 'fontWeight' ], $relative_path, "{$selector}:typography.fontWeight" );
		}
		if ( isset( $element_styles[ 'typography' ][ 'lineHeight' ] ) ) {
			$this->add_token( $tokens[ 'lineHeights' ], $element_styles[ 'typography' ][ 'lineHeight' ], $relative_path, "{$selector}:typography.lineHeight" );
		}

		// Spacing.
		if ( isset( $element_styles[ 'spacing' ][ 'padding' ] ) ) {
			$this->extract_spacing_value( $tokens[ 'spacing' ], $element_styles[ 'spacing' ][ 'padding' ], $relative_path, "{$selector}:spacing.padding" );
		}
		if ( isset( $element_styles[ 'spacing' ][ 'margin' ] ) ) {
			$this->extract_spacing_value( $tokens[ 'spacing' ], $element_styles[ 'spacing' ][ 'margin' ], $relative_path, "{$selector}:spacing.margin" );
		}

		// Border.
		if ( isset( $element_styles[ 'border' ][ 'radius' ] ) ) {
			$this->add_token( $tokens[ 'radii' ], $element_styles[ 'border' ][ 'radius' ], $relative_path, "{$selector}:border.radius" );
		}
		if ( isset( $element_styles[ 'border' ][ 'width' ] ) ) {
			$this->add_token( $tokens[ 'borders' ], $element_styles[ 'border' ][ 'width' ], $relative_path, "{$selector}:border.width" );
		}
		if ( isset( $element_styles[ 'border' ][ 'color' ] ) ) {
			$this->add_token( $tokens[ 'colors' ], $element_styles[ 'border' ][ 'color' ], $relative_path, "{$selector}:border.color" );
		}

		// Shadow.
		if ( isset( $element_styles[ 'shadow' ] ) ) {
			$this->add_token( $tokens[ 'shadows' ], $element_styles[ 'shadow' ], $relative_path, "{$selector}:shadow" );
		}
	}

	/**
	 * Extract spacing values (can be string or object with top/right/bottom/left).
	 *
	 * @param array<array>         $spacing_tokens Spacing tokens array.
	 * @param string|array<string> $value          Spacing value or object.
	 * @param string               $relative_path  Relative file path.
	 * @param string               $selector       Selector context.
	 */
	private function extract_spacing_value( array &$spacing_tokens, $value, string $relative_path, string $selector ): void {
		if ( is_string( $value ) ) {
			$this->add_token( $spacing_tokens, $value, $relative_path, $selector );
		} elseif ( is_array( $value ) ) {
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				if ( isset( $value[ $side ] ) ) {
					$this->add_token( $spacing_tokens, $value[ $side ], $relative_path, "{$selector}.{$side}" );
				}
			}
		}
	}

	/**
	 * Extract custom properties from settings.custom section.
	 *
	 * @param array<string, array> $tokens        Tokens array to populate.
	 * @param array<string, mixed> $custom        Custom properties section.
	 * @param string               $relative_path Relative file path.
	 * @param string               $path          Current path in custom object.
	 */
	private function extract_custom_properties( array &$tokens, array $custom, string $relative_path, string $path ): void {
		foreach ( $custom as $key => $value ) {
			$current_path = "{$path}.{$key}";

			if ( is_array( $value ) ) {
				// Recursively extract nested custom properties.
				$this->extract_custom_properties( $tokens, $value, $relative_path, $current_path );
			} elseif ( is_string( $value ) ) {
				// Categorize the value based on its format.
				$category = $this->categorize_value( $value );
				if ( $category && isset( $tokens[ $category ] ) ) {
					$this->add_token( $tokens[ $category ], $value, $relative_path, $current_path );
				}
			}
		}
	}

	/**
	 * Categorize a value into a token type.
	 *
	 * @param string $value Value to categorize.
	 * @return string|null Token category or null if unknown.
	 */
	private function categorize_value( string $value ): ?string {
		// Color patterns.
		if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value ) ) {
			return 'colors';
		}
		if ( preg_match( '/^(rgb|rgba|hsl|hsla|color-mix)\s*\(/', $value ) ) {
			return 'colors';
		}

		// Font family.
		if ( preg_match( '/^["\']?[\w\s-]+["\']?(,\s*["\']?[\w\s-]+["\']?)*$/', $value ) && ! preg_match( '/^\d/', $value ) ) {
			// Check if it looks like a font stack.
			if ( stripos( $value, 'sans' ) !== false || stripos( $value, 'serif' ) !== false || stripos( $value, 'mono' ) !== false ) {
				return 'fontFamilies';
			}
		}

		// Size values (spacing, font-size, etc.).
		if ( preg_match( '/^(clamp|min|max|calc)\s*\(/', $value ) ) {
			return 'spacing'; // Could be spacing or fontSize - AI will sort out.
		}
		if ( preg_match( '/^\d+(\.\d+)?(px|em|rem|%|vh|vw)$/', $value ) ) {
			return 'spacing';
		}

		// Shadows.
		if ( preg_match( '/^\d+px\s+\d+px/', $value ) || stripos( $value, 'shadow' ) !== false ) {
			return 'shadows';
		}

		return null;
	}

	/**
	 * Merge two raw token arrays.
	 *
	 * @param array<string, array> $existing Existing tokens.
	 * @param array<string, array> $new      New tokens to merge.
	 * @return array<string, array>
	 */
	public function merge_raw_tokens( array $existing, array $new ): array {
		foreach ( $new as $category => $tokens ) {
			if ( ! isset( $existing[ $category ] ) ) {
				$existing[ $category ] = array();
			}

			// Special handling for presets (key-value map, not array of token objects).
			if ( 'presets' === $category ) {
				if ( is_array( $tokens ) ) {
					foreach ( $tokens as $preset_key => $preset_value ) {
						// Only add if not already set (first wins - main theme.json).
						if ( ! isset( $existing[ $category ][ $preset_key ] ) ) {
							$existing[ $category ][ $preset_key ] = $preset_value;
						}
					}
				}
				continue;
			}

			// Special handling for layout tokens (similar structure to regular tokens).
			if ( 'layout' === $category && ! is_array( reset( $tokens ) ) ) {
				// Skip malformed layout data.
				continue;
			}

			foreach ( $tokens as $token ) {
				// Skip malformed tokens.
				if ( ! is_array( $token ) || ! isset( $token[ 'value' ] ) ) {
					continue;
				}

				$found      = false;
				$normalized = $this->normalize_value( $token[ 'value' ] );

				foreach ( $existing[ $category ] as &$existing_token ) {
					if ( $this->normalize_value( $existing_token[ 'value' ] ) === $normalized ) {
						$existing_token[ 'count' ] += $token[ 'count' ];

						foreach ( $token[ 'files' ] as $file ) {
							if ( ! in_array( $file, $existing_token[ 'files' ], true ) && count( $existing_token[ 'files' ] ) < 10 ) {
								$existing_token[ 'files' ][] = $file;
							}
						}

						foreach ( $token[ 'sampleSelectors' ] as $selector ) {
							if ( ! in_array( $selector, $existing_token[ 'sampleSelectors' ], true ) && count( $existing_token[ 'sampleSelectors' ] ) < 5 ) {
								$existing_token[ 'sampleSelectors' ][] = $selector;
							}
						}

						$found = true;
						break;
					}
				}

				if ( ! $found ) {
					$existing[ $category ][] = $token;
				}
			}
		}

		return $existing;
	}

	/**
	 * Get relative path from theme root.
	 *
	 * @param string $absolute_path Absolute path.
	 * @return string Relative path.
	 */
	private function get_relative_path( string $absolute_path ): string {
		$wp_content = WP_CONTENT_DIR;
		if ( str_starts_with( $absolute_path, $wp_content ) ) {
			return substr( $absolute_path, strlen( $wp_content ) + 1 );
		}
		return basename( $absolute_path );
	}
}
