<?php
/**
 * Section: How it works (numbered steps).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class Manoush_Steps_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-steps';
    }

    public function get_title() {
        return __( 'Manoush Steps', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-number-field';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'   => __( 'Simple process', 'panpie' ),
            'title' => __( 'How does catering work?', 'panpie' ),
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'title', array(
            'label'       => __( 'Title', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => __( 'Step', 'panpie' ),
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
            'label'       => __( 'Steps', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ title }}}',
            'default'     => array(
                array(
                    'title' => __( 'Tell us about your event', 'panpie' ),
                    'text'  => __( 'Share your date, guest numbers and location.', 'panpie' ),
                ),
                array(
                    'title' => __( 'We suggest a menu', 'panpie' ),
                    'text'  => __( 'Our team recommends packages and quantities.', 'panpie' ),
                ),
                array(
                    'title' => __( 'Confirm your order', 'panpie' ),
                    'text'  => __( 'Approve the menu, timing and payment.', 'panpie' ),
                ),
                array(
                    'title' => __( 'Pickup or delivery', 'panpie' ),
                    'text'  => __( 'Collect from your store or get it delivered on time.', 'panpie' ),
                ),
            ),
        ) );

        $this->add_columns_control( '.manoush-steps', 4, 2, 1 );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Plan Your Catering', 'panpie' ), '#enquiry', 'olive' ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-steps-sec" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap">
                <div class="manoush-center"><?php $this->render_heading( $s, false ); ?></div>

                <?php if ( ! empty( $s['items'] ) ) : ?>
                    <ol class="manoush-steps">
                        <?php foreach ( $s['items'] as $item ) : ?>
                            <li>
                                <?php if ( ! empty( $item['title'] ) ) : ?>
                                    <h3 class="manoush-item-title"><?php echo esc_html( $item['title'] ); ?></h3>
                                <?php endif; ?>
                                <?php if ( ! empty( $item['text'] ) ) : ?>
                                    <p><?php echo wp_kses_post( $item['text'] ); ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <?php $this->render_buttons( $s['buttons'], 'manoush-btns--center manoush-btns--section' ); ?>
            </div>
        </section>
        <?php
    }
}
