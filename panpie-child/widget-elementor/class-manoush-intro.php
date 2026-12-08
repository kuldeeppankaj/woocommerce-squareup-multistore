<?php
/**
 * Section: Intro (image + tagline, title, fact box and text).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Utils;

class Manoush_Intro_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-intro';
    }

    public function get_title() {
        return __( 'Manoush Intro', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-image-box';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'   => __( 'Catering', 'panpie' ),
            'title' => __( 'Feeding a crowd? Leave the food to us.', 'panpie' ),
        ) );

        $this->add_control( 'factbox', array(
            'label'   => __( 'Fact Box', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 4,
            'default' => __( 'Manoush & Co is a halal Lebanese bakery with three stores in Padstow and Bankstown, Sydney, offering manoush, pizza and wrap catering for offices, schools and events.', 'panpie' ),
            'dynamic' => array( 'active' => true ),
        ) );

        $this->add_control( 'content', array(
            'label'   => __( 'Text', 'panpie' ),
            'type'    => Controls_Manager::WYSIWYG,
            'default' => '<p>' . __( 'Every platter is baked fresh, never frozen, using zaatar imported from Jordan and a specialty cheese made only for our menu. Build your spread from our <a href="#">manoush</a>, <a href="#">pizza</a> and <a href="#">wraps</a> menus, and our team will help with quantities and timing.', 'panpie' ) . '</p>',
        ) );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Plan Your Catering', 'panpie' ), '#enquiry', 'olive' ),
        ) );

        $this->end_controls_section();

        $this->start_controls_section( 'section_image', array(
            'label' => __( 'Image', 'panpie' ),
        ) );

        $this->add_control( 'image', array(
            'label'   => __( 'Image', 'panpie' ),
            'type'    => Controls_Manager::MEDIA,
            'default' => array( 'url' => Utils::get_placeholder_image_src() ),
            'dynamic' => array( 'active' => true ),
        ) );

        $this->add_group_control( Group_Control_Image_Size::get_type(), array(
            'name'    => 'image',
            'default' => 'large',
        ) );

        $this->add_control( 'image_position', array(
            'label'   => __( 'Image Position', 'panpie' ),
            'type'    => Controls_Manager::CHOOSE,
            'default' => 'left',
            'toggle'  => false,
            'options' => array(
                'left'  => array(
                    'title' => __( 'Left', 'panpie' ),
                    'icon'  => 'eicon-h-align-left',
                ),
                'right' => array(
                    'title' => __( 'Right', 'panpie' ),
                    'icon'  => 'eicon-h-align-right',
                ),
            ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s       = $this->get_settings_for_display();
        $reverse = 'right' === $s['image_position'] ? ' manoush-split--reverse' : '';
        ?>
        <section class="manoush-w manoush-intro" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap manoush-split<?php echo esc_attr( $reverse ); ?>">
                <?php if ( ! empty( $s['image']['url'] ) ) : ?>
                    <div class="manoush-media">
                        <?php echo Group_Control_Image_Size::get_attachment_image_html( $s, 'image', 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                <?php endif; ?>
                <div class="manoush-intro__content">
                    <?php $this->render_heading( $s, false ); ?>

                    <?php if ( ! empty( $s['factbox'] ) ) : ?>
                        <p class="manoush-factbox"><?php echo wp_kses_post( $s['factbox'] ); ?></p>
                    <?php endif; ?>

                    <?php if ( ! empty( $s['content'] ) ) : ?>
                        <div class="manoush-lead manoush-text"><?php echo $this->parse_text_editor( $s['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                    <?php endif; ?>

                    <?php $this->render_buttons( $s['buttons'] ); ?>
                </div>
            </div>
        </section>
        <?php
    }
}
