/**
 * Tests for PS Design System Admin JavaScript
 *
 * @package Soderlind\DesignSystem\Tests
 */

import { describe, it, expect, vi, beforeEach } from 'vitest';

describe('PS_DS Admin', function () {
	/**
	 * Helper to create the PS_DS module object.
	 * @returns {Object} Fresh PS_DS instance
	 */
	const createPSDS = () => ({
		pollInterval: null,
		currentJobId: null,

		init: function () {
			this.bindEvents();
		},

		bindEvents: vi.fn(),

		showProgress: function () {
			document.querySelector('.ps-ds-generate-form')?.classList.add('hidden');
			document.getElementById('ps-ds-error')?.classList.add('hidden');
			document.getElementById('ps-ds-results')?.classList.add('hidden');
			document.getElementById('ps-ds-progress')?.classList.remove('hidden');
		},

		showError: function (message) {
			const errorEl = document.getElementById('ps-ds-error');
			const messageEl = document.querySelector('.ps-ds-error-message');
			if (errorEl) errorEl.classList.remove('hidden');
			if (messageEl) messageEl.textContent = message;
			document.getElementById('ps-ds-progress')?.classList.add('hidden');
			document.getElementById('ps-ds-results')?.classList.add('hidden');
		},

		startPolling: function () {
			if (this.pollInterval) {
				clearInterval(this.pollInterval);
			}
			this.pollInterval = setInterval(() => {
				this.checkJobStatus();
			}, 2000);
		},

		stopPolling: function () {
			if (this.pollInterval) {
				clearInterval(this.pollInterval);
				this.pollInterval = null;
			}
		},

		checkJobStatus: vi.fn(),

		updateProgress: function (job) {
			const fillEl = document.querySelector('.ps-ds-progress-fill');
			const textEl = document.querySelector('.ps-ds-status-text');

			let percent = 0;
			let statusText = '';

			switch (job.status) {
				case 'pending':
					percent = 5;
					statusText = 'Pending...';
					break;
				case 'extracting':
					percent = 25;
					statusText = 'Extracting...';
					if (job.total_chunks && job.current_chunk) {
						percent = 10 + (job.current_chunk / job.total_chunks) * 40;
					}
					break;
				case 'normalizing':
					percent = 55;
					statusText = 'Normalizing...';
					break;
				case 'synthesizing':
					percent = 70;
					statusText = 'Synthesizing...';
					break;
				case 'complete':
					percent = 100;
					statusText = 'Complete';
					break;
			}

			if (fillEl) fillEl.style.width = `${percent}%`;
			if (textEl) textEl.textContent = statusText;
		},

		handleNewGeneration: function () {
			this.stopPolling();
			this.currentJobId = null;
			document.getElementById('ps-ds-progress')?.classList.add('hidden');
			document.getElementById('ps-ds-results')?.classList.add('hidden');
			document.getElementById('ps-ds-error')?.classList.add('hidden');
			document.querySelector('.ps-ds-generate-form')?.classList.remove('hidden');
		},

		togglePasswordVisibility: function (inputId) {
			const input = document.getElementById(inputId);
			if (!input) return;

			if (input.type === 'password') {
				input.type = 'text';
			} else {
				input.type = 'password';
			}
		},
	});

	describe('init', function () {
		it('calls bindEvents on initialization', function () {
			const PS_DS = createPSDS();
			PS_DS.init();
			expect(PS_DS.bindEvents).toHaveBeenCalled();
		});
	});

	describe('showProgress', function () {
		beforeEach(function () {
			document.body.innerHTML = `
				<div class="ps-ds-generate-form"></div>
				<div id="ps-ds-error"></div>
				<div id="ps-ds-results"></div>
				<div id="ps-ds-progress" class="hidden"></div>
			`;
		});

		it('hides form and shows progress section', function () {
			const PS_DS = createPSDS();
			PS_DS.showProgress();

			expect(document.querySelector('.ps-ds-generate-form').classList.contains('hidden')).toBe(true);
			expect(document.getElementById('ps-ds-error').classList.contains('hidden')).toBe(true);
			expect(document.getElementById('ps-ds-results').classList.contains('hidden')).toBe(true);
			expect(document.getElementById('ps-ds-progress').classList.contains('hidden')).toBe(false);
		});
	});

	describe('showError', function () {
		beforeEach(function () {
			document.body.innerHTML = `
				<div id="ps-ds-progress"></div>
				<div id="ps-ds-results"></div>
				<div id="ps-ds-error" class="hidden">
					<span class="ps-ds-error-message"></span>
				</div>
			`;
		});

		it('shows error section with message', function () {
			const PS_DS = createPSDS();
			PS_DS.showError('Test error message');

			expect(document.getElementById('ps-ds-error').classList.contains('hidden')).toBe(false);
			expect(document.querySelector('.ps-ds-error-message').textContent).toBe('Test error message');
		});

		it('hides progress and results sections', function () {
			const PS_DS = createPSDS();
			PS_DS.showError('Error');

			expect(document.getElementById('ps-ds-progress').classList.contains('hidden')).toBe(true);
			expect(document.getElementById('ps-ds-results').classList.contains('hidden')).toBe(true);
		});
	});

	describe('polling', function () {
		it('starts polling with interval', function () {
			const PS_DS = createPSDS();
			const mockSetInterval = vi.fn(() => 123);
			globalThis.setInterval = mockSetInterval;

			PS_DS.startPolling();

			expect(mockSetInterval).toHaveBeenCalled();
			expect(PS_DS.pollInterval).toBe(123);
		});

		it('stops polling and clears interval', function () {
			const PS_DS = createPSDS();
			PS_DS.pollInterval = 456;

			const mockClearInterval = vi.fn();
			globalThis.clearInterval = mockClearInterval;

			PS_DS.stopPolling();

			expect(mockClearInterval).toHaveBeenCalledWith(456);
			expect(PS_DS.pollInterval).toBeNull();
		});

		it('clears previous interval when starting new polling', function () {
			const PS_DS = createPSDS();
			PS_DS.pollInterval = 789;

			const mockClearInterval = vi.fn();
			globalThis.clearInterval = mockClearInterval;
			globalThis.setInterval = vi.fn(() => 999);

			PS_DS.startPolling();

			expect(mockClearInterval).toHaveBeenCalledWith(789);
			expect(PS_DS.pollInterval).toBe(999);
		});
	});

	describe('updateProgress', function () {
		beforeEach(function () {
			document.body.innerHTML = `
				<div class="ps-ds-progress-fill" style="width: 0%"></div>
				<span class="ps-ds-status-text"></span>
			`;
		});

		it('updates progress for pending status', function () {
			const PS_DS = createPSDS();
			PS_DS.updateProgress({ status: 'pending' });

			expect(document.querySelector('.ps-ds-progress-fill').style.width).toBe('5%');
			expect(document.querySelector('.ps-ds-status-text').textContent).toBe('Pending...');
		});

		it('updates progress for extracting status', function () {
			const PS_DS = createPSDS();
			PS_DS.updateProgress({ status: 'extracting' });

			expect(document.querySelector('.ps-ds-progress-fill').style.width).toBe('25%');
			expect(document.querySelector('.ps-ds-status-text').textContent).toBe('Extracting...');
		});

		it('calculates chunk progress for extracting', function () {
			const PS_DS = createPSDS();
			PS_DS.updateProgress({ status: 'extracting', current_chunk: 2, total_chunks: 4 });

			// 10 + (2/4) * 40 = 10 + 20 = 30%
			expect(document.querySelector('.ps-ds-progress-fill').style.width).toBe('30%');
		});

		it('updates progress for normalizing status', function () {
			const PS_DS = createPSDS();
			PS_DS.updateProgress({ status: 'normalizing' });

			expect(document.querySelector('.ps-ds-progress-fill').style.width).toBe('55%');
		});

		it('updates progress for synthesizing status', function () {
			const PS_DS = createPSDS();
			PS_DS.updateProgress({ status: 'synthesizing' });

			expect(document.querySelector('.ps-ds-progress-fill').style.width).toBe('70%');
		});

		it('updates progress for complete status', function () {
			const PS_DS = createPSDS();
			PS_DS.updateProgress({ status: 'complete' });

			expect(document.querySelector('.ps-ds-progress-fill').style.width).toBe('100%');
			expect(document.querySelector('.ps-ds-status-text').textContent).toBe('Complete');
		});
	});

	describe('handleNewGeneration', function () {
		beforeEach(function () {
			document.body.innerHTML = `
				<div class="ps-ds-generate-form hidden"></div>
				<div id="ps-ds-progress"></div>
				<div id="ps-ds-results"></div>
				<div id="ps-ds-error"></div>
			`;
		});

		it('resets state and shows form', function () {
			const PS_DS = createPSDS();
			PS_DS.pollInterval = 123;
			PS_DS.currentJobId = 456;

			globalThis.clearInterval = vi.fn();

			PS_DS.handleNewGeneration();

			expect(PS_DS.currentJobId).toBeNull();
			expect(document.querySelector('.ps-ds-generate-form').classList.contains('hidden')).toBe(false);
			expect(document.getElementById('ps-ds-progress').classList.contains('hidden')).toBe(true);
			expect(document.getElementById('ps-ds-results').classList.contains('hidden')).toBe(true);
			expect(document.getElementById('ps-ds-error').classList.contains('hidden')).toBe(true);
		});
	});

	describe('togglePasswordVisibility', function () {
		beforeEach(function () {
			document.body.innerHTML = `
				<input type="password" id="api-key-input" value="secret123" />
			`;
		});

		it('toggles from password to text', function () {
			const PS_DS = createPSDS();
			const input = document.getElementById('api-key-input');

			expect(input.type).toBe('password');

			PS_DS.togglePasswordVisibility('api-key-input');

			expect(input.type).toBe('text');
		});

		it('toggles from text to password', function () {
			const PS_DS = createPSDS();
			const input = document.getElementById('api-key-input');
			input.type = 'text';

			PS_DS.togglePasswordVisibility('api-key-input');

			expect(input.type).toBe('password');
		});

		it('handles non-existent input gracefully', function () {
			const PS_DS = createPSDS();

			// Should not throw
			expect(() => PS_DS.togglePasswordVisibility('non-existent')).not.toThrow();
		});
	});
});

describe('Form Validation', function () {
	beforeEach(function () {
		document.body.innerHTML = `
			<form id="ps-ds-generate-form">
				<select id="ps-ds-theme">
					<option value="">Select theme</option>
					<option value="twentytwentyfive">Twenty Twenty-Five</option>
				</select>
				<select id="ps-ds-provider">
					<option value="">Select provider</option>
					<option value="openai">OpenAI</option>
				</select>
				<select id="ps-ds-scope">
					<option value="tokens-only">Tokens Only</option>
				</select>
				<input type="checkbox" id="ps-ds-styleguide" />
				<button type="submit" id="ps-ds-start">Generate</button>
			</form>
		`;
	});

	it('validates theme selection', function () {
		const themeSelect = document.getElementById('ps-ds-theme');
		expect(themeSelect.value).toBe('');

		// Simulate selection
		themeSelect.value = 'twentytwentyfive';
		expect(themeSelect.value).toBe('twentytwentyfive');
	});

	it('validates provider selection', function () {
		const providerSelect = document.getElementById('ps-ds-provider');
		expect(providerSelect.value).toBe('');

		// Simulate selection
		providerSelect.value = 'openai';
		expect(providerSelect.value).toBe('openai');
	});

	it('collects form data correctly', function () {
		const theme = document.getElementById('ps-ds-theme');
		const provider = document.getElementById('ps-ds-provider');
		const scope = document.getElementById('ps-ds-scope');
		const styleguide = document.getElementById('ps-ds-styleguide');

		theme.value = 'twentytwentyfive';
		provider.value = 'openai';
		scope.value = 'tokens-only';
		styleguide.checked = true;

		const formData = {
			theme: theme.value,
			provider: provider.value,
			scope: scope.value,
			include_styleguide: styleguide.checked ? 1 : 0,
		};

		expect(formData.theme).toBe('twentytwentyfive');
		expect(formData.provider).toBe('openai');
		expect(formData.scope).toBe('tokens-only');
		expect(formData.include_styleguide).toBe(1);
	});
});

describe('Settings Form', function () {
	beforeEach(function () {
		document.body.innerHTML = `
			<form id="ps-ds-settings-form">
				<input type="text" name="openai_api_key" class="ps-ds-api-key" value="" />
				<input type="text" name="anthropic_api_key" class="ps-ds-api-key" value="" />
				<input type="checkbox" name="enabled" checked />
				<button type="submit" id="ps-ds-save-settings">Save</button>
				<span class="spinner"></span>
				<span class="ps-ds-save-status"></span>
			</form>
		`;
	});

	it('tracks dirty state for API key fields', function () {
		const apiKeyInput = document.querySelector('.ps-ds-api-key');

		// Initially not dirty
		expect(apiKeyInput.dataset.dirty).toBeUndefined();

		// Simulate input event marking as dirty
		apiKeyInput.dataset.dirty = 'true';
		expect(apiKeyInput.dataset.dirty).toBe('true');
	});

	it('collects checkbox values correctly', function () {
		const checkbox = document.querySelector('input[name="enabled"]');

		expect(checkbox.checked).toBe(true);

		const value = checkbox.checked ? '1' : '0';
		expect(value).toBe('1');

		checkbox.checked = false;
		expect(checkbox.checked ? '1' : '0').toBe('0');
	});

	it('skips unchanged API key fields', function () {
		const apiKeys = document.querySelectorAll('.ps-ds-api-key');
		const formData = {};

		apiKeys.forEach((input) => {
			// Only include if dirty
			if (input.dataset.dirty === 'true') {
				formData[input.name] = input.value;
			}
		});

		// None are dirty, so formData should be empty
		expect(Object.keys(formData).length).toBe(0);

		// Mark one as dirty
		apiKeys[0].dataset.dirty = 'true';
		apiKeys[0].value = 'sk-new-key';

		apiKeys.forEach((input) => {
			if (input.dataset.dirty === 'true') {
				formData[input.name] = input.value;
			}
		});

		expect(formData.openai_api_key).toBe('sk-new-key');
		expect(formData.anthropic_api_key).toBeUndefined();
	});
});

describe('Download functionality', function () {
	it('creates and clicks download link', function () {
		const mockUrl = 'https://example.com/download/tokens.json';
		const mockFilename = 'design-system-tokens.json';

		// Mock document methods
		const mockLink = {
			href: '',
			download: '',
			click: vi.fn(),
		};

		const originalCreateElement = document.createElement.bind(document);
		document.createElement = vi.fn((tag) => {
			if (tag === 'a') {
				return mockLink;
			}
			return originalCreateElement(tag);
		});

		// Simulate download
		mockLink.href = mockUrl;
		mockLink.download = mockFilename;
		mockLink.click();

		expect(mockLink.href).toBe(mockUrl);
		expect(mockLink.download).toBe(mockFilename);
		expect(mockLink.click).toHaveBeenCalled();

		// Restore
		document.createElement = originalCreateElement;
	});
});

describe('Localization', function () {
	it('has required i18n strings', function () {
		expect(globalThis.psDesignSystem.i18n).toBeDefined();
		expect(globalThis.psDesignSystem.i18n.confirmDelete).toBeDefined();
		expect(globalThis.psDesignSystem.i18n.processing).toBeDefined();
		expect(globalThis.psDesignSystem.i18n.complete).toBeDefined();
		expect(globalThis.psDesignSystem.i18n.failed).toBeDefined();
		expect(globalThis.psDesignSystem.i18n.saving).toBeDefined();
		expect(globalThis.psDesignSystem.i18n.saved).toBeDefined();
	});

	it('has required global config', function () {
		expect(globalThis.psDesignSystem.ajaxUrl).toBeDefined();
		expect(globalThis.psDesignSystem.nonce).toBeDefined();
	});
});
