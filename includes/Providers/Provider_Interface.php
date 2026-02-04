<?php
/**
 * LLM provider interface.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Providers;

/**
 * Interface for LLM providers.
 */
interface Provider_Interface {

	/**
	 * Get provider name.
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * Check if provider is configured.
	 *
	 * @return bool
	 */
	public function is_configured(): bool;

	/**
	 * Send a completion request.
	 *
	 * @param string $system_prompt System prompt.
	 * @param string $user_prompt   User prompt.
	 * @param array  $options       Additional options.
	 * @return array{success: bool, content: string, error?: string, usage?: array}
	 */
	public function complete( string $system_prompt, string $user_prompt, array $options = array() ): array;
}
