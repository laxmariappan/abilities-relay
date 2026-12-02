<?php
/**
 * Tests for ActivityLog.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay\Tests\Unit;

use Abilities_Relay\ActivityLog;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class ActivityLogTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_table_name_uses_wpdb_prefix(): void {
		global $wpdb;

		$wpdb         = new \stdClass();
		$wpdb->prefix = 'wp_';

		$this->assertSame( 'wp_abilities_relay_log', ActivityLog::table_name() );
	}

	public function test_max_rows_constant(): void {
		$this->assertSame( 100, ActivityLog::MAX_ROWS );
	}

	public function test_record_inserts_and_prunes(): void {
		global $wpdb;

		$wpdb         = $this->createMock( \stdClass::class );
		$wpdb->prefix = 'wp_';

		// insert() and query() should each be called once.
		$insert_called = 0;
		$prune_called  = 0;

		Functions\when( 'get_current_user_id' )->justReturn( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'current_time' )->justReturn( '2026-12-03 10:00:00' );

		// Stub wpdb as an object with insert() and query() methods.
		$wpdb_mock           = new class {
			public string $prefix = 'wp_';
			public int $insert_calls = 0;
			public int $prune_calls  = 0;
			public function insert( $table, $data, $formats ): void { ++$this->insert_calls; }
			public function query( $sql ): void { ++$this->prune_calls; }
			public function prepare( $sql, ...$args ): string { return $sql; }
		};

		$GLOBALS['wpdb'] = $wpdb_mock;

		ActivityLog::record( 'core__get-site-info', 'core/get-site-info', true );

		$this->assertSame( 1, $wpdb_mock->insert_calls );
		$this->assertSame( 1, $wpdb_mock->prune_calls );
	}
}
