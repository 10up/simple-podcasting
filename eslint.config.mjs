/**
 * ESLint flat config.
 *
 * Replaces .eslintrc.json and .eslintignore, keeping the project's
 * `recommended` preset, browser globals, core-module list and ignores.
 */

/**
 * WordPress dependencies
 */
// Installed with @wordpress/scripts, which runs this config.
// eslint-disable-next-line import/no-extraneous-dependencies
import wpPlugin from '@wordpress/eslint-plugin';

export default [
	{
		ignores: [
			'node_modules/**',
			'dist/**',
			'build/**',
			'vendor/**',
			'release/**',
			'artifacts/**',
			'assets/js/frontend/vendor/*.js',
		],
	},
	...wpPlugin.configs.recommended,
	{
		languageOptions: {
			globals: {
				jQuery: 'readonly',
				wp: 'readonly',
				FormData: 'readonly',
				fetch: 'readonly',
				ajaxurl: 'readonly',
				// Localized by the plugin with wp_localize_script().
				podcastingEditPostVars: 'readonly',
				podcastingPlatformVars: 'readonly',
				podcastingShowPluginVars: 'readonly',
			},
		},
		settings: {
			'import/core-modules': [
				'@wordpress/api-fetch',
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/compose',
				'@wordpress/core-data',
				'@wordpress/data',
				'@wordpress/date',
				'@wordpress/edit-post',
				'@wordpress/editor',
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/plugins',
				'@wordpress/primitives',
				'@wordpress/rich-text',
			],
		},
	},
];
