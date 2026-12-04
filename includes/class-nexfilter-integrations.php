<?php
/**
 * Gutenberg Block & Elementor Widget Integrations for NexFilter.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Integrations {

	/**
	 * Register block and Elementor hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_gutenberg_block' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor_widget' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_wp_widget' ) );
	}

	/**
	 * Register classic WordPress widget.
	 */
	public static function register_wp_widget(): void {
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-wp-widget.php';
		register_widget( 'NexFilter_WP_Widget' );
	}

	/**
	 * Register lightweight dynamic Gutenberg block (no build step required).
	 */
	public static function register_gutenberg_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'nexfilter-block-editor',
			NEXFILTER_URL . 'assets/js/nexfilter-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render' ),
			NEXFILTER_VERSION,
			true
		);

		register_block_type(
			'nexfilter/filter',
			array(
				'api_version'     => 2,
				'editor_script'   => 'nexfilter-block-editor',
				'render_callback' => array( 'NexFilter_Frontend', 'render_shortcode' ),
			)
		);
	}

	/**
	 * Register Elementor widget when Elementor is active.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public static function register_elementor_widget( $widgets_manager ): void {
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-elementor-widget.php';
		$widgets_manager->register( new NexFilter_Elementor_Widget() );
	}
}
