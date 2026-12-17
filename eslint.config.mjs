/**
 * ESLint flat config. Extends the `@wordpress/scripts` default config.
 */

/**
 * WordPress dependencies
 */
import defaultConfig from '@wordpress/scripts/config/eslint.config.cjs';

export default [
	{
		ignores: [
			'artifacts/**',
			'build/**',
			'dist/**',
			'node_modules/**',
			'release/**',
			'vendor/**',
		],
	},
	...defaultConfig,
	{
		files: [ 'assets/js/**/*.js', 'includes/**/*.js' ],
		languageOptions: {
			globals: {
				ajaxurl: 'readonly',
				jQuery: 'readonly',
				// Localized by the plugin with wp_localize_script().
				podcastingEditPostVars: 'readonly',
				podcastingPlatformVars: 'readonly',
				podcastingShowPluginVars: 'readonly',
			},
		},
		settings: {
			// Provided by WordPress at runtime (the build marks them as externals).
			'import/core-modules': [
				'@wordpress/api-fetch',
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/core-data',
				'@wordpress/data',
				'@wordpress/edit-post',
				'@wordpress/editor',
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/plugins',
				'@wordpress/rich-text',
			],
		},
	},
];
