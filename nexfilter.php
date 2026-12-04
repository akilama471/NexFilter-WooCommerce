<?php
/**
 * Plugin Name:       NexFilter
 * Plugin URI:        https://nextgenware.lk/nexfilter
 * Description:       Lightweight, performance-friendly WooCommerce product filter with a modern premium UI, AJAX filtering, and Redis/Memcached support.
 * Version:           1.0.0
 * Author:            Nextgenware
 * Author URI:        https://nextgenware.lk
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Text Domain:       nexfilter
 * Domain Path:       /languages
 * WC tested up to:   9.6
 * Requires Plugins:  woocommerce
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

define( 'NEXFILTER_VERSION', '1.0.0' );
define( 'NEXFILTER_FILE', __FILE__ );
define( 'NEXFILTER_PATH', plugin_dir_path( __FILE__ ) );
define( 'NEXFILTER_URL', plugin_dir_url( __FILE__ ) );
define( 'NEXFILTER_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Declare WooCommerce HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Add "Dashboard" link to the left of "Deactivate" on the Plugins page.
 *
 * @param array<string, string> $links Existing plugin action links.
 * @return array<string, string>
 */
add_filter(
	'plugin_action_links_' . NEXFILTER_BASENAME,
	static function ( array $links ): array {
		$dashboard_url  = admin_url( 'admin.php?page=nexfilter' );
		$dashboard_link = '<a href="' . esc_url( $dashboard_url ) . '">' . esc_html__( 'Dashboard', 'nexfilter' ) . '</a>';

		$icon_style   = 'display:inline-flex;align-items:center;vertical-align:middle;text-decoration:none;';
		$span_style   = 'font-size:14px;width:14px;height:14px;line-height:14px;';
		$social_links = array(
			'ngw_facebook' => '<a href="' . esc_url( 'https://www.facebook.com/nextgenware/' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Facebook', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'Facebook', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><span class="dashicons dashicons-facebook" style="' . esc_attr( $span_style ) . '"></span></a>',
			'ngw_linkedin' => '<a href="' . esc_url( 'https://lk.linkedin.com/company/nextgenware' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'LinkedIn', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'LinkedIn', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><span class="dashicons dashicons-linkedin" style="' . esc_attr( $span_style ) . '"></span></a>',
			'ngw_website'  => '<a href="' . esc_url( 'https://www.nextgenware.lk/products/wp-plugins' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Website', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'Website', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><span class="dashicons dashicons-admin-site-alt3" style="' . esc_attr( $span_style ) . '"></span></a>',
		);

		return array_merge( array( 'dashboard' => $dashboard_link ), $links, $social_links );
	}
);

/**
 * Bootstrap NexFilter after plugins are loaded.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>' .
						esc_html__( 'NexFilter requires WooCommerce to be installed and active.', 'nexfilter' ) .
						'</p></div>';
				}
			);
			return;
		}

		require_once NEXFILTER_PATH . 'includes/class-nexfilter-cache.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-ajax.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-admin.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-frontend.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-integrations.php';

		NexFilter_Cache::init();
		NexFilter_Ajax::init();
		NexFilter_Admin::init();
		NexFilter_Frontend::init();
		NexFilter_Integrations::init();
	}
);

/**
 * Set default options on activation.
 */
register_activation_hook(
	__FILE__,
	static function () {
		$defaults = array(
			'accent_color'   => '#2563eb',
			'enable_cache'   => 1,
			'cache_ttl'      => 3600,
			'show_counts'    => 1,
			'mobile_drawer'  => 1,
			'products_per_page' => 12,
		);
		if ( false === get_option( 'nexfilter_settings' ) ) {
			add_option( 'nexfilter_settings', $defaults );
		}
	}
);
