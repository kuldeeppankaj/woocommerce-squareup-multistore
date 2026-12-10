<?php
/**
 * Section: Enquiry (intro text + phone on the left, form shortcode on the right).
 *
 * The form itself comes from a form plugin shortcode.
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;

class Manoush_Enquiry_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-enquiry';
    }

    public function get_title() {
        return __( 'Manoush Enquiry Form', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-form-horizontal';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => __( 'Enquire', 'panpie' ),
            'title'       => __( 'Plan your catering', 'panpie' ),
            'description' => __( "Tell us what you're planning and we'll get back to you with a menu and quote.", 'panpie' ),
        ) );

        $this->add_control( 'call_text', array(
            'label'   => __( 'Call Text', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Prefer to talk?', 'panpie' ),
        ) );

        $this->add_control( 'phone', array(
            'label'   => __( 'Phone Number', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( '[Phone number]', 'panpie' ),
            'dynamic' => array( 'active' => true ),
        ) );

        $this->add_control( 'disclaimer', array(
            'label'       => __( 'Allergen Disclaimer', 'panpie' ),
            'type'        => Controls_Manager::WYSIWYG,
            'default'     => __( '<strong>Allergen Disclaimer:</strong> Our kitchen handles wheat, dairy, sesame, soy, egg, shellfish and tree nuts. Despite taking precautions, cross-contamination may occur. Please notify our team of any allergies or dietary requirements before ordering.', 'panpie' ),
            'description' => __( 'Shown under the phone line, beside the catering order form. Leave empty to hide it.', 'panpie' ),
        ) );

        $this->add_control( 'anchor_id', array(
            'label'       => __( 'Section ID (anchor)', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => 'enquiry',
            'description' => __( 'Buttons linking to #enquiry scroll here.', 'panpie' ),
        ) );

        $this->end_controls_section();

        $this->start_controls_section( 'section_form', array(
            'label' => __( 'Form', 'panpie' ),
        ) );

        $this->add_control( 'shortcode', array(
            'label'       => __( 'Form Shortcode', 'panpie' ),
            'type'        => Controls_Manager::TEXTAREA,
            'rows'        => 2,
            'default'     => '',
            'placeholder' => '[contact-form-7 id="123" title="Catering"]',
            'dynamic'     => array( 'active' => true ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s      = $this->get_settings_for_display();
        $digits = preg_replace( '/[^0-9+]/', '', (string) $s['phone'] );
        $anchor = sanitize_html_class( $s['anchor_id'] );
        ?>
        <section class="manoush-w manoush-enquiry"<?php echo $anchor ? ' id="' . esc_attr( $anchor ) . '"' : ''; ?> aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap">
                <div class="manoush-form-card">
                    <div class="manoush-form-card__intro">
                        <?php $this->render_heading( $s ); ?>

                        <?php if ( ! empty( $s['phone'] ) ) : ?>
                            <p class="manoush-call">
                                <?php echo esc_html( $s['call_text'] ); ?>
                                <?php if ( $digits ) : ?>
                                    <a href="<?php echo esc_url( 'tel:' . $digits ); ?>"><?php echo esc_html( $s['phone'] ); ?></a>
                                <?php else : ?>
                                    <span><?php echo esc_html( $s['phone'] ); ?></span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <?php
                        // The allergen disclaimer sits under the phone line, beside the catering order form (only that form).
                        if ( false !== strpos( (string) $s['shortcode'], 'wqms_catering_form' ) ) :
                            // The text is edited in the widget's "Allergen Disclaimer" field (Elementor, Content panel).
                            $disclaimer = isset( $s['disclaimer'] ) ? trim( (string) $s['disclaimer'] ) : '';
                            ?>
                            <?php if ( '' !== wp_strip_all_tags( $disclaimer ) ) : ?>
                                <div class="manoush-enquiry__disclaimer"><?php echo wp_kses_post( $this->parse_text_editor( $disclaimer ) ); ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="manoush-form-card__form">
                        <?php
                        if ( '' !== trim( (string) $s['shortcode'] ) ) {
                            echo do_shortcode( shortcode_unautop( $s['shortcode'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        } elseif ( $this->is_editor() ) {
                            echo '<p class="manoush-notice">' . esc_html__( 'Add your form shortcode in the "Form" panel.', 'panpie' ) . '</p>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </section>
        <?php
    }
}
