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

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Posts',
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => 'Gap',
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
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
			'overlay',
			array(
				'label'     => 'Hover overlay colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-overlay: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => 'Follow button background',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-bg: {{VALUE}};' ),
				'condition' => array( 'header' => 'yes' ),
			)
		);

		$this->add_control(
			'btn_color',
			array(
				'label'     => 'Follow button text colour',
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mpdif' => '--mpdif-btn-color: {{VALUE}};' ),
				'condition' => array( 'header' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		echo MPDIF_Render::feed( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped inside MPDIF_Render.
			array(
				'count'       => isset( $s['count'] ) ? (int) $s['count'] : 8,
				'layout'      => isset( $s['layout'] ) && 'carousel' === $s['layout'] ? 'carousel' : 'grid',
				'header'      => isset( $s['header'] ) && 'yes' === $s['header'],
				'follow_text' => isset( $s['follow_text'] ) ? $s['follow_text'] : '',
				'captions'    => isset( $s['captions'] ) && 'yes' === $s['captions'],
				'arrows'      => isset( $s['arrows'] ) && 'yes' === $s['arrows'],
				'autoplay'    => isset( $s['autoplay'] ) ? (int) $s['autoplay'] : 0,
				'class'       => 'mpdif--el',
			)
		);
	}
}
