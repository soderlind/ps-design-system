/**
 * PS Design System Admin JavaScript
 *
 * @package Soderlind\DesignSystem
 */

/* global jQuery, psDesignSystem */
(function ($) {
	'use strict';

	const PS_DS = {
		/**
		 * Current polling interval ID
		 * @type {number|null}
		 */
		pollInterval: null,

		/**
		 * Current job ID being processed
		 * @type {number|null}
		 */
		currentJobId: null,

		/**
		 * Initialize the admin scripts
		 */
		init: function () {
			this.bindEvents();
		},

		/**
		 * Bind event handlers
		 */
		bindEvents: function () {
			// Generate page
			$('#ps-ds-generate-form').on('submit', this.handleGenerateSubmit.bind(this));
			$('#ps-ds-new-generation, #ps-ds-retry').on('click', this.handleNewGeneration.bind(this));

			// History page
			$(document).on('click', '.ps-ds-download', this.handleDownload.bind(this));
			$(document).on('click', '.ps-ds-delete', this.handleDelete.bind(this));

			// Settings page
			$('#ps-ds-settings-form').on('submit', this.handleSettingsSave.bind(this));
			$('.ps-ds-toggle-visibility').on('click', this.togglePasswordVisibility.bind(this));
			$('.ps-ds-provider-selector').on('change', this.handleProviderChange.bind(this));

			// Track dirty state for API key fields
			$('.ps-ds-api-key').on('input', function () {
				$(this).data('dirty', true);
			});
		},

		/**
		 * Handle generate form submission
		 * @param {Event} e
		 */
		handleGenerateSubmit: function (e) {
			e.preventDefault();

			const $form = $(e.currentTarget);
			const $submit = $('#ps-ds-start');

			// Validate
			const theme = $('#ps-ds-theme').val();
			if (!theme) {
				this.showError(psDesignSystem.i18n.selectTheme);
				return;
			}

			const provider = $('#ps-ds-provider').val();
			if (!provider) {
				this.showError(psDesignSystem.i18n.selectProvider);
				return;
			}

			// Disable form
			$submit.prop('disabled', true).text(psDesignSystem.i18n.starting);

			// Collect form data
			const data = {
				action: 'ps_ds_start_job',
				nonce: psDesignSystem.nonce,
				theme: theme,
				scope: $('#ps-ds-scope').val(),
				provider: provider,
				include_styleguide: $('#ps-ds-styleguide').is(':checked') ? 1 : 0
			};

			// Start job
			$.post(psDesignSystem.ajaxUrl, data)
				.done((response) => {
					if (response.success) {
						this.currentJobId = response.data.job_id;
						this.showProgress();
						this.startPolling();
					} else {
						this.showError(response.data?.message || psDesignSystem.i18n.unknownError);
						$submit.prop('disabled', false).text(psDesignSystem.i18n.generate);
					}
				})
				.fail(() => {
					this.showError(psDesignSystem.i18n.networkError);
					$submit.prop('disabled', false).text(psDesignSystem.i18n.generate);
				});
		},

		/**
		 * Show progress section
		 */
		showProgress: function () {
			$('.ps-ds-generate-form').hide();
			$('#ps-ds-error').hide();
			$('#ps-ds-results').hide();
			$('#ps-ds-progress').show();
		},

		/**
		 * Start polling for job status
		 */
		startPolling: function () {
			if (this.pollInterval) {
				clearInterval(this.pollInterval);
			}

			this.pollInterval = setInterval(() => {
				this.checkJobStatus();
			}, 2000);

			// Immediate first check
			this.checkJobStatus();
		},

		/**
		 * Check current job status
		 */
		checkJobStatus: function () {
			if (!this.currentJobId) return;

			$.post(psDesignSystem.ajaxUrl, {
				action: 'ps_ds_job_status',
				nonce: psDesignSystem.nonce,
				job_id: this.currentJobId
			})
				.done((response) => {
					if (!response.success) {
						this.stopPolling();
						this.showError(response.data?.message || psDesignSystem.i18n.unknownError);
						return;
					}

					const job = response.data;
					this.updateProgress(job);

					if (job.status === 'complete') {
						this.stopPolling();
						this.showResults(job);
					} else if (job.status === 'failed') {
						this.stopPolling();
						this.showError(job.error || psDesignSystem.i18n.jobFailed);
					}
				})
				.fail(() => {
					// Don't stop on network errors, just retry
					console.warn('Status check failed, will retry...');
				});
		},

		/**
		 * Update progress display
		 * @param {Object} job
		 */
		updateProgress: function (job) {
			const $progress = $('#ps-ds-progress');
			const $fill = $progress.find('.ps-ds-progress-fill');
			const $text = $progress.find('.ps-ds-status-text');
			const $detail = $progress.find('.ps-ds-status-detail');

			// Remove previous status classes
			$progress.removeClass('ps-ds-extracting ps-ds-normalizing ps-ds-synthesizing');

			let percent = 0;
			let statusText = '';
			let detailText = '';

			switch (job.status) {
				case 'pending':
					percent = 5;
					statusText = psDesignSystem.i18n.statusPending;
					break;

				case 'extracting':
					$progress.addClass('ps-ds-extracting');
					// Calculate extraction progress
					if (job.total_chunks) {
						const completed = Number(job.completed_chunks || 0);
						const total = Number(job.total_chunks);
						const currentChunk = Math.min(completed + 1, total);
						percent = 10 + (completed / total) * 40;
						detailText = psDesignSystem.i18n.chunkProgress
							.replace('%1$d', currentChunk)
							.replace('%2$d', total);
					} else {
						percent = 25;
					}
					statusText = psDesignSystem.i18n.statusExtracting;
					break;

				case 'normalizing':
					$progress.addClass('ps-ds-normalizing');
					percent = 55;
					statusText = psDesignSystem.i18n.statusNormalizing;
					break;

				case 'synthesizing':
					$progress.addClass('ps-ds-synthesizing');
					percent = 70;
					statusText = psDesignSystem.i18n.statusSynthesizing;
					detailText = psDesignSystem.i18n.aiProcessing;
					break;

				case 'complete':
					percent = 100;
					statusText = psDesignSystem.i18n.statusComplete;
					break;
			}

			$fill.css('width', percent + '%');
			$text.text(statusText);
			$detail.text(detailText);
		},

		/**
		 * Stop polling
		 */
		stopPolling: function () {
			if (this.pollInterval) {
				clearInterval(this.pollInterval);
				this.pollInterval = null;
			}
		},

		/**
		 * Show results section
		 * @param {Object} job
		 */
		showResults: function (job) {
			const $results = $('#ps-ds-results');
			const $buttons = $results.find('.ps-ds-download-buttons');
			const jobId = job.job_id || job.id || this.currentJobId;

			$buttons.empty();

			// Safely get i18n strings with fallbacks.
			const i18n = (typeof psDesignSystem !== 'undefined' && psDesignSystem.i18n) ? psDesignSystem.i18n : {};

			// Build download buttons
			if (job.outputs) {
				job.outputs.forEach((output) => {
					let icon = 'media-code';
					let label = output.type; // PHP returns 'type', not 'file_type'

					switch (output.type) {
						case 'tokens':
							icon = 'editor-code';
							label = i18n.downloadTokens || 'Tokens';
							break;
						case 'design-system':
							icon = 'media-document';
							label = i18n.downloadFull || 'Design System';
							break;
						case 'styleguide':
							icon = 'welcome-view-site';
							label = i18n.downloadStyleguide || 'Styleguide';
							break;
						case 'extraction':
							icon = 'database';
							label = i18n.downloadExtraction || 'Extraction';
							break;
						case 'figma-tokens':
							icon = 'admin-customizer';
							label = i18n.downloadFigma || 'Figma Tokens';
							break;
						default:
							label = output.type || 'Download';
					}

					const $btn = $('<a>')
						.addClass('ps-ds-download-btn')
						.attr('href', '#')
						.data('job-id', jobId)
						.data('file-type', output.type)
						.html(`<span class="dashicons dashicons-${icon}"></span> ${label}`)
						.on('click', (e) => {
							e.preventDefault();
							this.downloadFile(jobId, output.type);
						});

					$buttons.append($btn);
				});
			}

			$('#ps-ds-progress').hide();
			$results.show();
		},

		/**
		 * Show error
		 * @param {string} message
		 */
		showError: function (message) {
			$('#ps-ds-progress').hide();
			$('#ps-ds-results').hide();
			$('#ps-ds-error').show().find('.ps-ds-error-message').text(message);
		},

		/**
		 * Handle new generation click
		 * @param {Event} e
		 */
		handleNewGeneration: function (e) {
			e.preventDefault();

			this.stopPolling();
			this.currentJobId = null;

			$('#ps-ds-progress').hide();
			$('#ps-ds-results').hide();
			$('#ps-ds-error').hide();
			$('.ps-ds-generate-form').show();
			$('#ps-ds-start').prop('disabled', false).text(psDesignSystem.i18n.generate);
			$('#ps-ds-theme').val('').focus();
		},

		/**
		 * Handle download button click
		 * @param {Event} e
		 */
		handleDownload: function (e) {
			e.preventDefault();

			const $btn = $(e.currentTarget);
			const jobId = $btn.data('job-id');
			const fileType = $btn.data('file-type');

			this.downloadFile(jobId, fileType);
		},

		/**
		 * Download a file
		 * @param {number} jobId
		 * @param {string} fileType
		 */
		downloadFile: function (jobId, fileType) {
			// Build download URL with GET parameters (handler streams file directly)
			const url = new URL(psDesignSystem.ajaxUrl);
			url.searchParams.set('action', 'ps_ds_download_file');
			url.searchParams.set('nonce', psDesignSystem.nonce);
			url.searchParams.set('job_id', jobId);
			url.searchParams.set('type', fileType);

			// Open in new window to trigger download
			window.location.href = url.toString();
		},

		/**
		 * Handle delete button click
		 * @param {Event} e
		 */
		handleDelete: function (e) {
			e.preventDefault();

			if (!confirm(psDesignSystem.i18n.confirmDelete)) {
				return;
			}

			const $btn = $(e.currentTarget);
			const jobId = $btn.data('job-id');
			const nonce = $btn.data('nonce');
			const $row = $(`#job-row-${jobId}`);

			$btn.prop('disabled', true);

			$.post(psDesignSystem.ajaxUrl, {
				action: 'ps_ds_delete_job',
				nonce: nonce,
				job_id: jobId
			})
				.done((response) => {
					if (response.success) {
						$row.fadeOut(300, function () {
							$(this).remove();

							// Check if table is empty
							if ($('.ps-ds-admin tbody tr').length === 0) {
								location.reload();
							}
						});
					} else {
						alert(response.data?.message || psDesignSystem.i18n.deleteError);
						$btn.prop('disabled', false);
					}
				})
				.fail(() => {
					alert(psDesignSystem.i18n.networkError);
					$btn.prop('disabled', false);
				});
		},

		/**
		 * Handle settings form save
		 * @param {Event} e
		 */
		handleSettingsSave: function (e) {
			e.preventDefault();

			const $form = $(e.currentTarget);
			const $submit = $('#ps-ds-save-settings');
			const $spinner = $form.find('.spinner');
			const $status = $form.find('.ps-ds-save-status');

			$submit.prop('disabled', true);
			$spinner.addClass('is-active');
			$status.removeClass('success error').text('');

			// Build form data
			const formData = {
				action: 'ps_ds_save_settings',
				nonce: psDesignSystem.nonce
			};

			// Add all form fields
			$form.find('input, select').each(function () {
				const $field = $(this);
				const name = $field.attr('name');

				if (!name || name === 'ps_ds_nonce') return;

				// Skip password fields that haven't been modified
				if ($field.hasClass('ps-ds-api-key')) {
					if (!$field.data('dirty')) {
						return; // Skip unchanged API keys
					}
				}

				if ($field.attr('type') === 'checkbox') {
					formData[name] = $field.is(':checked') ? '1' : '0';
				} else {
					formData[name] = $field.val();
				}
			});

			$.post(psDesignSystem.ajaxUrl, formData)
				.done((response) => {
					if (response.success) {
						$status.addClass('success').text(psDesignSystem.i18n.settingsSaved);

						// Update configured badges
						if (response.data?.providers) {
							Object.entries(response.data.providers).forEach(([key, configured]) => {
								const $badge = $(`#ps-ds-${key.replace('_', '-')}-key`)
									.closest('td')
									.find('.ps-ds-configured-badge');

								if (configured && $badge.length === 0) {
									$(`#ps-ds-${key.replace('_', '-')}-key`).after(
										`<span class="ps-ds-configured-badge">✓ ${psDesignSystem.i18n.configured}</span>`
									);
								} else if (!configured) {
									$badge.remove();
								}
							});
						}

						// Reset dirty state
						$('.ps-ds-api-key').data('dirty', false);

						setTimeout(() => $status.fadeOut(), 3000);
					} else {
						$status.addClass('error').text(response.data?.message || psDesignSystem.i18n.saveError);
					}
				})
				.fail(() => {
					$status.addClass('error').text(psDesignSystem.i18n.networkError);
				})
				.always(() => {
					$submit.prop('disabled', false);
					$spinner.removeClass('is-active');
				});
		},

		/**
		 * Toggle password field visibility
		 * @param {Event} e
		 */
		togglePasswordVisibility: function (e) {
			e.preventDefault();

			const $btn = $(e.currentTarget);
			const $input = $('#' + $btn.data('target'));
			const $icon = $btn.find('.dashicons');

			if ($input.attr('type') === 'password') {
				$input.attr('type', 'text');
				$icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
			} else {
				$input.attr('type', 'password');
				$icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
			}
		},

		/**
		 * Handle provider selection change
		 * @param {Event} e
		 */
		handleProviderChange: function (e) {
			const provider = $(e.currentTarget).val();
			
			// Hide all provider settings
			$('.ps-ds-provider-settings').hide();
			
			// Show selected provider settings
			$('#ps-ds-provider-' + provider).show();
		}
	};

	// Initialize on document ready
	$(document).ready(function () {
		PS_DS.init();
	});

})(jQuery);
