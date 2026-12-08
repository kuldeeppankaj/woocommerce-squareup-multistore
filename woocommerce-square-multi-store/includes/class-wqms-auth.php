<?php
/**
 * Passwordless email OTP sign-in and registration for customers.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer sign-in by one-time email code, and the marketing-consent preference.
 *
 * This is an additional way in for ordinary customers, not a replacement for
 * passwords. The password form on the same screen is WooCommerce's own login
 * form posting to WooCommerce's own handler, so Store Owners and Administrators
 * keep signing in exactly as before.
 *
 * Nothing here touches Square, payments, the cart or store selection. The
 * session itself is WordPress's: a successful code ends in wp_set_auth_cookie()
 * and the normal wp_login action, not a session of this plugin's own.
 *
 * The marketing consent is a stored preference only. Nothing reads it to send,
 * subscribe or notify; a future integration may.
 */
class WQMS_Auth {

	/**
	 * Marketing consent user meta. 1 = opted in, 0 = opted out.
	 */
	const CONSENT_META = '_wqms_marketing_consent';

	/**
	 * AJAX actions and their shared nonce action.
	 */
	const ACTION_SEND     = 'wqms_auth_send';
	const ACTION_VERIFY   = 'wqms_auth_verify';
	const ACTION_REGISTER = 'wqms_auth_register';
	const ACTION_FORGOT   = 'wqms_auth_forgot';
	const NONCE_ACTION    = 'wqms_auth';

	/**
	 * Our own record that a customer's email was verified by an emailed code: the
	 * account email at that moment.
	 */
	const EMAIL_VERIFIED_META = '_wqms_email_verified_by_otp';

	/**
	 * Seconds a code stays valid.
	 */
	const OTP_TTL = 600;

	/**
	 * Wrong guesses allowed against one code before it is destroyed.
	 */
	const MAX_ATTEMPTS = 5;

	/**
	 * Minimum seconds between two codes for the same email.
	 */
	const RESEND_COOLDOWN = 60;

	/**
	 * Codes per email, and per IP address, in a rolling hour.
	 */
	const SEND_LIMIT_EMAIL = 5;
	const SEND_LIMIT_IP    = 20;

	/**
	 * Code checks per IP address in a rolling hour.
	 */
	const VERIFY_LIMIT_IP = 30;

	/**
	 * Seconds a verified email may be used to register.
	 */
	const REGISTER_TTL = 900;

	/**
	 * Minimum seconds a send request takes, whether or not a mail went out, so
	 * response time does not reveal whether the email belongs to an account.
	 */
	const MIN_SEND_SECONDS = 0.6;

	/**
	 * Whether the form's assets have been queued this request.
	 *
	 * @var bool
	 */
	private static $assets_queued = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'wqms_login', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );

		// The logged-out My Account screen becomes the OTP-first form.
		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'locate_login_template' ), 10, 3 );

		foreach ( array( self::ACTION_SEND => 'ajax_send', self::ACTION_VERIFY => 'ajax_verify', self::ACTION_REGISTER => 'ajax_register', self::ACTION_FORGOT => 'ajax_forgot' ) as $action => $method ) {
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, $method ) );
			add_action( 'wp_ajax_' . $action, array( __CLASS__, 'ajax_already_signed_in' ) );
		}

		// A customer whose email was verified by an emailed code is not asked to verify it again.
		add_filter( 'woocommerce_customer_email_verification_should_show_prompt', array( __CLASS__, 'filter_verification_prompt' ), 10, 2 );

		// Marketing consent in My Account > Account details.
		add_action( 'woocommerce_edit_account_form', array( __CLASS__, 'render_consent_field' ) );
		add_action( 'woocommerce_save_account_details', array( __CLASS__, 'save_consent_field' ) );

		// Marketing consent on the classic checkout.
		add_action( 'woocommerce_after_order_notes', array( __CLASS__, 'render_checkout_consent_field' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_checkout_consent' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Eligibility
	 * ------------------------------------------------------------------ */

	/**
	 * Whether an account may be signed in by emailed code.
	 *
	 * Only ordinary customers. An inbox compromise must never be equivalent to
	 * compromising a Store Owner or Administrator, so anything holding an
	 * elevated capability stays on the existing password flow.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function is_otp_eligible( $user ) {
		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return false;
		}

		$eligible = in_array( 'customer', (array) $user->roles, true );

		if ( $eligible ) {
			if ( is_multisite() && is_super_admin( $user->ID ) ) {
				$eligible = false;
			}

			foreach ( array( 'manage_woocommerce', 'manage_options', 'wqms_manage_own_store', 'view_admin_dashboard', 'edit_posts' ) as $capability ) {
				if ( $user->has_cap( $capability ) ) {
					$eligible = false;
					break;
				}
			}
		}

		/**
		 * Filter whether an account may sign in by emailed code.
		 *
		 * Returning true for a privileged account is strongly discouraged.
		 *
		 * @param bool    $eligible Result.
		 * @param WP_User $user     User.
		 */
		return (bool) apply_filters( 'wqms_auth_user_is_eligible', $eligible, $user );
	}

	/* ---------------------------------------------------------------------
	 * Rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Point WooCommerce's logged-out My Account screen at the OTP form.
	 *
	 * @param string $template      Resolved template path.
	 * @param string $template_name Template name.
	 * @param string $template_path Template path.
	 * @return string
	 */
	public static function locate_login_template( $template, $template_name, $template_path ) {
		unset( $template_path );

		if ( 'myaccount/form-login.php' !== $template_name || is_user_logged_in() ) {
			return $template;
		}

		return WQMS_PLUGIN_DIR . 'templates/myaccount/form-login.php';
	}

	/**
	 * [wqms_login] shortcode.
	 *
	 * @return string
	 */
	public static function render_shortcode() {
		if ( is_user_logged_in() ) {
			return sprintf(
				'<p class="wqms-auth-signed-in"><a href="%s">%s</a></p>',
				esc_url( wc_get_page_permalink( 'myaccount' ) ),
				esc_html__( 'You are signed in. Go to My Account', 'woocommerce-square-multi-store' )
			);
		}

		return self::render_form();
	}

	/**
	 * Register (not enqueue) the form assets.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'wqms-auth', WQMS_PLUGIN_URL . 'assets/css/wqms-auth.css', array(), WQMS_VERSION );
		wp_register_script( 'wqms-auth', WQMS_PLUGIN_URL . 'assets/js/wqms-auth.js', array(), WQMS_VERSION, true );
	}

	/**
	 * Queue the assets and hand the script its configuration.
	 *
	 * Carries no secret: the nonce is the usual logged-out one and the strings
	 * are display text.
	 *
	 * @return void
	 */
	private static function enqueue_assets() {
		if ( self::$assets_queued ) {
			return;
		}

		self::$assets_queued = true;

		if ( ! wp_style_is( 'wqms-auth', 'registered' ) ) {
			self::register_assets();
		}

		wp_enqueue_style( 'wqms-auth' );
		wp_enqueue_script( 'wqms-auth' );
		wp_localize_script(
			'wqms-auth',
			'wqmsAuth',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'actions' => array(
					'send'     => self::ACTION_SEND,
					'verify'   => self::ACTION_VERIFY,
					'register' => self::ACTION_REGISTER,
					'forgot'   => self::ACTION_FORGOT,
				),
				'i18n'    => array(
					'sending'  => __( 'Sending…', 'woocommerce-square-multi-store' ),
					'checking' => __( 'Checking…', 'woocommerce-square-multi-store' ),
					'creating' => __( 'Creating your account…', 'woocommerce-square-multi-store' ),
					'network'  => __( 'Something went wrong. Please try again.', 'woocommerce-square-multi-store' ),
					'existing' => __( 'You already have an account, so we have signed you in.', 'woocommerce-square-multi-store' ),
					'noAccount' => __( 'We couldn\'t find an account for this email. Add your details to finish creating one.', 'woocommerce-square-multi-store' ),
				),
			)
		);
	}

	/**
	 * The account form: two tabs and a third view on one screen.
	 *
	 * - Sign in: email, then an emailed code. Behind "Use password instead" is
	 *   WooCommerce's own password form, which administrators and store owners use.
	 * - Create account: email, then an emailed code, then name and mobile.
	 * - Forgot password: not a tab. It opens from the "Forgot password?" link in the
	 *   password form, asks WooCommerce to send its standard reset email, and a
	 *   "Back to sign in" link returns.
	 *
	 * The views are switched client-side; every one is in the page. No visible
	 * heading is printed: the theme supplies its own.
	 *
	 * @return string
	 */
	public static function render_form() {
		self::enqueue_assets();

		$tabs = array(
			'signin' => __( 'Sign in', 'woocommerce-square-multi-store' ),
			'signup' => __( 'Create account', 'woocommerce-square-multi-store' ),
		);

		ob_start();
		?>
		<div class="wqms-auth" data-wqms-auth>
			<div class="wqms-auth__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account options', 'woocommerce-square-multi-store' ); ?>">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $id => $label ) : ?>
					<button type="button" class="wqms-auth__tab<?php echo $first ? ' is-active' : ''; ?>" role="tab" id="wqms-tab-<?php echo esc_attr( $id ); ?>"
						aria-selected="<?php echo $first ? 'true' : 'false'; ?>" aria-controls="wqms-panel-<?php echo esc_attr( $id ); ?>"
						tabindex="<?php echo $first ? '0' : '-1'; ?>" data-wqms-tab="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<div class="wqms-auth__messages" role="status" aria-live="polite" data-wqms-auth-message></div>

			<section class="wqms-auth__panel is-active" role="tabpanel" id="wqms-panel-signin" aria-labelledby="wqms-tab-signin" data-wqms-panel="signin">
				<?php self::render_otp_flow( 'signin' ); ?>
				<?php self::render_password_form(); ?>
			</section>

			<section class="wqms-auth__panel" role="tabpanel" id="wqms-panel-signup" aria-labelledby="wqms-tab-signup" data-wqms-panel="signup" hidden>
				<?php self::render_otp_flow( 'signup' ); ?>
			</section>

			<?php // Not a tab: shown only from the "Forgot password?" link, so it is a labelled region, not a tab panel. ?>
			<section class="wqms-auth__panel wqms-auth__panel--forgot" role="region" id="wqms-panel-forgot" aria-label="<?php esc_attr_e( 'Forgot password', 'woocommerce-square-multi-store' ); ?>" data-wqms-panel="forgot" hidden>
				<?php self::render_forgot_form(); ?>
			</section>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * The email → code → details steps for one tab.
	 *
	 * Both tabs run the same server flow. They differ only in wording, and in
	 * what is said when the email has no account: Sign in then asks for the
	 * details needed to create one, as Create account does.
	 *
	 * @param string $mode signin|signup.
	 * @return void
	 */
	private static function render_otp_flow( $mode ) {
		$signin = 'signin' === $mode;
		?>
		<div class="wqms-auth__otp" data-wqms-auth-otp data-wqms-intent="<?php echo esc_attr( $mode ); ?>">

			<form class="wqms-auth__step" data-wqms-auth-step="email" novalidate>
				<p class="wqms-auth__field">
					<label for="wqms-auth-email-<?php echo esc_attr( $mode ); ?>"><?php esc_html_e( 'Email address', 'woocommerce-square-multi-store' ); ?></label>
					<input type="email" id="wqms-auth-email-<?php echo esc_attr( $mode ); ?>" name="email" autocomplete="email" required />
				</p>

				<?php
				/*
				 * Fired just above the submit button so a theme can place text there,
				 * such as a terms disclaimer. WooCommerce fires this hook at the end of
				 * its own login form; the password form still does too.
				 */
				do_action( 'woocommerce_login_form_end' );
				?>

				<p><button type="submit" class="wqms-auth__button" data-wqms-auth-submit><?php esc_html_e( 'Continue', 'woocommerce-square-multi-store' ); ?></button></p>
				<?php if ( $signin ) : ?>
					<p class="wqms-auth__alt"><a href="#wqms-auth-password" data-wqms-auth-show-password><?php esc_html_e( 'Use password instead', 'woocommerce-square-multi-store' ); ?></a></p>
				<?php endif; ?>
			</form>

			<form class="wqms-auth__step" data-wqms-auth-step="code" hidden novalidate>
				<p class="wqms-auth__lead"><?php esc_html_e( 'If this email can sign in or register, we have sent a 6-digit code to it. Enter it below. It expires in 10 minutes.', 'woocommerce-square-multi-store' ); ?></p>
				<p class="wqms-auth__field">
					<label for="wqms-auth-code-<?php echo esc_attr( $mode ); ?>"><?php esc_html_e( 'Code', 'woocommerce-square-multi-store' ); ?></label>
					<input type="text" id="wqms-auth-code-<?php echo esc_attr( $mode ); ?>" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required />
				</p>
				<p><button type="submit" class="wqms-auth__button" data-wqms-auth-submit><?php esc_html_e( 'Verify code', 'woocommerce-square-multi-store' ); ?></button></p>
				<p class="wqms-auth__alt">
					<a href="#" data-wqms-auth-resend><?php esc_html_e( 'Send a new code', 'woocommerce-square-multi-store' ); ?></a>
					&middot;
					<a href="#" data-wqms-auth-back><?php esc_html_e( 'Use a different email', 'woocommerce-square-multi-store' ); ?></a>
				</p>
			</form>

			<form class="wqms-auth__step" data-wqms-auth-step="register" hidden novalidate>
				<p class="wqms-auth__lead">
					<?php
					echo esc_html(
						$signin
							? __( 'We couldn\'t find an account for this email. Add your details to finish creating one.', 'woocommerce-square-multi-store' )
							: __( 'Your email is verified. Tell us a little about you to finish creating your account.', 'woocommerce-square-multi-store' )
					);
					?>
				</p>
				<input type="hidden" name="token" value="" />
				<p class="wqms-auth__field">
					<label for="wqms-auth-first-<?php echo esc_attr( $mode ); ?>"><?php esc_html_e( 'First name', 'woocommerce-square-multi-store' ); ?></label>
					<input type="text" id="wqms-auth-first-<?php echo esc_attr( $mode ); ?>" name="first_name" autocomplete="given-name" required />
				</p>
				<p class="wqms-auth__field">
					<label for="wqms-auth-last-<?php echo esc_attr( $mode ); ?>"><?php esc_html_e( 'Last name', 'woocommerce-square-multi-store' ); ?></label>
					<input type="text" id="wqms-auth-last-<?php echo esc_attr( $mode ); ?>" name="last_name" autocomplete="family-name" required />
				</p>
				<p class="wqms-auth__field">
					<label for="wqms-auth-mobile-<?php echo esc_attr( $mode ); ?>"><?php esc_html_e( 'Mobile number', 'woocommerce-square-multi-store' ); ?></label>
					<input type="tel" id="wqms-auth-mobile-<?php echo esc_attr( $mode ); ?>" name="mobile" autocomplete="tel" required />
				</p>
				<?php if ( self::is_consent_shown( 'signup' ) ) : ?>
					<p class="wqms-auth__check">
						<label>
							<input type="checkbox" name="consent" value="1" />
							<span><?php esc_html_e( 'Keep me updated with Offers & Promotions!', 'woocommerce-square-multi-store' ); ?></span>
						</label>
					</p>
				<?php endif; ?>
				<p><button type="submit" class="wqms-auth__button" data-wqms-auth-submit><?php esc_html_e( 'Create account', 'woocommerce-square-multi-store' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * WooCommerce's own password login form, for administrators and store owners.
	 *
	 * Same field names, nonce and button as WooCommerce's template, posting to
	 * WooCommerce's own handler. Its "Forgot password?" link still goes to the
	 * WooCommerce page without JavaScript, and opens the Forgot password view with it.
	 *
	 * @return void
	 */
	private static function render_password_form() {
		$redirect = wc_get_page_permalink( 'myaccount' );
		?>
		<div class="wqms-auth__password" id="wqms-auth-password" data-wqms-auth-password hidden>

			<?php // WooCommerce's own login form, posted to WooCommerce's own handler. ?>
			<form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>
				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="wqms-auth-username"><?php esc_html_e( 'Username or email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
					<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="wqms-auth-username" autocomplete="username" required />
				</p>
				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="wqms-auth-pass"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
					<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="wqms-auth-pass" autocomplete="current-password" required />
				</p>

				<?php do_action( 'woocommerce_login_form' ); ?>

				<p class="form-row">
					<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
						<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="wqms-auth-remember" value="forever" /> <span><?php esc_html_e( 'Remember me', 'woocommerce' ); ?></span>
					</label>
					<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
					<input type="hidden" name="redirect" value="<?php echo esc_url( $redirect ); ?>" />
					<button type="submit" class="woocommerce-button button woocommerce-form-login__submit wp-element-button" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php esc_html_e( 'Log in', 'woocommerce' ); ?></button>
				</p>
				<p class="woocommerce-LostPassword lost_password">
					<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" data-wqms-tab-link="forgot"><?php esc_html_e( 'Forgot password?', 'woocommerce-square-multi-store' ); ?></a>
				</p>

				<?php do_action( 'woocommerce_login_form_end' ); ?>
			</form>

			<p class="wqms-auth__alt"><a href="#wqms-auth-otp" data-wqms-auth-show-otp><?php esc_html_e( 'Login with an emailed code instead', 'woocommerce-square-multi-store' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * The Forgot password form.
	 *
	 * Without JavaScript it posts to WooCommerce's own lost-password handler with
	 * WooCommerce's own nonce. With JavaScript it is sent to ajax_forgot() and
	 * answered in place with one message for every address.
	 *
	 * @return void
	 */
	private static function render_forgot_form() {
		?>
		<form class="wqms-auth__step wqms-auth__forgot" data-wqms-forgot method="post" action="<?php echo esc_url( wc_lostpassword_url() ); ?>" novalidate>
			<p class="wqms-auth__lead"><?php esc_html_e( 'Enter your email address and we will send you a link to reset your password.', 'woocommerce-square-multi-store' ); ?></p>
			<p class="wqms-auth__field">
				<label for="wqms-auth-forgot"><?php esc_html_e( 'Email address or username', 'woocommerce-square-multi-store' ); ?></label>
				<input type="text" id="wqms-auth-forgot" name="user_login" autocomplete="username" required />
			</p>
			<input type="hidden" name="wc_reset_password" value="true" />
			<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
			<p><button type="submit" class="wqms-auth__button" data-wqms-auth-submit><?php esc_html_e( 'Send reset link', 'woocommerce-square-multi-store' ); ?></button></p>
			<p class="wqms-auth__alt"><a href="#" data-wqms-tab-link="signin"><?php esc_html_e( 'Back to sign in', 'woocommerce-square-multi-store' ); ?></a></p>
		</form>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

	/**
	 * Refuse a request from someone already signed in.
	 *
	 * @return void
	 */
	public static function ajax_already_signed_in() {
		wp_send_json_error(
			array(
				'message'  => __( 'You are already signed in.', 'woocommerce-square-multi-store' ),
				'redirect' => wc_get_page_permalink( 'myaccount' ),
			)
		);
	}

	/**
	 * Verify the request nonce or stop.
	 *
	 * @return void
	 */
	private static function require_nonce() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Your session has expired. Please reload the page and try again.', 'woocommerce-square-multi-store' ) ),
				403
			);
		}
	}

	/**
	 * Request a code.
	 *
	 * The answer is the same whether the address belongs to a customer, to a
	 * privileged account, or to nobody, and takes a similar time: a code is sent
	 * to customers and to unknown addresses (so a new customer proves they own
	 * the inbox before registering), and withheld from privileged accounts.
	 *
	 * @return void
	 */
	public static function ajax_send() {
		self::require_nonce();

		$started = microtime( true );
		$email   = self::posted_email();

		if ( '' === $email ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'woocommerce-square-multi-store' ) ) );
		}

		if ( ! self::allow_send( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please wait a moment and try again.', 'woocommerce-square-multi-store' ) ) );
		}

		$user = get_user_by( 'email', $email );

		if ( ! $user || self::is_otp_eligible( $user ) ) {
			self::issue_and_send_code( $email );
		}

		self::pad_response( $started );

		wp_send_json_success(
			array( 'message' => __( 'If this email can sign in or register, we have sent a 6-digit code to it.', 'woocommerce-square-multi-store' ) )
		);
	}

	/**
	 * Check a code, then sign in an existing customer or hand a new one a
	 * registration token.
	 *
	 * @return void
	 */
	public static function ajax_verify() {
		self::require_nonce();

		$email = self::posted_email();
		$code  = isset( $_POST['code'] ) ? preg_replace( '/\D/', '', wp_unslash( $_POST['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in require_nonce(); reduced to digits here.
		$error = __( 'That code is incorrect or has expired. Please request a new one.', 'woocommerce-square-multi-store' );

		if ( '' === $email || 6 !== strlen( $code ) || ! self::allow_verify() ) {
			wp_send_json_error( array( 'message' => $error ) );
		}

		if ( ! self::consume_code( $email, $code ) ) {
			wp_send_json_error( array( 'message' => $error ) );
		}

		$user = get_user_by( 'email', $email );

		if ( $user ) {
			if ( ! self::is_otp_eligible( $user ) ) {
				wp_send_json_error( array( 'message' => $error ) );
			}

			wp_send_json_success(
				array(
					'status'   => 'logged_in',
					'existing' => true,
					'redirect' => self::sign_in( $user ),
				)
			);
		}

		// No account: nobody is signed in. Having proved the inbox, the visitor adds their details to create one.
		wp_send_json_success(
			array(
				'status' => 'register',
				'token'  => self::create_register_token( $email ),
			)
		);
	}

	/**
	 * Create a customer for an email that has just been verified.
	 *
	 * @return void
	 */
	public static function ajax_register() {
		self::require_nonce();

		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in require_nonce().
		$email = self::consume_register_token( $token );

		if ( '' === $email ) {
			wp_send_json_error( array( 'message' => __( 'Your verification has expired. Please start again.', 'woocommerce-square-multi-store' ) ) );
		}

		// Someone may have registered in the meantime; never create a duplicate.
		$existing = get_user_by( 'email', $email );

		if ( $existing ) {
			if ( ! self::is_otp_eligible( $existing ) ) {
				wp_send_json_error( array( 'message' => __( 'Your verification has expired. Please start again.', 'woocommerce-square-multi-store' ) ) );
			}

			wp_send_json_success(
				array(
					'status'   => 'logged_in',
					'existing' => true,
					'redirect' => self::sign_in( $existing ),
				)
			);
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked in require_nonce().
		$first   = isset( $_POST['first_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) ) : '';
		$last    = isset( $_POST['last_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) ) : '';
		$mobile  = isset( $_POST['mobile'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) ) : '';
		$consent = ( self::is_consent_shown( 'signup' ) && ! empty( $_POST['consent'] ) ) ? 1 : 0;
		// phpcs:enable

		$problem = '';

		if ( '' === $first || '' === $last ) {
			$problem = __( 'Please enter your first and last name.', 'woocommerce-square-multi-store' );
		} elseif ( ! preg_match( '/^\+?[0-9][0-9\s\-().]{5,19}$/', $mobile ) ) {
			$problem = __( 'Please enter a valid mobile number.', 'woocommerce-square-multi-store' );
		}

		if ( '' !== $problem ) {
			// The token was consumed; give the customer a fresh one so they can correct and resubmit.
			wp_send_json_error(
				array(
					'message' => $problem,
					'token'   => self::create_register_token( $email ),
				)
			);
		}

		$args    = array(
			'first_name' => $first,
			'last_name'  => $last,
		);
		$user_id = self::create_customer( $email, $args );

		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'We could not create your account. Please try again.', 'woocommerce-square-multi-store' ),
					'token'   => self::create_register_token( $email ),
				)
			);
		}

		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => trim( $first . ' ' . $last ),
			)
		);
		update_user_meta( $user_id, 'billing_phone', $mobile );
		update_user_meta( $user_id, self::CONSENT_META, $consent );

		wp_send_json_success(
			array(
				'status'   => 'logged_in',
				'redirect' => self::sign_in( get_userdata( $user_id ) ),
			)
		);
	}

	/**
	 * Create the WooCommerce customer, without the password-setup email.
	 *
	 * The account gets a random password nobody is told; the customer can use
	 * "Lost your password?" if they ever want one. Only the new-account email is
	 * suppressed, and only for the duration of this call.
	 *
	 * @param string $email Verified email.
	 * @param array  $args  first_name / last_name.
	 * @return int|WP_Error
	 */
	private static function create_customer( $email, array $args ) {
		$suppress = '__return_false';

		add_filter( 'woocommerce_email_enabled_customer_new_account', $suppress, 99 );

		try {
			$username = function_exists( 'wc_create_new_customer_username' ) ? wc_create_new_customer_username( $email, $args ) : '';

			return wc_create_new_customer( $email, $username, wp_generate_password( 32 ), $args );
		} finally {
			remove_filter( 'woocommerce_email_enabled_customer_new_account', $suppress, 99 );
		}
	}

	/**
	 * Sign a user in through WordPress's own session and return where to go.
	 *
	 * @param WP_User $user User.
	 * @return string Redirect URL.
	 */
	private static function sign_in( WP_User $user ) {
		// Reached only through an emailed code, which has just proved the inbox.
		self::mark_email_verified( $user->ID );

		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );

		/** This action is documented in wp-includes/user.php. */
		do_action( 'wp_login', $user->user_login, $user );

		$redirect = wc_get_page_permalink( 'myaccount' );

		/** This filter is documented in woocommerce/includes/class-wc-form-handler.php. */
		return wp_validate_redirect( apply_filters( 'woocommerce_login_redirect', $redirect, $user ), $redirect );
	}

	/**
	 * Send WooCommerce's standard password reset email.
	 *
	 * Answered the same way for every address, known or not, and rate limited
	 * the same way, so it cannot be used to discover accounts or to flood an
	 * inbox. The email, its key and its link are WooCommerce's own: the link
	 * still opens the lost-password endpoint, which this form does not replace.
	 *
	 * @return void
	 */
	public static function ajax_forgot() {
		self::require_nonce();

		$started = microtime( true );
		$login   = isset( $_POST['user_login'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in require_nonce().

		if ( '' === $login || strlen( $login ) > 100 ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your email address.', 'woocommerce-square-multi-store' ) ) );
		}

		if ( ! self::allow_forgot( strtolower( $login ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please wait a moment and try again.', 'woocommerce-square-multi-store' ) ) );
		}

		self::send_reset_link( $login );
		self::pad_response( $started );

		wp_send_json_success(
			array( 'message' => __( 'If an account exists for that email address, we have sent a link to reset the password.', 'woocommerce-square-multi-store' ) )
		);
	}

	/**
	 * Ask WooCommerce to send the reset email for an address or username.
	 *
	 * @param string $login Email address or username.
	 * @return void
	 */
	private static function send_reset_link( $login ) {
		try {
			if ( ! class_exists( 'WC_Shortcode_My_Account' ) && defined( 'WC_ABSPATH' ) && file_exists( WC_ABSPATH . 'includes/shortcodes/class-wc-shortcode-my-account.php' ) ) {
				include_once WC_ABSPATH . 'includes/shortcodes/class-wc-shortcode-my-account.php';
			}

			if ( ! class_exists( 'WC_Shortcode_My_Account' ) ) {
				return;
			}

			// WooCommerce reads the login from the request and un-slashes it itself.
			$_POST['user_login'] = wp_slash( $login ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

			WC_Shortcode_My_Account::retrieve_password();

			// Its error notices would tell a visitor whether the account exists, and are not shown.
			if ( function_exists( 'wc_clear_notices' ) ) {
				wc_clear_notices();
			}
		} catch ( \Throwable $e ) {
			WQMS::log( 'Password reset request failed: ' . $e->getMessage(), 'error' );
		}
	}

	/**
	 * Whether another reset email may be requested.
	 *
	 * Counted for every identifier, account or not.
	 *
	 * @param string $identifier Lower-case email or username.
	 * @return bool
	 */
	private static function allow_forgot( $identifier ) {
		$cooldown = self::key( 'fgcool', $identifier );

		if ( false !== get_transient( $cooldown ) ) {
			return false;
		}

		if ( ! self::within_allowance( self::key( 'fgip', self::client_ip() ), self::SEND_LIMIT_IP ) ) {
			return false;
		}

		if ( ! self::within_allowance( self::key( 'fgem', $identifier ), self::SEND_LIMIT_EMAIL ) ) {
			return false;
		}

		set_transient( $cooldown, 1, self::RESEND_COOLDOWN );

		return true;
	}

	/**
	 * Record that the customer's email is verified.
	 *
	 * The emailed code proved they control the address on the account, which is
	 * what WooCommerce's own "verify your email" step proves, so they are not
	 * asked again. WooCommerce stores the verified address in its own user meta
	 * and links earlier guest orders with that email to the account when it is
	 * set; its service is the supported way to set it. Because that service is
	 * internal to WooCommerce, a record of our own is kept as well and drives the
	 * public prompt filter, so the prompt stays off if the internals change.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	private static function mark_email_verified( $user_id ) {
		$user = get_userdata( (int) $user_id );

		if ( ! $user ) {
			return;
		}

		update_user_meta( $user->ID, self::EMAIL_VERIFIED_META, strtolower( $user->user_email ) );

		try {
			$class = '\\Automattic\\WooCommerce\\Internal\\CustomerEmailVerification\\EmailVerificationService';

			if ( function_exists( 'wc_get_container' ) && class_exists( $class ) ) {
				$service = wc_get_container()->get( $class );

				if ( is_object( $service ) && method_exists( $service, 'mark_verified' ) ) {
					$service->mark_verified( $user->ID );
				}
			}
		} catch ( \Throwable $e ) {
			WQMS::log( 'Could not mark the customer email verified in WooCommerce: ' . $e->getMessage(), 'warning' );
		}
	}

	/**
	 * Keep WooCommerce's "verify your email" prompt away from customers whose
	 * email was verified by an emailed code.
	 *
	 * The recorded address must still be the account's current email: a changed
	 * email is a new, unverified address, as it is for WooCommerce itself.
	 *
	 * @param bool $show    Whether WooCommerce would show the prompt.
	 * @param int  $user_id User ID.
	 * @return bool
	 */
	public static function filter_verification_prompt( $show, $user_id ) {
		if ( ! $show ) {
			return $show;
		}

		$user = get_userdata( (int) $user_id );

		if ( $user ) {
			$recorded = (string) get_user_meta( $user->ID, self::EMAIL_VERIFIED_META, true );

			if ( '' !== $recorded && strtolower( $user->user_email ) === $recorded ) {
				return false;
			}
		}

		return $show;
	}

	/* ---------------------------------------------------------------------
	 * Codes
	 * ------------------------------------------------------------------ */

	/**
	 * Read and validate the posted email.
	 *
	 * @return string Lower-case email, or '' when missing or malformed.
	 */
	private static function posted_email() {
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in require_nonce().

		return is_email( $email ) ? strtolower( $email ) : '';
	}

	/**
	 * Store key for an email's code, so no address appears in an option name.
	 *
	 * @param string $prefix Key prefix.
	 * @param string $value  Value to key on.
	 * @return string
	 */
	private static function key( $prefix, $value ) {
		return 'wqms_' . $prefix . '_' . substr( hash_hmac( 'sha256', (string) $value, wp_salt( 'auth' ) ), 0, 40 );
	}

	/**
	 * Hash a code for storage and comparison.
	 *
	 * @param string $email Email.
	 * @param string $code  Code.
	 * @return string
	 */
	private static function hash_code( $email, $code ) {
		return hash_hmac( 'sha256', $email . '|' . $code, wp_salt( 'auth' ) );
	}

	/**
	 * Generate a code, store its hash, and email the code.
	 *
	 * The code exists in plain text only here and in the email. It is never
	 * logged and never returned to the browser.
	 *
	 * @param string $email Email.
	 * @return void
	 */
	private static function issue_and_send_code( $email ) {
		$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );

		set_transient(
			self::key( 'otp', $email ),
			array(
				'hash'     => self::hash_code( $email, $code ),
				'attempts' => 0,
			),
			self::OTP_TTL
		);

		$failure = '';
		$capture = static function ( $error ) use ( &$failure ) {
			// Message only: the error's data would include the email body.
			$failure = $error instanceof WP_Error ? $error->get_error_message() : 'unknown';
		};

		add_action( 'wp_mail_failed', $capture );

		$sent = wp_mail(
			$email,
			sprintf(
				/* translators: %s: site name. */
				__( 'Your sign-in code for %s', 'woocommerce-square-multi-store' ),
				wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
			),
			sprintf(
				/* translators: 1: 6-digit code, 2: minutes the code is valid. */
				__( "Your sign-in code is: %1\$s\n\nIt expires in %2\$d minutes and can be used once. If you did not ask for it, you can ignore this email.", 'woocommerce-square-multi-store' ),
				$code,
				(int) ( self::OTP_TTL / 60 )
			)
		);

		remove_action( 'wp_mail_failed', $capture );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			if ( '' !== $failure ) {
				WQMS::log( 'Sign-in code email failed: ' . $failure, 'error' );
			} else {
				WQMS::log( $sent ? 'Sign-in code email accepted by the mail system.' : 'Sign-in code email was not accepted by the mail system.', $sent ? 'info' : 'error' );
			}
		}
	}

	/**
	 * Check a code, destroying it on success or after too many wrong guesses.
	 *
	 * @param string $email Email.
	 * @param string $code  Submitted code.
	 * @return bool
	 */
	private static function consume_code( $email, $code ) {
		$key    = self::key( 'otp', $email );
		$record = get_transient( $key );

		if ( ! is_array( $record ) || empty( $record['hash'] ) ) {
			return false;
		}

		if ( (int) $record['attempts'] >= self::MAX_ATTEMPTS ) {
			delete_transient( $key );

			return false;
		}

		if ( hash_equals( (string) $record['hash'], self::hash_code( $email, $code ) ) ) {
			delete_transient( $key ); // Single use.

			return true;
		}

		$record['attempts'] = (int) $record['attempts'] + 1;

		if ( $record['attempts'] >= self::MAX_ATTEMPTS ) {
			delete_transient( $key );
		} else {
			// Keep the original expiry: a guess must not extend the code's life.
			set_transient( $key, $record, self::OTP_TTL );
		}

		return false;
	}

	/**
	 * Issue a single-use token proving an email was just verified.
	 *
	 * @param string $email Verified email.
	 * @return string
	 */
	private static function create_register_token( $email ) {
		$token = bin2hex( random_bytes( 24 ) );

		set_transient( self::key( 'reg', $token ), $email, self::REGISTER_TTL );

		return $token;
	}

	/**
	 * Redeem a registration token.
	 *
	 * @param string $token Token.
	 * @return string The verified email, or '' when unknown or used.
	 */
	private static function consume_register_token( $token ) {
		if ( ! preg_match( '/^[a-f0-9]{48}$/', $token ) ) {
			return '';
		}

		$key   = self::key( 'reg', $token );
		$email = get_transient( $key );

		delete_transient( $key );

		return is_string( $email ) && is_email( $email ) ? $email : '';
	}

	/* ---------------------------------------------------------------------
	 * Rate limiting
	 * ------------------------------------------------------------------ */

	/**
	 * The requesting address. REMOTE_ADDR only: forwarding headers are chosen by
	 * the client and would let anyone mint a fresh identity per request.
	 *
	 * @return string
	 */
	private static function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	}

	/**
	 * Count one event against a rolling-hour allowance.
	 *
	 * @param string $key   Transient key.
	 * @param int    $limit Allowed events.
	 * @return bool True while within the allowance.
	 */
	private static function within_allowance( $key, $limit ) {
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return false;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Whether another code may be sent. Counted for every address, account or
	 * not, so the limits themselves reveal nothing.
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	private static function allow_send( $email ) {
		$cooldown = self::key( 'cool', $email );

		if ( false !== get_transient( $cooldown ) ) {
			return false;
		}

		if ( ! self::within_allowance( self::key( 'sendip', self::client_ip() ), self::SEND_LIMIT_IP ) ) {
			return false;
		}

		if ( ! self::within_allowance( self::key( 'sendem', $email ), self::SEND_LIMIT_EMAIL ) ) {
			return false;
		}

		set_transient( $cooldown, 1, self::RESEND_COOLDOWN );

		return true;
	}

	/**
	 * Whether another code check may be made from this address.
	 *
	 * @return bool
	 */
	private static function allow_verify() {
		return self::within_allowance( self::key( 'verip', self::client_ip() ), self::VERIFY_LIMIT_IP );
	}

	/**
	 * Hold the response until a minimum time has passed.
	 *
	 * @param float $started microtime( true ) at the start of the request.
	 * @return void
	 */
	private static function pad_response( $started ) {
		$remaining = self::MIN_SEND_SECONDS - ( microtime( true ) - $started );

		if ( $remaining > 0 ) {
			usleep( (int) ( $remaining * 1000000 ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Where the consent checkbox is shown (administrator-controlled)
	 * ------------------------------------------------------------------ */

	/**
	 * The places the consent checkbox can appear.
	 *
	 * One entry per place: the settings screen, its stored option and its
	 * default all follow from this list, so adding a place is one entry here and
	 * a call to is_consent_shown() where it renders.
	 *
	 * @return array ID => array( label, description, default ).
	 */
	public static function get_consent_locations() {
		$locations = array(
			'signup'   => array(
				'label'       => __( 'Sign-up form', 'woocommerce-square-multi-store' ),
				'description' => __( 'The last step of the email-code form, when a new customer creates an account. Existing customers who sign in are never asked.', 'woocommerce-square-multi-store' ),
				'default'     => 'yes',
			),
			'checkout' => array(
				'label'       => __( 'Checkout', 'woocommerce-square-multi-store' ),
				'description' => __( 'On the classic checkout, after the order notes. Never ticked by default; a signed-in customer sees their saved choice. Not available on the Blocks checkout.', 'woocommerce-square-multi-store' ),
				'default'     => 'yes',
			),
			'account'  => array(
				'label'       => __( 'My Account preferences', 'woocommerce-square-multi-store' ),
				'description' => __( 'In My Account > Account details, where a customer can change their choice at any time.', 'woocommerce-square-multi-store' ),
				'default'     => 'yes',
			),
		);

		/**
		 * Filter the places the consent checkbox can appear.
		 *
		 * @param array $locations ID => array( label, description, default ).
		 */
		return (array) apply_filters( 'wqms_consent_locations', $locations );
	}

	/**
	 * Settings key holding whether a place shows the checkbox.
	 *
	 * @param string $location Location ID.
	 * @return string
	 */
	public static function consent_setting_key( $location ) {
		return 'consent_show_' . sanitize_key( $location );
	}

	/**
	 * Settings fields for the gateway's form, one per place.
	 *
	 * Merged into WQMS_Gateway::init_form_fields(), so they are saved by the same
	 * Save button as every other setting.
	 *
	 * @return array
	 */
	public static function get_consent_form_fields() {
		$fields = array();

		foreach ( self::get_consent_locations() as $id => $location ) {
			$fields[ self::consent_setting_key( $id ) ] = array(
				'title'       => $location['label'],
				'type'        => 'checkbox',
				'label'       => __( 'Show the consent checkbox here', 'woocommerce-square-multi-store' ),
				'description' => $location['description'],
				'default'     => isset( $location['default'] ) ? $location['default'] : 'yes',
			);
		}

		return $fields;
	}

	/**
	 * Whether the consent checkbox is switched on for a place.
	 *
	 * @param string $location Location ID.
	 * @return bool
	 */
	public static function is_consent_shown( $location ) {
		$locations = self::get_consent_locations();
		$default   = isset( $locations[ $location ]['default'] ) ? $locations[ $location ]['default'] : 'yes';

		return 'no' !== WQMS::get_setting( self::consent_setting_key( $location ), $default );
	}

	/**
	 * Checkbox on the classic checkout, after the order notes.
	 *
	 * Printed outside the order-review block on purpose: that block is replaced
	 * on every checkout refresh, which would silently untick the box.
	 *
	 * @return void
	 */
	public static function render_checkout_consent_field() {
		if ( ! self::is_consent_shown( 'checkout' ) ) {
			return;
		}

		$checked = is_user_logged_in() && self::has_marketing_consent( get_current_user_id() );
		?>
		<p class="form-row wqms-checkout-consent">
			<input type="hidden" name="wqms_marketing_consent_checkout_present" value="1" />
			<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
				<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="wqms_marketing_consent_checkout" value="1" <?php checked( $checked ); ?> />
				<span><?php esc_html_e( 'Keep me updated with Offers & Promotions!', 'woocommerce-square-multi-store' ); ?></span>
			</label>
		</p>
		<?php
	}

	/**
	 * Record the checkout checkbox on the order, and on the customer if signed in.
	 *
	 * Runs inside WooCommerce's checkout, after it has verified its own nonce.
	 * The hidden marker means a box that was never shown records nothing, and
	 * that an unticked box is an explicit "no". The order keeps its own copy, so
	 * a guest's choice is not lost with no account to attach it to.
	 *
	 * @param WC_Order $order Order being created.
	 * @param array    $data  Posted checkout data.
	 * @return void
	 */
	public static function save_checkout_consent( $order, $data ) {
		unset( $data );

		if ( empty( $_POST['wqms_marketing_consent_checkout_present'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce before this action fires.
			return;
		}

		$value = empty( $_POST['wqms_marketing_consent_checkout'] ) ? 0 : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$order->update_meta_data( self::CONSENT_META, $value );

		if ( $order->get_customer_id() ) {
			update_user_meta( $order->get_customer_id(), self::CONSENT_META, $value );
		}
	}

	/* ---------------------------------------------------------------------
	 * Marketing consent (preference only)
	 * ------------------------------------------------------------------ */

	/**
	 * Whether a user has opted in.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function has_marketing_consent( $user_id ) {
		return '1' === (string) get_user_meta( (int) $user_id, self::CONSENT_META, true );
	}

	/**
	 * Show the consent checkbox in My Account > Account details.
	 *
	 * @return void
	 */
	public static function render_consent_field() {
		if ( ! self::is_consent_shown( 'account' ) ) {
			return;
		}
		?>
		<fieldset class="wqms-consent">
			<legend><?php esc_html_e( 'Offers & Promotions', 'woocommerce-square-multi-store' ); ?></legend>
			<p class="woocommerce-form-row form-row">
				<input type="hidden" name="wqms_marketing_consent_present" value="1" />
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox">
					<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox" name="wqms_marketing_consent" value="1" <?php checked( self::has_marketing_consent( get_current_user_id() ) ); ?> />
					<span><?php esc_html_e( 'Keep me updated with Offers & Promotions!', 'woocommerce-square-multi-store' ); ?></span>
				</label>
			</p>
		</fieldset>
		<?php
	}

	/**
	 * Save the consent checkbox with the Account details form.
	 *
	 * WooCommerce has already verified its nonce and the user by this action.
	 * Only the hidden marker makes an unticked box mean "opted out", so another
	 * form posting to this action can never clear the preference by omission.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function save_consent_field( $user_id ) {
		if ( empty( $_POST['wqms_marketing_consent_present'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce before this action fires.
			return;
		}

		update_user_meta( (int) $user_id, self::CONSENT_META, empty( $_POST['wqms_marketing_consent'] ) ? 0 : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
}
