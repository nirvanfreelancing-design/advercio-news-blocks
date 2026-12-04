/**
 * ESLint flat config: the @wordpress/scripts defaults, plus the WordPress
 * packages that are provided at runtime as `wp.*` globals (webpack externals)
 * and therefore are not installed in node_modules.
 */
const defaults = require( '@wordpress/scripts/config/eslint.config.cjs' );

const runtimePackages = [
	'@wordpress/block-editor',
	'@wordpress/blocks',
	'@wordpress/components',
	'@wordpress/core-data',
	'@wordpress/data',
	'@wordpress/element',
	'@wordpress/html-entities',
	'@wordpress/i18n',
	'@wordpress/primitives',
	'@wordpress/server-side-render',
];

module.exports = [
	...defaults,
	{
		settings: {
			'import/core-modules': runtimePackages,
		},
	},
	{
		files: [ 'tests/js/**/*.js' ],
		rules: {
			// Vitest is a dev dependency, which is correct for tests.
			'import/no-extraneous-dependencies': 'off',
		},
	},
];
