<?php
/**
 * Admin Generate Page Template
 *
 * @package Soderlind\DesignSystem
 */

defined( 'ABSPATH' ) || exit;

/**
 * Variables available:
 *
 * @var array<string, array{name: string, version: string, is_block_theme: bool, is_child: bool}> $themes
 * @var array<string, array{name: string, configured: bool}> $providers
 * @var array<string, mixed> $defaults
 */
?>

<div class="wrap ps-ds-admin">
	<h1><?php esc_html_e( 'Generate Design System', 'ps-design-system' ); ?></h1>

	<div class="ps-ds-generate-form">
		<form id="ps-ds-generate-form">
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="ps-ds-theme"><?php esc_html_e( 'Theme', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<select id="ps-ds-theme" name="theme" required>
							<option value=""><?php esc_html_e( '— Select Theme —', 'ps-design-system' ); ?></option>
							<?php foreach ( $themes as $slug => $theme ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>">
									<?php
									echo esc_html( $theme['name'] );
									if ( $theme['is_block_theme'] ) {
										echo ' (Block)';
									}
									if ( $theme['is_child'] ) {
										echo ' — Child';
									}
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Select the WordPress theme to extract design tokens from.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="ps-ds-scope"><?php esc_html_e( 'Scope', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<select id="ps-ds-scope" name="scope">
							<option value="tokens-only" <?php selected( $defaults['default_scope'] ?? '', 'tokens-only' ); ?>>
								<?php esc_html_e( 'Tokens Only', 'ps-design-system' ); ?>
							</option>
							<option value="tokens-components" <?php selected( $defaults['default_scope'] ?? 'tokens-components', 'tokens-components' ); ?>>
								<?php esc_html_e( 'Tokens + Components', 'ps-design-system' ); ?>
							</option>
							<option value="full-system" <?php selected( $defaults['default_scope'] ?? '', 'full-system' ); ?>>
								<?php esc_html_e( 'Full System', 'ps-design-system' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Tokens Only: Colors, typography, spacing. Tokens + Components: Adds component detection. Full System: Complete analysis including templates.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="ps-ds-provider"><?php esc_html_e( 'AI Provider', 'ps-design-system' ); ?></label>
					</th>
					<td>
						<select id="ps-ds-provider" name="provider">
							<?php foreach ( $providers as $key => $provider ) : ?>
								<option
									value="<?php echo esc_attr( $key ); ?>"
									<?php selected( $defaults['default_provider'] ?? 'openai', $key ); ?>
									<?php disabled( ! $provider['configured'] ); ?>
								>
									<?php
									echo esc_html( $provider['name'] );
									if ( ! $provider['configured'] ) {
										echo ' — ' . esc_html__( 'Not configured', 'ps-design-system' );
									}
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php
						$any_configured = false;
						foreach ( $providers as $p ) {
							if ( $p['configured'] ) {
								$any_configured = true;
								break;
							}
						}
						if ( ! $any_configured ) :
							?>
							<p class="description ps-ds-warning">
								<?php
								printf(
									/* translators: %s: Settings page URL */
									esc_html__( 'No providers configured. Please add API keys in %s.', 'ps-design-system' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=ps-design-system-settings' ) ) . '">' . esc_html__( 'Settings', 'ps-design-system' ) . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<?php esc_html_e( 'Options', 'ps-design-system' ); ?>
					</th>
					<td>
						<label>
							<input
								type="checkbox"
								id="ps-ds-styleguide"
								name="include_styleguide"
								value="1"
								<?php checked( $defaults['include_styleguide'] ?? false ); ?>
							>
							<?php esc_html_e( 'Generate HTML Styleguide', 'ps-design-system' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Creates a standalone HTML file with live token previews.', 'ps-design-system' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" id="ps-ds-start" class="button button-primary button-hero" <?php disabled( ! $any_configured ); ?>>
					<?php esc_html_e( 'Generate Design System', 'ps-design-system' ); ?>
				</button>
			</p>
		</form>
	</div>

	<div id="ps-ds-progress" class="ps-ds-progress" style="display: none;">
		<h2><?php esc_html_e( 'Processing...', 'ps-design-system' ); ?></h2>

		<div class="ps-ds-progress-bar">
			<div class="ps-ds-progress-fill" style="width: 0%;"></div>
		</div>

		<div class="ps-ds-status">
			<span class="ps-ds-status-text"><?php esc_html_e( 'Starting...', 'ps-design-system' ); ?></span>
			<span class="ps-ds-status-detail"></span>
		</div>
	</div>

	<div id="ps-ds-results" class="ps-ds-results" style="display: none;">
		<h2><?php esc_html_e( 'Generation Complete!', 'ps-design-system' ); ?></h2>

		<div class="ps-ds-downloads">
			<h3><?php esc_html_e( 'Download Files', 'ps-design-system' ); ?></h3>
			<div class="ps-ds-download-buttons"></div>
		</div>

		<p>
			<a href="#" id="ps-ds-new-generation" class="button">
				<?php esc_html_e( '← Generate Another', 'ps-design-system' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ps-design-system-history' ) ); ?>" class="button">
				<?php esc_html_e( 'View History', 'ps-design-system' ); ?>
			</a>
		</p>
	</div>

	<div id="ps-ds-error" class="ps-ds-error notice notice-error" style="display: none;">
		<p><strong><?php esc_html_e( 'Error:', 'ps-design-system' ); ?></strong> <span class="ps-ds-error-message"></span></p>
		<p>
			<a href="#" id="ps-ds-retry" class="button"><?php esc_html_e( 'Try Again', 'ps-design-system' ); ?></a>
		</p>
	</div>
</div>
