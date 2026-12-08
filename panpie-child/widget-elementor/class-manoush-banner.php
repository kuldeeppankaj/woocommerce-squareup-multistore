<?php
/**
 * Section: Banner (page hero with breadcrumb, badge, title, buttons, image).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Utils;

class Manoush_Banner_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-banner';
    }

    public function get_title() {
        return __( 'Manoush Banner', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-header';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_breadcrumb', array(
            'label' => __( 'Breadcrumb', 'panpie' ),
        ) );

        $this->add_control( 'show_breadcrumb', array(
            'label'   => __( 'Show Breadcrumb', 'panpie' ),
            'type'    => Controls_Manager::SWITCHER,
            'default' => 'yes',
        ) );

        $this->add_control( 'home_text', array(
            'label'     => __( 'Home Text', 'panpie' ),
            'type'      => Controls_Manager::TEXT,
            'default'   => __( 'Home', 'panpie' ),
            'condition' => array( 'show_breadcrumb' => 'yes' ),
        ) );

        $this->add_control( 'current_text', array(
            'label'       => __( 'Current Page Text', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => '',
            'placeholder' => __( 'Leave empty to use the page title', 'panpie' ),
            'condition'   => array( 'show_breadcrumb' => 'yes' ),
        ) );

        $this->end_controls_section();

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_control( 'badge', array(
            'label'       => __( 'Badge', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => __( '100% halal · Padstow & Bankstown', 'panpie' ),
            'label_block' => true,
            'dynamic'     => array( 'active' => true ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => '',
            'title'       => __( 'Lebanese Catering in Sydney', 'panpie' ),
            'title_tag'   => 'h1',
            'description' => __( 'Halal manoush, pizza and wraps platters for offices, schools and parties, baked fresh at our stores in Padstow and Bankstown.', 'panpie' ),
        ) );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Plan Your Catering', 'panpie' ), '#enquiry', 'cream' ),
            array( __( 'Call Us', 'panpie' ), 'tel:0000000000', 'ghost' ),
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

        $this->add_control( 'image_round', array(
            'label'        => __( 'Round (platter) Image', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-banner" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap manoush-banner__grid">
                <div class="manoush-banner__content">
                    <?php if ( 'yes' === $s['show_breadcrumb'] ) :
                        $current = '' !== trim( (string) $s['current_text'] ) ? $s['current_text'] : get_the_title();
                        ?>
                        <nav class="manoush-banner__crumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'panpie' ); ?>">
                            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $s['home_text'] ); ?></a>
                            &rsaquo; <span aria-current="page"><?php echo esc_html( $current ); ?></span>
                        </nav>
                    <?php endif; ?>

                    <?php if ( ! empty( $s['badge'] ) ) : ?>
                        <span class="manoush-badge"><?php echo esc_html( $s['badge'] ); ?></span>
                    <?php endif; ?>

                    <?php
                    $this->render_heading( $s );
                    $this->render_buttons( $s['buttons'] );
                    ?>
                </div>

                <?php if ( ! empty( $s['image']['url'] ) ) : ?>
                    <div class="manoush-banner__media<?php echo 'yes' === $s['image_round'] ? ' is-round' : ''; ?>">
                        <?php echo Group_Control_Image_Size::get_attachment_image_html( $s, 'image', 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }
}
