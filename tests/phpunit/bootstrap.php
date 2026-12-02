<?php
/**
 * PHPUnit bootstrap.
 *
 * Unit tests use Brain\Monkey to stub WordPress functions; they do NOT
 * need a live WordPress install. Integration tests run inside wp-env via
 * `wp-env run cli -- phpunit --testsuite integration`.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

define( 'ABSPATH', '/tmp/' );

// Composer autoloader (vendor deps + test namespace autoload-dev).
require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

// Plugin's own PSR-4 autoloader (Abilities_Relay\* classes).
require_once dirname( __DIR__, 2 ) . '/includes/Autoloader.php';
\Abilities_Relay\Autoloader::register();
