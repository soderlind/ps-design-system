<?php
/**
 * Admin History Page Template
 *
 * @package Soderlind\DesignSystem
 */

defined( 'ABSPATH' ) || exit;

/**
 * Variables available:
 *
 * @var array<object> $jobs List of job records from database
 */

use Soderlind\DesignSystem\Enums\JobStatus;
use Soderlind\DesignSystem\Enums\Scope;
use Soderlind\DesignSystem\Enums\Provider;
?>

<div class="wrap ps-ds-admin">
	<h1><?php esc_html_e( 'Design System History', 'ps-design-system' ); ?></h1>

	<?php if ( empty( $jobs ) ) : ?>
		<div class="notice notice-info">
			<p>
				<?php esc_html_e( 'No design systems generated yet.', 'ps-design-system' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ps-design-system' ) ); ?>">
					<?php esc_html_e( 'Generate your first one!', 'ps-design-system' ); ?>
				</a>
			</p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat striped">
			<thead>
				<tr>
					<th scope="col" class="column-id"><?php esc_html_e( 'ID', 'ps-design-system' ); ?></th>
					<th scope="col" class="column-theme"><?php esc_html_e( 'Theme', 'ps-design-system' ); ?></th>
					<th scope="col" class="column-scope"><?php esc_html_e( 'Scope', 'ps-design-system' ); ?></th>
					<th scope="col" class="column-provider"><?php esc_html_e( 'Provider', 'ps-design-system' ); ?></th>
					<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'ps-design-system' ); ?></th>
					<th scope="col" class="column-date"><?php esc_html_e( 'Date', 'ps-design-system' ); ?></th>
					<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'ps-design-system' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $jobs as $job ) : ?>
					<?php
					$status       = JobStatus::tryFrom( $job->status ) ?? JobStatus::Pending;
					$status_class = $status->cssClass();
					$status_label = $status->label();

					$scope       = Scope::tryFrom( $job->scope );
					$scope_label = $scope?->label() ?? $job->scope;

					$provider       = Provider::tryFrom( $job->provider );
					$provider_label = $provider?->label() ?? $job->provider;

					// Safely get job_meta - handles both object property and potential array access.
					$job_meta_raw = property_exists( $job, 'job_meta' ) ? $job->job_meta : '';
					$meta         = json_decode( $job_meta_raw ?: '', true ) ?? [];
					?>
					<tr id="job-row-<?php echo esc_attr( $job->id ); ?>">
						<td class="column-id"><?php echo esc_html( $job->id ); ?></td>
						<td class="column-theme">
							<strong><?php echo esc_html( $job->theme_slug ); ?></strong>
						</td>
						<td class="column-scope"><?php echo esc_html( $scope_label ); ?></td>
						<td class="column-provider"><?php echo esc_html( $provider_label ); ?></td>
						<td class="column-status">
							<span class="ps-ds-status-badge <?php echo esc_attr( $status_class ); ?>">
								<?php echo esc_html( $status_label ); ?>
							</span>
							<?php if ( JobStatus::Failed->value === $job->status && ! empty( $job->error_message ) ) : ?>
								<span class="ps-ds-error-hint" title="<?php echo esc_attr( $job->error_message ); ?>">ⓘ</span>
							<?php endif; ?>
						</td>
						<td class="column-date">
							<?php
							echo esc_html(
								wp_date(
									get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
									strtotime( $job->created_at )
								)
							);
							?>
						</td>
						<td class="column-actions">
							<?php if ( $status === JobStatus::Complete ) : ?>
								<div class="ps-ds-action-buttons">
									<?php if ( ! empty( $outputs_by_job[ $job->id ]['extraction'] ) ) : ?>
										<button
											type="button"
											class="button button-small ps-ds-download"
											data-job-id="<?php echo esc_attr( $job->id ); ?>"
											data-file-type="extraction"
										>
											<?php esc_html_e( 'Extraction', 'ps-design-system' ); ?>
										</button>
									<?php endif; ?>
									<button type="button" class="button button-small ps-ds-download"
										data-job-id="<?php echo esc_attr( $job->id ); ?>" data-file-type="tokens">
										<?php esc_html_e( 'Tokens', 'ps-design-system' ); ?>
									</button>
									<button type="button" class="button button-small ps-ds-download"
										data-job-id="<?php echo esc_attr( $job->id ); ?>" data-file-type="design-system">
										<?php esc_html_e( 'Full', 'ps-design-system' ); ?>
									</button>
									<?php if ( ! empty( $job->include_styleguide ) ) : ?>
										<button type="button" class="button button-small ps-ds-download"
											data-job-id="<?php echo esc_attr( $job->id ); ?>" data-file-type="styleguide">
											<?php esc_html_e( 'HTML', 'ps-design-system' ); ?>
										</button>
									<?php endif; ?>
									<?php if ( ! empty( $outputs_by_job[ $job->id ]['figma-tokens'] ) ) : ?>
										<button type="button" class="button button-small ps-ds-download"
											data-job-id="<?php echo esc_attr( $job->id ); ?>" data-file-type="figma-tokens">
											<?php esc_html_e( 'Figma', 'ps-design-system' ); ?>
										</button>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<button type="button" class="button button-small button-link-delete ps-ds-delete"
								data-job-id="<?php echo esc_attr( $job->id ); ?>"
								data-nonce="<?php echo esc_attr( wp_create_nonce( 'ps_ds_nonce' ) ); ?>">
								<?php esc_html_e( 'Delete', 'ps-design-system' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<p class="ps-ds-history-footer">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ps-design-system' ) ); ?>"
				class="button button-primary">
				<?php esc_html_e( 'Generate New', 'ps-design-system' ); ?>
			</a>
		</p>
	<?php endif; ?>
</div>