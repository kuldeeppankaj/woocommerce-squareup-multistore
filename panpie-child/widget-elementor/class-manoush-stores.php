<?php
/**
 * Section: Stores (editable store cards — address, phone, hours).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class Manoush_Stores_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-stores';
    }

    public function get_title() {
        return __( 'Manoush Stores', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-map-pin';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => __( 'Visit us', 'panpie' ),
            'title'       => __( 'Where we cater from', 'panpie' ),
            'description' => '',
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'pill', array(
            'label'   => __( 'Label (pill)', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Catering: [Yes / No]', 'panpie' ),
        ) );

        $repeater->add_control( 'name', array(
            'label'       => __( 'Store Name', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => __( 'Store', 'panpie' ),
        ) );

        $repeater->add_control( 'address', array(
            'label'   => __( 'Address', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 2,
            'default' => '',
        ) );

        $repeater->add_control( 'phone', array(
            'label'   => __( 'Phone', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => '',
        ) );

        $repeater->add_control( 'hours', array(
            'label'   => __( 'Hours', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 2,
            'default' => '',
        ) );

        $this->add_control( 'items', array(
            'label'       => __( 'Stores', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ name }}}',
            'default'     => array(
                array(
                    'pill'    => __( 'Catering: [Yes / No]', 'panpie' ),
                    'name'    => __( 'Padstow – Alma Road', 'panpie' ),
                    'address' => '152 Alma Rd, Padstow NSW 2211',
                    'phone'   => '[Phone]',
                    'hours'   => '[Hours]',
                ),
                array(
                    'pill'    => __( 'Catering: [Yes / No]', 'panpie' ),
                    'name'    => __( 'Padstow – Gibson Ave', 'panpie' ),
                    'address' => '78 Gibson Ave, Padstow NSW 2211',
                    'phone'   => '[Phone]',
                    'hours'   => '[Hours]',
                ),
                array(
                    'pill'    => __( 'Catering: [Yes / No]', 'panpie' ),
                    'name'    => __( 'Bankstown', 'panpie' ),
                    'address' => '[Street address], Bankstown NSW 2200',
                    'phone'   => '[Phone]',
                    'hours'   => '[Hours]',
                ),
            ),
        ) );

        $this->add_columns_control( '.manoush-store-grid', 3, 1, 1 );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Plan Your Catering', 'panpie' ), '#enquiry', 'olive' ),
        ) );

        $this->add_control( 'labels_heading', array(
            'label'     => __( 'Labels', 'panpie' ),
            'type'      => Controls_Manager::HEADING,
            'separator' => 'before',
        ) );

        $this->add_control( 'label_address', array(
            'label'   => __( 'Address Label', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Address', 'panpie' ),
        ) );

        $this->add_control( 'label_phone', array(
            'label'   => __( 'Phone Label', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Phone', 'panpie' ),
        ) );

        $this->add_control( 'label_hours', array(
            'label'   => __( 'Hours Label', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Hours', 'panpie' ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s      = $this->get_settings_for_display();
        $fields = array(
            'address' => $s['label_address'],
            'phone'   => $s['label_phone'],
            'hours'   => $s['label_hours'],
        );
        ?>
        <section class="manoush-w manoush-stores" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap manoush-center">
                <?php $this->render_heading( $s ); ?>

                <?php if ( ! empty( $s['items'] ) ) : ?>
                    <div class="manoush-store-grid">
                        <?php foreach ( $s['items'] as $item ) : ?>
                            <div class="manoush-store">
                                <?php if ( ! empty( $item['pill'] ) ) : ?>
                                    <span class="manoush-pill"><?php echo esc_html( $item['pill'] ); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty( $item['name'] ) ) : ?>
                                    <h3 class="manoush-item-title"><?php echo esc_html( $item['name'] ); ?></h3>
                                <?php endif; ?>
                                <dl>
                                    <?php
                                    foreach ( $fields as $key => $label ) :
                                        if ( empty( $item[ $key ] ) ) {
                                            continue;
                                        }
                                        ?>
                                        <dt><?php echo esc_html( $label ); ?></dt>
                                        <dd><?php echo nl2br( esc_html( $item[ $key ] ) ); ?></dd>
                                    <?php endforeach; ?>
                                </dl>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php $this->render_buttons( $s['buttons'], 'manoush-btns--center manoush-btns--section' ); ?>
            </div>
        </section>
        <?php
    }
}
