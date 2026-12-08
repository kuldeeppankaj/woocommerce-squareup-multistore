<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
/**
 * @author  RadiusTheme
 * @since   1.0
 * @version 1.0
 */

$panpie_socials = PanpieTheme_Helper::socials();
?>
<div id="tophead" class="header-top-bar align-items-center">
	<div class="container">
		<div class="top-bar-wrap">
			<div class="tophead-left">
				<?php echo do_shortcode('[wqms_store_selector]'); ?>
			</div>
			<div class="tophead-right">
				<?php echo do_shortcode('[wqms_delivery_switch]'); ?>
				<?php echo do_shortcode('[wqms_account_menu]'); ?>
				<?php if ( $panpie_socials ) { ?>
					<ul class="tophead-social">
						<?php foreach ( $panpie_socials as $panpie_social ): ?>
							<li><a target="_blank" href="<?php echo esc_url( $panpie_social['url'] );?>"><i class="fab <?php echo esc_attr( $panpie_social['icon'] );?>"></i></a></li>
						<?php endforeach; ?>
					</ul>
				<?php } ?>
			</div>
		</div>
	</div>
</div>