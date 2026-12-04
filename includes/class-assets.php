<?php
/**
 * Shared asset registration: common front-end stylesheet (+ CSS variables)
 * and the editor bundle (+ editor data).
 *
 * Per-block styles and scripts are declared in each block.json, so WordPress
 * only loads them on pages that contain that block.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Assets.
 */
final class Assets {

	/**
	 * Common style handle.
	 */
	const COMMON = 'advercio-news-blocks-common';

	/**
	 * Editor script/style handle.
	 */
	const EDITOR = 'advercio-news-blocks-editor';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		// Before block registration (init:20) so block.json can reference the handles.
		add_action( 'init', array( $this, 'register_assets' ), 9 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
	}

	/**
	 * Read a build/*.asset.php file.
	 *
	 * @param string $name Asset name (e.g. "editor").
	 * @return array{dependencies: string[], version: string}
	 */
	public static function asset( string $name ): array {
		$file  = ADVERCIO_NEWS_BLOCKS_PATH . 'build/' . $name . '.asset.php';
		$asset = is_readable( $file ) ? require $file : array();
		return array(
			'dependencies' => isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ? $asset['dependencies'] : array(),
			'version'      => isset( $asset['version'] ) ? (string) $asset['version'] : ADVERCIO_NEWS_BLOCKS_VERSION,
		);
	}

	/**
	 * Register shared handles.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		if ( ! Block_Registration::is_built() ) {
			return;
		}
		$common = self::asset( 'common' );
		$load   = (bool) Settings::get( 'advanced', 'load_frontend_css', true );
		wp_register_style(
			self::COMMON,
			$load ? ADVERCIO_NEWS_BLOCKS_URL . 'build/style-common.css' : false,
			array(),
			$common['version']
		);
		if ( Settings::get( 'advanced', 'output_css_variables', true ) ) {
			wp_add_inline_style( self::COMMON, Settings::css_variables() );
		}

		$editor = self::asset( 'editor' );
		wp_register_script( self::EDITOR, ADVERCIO_NEWS_BLOCKS_URL . 'build/editor.js', $editor['dependencies'], $editor['version'], true );
		wp_set_script_translations( self::EDITOR, 'advercio-news-blocks', ADVERCIO_NEWS_BLOCKS_PATH . 'languages' );
		wp_register_style( self::EDITOR, ADVERCIO_NEWS_BLOCKS_URL . 'build/editor.css', array( 'wp-components' ), $editor['version'] );
	}

	/**
	 * Data for the editor bundle.
	 *
	 * @return void
	 */
	public function editor_data(): void {
		if ( ! wp_script_is( self::EDITOR, 'registered' ) ) {
			return;
		}
		$features            = Core_Integration::features();
		$features['version'] = Core_Integration::version();
		$admin               = current_user_can( Plugin::admin_capability() );
		$data                = array(
			'core'             => $features,
			'labels'           => $features['labels'] ? Core_Integration::label_terms() : array(),
			'adCodes'          => current_user_can( 'edit_posts' ) ? Ad_Codes::choices() : array(),
			'canManageAdCodes' => $admin && current_user_can( 'unfiltered_html' ),
			'adCodesUrl'       => $admin ? admin_url( 'edit.php?post_type=' . Ad_Codes::POST_TYPE ) : '',
			'settingsUrl'      => $admin ? Admin::page_url() : '',
			'display'          => Settings::display_defaults(),
		);
		wp_add_inline_script( self::EDITOR, 'window.advercioNewsBlocksEditor = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}
