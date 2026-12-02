<?php
/**
 * Plugin Name: Abilities Relay
 * Plugin URI:  https://github.com/laxmariappan/abilities-relay
 * Description: Relay WordPress Abilities to browser AI agents via WebMCP.
 * Version:     0.1.0
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * Author:      Lax Mariappan
 * Author URI:  https://laxmariappan.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: abilities-relay
 */

defined( 'ABSPATH' ) || exit;

define( 'ABILITIES_RELAY_VERSION', '0.1.0' );
define( 'ABILITIES_RELAY_PATH', plugin_dir_path( __FILE__ ) );
define( 'ABILITIES_RELAY_URL', plugin_dir_url( __FILE__ ) );
define( 'ABILITIES_RELAY_SLUG', 'abilities-relay' );

require_once ABILITIES_RELAY_PATH . 'includes/class-manifest.php';
require_once ABILITIES_RELAY_PATH . 'includes/class-activity-log.php';
require_once ABILITIES_RELAY_PATH . 'admin/class-settings-page.php';
require_once ABILITIES_RELAY_PATH . 'admin/class-activity-page.php';

/**
 * Bootstrap on wp-admin page loads.
 */
add_action( 'admin_enqueue_scripts', 'abilities_relay_enqueue' );

/**
 * Enqueue the browser-side relay script and inline the manifest JSON.
 */
function abilities_relay_enqueue() {
	if ( ! is_admin() || ! is_user_logged_in() ) {
		return;
	}

	$manifest = Abilities_Relay_Manifest::build();

	// Nothing to relay? Don't bother loading the script.
	if ( empty( $manifest['tools'] ) ) {
		return;
	}

	$asset_file = ABILITIES_RELAY_PATH . 'build/index.asset.php';

	if ( file_exists( $asset_file ) ) {
		$asset = require $asset_file;
	} else {
		// Fallback for development before the first build.
		$asset = array(
			'dependencies' => array(),
			'version'      => ABILITIES_RELAY_VERSION,
		);
	}

	wp_enqueue_script(
		'abilities-relay',
		ABILITIES_RELAY_URL . 'build/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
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

/**
 * Register settings and admin pages.
 */
add_action( 'admin_menu', array( 'Abilities_Relay_Settings_Page', 'register' ) );
add_action( 'admin_init', array( 'Abilities_Relay_Settings_Page', 'init_settings' ) );

/**
 * Create the activity log table on activation.
 */
register_activation_hook( __FILE__, array( 'Abilities_Relay_Activity_Log', 'create_table' ) );
