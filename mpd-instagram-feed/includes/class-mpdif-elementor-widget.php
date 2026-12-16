<?php
/**
 * Elementor widget: "Instagram Feed" (search the widget panel for "Instagram").
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Elementor widget.
 */
class MPDIF_Elementor_Widget extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'mpdif_instagram_feed';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return 'Instagram Feed';
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'instagram', 'feed', 'social', 'carousel', 'masterplan' );
	}

	/**
	 * Load the carousel script in the editor and on pages using the widget.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'mpdif-carousel' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_content', array( 'label' => 'Feed' ) );

		$this->add_control(
			'layout',
			array(
				'label'   => 'Layout',
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'     => 'Grid',
					'carousel' => 'Carousel',
				),
			)
		);

		$this->add_control(
			'count',
			array(
				'label'       => 'Number of posts',
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 50,
				'default'     => 8,
				'description' => 'Up to the number set in Settings › Instagram Feed.',
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => 'Posts per row',
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .mpdif' => '--mpdif-cols: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrows',
			array(
				'label'        => 'Arrows',
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'layout' => 'carousel' ),
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'       => 'Autoplay every (seconds)',
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 30,
				'default'     => 0,
				'description' => '0 = off. Autoplay pauses on hover and has a pause button.',
				'condition'   => array( 'layout' => 'carousel' ),
			)
		);

		$this->add_control(
			'header',
			array(
				'label'        => 'Show profile header',
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'header_name',
			array(
				'label'        => 'Show account name',
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'header' => 'yes' ),
			)
		);

		$this->add_control(
			'follow_text',
			array(
				'label'       => 'Follow button text',
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Follow on Instagram',
				'description' => 'Leave empty to hide the button.',
				'condition'   => array( 'header' => 'yes' ),
			)
		);

		$this->add_control(
			'captions',
			array(
				'label'        => 'Caption on hover',
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'lazy',
			array(
				'label'        => 'Lazy load images',
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => 'Leave on unless the feed is near the top of the page. Off loads the first row straight away, which is better for speed scores there.',
			)
		);

		$this->end_controls_section();

		/* Style: posts ------------------------------------------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Posts',
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'ratio',
			array(
				'label'     => 'Post shape',
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => array(
					'1 / 1' => 'Square (1:1)',
					'4 / 5' => 'Portrait (4:5)',
					'3 / 4' => 'Tall portrait (3:4), like Instagram\'s profile grid',
				),
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-ratio: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array(
						'min' => 0,
						'max' => 60,
					),
					'rem' => array(
						'min'  => 0,
						'max'  => 4,
						'step' => 0.1,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 8,
				),
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'radius',
			array(
				'label'      => 'Corner radius',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 0,
				),
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'zoom',
			array(
				'label'        => 'Zoom on hover',
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'overlay',
			array(
				'label'     => 'Hover overlay colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-overlay: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'caption_color',
			array(
				'label'     => 'Caption text colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-caption-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_typography',
				'label'    => 'Caption typography',
				'selector' => '{{WRAPPER}} .mpdif__caption',
			)
		);

		$this->end_controls_section();

		/* Style: header ------------------------------------------------ */
		$this->start_controls_section(
			'section_style_header',
			array(
				'label'     => 'Profile header',
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'header' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'header_align',
			array(
				'label'     => 'Alignment',
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start'    => array(
						'title' => 'Left',
						'icon'  => 'eicon-text-align-left',
					),
					'center'        => array(
						'title' => 'Centre',
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'      => array(
						'title' => 'Right',
						'icon'  => 'eicon-text-align-right',
					),
					'space-between' => array(
						'title' => 'Spread (handle left, button right)',
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'default'   => 'space-between',
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-header-justify: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'avatar_size',
			array(
				'label'      => 'Profile picture size',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 120,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-avatar: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'header_gap',
			array(
				'label'      => 'Space below header',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px'  => array(
						'min' => 0,
						'max' => 80,
					),
					'rem' => array(
						'min'  => 0,
						'max'  => 5,
						'step' => 0.25,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-header-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'name_color',
			array(
				'label'     => 'Name colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-name-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'name_typography',
				'label'     => 'Name typography',
				'selector'  => '{{WRAPPER}} .mpdif__name',
				'condition' => array( 'header_name' => 'yes' ),
			)
		);

		$this->add_control(
			'handle_color',
			array(
				'label'     => 'Handle colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-handle-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'handle_typography',
				'label'    => 'Handle typography',
				'selector' => '{{WRAPPER}} .mpdif__handle',
			)
		);

		$this->add_control(
			'btn_heading',
			array(
				'label'     => 'Follow button',
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typography',
				'label'    => 'Button typography',
				'selector' => '{{WRAPPER}} .mpdif__follow',
			)
		);

		$this->start_controls_tabs( 'btn_tabs' );

		$this->start_controls_tab( 'btn_tab_normal', array( 'label' => 'Normal' ) );

		$this->add_control(
			'btn_bg',
			array(
				'label'     => 'Background',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_color',
			array(
				'label'     => 'Text colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_border',
			array(
				'label'     => 'Border colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-border: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_tab_hover', array( 'label' => 'Hover' ) );

		$this->add_control(
			'btn_bg_hover',
			array(
				'label'     => 'Background',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-bg-hover: {{VALUE}}; --mpdif-btn-hover-opacity: 1;' ),
			)
		);

		$this->add_control(
			'btn_color_hover',
			array(
				'label'     => 'Text colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-color-hover: {{VALUE}}; --mpdif-btn-hover-opacity: 1;' ),
			)
		);

		$this->add_control(
			'btn_border_hover',
			array(
				'label'     => 'Border colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-border-hover: {{VALUE}}; --mpdif-btn-hover-opacity: 1;' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'btn_border_width',
			array(
				'label'      => 'Border width',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 6,
					),
				),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-border-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'btn_radius',
			array(
				'label'      => 'Corner radius',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'btn_padding',
			array(
				'label'      => 'Padding',
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* Style: carousel arrows ---------------------------------------- */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label'     => 'Carousel arrows',
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'carousel' ),
			)
		);

		$this->add_control(
			'arrow_bg',
			array(
				'label'     => 'Arrow background',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-arrow-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrow_color',
			array(
				'label'     => 'Arrow colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-arrow-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		$html = MPDIF_Render::feed(
			array(
				'count'       => isset( $s['count'] ) ? (int) $s['count'] : 8,
				'layout'      => isset( $s['layout'] ) && 'carousel' === $s['layout'] ? 'carousel' : 'grid',
				'header'      => isset( $s['header'] ) && 'yes' === $s['header'],
				'name'        => ! isset( $s['header_name'] ) || 'yes' === $s['header_name'],
				'follow_text' => isset( $s['follow_text'] ) ? $s['follow_text'] : '',
				'captions'    => isset( $s['captions'] ) && 'yes' === $s['captions'],
				'arrows'      => isset( $s['arrows'] ) && 'yes' === $s['arrows'],
				'autoplay'    => isset( $s['autoplay'] ) ? (int) $s['autoplay'] : 0,
				'zoom'        => ! isset( $s['zoom'] ) || 'yes' === $s['zoom'],
				'lazy'        => ! isset( $s['lazy'] ) || 'yes' === $s['lazy'],
				'cols'        => array(
					! empty( $s['columns'] ) ? (int) $s['columns'] : 4,
					! empty( $s['columns_tablet'] ) ? (int) $s['columns_tablet'] : 3,
					! empty( $s['columns_mobile'] ) ? (int) $s['columns_mobile'] : 2,
				),
				'class'       => 'mpdif--el',
			)
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by MPDIF_Render, which escapes every value.
	}
}
