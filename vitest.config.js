import { defineConfig } from 'vitest/config';

export default defineConfig({
	test: {
		environment: 'happy-dom',
		globals: true,
		setupFiles: ['./tests/js/setup.js'],
		include: ['tests/js/**/*.test.js'],
		coverage: {
			provider: 'v8',
			reporter: ['text', 'json', 'html'],
			include: ['assets/js/**/*.js'],
			exclude: ['**/node_modules/**', '**/*.test.js'],
		},
	},
});
