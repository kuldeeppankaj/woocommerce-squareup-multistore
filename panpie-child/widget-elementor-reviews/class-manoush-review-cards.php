<?php
/**
 * Widget: Manoush Review Cards (static repeater, cards grid or slider).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

class Manoush_Review_Cards_Widget extends Widget_Base {

    public function get_name() {
        return 'manoush-review-cards';
    }

    public function get_title() {
        return __( 'Manoush Review Cards', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-review';
    }

    public function get_categories() {
        return array( 'manoush' );
    }

    public function get_keywords() {
        return array( 'review', 'testimonial', 'rating', 'manoush' );
    }

    public function get_style_depends() {
        return array( 'manoush-review-cards' );
    }

    public function get_script_depends() {
        return array( 'manoush-review-cards' );
    }

    /**
     * Source key => label, logo file (empty for none).
     */
    private function sources() {
        return array(
            'ubereats' => array( 'label' => 'Uber Eats', 'logo' => 'ubereats.svg' ),
            'doordash' => array( 'label' => 'DoorDash', 'logo' => 'doordash.svg' ),
            'google'   => array( 'label' => 'Google', 'logo' => 'google.svg' ),
            'restaurantguru' => array( 'label' => 'Restaurant Guru', 'logo' => 'restaurantguru.svg' ),
            'other'    => array( 'label' => __( 'Other', 'panpie' ), 'logo' => '' ),
        );
    }

    protected function register_controls() {

        /* ---------------- Reviews ---------------- */
        $this->start_controls_section( 'section_reviews', array(
            'label' => __( 'Reviews', 'panpie' ),
        ) );

        $repeater = new Repeater();

        $repeater->add_control( 'image', array(
            'label'   => __( 'Photo (optional)', 'panpie' ),
            'type'    => Controls_Manager::MEDIA,
            'default' => array( 'url' => '' ),
        ) );

        $repeater->add_control( 'name', array(
            'label'       => __( 'Name', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => 'David Jonson',
            'label_block' => true,
        ) );

        $repeater->add_control( 'source', array(
            'label'   => __( 'Review source', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'ubereats',
            'options' => array(
                'ubereats' => 'Uber Eats',
                'doordash' => 'DoorDash',
                'google'   => 'Google',
                'restaurantguru' => 'Restaurant Guru',
                'other'    => __( 'Other', 'panpie' ),
            ),
        ) );

        $repeater->add_control( 'source_other', array(
            'label'     => __( 'Other source name', 'panpie' ),
            'type'      => Controls_Manager::TEXT,
            'default'   => '',
            'condition' => array( 'source' => 'other' ),
        ) );

        $repeater->add_control( 'rating', array(
            'label'   => __( 'Star rating', 'panpie' ),
            'type'    => Controls_Manager::NUMBER,
            'min'     => 1,
            'max'     => 5,
            'step'    => 1,
            'default' => 5,
        ) );

        $repeater->add_control( 'text', array(
            'label'   => __( 'Review text', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 4,
            'default' => __( 'Working with your team was great! I\'m so glad by the Service!', 'panpie' ),
        ) );

        $this->add_control( 'items', array(
            'label'       => __( 'Review cards', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ name }}}',
            'default'     => array(
                array( 'name' => 'David Jonson', 'source' => 'ubereats', 'rating' => 5 ),
                array( 'name' => 'Sarah Miller', 'source' => 'doordash', 'rating' => 5 ),
                array( 'name' => 'Priya Nair', 'source' => 'google', 'rating' => 5 ),
            ),
        ) );

        $this->end_controls_section();

        /* ---------------- Layout ---------------- */
        $this->start_controls_section( 'section_layout', array(
            'label' => __( 'Layout', 'panpie' ),
        ) );

        $this->add_control( 'layout', array(
            'label'   => __( 'Display as', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'grid',
            'options' => array(
                'grid'   => __( 'Cards (grid)', 'panpie' ),
                'slider' => __( 'Slider', 'panpie' ),
            ),
        ) );

        $this->add_responsive_control( 'columns', array(
            'label'           => __( 'Columns', 'panpie' ),
            'type'            => Controls_Manager::SELECT,
            'default'         => '3',
            'tablet_default'  => '2',
            'mobile_default'  => '1',
            'options'         => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4' ),
            'selectors'       => array(
                '{{WRAPPER}} .mrc' => '--mrc-cols: {{VALUE}};',
            ),
        ) );

        $this->add_control( 'watermark', array(
            'label'     => __( 'Watermark image', 'panpie' ),
            'type'      => Controls_Manager::MEDIA,
            'default'   => array( 'url' => '' ),
            'selectors' => array(
                '{{WRAPPER}} .mrc__card::after' => 'background-image: url({{URL}});',
            ),
        ) );

        $this->add_control( 'watermark_opacity', array(
            'label'      => __( 'Watermark opacity', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'range'      => array( 'px' => array( 'min' => 0.02, 'max' => 1, 'step' => 0.01 ) ),
            'default'    => array( 'size' => 0.15 ),
            'selectors'  => array(
                '{{WRAPPER}} .mrc__card::after' => 'opacity: {{SIZE}};',
            ),
            'condition'  => array( 'watermark[url]!' => '' ),
        ) );

        $this->add_control( 'watermark_size', array(
            'label'      => __( 'Watermark size', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( '%' ),
            'range'      => array( '%' => array( 'min' => 20, 'max' => 100 ) ),
            'default'    => array( 'unit' => '%', 'size' => 55 ),
            'selectors'  => array(
                '{{WRAPPER}} .mrc__card::after' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
            ),
            'condition'  => array( 'watermark[url]!' => '' ),
        ) );

        $this->add_control( 'arrows', array(
            'label'        => __( 'Arrows', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
            'condition'    => array( 'layout' => 'slider' ),
        ) );

        $this->add_control( 'dots', array(
            'label'        => __( 'Dots', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
            'condition'    => array( 'layout' => 'slider' ),
        ) );

        $this->add_control( 'autoplay', array(
            'label'        => __( 'Autoplay', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => '',
            'return_value' => 'yes',
            'condition'    => array( 'layout' => 'slider' ),
        ) );

        $this->end_controls_section();
    }

    protected function render() {
        $s     = $this->get_settings_for_display();
        $items = ! empty( $s['items'] ) ? $s['items'] : array();
        if ( ! $items ) {
            return;
        }

        $sources = $this->sources();
        $slider  = ( isset( $s['layout'] ) && 'slider' === $s['layout'] );
        $classes = 'mrc ' . ( $slider ? 'mrc--slider' : 'mrc--grid' );
        if ( ! empty( $s['watermark']['url'] ) ) {
            $classes .= ' mrc--mark';
        }
        $star = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.2l2.9 6.1 6.7.9-4.9 4.6 1.2 6.6L12 17.1l-5.9 3.3 1.2-6.6L2.4 9.2l6.7-.9z"/></svg>';
        ?>
        <div class="<?php echo esc_attr( $classes ); ?>"
            <?php if ( $slider ) : ?>
                data-autoplay="<?php echo 'yes' === $s['autoplay'] ? '1' : '0'; ?>"
                data-arrows="<?php echo 'yes' === $s['arrows'] ? '1' : '0'; ?>"
                data-dots="<?php echo 'yes' === $s['dots'] ? '1' : '0'; ?>"
                role="region" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Customer reviews', 'panpie' ); ?>"
            <?php endif; ?>
>
            <div class="mrc__track">
                <?php
                foreach ( $items as $item ) :
                    $key    = isset( $sources[ $item['source'] ] ) ? $item['source'] : 'other';
                    $src    = $sources[ $key ];
                    $other  = trim( (string) $item['source_other'] );
                    $label  = ( 'other' === $key && '' !== $other ) ? $other : $src['label'];
                    $rating = max( 1, min( 5, (int) $item['rating'] ) );
                    $name   = trim( (string) $item['name'] );
                    $img_id = ! empty( $item['image']['id'] ) ? (int) $item['image']['id'] : 0;
                    $img_url = ! empty( $item['image']['url'] ) ? $item['image']['url'] : '';
                    $has_img = $img_url && $img_url !== Utils::get_placeholder_image_src();
                    ?>
                    <article class="mrc__card">
                        <span class="mrc__badge mrc__badge--<?php echo esc_attr( $key ); ?>">
                            <?php if ( $src['logo'] ) : ?>
                                <img src="<?php echo esc_url( MANOUSH_RC_URL . 'assets/logos/' . $src['logo'] ); ?>" alt="<?php echo esc_attr( $label ); ?>" loading="lazy">
                            <?php else : ?>
                                <?php echo esc_html( $label ); ?>
                            <?php endif; ?>
                        </span>
                        <header class="mrc__head">
                            <?php if ( $has_img ) : ?>
                                <span class="mrc__photo">
                                    <?php
                                    if ( $img_id ) {
                                        echo wp_get_attachment_image( $img_id, 'thumbnail', false, array( 'alt' => esc_attr( $name ), 'loading' => 'lazy' ) );
                                    } else {
                                        echo '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $name ) . '" loading="lazy">';
                                    }
                                    ?>
                                </span>
                            <?php endif; ?>
                            <div class="mrc__who">
                                <?php if ( '' !== $name ) : ?>
                                    <p class="mrc__name"><?php echo esc_html( $name ); ?></p>
                                <?php endif; ?>
                            </div>
                        </header>
                        <div class="mrc__stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'panpie' ), $rating ) ); ?>">
                            <?php
                            for ( $i = 1; $i <= 5; $i++ ) {
                                echo '<span class="mrc__star' . ( $i <= $rating ? '' : ' is-off' ) . '">' . $star . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
                            }
                            ?>
                        </div>
                        <?php if ( '' !== trim( (string) $item['text'] ) ) : ?>
                            <p class="mrc__text"><?php echo esc_html( $item['text'] ); ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
}
