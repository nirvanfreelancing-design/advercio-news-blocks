<?php
/**
 * PSR-4-style autoloader using WordPress file naming.
 *
 * Advercio\NewsBlocks\Core_Integration    => includes/class-core-integration.php
 * Advercio\NewsBlocks\Blocks\Latest_News  => includes/blocks/class-latest-news.php
 *
 * @package Advercio\NewsBlocks
 */

namespace Advercio\NewsBlocks;

defined( 'ABSPATH' ) || exit;

/**
 * Class autoloader.
 */
final class Autoloader {

	/**
	 * Namespace prefix.
	 */
	const PREFIX = 'Advercio\\NewsBlocks\\';

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * File path for a class name, or empty string when it is not ours.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return string
	 */
	public static function file_for( string $class_name ): string {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return '';
		}
		$relative = substr( $class_name, strlen( self::PREFIX ) );
		$parts    = explode( '\\', $relative );
		$class    = array_pop( $parts );
		if ( '' === $class || preg_match( '/[^A-Za-z0-9_]/', $class ) ) {
			return '';
		}
		$dir = '';
		foreach ( $parts as $part ) {
			if ( preg_match( '/[^A-Za-z0-9_]/', $part ) ) {
				return '';
			}
			$dir .= strtolower( str_replace( '_', '-', $part ) ) . '/';
		}
		return dirname( __DIR__ ) . '/includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
	}

	/**
	 * Load a class.
	 *
	 * @param string $class_name Class name.
	 * @return void
	 */
	public static function load( string $class_name ): void {
		$file = self::file_for( $class_name );
		if ( '' !== $file && is_readable( $file ) ) {
			require_once $file;
		}
	}
}
