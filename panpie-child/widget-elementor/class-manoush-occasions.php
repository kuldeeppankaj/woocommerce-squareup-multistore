<?php
/**
 * Section: Occasions (coloured cards with icon, title, text).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;

class Manoush_Occasions_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-occasions';
    }

    public function get_title() {
        return __( 'Manoush Occasions', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => __( 'For every occasion', 'panpie' ),
            'title'       => __( 'Occasions we cater for', 'panpie' ),
            'description' => '',
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'icon', array(
            'label'   => __( 'Icon', 'panpie' ),
            'type'    => Controls_Manager::ICONS,
            'default' => array(
                'value'   => 'fas fa-star',
                'library' => 'fa-solid',
            ),
        ) );

        $repeater->add_control( 'title', array(
            'label'       => __( 'Title', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => __( 'Occasion', 'panpie' ),
            'dynamic'     => array( 'active' => true ),
        ) );

        $repeater->add_control( 'text', array(
            'label'   => __( 'Text', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 3,
            'default' => '',
            'dynamic' => array( 'active' => true ),
        ) );

        $repeater->add_control( 'bg', array(
            'label'       => __( 'Card Color', 'panpie' ),
            'type'        => Controls_Manager::COLOR,
            'description' => __( 'Leave empty to use the default olive shades.', 'panpie' ),
            'selectors'   => array(
                '{{WRAPPER}} {{CURRENT_ITEM}}' => 'background-color: {{VALUE}};',
            ),
        ) );

        $this->add_control( 'items', array(
            'label'       => __( 'Cards', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ title }}}',
            'default'     => array(
                array(
                    'icon'  => array( 'value' => 'fas fa-briefcase', 'library' => 'fa-solid' ),
                    'title' => __( 'Office & corporate lunches', 'panpie' ),
                    'text'  => __( 'Shared platters delivered for meetings and team lunches across Bankstown.', 'panpie' ),
                ),
                array(
                    'icon'  => array( 'value' => 'fas fa-school', 'library' => 'fa-solid' ),
                    'title' => __( 'School events', 'panpie' ),
                    'text'  => __( 'Easy, halal food for school fetes, sports days and staff events.', 'panpie' ),
                ),
                array(
                    'icon'  => array( 'value' => 'fas fa-birthday-cake', 'library' => 'fa-solid' ),
                    'title' => __( 'Birthday & family parties', 'panpie' ),
                    'text'  => __( 'Manoush and pizza trays sized for family gatherings in Padstow.', 'panpie' ),
                ),
                array(
                    'icon'  => array( 'value' => 'fas fa-handshake', 'library' => 'fa-solid' ),
                    'title' => __( 'Community gatherings', 'panpie' ),
                    'text'  => __( 'Generous Lebanese spreads for larger groups and celebrations.', 'panpie' ),
                ),
            ),
        ) );

        $this->add_columns_control( '.manoush-occ-grid', 4, 2, 1 );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-occasions" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap manoush-center">
                <?php $this->render_heading( $s ); ?>

                <?php if ( ! empty( $s['items'] ) ) : ?>
                    <div class="manoush-occ-grid">
                        <?php foreach ( $s['items'] as $item ) : ?>
                            <article class="manoush-occ elementor-repeater-item-<?php echo esc_attr( isset( $item['_id'] ) ? $item['_id'] : '' ); ?>">
                                <?php if ( ! empty( $item['icon']['value'] ) ) : ?>
                                    <span class="manoush-occ__icon"><?php Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty( $item['title'] ) ) : ?>
                                    <h3 class="manoush-item-title"><?php echo esc_html( $item['title'] ); ?></h3>
                                <?php endif; ?>
                                <?php if ( ! empty( $item['text'] ) ) : ?>
                                    <p><?php echo wp_kses_post( $item['text'] ); ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }
}
