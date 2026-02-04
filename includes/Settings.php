<?php
/**
 * Settings management with sodium encryption for API keys.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem;

/**
 * Handles plugin settings with encrypted storage for sensitive data.
 */
class Settings {

	/**
	 * Singleton instance.
	 */
	private static ?Settings $instance = null;

	/**
	 * Option key for encrypted settings.
	 */
	private const OPTION_KEY = 'ps_ds_settings';

	/**
	 * Option key for non-sensitive settings.
	 */
	private const GENERAL_OPTION_KEY = 'ps_ds_general_settings';

	/**
	 * Salt for key derivation (plugin-specific).
	 */
	private const KEY_SALT = 'ps_design_system_v1_salt';

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings(): void {
		register_setting(
			'ps_ds_settings_group',
			self::GENERAL_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_general_settings' ),
				'default'           => $this->get_defaults(),
			)
		);
	}

	/**
	 * Get default settings.
	 *
	 * @return array<string, mixed>
	 */
	private function get_defaults(): array {
		return array(
			'default_provider'        => 'openai',
			'default_scope'           => 'tokens-components',
			'include_styleguide'      => false,
			'azure_openai_endpoint'   => '',
			'azure_openai_deployment' => '',
			'azure_api_version'       => '2024-10-21',
		);
	}

	/**
	 * Sanitize general settings.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize_general_settings( array $input ): array {
		$sanitized = array();

		$sanitized[ 'default_provider' ] = isset( $input[ 'default_provider' ] )
			? sanitize_text_field( $input[ 'default_provider' ] )
			: 'openai';

		$allowed_providers = array( 'openai', 'azure_openai', 'anthropic' );
		if ( ! in_array( $sanitized[ 'default_provider' ], $allowed_providers, true ) ) {
			$sanitized[ 'default_provider' ] = 'openai';
		}

		$sanitized[ 'default_scope' ] = isset( $input[ 'default_scope' ] )
			? sanitize_text_field( $input[ 'default_scope' ] )
			: 'tokens-components';

		$allowed_scopes = array( 'tokens-only', 'tokens-components', 'full-system' );
		if ( ! in_array( $sanitized[ 'default_scope' ], $allowed_scopes, true ) ) {
			$sanitized[ 'default_scope' ] = 'tokens-components';
		}

		$sanitized[ 'include_styleguide' ] = ! empty( $input[ 'include_styleguide' ] );

		$sanitized[ 'azure_openai_endpoint' ] = isset( $input[ 'azure_openai_endpoint' ] )
			? esc_url_raw( $input[ 'azure_openai_endpoint' ] )
			: '';

		$sanitized[ 'azure_openai_deployment' ] = isset( $input[ 'azure_openai_deployment' ] )
			? sanitize_text_field( $input[ 'azure_openai_deployment' ] )
			: '';

		$sanitized[ 'azure_api_version' ] = isset( $input[ 'azure_api_version' ] )
			? sanitize_text_field( $input[ 'azure_api_version' ] )
			: '2024-10-21';

		return $sanitized;
	}

	/**
	 * Derive encryption key from AUTH_KEY.
	 *
	 * @return string 32-byte key.
	 * @throws \RuntimeException If sodium is not available or AUTH_KEY is missing.
	 */
	private function get_encryption_key(): string {
		if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
			throw new \RuntimeException( 'Sodium extension is required for secure key storage.' );
		}

		if ( ! defined( 'AUTH_KEY' ) || strlen( AUTH_KEY ) < 32 ) {
			throw new \RuntimeException( 'AUTH_KEY must be defined and at least 32 characters.' );
		}

		// Derive a 32-byte key using HKDF-like approach.
		return hash( 'sha256', AUTH_KEY . self::KEY_SALT, true );
	}

	/**
	 * Encrypt a value using sodium.
	 *
	 * @param string $value Plain text value.
	 * @return string Base64-encoded encrypted value with nonce.
	 */
	private function encrypt( string $value ): string {
		$key   = $this->get_encryption_key();
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

		$ciphertext = sodium_crypto_secretbox( $value, $nonce, $key );

		// Prepend nonce to ciphertext and base64 encode.
		return base64_encode( $nonce . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt a value using sodium.
	 *
	 * @param string $encrypted Base64-encoded encrypted value with nonce.
	 * @return string|null Decrypted value or null if decryption fails.
	 */
	private function decrypt( string $encrypted ): ?string {
		if ( empty( $encrypted ) ) {
			return null;
		}

		try {
			$key     = $this->get_encryption_key();
			$decoded = base64_decode( $encrypted, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

			if ( false === $decoded || strlen( $decoded ) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
				return null;
			}

			$nonce      = substr( $decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$ciphertext = substr( $decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

			$plaintext = sodium_crypto_secretbox_open( $ciphertext, $nonce, $key );

			return false === $plaintext ? null : $plaintext;
		} catch (\Exception $e) {
			return null;
		}
	}

	/**
	 * Save an encrypted API key.
	 *
	 * @param string $provider Provider key (openai, azure_openai, anthropic).
	 * @param string $api_key  The API key to store.
	 * @return bool Success.
	 */
	public function save_api_key( string $provider, string $api_key ): bool {
		$allowed = array( 'openai', 'azure_openai', 'anthropic' );
		if ( ! in_array( $provider, $allowed, true ) ) {
			return false;
		}

		$encrypted_keys = get_option( self::OPTION_KEY, array() );

		if ( empty( $api_key ) ) {
			unset( $encrypted_keys[ $provider ] );
		} else {
			$encrypted_keys[ $provider ] = $this->encrypt( $api_key );
		}

		return update_option( self::OPTION_KEY, $encrypted_keys );
	}

	/**
	 * Get a decrypted API key.
	 *
	 * @param string $provider Provider key.
	 * @return string|null API key or null if not set.
	 */
	public function get_api_key( string $provider ): ?string {
		$encrypted_keys = get_option( self::OPTION_KEY, array() );

		if ( ! isset( $encrypted_keys[ $provider ] ) ) {
			return null;
		}

		return $this->decrypt( $encrypted_keys[ $provider ] );
	}

	/**
	 * Check if an API key is configured for a provider.
	 *
	 * @param string $provider Provider key.
	 * @return bool Whether key is configured.
	 */
	public function has_api_key( string $provider ): bool {
		$encrypted_keys = get_option( self::OPTION_KEY, array() );
		return ! empty( $encrypted_keys[ $provider ] );
	}

	/**
	 * Get general settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_general_settings(): array {
		$settings = get_option( self::GENERAL_OPTION_KEY, array() );
		return wp_parse_args( $settings, $this->get_defaults() );
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed Setting value.
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$settings = $this->get_general_settings();
		return $settings[ $key ] ?? $default;
	}

	/**
	 * Get all settings as an array for template usage.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all_settings(): array {
		$general = $this->get_general_settings();

		return array(
			'default_provider'   => $general[ 'default_provider' ] ?? 'openai',
			'default_scope'      => $general[ 'default_scope' ] ?? 'tokens-components',
			'include_styleguide' => $general[ 'include_styleguide' ] ?? false,
			'azure_endpoint'     => $general[ 'azure_openai_endpoint' ] ?? '',
			'azure_deployment'   => $general[ 'azure_openai_deployment' ] ?? '',
			'azure_api_version'  => $general[ 'azure_api_version' ] ?? '2024-10-21',
			'chunk_size'         => $general[ 'chunk_size' ] ?? 5,
			'llm_timeout'        => $general[ 'llm_timeout' ] ?? 120,
		);
	}

	/**
	 * Get available providers with their configuration status.
	 *
	 * @return array<string, array{name: string, configured: bool}>
	 */
	public function get_available_providers(): array {
		return array(
			'openai'       => array(
				'name'       => 'OpenAI',
				'configured' => $this->has_api_key( 'openai' ),
			),
			'azure_openai' => array(
				'name'       => 'Azure OpenAI',
				'configured' => $this->has_api_key( 'azure_openai' )
					&& ! empty( $this->get( 'azure_openai_endpoint' ) )
					&& ! empty( $this->get( 'azure_openai_deployment' ) ),
			),
			'anthropic'    => array(
				'name'       => 'Anthropic Claude',
				'configured' => $this->has_api_key( 'anthropic' ),
			),
		);
	}

	/**
	 * Get the first configured provider.
	 *
	 * @return string|null Provider key or null if none configured.
	 */
	public function get_default_configured_provider(): ?string {
		$default   = $this->get( 'default_provider' );
		$providers = $this->get_available_providers();

		// Check if default is configured.
		if ( isset( $providers[ $default ] ) && $providers[ $default ][ 'configured' ] ) {
			return $default;
		}

		// Find first configured provider.
		foreach ( $providers as $key => $info ) {
			if ( $info[ 'configured' ] ) {
				return $key;
			}
		}

		return null;
	}
}
