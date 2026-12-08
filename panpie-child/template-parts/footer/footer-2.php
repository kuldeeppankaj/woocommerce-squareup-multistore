<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$f1_bg = wp_get_attachment_image_src( PanpieTheme::$options['fbgimg'], 'full', true );
$footer_bg_img = empty( $f1_bg ) ? PANPIE_IMG_URL . 'footer2_bg.jpg' : $f1_bg[0];

if ( PanpieTheme::$options['footer_bgtype'] == 'fbgcolor' ) {
	$panpie_bg = PanpieTheme::$options['fbgcolor'];
} else {
	$panpie_bg = 'url(' . $footer_bg_img . ') no-repeat center bottom / cover';
}

?>
<?php if ( PanpieTheme::$footer_area == 1 ) { ?>
		<div class="footer-top-area manoush-footer2" style="background:<?php echo esc_html( $panpie_bg ); ?>">
			<div class="container">
				<div class="manoush-footer2__main">
					<div class="manoush-footer2__links">
						<?php dynamic_sidebar( 'footer-style-2' ); ?>
					</div>
					<div class="manoush-footer2__social footer-social"><?php dynamic_sidebar( 'footer_two_social' ); ?></div>
				</div>
				<div class="manoush-footer2__bottom copyright_wrap">
					<p class="manoush-footer2__partner">
						<span class="manoush-footer2__partner-label"><?php esc_html_e( 'Digital Partner:', 'panpie' ); ?></span>
						<a class="manoush-footer2__partner-name" href="https://www.dotsquares.com/" target="_blank" rel="noopener"><?php esc_html_e( 'Dotsquares', 'panpie' ); ?></a>
					</p>
					<div class="copyright"><?php echo wp_kses( PanpieTheme::$options['copyright_text'] , 'allow_link' );?></div>
				</div>
			</div>
		</div>
<?php } ?>
