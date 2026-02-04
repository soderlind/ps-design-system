<?php
/**
 * Admin Settings Page Template
 *
 * @package Soderlind\DesignSystem
 */

defined( 'ABSPATH' ) || exit;

/**
 * Variables available:
 *
 * @var array<string, array{name: string, configured: bool}> $providers
 * @var array<string, mixed> $settings Current settings
 */

$current_provider = $settings['default_provider'] ?? 'openai';
?>

<div class="wrap ps-ds-admin ps-ds-settings">
	<h1><?php esc_html_e( 'Design System Settings', 'ps-design-system' ); ?></h1>

	<form id="ps-ds-settings-form" method="post">
		<?php wp_nonce_field( 'ps_ds_save_settings', 'ps_ds_nonce' ); ?>

		<!-- Provider Selection -->
		<h2 class="title"><?php esc_html_e( 'AI Provider', 'ps-design-system' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Select your AI provider and configure its API credentials. Keys are encrypted at rest.', 'ps-design-system' ); ?>
		</p>

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="ps-ds-provider-select"><?php esc_html_e( 'Provider', 'ps-design-system' ); ?></label>
				</th>
				<td>
					<select id="ps-ds-provider-select" name="default_provider" class="ps-ds-provider-selector">
						<?php foreach ( $providers as $key => $provider ) : ?>
							<option
								value="<?php echo esc_attr( $key ); ?>"
								<?php selected( $current_provider, $key ); ?>
								data-configured="<?php echo $provider['configured'] ? '1' : '0'; ?>"
							>
								<?php echo esc_html( $provider['name'] ); ?>
								<?php if ( $provider['configured'] ) : ?>
									✓
								<?php endif; ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						<?php esc_html_e( 'This will be the default provider for new design system generations.', 'ps-design-system' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<!-- OpenAI Settings -->
		<div id="ps-ds-provider-openai" class="ps-ds-provider-settings" <?php echo $current_provider !== 'openai' ? 'style="display:none;"' : ''; ?>>
			<h3><?php esc_html_e( 'OpenAI Configuration', 'ps-design-system' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="ps-ds-openai-key"><?php esc_html_e( 'API Key', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<div class="ps-ds-input-group">
							<input
								type="password"
								id="ps-ds-openai-key"
								name="openai_key"
								class="regular-text ps-ds-api-key"
								value="<?php echo $providers['openai']['configured'] ? '••••••••••••••••' : ''; ?>"
								placeholder="sk-..."
								autocomplete="off"
							>
							<button type="button" class="button ps-ds-toggle-visibility" data-target="ps-ds-openai-key">
								<span class="dashicons dashicons-visibility"></span>
							</button>
							<?php if ( $providers['openai']['configured'] ) : ?>
								<span class="ps-ds-configured-badge">✓ <?php esc_html_e( 'Configured', 'ps-design-system' ); ?></span>
							<?php endif; ?>
						</div>
						<p class="description">
							<?php
							printf(
								/* translators: %s: OpenAI platform URL */
								esc_html__( 'Get your API key from %s', 'ps-design-system' ),
								'<a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener">platform.openai.com</a>'
							);
							?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Azure OpenAI Settings -->
		<div id="ps-ds-provider-azure_openai" class="ps-ds-provider-settings" <?php echo $current_provider !== 'azure_openai' ? 'style="display:none;"' : ''; ?>>
			<h3><?php esc_html_e( 'Azure OpenAI Configuration', 'ps-design-system' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="ps-ds-azure-endpoint"><?php esc_html_e( 'Endpoint', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<input
							type="url"
							id="ps-ds-azure-endpoint"
							name="azure_endpoint"
							class="regular-text"
							value="<?php echo esc_attr( $settings['azure_endpoint'] ?? '' ); ?>"
							placeholder="https://your-resource.openai.azure.com"
						>
						<p class="description">
							<?php esc_html_e( 'Your Azure OpenAI resource endpoint URL.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="ps-ds-azure-deployment"><?php esc_html_e( 'Deployment', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="ps-ds-azure-deployment"
							name="azure_deployment"
							class="regular-text"
							value="<?php echo esc_attr( $settings['azure_deployment'] ?? '' ); ?>"
							placeholder="gpt-4o"
						>
						<p class="description">
							<?php esc_html_e( 'The name of your Azure OpenAI model deployment.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="ps-ds-azure-api-version"><?php esc_html_e( 'API Version', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="ps-ds-azure-api-version"
							name="azure_api_version"
							class="regular-text"
							value="<?php echo esc_attr( $settings['azure_api_version'] ?? '2024-10-21' ); ?>"
							placeholder="2024-10-21"
						>
						<p class="description">
							<?php esc_html_e( 'Azure OpenAI API version.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="ps-ds-azure-key"><?php esc_html_e( 'API Key', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<div class="ps-ds-input-group">
							<input
								type="password"
								id="ps-ds-azure-key"
								name="azure_openai_key"
								class="regular-text ps-ds-api-key"
								value="<?php echo $providers['azure_openai']['configured'] ? '••••••••••••••••' : ''; ?>"
								autocomplete="off"
							>
							<button type="button" class="button ps-ds-toggle-visibility" data-target="ps-ds-azure-key">
								<span class="dashicons dashicons-visibility"></span>
							</button>
							<?php if ( $providers['azure_openai']['configured'] ) : ?>
								<span class="ps-ds-configured-badge">✓ <?php esc_html_e( 'Configured', 'ps-design-system' ); ?></span>
							<?php endif; ?>
						</div>
						<p class="description">
							<?php esc_html_e( 'Your Azure OpenAI API key from the Azure portal.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Anthropic Settings -->
		<div id="ps-ds-provider-anthropic" class="ps-ds-provider-settings" <?php echo $current_provider !== 'anthropic' ? 'style="display:none;"' : ''; ?>>
			<h3><?php esc_html_e( 'Anthropic Configuration', 'ps-design-system' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="ps-ds-anthropic-key"><?php esc_html_e( 'API Key', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<div class="ps-ds-input-group">
							<input
								type="password"
								id="ps-ds-anthropic-key"
								name="anthropic_key"
								class="regular-text ps-ds-api-key"
								value="<?php echo $providers['anthropic']['configured'] ? '••••••••••••••••' : ''; ?>"
								placeholder="sk-ant-..."
								autocomplete="off"
							>
							<button type="button" class="button ps-ds-toggle-visibility" data-target="ps-ds-anthropic-key">
								<span class="dashicons dashicons-visibility"></span>
							</button>
							<?php if ( $providers['anthropic']['configured'] ) : ?>
								<span class="ps-ds-configured-badge">✓ <?php esc_html_e( 'Configured', 'ps-design-system' ); ?></span>
							<?php endif; ?>
						</div>
						<p class="description">
							<?php
							printf(
								/* translators: %s: Anthropic console URL */
								esc_html__( 'Get your API key from %s', 'ps-design-system' ),
								'<a href="https://console.anthropic.com/account/keys" target="_blank" rel="noopener">console.anthropic.com</a>'
							);
							?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Generation Defaults -->
		<h2 class="title"><?php esc_html_e( 'Generation Defaults', 'ps-design-system' ); ?></h2>

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="ps-ds-default-scope"><?php esc_html_e( 'Default Scope', 'ps-design-system' ); ?></label>
				</th>
				<td>
					<select id="ps-ds-default-scope" name="default_scope">
						<option value="tokens-only" <?php selected( $settings['default_scope'] ?? '', 'tokens-only' ); ?>>
							<?php esc_html_e( 'Tokens Only', 'ps-design-system' ); ?>
						</option>
						<option value="tokens-components" <?php selected( $settings['default_scope'] ?? 'tokens-components', 'tokens-components' ); ?>>
							<?php esc_html_e( 'Tokens + Components', 'ps-design-system' ); ?>
						</option>
						<option value="full-system" <?php selected( $settings['default_scope'] ?? '', 'full-system' ); ?>>
							<?php esc_html_e( 'Full System', 'ps-design-system' ); ?>
						</option>
					</select>
					<p class="description">
						<?php esc_html_e( 'What to extract by default when generating a design system.', 'ps-design-system' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Output Options', 'ps-design-system' ); ?>
				</th>
				<td>
					<label>
						<input
							type="checkbox"
							name="include_styleguide"
							value="1"
							<?php checked( $settings['include_styleguide'] ?? false ); ?>
						>
						<?php esc_html_e( 'Include HTML styleguide by default', 'ps-design-system' ); ?>
					</label>
				</td>
			</tr>
		</table>

		<!-- Advanced Settings -->
		<h2 class="title"><?php esc_html_e( 'Advanced', 'ps-design-system' ); ?></h2>

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="ps-ds-chunk-size"><?php esc_html_e( 'Files per Chunk', 'ps-design-system' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						id="ps-ds-chunk-size"
						name="chunk_size"
						class="small-text"
						min="1"
						max="20"
						value="<?php echo esc_attr( $settings['chunk_size'] ?? 5 ); ?>"
					>
					<p class="description">
						<?php esc_html_e( 'Number of files to process per background job. Lower = less memory, more overhead.', 'ps-design-system' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ps-ds-timeout"><?php esc_html_e( 'LLM Timeout', 'ps-design-system' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						id="ps-ds-timeout"
						name="llm_timeout"
						class="small-text"
						min="30"
						max="300"
						value="<?php echo esc_attr( $settings['llm_timeout'] ?? 120 ); ?>"
					>
					<span class="description"><?php esc_html_e( 'seconds', 'ps-design-system' ); ?></span>
					<p class="description">
						<?php esc_html_e( 'Maximum time to wait for AI provider response.', 'ps-design-system' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" id="ps-ds-save-settings" class="button button-primary">
				<?php esc_html_e( 'Save Settings', 'ps-design-system' ); ?>
			</button>
			<span class="spinner"></span>
			<span class="ps-ds-save-status"></span>
		</p>
	</form>
</div>
