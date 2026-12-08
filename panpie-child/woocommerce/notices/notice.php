<?php
/**
 * Show messages — Manoush & Co.
 *
 * Identical to WooCommerce's template except for the "Confirm your email
 * address" prompt that WooCommerce prints on My Account > Orders for unverified
 * customers (it carries the wc_send_verification link). That one is rendered as
 * a designed card; every other notice keeps the default markup.
 *
 * @package panpie-child
 * @version 10.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $notices ) {
	return;
}

?>

<?php foreach ( $notices as $notice ) : ?>
	<?php
	$verify_url = '';

	if ( function_exists( 'is_account_page' ) && is_account_page() && false !== strpos( $notice['notice'], 'wc_send_verification' ) && preg_match( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $notice['notice'], $match ) ) {
		$verify_url = html_entity_decode( $match[1] );
	}
	?>

	<?php if ( $verify_url ) : ?>
		<?php $verify_text = trim( wp_strip_all_tags( preg_replace( '/<a\s.*?<\/a>/is', '', $notice['notice'] ) ) ); ?>
		<div class="manoush-verify"<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="status">
			<span class="manoush-verify__icon"><?php echo function_exists( 'manoush_acc_icon' ) ? manoush_acc_icon( 'mail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<div class="manoush-verify__body">
				<h2 class="manoush-verify__title"><?php esc_html_e( 'Confirm your email address', 'panpie' ); ?></h2>
				<p class="manoush-verify__text"><?php echo esc_html( $verify_text ); ?></p>
			</div>
			<a class="button wc-forward manoush-btn manoush-verify__btn" href="<?php echo esc_url( $verify_url ); ?>">
				<?php esc_html_e( 'Confirm Email Address', 'panpie' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="woocommerce-info"<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="status">
			<?php echo wc_kses_notice( $notice['notice'] ); ?>
		</div>
	<?php endif; ?>
<?php endforeach; ?>
