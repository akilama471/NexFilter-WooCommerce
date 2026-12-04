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
		$social_links = array(
			'ngw_facebook' => '<a href="' . esc_url( 'https://www.facebook.com/nextgenware/' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Facebook', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'Facebook', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22.675 0h-21.35C.597 0 0 .597 0 1.326v21.348C0 23.403.597 24 1.326 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.597 1.323-1.326V1.326C24 .597 23.403 0 22.675 0z"/></svg></a>',
			'ngw_linkedin' => '<a href="' . esc_url( 'https://lk.linkedin.com/company/nextgenware' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'LinkedIn', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'LinkedIn', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg></a>',
			'ngw_website'  => '<a href="' . esc_url( 'https://www.nextgenware.lk/products/wp-plugins' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Website', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'Website', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></a>',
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
