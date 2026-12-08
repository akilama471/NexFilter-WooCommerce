<?php
/**
 * AJAX Product Filtering Handler for NexFilter.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Ajax {

	/**
	 * Register AJAX endpoints.
	 */
	public static function init(): void {
		add_action( 'wp_ajax_nexfilter_filter', array( __CLASS__, 'handle_filter' ) );
		add_action( 'wp_ajax_nopriv_nexfilter_filter', array( __CLASS__, 'handle_filter' ) );
	}

	/**
	 * Get cached min and max product prices.
	 *
	 * @return array{min: float, max: float}
	 */
	public static function get_price_bounds(): array {
		$cached = NexFilter_Cache::get( 'price_bounds' );
		if ( is_array( $cached ) && isset( $cached['min'], $cached['max'] ) ) {
			return $cached;
		}

		global $wpdb;
		$row = $wpdb->get_row(
			"SELECT MIN(CAST(pm.meta_value AS DECIMAL(10,2))) AS min_price,
					MAX(CAST(pm.meta_value AS DECIMAL(10,2))) AS max_price
			 FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = '_price'
			   AND pm.meta_value != ''
			   AND p.post_type IN ('product', 'product_variation')
			   AND p.post_status = 'publish'"
		);

		$bounds = array(
			'min' => $row && null !== $row->min_price ? (float) floor( (float) $row->min_price ) : 0.0,
			'max' => $row && null !== $row->max_price ? (float) ceil( (float) $row->max_price ) : 1000.0,
		);

		NexFilter_Cache::set( 'price_bounds', $bounds );
		return $bounds;
	}

	/**
	 * Render compact NexFilter pagination HTML.
	 *
	 * @param int $paged Current page number.
	 * @param int $total Total pages.
	 * @return string
	 */
	public static function render_pagination_html( int $paged, int $total ): string {
		if ( $total <= 1 ) {
			return '';
		}

		$pagination = '<nav class="nexfilter-pagination" aria-label="' . esc_attr__( 'Product Pagination', 'nexfilter' ) . '">';

		if ( $paged > 1 ) {
			$pagination .= '<button type="button" class="nexfilter-page-btn" data-page="' . esc_attr( (string) ( $paged - 1 ) ) . '" aria-label="' . esc_attr__( 'Previous page', 'nexfilter' ) . '">&lsaquo;</button>';
		}

		$prev_shown = 0;
		for ( $i = 1; $i <= $total; $i++ ) {
			if ( 1 === $i || $total === $i || abs( $i - $paged ) <= 1 ) {
				if ( $prev_shown && ( $i - $prev_shown ) > 1 ) {
					$pagination .= '<span class="nexfilter-page-dots">&hellip;</span>';
				}
				$active      = ( $i === $paged ) ? ' is-active' : '';
				$pagination .= '<button type="button" class="nexfilter-page-btn' . $active . '" data-page="' . esc_attr( (string) $i ) . '">' . esc_html( (string) $i ) . '</button>';
				$prev_shown  = $i;
			}
		}

		if ( $paged < $total ) {
			$pagination .= '<button type="button" class="nexfilter-page-btn" data-page="' . esc_attr( (string) ( $paged + 1 ) ) . '" aria-label="' . esc_attr__( 'Next page', 'nexfilter' ) . '">&rsaquo;</button>';
		}

		$pagination .= '</nav>';

		return $pagination;
	}

	/**
	 * Handle AJAX product filter request.
	 */
	public static function handle_filter(): void {
		check_ajax_referer( 'nexfilter_nonce', 'nonce' );

		$settings = get_option( 'nexfilter_settings', array() );
		$per_page = ! empty( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : absint( $settings['products_per_page'] ?? 12 );
		$per_page = max( 1, min( 48, $per_page ) );
		$paged    = ! empty( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;

		$categories = isset( $_POST['categories'] ) && is_array( $_POST['categories'] )
			? array_filter( array_map( 'sanitize_title', wp_unslash( $_POST['categories'] ) ) )
			: array();

		$brands = isset( $_POST['brands'] ) && is_array( $_POST['brands'] )
			? array_filter( array_map( 'sanitize_title', wp_unslash( $_POST['brands'] ) ) )
			: array();

		$attributes = array();
		if ( isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ) {
			foreach ( wp_unslash( $_POST['attributes'] ) as $tax => $terms ) {
				$tax_clean = sanitize_key( $tax );
				if ( 0 === strpos( $tax_clean, 'pa_' ) && is_array( $terms ) ) {
					$clean_terms = array_filter( array_map( 'sanitize_title', $terms ) );
					if ( ! empty( $clean_terms ) ) {
						$attributes[ $tax_clean ] = $clean_terms;
					}
				}
			}
		}

		$min_price  = isset( $_POST['min_price'] ) && '' !== $_POST['min_price'] ? (float) $_POST['min_price'] : null;
		$max_price  = isset( $_POST['max_price'] ) && '' !== $_POST['max_price'] ? (float) $_POST['max_price'] : null;
		$in_stock   = ! empty( $_POST['in_stock'] );
		$on_sale    = ! empty( $_POST['on_sale'] );
		$min_rating = isset( $_POST['min_rating'] ) ? min( 5, max( 0, absint( $_POST['min_rating'] ) ) ) : 0;
		$orderby    = isset( $_POST['orderby'] ) ? sanitize_key( wp_unslash( $_POST['orderby'] ) ) : 'menu_order';
		$search     = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

		$cache_key = wp_json_encode(
			compact( 'per_page', 'paged', 'categories', 'brands', 'attributes', 'min_price', 'max_price', 'in_stock', 'on_sale', 'min_rating', 'orderby', 'search' )
		);

		$cached = NexFilter_Cache::get( $cache_key );
		if ( false !== $cached && is_array( $cached ) ) {
			wp_send_json_success( $cached );
		}

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
		);

		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		if ( $on_sale && function_exists( 'wc_get_product_ids_on_sale' ) ) {
			$sale_ids         = wc_get_product_ids_on_sale();
			$args['post__in'] = ! empty( $sale_ids ) ? $sale_ids : array( 0 );
		}

		$tax_query = array( 'relation' => 'AND' );

		// Exclude hidden products.
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-catalog' ),
			'operator' => 'NOT IN',
		);

		if ( ! empty( $categories ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $categories,
				'operator' => 'IN',
			);
		}

		if ( ! empty( $brands ) ) {
			$brand_tax = taxonomy_exists( 'product_brand' ) ? 'product_brand' : ( taxonomy_exists( 'pwb-brand' ) ? 'pwb-brand' : '' );
			if ( '' !== $brand_tax ) {
				$tax_query[] = array(
					'taxonomy' => $brand_tax,
					'field'    => 'slug',
					'terms'    => $brands,
					'operator' => 'IN',
				);
			}
		}

		foreach ( $attributes as $taxonomy => $terms ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $terms,
				'operator' => 'IN',
			);
		}

		$args['tax_query'] = $tax_query;

		$meta_query = array( 'relation' => 'AND' );

		if ( null !== $min_price || null !== $max_price ) {
			$price_clause = array(
				'key'  => '_price',
				'type' => 'DECIMAL(10,2)',
			);
			if ( null !== $min_price && null !== $max_price ) {
				$price_clause['value']   = array( $min_price, $max_price );
				$price_clause['compare'] = 'BETWEEN';
			} elseif ( null !== $min_price ) {
				$price_clause['value']   = $min_price;
				$price_clause['compare'] = '>=';
			} else {
				$price_clause['value']   = $max_price;
				$price_clause['compare'] = '<=';
			}
			$meta_query[] = $price_clause;
		}

		if ( $in_stock ) {
			$meta_query[] = array(
				'key'     => '_stock_status',
				'value'   => 'instock',
				'compare' => '=',
			);
		}

		if ( $min_rating > 0 ) {
			$meta_query[] = array(
				'key'     => '_wc_average_rating',
				'value'   => $min_rating,
				'compare' => '>=',
				'type'    => 'DECIMAL(3,2)',
			);
		}

		if ( count( $meta_query ) > 1 ) {
			$args['meta_query'] = $meta_query;
		}

		switch ( $orderby ) {
			case 'price':
				$args['meta_key'] = '_price';
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'ASC';
				break;
			case 'price-desc':
				$args['meta_key'] = '_price';
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				break;
			case 'date':
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;
			case 'popularity':
				$args['meta_key'] = 'total_sales';
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				break;
			default:
				$args['orderby'] = 'menu_order title';
				$args['order']   = 'ASC';
				break;
		}

		$query = new WP_Query( $args );

		ob_start();
		if ( $query->have_posts() ) {
			woocommerce_product_loop_start();
			while ( $query->have_posts() ) {
				$query->the_post();
				wc_get_template_part( 'content', 'product' );
			}
			woocommerce_product_loop_end();
		} else {
			echo '<div class="nexfilter-no-results">' .
				esc_html__( 'No products matched your selected filters.', 'nexfilter' ) .
				'</div>';
		}
		wp_reset_postdata();
		$html = ob_get_clean();

		$pagination   = self::render_pagination_html( $paged, (int) $query->max_num_pages );
		$total_found  = (int) $query->found_posts;
		if ( 0 === $total_found ) {
			$result_count = __( 'Showing 0 results', 'nexfilter' );
		} else {
			$first        = ( $per_page * ( $paged - 1 ) ) + 1;
			$last         = min( $total_found, $per_page * $paged );
			$result_count = sprintf(
				/* translators: 1: first result 2: last result 3: total results */
				__( 'Showing %1$d–%2$d of %3$d results', 'nexfilter' ),
				$first,
				$last,
				$total_found
			);
		}

		$response = array(
			'html'         => $html,
			'pagination'   => $pagination,
			'result_count' => $result_count,
			'found'        => $total_found,
			'max_pages'    => (int) $query->max_num_pages,
			'paged'        => $paged,
			'cache_hit'    => false,
		);

		NexFilter_Cache::set( $cache_key, array_merge( $response, array( 'cache_hit' => true ) ) );

		wp_send_json_success( $response );
	}
}
