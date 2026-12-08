<?php
/**
 * Shared base for all Manoush & Co section widgets.
 *
 * Holds the pieces every section repeats: tagline / title / description
 * heading, button groups, responsive grid columns and section background.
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

abstract class Manoush_Widget_Base extends Widget_Base {

    public function get_categories() {
        return array( 'manoush' );
    }

    public function get_style_depends() {
        return array( 'manoush-widgets' );
    }

    public function get_keywords() {
        return array( 'manoush', 'catering', 'section' );
    }

    /**
     * Unique id for aria-labelledby.
     */
    protected function heading_id() {
        return 'manoush-h-' . $this->get_id();
    }

    /* ------------------------------------------------------------------
     * Heading: tagline + title + optional description
     * ------------------------------------------------------------------ */

    /**
     * @param array $defaults tag, title, title_tag, description (omit key to skip the control).
     */
    protected function add_heading_controls( array $defaults ) {
        $this->add_control( 'tag_text', array(
            'label'       => __( 'Tagline', 'panpie' ),
            'type'        => Controls_Manager::TEXT,
            'default'     => isset( $defaults['tag'] ) ? $defaults['tag'] : '',
            'label_block' => true,
            'dynamic'     => array( 'active' => true ),
        ) );

        $this->add_control( 'title', array(
            'label'   => __( 'Title', 'panpie' ),
            'type'    => Controls_Manager::TEXTAREA,
            'rows'    => 2,
            'default' => isset( $defaults['title'] ) ? $defaults['title'] : '',
            'dynamic' => array( 'active' => true ),
        ) );

        $this->add_control( 'title_tag', array(
            'label'   => __( 'Title HTML Tag', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => isset( $defaults['title_tag'] ) ? $defaults['title_tag'] : 'h2',
            'options' => array(
                'h1'  => 'H1',
                'h2'  => 'H2',
                'h3'  => 'H3',
                'h4'  => 'H4',
                'div' => 'div',
            ),
        ) );

        if ( array_key_exists( 'description', $defaults ) ) {
            $this->add_control( 'description', array(
                'label'   => __( 'Description', 'panpie' ),
                'type'    => Controls_Manager::TEXTAREA,
                'rows'    => 3,
                'default' => $defaults['description'],
                'dynamic' => array( 'active' => true ),
            ) );
        }
    }

    protected function render_heading( array $s, $with_description = true ) {
        if ( ! empty( $s['tag_text'] ) ) {
            echo '<span class="manoush-tag">' . esc_html( $s['tag_text'] ) . '</span>';
        }

        if ( ! empty( $s['title'] ) ) {
            $tag = Utils::validate_html_tag( $s['title_tag'] );
            $this->add_render_attribute( 'title', array(
                'class' => 'manoush-title',
                'id'    => $this->heading_id(),
            ) );
            $this->add_inline_editing_attributes( 'title', 'none' );
            printf(
                '<%1$s %2$s>%3$s</%1$s>',
                $tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- validated tag.
                $this->get_render_attribute_string( 'title' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                wp_kses_post( $s['title'] )
            );
        }

        if ( $with_description && ! empty( $s['description'] ) ) {
            $this->add_render_attribute( 'description', 'class', 'manoush-lead' );
            $this->add_inline_editing_attributes( 'description', 'none' );
            echo '<p ' . $this->get_render_attribute_string( 'description' ) . '>' . wp_kses_post( $s['description'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    /* ------------------------------------------------------------------
     * Buttons (repeater)
     * ------------------------------------------------------------------ */

    protected function button_styles() {
        return array(
            'cream'   => __( 'Cream', 'panpie' ),
            'olive'   => __( 'Olive', 'panpie' ),
            'ghost'   => __( 'Ghost (white outline)', 'panpie' ),
            'outline' => __( 'Outline (olive)', 'panpie' ),
        );
    }

    /**
     * @param string $name     Control name.
     * @param array  $defaults List of [ text, url, style ].
     */
    protected function add_buttons_control( $name, array $defaults ) {
        $repeater = new Repeater();

        $repeater->add_control( 'text', array(
            'label'   => __( 'Text', 'panpie' ),
            'type'    => Controls_Manager::TEXT,
            'default' => __( 'Button', 'panpie' ),
            'dynamic' => array( 'active' => true ),
        ) );

        $repeater->add_control( 'link', array(
            'label'   => __( 'Link', 'panpie' ),
            'type'    => Controls_Manager::URL,
            'default' => array( 'url' => '#' ),
            'dynamic' => array( 'active' => true ),
        ) );

        $repeater->add_control( 'style', array(
            'label'   => __( 'Style', 'panpie' ),
            'type'    => Controls_Manager::SELECT,
            'default' => 'olive',
            'options' => $this->button_styles(),
        ) );

        $items = array();
        foreach ( $defaults as $d ) {
            $items[] = array(
                'text'  => $d[0],
                'link'  => array( 'url' => $d[1] ),
                'style' => $d[2],
            );
        }

        $this->add_control( $name, array(
            'label'       => __( 'Buttons', 'panpie' ),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'default'     => $items,
            'title_field' => '{{{ text }}}',
        ) );
    }

    protected function render_buttons( $buttons, $extra_class = '' ) {
        if ( empty( $buttons ) ) {
            return;
        }

        echo '<div class="manoush-btns ' . esc_attr( $extra_class ) . '">';
        foreach ( $buttons as $i => $btn ) {
            if ( empty( $btn['text'] ) ) {
                continue;
            }
            $key   = 'btn_' . $i . '_' . ( isset( $btn['_id'] ) ? $btn['_id'] : '' );
            $style = isset( $btn['style'] ) ? $btn['style'] : 'olive';

            $this->add_render_attribute( $key, 'class', array( 'manoush-btn', 'manoush-btn--' . $style ) );
            if ( ! empty( $btn['link']['url'] ) ) {
                $this->add_link_attributes( $key, $btn['link'] );
            }
            echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $btn['text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</div>';
    }

    /* ------------------------------------------------------------------
     * Responsive grid columns
     * ------------------------------------------------------------------ */

    protected function add_columns_control( $selector, $desktop, $tablet, $mobile ) {
        $this->add_responsive_control( 'columns', array(
            'label'           => __( 'Columns', 'panpie' ),
            'type'            => Controls_Manager::SELECT,
            'options'         => array(
                '1' => '1',
                '2' => '2',
                '3' => '3',
                '4' => '4',
                '5' => '5',
                '6' => '6',
            ),
            'default'         => (string) $desktop,
            'tablet_default'  => (string) $tablet,
            'mobile_default'  => (string) $mobile,
            'selectors'       => array(
                '{{WRAPPER}} ' . $selector => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
            ),
        ) );
    }

    /* ------------------------------------------------------------------
     * Style tab: section background + padding
     * ------------------------------------------------------------------ */

    protected function add_section_style_controls() {
        $this->start_controls_section( 'section_style_box', array(
            'label' => __( 'Section', 'panpie' ),
            'tab'   => Controls_Manager::TAB_STYLE,
        ) );

        $this->add_control( 'section_bg', array(
            'label'     => __( 'Background Color', 'panpie' ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => array(
                '{{WRAPPER}} .manoush-w' => 'background-color: {{VALUE}};',
            ),
        ) );

        $this->add_responsive_control( 'section_padding', array(
            'label'      => __( 'Padding', 'panpie' ),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => array( 'px', 'em', '%' ),
            'selectors'  => array(
                '{{WRAPPER}} .manoush-w' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ),
        ) );

        $this->end_controls_section();
    }

    /**
     * Elementor editor check (for "nothing to show" notices).
     */
    protected function is_editor() {
        return class_exists( '\Elementor\Plugin' )
            && \Elementor\Plugin::$instance->editor
            && \Elementor\Plugin::$instance->editor->is_edit_mode();
    }
}
