<?php
/**
 * Activity log: one DB row per agent tool call, capped at 100 rows.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay;

defined( 'ABSPATH' ) || exit();

final class ActivityLog {

	private const TABLE_SUFFIX = 'abilities_relay_log';
	public const  MAX_ROWS     = 100;

	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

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
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
	 * @return list<array<string,mixed>>
	 */
	public static function get_recent( int $limit = 100 ): array {
		global $wpdb;
		$table = self::table_name();

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT l.*, u.user_login
				 FROM {$table} l
				 LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
				 ORDER BY l.id DESC LIMIT %d",
				absint( $limit )
			),
			ARRAY_A
		);
	}
}
