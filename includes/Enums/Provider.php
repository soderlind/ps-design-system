<?php
/**
 * LLM provider enum.
 *
 * @package Soderlind\DesignSystem
 */

declare(strict_types=1);

namespace Soderlind\DesignSystem\Enums;

/**
 * Enum representing available LLM providers.
 */
enum Provider: string {

	case OpenAI      = 'openai';
	case AzureOpenAI = 'azure_openai';
	case Anthropic   = 'anthropic';

	/**
	 * Get human-readable label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::OpenAI      => 'OpenAI',
			self::AzureOpenAI => 'Azure OpenAI',
			self::Anthropic   => 'Anthropic Claude',
		};
	}

	/**
	 * Get provider class name.
	 *
	 * @return class-string<\Soderlind\DesignSystem\Providers\Provider_Interface>
	 */
	public function className(): string {
		return match ( $this ) {
			self::OpenAI      => \Soderlind\DesignSystem\Providers\OpenAI::class,
			self::AzureOpenAI => \Soderlind\DesignSystem\Providers\Azure_OpenAI::class,
			self::Anthropic   => \Soderlind\DesignSystem\Providers\Anthropic::class,
		};
	}

	/**
	 * Get default model for this provider.
	 */
	public function defaultModel(): string {
		return match ( $this ) {
			self::OpenAI      => 'gpt-4.1',
			self::AzureOpenAI => 'gpt-4.1',
			self::Anthropic   => 'claude-sonnet-4-20250514',
		};
	}

	/**
	 * Get default provider.
	 */
	public static function default(): self {
		return self::OpenAI;
	}

	/**
	 * Get all providers as options array.
	 *
	 * @return array<string, string>
	 */
	public static function options(): array {
		$options = [];
		foreach ( self::cases() as $case ) {
			$options[ $case->value ] = $case->label();
		}
		return $options;
	}
}
