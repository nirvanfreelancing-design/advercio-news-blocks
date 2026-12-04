/**
 * Webpack configuration (extends @wordpress/scripts).
 *
 * Entries:
 * - editor:                   one editor bundle that registers every block (build/editor.js, build/editor.css).
 * - common:                   shared front-end styles (build/style-common.css).
 * - blocks/<slug>/frontend:   per-block front-end styles and optional view script
 *                             (build/blocks/<slug>/style-frontend.css, frontend.js).
 *
 * block.json files are copied from src/blocks/<slug>/ to build/blocks/<slug>/ by the default config.
 */
const fs = require( 'fs' );
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const blocksDir = path.resolve( __dirname, 'src/blocks' );
const blockEntries = {};
for ( const slug of fs.readdirSync( blocksDir ) ) {
	const frontend = path.join( blocksDir, slug, 'frontend.js' );
	if ( fs.existsSync( frontend ) ) {
		blockEntries[ `blocks/${ slug }/frontend` ] = frontend;
	}
}

const base = Array.isArray( defaultConfig ) ? defaultConfig[ 0 ] : defaultConfig;

module.exports = {
	...base,
	entry: {
		editor: path.resolve( __dirname, 'src/editor/index.js' ),
		common: path.resolve( __dirname, 'src/common/index.js' ),
		...blockEntries,
	},
};
