<?php
/**
 * Settings page: global on/off + per-Ability exposure toggles.
 *
 * @package abilities-relay
 */

declare( strict_types = 1 );

namespace Abilities_Relay\Admin;

defined( 'ABSPATH' ) || exit();

/**
 * Settings screen under Settings > Abilities Relay.
 */
final class SettingsPage {

	public const MENU_SLUG = 'abilities-relay-settings';

	/**
	 * Add the menu entry.
	 */
	public static function register(): void {
		add_options_page(
			__( 'Abilities Relay', 'abilities-relay' ),
			__( 'Abilities Relay', 'abilities-relay' ),
			'manage_options',
			self::MENU_SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Register the plugin options.
	 */
	public static function init_settings(): void {
		register_setting( 'abilities_relay', 'abilities_relay_enabled' );
		register_setting(
			'abilities_relay',
			'abilities_relay_enabled_abilities',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize_ability_list' ),
			)
		);
	}

	/**
	 * Sanitize the list of exposed Abilities.
	 *
	 * @param mixed $value Submitted value.
	 * @return list<string>|false False keeps the option unset.
	 */
	public static function sanitize_ability_list( $value ) {
		// options.php passes null both when every box is unchecked and when no list was shown.
		if ( null === $value && empty( $_POST['abilities_relay_list_shown'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verified it.
			return get_option( 'abilities_relay_enabled_abilities', false );
		}

		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_map( 'sanitize_text_field', $value );
	}

	/**
	 * Print the settings screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$abilities         = function_exists( 'wp_get_abilities' ) ? wp_get_abilities() : array();
		$enabled_abilities = get_option( 'abilities_relay_enabled_abilities', false );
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

				<h2><?php esc_html_e( 'Public Abilities', 'abilities-relay' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Only Abilities marked public are listed. Uncheck to hide a tool from browser agents.', 'abilities-relay' ); ?>
				</p>

				<?php
				/**
				 * Abilities visible over REST.
				 *
				 * @var list<\WP_Ability> $public_abilities
				 */
				$public_abilities = array_filter(
					$abilities,
					function ( \WP_Ability $a ): bool {
						$meta = $a->get_meta();
						return ! empty( $meta['show_in_rest'] );
					}
				);
				?>

				<?php if ( empty( $public_abilities ) ) : ?>
					<p><?php esc_html_e( 'No public Abilities registered yet.', 'abilities-relay' ); ?></p>
				<?php else : ?>
					<input type="hidden" name="abilities_relay_list_shown" value="1" />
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
						<?php
						foreach ( $public_abilities as $ability ) :
							$name        = $ability->get_name();
							$meta        = $ability->get_meta();
							$annotations = (array) ( $meta['annotations'] ?? array() );
							$checked     = ! is_array( $enabled_abilities ) || in_array( $name, $enabled_abilities, true );
							$summary     = $ability->get_description();

							if ( '' === $summary ) {
								$summary = '' !== $ability->get_label() ? $ability->get_label() : '—';
							}
							?>
							<tr>
								<td>
									<input type="checkbox"
										name="abilities_relay_enabled_abilities[]"
										value="<?php echo esc_attr( $name ); ?>"
										<?php checked( $checked ); ?> />
								</td>
								<td><code><?php echo esc_html( $name ); ?></code></td>
								<td><?php echo esc_html( $summary ); ?></td>
								<td>
									<?php if ( true === ( $annotations['readonly'] ?? null ) ) : ?>
										<span class="abilities-relay-badge">read-only</span>
									<?php endif; ?>
									<?php if ( true === ( $annotations['destructive'] ?? null ) ) : ?>
										<span class="abilities-relay-badge abilities-relay-badge--destructive">destructive</span>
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
