<?php
/**
 * Section: Reviews (star rating cards + button).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

class Manoush_Reviews_Widget extends Manoush_Widget_Base {

    public function get_name() {
        return 'manoush-reviews';
    }

    public function get_title() {
        return __( 'Manoush Reviews', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-testimonial';
    }

    protected function register_controls() {

        $this->start_controls_section( 'section_content', array(
            'label' => __( 'Content', 'panpie' ),
        ) );

        $this->add_heading_controls( array(
            'tag'         => __( 'Reviews', 'panpie' ),
            'title'       => __( 'What our catering customers say', 'panpie' ),
            'description' => '',
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'rating', array(
            'label'   => __( 'Rating', 'panpie' ),
            'type'    => Controls_Manager::NUMBER,
            'min'     => 1,
            'max'     => 5,
            'default' => 5,
        ) );

        $repeater->add_control( 'text', array(
            'label'   => __( 'Review', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 4,
            'default' => '',
            'dynamic' => array( 'active' => true ),
        ) );

        $repeater->add_control( 'name', array(
            'label'   => __( 'Name', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => '',
        ) );

        $repeater->add_control( 'details', array(
            'label'       => __( 'Details', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'label_block' => true,
            'default'     => '',
            'placeholder' => __( 'Suburb · Event type', 'panpie' ),
        ) );

        $this->add_control( 'items', array(
            'label'       => __( 'Reviews', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ name }}}',
            'default'     => array(
                array(
                    'rating'  => 5,
                    'text'    => __( '[Catering review from a school event, from Google]', 'panpie' ),
                    'name'    => '[Name]',
                    'details' => __( '[Suburb] · School event', 'panpie' ),
                ),
                array(
                    'rating'  => 5,
                    'text'    => __( '[Catering review from an office lunch, from Google]', 'panpie' ),
                    'name'    => '[Name]',
                    'details' => __( '[Suburb] · Office lunch', 'panpie' ),
                ),
                array(
                    'rating'  => 5,
                    'text'    => __( '[Catering review from a family party, from Google]', 'panpie' ),
                    'name'    => '[Name]',
                    'details' => __( '[Suburb] · Family party', 'panpie' ),
                ),
            ),
        ) );

        $this->add_columns_control( '.manoush-rev-grid', 3, 1, 1 );

        $this->add_buttons_control( 'buttons', array(
            array( __( 'Read more reviews on Google', 'panpie' ), '#', 'outline' ),
        ) );

        $this->end_controls_section();

        $this->add_section_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        ?>
        <section class="manoush-w manoush-reviews" aria-labelledby="<?php echo esc_attr( $this->heading_id() ); ?>">
            <div class="manoush-wrap manoush-center">
                <?php $this->render_heading( $s ); ?>

                <?php if ( ! empty( $s['items'] ) ) : ?>
                    <div class="manoush-rev-grid">
                        <?php
                        foreach ( $s['items'] as $item ) :
                            $rating = max( 1, min( 5, (int) $item['rating'] ) );
                            ?>
                            <figure class="manoush-rev">
                                <div class="manoush-stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'panpie' ), $rating ) ); ?>">
                                    <?php echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) ); ?>
                                </div>
                                <?php if ( ! empty( $item['text'] ) ) : ?>
                                    <p><?php echo wp_kses_post( $item['text'] ); ?></p>
                                <?php endif; ?>
                                <?php if ( ! empty( $item['name'] ) || ! empty( $item['details'] ) ) : ?>
                                    <figcaption class="manoush-rev__who">
                                        <?php if ( ! empty( $item['name'] ) ) : ?>
                                            <b><?php echo esc_html( $item['name'] ); ?></b><?php echo ! empty( $item['details'] ) ? ',' : ''; ?>
                                        <?php endif; ?>
                                        <?php echo esc_html( $item['details'] ); ?>
                                    </figcaption>
                                <?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php $this->render_buttons( $s['buttons'], 'manoush-btns--center' ); ?>
            </div>
        </section>
        <?php
    }
}
