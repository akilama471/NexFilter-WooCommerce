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
		$settings = get_option( 'nexfilter_settings', array() );
		$backend  = NexFilter_Cache::get_backend_name();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'NexFilter — WooCommerce Product Filter', 'nexfilter' ); ?></h1>
			<?php if ( ! empty( $_GET['nexfilter_flushed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'NexFilter cache flushed successfully.', 'nexfilter' ); ?></p></div>
			<?php endif; ?>

			<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-top:20px;max-width:1100px;">
				<div style="background:#fff;padding:24px;border:1px solid #dcdcde;border-radius:8px;">
					<h2 style="margin-top:0;"><?php esc_html_e( 'General Settings', 'nexfilter' ); ?></h2>
					<form method="post" action="options.php">
						<?php settings_fields( 'nexfilter_settings_group' ); ?>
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
					</form>
				</div>

				<div style="display:flex;flex-direction:column;gap:20px;">
					<div style="background:#fff;padding:20px;border:1px solid #dcdcde;border-radius:8px;">
						<h3 style="margin-top:0;"><?php esc_html_e( 'Cache Status', 'nexfilter' ); ?></h3>
						<p><strong><?php esc_html_e( 'Active Backend:', 'nexfilter' ); ?></strong><br><code><?php echo esc_html( $backend ); ?></code></p>
						<p><strong><?php esc_html_e( 'Cache Version:', 'nexfilter' ); ?></strong> <code>v<?php echo esc_html( (string) NexFilter_Cache::get_version() ); ?></code></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="nexfilter_flush_cache" />
							<?php wp_nonce_field( 'nexfilter_flush_cache' ); ?>
							<?php submit_button( __( 'Flush Filter Cache', 'nexfilter' ), 'secondary', 'submit', false ); ?>
						</form>
					</div>

					<div style="background:#fff;padding:20px;border:1px solid #dcdcde;border-radius:8px;">
						<h3 style="margin-top:0;"><?php esc_html_e( 'Shortcode Usage', 'nexfilter' ); ?></h3>
						<p><?php esc_html_e( 'Place this shortcode in any sidebar, shop page, or Elementor Shortcode widget:', 'nexfilter' ); ?></p>
						<code>[nexfilter]</code>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
