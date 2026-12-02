<?php
/**
 * Tests for the PSR-4 Autoloader.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay\Tests\Unit;

use Abilities_Relay\Autoloader;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

class AutoloaderTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_autoloader_class_exists(): void {
		$this->assertTrue( class_exists( Autoloader::class ) );
	}

	public function test_load_ignores_unrelated_namespace(): void {
		// Must not throw or attempt to require a file.
		Autoloader::load( 'Some\\Other\\Namespace\\Foo' );
		$this->addToAssertionCount( 1 );
	}

	public function test_load_resolves_plugin_class(): void {
		// ManifestBuilder is in includes/ — it should be loadable via our autoloader.
		$this->assertTrue( class_exists( \Abilities_Relay\ManifestBuilder::class ) );
	}

	public function test_load_resolves_admin_class(): void {
		// Admin\SettingsPage is in admin/ — the Admin\ sub-namespace remap must work.
		$this->assertTrue( class_exists( \Abilities_Relay\Admin\SettingsPage::class ) );
	}

	public function test_load_resolves_activity_log_class(): void {
		$this->assertTrue( class_exists( \Abilities_Relay\ActivityLog::class ) );
	}
}
