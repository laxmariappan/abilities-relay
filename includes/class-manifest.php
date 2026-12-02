<?php
/**
 * Builds the Ability manifest: collects public Abilities the current user
 * may run and maps them to WebMCP tool descriptors.
 */

defined( 'ABSPATH' ) || exit;

class Abilities_Relay_Manifest {

	/**
	 * Returns the manifest array: { tools: [...], rest_url: ..., version: ... }
	 *
	 * Each tool entry mirrors a WebMCP ToolDefinition:
	 *   name, description, inputSchema, _meta (internal annotations).
	 */
	public static function build() {
		if ( ! is_user_logged_in() ) {
			return array( 'tools' => array() );
		}

		$abilities = self::collect_abilities();
		$tools     = array();

		foreach ( $abilities as $ability ) {
			$tool = self::map_ability_to_tool( $ability );
			if ( null !== $tool ) {
				$tools[] = $tool;
			}
		}

		/**
		 * Filters the final tool list before it is inlined into the page.
		 *
		 * @param array[] $tools    Array of WebMCP tool descriptors.
		 * @param array[] $abilities Raw Ability objects before mapping.
		 */
		$tools = apply_filters( 'webmcp_adapter_abilities', $tools, $abilities );

		return array(
			'tools'   => array_values( $tools ),
			'version' => ABILITIES_RELAY_VERSION,
		);
	}

	/**
	 * Fetches all registered Abilities that:
	 *  - are marked public
	 *  - pass the current user's permission_callback
	 *  - are not disabled in plugin settings
	 */
	private static function collect_abilities() {
		// Guard: Abilities API requires WP 6.9+.
		if ( ! function_exists( 'wp_get_registered_abilities' ) ) {
			return array();
		}

		$all       = wp_get_registered_abilities();
		$enabled   = get_option( 'abilities_relay_enabled_abilities', array() );
		$collected = array();

		foreach ( $all as $name => $ability ) {
			// Must be explicitly public.
			if ( empty( $ability['meta']['public'] ) ) {
				continue;
			}

			// Plugin-level on/off toggle (empty $enabled = all on).
			if ( ! empty( $enabled ) && ! in_array( $name, $enabled, true ) ) {
				continue;
			}

			// Permission check: same callback WordPress uses at run time.
			if ( isset( $ability['permission_callback'] ) && is_callable( $ability['permission_callback'] ) ) {
				if ( ! call_user_func( $ability['permission_callback'] ) ) {
					continue;
				}
			}

			$collected[ $name ] = $ability;
		}

		return $collected;
	}

	/**
	 * Maps one Ability array to a WebMCP tool descriptor.
	 *
	 * Returns null to skip the Ability entirely.
	 *
	 * @param array $ability Registered Ability definition.
	 * @return array|null
	 */
	private static function map_ability_to_tool( $ability ) {
		$name = $ability['name'] ?? '';
		if ( '' === $name ) {
			return null;
		}

		// WebMCP names: allow [a-zA-Z0-9_-], map "/" → "__".
		$tool_name = preg_replace( '/[^a-zA-Z0-9_\-]/', '__', $name );

		// Collision guard: append a counter suffix if the sanitized name clashes.
		static $seen = array();
		$base = $tool_name;
		$i    = 1;
		while ( isset( $seen[ $tool_name ] ) && $seen[ $tool_name ] !== $name ) {
			$tool_name = $base . '__' . $i;
			++$i;
		}
		$seen[ $tool_name ] = $name;

		// Description: prefer meta.webmcp.description, then description, then label.
		$description = $ability['meta']['webmcp']['description']
			?? $ability['description']
			?? $ability['label']
			?? $tool_name;

		// Input schema: pass through; fall back to empty object.
		$input_schema = $ability['input_schema'] ?? array( 'type' => 'object', 'properties' => array() );

		$annotations = $ability['meta']['annotations'] ?? array();

		$tool = array(
			'name'        => $tool_name,
			'description' => $description,
			'inputSchema' => $input_schema,
			// Internal: not sent to the agent, used by the browser JS.
			'_meta'       => array(
				'abilityName'  => $name,
				'readonly'     => ! empty( $annotations['readonly'] ),
				'destructive'  => ! empty( $annotations['destructive'] ),
				'webmcpEnabled' => $ability['meta']['webmcp']['enabled'] ?? true,
			),
		);

		/**
		 * Filters a single tool's name, description, schema, or _meta.
		 *
		 * @param array $tool    The mapped tool descriptor.
		 * @param array $ability The original Ability definition.
		 */
		return apply_filters( 'webmcp_adapter_tool_args', $tool, $ability );
	}
}
