<?php
/**
 * Admin Dashboard & Settings for NexFilter under Nextgenware Top Menu.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_nexfilter_flush_cache', array( __CLASS__, 'handle_flush_cache' ) );
	}

	/**
	 * Register "Nextgenware" top-level menu (if not already registered) and "NexFilter" submenu.
	 */
	public static function register_menus(): void {
		global $admin_page_hooks;

		if ( empty( $admin_page_hooks['nextgenware'] ) ) {
			add_menu_page(
				__( 'Nextgenware', 'nexfilter' ),
				__( 'Nextgenware', 'nexfilter' ),
				'manage_options',
				'nextgenware',
				array( __CLASS__, 'render_dashboard' ),
				'dashicons-filter',
				58
			);
		}

		add_submenu_page(
			'nextgenware',
			__( 'NexFilter Dashboard', 'nexfilter' ),
			__( 'NexFilter', 'nexfilter' ),
			'manage_options',
			'nexfilter',
			array( __CLASS__, 'render_dashboard' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public static function register_settings(): void {
		register_setting(
			'nexfilter_settings_group',
			'nexfilter_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( array $input ): array {
		return array(
			'accent_color'      => sanitize_hex_color( $input['accent_color'] ?? '#2563eb' ) ?: '#2563eb',
			'enable_cache'      => ! empty( $input['enable_cache'] ) ? 1 : 0,
			'cache_ttl'         => max( 60, absint( $input['cache_ttl'] ?? 3600 ) ),
			'show_counts'       => ! empty( $input['show_counts'] ) ? 1 : 0,
			'mobile_drawer'     => ! empty( $input['mobile_drawer'] ) ? 1 : 0,
			'products_per_page' => max( 1, min( 48, absint( $input['products_per_page'] ?? 12 ) ) ),
			'show_search'       => ! empty( $input['show_search'] ) ? 1 : 0,
			'show_categories'   => ! empty( $input['show_categories'] ) ? 1 : 0,
			'show_brands'       => ! empty( $input['show_brands'] ) ? 1 : 0,
			'show_attributes'   => ! empty( $input['show_attributes'] ) ? 1 : 0,
			'show_price'        => ! empty( $input['show_price'] ) ? 1 : 0,
			'show_instock'      => ! empty( $input['show_instock'] ) ? 1 : 0,
		);
	}

	/**
	 * Handle manual cache flush.
	 */
	public static function handle_flush_cache(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'nexfilter' ) );
		}
		check_admin_referer( 'nexfilter_flush_cache' );
		NexFilter_Cache::bump_version();
		wp_safe_redirect( add_query_arg( 'nexfilter_flushed', '1', admin_url( 'admin.php?page=nexfilter' ) ) );
		exit;
	}

	/**
	 * Render the NexFilter admin dashboard.
	 */
	public static function render_dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings    = get_option( 'nexfilter_settings', array() );
		$backend     = NexFilter_Cache::get_backend_name();
		$hpos_active = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$wc_version  = defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'NexFilter — WooCommerce Product Filter', 'nexfilter' ); ?></h1>
			<?php if ( ! empty( $_GET['nexfilter_flushed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'NexFilter cache flushed successfully.', 'nexfilter' ); ?></p></div>
			<?php endif; ?>

			<style>
				.nf-tabs { display: flex; gap: 6px; margin: 18px 0 0; border-bottom: 1px solid #c3c4c7; padding-bottom: 0; }
				.nf-tab-btn { background: #f0f0f1; border: 1px solid #c3c4c7; border-bottom: none; padding: 9px 16px; border-radius: 6px 6px 0 0; cursor: pointer; font-weight: 600; color: #50575e; }
				.nf-tab-btn.is-active { background: #fff; color: #1d2327; margin-bottom: -1px; padding-bottom: 10px; }
				.nf-tab-panel { display: none; background: #fff; padding: 24px; border: 1px solid #c3c4c7; border-top: none; border-radius: 0 0 8px 8px; max-width: 960px; }
				.nf-tab-panel.is-active { display: block; }
				.nf-diag-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 20px; }
				.nf-diag-card { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; }
				.nf-diag-label { font-size: 12px; color: #6b7280; margin-bottom: 4px; }
				.nf-diag-val { font-size: 15px; font-weight: 600; color: #111827; }
			</style>

			<div class="nf-tabs" role="tablist">
				<button type="button" class="nf-tab-btn is-active" data-tab="settings"><?php esc_html_e( 'General Settings', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="visibility"><?php esc_html_e( 'Filter Visibility', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="cache"><?php esc_html_e( 'Cache & Diagnostics', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="usage"><?php esc_html_e( 'Usage', 'nexfilter' ); ?></button>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'nexfilter_settings_group' ); ?>

				<div class="nf-tab-panel is-active" data-panel="settings">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="nf_accent_color"><?php esc_html_e( 'Accent Color', 'nexfilter' ); ?></label></th>
							<td><input type="color" id="nf_accent_color" name="nexfilter_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ?? '#2563eb' ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="nf_per_page"><?php esc_html_e( 'Products Per Page', 'nexfilter' ); ?></label></th>
							<td><input type="number" id="nf_per_page" name="nexfilter_settings[products_per_page]" min="1" max="48" value="<?php echo esc_attr( (string) ( $settings['products_per_page'] ?? 12 ) ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Show Term Counts', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_counts]" value="1" <?php checked( ! empty( $settings['show_counts'] ) ); ?> /> <?php esc_html_e( 'Display product counts next to filter options', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Mobile Drawer', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[mobile_drawer]" value="1" <?php checked( ! empty( $settings['mobile_drawer'] ) ); ?> /> <?php esc_html_e( 'Enable slide-out filter drawer on mobile screens', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Object / Transient Cache', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[enable_cache]" value="1" <?php checked( ! empty( $settings['enable_cache'] ) ); ?> /> <?php esc_html_e( 'Cache AJAX filter responses', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><label for="nf_cache_ttl"><?php esc_html_e( 'Cache TTL (seconds)', 'nexfilter' ); ?></label></th>
							<td><input type="number" id="nf_cache_ttl" name="nexfilter_settings[cache_ttl]" min="60" value="<?php echo esc_attr( (string) ( $settings['cache_ttl'] ?? 3600 ) ); ?>" /></td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</div>

				<div class="nf-tab-panel" data-panel="visibility">
					<p class="description"><?php esc_html_e( 'Disable unused filter sections to reduce database queries and keep your storefront fast.', 'nexfilter' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Search Box', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_search]" value="1" <?php checked( (int) ( $settings['show_search'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show keyword search input', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Categories', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_categories]" value="1" <?php checked( (int) ( $settings['show_categories'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show product categories', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Brands', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_brands]" value="1" <?php checked( (int) ( $settings['show_brands'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show product brands', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Attributes', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_attributes]" value="1" <?php checked( (int) ( $settings['show_attributes'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show product attributes (Size, Color, etc.)', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Price Range Slider', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_price]" value="1" <?php checked( (int) ( $settings['show_price'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show min/max price slider', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'In Stock Toggle', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_instock]" value="1" <?php checked( (int) ( $settings['show_instock'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show "In stock only" checkbox', 'nexfilter' ); ?></label></td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</div>
			</form>

			<div class="nf-tab-panel" data-panel="cache">
				<div class="nf-diag-grid">
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'Active Cache Backend', 'nexfilter' ); ?></div>
						<div class="nf-diag-val"><?php echo esc_html( $backend ); ?></div>
					</div>
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'Cache Version', 'nexfilter' ); ?></div>
						<div class="nf-diag-val">v<?php echo esc_html( (string) NexFilter_Cache::get_version() ); ?></div>
					</div>
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'PHP Version', 'nexfilter' ); ?></div>
						<div class="nf-diag-val"><?php echo esc_html( PHP_VERSION ); ?></div>
					</div>
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'WooCommerce / HPOS', 'nexfilter' ); ?></div>
						<div class="nf-diag-val"><?php echo esc_html( $wc_version . ' / ' . ( $hpos_active ? 'Enabled' : 'Disabled' ) ); ?></div>
					</div>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="nexfilter_flush_cache" />
					<?php wp_nonce_field( 'nexfilter_flush_cache' ); ?>
					<?php submit_button( __( 'Flush Filter Cache', 'nexfilter' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="nf-tab-panel" data-panel="usage">
				<h3><?php esc_html_e( 'How to Display NexFilter', 'nexfilter' ); ?></h3>
				<p><?php esc_html_e( 'Use any of the following lightweight methods:', 'nexfilter' ); ?></p>
				<ul>
					<li><strong><?php esc_html_e( 'Shortcode:', 'nexfilter' ); ?></strong> <code>[nexfilter]</code></li>
					<li><strong><?php esc_html_e( 'WordPress Widgets:', 'nexfilter' ); ?></strong> <?php esc_html_e( 'Appearance → Widgets → NexFilter — Product Filter', 'nexfilter' ); ?></li>
					<li><strong><?php esc_html_e( 'Gutenberg Block:', 'nexfilter' ); ?></strong> <?php esc_html_e( 'Search for "NexFilter" in the Block Editor', 'nexfilter' ); ?></li>
					<li><strong><?php esc_html_e( 'Elementor Widget:', 'nexfilter' ); ?></strong> <?php esc_html_e( 'Drag the "NexFilter" widget into your Shop template', 'nexfilter' ); ?></li>
				</ul>
			</div>

			<script>
				document.querySelectorAll('.nf-tab-btn').forEach(function (btn) {
					btn.addEventListener('click', function () {
						var tab = btn.getAttribute('data-tab');
						document.querySelectorAll('.nf-tab-btn').forEach(function (b) { b.classList.remove('is-active'); });
						document.querySelectorAll('.nf-tab-panel').forEach(function (p) { p.classList.remove('is-active'); });
						btn.classList.add('is-active');
						var panel = document.querySelector('.nf-tab-panel[data-panel="' + tab + '"]');
						if (panel) panel.classList.add('is-active');
					});
				});
			</script>
		</div>
		<?php
	}
}
