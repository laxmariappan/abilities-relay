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
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

require_once __DIR__ . '/includes/Autoloader.php';

if ( ! Autoloader::register() ) {
	return;
}

Plugin::instance();
