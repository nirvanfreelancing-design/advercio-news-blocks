<?php
/**
 * Automatic updates from GitHub Releases (YahnisElsts Plugin Update Checker).
 *
 * Only the attached release asset "advercio-news-blocks.zip" is installed (it
 * contains build/ and vendor/ and the correct root folder). GitHub's generated
 * "Source code" archives are never used. GitHub's "latest release" API ignores
 * drafts and pre-releases, so only stable releases are offered.
 *
 * No GitHub credentials are used or shipped: the repository is public.
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Update checker wiring.
 */
final class Updater {

	/**
	 * GitHub repository.
	 */
	const REPOSITORY = 'https://github.com/nirvanfreelancing-design/advercio-news-blocks/';

	/**
	 * Plugin slug (folder name and release ZIP name).
	 */
	const SLUG = 'advercio-news-blocks';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'boot' ), 1 );
	}

	/**
	 * Whether the library is bundled.
	 *
	 * @return bool
	 */
	public static function library_available(): bool {
		return class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' );
	}

	/**
	 * Repository URL (filterable for forks or staging mirrors).
	 *
	 * @return string
	 */
	public static function repository(): string {
		/**
		 * Filters the GitHub repository checked for updates.
		 *
		 * @param string $url Repository URL.
		 */
		return (string) apply_filters( 'advercio_news_blocks_update_repository', self::REPOSITORY );
	}

	/**
	 * Build the update checker.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( ! Settings::get( 'advanced', 'enable_updates', true ) || ! self::library_available() ) {
			return;
		}
		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			self::repository(),
			ADVERCIO_NEWS_BLOCKS_FILE,
			self::SLUG
		);
		if ( ! method_exists( $checker, 'getVcsApi' ) ) {
			return;
		}
		$api = $checker->getVcsApi();
		if ( is_object( $api ) && method_exists( $api, 'enableReleaseAssets' ) ) {
			$require_assets = 2;
			// Vcs\Api::REQUIRE_RELEASE_ASSETS: never fall back to the source archive.
			$api->enableReleaseAssets( '/^advercio-news-blocks\.zip$/i', $require_assets );
		}
	}

	/**
	 * Information for the settings screen.
	 *
	 * @return array{library: bool, enabled: bool, repository: string}
	 */
	public static function info(): array {
		return array(
			'library'    => self::library_available(),
			'enabled'    => (bool) Settings::get( 'advanced', 'enable_updates', true ),
			'repository' => self::repository(),
		);
	}
}
