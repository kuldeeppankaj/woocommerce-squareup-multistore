<?php
/**
 * Section: Why choose us (dark section, stamp, feature points).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class Manoush_Why_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-why';
    }

    public function get_title() {
        return __( 'Manoush Why Us', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-check-circle';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'   => __( 'Why us', 'panpie' ),
            'title' => __( 'Why choose Manoush & Co', 'panpie' ),
        ) );

        $this->add_control( 'stamp', array(
            'label'       => __( 'Stamp Text', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => __( 'Halal', 'panpie' ),
            'description' => __( 'Leave empty to hide the round stamp.', 'panpie' ),
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'title', array(
            'label'       => __( 'Title', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => __( 'Point', 'panpie' ),
            'dynamic'     => array( 'active' => true ),
        ) );

        $repeater->add_control( 'text', array(
            'label'   => __( 'Text', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 3,
            'default' => '',
            'dynamic' => array( 'active' => true ),
        ) );

        $this->add_control( 'items', array(
            'label'       => __( 'Points', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ title }}}',
            'default'     => array(
                array(
                    'title' => __( '100% halal', 'panpie' ),
                    'text'  => __( 'Halal kitchens at every store, certified by [certification body].', 'panpie' ),
                ),
                array(
                    'title' => __( 'Zaatar from Jordan', 'panpie' ),
                    'text'  => __( 'Our signature zaatar is imported from Jordan for a traditional taste.', 'panpie' ),
                ),
                array(
                    'title' => __( 'Never frozen', 'panpie' ),
                    'text'  => __( 'Every platter is baked fresh on the day of your event.', 'panpie' ),
                ),
                array(
                    'title' => __( 'Vegetarian options', 'panpie' ),
                    'text'  => __( 'Zaatar, cheese and spinach options for mixed dietary needs.', 'panpie' ),
                ),
            ),
        ) );

        $this->add_columns_control( '.manoush-why-grid', 4, 2, 1 );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Plan Your Catering', 'panpie' ), '#enquiry', 'cream' ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-why" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap">
                <?php if ( ! empty( $s['stamp'] ) ) : ?>
                    <span class="manoush-why-stamp" aria-hidden="true"><?php echo esc_html( $s['stamp'] ); ?></span>
                <?php endif; ?>

                <?php $this->render_heading( $s, false ); ?>

                <?php if ( ! empty( $s['items'] ) ) : ?>
                    <div class="manoush-why-grid">
                        <?php foreach ( $s['items'] as $item ) : ?>
                            <div class="manoush-why-item">
                                <?php if ( ! empty( $item['title'] ) ) : ?>
                                    <h3 class="manoush-item-title"><?php echo esc_html( $item['title'] ); ?></h3>
                                <?php endif; ?>
                                <?php if ( ! empty( $item['text'] ) ) : ?>
                                    <p><?php echo wp_kses_post( $item['text'] ); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php $this->render_buttons( $s['buttons'], 'manoush-btns--section' ); ?>
            </div>
        </section>
        <?php
    }
}
