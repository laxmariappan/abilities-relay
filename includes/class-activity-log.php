<?php
/**
 * Activity log: records every agent tool call (who, which tool, when, result).
 * Keeps last 100 rows; older rows are pruned on each insert.
 */

defined( 'ABSPATH' ) || exit;

class Abilities_Relay_Activity_Log {

	const TABLE_SUFFIX = 'abilities_relay_log';
	const MAX_ROWS     = 100;

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

	public static function create_table() {
		global $wpdb;
		$table      = self::table_name();
		$charset_db = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id     BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			tool_name   VARCHAR(255) NOT NULL DEFAULT '',
			ability_name VARCHAR(255) NOT NULL DEFAULT '',
			called_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			result_ok   TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY called_at (called_at)
		) {$charset_db};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * @param string $tool_name    WebMCP tool name.
	 * @param string $ability_name Original Ability name.
	 * @param bool   $result_ok    Whether the call succeeded.
	 */
	public static function record( $tool_name, $ability_name, $result_ok = true ) {
		global $wpdb;
		$table = self::table_name();

		$wpdb->insert(
			$table,
			array(
				'user_id'      => get_current_user_id(),
				'tool_name'    => sanitize_text_field( $tool_name ),
				'ability_name' => sanitize_text_field( $ability_name ),
				'called_at'    => current_time( 'mysql' ),
				'result_ok'    => $result_ok ? 1 : 0,
			),
			array( '%d', '%s', '%s', '%s', '%d' )
		);

		// Prune oldest rows beyond MAX_ROWS.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE id NOT IN (
					SELECT id FROM (
						SELECT id FROM {$table} ORDER BY id DESC LIMIT %d
					) AS keep
				)",
				self::MAX_ROWS
			)
		);
	}

	/**
	 * Returns the last $limit rows, newest first.
	 *
	 * @param int $limit
	 * @return array
	 */
	public static function get_recent( $limit = 100 ) {
		global $wpdb;
		$table = self::table_name();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.*, u.user_login
				FROM {$table} l
				LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
				ORDER BY l.id DESC
				LIMIT %d",
				absint( $limit )
			),
			ARRAY_A
		);
	}
}
