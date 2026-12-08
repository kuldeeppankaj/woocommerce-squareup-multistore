<?php
/**
 * Widget: Manoush Hero Section (locked, full-width hero).
 *
 * @package panpie-child
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

class Manoush_Hero_Section_Widget extends Widget_Base {

    public function get_name() {
        return 'manoush-hero-section';
    }

    public function get_title() {
        return __( 'Manoush Hero Section', 'panpie' );
    }

    public function get_icon() {
        return 'eicon-banner';
    }

    public function get_categories() {
        return array( 'manoush' );
    }

    public function get_keywords() {
        return array( 'hero', 'banner', 'header', 'manoush' );
    }

    public function get_style_depends() {
        return array( 'manoush-hero-section' );
    }

    public function get_script_depends() {
        return array( 'manoush-hero-section' );
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ---------------------------------------------------------------- */

    /**
     * Width / max width / height / fit / X / Y (and optional opacity) controls for one
     * absolutely positioned image.
     *
     * $d keys: w, x, y (each array( unit, size )), optional w_t / w_m / x_t / x_m / y_t / y_m
     * for tablet and mobile defaults, fit, opacity.
     */
    private function image_style_controls( $key, $selector, $d, $with_opacity = false ) {
        $mk = function ( $name, $label, $css, $units, $range ) use ( $key, $selector, $d ) {
            $args = array(
                'label'      => $label,
                'type'       => Controls_Manager::SLIDER,
                'size_units' => $units,
                'range'      => $range,
                'selectors'  => array(
                    '{{WRAPPER}} ' . $selector => $css . ': {{SIZE}}{{UNIT}};',
                ),
            );
            foreach ( array( '' => 'default', '_t' => 'tablet_default', '_m' => 'mobile_default' ) as $suffix => $arg ) {
                if ( isset( $d[ $name . $suffix ] ) ) {
                    $args[ $arg ] = array( 'unit' => $d[ $name . $suffix ][0], 'size' => $d[ $name . $suffix ][1] );
                }
            }
            $this->add_responsive_control( $key . '_' . $name, $args );
        };

        $mk( 'w', __( 'Width', 'panpie' ), 'width', array( 'px', '%', 'vw' ), array(
            'px' => array( 'min' => 20, 'max' => 1200 ),
            '%'  => array( 'min' => 1, 'max' => 100 ),
            'vw' => array( 'min' => 1, 'max' => 100 ),
        ) );

        $this->add_responsive_control( $key . '_max_w', array(
            'label'      => __( 'Max Width', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px', '%' ),
            'range'      => array( 'px' => array( 'min' => 20, 'max' => 1400 ), '%' => array( 'min' => 1, 'max' => 100 ) ),
            'selectors'  => array( '{{WRAPPER}} ' . $selector => 'max-width: {{SIZE}}{{UNIT}};' ),
        ) );

        $this->add_responsive_control( $key . '_h', array(
            'label'      => __( 'Height (auto when empty)', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px', '%', 'vh' ),
            'range'      => array(
                'px' => array( 'min' => 20, 'max' => 1200 ),
                '%'  => array( 'min' => 1, 'max' => 100 ),
                'vh' => array( 'min' => 1, 'max' => 100 ),
            ),
            'selectors'  => array( '{{WRAPPER}} ' . $selector => 'height: {{SIZE}}{{UNIT}};' ),
        ) );

        $this->add_control( $key . '_fit', array(
            'label'     => __( 'Object Fit', 'panpie' ),
            'type'      => Controls_Manager::SELECT,
            'default'   => isset( $d['fit'] ) ? $d['fit'] : 'contain',
            'options'   => array(
                'contain'    => __( 'Contain', 'panpie' ),
                'cover'      => __( 'Cover', 'panpie' ),
                'fill'       => __( 'Fill', 'panpie' ),
                'scale-down' => __( 'Scale down', 'panpie' ),
            ),
            'selectors' => array( '{{WRAPPER}} ' . $selector => 'object-fit: {{VALUE}};' ),
        ) );

        $mk( 'x', __( 'Position X (from left)', 'panpie' ), 'left', array( '%', 'px' ), array(
            '%'  => array( 'min' => -50, 'max' => 150 ),
            'px' => array( 'min' => -800, 'max' => 2400 ),
        ) );

        $mk( 'y', __( 'Position Y (from top)', 'panpie' ), 'top', array( '%', 'px' ), array(
            '%'  => array( 'min' => -50, 'max' => 150 ),
            'px' => array( 'min' => -800, 'max' => 2400 ),
        ) );

        if ( $with_opacity ) {
            $this->add_control( $key . '_opacity', array(
                'label'     => __( 'Opacity', 'panpie' ),
                'type'      => Controls_Manager::SLIDER,
                'range'     => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
                'default'   => array( 'size' => isset( $d['opacity'] ) ? $d['opacity'] : 1 ),
                'selectors' => array( '{{WRAPPER}} ' . $selector => 'opacity: {{SIZE}};' ),
            ) );
        }
    }

    /**
     * Placeholder images shipped in widgets/hero-section/img/ (used until another image is chosen).
     */
    private function default_images() {
        return array(
            'pizza_img'    => 'main.webp',
            'float_1_img'  => 'container-right-top.png',
            'float_2_img'  => 'container-left-bottom.png',
            'corner_1_img' => 'left-top.png',
            'corner_2_img' => 'left-bottom.png',
        );
    }

    private function default_image_url( $id ) {
        $map = $this->default_images();
        return isset( $map[ $id ] ) ? MANOUSH_HERO_URL . 'img/' . $map[ $id ] : '';
    }

    private function image_upload( $id, $label ) {
        $this->add_control( $id . '_show', array(
            'label'        => sprintf( /* translators: %s: image name */ __( 'Show: %s', 'panpie' ), $label ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
            'separator'    => 'before',
        ) );
        $this->add_control( $id, array(
            'label'       => __( 'Image (remove it to go back to the default)', 'panpie' ),
            'type'        => Controls_Manager::MEDIA,
            'default'     => array( 'url' => $this->default_image_url( $id ) ),
            'condition'   => array( $id . '_show' => 'yes' ),
        ) );
    }

    private function render_image( $s, $id, $class, $alt = '' ) {
        if ( 'yes' !== $s[ $id . '_show' ] ) {
            return;
        }
        $setting = $s[ $id ];
        $url     = ! empty( $setting['url'] ) ? $setting['url'] : $this->default_image_url( $id );
        if ( '' === $url ) {
            return;
        }
        $attrs = array( 'class' => $class, 'loading' => 'lazy', 'alt' => $alt );
        if ( '' === $alt ) {
            $attrs['aria-hidden'] = 'true';
        }
        if ( ! empty( $setting['url'] ) && ! empty( $setting['id'] ) ) {
            echo wp_get_attachment_image( (int) $setting['id'], 'full', false, $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        } else {
            echo '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( '' === $alt ? ' aria-hidden="true"' : '' ) . ' loading="lazy">';
        }
    }

    /* ------------------------------------------------------------------
     * Controls
     * ---------------------------------------------------------------- */

    protected function register_controls() {

        /* ================= CONTENT ================= */

        $this->start_controls_section( 'section_content', array( 'label' => __( 'Content', 'panpie' ) ) );

        $this->add_control( 'ribbon_text', array(
            'label'   => __( 'Ribbon Text', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Welcome To Manoush & Co.', 'panpie' ),
        ) );

        $this->add_control( 'heading', array(
            'label'       => __( 'Heading', 'panpie' ),
            'type'        => Controls_Manager::TEXTAREA,
            'default'     => "Where Manoush\nIs Made Differently",
            'description' => __( 'A new line starts a new line in the heading.', 'panpie' ),
        ) );

        $this->add_control( 'heading_tag', array(
            'label'   => __( 'Heading Tag', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'h1',
            'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'div' => 'div' ),
        ) );

        $this->add_control( 'subheading', array(
            'label'   => __( 'Subheading', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'default' => __( 'A Lebanese favourite, made for the way we like to eat', 'panpie' ),
        ) );

        $repeater = new Repeater();
        $repeater->add_control( 'text', array(
            'label'   => __( 'Text', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'List item', 'panpie' ),
        ) );
        $repeater->add_control( 'icon', array(
            'label'   => __( 'Icon', 'panpie' ),
            'type'    => Controls_Manager::ICONS,
            'default' => array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ),
        ) );

        $this->add_control( 'items', array(
            'label'       => __( 'Icon List', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'default'     => array(
                array( 'text' => __( 'Made Fresh to Order', 'panpie' ) ),
                array( 'text' => __( 'Great for Any Time of Day', 'panpie' ) ),
                array( 'text' => __( 'Dine In or Order Online', 'panpie' ) ),
            ),
            'title_field' => '{{{ text }}}',
        ) );

        $this->add_control( 'btn_text', array(
            'label'     => __( 'Button Text', 'panpie' ),
            'type'      => Controls_Manager::TEXT,
            'default'   => __( 'Order Now', 'panpie' ),
            'separator' => 'before',
        ) );

        $this->add_control( 'btn_link', array(
            'label'   => __( 'Button Link', 'panpie' ),
            'type'    => Controls_Manager::URL,
            'default' => array( 'url' => '#' ),
        ) );

        $this->add_control( 'btn_icon', array(
            'label'   => __( 'Button Icon', 'panpie' ),
            'type'    => Controls_Manager::ICONS,
            'default' => array( 'value' => 'fas fa-shopping-cart', 'library' => 'fa-solid' ),
        ) );

        $this->end_controls_section();

        /* ================= IMAGES ================= */

        $this->start_controls_section( 'section_images', array( 'label' => __( 'Images', 'panpie' ) ) );

        $this->image_upload( 'pizza_img', __( 'Main Pizza Image', 'panpie' ) );
        $this->add_control( 'pizza_alt', array(
            'label'   => __( 'Pizza Image Alt Text', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => '',
        ) );
        $this->image_upload( 'float_1_img', __( 'Floating Image 1 (top-right, e.g. tomatoes)', 'panpie' ) );
        $this->image_upload( 'float_2_img', __( 'Floating Image 2 (bottom-left, e.g. basil)', 'panpie' ) );
        $this->image_upload( 'corner_1_img', __( 'Corner Image 1 (top-left, e.g. mushroom)', 'panpie' ) );
        $this->image_upload( 'corner_2_img', __( 'Corner Image 2 (bottom-left, e.g. chili)', 'panpie' ) );

        $this->end_controls_section();

        /* ================= STYLE: MAIN SECTION ================= */

        $this->start_controls_section( 'style_section', array(
            'label' => __( 'Main Section', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_control( 'bleed', array(
            'label'        => __( 'Full browser width', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
            'description'  => __( 'Stretches the hero to the full width even inside a boxed Elementor section.', 'panpie' ),
        ) );

        $this->add_control( 'default_bg', array(
            'label'        => __( 'Use the default background image', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
            'description'  => __( 'The placeholder background (img/full-width-bg.png). Turn it off to use only the colour, gradient or image chosen below.', 'panpie' ),
        ) );

        $this->add_group_control( Group_Control_Background::get_type(), array(
            'name'           => 'section_bg',
            'types'          => array( 'classic', 'gradient' ),
            'selector'       => '{{WRAPPER}} .mhs',
            'fields_options' => array(
                'background' => array( 'default' => 'classic' ),
                'color'      => array( 'default' => '#fdfcf9' ),
            ),
        ) );

        $this->add_responsive_control( 'section_padding', array(
            'label'              => __( 'Padding (top / bottom)', 'panpie' ),
            'type'               => Controls_Manager::DIMENSIONS,
            'size_units'         => array( 'px', 'vh' ),
            'allowed_dimensions' => array( 'top', 'bottom' ),
            // Defaults live in css/hero-section.css (they differ above / at-and-below 1200px).
            'selectors'          => array(
                '{{WRAPPER}} .mhs' => 'padding-top: {{TOP}}{{UNIT}}; padding-bottom: {{BOTTOM}}{{UNIT}};',
            ),
        ) );

        $this->end_controls_section();

        /* ================= STYLE: CORNER INGREDIENTS ================= */

        $this->start_controls_section( 'style_corners', array(
            'label' => __( 'Corner Ingredients', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_control( 'c1_heading', array(
            'label' => __( 'Corner Image 1 (top-left)', 'panpie' ),
            'type'  => Controls_Manager::HEADING,
        ) );
        $this->image_style_controls( 'corner_1', '.mhs__corner--1', array(
            // Desktop defaults live in css/hero-section.css (they differ above / below 1440px).
            'w_t' => array( 'px', 110 ), 'w_m' => array( 'px', 76 ),
            'x_m' => array( '%', 2 ), 'y_m' => array( '%', 3 ),
        ) );

        $this->add_control( 'c2_heading', array(
            'label'     => __( 'Corner Image 2 (bottom-left)', 'panpie' ),
            'type'      => Controls_Manager::HEADING,
            'separator' => 'before',
        ) );
        $this->image_style_controls( 'corner_2', '.mhs__corner--2', array(
            'w_t' => array( 'px', 190 ), 'w_m' => array( 'px', 130 ),
            'x_m' => array( '%', 2 ), 'y_m' => array( '%', 90 ),
        ) );

        $this->end_controls_section();

        /* ================= STYLE: INNER CONTAINER ================= */

        $this->start_controls_section( 'style_inner', array(
            'label' => __( 'Inner Container', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_responsive_control( 'inner_max', array(
            'label'      => __( 'Max Width', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px', '%' ),
            'range'      => array( 'px' => array( 'min' => 320, 'max' => 1800 ), '%' => array( 'min' => 30, 'max' => 100 ) ),
            'default'    => array( 'unit' => 'px', 'size' => 1170 ),
            'selectors'  => array( '{{WRAPPER}} .mhs__inner' => 'max-width: {{SIZE}}{{UNIT}};' ),
        ) );

        $this->add_responsive_control( 'inner_padding', array(
            'label'      => __( 'Padding', 'panpie' ),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', '%' ),
            // Default (0, or 0 10px at 1201px and below) lives in css/hero-section.css.
            'selectors'  => array(
                '{{WRAPPER}} .mhs__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ),
        ) );

        $this->add_responsive_control( 'left_col', array(
            'label'          => __( 'Left Column Width (%)', 'panpie' ),
            'type'           => Controls_Manager::SLIDER,
            'size_units'     => array( '%' ),
            'range'          => array( '%' => array( 'min' => 25, 'max' => 100 ) ),
            'default'        => array( 'unit' => '%', 'size' => 52 ),
            'mobile_default' => array( 'unit' => '%', 'size' => 100 ),
            'description'    => __( '52 = about 52/48, 60 = 60/40. 100 stacks the right column below (this happens automatically below 768px).', 'panpie' ),
            'selectors'      => array( '{{WRAPPER}} .mhs__content' => 'width: {{SIZE}}{{UNIT}};' ),
        ) );

        $this->add_responsive_control( 'col_gap', array(
            'label'          => __( 'Gap Between Columns', 'panpie' ),
            'type'           => Controls_Manager::SLIDER,
            'size_units'     => array( 'px' ),
            'range'          => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
            'default'        => array( 'unit' => 'px', 'size' => 24 ),
            'selectors'      => array( '{{WRAPPER}} .mhs__inner' => 'gap: {{SIZE}}{{UNIT}};' ),
        ) );

        $this->end_controls_section();

        /* ================= STYLE: RIGHT COLUMN ================= */

        $this->start_controls_section( 'style_visual', array(
            'label' => __( 'Right Column (Visuals)', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_control( 'pz_heading', array(
            'label' => __( 'Main Pizza', 'panpie' ),
            'type'  => Controls_Manager::HEADING,
        ) );

        $this->add_responsive_control( 'pizza_w', array(
            'label'      => __( 'Width', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( '%', 'px' ),
            'range'      => array( '%' => array( 'min' => 10, 'max' => 150 ), 'px' => array( 'min' => 100, 'max' => 1200 ) ),
            'default'    => array( 'unit' => '%', 'size' => 100 ),
            'selectors'  => array( '{{WRAPPER}} .mhs__pizza' => 'width: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'pizza_max_w', array(
            'label'      => __( 'Max Width', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px', '%' ),
            'range'      => array( 'px' => array( 'min' => 100, 'max' => 1400 ), '%' => array( 'min' => 10, 'max' => 100 ) ),
            // Default (620px, 480px at 1201px and below) lives in css/hero-section.css.
            'selectors'  => array( '{{WRAPPER}} .mhs__pizza' => 'max-width: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'pizza_h', array(
            'label'      => __( 'Height (auto when empty)', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px', 'vh' ),
            'range'      => array( 'px' => array( 'min' => 100, 'max' => 1200 ), 'vh' => array( 'min' => 10, 'max' => 100 ) ),
            'selectors'  => array( '{{WRAPPER}} .mhs__pizza' => 'height: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_control( 'pizza_fit', array(
            'label'     => __( 'Object Fit', 'panpie' ),
            'type'      => Controls_Manager::SELECT,
            'default'   => 'contain',
            'options'   => array(
                'contain'    => 'Contain',
                'cover'      => 'Cover',
                'fill'       => 'Fill',
                'scale-down' => 'Scale down',
            ),
            'selectors' => array( '{{WRAPPER}} .mhs__pizza' => 'object-fit: {{VALUE}};' ),
        ) );

        $this->add_control( 'f1_heading', array(
            'label'     => __( 'Floating Image 1 (top-right)', 'panpie' ),
            'type'      => Controls_Manager::HEADING,
            'separator' => 'before',
        ) );
        $this->image_style_controls( 'float_1', '.mhs__float--1', array(
            // Desktop defaults live in css/hero-section.css (they differ above / below 1440px).
            'w_m' => array( '%', 36 ), 'x_m' => array( '%', 64 ),
        ) );

        $this->add_control( 'f2_heading', array(
            'label'     => __( 'Floating Image 2 (bottom-left)', 'panpie' ),
            'type'      => Controls_Manager::HEADING,
            'separator' => 'before',
        ) );
        $this->image_style_controls( 'float_2', '.mhs__float--2', array(
            'w_m' => array( '%', 30 ), 'x_m' => array( '%', -4 ),
        ) );

        $this->end_controls_section();

        /* ================= STYLE: LEFT COLUMN ================= */

        // Ribbon.
        $this->start_controls_section( 'style_ribbon', array(
            'label' => __( 'Label / Ribbon', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );
        $this->add_control( 'ribbon_bg', array(
            'label'     => __( 'Background', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__ribbon' => 'background-color: {{VALUE}};' ),
        ) );
        $this->add_control( 'ribbon_color', array(
            'label'     => __( 'Text Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__ribbon' => 'color: {{VALUE}};' ),
        ) );
        $this->add_responsive_control( 'ribbon_padding', array(
            'label'      => __( 'Padding', 'panpie' ),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', 'em' ),
            'selectors'  => array(
                '{{WRAPPER}} .mhs__ribbon' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ),
        ) );
        $this->add_group_control( Group_Control_Typography::get_type(), array(
            'name'     => 'ribbon_typo',
            'selector' => '{{WRAPPER}} .mhs__ribbon',
        ) );
        $this->end_controls_section();

        // Heading + subheading.
        $this->start_controls_section( 'style_heading', array(
            'label' => __( 'Heading & Subheading', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );
        $this->add_control( 'heading_color', array(
            'label'     => __( 'Heading Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__heading' => 'color: {{VALUE}};' ),
        ) );
        $this->add_group_control( Group_Control_Typography::get_type(), array(
            'name'     => 'heading_typo',
            'selector' => '{{WRAPPER}} .mhs__heading',
        ) );
        $this->add_control( 'sub_color', array(
            'label'     => __( 'Subheading Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'separator' => 'before',
            'selectors' => array( '{{WRAPPER}} .mhs__sub' => 'color: {{VALUE}};' ),
        ) );
        $this->add_group_control( Group_Control_Typography::get_type(), array(
            'name'     => 'sub_typo',
            'selector' => '{{WRAPPER}} .mhs__sub',
        ) );
        $this->end_controls_section();

        // Icon list.
        $this->start_controls_section( 'style_list', array(
            'label' => __( 'Icon List', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );
        $this->add_control( 'tick_bg', array(
            'label'     => __( 'Icon Circle Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__tick' => 'background-color: {{VALUE}};' ),
        ) );
        $this->add_control( 'tick_color', array(
            'label'     => __( 'Icon Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__tick' => 'color: {{VALUE}};' ),
        ) );
        $this->add_responsive_control( 'tick_size', array(
            'label'      => __( 'Circle Size', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px' ),
            'range'      => array( 'px' => array( 'min' => 12, 'max' => 60 ) ),
            'selectors'  => array( '{{WRAPPER}} .mhs__tick' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'tick_icon_size', array(
            'label'      => __( 'Icon Size', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px' ),
            'range'      => array( 'px' => array( 'min' => 6, 'max' => 40 ) ),
            'selectors'  => array( '{{WRAPPER}} .mhs__tick' => 'font-size: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'list_gap', array(
            'label'      => __( 'Space Between Items', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px' ),
            'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
            'selectors'  => array( '{{WRAPPER}} .mhs__list' => 'gap: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_control( 'list_color', array(
            'label'     => __( 'Text Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'separator' => 'before',
            'selectors' => array( '{{WRAPPER}} .mhs__list-text' => 'color: {{VALUE}};' ),
        ) );
        $this->add_group_control( Group_Control_Typography::get_type(), array(
            'name'     => 'list_typo',
            'selector' => '{{WRAPPER}} .mhs__list-text',
        ) );
        $this->end_controls_section();

        // Button.
        $this->start_controls_section( 'style_button', array(
            'label' => __( 'Button', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );
        $this->add_control( 'btn_bg', array(
            'label'     => __( 'Background', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__btn' => 'background-color: {{VALUE}};' ),
        ) );
        $this->add_control( 'btn_bg_hover', array(
            'label'     => __( 'Background (hover)', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array( '{{WRAPPER}} .mhs__btn:hover, {{WRAPPER}} .mhs__btn:focus' => 'background-color: {{VALUE}};' ),
        ) );
        $this->add_control( 'btn_color', array(
            'label'     => __( 'Text / Icon Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array(
                '{{WRAPPER}} .mhs__btn, {{WRAPPER}} .mhs__btn:hover, {{WRAPPER}} .mhs__btn:focus' => 'color: {{VALUE}};',
            ),
        ) );
        $this->add_responsive_control( 'btn_radius', array(
            'label'      => __( 'Border Radius', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px', '%' ),
            'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ), '%' => array( 'min' => 0, 'max' => 50 ) ),
            'selectors'  => array( '{{WRAPPER}} .mhs__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( 'btn_padding', array(
            'label'      => __( 'Padding', 'panpie' ),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', 'em' ),
            'selectors'  => array(
                '{{WRAPPER}} .mhs__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ),
        ) );
        $this->add_group_control( Group_Control_Typography::get_type(), array(
            'name'     => 'btn_typo',
            'selector' => '{{WRAPPER}} .mhs__btn',
        ) );
        $this->end_controls_section();

        /* ================= STYLE: ANIMATION ================= */

        $this->start_controls_section( 'style_animation', array(
            'label' => __( 'Entrance Animation', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_control( 'animate', array(
            'label'        => __( 'Animate on scroll', 'panpie' ),
            'type'         => Controls_Manager::SWITCHER,
            'default'      => 'yes',
            'return_value' => 'yes',
            'description'  => __( 'Elements appear one by one when the section comes into view. Once shown it stays still; scrolling away and coming back plays it again.', 'panpie' ),
        ) );

        $this->add_control( 'anim_duration', array(
            'label'      => __( 'Duration of each element (ms)', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px' ),
            'range'      => array( 'px' => array( 'min' => 200, 'max' => 2000, 'step' => 50 ) ),
            'default'    => array( 'unit' => 'px', 'size' => 700 ),
            'condition'  => array( 'animate' => 'yes' ),
            'selectors'  => array( '{{WRAPPER}} .mhs' => '--mhs-dur: {{SIZE}}ms;' ),
        ) );

        $this->add_control( 'anim_step', array(
            'label'      => __( 'Delay between elements (ms)', 'panpie' ),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => array( 'px' ),
            'range'      => array( 'px' => array( 'min' => 0, 'max' => 800, 'step' => 20 ) ),
            'default'    => array( 'unit' => 'px', 'size' => 140 ),
            'condition'  => array( 'animate' => 'yes' ),
            'selectors'  => array( '{{WRAPPER}} .mhs' => '--mhs-step: {{SIZE}}ms;' ),
        ) );

        $this->end_controls_section();
    }

    /* ------------------------------------------------------------------
     * Render
     * ---------------------------------------------------------------- */

    protected function render() {
        $s = $this->get_settings_for_display();

        $tag = in_array( $s['heading_tag'], array( 'h1', 'h2', 'h3', 'div' ), true ) ? $s['heading_tag'] : 'h1';

        $this->add_render_attribute( 'wrap', 'class', 'mhs' );
        if ( 'yes' === $s['animate'] ) {
            $this->add_render_attribute( 'wrap', 'class', 'mhs--anim' );
        }
        if ( 'yes' === $s['default_bg'] ) {
            $this->add_render_attribute( 'wrap', 'class', 'mhs--default-bg' );
        }
        if ( 'yes' === $s['bleed'] ) {
            $this->add_render_attribute( 'wrap', 'class', 'mhs--bleed' );
        }

        $has_btn = ! empty( $s['btn_text'] );
        if ( $has_btn ) {
            $this->add_link_attributes( 'btn', $s['btn_link'] );
            $this->add_render_attribute( 'btn', 'class', 'mhs__btn' );
        }
        ?>
        <section <?php $this->print_render_attribute_string( 'wrap' ); ?>>

            <?php
            $this->render_image( $s, 'corner_1_img', 'mhs__corner mhs__corner--1' );
            $this->render_image( $s, 'corner_2_img', 'mhs__corner mhs__corner--2' );
            ?>

            <div class="mhs__inner">

                <div class="mhs__content">
                    <?php if ( ! empty( $s['ribbon_text'] ) ) : ?>
                        <span class="mhs__ribbon"><?php echo esc_html( $s['ribbon_text'] ); ?></span>
                    <?php endif; ?>

                    <?php if ( ! empty( $s['heading'] ) ) : ?>
                        <<?php echo esc_attr( $tag ); ?> class="mhs__heading"><?php echo nl2br( esc_html( $s['heading'] ) ); ?></<?php echo esc_attr( $tag ); ?>>
                    <?php endif; ?>

                    <?php if ( ! empty( $s['subheading'] ) ) : ?>
                        <p class="mhs__sub"><?php echo esc_html( $s['subheading'] ); ?></p>
                    <?php endif; ?>

                    <?php if ( ! empty( $s['items'] ) ) : ?>
                        <ul class="mhs__list">
                            <?php foreach ( $s['items'] as $item ) : ?>
                                <li class="mhs__list-item">
                                    <span class="mhs__tick"><?php Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
                                    <span class="mhs__list-text"><?php echo esc_html( $item['text'] ); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ( $has_btn ) : ?>
                        <a <?php $this->print_render_attribute_string( 'btn' ); ?>>
                            <?php if ( ! empty( $s['btn_icon']['value'] ) ) : ?>
                                <span class="mhs__btn-icon"><?php Icons_Manager::render_icon( $s['btn_icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
                            <?php endif; ?>
                            <span class="mhs__btn-text"><?php echo esc_html( $s['btn_text'] ); ?></span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="mhs__visual">
                    <?php
                    $this->render_image( $s, 'float_1_img', 'mhs__float mhs__float--1' );
                    $this->render_image( $s, 'float_2_img', 'mhs__float mhs__float--2' );
                    $this->render_image( $s, 'pizza_img', 'mhs__pizza', $s['pizza_alt'] );
                    ?>
                </div>

            </div>
        </section>
        <?php
    }
}
