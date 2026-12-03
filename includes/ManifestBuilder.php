<?php
/**
 * Builds the WebMCP tool manifest from registered WP_Ability objects.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

/**
 * Turns registered Abilities into WebMCP tool descriptors.
 */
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
			return array(
				'tools'   => array(),
				'version' => Plugin::VERSION,
			);
		}

		$abilities = self::collect();
		$tools     = array();
		$seen      = array();

		foreach ( $abilities as $ability ) {
			$tool = self::map( $ability, $seen );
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

		/**
		 * Every registered Ability.
		 *
		 * @var array<string, \WP_Ability> $all
		 */
		$all = wp_get_abilities();
		// Unset means never saved: allow all. A saved list, even empty, is exact.
		$enabled = get_option( 'abilities_relay_enabled_abilities', false );
		$result  = array();

		foreach ( $all as $ability ) {
			$meta = $ability->get_meta();

			// Must be REST-visible.
			if ( empty( $meta['show_in_rest'] ) ) {
				continue;
			}

			// Per-Ability toggle from the settings page.
			if ( is_array( $enabled ) && ! in_array( $ability->get_name(), $enabled, true ) ) {
				continue;
			}

			// Permission check: same method WP runs at execute time.
			$allowed = $ability->check_permissions();

			if ( $allowed instanceof \WP_Error || ! $allowed ) {
				continue;
			}

			$result[] = $ability;
		}

		return $result;
	}

	/**
	 * Map one WP_Ability → WebMCP tool descriptor, or null to skip.
	 *
	 * @param \WP_Ability         $ability Ability to map.
	 * @param array<string, bool> $seen    Tool names already used in this build.
	 * @return array<string,mixed>|null
	 */
	private static function map( \WP_Ability $ability, array &$seen ): ?array {
		$name = $ability->get_name();

		// WebMCP names allow [a-zA-Z0-9_-]. Map "/" → "__"; collapse anything else.
		$tool_name = (string) preg_replace( '/[^a-zA-Z0-9_\-]/', '__', $name );

		// Collision guard: append an integer suffix.
		$base = $tool_name;
		$i    = 1;
		while ( isset( $seen[ $tool_name ] ) ) {
			$tool_name = $base . '__' . $i;
			++$i;
		}
		$seen[ $tool_name ] = true;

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

		$schema = (array) $ability->get_input_schema();

		// An object schema with no default rejects a missing input, so send {}.
		$send_empty_object = 'object' === ( $schema['type'] ?? null ) && ! array_key_exists( 'default', $schema );

		$tool = array(
			'name'        => $tool_name,
			'description' => $description,
			'inputSchema' => self::json_schema( $schema ),
			// Not passed to registerTool(), but visible to any script on the page.
			'_meta'       => array(
				'abilityName'     => $name,
				'method'          => self::run_method( $annotations ),
				'sendEmptyObject' => $send_empty_object,
				'readonly'        => true === ( $annotations['readonly'] ?? null ),
				'destructive'     => true === ( $annotations['destructive'] ?? null ),
				'webmcpEnabled'   => $webmcp_meta['enabled'] ?? true,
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

	/**
	 * HTTP method the core run endpoint expects. Mirrors
	 * WP_REST_Abilities_V1_Run_Controller::validate_request_method().
	 *
	 * @param array $annotations Ability annotations.
	 * @return string
	 */
	private static function run_method( array $annotations ): string {
		if ( ! empty( $annotations['readonly'] ) ) {
			return 'GET';
		}

		if ( ! empty( $annotations['destructive'] ) && ! empty( $annotations['idempotent'] ) ) {
			return 'DELETE';
		}

		return 'POST';
	}

	/**
	 * Make sure empty PHP arrays that mean "object" encode as {} rather than [].
	 *
	 * @param array $schema Ability input schema.
	 * @return array
	 */
	private static function json_schema( array $schema ): array {
		if ( empty( $schema ) ) {
			$schema = array(
				'type'       => 'object',
				'properties' => array(),
			);
		}

		if ( 'object' === ( $schema['type'] ?? null ) ) {
			foreach ( array( 'properties', 'default' ) as $key ) {
				if ( isset( $schema[ $key ] ) && array() === $schema[ $key ] ) {
					$schema[ $key ] = new \stdClass();
				}
			}
		}

		return $schema;
	}
}
