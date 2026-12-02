<?php
/**
 * Builds the WebMCP tool manifest from registered WP_Ability objects.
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

		$abilities = self::collect();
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
		 * @param list<\WP_Ability>         $abilities Raw ability objects.
		 */
		$tools = (array) apply_filters( 'webmcp_adapter_abilities', $tools, $abilities );

		return array(
			'tools'   => array_values( $tools ),
			'version' => Plugin::VERSION,
		);
	}

	/**
	 * Returns all abilities that:
	 *   - have meta.show_in_rest = true  (the "public" gate)
	 *   - pass check_permissions() for the current user
	 *   - are not disabled via plugin settings
	 *
	 * @return list<\WP_Ability>
	 */
	private static function collect(): array {
		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return array();
		}

		/** @var array<string, \WP_Ability> $all */
		$all     = wp_get_abilities();
		$enabled = get_option( 'abilities_relay_enabled_abilities', array() );
		$result  = array();

		foreach ( $all as $ability ) {
			$meta = $ability->get_meta();

			// Must be REST-visible.
			if ( empty( $meta['show_in_rest'] ) ) {
				continue;
			}

			// Plugin-level on/off (empty list = all on).
			if ( ! empty( $enabled ) && ! in_array( $ability->get_name(), (array) $enabled, true ) ) {
				continue;
			}

			// Permission check: same method WP runs at execute time.
			if ( ! $ability->check_permissions() ) {
				continue;
			}

			$result[] = $ability;
		}

		return $result;
	}

	/**
	 * Map one WP_Ability → WebMCP tool descriptor, or null to skip.
	 *
	 * @param \WP_Ability $ability
	 * @return array<string,mixed>|null
	 */
	private static function map( \WP_Ability $ability ): ?array {
		$name = $ability->get_name();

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

		$meta        = $ability->get_meta();
		$annotations = (array) ( $meta['annotations'] ?? array() );

		// Description: webmcp override → description → label → tool name.
		$webmcp_meta = (array) ( $meta['webmcp'] ?? array() );
		$description = (string) (
			$webmcp_meta['description']
			?? $ability->get_description()
			?? $ability->get_label()
			?? $tool_name
		);

		$tool = array(
			'name'        => $tool_name,
			'description' => $description,
			'inputSchema' => $ability->get_input_schema() ?? array( 'type' => 'object', 'properties' => array() ),
			// _meta consumed by browser JS; never forwarded to the agent.
			'_meta'       => array(
				'abilityName'   => $name,
				'readonly'      => true === ( $annotations['readonly'] ?? null ),
				'destructive'   => true === ( $annotations['destructive'] ?? null ),
				'webmcpEnabled' => $webmcp_meta['enabled'] ?? true,
			),
		);

		/**
		 * Filters a single tool's name, description, schema, or _meta.
		 *
		 * @param array<string,mixed> $tool    Mapped tool descriptor.
		 * @param \WP_Ability         $ability Original ability object.
		 */
		return (array) apply_filters( 'webmcp_adapter_tool_args', $tool, $ability );
	}
}
