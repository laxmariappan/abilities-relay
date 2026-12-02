<?php
/**
 * Activity log admin page: last 100 agent calls.
 */

defined( 'ABSPATH' ) || exit;

class Abilities_Relay_Activity_Page {

	const MENU_SLUG = 'abilities-relay-activity';

	public static function register() {
		add_submenu_page(
			'abilities-relay-settings',
			__( 'Activity Log', 'abilities-relay' ),
			__( 'Activity Log', 'abilities-relay' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$rows = Abilities_Relay_Activity_Log::get_recent( 100 );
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
							<td><?php echo esc_html( $row['called_at'] ); ?></td>
							<td><?php echo esc_html( $row['user_login'] ?? $row['user_id'] ); ?></td>
							<td><code><?php echo esc_html( $row['tool_name'] ); ?></code></td>
							<td><code><?php echo esc_html( $row['ability_name'] ); ?></code></td>
							<td><?php echo $row['result_ok'] ? '✓' : '✗'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}

// Register the submenu alongside the settings page.
add_action( 'admin_menu', array( 'Abilities_Relay_Activity_Page', 'register' ) );
