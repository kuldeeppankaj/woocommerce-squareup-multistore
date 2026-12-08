<?php
/**
 * Section: Final call to action (olive box, buttons, image).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;

class Manoush_Cta_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-cta';
    }

    public function get_title() {
        return __( 'Manoush Call to Action', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-call-to-action';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => '',
            'title'       => __( 'Planning a get-together?', 'panpie' ),
            'description' => __( "Tell us your date and guest numbers, and we'll put together a spread everyone will enjoy.", 'panpie' ),
        ) );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Plan Your Catering', 'panpie' ), '#enquiry', 'cream' ),
            array( __( 'Call Us', 'panpie' ), 'tel:0000000000', 'ghost' ),
        ) );

        $this->add_control( 'image', array(
            'label'       => __( 'Image', 'panpie' ),
            'type'        => Controls_Manager::MEDIA,
            'default'     => array( 'url' => '' ),
            'description' => __( 'Shown on the right of the box. Leave empty to hide.', 'panpie' ),
        ) );

        $this->add_control( 'image_width', array(
            'label'      => __( 'Image Width', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px' ),
            'range'      => array( 'px' => array( 'min' => 100, 'max' => 500 ) ),
            'default'    => array( 'unit' => 'px', 'size' => 220 ),
            'selectors'  => array(
                '{{WRAPPER}} .manoush-cta-img img' => 'width: {{SIZE}}{{UNIT}};',
            ),
            'condition'  => array( 'image[url]!' => '' ),
        ) );

        $this->end_controls_section();

        $this->start_controls_section( 'section_style_box_inner', array(
            'label' => __( 'Box', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_control( 'box_bg', array(
            'label'     => __( 'Box Background', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array(
                '{{WRAPPER}} .manoush-final' => 'background-color: {{VALUE}};',
            ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-cta" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap">
                <div class="manoush-final">
                    <div>
                        <?php
                        $this->render_heading( $s );
                        $this->render_buttons( $s['buttons'] );
                        ?>
                    </div>
                    <?php if ( ! empty( $s['image']['url'] ) ) : ?>
                        <div class="manoush-cta-img">
                            <?php
                            if ( ! empty( $s['image']['id'] ) ) {
                                echo wp_get_attachment_image( (int) $s['image']['id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy' ) );
                            } else {
                                echo '<img src="' . esc_url( $s['image']['url'] ) . '" alt="" loading="lazy">';
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php
    }
}
