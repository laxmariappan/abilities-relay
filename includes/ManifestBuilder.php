<?php
/**
 * Builds the WebMCP tool manifest from registered Abilities.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

final class ManifestBuilder {

	/**
	 * Returns { tools: [...], version: '...' }.
	 *
	 * Each tool entry is a WebMCP ToolDefinition plus an internal _meta block
	 * the browser JS uses for confirm-card logic (not sent to the agent).
	 *
	 * @return array{tools: list<array<string,mixed>>, version: string}
	 */
	public static function build(): array {
		if ( ! is_user_logged_in() ) {
			return array( 'tools' => array(), 'version' => Plugin::VERSION );
		}

		$abilities = self::collect_abilities();
		$tools     = array();

		foreach ( $abilities as $ability ) {
			$tool = self::map( $ability );
			if ( null !== $tool ) {
				$tools[] = $tool;
			}
		}

		/**
		 * Filters the final tool list before it is inlined into the page.
		 *
		 * @param list<array<string,mixed>> $tools     WebMCP tool descriptors.
		 * @param list<array<string,mixed>> $abilities Raw Ability objects.
		 */
		$tools = (array) apply_filters( 'webmcp_adapter_abilities', $tools, $abilities );

		return array(
			'tools'   => array_values( $tools ),
			'version' => Plugin::VERSION,
		);
	}

	/**
	 * Returns all public, permission-passing Abilities that are not disabled
	 * in the plugin settings.
	 *
	 * @return list<array<string,mixed>>
	 */
	private static function collect_abilities(): array {
		// Guard: Abilities API requires WP 6.9+.
		// TODO: verify exact function name against WP 6.9 release.
		if ( ! function_exists( 'wp_get_registered_abilities' ) ) {
			return array();
		}

		/** @var array<string, array<string,mixed>> $all */
		$all     = wp_get_registered_abilities();
		$enabled = get_option( 'abilities_relay_enabled_abilities', array() );
		$result  = array();

		foreach ( $all as $name => $ability ) {
			$ability['name'] = $name;

			// Must be explicitly public.
			if ( empty( $ability['meta']['public'] ) ) {
				continue;
			}

			// Plugin-level on/off (empty list = all on).
			if ( ! empty( $enabled ) && ! in_array( $name, (array) $enabled, true ) ) {
				continue;
			}

			// Permission check: same callback WordPress runs at execute time.
			if ( isset( $ability['permission_callback'] ) && is_callable( $ability['permission_callback'] ) ) {
				if ( ! call_user_func( $ability['permission_callback'] ) ) {
					continue;
				}
			}

			$result[] = $ability;
		}

		return $result;
	}

	/**
	 * Map one Ability → WebMCP tool descriptor, or null to skip it.
	 *
	 * @param array<string,mixed> $ability
	 * @return array<string,mixed>|null
	 */
	private static function map( array $ability ): ?array {
		$name = (string) ( $ability['name'] ?? '' );
		if ( '' === $name ) {
			return null;
		}

		// WebMCP names allow [a-zA-Z0-9_-]. Map "/" → "__"; collapse anything else.
		$tool_name = (string) preg_replace( '/[^a-zA-Z0-9_\-]/', '__', $name );

		// Collision guard: append an integer suffix.
		static $seen = array();
		$base = $tool_name;
		$i    = 1;
		while ( isset( $seen[ $tool_name ] ) && $seen[ $tool_name ] !== $name ) {
			$tool_name = $base . '__' . $i;
			++$i;
		}
		$seen[ $tool_name ] = $name;

		// Description: webmcp override → description → label → tool name.
		$description = (string) (
			$ability['meta']['webmcp']['description']
			?? $ability['description']
			?? $ability['label']
			?? $tool_name
		);

		$annotations = (array) ( $ability['meta']['annotations'] ?? array() );

		$tool = array(
			'name'        => $tool_name,
			'description' => $description,
			'inputSchema' => $ability['input_schema'] ?? array( 'type' => 'object', 'properties' => array() ),
			// _meta is consumed by our browser JS; never forwarded to the agent.
			'_meta'       => array(
				'abilityName'   => $name,
				'readonly'      => ! empty( $annotations['readonly'] ),
				'destructive'   => ! empty( $annotations['destructive'] ),
				'webmcpEnabled' => $ability['meta']['webmcp']['enabled'] ?? true,
			),
		);

		/**
		 * Filters a single tool's name, description, schema, or _meta.
		 *
		 * @param array<string,mixed> $tool    Mapped tool descriptor.
		 * @param array<string,mixed> $ability Original Ability definition.
		 */
		return (array) apply_filters( 'webmcp_adapter_tool_args', $tool, $ability );
	}
}
