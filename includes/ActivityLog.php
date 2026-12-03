<?php
/**
 * Activity log: one DB row per agent tool call, capped at 100 rows.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

/**
 * Reads and writes the activity log table.
 */
final class ActivityLog {

	private const TABLE_SUFFIX = 'abilities_relay_log';
	public const  MAX_ROWS     = 100;

	/**
	 * Prefixed log table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

	/**
	 * Create or upgrade the log table.
	 */
	public static function create_table(): void {
		global $wpdb;
		$table      = self::table_name();
		$charset_db = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id      BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			tool_name    VARCHAR(255) NOT NULL DEFAULT '',
			ability_name VARCHAR(255) NOT NULL DEFAULT '',
			called_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			result_ok    TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			KEY user_id   (user_id),
			KEY called_at (called_at)
		) {$charset_db};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Record core Ability runs that the relay script made. Filters
	 * rest_request_after_callbacks, so permission and validation failures count too.
	 *
	 * @param mixed            $response Result or WP_Error.
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed The response, unchanged.
	 */
	public static function capture( $response, $handler, $request ) {
		$tool = (string) $request->get_header( 'X-Abilities-Relay' );

		if ( '' === $tool || ! is_user_logged_in() ) {
			return $response;
		}

		if ( ! preg_match( '#^/wp-abilities/v1/abilities/(.+?)/run$#', $request->get_route(), $matches ) ) {
			return $response;
		}

		$failed = is_wp_error( $response ) || ( $response instanceof \WP_REST_Response && $response->is_error() );

		self::record( $tool, $matches[1], ! $failed );

		return $response;
	}

	/**
	 * Store one call and drop rows beyond MAX_ROWS.
	 *
	 * @param string $tool_name    WebMCP tool name.
	 * @param string $ability_name Ability name.
	 * @param bool   $result_ok    Whether the run succeeded.
	 */
	public static function record( string $tool_name, string $ability_name, bool $result_ok = true ): void {
		global $wpdb;

		$wpdb->insert(
			self::table_name(),
			array(
				'user_id'      => get_current_user_id(),
				'tool_name'    => sanitize_text_field( $tool_name ),
				'ability_name' => sanitize_text_field( $ability_name ),
				'called_at'    => current_time( 'mysql' ),
				'result_ok'    => $result_ok ? 1 : 0,
			),
			array( '%d', '%s', '%s', '%s', '%d' )
		);

		// Prune rows beyond MAX_ROWS.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}abilities_relay_log
				 WHERE id NOT IN (
				   SELECT id FROM (
				     SELECT id FROM {$wpdb->prefix}abilities_relay_log
				     ORDER BY id DESC LIMIT %d
				   ) AS keep
				 )",
				self::MAX_ROWS
			)
		);
	}

	/**
	 * Newest log rows with the user's login.
	 *
	 * @param int $limit Maximum rows.
	 * @return list<array<string,mixed>>
	 */
	public static function get_recent( int $limit = 100 ): array {
		global $wpdb;
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.*, u.user_login
				 FROM {$wpdb->prefix}abilities_relay_log l
				 LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
				 ORDER BY l.id DESC LIMIT %d",
				absint( $limit )
			),
			ARRAY_A
		);
	}
}
