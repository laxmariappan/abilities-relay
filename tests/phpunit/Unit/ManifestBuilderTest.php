<?php
/**
 * Tests for ManifestBuilder.
 *
 * Uses Brain\Monkey to stub WordPress functions; no live WP needed.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay\Tests\Unit;

use Abilities_Relay\ManifestBuilder;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class ManifestBuilderTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	// -------------------------------------------------------------------------
	// build() — guard conditions
	// -------------------------------------------------------------------------

	public function test_build_returns_empty_tools_when_not_logged_in(): void {
		Functions\when( 'is_user_logged_in' )->justReturn( false );

		$result = ManifestBuilder::build();

		$this->assertSame( array(), $result['tools'] );
	}

	public function test_build_returns_empty_tools_when_abilities_api_absent(): void {
		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		// wp_get_abilities NOT defined — simulates pre-6.9 WordPress.

		$result = ManifestBuilder::build();

		$this->assertSame( array(), $result['tools'] );
	}

	// -------------------------------------------------------------------------
	// build() — with abilities present
	// -------------------------------------------------------------------------

	public function test_build_includes_show_in_rest_ability(): void {
		$ability = $this->make_ability(
			'core/get-site-info',
			array( 'show_in_rest' => true, 'annotations' => array( 'readonly' => true, 'destructive' => false ) ),
			true  // check_permissions
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( 'core/get-site-info' => $ability ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$result = ManifestBuilder::build();

		$this->assertCount( 1, $result['tools'] );
		$this->assertSame( 'core__get-site-info', $result['tools'][0]['name'] );
		$this->assertTrue( $result['tools'][0]['_meta']['readonly'] );
		$this->assertFalse( $result['tools'][0]['_meta']['destructive'] );
		$this->assertSame( 'core/get-site-info', $result['tools'][0]['_meta']['abilityName'] );
	}

	public function test_build_excludes_non_rest_ability(): void {
		$ability = $this->make_ability(
			'core/get-user-info',
			array( 'show_in_rest' => false ),
			true
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( 'core/get-user-info' => $ability ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$result = ManifestBuilder::build();

		$this->assertSame( array(), $result['tools'] );
	}

	public function test_build_excludes_ability_failing_permission_check(): void {
		$ability = $this->make_ability(
			'core/get-site-info',
			array( 'show_in_rest' => true ),
			false  // check_permissions returns false
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( 'core/get-site-info' => $ability ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$result = ManifestBuilder::build();

		$this->assertSame( array(), $result['tools'] );
	}

	public function test_build_excludes_ability_disabled_in_settings(): void {
		$ability = $this->make_ability(
			'core/get-site-info',
			array( 'show_in_rest' => true ),
			true
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( 'core/get-site-info' => $ability ) );
		// Settings list has only a different ability → get-site-info is excluded.
		Functions\when( 'get_option' )->justReturn( array( 'myplugin/other-ability' ) );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$result = ManifestBuilder::build();

		$this->assertSame( array(), $result['tools'] );
	}

	// -------------------------------------------------------------------------
	// Tool name sanitisation
	// -------------------------------------------------------------------------

	public function test_slash_in_name_becomes_double_underscore(): void {
		$ability = $this->make_ability(
			'myplugin/create-invoice',
			array( 'show_in_rest' => true, 'annotations' => array() ),
			true
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( 'myplugin/create-invoice' => $ability ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$result = ManifestBuilder::build();

		$this->assertSame( 'myplugin__create-invoice', $result['tools'][0]['name'] );
	}

	public function test_version_included_in_manifest(): void {
		Functions\when( 'is_user_logged_in' )->justReturn( false );

		$result = ManifestBuilder::build();

		$this->assertArrayHasKey( 'version', $result );
		$this->assertSame( \Abilities_Relay\Plugin::VERSION, $result['version'] );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Returns a partial mock of WP_Ability.
	 *
	 * @param string  $name
	 * @param array   $meta
	 * @param bool    $permissions_pass
	 * @return \WP_Ability&\PHPUnit\Framework\MockObject\MockObject
	 */
	public function test_saved_empty_list_exposes_nothing(): void {
		$ability = $this->make_ability( 'core/get-site-info', array( 'show_in_rest' => true ), true );

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( $ability ) );
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$this->assertSame( array(), ManifestBuilder::build()['tools'] );
	}

	public function test_permission_wp_error_excludes_ability(): void {
		if ( ! class_exists( 'WP_Error' ) ) {
			eval( 'class WP_Error {}' );
		}

		$ability = $this->make_ability( 'myplugin/denied', array( 'show_in_rest' => true ), new \WP_Error() );

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( $ability ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$this->assertSame( array(), ManifestBuilder::build()['tools'] );
	}

	/**
	 * @dataProvider method_provider
	 */
	public function test_run_method_follows_annotations( array $annotations, string $expected ): void {
		$ability = $this->make_ability(
			'myplugin/thing',
			array( 'show_in_rest' => true, 'annotations' => $annotations ),
			true
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( array( $ability ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$this->assertSame( $expected, ManifestBuilder::build()['tools'][0]['_meta']['method'] );
	}

	public static function method_provider(): array {
		return array(
			'readonly'                   => array( array( 'readonly' => true ), 'GET' ),
			'destructive and idempotent' => array( array( 'destructive' => true, 'idempotent' => true ), 'DELETE' ),
			'destructive only'           => array( array( 'destructive' => true ), 'POST' ),
			'none'                       => array( array(), 'POST' ),
		);
	}

	public function test_colliding_tool_names_are_stable_across_builds(): void {
		$abilities = array(
			$this->make_ability( 'a/b', array( 'show_in_rest' => true ), true ),
			$this->make_ability( 'a__b', array( 'show_in_rest' => true ), true ),
		);

		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'wp_get_abilities' )->justReturn( $abilities );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$first = array_column( ManifestBuilder::build()['tools'], 'name' );

		$this->assertSame( array( 'a__b', 'a__b__1' ), $first );
		$this->assertSame( $first, array_column( ManifestBuilder::build()['tools'], 'name' ) );
	}

	private function make_ability( string $name, array $meta, $permissions ): \WP_Ability {
		// If WP_Ability doesn't exist in this test environment, create a stub.
		if ( ! class_exists( 'WP_Ability' ) ) {
			eval( 'class WP_Ability {}' );
		}

		$mock = $this->getMockBuilder( \WP_Ability::class )
			->disableOriginalConstructor()
			->addMethods( array( 'get_name', 'get_meta', 'get_description', 'get_label', 'get_input_schema', 'check_permissions' ) )
			->getMock();

		$mock->method( 'get_name' )->willReturn( $name );
		$mock->method( 'get_meta' )->willReturn( $meta );
		$mock->method( 'get_description' )->willReturn( 'Test description.' );
		$mock->method( 'get_label' )->willReturn( 'Test Label' );
		$mock->method( 'get_input_schema' )->willReturn( array( 'type' => 'object', 'properties' => array() ) );
		$mock->method( 'check_permissions' )->willReturn( $permissions );

		return $mock;
	}
}
