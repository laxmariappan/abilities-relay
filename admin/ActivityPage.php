<?php
/**
 * Activity log page: last 100 agent tool calls.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay\Admin;

use Abilities_Relay\ActivityLog;

defined( 'ABSPATH' ) || exit();

/**
 * Activity log screen under Settings.
 */
final class ActivityPage {

	public const MENU_SLUG = 'abilities-relay-activity';

	/**
	 * Add the menu entry.
	 */
	public static function register(): void {
		add_options_page(
			__( 'Activity Log', 'abilities-relay' ),
			__( 'Relay Activity Log', 'abilities-relay' ),
			'manage_options',
			self::MENU_SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Print the log table.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$rows = ActivityLog::get_recent( 100 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Abilities Relay — Activity Log', 'abilities-relay' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Last 100 agent calls. Stored in the site database only; nothing is sent externally.', 'abilities-relay' ); ?>
			</p>

			<?php if ( empty( $rows ) ) : ?>
				<p><?php esc_html_e( 'No activity yet.', 'abilities-relay' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'When', 'abilities-relay' ); ?></th>
							<th><?php esc_html_e( 'User', 'abilities-relay' ); ?></th>
							<th><?php esc_html_e( 'Tool', 'abilities-relay' ); ?></th>
							<th><?php esc_html_e( 'Ability', 'abilities-relay' ); ?></th>
							<th><?php esc_html_e( 'Result', 'abilities-relay' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( (string) ( $row['called_at'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $row['user_login'] ?? $row['user_id'] ?? '' ) ); ?></td>
							<td><code><?php echo esc_html( (string) ( $row['tool_name'] ?? '' ) ); ?></code></td>
							<td><code><?php echo esc_html( (string) ( $row['ability_name'] ?? '' ) ); ?></code></td>
							<td><?php echo ( $row['result_ok'] ?? 0 ) ? '✓' : '✗'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
