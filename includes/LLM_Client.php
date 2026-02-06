<?php
/**
 * LLM Client for AI synthesis.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

use Soderlind\DesignSystem\Providers\Provider_Interface;
use Soderlind\DesignSystem\Providers\OpenAI;
use Soderlind\DesignSystem\Providers\Azure_OpenAI;
use Soderlind\DesignSystem\Providers\Anthropic;

/**
 * Client for sending extraction data to LLM for synthesis.
 */
class LLM_Client {

	/**
	 * Job ID.
	 */
	private int $job_id;

	/**
	 * LLM provider.
	 */
	private Provider_Interface $provider;

	/**
	 * Constructor.
	 *
	 * @param int    $job_id       Job ID.
	 * @param string $provider_key Provider key.
	 */
	public function __construct( int $job_id, string $provider_key = 'openai' ) {
		$this->job_id   = $job_id;
		$this->provider = self::create_provider( $provider_key );
	}

	/**
	 * Create provider instance.
	 *
	 * @param string $key Provider key.
	 * @return Provider_Interface
	 */
	public static function create_provider( string $key ): Provider_Interface {
		return match ( $key ) {
			'azure_openai' => new Azure_OpenAI(),
			'anthropic'    => new Anthropic(),
			default        => new OpenAI(),
		};
	}

	/**
	 * Process synthesis for a job.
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

		if ( empty( $meta[ 'extraction_path' ] ) || ! file_exists( $meta[ 'extraction_path' ] ) ) {
			$job_manager->fail_job( $job_id, 'Extraction file not found.' );
			return;
		}

		try {
			$client = new self( $job_id, $job->provider );
			$result = $client->synthesize(
				$meta[ 'extraction_path' ],
				(bool) $job->include_styleguide
			);

			if ( ! $result[ 'success' ] ) {
				$job_manager->fail_job( $job_id, $result[ 'error' ] ?? 'Synthesis failed.' );
				return;
			}

			// Save output files.
			$output_dir = $job_manager->ensure_output_dir( $job_id );

			// Save design-system.md.
			if ( ! empty( $result[ 'design_system' ] ) ) {
				$ds_path = $output_dir . '/design-system.md';
				file_put_contents( $ds_path, $result[ 'design_system' ] );
				$job_manager->save_output( $job_id, 'design-system', $ds_path );
			}

			// Save tokens.json.
			if ( ! empty( $result[ 'tokens' ] ) ) {
				$tokens_path = $output_dir . '/tokens.json';
				file_put_contents( $tokens_path, $result[ 'tokens' ] );
				$job_manager->save_output( $job_id, 'tokens', $tokens_path );
			}

			// Save styleguide.html.
			if ( ! empty( $result[ 'styleguide' ] ) && 'NOT REQUESTED' !== $result[ 'styleguide' ] ) {
				$styleguide_path = $output_dir . '/styleguide.html';
				file_put_contents( $styleguide_path, $result[ 'styleguide' ] );
				$job_manager->save_output( $job_id, 'styleguide', $styleguide_path );
			}

			// Generate and save figma-tokens.json.
			if ( ! empty( $result[ 'tokens' ] ) ) {
				$tokens_array = json_decode( $result[ 'tokens' ], true );
				if ( is_array( $tokens_array ) ) {
					$figma_json = Figma_Generator::generate( $tokens_array );
					$figma_path = $output_dir . '/figma-tokens.json';
					file_put_contents( $figma_path, $figma_json );
					$job_manager->save_output( $job_id, 'figma-tokens', $figma_path );
				}
			}

			// Mark job complete.
			$job_manager->complete_job( $job_id );

		} catch (\Throwable $e) {
			// Log the full error for debugging.
			error_log( 'PS Design System LLM_Client error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
			error_log( 'Stack trace: ' . $e->getTraceAsString() );
			$job_manager->fail_job( $job_id, $e->getMessage() );
		}
	}

	/**
	 * Synthesize design system from extraction.
	 *
	 * @param string $extraction_path Path to extraction.json.
	 * @param bool   $include_styleguide Whether to generate styleguide.
	 * @return array{success: bool, design_system?: string, tokens?: string, styleguide?: string, error?: string}
	 */
	public function synthesize( string $extraction_path, bool $include_styleguide = false ): array {
		if ( ! $this->provider->is_configured() ) {
			return array(
				'success' => false,
				'error'   => $this->provider->get_name() . ' is not configured.',
			);
		}

		// Load extraction JSON.
		$extraction_content = file_get_contents( $extraction_path );
		if ( false === $extraction_content ) {
			return array(
				'success' => false,
				'error'   => 'Could not read extraction file.',
			);
		}

		// Load supporting documents.
		$template_content = $this->load_prompt_file( 'design-system-template.md' );
		$schema_content   = $this->load_prompt_file( 'wp-theme-extraction.v1.schema.json' );
		$skeleton_content = $include_styleguide ? $this->load_prompt_file( 'styleguide-skeleton.html' ) : '';
		$synthesis_prompt = $this->load_prompt_file( 'prompt-ai-synthesis.md', 'prompt' );

		// Build system prompt.
		$system_prompt = $this->build_system_prompt( $synthesis_prompt );

		// Build user prompt with all context.
		$user_prompt = $this->build_user_prompt(
			$extraction_content,
			$template_content,
			$schema_content,
			$skeleton_content,
			$include_styleguide
		);

		// Send to LLM (retry once on invalid tokens.json).
		$attempts   = 0;
		$last_error = 'LLM request failed.';
		while ( $attempts < 2 ) {
			++$attempts;
			$response = $this->provider->complete( $system_prompt, $user_prompt );

			if ( ! $response[ 'success' ] ) {
				$last_error = $response[ 'error' ] ?? 'LLM request failed.';
				break;
			}

			$parsed = $this->parse_llm_response( $response[ 'content' ] );
			if ( $parsed[ 'success' ] ) {
				return $parsed;
			}

			$last_error = $parsed[ 'error' ] ?? 'Synthesis failed.';
			if ( 'Invalid tokens.json' !== $last_error ) {
				break;
			}
		}

		return array(
			'success' => false,
			'error'   => $last_error,
		);
	}

	/**
	 * Load a prompt file from docs or prompt directory.
	 *
	 * @param string $filename  File name.
	 * @param string $directory Directory (docs or prompt).
	 * @return string File content or empty string.
	 */
	private function load_prompt_file( string $filename, string $directory = 'docs' ): string {
		$path = PS_DS_PLUGIN_DIR . $directory . '/' . $filename;

		if ( file_exists( $path ) ) {
			return file_get_contents( $path ) ?: '';
		}

		return '';
	}

	/**
	 * Build system prompt.
	 *
	 * @param string $synthesis_prompt The synthesis prompt file content.
	 * @return string
	 */
	private function build_system_prompt( string $synthesis_prompt ): string {
		if ( ! empty( $synthesis_prompt ) ) {
			// Extract just the role description from the prompt.
			return "You are an expert Design Systems architect (web + multi-platform) and UI/UX designer. " .
				"Your job is to synthesize a portable design system from a WordPress theme extraction bundle. " .
				"Follow the instructions precisely and output in the exact format specified.";
		}

		return "You are an expert Design Systems architect. Generate design system documentation from theme extraction data.";
	}

	/**
	 * Build user prompt with all context.
	 *
	 * @param string $extraction        Extraction JSON content.
	 * @param string $template          Design system template.
	 * @param string $schema            JSON schema.
	 * @param string $skeleton          Styleguide skeleton HTML.
	 * @param bool   $include_styleguide Whether to include styleguide.
	 * @return string
	 */
	private function build_user_prompt(
		string $extraction,
		string $template,
		string $schema,
		string $skeleton,
		bool $include_styleguide
	): string {
		$prompt  = "# Task\n\n";
		$prompt .= "Generate a portable design system from the following WordPress theme extraction.\n\n";

		$prompt .= "## Required Output Format (STRICT)\n\n";
		$prompt .= "Return your response in **three sections** using these exact headers:\n\n";
		$prompt .= "#### FILE: design-system.md\n\n<content here>\n\n";
		$prompt .= "#### FILE: tokens.json\n\n{ ...JSON object... }\n\n";
		$prompt .= "#### FILE: styleguide.html\n\n";

		if ( $include_styleguide ) {
			$prompt .= "<full HTML content here>\n\n";
		} else {
			$prompt .= "NOT REQUESTED\n\n";
		}

		$prompt .= "## Rules\n\n";
		$prompt .= "- Do NOT invent token values. Use only data from EXTRACTION_JSON.tokens.normalized.\n";
		$prompt .= "- If a token is missing, output `unknown` and add a Recommendation.\n";
		$prompt .= "- Keep WordPress specifics in a final optional section.\n";
		$prompt .= "- Include only components with confidence >= 0.6.\n";
		$prompt .= "- Use semantic naming: color.background, color.text, color.primary, etc.\n\n";

		// Add template.
		if ( ! empty( $template ) ) {
			$prompt .= "## Design System Template (follow this structure exactly)\n\n";
			$prompt .= "```markdown\n" . $template . "\n```\n\n";
		}

		// Add skeleton if requested.
		if ( $include_styleguide && ! empty( $skeleton ) ) {
			$prompt .= "## Styleguide Skeleton (inject tokens into DS object)\n\n";
			$prompt .= "```html\n" . $skeleton . "\n```\n\n";
		}

		// Add extraction JSON.
		$prompt .= "## EXTRACTION_JSON\n\n";
		$prompt .= "```json\n" . $extraction . "\n```\n\n";

		$prompt .= "## Begin\n\n";
		$prompt .= "Generate the design system files now following the exact output format above.";

		return $prompt;
	}

	/**
	 * Parse LLM response into separate files.
	 *
	 * @param string $content LLM response content.
	 * @return array{success: bool, design_system?: string, tokens?: string, styleguide?: string, error?: string}
	 */
	private function parse_llm_response( string $content ): array {
		$result         = array(
			'success'       => false,
			'design_system' => '',
			'tokens'        => '',
			'styleguide'    => '',
		);
		$invalid_tokens = false;

		// Pattern to match file sections.
		$pattern = '/####\s*FILE:\s*([\w\-\.]+)\s*\n(.*?)(?=####\s*FILE:|$)/si';

		if ( preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$filename     = strtolower( trim( $match[ 1 ] ) );
				$file_content = trim( $match[ 2 ] );

				// Remove markdown code fences if present.
				$file_content = preg_replace( '/^```[\w]*\n?/', '', $file_content );
				$file_content = preg_replace( '/\n?```$/', '', $file_content );
				$file_content = trim( $file_content );

				switch ( $filename ) {
					case 'design-system.md':
						$result[ 'design_system' ] = $file_content;
						break;

					case 'tokens.json':
						// Validate JSON.
						$json = json_decode( $file_content, true );
						if ( null !== $json ) {
							$result[ 'tokens' ] = wp_json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
						} else {
							$invalid_tokens = true;
						}
						break;

					case 'styleguide.html':
						$result[ 'styleguide' ] = $file_content;
						break;
				}
			}

			// Check if we got the required files.
			if ( $invalid_tokens ) {
				$result[ 'error' ] = 'Invalid tokens.json';
			} elseif ( ! empty( $result[ 'design_system' ] ) && ! empty( $result[ 'tokens' ] ) ) {
				$result[ 'success' ] = true;
			} else {
				$result[ 'error' ] = 'Could not parse required files from LLM response.';
			}
		} else {
			$result[ 'error' ] = 'LLM response did not match expected format.';
		}

		return $result;
	}
}
