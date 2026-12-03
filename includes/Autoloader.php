<?php
/**
 * PSR-4 autoloader for the Abilities_Relay namespace.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

/**
 * Loads plugin classes.
 */
final class Autoloader {

	private const NAMESPACE_PREFIX = 'Abilities_Relay\\';
	private const BASE_DIR         = __DIR__;

	/**
	 * Register the autoloader. Returns false if something already loaded the classes.
	 */
	public static function register(): bool {
		if ( class_exists( Plugin::class, false ) ) {
			return false;
		}

		spl_autoload_register( array( self::class, 'load' ) );
		return true;
	}

	/**
	 * Load a class from the includes/ or admin/ directories.
	 *
	 * Namespace  Abilities_Relay\Admin\*  → <plugin>/admin/
	 * Everything else                     → <plugin>/includes/
	 *
	 * @param string $class_name Fully qualified class name.
	 */
	public static function load( string $class_name ): void {
		if ( 0 !== strpos( $class_name, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( self::NAMESPACE_PREFIX ) );
		$parts    = explode( '\\', $relative );

		if ( 'Admin' === $parts[0] ) {
			array_shift( $parts );
			$base = dirname( self::BASE_DIR ) . '/admin/';
		} else {
			$base = self::BASE_DIR . '/';
		}

		$file = $base . implode( '/', $parts ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}
