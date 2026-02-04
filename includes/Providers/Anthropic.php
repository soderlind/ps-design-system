<?php
/**
 * Anthropic Claude provider.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Providers;

use Override;
use Soderlind\DesignSystem\Settings;

/**
 * Anthropic Claude API provider.
 */
final readonly class Anthropic implements Provider_Interface {

	/**
	 * API endpoint.
	 */
	private const string API_URL = 'https://api.anthropic.com/v1/messages';

	/**
	 * API version.
	 */
	private const string API_VERSION = '2023-06-01';

	/**
	 * Default model.
	 */
	private const string DEFAULT_MODEL = 'claude-sonnet-4-20250514';

	/**
	 * Max retry attempts.
	 */
	private const int MAX_RETRIES = 3;

	/**
	 * Request timeout in seconds.
	 */
	private const int TIMEOUT = 120;

	/**
	 * Settings instance.
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = Settings::get_instance();
	}

	/**
	 * Get provider name.
	 */
	#[Override ]
	public function get_name(): string {
		return 'Anthropic Claude';
	}

	/**
	 * Check if provider is configured.
	 */
	#[Override ]
	public function is_configured(): bool {
		return $this->settings->has_api_key( 'anthropic' );
	}

	/**
	 * Send a completion request.
	 *
	 * @param string               $system_prompt System prompt.
	 * @param string               $user_prompt   User prompt.
	 * @param array<string, mixed> $options       Additional options.
	 * @return array{success: bool, content: string, error?: string, usage?: array}
	 */
	#[Override ]
	public function complete( string $system_prompt, string $user_prompt, array $options = [] ): array {
		$api_key = $this->settings->get_api_key( 'anthropic' );

		if ( ! $api_key ) {
			return [
				'success' => false,
				'content' => '',
				'error'   => 'Anthropic API key not configured.',
			];
		}

		$model       = $options[ 'model' ] ?? self::DEFAULT_MODEL;
		$max_tokens  = $options[ 'max_tokens' ] ?? 16000;
		$temperature = $options[ 'temperature' ] ?? 0.3;

		$body = [
			'model'      => $model,
			'max_tokens' => $max_tokens,
			'system'     => $system_prompt,
			'messages'   => [
				[
					'role'    => 'user',
					'content' => $user_prompt,
				],
			],
		];

		// Anthropic doesn't support temperature=0, use a small value.
		if ( $temperature > 0 ) {
			$body[ 'temperature' ] = $temperature;
		}

		$response = $this->make_request( self::API_URL, $api_key, $body );

		return $this->parse_response( $response );
	}

	/**
	 * Make HTTP request to API.
	 *
	 * @param string               $url     API URL.
	 * @param string               $api_key API key.
	 * @param array<string, mixed> $body    Request body.
	 * @param int                  $attempt Current attempt number.
	 * @return array|\WP_Error
	 */
	private function make_request( string $url, string $api_key, array $body, int $attempt = 1 ): array|\WP_Error {
		$response = wp_remote_post(
			$url,
			[
				'timeout' => self::TIMEOUT,
				'headers' => [
					'x-api-key'         => $api_key,
					'anthropic-version' => self::API_VERSION,
					'Content-Type'      => 'application/json',
				],
				'body'    => wp_json_encode( $body ),
			]
		);

		if ( is_wp_error( $response ) ) {
			if ( $attempt < self::MAX_RETRIES ) {
				sleep( 2 ** $attempt );
				return $this->make_request( $url, $api_key, $body, $attempt + 1 );
			}
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		// Handle rate limits with retry.
		if ( 429 === $status_code && $attempt < self::MAX_RETRIES ) {
			$retry_after = wp_remote_retrieve_header( $response, 'retry-after' );
			$wait        = $retry_after ? (int) $retry_after : 2 ** $attempt;
			sleep( min( $wait, 60 ) );
			return $this->make_request( $url, $api_key, $body, $attempt + 1 );
		}

		// Handle overloaded errors (529).
		if ( 529 === $status_code && $attempt < self::MAX_RETRIES ) {
			sleep( ( 2 ** $attempt ) * 2 );
			return $this->make_request( $url, $api_key, $body, $attempt + 1 );
		}

		// Handle server errors with retry.
		if ( $status_code >= 500 && $attempt < self::MAX_RETRIES ) {
			sleep( 2 ** $attempt );
			return $this->make_request( $url, $api_key, $body, $attempt + 1 );
		}

		$body = wp_remote_retrieve_body( $response );

		if ( ! json_validate( $body ) ) {
			return new \WP_Error( 'invalid_response', 'Invalid JSON response from Anthropic.' );
		}

		$data                 = json_decode( $body, true );
		$data[ '_status_code' ] = $status_code;

		return $data;
	}

	/**
	 * Parse API response.
	 *
	 * @param array|\WP_Error $response API response.
	 * @return array{success: bool, content: string, error?: string, usage?: array}
	 */
	private function parse_response( array|\WP_Error $response ): array {
		if ( is_wp_error( $response ) ) {
			return [
				'success' => false,
				'content' => '',
				'error'   => $response->get_error_message(),
			];
		}

		$status_code = $response[ '_status_code' ] ?? 200;

		if ( $status_code !== 200 ) {
			$error = $response[ 'error' ][ 'message' ] ?? 'Unknown Anthropic error.';
			return [
				'success' => false,
				'content' => '',
				'error'   => "Anthropic error ({$status_code}): {$error}",
			];
		}

		// Claude returns content as array of content blocks.
		$content = '';
		if ( isset( $response[ 'content' ] ) && is_array( $response[ 'content' ] ) ) {
			foreach ( $response[ 'content' ] as $block ) {
				if ( 'text' === ( $block[ 'type' ] ?? '' ) ) {
					$content .= $block[ 'text' ];
				}
			}
		}

		return [
			'success' => true,
			'content' => $content,
			'usage'   => $response[ 'usage' ] ?? [],
		];
	}
}
