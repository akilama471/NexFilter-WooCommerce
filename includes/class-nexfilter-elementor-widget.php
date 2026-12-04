<?php
/**
 * Elementor Widget for NexFilter.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name(): string {
		return 'nexfilter';
	}

	public function get_title(): string {
		return esc_html__( 'NexFilter', 'nexfilter' );
	}

	public function get_icon(): string {
		return 'eicon-filter';
	}

	public function get_categories(): array {
		return array( 'woocommerce-elements', 'general' );
	}

	protected function render(): void {
		echo NexFilter_Frontend::render_shortcode(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
