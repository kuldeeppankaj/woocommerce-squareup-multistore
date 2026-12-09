<?php
/**
 * Order Reviews: settings (WooCommerce > Review Settings).
 *
 * Email subject, heading and wording are NOT here: the two review emails show up in
 * WooCommerce > Settings > Emails like any other WooCommerce email.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

class Manoush_OR_Settings {

	const OPTION = 'manoush_or_settings';
	const PAGE   = 'manoush-or-settings';

	/**
	 * Defaults. Sending is OFF until the review page (phase 3) is live and the owner turns it on.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'send_requests'   => 'no',
			'delay_hours'     => 0, // Straight away. (It was 1 hour; see maybe_upgrade().)
			'max_age_days'    => 14,
			'include_catering' => 'yes',
		);
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Once: the wait before the review request used to default to 1 hour, and that value was saved with the settings. The
	 * request now goes straight away, so a saved 1 is moved to 0. Any other saved value (2, 24...) was a deliberate choice
	 * and is left alone; the owner can set any wait again on the Review Settings screen.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'manoush_or_delay_instant' ) ) {
			return;
		}

		$saved = get_option( self::OPTION, null );

		if ( is_array( $saved ) && isset( $saved['delay_hours'] ) && 1 === (int) $saved['delay_hours'] ) {
			$saved['delay_hours'] = 0;
			update_option( self::OPTION, $saved );
		}

		update_option( 'manoush_or_delay_instant', 1 );
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Review Settings', 'panpie' ),
			__( 'Review Settings', 'panpie' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting( self::PAGE, self::OPTION, array(
			'type'              => 'array',
			'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			'default'           => self::defaults(),
		) );
	}

	public static function sanitize( $input ) {
		$input = (array) $input;

		return array(
			'send_requests'    => ( isset( $input['send_requests'] ) && 'yes' === $input['send_requests'] ) ? 'yes' : 'no',
			'delay_hours'      => max( 0, min( 720, (int) ( $input['delay_hours'] ?? 0 ) ) ),
			'max_age_days'     => max( 1, min( 365, (int) ( $input['max_age_days'] ?? 14 ) ) ),
			'include_catering' => ( isset( $input['include_catering'] ) && 'yes' === $input['include_catering'] ) ? 'yes' : 'no',
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$o = self::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Order Review Settings', 'panpie' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Ask customers for a review', 'panpie' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $o ); ?>[send_requests]" value="yes" <?php checked( 'yes', self::get( 'send_requests' ) ); ?>>
								<?php esc_html_e( 'Email the customer when their order is marked Picked Up', 'panpie' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Off by default. Turn it on when you are ready to start asking customers; orders already Picked Up are not asked retroactively.', 'panpie' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mor_delay"><?php esc_html_e( 'Wait before sending', 'panpie' ); ?></label></th>
						<td>
							<input type="number" id="mor_delay" min="0" max="720" step="1" class="small-text" name="<?php echo esc_attr( $o ); ?>[delay_hours]" value="<?php echo esc_attr( self::get( 'delay_hours' ) ); ?>">
							<?php esc_html_e( 'hours after Picked Up (0 = send straight away)', 'panpie' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mor_age"><?php esc_html_e( 'Skip old orders', 'panpie' ); ?></label></th>
						<td>
							<input type="number" id="mor_age" min="1" max="365" step="1" class="small-text" name="<?php echo esc_attr( $o ); ?>[max_age_days]" value="<?php echo esc_attr( self::get( 'max_age_days' ) ); ?>">
							<?php esc_html_e( 'days. An order marked Picked Up more than this long after it was placed (or, for catering, after its pickup time) gets no request. This stops a bulk status change on old orders from emailing everyone.', 'panpie' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Catering orders', 'panpie' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $o ); ?>[include_catering]" value="yes" <?php checked( 'yes', self::get( 'include_catering' ) ); ?>>
								<?php esc_html_e( 'Also ask for reviews on catering orders (shown with a Catering tag)', 'panpie' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<p>
				<?php
				printf(
					/* translators: %s: link to WooCommerce email settings. */
					esc_html__( 'Email subject, heading and wording are edited under %s (look for "Order review request" and "New order review").', 'panpie' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email' ) ) . '">' . esc_html__( 'WooCommerce > Settings > Emails', 'panpie' ) . '</a>'
				);
				?>
			</p>
		</div>
		<?php
	}
}
