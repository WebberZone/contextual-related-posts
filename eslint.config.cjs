const config = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...config,
	{
		files: [
			'includes/pro/blocks/src/**/*.js',
			'includes/frontend/blocks/src/**/*.js',
		],
		rules: {
			'import/no-unresolved': 'off',
			'import/no-extraneous-dependencies': 'off',
		},
	},
];
