<?php
/**
 * Frontend Shortcode & Asset Loader for NexFilter.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Frontend {

	/**
	 * Register frontend hooks.
	 */
	public static function init(): void {
		add_shortcode( 'nexfilter', array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Enqueue frontend assets only when needed.
	 */
	private static function enqueue_assets(): void {
		$settings = get_option( 'nexfilter_settings', array() );
		$accent   = sanitize_hex_color( $settings['accent_color'] ?? '#2563eb' ) ?: '#2563eb';

		wp_enqueue_style(
			'nexfilter-style',
			NEXFILTER_URL . 'assets/css/nexfilter.css',
			array(),
			NEXFILTER_VERSION
		);
		wp_add_inline_style( 'nexfilter-style', ":root{--nf-accent:{$accent};}" );

		wp_enqueue_script(
			'nexfilter-script',
			NEXFILTER_URL . 'assets/js/nexfilter.js',
			array(),
			NEXFILTER_VERSION,
			true
		);

		wp_localize_script(
			'nexfilter-script',
			'nexfilterConfig',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'nexfilter_nonce' ),
				'perPage' => absint( $settings['products_per_page'] ?? 12 ),
			)
		);
	}

	/**
	 * Render the [nexfilter] shortcode.
	 *
	 * @return string
	 */
	public static function render_shortcode(): string {
		self::enqueue_assets();

		$settings        = get_option( 'nexfilter_settings', array() );
		$show_counts     = ! empty( $settings['show_counts'] );
		$show_search     = (int) ( $settings['show_search'] ?? 1 ) === 1;
		$show_categories = (int) ( $settings['show_categories'] ?? 1 ) === 1;
		$show_brands     = (int) ( $settings['show_brands'] ?? 1 ) === 1;
		$show_attributes = (int) ( $settings['show_attributes'] ?? 1 ) === 1;
		$show_price      = (int) ( $settings['show_price'] ?? 1 ) === 1;
		$show_instock    = (int) ( $settings['show_instock'] ?? 1 ) === 1;

		$is_locked_cat = false;
		$categories    = array();
		if ( $show_categories ) {
			if ( function_exists( 'is_product_category' ) && is_product_category() ) {
				$queried = get_queried_object();
				if ( $queried instanceof WP_Term && 'product_cat' === $queried->taxonomy ) {
					$categories    = array( $queried );
					$is_locked_cat = true;
				}
			}
			if ( ! $is_locked_cat ) {
				$categories = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'hide_empty' => true,
						'parent'     => 0,
					)
				);
			}
		}

		$attr_taxonomies = ( $show_attributes && function_exists( 'wc_get_attribute_taxonomies' ) ) ? wc_get_attribute_taxonomies() : array();

		ob_start();
		?>
		<aside class="nexfilter-wrap" aria-label="<?php esc_attr_e( 'Product Filters', 'nexfilter' ); ?>">
			<div class="nexfilter-header">
				<h3 class="nexfilter-title"><?php esc_html_e( 'Filters', 'nexfilter' ); ?></h3>
				<button type="button" class="nexfilter-reset" hidden><?php esc_html_e( 'Clear all', 'nexfilter' ); ?></button>
			</div>

			<div class="nexfilter-chips" aria-live="polite"></div>

			<?php if ( $show_search ) : ?>
			<div class="nexfilter-group">
				<label class="nexfilter-label" for="nf-search"><?php esc_html_e( 'Search', 'nexfilter' ); ?></label>
				<input type="search" id="nf-search" class="nexfilter-input" placeholder="<?php esc_attr_e( 'Search products…', 'nexfilter' ); ?>" />
			</div>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
				<details open class="nexfilter-group">
					<summary class="nexfilter-label"><?php esc_html_e( 'Categories', 'nexfilter' ); ?></summary>
					<ul class="nexfilter-list">
						<?php foreach ( $categories as $cat ) : ?>
							<li>
								<label class="nexfilter-check">
									<input type="checkbox" name="nf_cat[]" value="<?php echo esc_attr( $cat->slug ); ?>" data-label="<?php echo esc_attr( $cat->name ); ?>" <?php echo $is_locked_cat ? 'checked disabled' : ''; ?> />
									<span><?php echo esc_html( $cat->name ); ?></span>
									<?php if ( $show_counts ) : ?>
										<span class="nexfilter-count"><?php echo esc_html( (string) $cat->count ); ?></span>
									<?php endif; ?>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endif; ?>

			<?php
			$brand_tax       = $show_brands ? ( taxonomy_exists( 'product_brand' ) ? 'product_brand' : ( taxonomy_exists( 'pwb-brand' ) ? 'pwb-brand' : '' ) ) : '';
			$is_locked_brand = false;
			if ( '' !== $brand_tax ) :
				$brands = array();
				if ( is_tax( $brand_tax ) ) {
					$queried = get_queried_object();
					if ( $queried instanceof WP_Term && $brand_tax === $queried->taxonomy ) {
						$brands          = array( $queried );
						$is_locked_brand = true;
					}
				}
				if ( ! $is_locked_brand ) {
					$brands = get_terms( array( 'taxonomy' => $brand_tax, 'hide_empty' => true ) );
				}
				if ( ! is_wp_error( $brands ) && ! empty( $brands ) ) :
					?>
					<details open class="nexfilter-group">
						<summary class="nexfilter-label"><?php esc_html_e( 'Brands', 'nexfilter' ); ?></summary>
						<ul class="nexfilter-list">
							<?php foreach ( $brands as $brand ) : ?>
								<li>
									<label class="nexfilter-check">
										<input type="checkbox" name="nf_brand[]" value="<?php echo esc_attr( $brand->slug ); ?>" data-label="<?php echo esc_attr( $brand->name ); ?>" <?php echo $is_locked_brand ? 'checked disabled' : ''; ?> />
										<span><?php echo esc_html( $brand->name ); ?></span>
										<?php if ( $show_counts ) : ?>
											<span class="nexfilter-count"><?php echo esc_html( (string) $brand->count ); ?></span>
										<?php endif; ?>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
					</details>
					<?php
				endif;
			endif;
			?>

			<?php foreach ( $attr_taxonomies as $attr ) :
				$tax_name = wc_attribute_taxonomy_name( $attr->attribute_name );
				$terms    = get_terms( array( 'taxonomy' => $tax_name, 'hide_empty' => true ) );
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					continue;
				}
				?>
				<details open class="nexfilter-group">
					<summary class="nexfilter-label"><?php echo esc_html( $attr->attribute_label ); ?></summary>
					<div class="nexfilter-pills">
						<?php foreach ( $terms as $term ) : ?>
							<label class="nexfilter-pill">
								<input type="checkbox" name="nf_attr[<?php echo esc_attr( $tax_name ); ?>][]" value="<?php echo esc_attr( $term->slug ); ?>" data-label="<?php echo esc_attr( $term->name ); ?>" />
								<span><?php echo esc_html( $term->name ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endforeach; ?>

			<?php if ( $show_price ) :
			$bounds = NexFilter_Ajax::get_price_bounds();
			?>
			<details open class="nexfilter-group">
				<summary class="nexfilter-label"><?php esc_html_e( 'Price Range', 'nexfilter' ); ?></summary>
				<div class="nexfilter-range-wrap">
					<input type="range" class="nf-range-min" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" value="<?php echo esc_attr( (string) $bounds['min'] ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'nexfilter' ); ?>" />
					<input type="range" class="nf-range-max" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" value="<?php echo esc_attr( (string) $bounds['max'] ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'nexfilter' ); ?>" />
				</div>
				<div class="nexfilter-price-row">
					<input type="number" class="nexfilter-input nf-min-price" placeholder="<?php echo esc_attr( (string) $bounds['min'] ); ?>" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" />
					<span>–</span>
					<input type="number" class="nexfilter-input nf-max-price" placeholder="<?php echo esc_attr( (string) $bounds['max'] ); ?>" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" />
				</div>
			</details>
			<?php endif; ?>

			<?php if ( $show_instock ) : ?>
			<div class="nexfilter-group">
				<label class="nexfilter-check">
					<input type="checkbox" class="nf-in-stock" value="1" />
					<span><?php esc_html_e( 'In stock only', 'nexfilter' ); ?></span>
				</label>
			</div>
			<?php endif; ?>
		</aside>
		<?php
		return (string) ob_get_clean();
	}
}
