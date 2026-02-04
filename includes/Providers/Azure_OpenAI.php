<?php
/**
 * Azure OpenAI provider.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Providers;

use Override;
use Soderlind\DesignSystem\Settings;

/**
 * Azure OpenAI API provider.
 */
final readonly class Azure_OpenAI implements Provider_Interface {

	/**
	 * Default API version.
	 */
	private const string DEFAULT_API_VERSION = '2024-10-21';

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
		return 'Azure OpenAI';
	}

	/**
	 * Check if provider is configured.
	 */
	#[Override ]
	public function is_configured(): bool {
		return $this->settings->has_api_key( 'azure_openai' )
			&& ! empty( $this->settings->get( 'azure_openai_endpoint' ) )
			&& ! empty( $this->settings->get( 'azure_openai_deployment' ) );
	}

	/**
	 * Get the API URL for Azure OpenAI.
	 */
	private function get_api_url(): string {
		$endpoint    = rtrim( $this->settings->get( 'azure_openai_endpoint' ), '/' );
		$deployment  = $this->settings->get( 'azure_openai_deployment' );
		$api_version = $this->settings->get( 'azure_api_version', self::DEFAULT_API_VERSION );

		return "{$endpoint}/openai/deployments/{$deployment}/chat/completions?api-version={$api_version}";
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
		if ( ! $this->is_configured() ) {
			return [
				'success' => false,
				'content' => '',
				'error'   => 'Azure OpenAI is not fully configured. Check endpoint, deployment, and API key.',
			];
		}

		$api_key = $this->settings->get_api_key( 'azure_openai' );

		$max_tokens  = $options[ 'max_tokens' ] ?? 16000;
		$temperature = $options[ 'temperature' ] ?? 0.3;

		$body = [
			'messages'    => [
				[
					'role'    => 'system',
					'content' => $system_prompt,
				],
				[
					'role'    => 'user',
					'content' => $user_prompt,
				],
			],
			'max_tokens'  => $max_tokens,
			'temperature' => $temperature,
		];

		$response = $this->make_request( $this->get_api_url(), $api_key, $body );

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
					'api-key'      => $api_key,
					'Content-Type' => 'application/json',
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
			sleep( min( $wait, 30 ) );
			return $this->make_request( $url, $api_key, $body, $attempt + 1 );
		}

		// Handle server errors with retry.
		if ( $status_code >= 500 && $attempt < self::MAX_RETRIES ) {
			sleep( 2 ** $attempt );
			return $this->make_request( $url, $api_key, $body, $attempt + 1 );
		}

		$body = wp_remote_retrieve_body( $response );

		if ( ! json_validate( $body ) ) {
			return new \WP_Error( 'invalid_response', 'Invalid JSON response from Azure OpenAI.' );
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
			$error = $response[ 'error' ][ 'message' ] ?? 'Unknown Azure OpenAI error.';
			return [
				'success' => false,
				'content' => '',
				'error'   => "Azure OpenAI error ({$status_code}): {$error}",
			];
		}

		$content = $response[ 'choices' ][ 0 ][ 'message' ][ 'content' ] ?? '';

		return [
			'success' => true,
			'content' => $content,
			'usage'   => $response[ 'usage' ] ?? [],
		];
	}
}
