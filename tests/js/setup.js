/**
 * Vitest setup file.
 *
 * Sets up the test environment with WordPress-like globals and utilities.
 */

import '@testing-library/jest-dom';

/**
 * Mock WordPress globals.
 */
globalThis.wp = {
	ajax: {
		send: vi.fn(() =>
			Promise.resolve({
				success: true,
				data: {},
			})
		),
	},
};

/**
 * Mock psDesignSystem localized script data.
 */
globalThis.psDesignSystem = {
	ajaxUrl: '/wp-admin/admin-ajax.php',
	nonce: 'test-nonce-12345',
	i18n: {
		confirmDelete: 'Are you sure you want to delete this job?',
		processing: 'Processing...',
		complete: 'Complete',
		failed: 'Failed',
		pending: 'Pending',
		saving: 'Saving...',
		saved: 'Settings saved!',
		error: 'An error occurred. Please try again.',
	},
};

/**
 * Mock jQuery-like AJAX for tests.
 */
globalThis.jQuery = vi.fn((selector) => {
	const element =
		typeof selector === 'string' ? document.querySelector(selector) : selector;

	const $el = {
		element,
		on: vi.fn().mockReturnThis(),
		off: vi.fn().mockReturnThis(),
		click: vi.fn().mockReturnThis(),
		submit: vi.fn().mockReturnThis(),
		val: vi.fn((value) => {
			if (value === undefined) {
				return element?.value || '';
			}
			if (element) element.value = value;
			return $el;
		}),
		text: vi.fn((value) => {
			if (value === undefined) {
				return element?.textContent || '';
			}
			if (element) element.textContent = value;
			return $el;
		}),
		html: vi.fn((value) => {
			if (value === undefined) {
				return element?.innerHTML || '';
			}
			if (element) element.innerHTML = value;
			return $el;
		}),
		prop: vi.fn((prop, value) => {
			if (value === undefined) {
				return element?.[prop];
			}
			if (element) element[prop] = value;
			return $el;
		}),
		attr: vi.fn((attr, value) => {
			if (value === undefined) {
				return element?.getAttribute(attr);
			}
			if (element) element.setAttribute(attr, value);
			return $el;
		}),
		addClass: vi.fn().mockReturnThis(),
		removeClass: vi.fn().mockReturnThis(),
		toggleClass: vi.fn().mockReturnThis(),
		hasClass: vi.fn().mockReturnValue(false),
		show: vi.fn().mockReturnThis(),
		hide: vi.fn().mockReturnThis(),
		fadeIn: vi.fn().mockReturnThis(),
		fadeOut: vi.fn().mockReturnThis(),
		find: vi.fn().mockReturnThis(),
		closest: vi.fn().mockReturnThis(),
		parent: vi.fn().mockReturnThis(),
		data: vi.fn(),
		serialize: vi.fn(() => 'key=value'),
		serializeArray: vi.fn(() => [{ name: 'key', value: 'value' }]),
		trigger: vi.fn().mockReturnThis(),
		preventDefault: vi.fn(),
	};

	return $el;
});

globalThis.jQuery.ajax = vi.fn(() =>
	Promise.resolve({
		success: true,
		data: {},
	})
);

globalThis.jQuery.post = vi.fn(() =>
	Promise.resolve({
		success: true,
		data: {},
	})
);

globalThis.$ = globalThis.jQuery;

/**
 * Mock fetch for API calls.
 */
globalThis.fetch = vi.fn(() =>
	Promise.resolve({
		ok: true,
		json: () => Promise.resolve({ success: true, data: {} }),
	})
);

/**
 * Mock timers.
 */
globalThis.setTimeout = vi.fn((fn) => {
	fn();
	return 1;
});

globalThis.setInterval = vi.fn(() => 1);
globalThis.clearInterval = vi.fn();
globalThis.clearTimeout = vi.fn();

/**
 * Reset mocks between tests.
 */
beforeEach(() => {
	vi.clearAllMocks();
	document.body.innerHTML = '';
});
