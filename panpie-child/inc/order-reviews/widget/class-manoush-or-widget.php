<?php
/**
 * Widget: Approved Order Reviews (cards grid or slider).
 *
 * Shows reviews that customers left on their orders and an admin approved. Pending and
 * rejected reviews never reach this widget: the data comes from Manoush_OR_Review::approved().
 *
 * Tabs:
 *   Content: which reviews, what each card shows
 *   Style:   cards, text, stars, Catering tag, arrows, dots, spacing
 * Icons (star, arrows) use Elementor's icon picker. Left empty, built-in icons are used.
 *
 * @package panpie-child
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;

class Manoush_OR_Widget extends Widget_Base {

	public function get_name() {
		return 'manoush-order-reviews';
	}

	public function get_title() {
		return __( 'Approved Order Reviews', 'panpie' );
	}

	public function get_icon() {
		return 'eicon-testimonial-carousel';
	}

	public function get_categories() {
		return array( 'manoush' );
	}

	public function get_keywords() {
		return array( 'review', 'order', 'testimonial', 'rating', 'slider', 'manoush' );
	}

	public function get_style_depends() {
		return array( 'manoush-review-cards', 'manoush-order-reviews-widget' );
	}

	public function get_script_depends() {
		return array( 'manoush-review-cards' );
	}

	/* ===================================================================== */
	/* Controls                                                              */
	/* ===================================================================== */

	protected function register_controls() {
		$this->heading_controls();
		$this->content_controls();
		$this->layout_controls();
		$this->slider_controls();
		$this->icon_controls();
		$this->shortcode_note();
		$this->style_heading();
		$this->style_cards();
		$this->style_text();
		$this->style_stars();
		$this->style_tag();
		$this->style_arrows();
		$this->style_dots();
	}

	/* ------------------------------ Content ------------------------------ */

	private function content_controls() {
		$this->start_controls_section( 'section_reviews', array(
			'label' => __( 'Reviews', 'panpie' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'only_approved_note', array(
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => esc_html__( 'Only reviews approved under WooCommerce > Order Reviews are shown. Need these reviews somewhere that is not built with Elementor? See "Use anywhere (shortcode)" at the bottom of this tab.', 'panpie' ),
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
		) );

		$this->add_control( 'limit', array(
			'label'   => __( 'Number of reviews', 'panpie' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 50,
			'step'    => 1,
			'default' => 12,
		) );

		$this->add_control( 'type', array(
			'label'   => __( 'Show reviews from', 'panpie' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'all',
			'options' => array(
				'all'      => __( 'All orders', 'panpie' ),
				'normal'   => __( 'Normal orders only', 'panpie' ),
				'catering' => __( 'Catering orders only', 'panpie' ),
			),
		) );

		$this->add_control( 'min_rating', array(
			'label'   => __( 'Minimum rating', 'panpie' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '1',
			'options' => array(
				'1' => __( 'Any rating', 'panpie' ),
				'3' => __( '3 stars and up', 'panpie' ),
				'4' => __( '4 stars and up', 'panpie' ),
				'5' => __( '5 stars only', 'panpie' ),
			),
		) );

		$this->add_control( 'orderby', array(
			'label'   => __( 'Order by', 'panpie' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => array(
				'date'   => __( 'Newest first', 'panpie' ),
				'rating' => __( 'Highest rated first', 'panpie' ),
			),
		) );

		$this->add_control( 'heading_show', array(
			'label'     => __( 'On each card', 'panpie' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		) );

		$this->add_control( 'show_stars', array(
			'label'        => __( 'Star rating', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'show_tag', array(
			'label'        => __( '"Catering" tag (top-right pill)', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->add_control( 'tag_text', array(
			'label'     => __( 'Tag text', 'panpie' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Catering', 'panpie' ),
			'condition' => array( 'show_tag' => 'yes' ),
		) );

		$this->add_control( 'show_verified', array(
			'label'        => __( '"Verified order" label', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'verified_text', array(
			'label'     => __( 'Label text', 'panpie' ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Verified order', 'panpie' ),
			'condition' => array( 'show_verified' => 'yes' ),
		) );

		$this->add_control( 'show_date', array(
			'label'        => __( 'Date', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'empty_text', array(
			'label'       => __( 'Message when there are no reviews', 'panpie' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => __( 'Leave empty to show nothing', 'panpie' ),
			'description' => __( 'Shown to visitors. The editor always shows a hint.', 'panpie' ),
			'separator'   => 'before',
		) );

		$this->end_controls_section();
	}

	/* ------------------------------ Layout ------------------------------- */

	private function layout_controls() {
		$this->start_controls_section( 'section_layout', array(
			'label' => __( 'Layout', 'panpie' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'layout', array(
			'label'   => __( 'Display as', 'panpie' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'slider',
			'options' => array(
				'slider' => __( 'Slider', 'panpie' ),
				'grid'   => __( 'Cards (grid)', 'panpie' ),
			),
		) );

		$this->add_responsive_control( 'columns', array(
			'label'          => __( 'Cards per row', 'panpie' ),
			'type'           => Controls_Manager::SELECT,
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options'        => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5' ),
			'selectors'      => array(
				'{{WRAPPER}} .mrc' => '--mrc-cols: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'gap', array(
			'label'      => __( 'Space between cards', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'size' => 24, 'unit' => 'px' ),
			'tablet_default' => array( 'size' => 20, 'unit' => 'px' ),
			'mobile_default' => array( 'size' => 16, 'unit' => 'px' ),
			'selectors'  => array(
				'{{WRAPPER}} .mrc' => '--mrc-gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'align', array(
			'label'     => __( 'Alignment', 'panpie' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'left'   => array( 'title' => __( 'Left', 'panpie' ), 'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'panpie' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'panpie' ), 'icon' => 'eicon-text-align-right' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .mrc .mrc__card'  => 'text-align: {{VALUE}};',
				'{{WRAPPER}} .mrc .mrc__stars' => 'justify-content: {{VALUE}};',
				'{{WRAPPER}} .mrc .mrc__head'  => 'justify-content: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/* ------------------------------ Slider ------------------------------- */

	private function slider_controls() {
		$this->start_controls_section( 'section_slider', array(
			'label'     => __( 'Slider settings', 'panpie' ),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array( 'layout' => 'slider' ),
		) );

		$this->add_control( 'autoplay', array(
			'label'        => __( 'Autoplay', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'autoplay_speed', array(
			'label'      => __( 'Time on each slide (ms)', 'panpie' ),
			'type'       => Controls_Manager::NUMBER,
			'min'        => 1000,
			'max'        => 20000,
			'step'       => 500,
			'default'    => 5000,
			'condition'  => array( 'autoplay' => 'yes' ),
		) );

		$this->add_control( 'pause_on_hover', array(
			'label'        => __( 'Pause on hover', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'condition'    => array( 'autoplay' => 'yes' ),
		) );

		$this->add_control( 'loop', array(
			'label'        => __( 'Loop arrows', 'panpie' ),
			'description'  => __( 'The arrows go from the last review back to the first, and the other way round. Autoplay always restarts from the first.', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		) );

		$this->add_control( 'arrows', array(
			'label'        => __( 'Arrows', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'separator'    => 'before',
		) );

		$this->add_control( 'dots', array(
			'label'        => __( 'Dots', 'panpie' ),
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );

		$this->end_controls_section();
	}

	/* ------------------------------- Icons -------------------------------- */

	private function icon_controls() {
		$this->start_controls_section( 'section_icons', array(
			'label' => __( 'Icons', 'panpie' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'star_icon', array(
			'label'       => __( 'Rating icon', 'panpie' ),
			'description' => __( 'Used for every star. Leave empty for the built-in star.', 'panpie' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'label_block' => false,
			'default'     => array( 'value' => '', 'library' => '' ),
		) );

		$this->add_control( 'arrow_prev_icon', array(
			'label'       => __( 'Previous arrow icon', 'panpie' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'label_block' => false,
			'default'     => array( 'value' => '', 'library' => '' ),
			'condition'   => array( 'layout' => 'slider', 'arrows' => 'yes' ),
		) );

		$this->add_control( 'arrow_next_icon', array(
			'label'       => __( 'Next arrow icon', 'panpie' ),
			'type'        => Controls_Manager::ICONS,
			'skin'        => 'inline',
			'label_block' => false,
			'default'     => array( 'value' => '', 'library' => '' ),
			'condition'   => array( 'layout' => 'slider', 'arrows' => 'yes' ),
		) );

		$this->end_controls_section();
	}

	/* ----------------------------- Style: cards --------------------------- */

	private function style_cards() {
		$this->start_controls_section( 'style_card', array(
			'label' => __( 'Cards', 'panpie' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'card_bg', array(
			'label'     => __( 'Background', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__card' => 'background-color: {{VALUE}};' ),
		) );

		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name'     => 'card_border',
			'selector' => '{{WRAPPER}} .mrc .mrc__card',
		) );

		$this->add_responsive_control( 'card_radius', array(
			'label'      => __( 'Corner radius', 'panpie' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'card_padding', array(
			'label'      => __( 'Padding', 'panpie' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em', '%' ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .mrc .mrc__card',
		) );

		$this->end_controls_section();
	}

	/* ----------------------------- Style: text ---------------------------- */

	private function style_text() {
		$this->start_controls_section( 'style_text', array(
			'label' => __( 'Text', 'panpie' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'heading_name', array(
			'label' => __( 'Customer name', 'panpie' ),
			'type'  => Controls_Manager::HEADING,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'name_typo',
			'selector' => '{{WRAPPER}} .mrc .mrc__name',
		) );

		$this->add_control( 'name_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__name' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'heading_meta', array(
			'label'     => __( 'Verified label and date', 'panpie' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'meta_typo',
			'selector' => '{{WRAPPER}} .mrc .mrc__meta',
		) );

		$this->add_control( 'meta_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__meta' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'heading_text', array(
			'label'     => __( 'Review text', 'panpie' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'text_typo',
			'selector' => '{{WRAPPER}} .mrc .mrc__text',
		) );

		$this->add_control( 'text_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__text' => 'color: {{VALUE}};' ),
		) );

		$this->end_controls_section();
	}

	/* ----------------------------- Style: stars --------------------------- */

	private function style_stars() {
		$this->start_controls_section( 'style_stars', array(
			'label'     => __( 'Stars', 'panpie' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_stars' => 'yes' ),
		) );

		$this->add_responsive_control( 'star_size', array(
			'label'      => __( 'Size', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 10, 'max' => 60 ) ),
			'selectors'  => array(
				'{{WRAPPER}} .mrc .mrc__star' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; font-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'star_gap', array(
			'label'      => __( 'Space between stars', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 24 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__stars' => 'gap: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_control( 'star_color', array(
			'label'     => __( 'Filled star color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__star' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'star_off_color', array(
			'label'     => __( 'Empty star color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__star.is-off' => 'color: {{VALUE}};' ),
		) );

		$this->add_responsive_control( 'star_space_below', array(
			'label'      => __( 'Space below stars', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__stars' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
		) );

		$this->end_controls_section();
	}

	/* ------------------------- Style: Catering tag ------------------------ */

	private function style_tag() {
		$this->start_controls_section( 'style_tag', array(
			'label'     => __( 'Catering tag', 'panpie' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'show_tag' => 'yes' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'tag_typo',
			'selector' => '{{WRAPPER}} .mrc .mrc__badge',
		) );

		$this->add_control( 'tag_color', array(
			'label'     => __( 'Text color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__badge' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'tag_bg', array(
			'label'     => __( 'Background', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__badge--catering' => 'background-color: {{VALUE}};' ),
		) );

		$this->add_responsive_control( 'tag_padding', array(
			'label'      => __( 'Padding', 'panpie' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'tag_radius', array(
			'label'      => __( 'Corner radius', 'panpie' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__badge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );

		$this->end_controls_section();
	}

	/* ----------------------------- Style: arrows -------------------------- */

	private function style_arrows() {
		$this->start_controls_section( 'style_arrows', array(
			'label'     => __( 'Arrows', 'panpie' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'slider', 'arrows' => 'yes' ),
		) );

		$this->add_responsive_control( 'arrow_size', array(
			'label'      => __( 'Button size', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 24, 'max' => 90 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'arrow_icon_size', array(
			'label'      => __( 'Icon size', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__arrow' => 'font-size: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'arrow_radius', array(
			'label'      => __( 'Corner radius', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 45 ), '%' => array( 'min' => 0, 'max' => 50 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__arrow' => 'border-radius: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'arrow_gap', array(
			'label'      => __( 'Space between controls', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__nav' => 'gap: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'nav_space_above', array(
			'label'      => __( 'Space above arrows and dots', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__nav' => 'margin-top: {{SIZE}}{{UNIT}};' ),
		) );

		$this->start_controls_tabs( 'arrow_tabs' );

		$this->start_controls_tab( 'arrow_normal', array( 'label' => __( 'Normal', 'panpie' ) ) );
		$this->add_control( 'arrow_color', array(
			'label'     => __( 'Icon color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__arrow, {{WRAPPER}} .mrc .mrc__arrow[disabled]' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'arrow_bg', array(
			'label'     => __( 'Background', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__arrow, {{WRAPPER}} .mrc .mrc__arrow[disabled]' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'arrow_border_color', array(
			'label'     => __( 'Border color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__arrow' => 'border-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'arrow_hover', array( 'label' => __( 'Hover', 'panpie' ) ) );
		$this->add_control( 'arrow_color_hover', array(
			'label'     => __( 'Icon color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__arrow:hover:not([disabled]), {{WRAPPER}} .mrc .mrc__arrow:focus-visible' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'arrow_bg_hover', array(
			'label'     => __( 'Background', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__arrow:hover:not([disabled]), {{WRAPPER}} .mrc .mrc__arrow:focus-visible' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'arrow_border_hover', array(
			'label'     => __( 'Border color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__arrow:hover:not([disabled]), {{WRAPPER}} .mrc .mrc__arrow:focus-visible' => 'border-color: {{VALUE}};' ),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* ------------------------------ Style: dots --------------------------- */

	private function style_dots() {
		$this->start_controls_section( 'style_dots', array(
			'label'     => __( 'Dots', 'panpie' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => array( 'layout' => 'slider', 'dots' => 'yes' ),
		) );

		$this->add_responsive_control( 'dot_size', array(
			'label'      => __( 'Size', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 4, 'max' => 28 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__dot' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_responsive_control( 'dot_gap', array(
			'label'      => __( 'Space between dots', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc .mrc__dots' => 'gap: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_control( 'dot_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__dot' => 'background-color: {{VALUE}};' ),
		) );

		$this->add_control( 'dot_active_color', array(
			'label'     => __( 'Active color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc .mrc__dot.is-active' => 'background-color: {{VALUE}};' ),
		) );

		$this->end_controls_section();
	}

	/* ------------------------------ Heading ------------------------------ */

	private function heading_controls() {
		$this->start_controls_section( 'section_heading', array(
			'label' => __( 'Heading', 'panpie' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'eyebrow_text', array(
			'label'       => __( 'Small title (above heading)', 'panpie' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'Reviews', 'panpie' ),
			'placeholder' => __( 'Leave empty to hide', 'panpie' ),
			'label_block' => true,
		) );

		$this->add_control( 'head_title', array(
			'label'       => __( 'Heading', 'panpie' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'What Our Customers Say', 'panpie' ),
			'placeholder' => __( 'Leave empty to hide', 'panpie' ),
			'label_block' => true,
		) );

		$this->add_control( 'head_tag', array(
			'label'   => __( 'Heading HTML tag', 'panpie' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => array(
				'h1'  => 'H1',
				'h2'  => 'H2',
				'h3'  => 'H3',
				'h4'  => 'H4',
				'div' => 'div',
				'p'   => 'p',
			),
		) );

		$this->add_control( 'head_desc', array(
			'label'       => __( 'Subheading / description', 'panpie' ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 3,
			'default'     => '',
			'placeholder' => __( 'Optional text under the heading', 'panpie' ),
			'label_block' => true,
		) );

		$this->add_responsive_control( 'head_align', array(
			'label'     => __( 'Alignment', 'panpie' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'left'   => array( 'title' => __( 'Left', 'panpie' ), 'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => __( 'Center', 'panpie' ), 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => __( 'Right', 'panpie' ), 'icon' => 'eicon-text-align-right' ),
			),
			'selectors' => array( '{{WRAPPER}} .mrc-head' => 'text-align: {{VALUE}};' ),
		) );

		$this->end_controls_section();
	}

	private function style_heading() {
		$this->start_controls_section( 'style_heading', array(
			'label' => __( 'Heading', 'panpie' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'heading_eyebrow', array(
			'label' => __( 'Small title', 'panpie' ),
			'type'  => Controls_Manager::HEADING,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'eyebrow_typo',
			'selector' => '{{WRAPPER}} .mrc-head__eyebrow',
		) );

		$this->add_control( 'eyebrow_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc-head__eyebrow' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'heading_title_style', array(
			'label'     => __( 'Heading', 'panpie' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'head_title_typo',
			'selector' => '{{WRAPPER}} .mrc-head .mrc-head__title',
		) );

		$this->add_control( 'head_title_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc-head .mrc-head__title' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'heading_desc_style', array(
			'label'     => __( 'Subheading / description', 'panpie' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'head_desc_typo',
			'selector' => '{{WRAPPER}} .mrc-head__text',
		) );

		$this->add_control( 'head_desc_color', array(
			'label'     => __( 'Color', 'panpie' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .mrc-head__text' => 'color: {{VALUE}};' ),
		) );

		$this->add_responsive_control( 'head_desc_width', array(
			'label'      => __( 'Description max width', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%' ),
			'range'      => array( 'px' => array( 'min' => 200, 'max' => 1200 ), '%' => array( 'min' => 20, 'max' => 100 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc-head__text' => 'max-width: {{SIZE}}{{UNIT}};' ),
		) );

		$this->add_control( 'heading_spacing', array(
			'label'     => __( 'Spacing', 'panpie' ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		) );

		$this->add_responsive_control( 'head_gap', array(
			'label'      => __( 'Space between the texts', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'selectors'  => array(
				'{{WRAPPER}} .mrc-head__eyebrow' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .mrc-head .mrc-head__title'   => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'head_space_below', array(
			'label'      => __( 'Space below the heading block', 'panpie' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
			'selectors'  => array( '{{WRAPPER}} .mrc-head' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
		) );

		$this->end_controls_section();
	}

	/**
	 * A note for the admin: the same reviews can be shown anywhere with a shortcode.
	 */
	private function shortcode_note() {
		$this->start_controls_section( 'section_shortcode', array(
			'label' => __( 'Use anywhere (shortcode)', 'panpie' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$html  = '<p>' . esc_html__( 'Want these reviews on a page, post or template that is not built with Elementor? Paste this shortcode there (in the editor, add a "Shortcode" block):', 'panpie' ) . '</p>';
		$html .= '<p><code style="user-select:all;display:block;padding:8px;word-break:break-all;">[manoush_order_reviews]</code></p>';
		$html .= '<p>' . esc_html__( 'Options, for example:', 'panpie' ) . '</p>';
		$html .= '<p><code style="user-select:all;display:block;padding:8px;word-break:break-all;">[manoush_order_reviews eyebrow="Reviews" heading="What Our Customers Say" layout="slider" limit="9"]</code></p>';
		$html .= '<ul style="list-style:disc;margin-left:18px;">'
			. '<li><b>limit</b>: ' . esc_html__( 'number of reviews (1 to 50)', 'panpie' ) . '</li>'
			. '<li><b>type</b>: all, normal, catering</li>'
			. '<li><b>min_rating</b>: 1 to 5</li>'
			. '<li><b>orderby</b>: date, rating</li>'
			. '<li><b>layout</b>: slider, grid &nbsp; <b>columns</b>: 1 to 4</li>'
			. '<li><b>autoplay</b>, <b>arrows</b>, <b>dots</b>, <b>tag</b>, <b>verified</b>, <b>date</b>: yes, no</li>'
			. '<li><b>tag_catering</b>: ' . esc_html__( 'text of the Catering tag at the top right of catering reviews', 'panpie' ) . '</li>'
			. '<li><b>eyebrow</b>, <b>heading</b>, <b>description</b>: ' . esc_html__( 'small title, heading and text above the cards', 'panpie' ) . '</li>'
			. '<li><b>empty</b>: ' . esc_html__( 'text shown when there are no reviews yet', 'panpie' ) . '</li>'
			. '</ul>';
		$html .= '<p><em>' . esc_html__( 'The shortcode uses the standard look. The Style settings of this widget only apply to this widget, so to change colours, fonts or sizes, use the widget.', 'panpie' ) . '</em></p>';

		$this->add_control( 'shortcode_help', array(
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => $html,
			'content_classes' => 'elementor-descriptor',
		) );

		$this->end_controls_section();
	}

	/* ===================================================================== */
	/* Render                                                                */
	/* ===================================================================== */

	/**
	 * An Elementor icon as HTML, or '' when none is chosen.
	 *
	 * @param array $icon  Value of an ICONS control.
	 * @param array $attrs HTML attributes.
	 * @return string
	 */
	private function icon_html( $icon, $attrs = array() ) {
		if ( empty( $icon['value'] ) ) {
			return '';
		}

		ob_start();
		Icons_Manager::render_icon( $icon, array_merge( array( 'aria-hidden' => 'true' ), $attrs ) );
		return trim( ob_get_clean() );
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$rows = Manoush_OR_Review::approved( array(
			'limit'      => isset( $s['limit'] ) ? $s['limit'] : 12,
			'orderby'    => isset( $s['orderby'] ) ? $s['orderby'] : 'date',
			'type'       => isset( $s['type'] ) ? $s['type'] : 'all',
			'min_rating' => isset( $s['min_rating'] ) ? $s['min_rating'] : 1,
		) );

		if ( ! $rows ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				// Whoever is editing the page is told why the widget looks empty.
				echo '<p style="padding:16px;text-align:center;color:#5c5c52;border:1px dashed #c8c3b4;border-radius:10px;">'
					. esc_html__( 'No approved order reviews match these settings yet. Approved reviews will appear here.', 'panpie' )
					. '</p>';
			} elseif ( ! empty( $s['empty_text'] ) ) {
				echo '<p class="mrc-empty">' . esc_html( $s['empty_text'] ) . '</p>';
			}
			return;
		}

		$slider    = ( isset( $s['layout'] ) && 'slider' === $s['layout'] );
		$show_stars = 'yes' === $s['show_stars'];
		$class     = 'mrc mrc--orders ' . ( $slider ? 'mrc--slider' : 'mrc--grid' );

		// Star: the chosen icon, else the built-in SVG.
		$star = $this->icon_html( isset( $s['star_icon'] ) ? $s['star_icon'] : array() );
		if ( '' === $star ) {
			$star = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2.2l2.9 6.1 6.7.9-4.9 4.6 1.2 6.6L12 17.1l-5.9 3.3 1.2-6.6L2.4 9.2l6.7-.9z"/></svg>';
		}

		$attrs = '';
		if ( $slider ) {
			$attrs = sprintf(
				' data-autoplay="%1$s" data-speed="%2$d" data-pause="%3$s" data-loop="%4$s" data-arrows="%5$s" data-dots="%6$s" data-prev-icon="%7$s" data-next-icon="%8$s" role="region" aria-roledescription="carousel" aria-label="%9$s"',
				'yes' === $s['autoplay'] ? '1' : '0',
				max( 1000, min( 20000, (int) ( $s['autoplay_speed'] ?: 5000 ) ) ),
				'yes' === $s['pause_on_hover'] ? '1' : '0',
				'yes' === $s['loop'] ? '1' : '0',
				'yes' === $s['arrows'] ? '1' : '0',
				'yes' === $s['dots'] ? '1' : '0',
				esc_attr( $this->icon_html( isset( $s['arrow_prev_icon'] ) ? $s['arrow_prev_icon'] : array() ) ),
				esc_attr( $this->icon_html( isset( $s['arrow_next_icon'] ) ? $s['arrow_next_icon'] : array() ) ),
				esc_attr__( 'Customer reviews', 'panpie' )
			);
		}
		?>
		<?php
		echo Manoush_OR_Shortcode::heading_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			isset( $s['eyebrow_text'] ) ? $s['eyebrow_text'] : '',
			isset( $s['head_title'] ) ? $s['head_title'] : '',
			isset( $s['head_desc'] ) ? $s['head_desc'] : '',
			isset( $s['head_tag'] ) ? $s['head_tag'] : 'h2'
		);
		?>
		<div class="<?php echo esc_attr( $class ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="mrc__track">
				<?php foreach ( $rows as $row ) : ?>
					<?php $rating = max( 1, min( 5, (int) $row['rating'] ) ); ?>
					<article class="mrc__card">
						<?php if ( 'yes' === $s['show_tag'] && 'catering' === $row['type'] ) : ?>
							<span class="mrc__badge mrc__badge--catering"><?php echo esc_html( '' !== trim( (string) $s['tag_text'] ) ? $s['tag_text'] : __( 'Catering', 'panpie' ) ); ?></span>
						<?php endif; ?>

						<header class="mrc__head">
							<div class="mrc__who">
								<p class="mrc__name"><?php echo esc_html( $row['name'] ); ?></p>
								<?php
								$bits = array();
								if ( 'yes' === $s['show_verified'] ) {
									$bits[] = esc_html( '' !== trim( (string) $s['verified_text'] ) ? $s['verified_text'] : __( 'Verified order', 'panpie' ) );
								}
								if ( 'yes' === $s['show_date'] && $row['ts'] ) {
									$bits[] = esc_html( date_i18n( get_option( 'date_format' ), $row['ts'] ) );
								}
								if ( $bits ) {
									echo '<p class="mrc__meta">' . implode( ' &middot; ', $bits ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?>
							</div>
						</header>

						<?php if ( $show_stars ) : ?>
							<div class="mrc__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ __( '%d out of 5 stars', 'panpie' ), $rating ) ); ?>">
								<?php
								for ( $i = 1; $i <= 5; $i++ ) {
									echo '<span class="mrc__star' . ( $i <= $rating ? '' : ' is-off' ) . '">' . $star . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?>
							</div>
						<?php endif; ?>

						<p class="mrc__text"><?php echo esc_html( $row['text'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
