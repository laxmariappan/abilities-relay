<?php
/**
 * Settings screen: global on/off + per-Ability toggles.
 */

defined( 'ABSPATH' ) || exit;

class Abilities_Relay_Settings_Page {

	const MENU_SLUG = 'abilities-relay-settings';

	public static function register() {
		add_options_page(
			__( 'Abilities Relay', 'abilities-relay' ),
			__( 'Abilities Relay', 'abilities-relay' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function init_settings() {
		register_setting( 'abilities_relay', 'abilities_relay_enabled' );
		register_setting(
			'abilities_relay',
			'abilities_relay_enabled_abilities',
			array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_ability_list' ) )
		);
	}

	public static function sanitize_ability_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_map( 'sanitize_text_field', $value );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$abilities = function_exists( 'wp_get_registered_abilities' )
			? wp_get_registered_abilities()
			: array();

		$enabled_abilities = get_option( 'abilities_relay_enabled_abilities', array() );
		$plugin_enabled    = get_option( 'abilities_relay_enabled', '1' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Abilities Relay', 'abilities-relay' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'abilities_relay' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable relay', 'abilities-relay' ); ?></th>
						<td>
							<input type="checkbox" name="abilities_relay_enabled" value="1"
								<?php checked( '1', $plugin_enabled ); ?> />
							<p class="description">
								<?php esc_html_e( 'Register Abilities as WebMCP tools on wp-admin pages.', 'abilities-relay' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Abilities', 'abilities-relay' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Only public Abilities are listed. Uncheck to hide a tool from browser agents.', 'abilities-relay' ); ?>
				</p>

				<?php if ( empty( $abilities ) ) : ?>
					<p><?php esc_html_e( 'No public Abilities registered yet.', 'abilities-relay' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Enabled', 'abilities-relay' ); ?></th>
								<th><?php esc_html_e( 'Ability', 'abilities-relay' ); ?></th>
								<th><?php esc_html_e( 'Description', 'abilities-relay' ); ?></th>
								<th><?php esc_html_e( 'Annotations', 'abilities-relay' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $abilities as $name => $ability ) :
							if ( empty( $ability['meta']['public'] ) ) {
								continue;
							}
							$checked     = empty( $enabled_abilities ) || in_array( $name, $enabled_abilities, true );
							$annotations = $ability['meta']['annotations'] ?? array();
							?>
							<tr>
								<td>
									<input type="checkbox"
										name="abilities_relay_enabled_abilities[]"
										value="<?php echo esc_attr( $name ); ?>"
										<?php checked( $checked ); ?> />
								</td>
								<td><code><?php echo esc_html( $name ); ?></code></td>
								<td><?php echo esc_html( $ability['description'] ?? $ability['label'] ?? '—' ); ?></td>
								<td>
									<?php if ( ! empty( $annotations['readonly'] ) ) : ?>
										<span class="abilities-relay-badge readonly">read-only</span>
									<?php endif; ?>
									<?php if ( ! empty( $annotations['destructive'] ) ) : ?>
										<span class="abilities-relay-badge destructive">destructive</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
