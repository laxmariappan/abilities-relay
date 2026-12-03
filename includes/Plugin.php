<?php
/**
 * Plugin singleton: boots all subsystems.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

/**
 * Boots the plugin.
 */
final class Plugin {

	public const VERSION = '0.1.0';
	public const DIR     = __DIR__;

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get the single instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks once.
	 */
	private function __construct() {
		$this->register_hooks();
	}

	/**
	 * Forbid cloning.
	 *
	 * @codeCoverageIgnore
	 */
	public function __clone() {
		_doing_it_wrong( __METHOD__, 'Cloning is forbidden.', '0.1.0' );
	}

	/**
	 * Forbid unserializing.
	 *
	 * @codeCoverageIgnore
	 */
	public function __wakeup() {
		_doing_it_wrong( __METHOD__, 'Unserializing is forbidden.', '0.1.0' );
	}

	/**
	 * Attach WordPress hooks.
	 */
	private function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_menu', array( Admin\SettingsPage::class, 'register' ) );
		add_action( 'admin_menu', array( Admin\ActivityPage::class, 'register' ) );
		add_action( 'admin_init', array( Admin\SettingsPage::class, 'init_settings' ) );
		add_filter( 'rest_request_after_callbacks', array( ActivityLog::class, 'capture' ), 10, 3 );

		register_activation_hook(
			dirname( self::DIR ) . '/abilities-relay.php',
			array( ActivityLog::class, 'create_table' )
		);
	}

	/**
	 * Enqueue the browser relay script with the inlined manifest.
	 */
	public function enqueue(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( get_option( 'abilities_relay_enabled', '1' ) !== '1' ) {
			return;
		}

		$manifest = ManifestBuilder::build();

		if ( empty( $manifest['tools'] ) ) {
			return;
		}

		$asset_file = dirname( self::DIR ) . '/build/index.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array(),
				'version'      => self::VERSION,
			);

		wp_enqueue_script(
			'abilities-relay',
			plugin_dir_url( dirname( self::DIR ) . '/abilities-relay.php' ) . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'abilities-relay',
			plugin_dir_url( dirname( self::DIR ) . '/abilities-relay.php' ) . 'build/index.css',
			array(),
			$asset['version']
		);

		wp_localize_script(
			'abilities-relay',
			'abilitiesRelayData',
			array(
				'manifest' => $manifest,
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'restUrl'  => rest_url(),
			)
		);
	}
}
