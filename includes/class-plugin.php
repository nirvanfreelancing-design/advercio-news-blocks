<?php
/**
 * Main plugin class: boots every module.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap and module registry.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Modules keyed by id.
	 *
	 * @var array<string, object>
	 */
	private array $modules = array();

	/**
	 * Get (and boot on first call) the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * Boot modules. Each module's register() only adds hooks.
	 *
	 * @return void
	 */
	private function boot(): void {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );

		$this->modules = array(
			'settings' => new Settings(),
			'core'     => new Core_Integration(),
			'assets'   => new Assets(),
			'blocks'   => new Block_Registration(),
			'rest'     => new Rest_Api(),
			'ad_codes' => new Ad_Codes(),
			'updater'  => new Updater(),
		);
		if ( is_admin() ) {
			$this->modules['admin'] = new Admin();
		}

		foreach ( $this->modules as $module ) {
			if ( method_exists( $module, 'register' ) ) {
				$module->register();
			}
		}

		/**
		 * Fires after Advercio News Blocks has registered its modules.
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'advercio_news_blocks_loaded', $this );
	}

	/**
	 * Get a module.
	 *
	 * @param string $id Module id.
	 * @return object|null
	 */
	public function module( string $id ): ?object {
		return $this->modules[ $id ] ?? null;
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'advercio-news-blocks', false, dirname( ADVERCIO_NEWS_BLOCKS_BASENAME ) . '/languages' );
	}

	/**
	 * Activation: store the installed version. No tables are created; settings use defaults until saved.
	 *
	 * @return void
	 */
	public static function activate(): void {
		update_option( 'advercio_news_blocks_version', ADVERCIO_NEWS_BLOCKS_VERSION, false );
	}

	/**
	 * Capability required to change plugin settings.
	 *
	 * @return string
	 */
	public static function admin_capability(): string {
		/**
		 * Filters the capability needed to manage Advercio News Blocks settings.
		 *
		 * @param string $capability Default 'manage_options'.
		 */
		return (string) apply_filters( 'advercio_news_blocks_admin_capability', 'manage_options' );
	}
}
