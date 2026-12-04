<?php
/**
 * Object Cache & Transient Manager for NexFilter.
 *
 * Automatically leverages Redis or Memcached when an external object cache
 * drop-in is active, falling back to WordPress Transients otherwise.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Cache {

	const CACHE_GROUP = 'nexfilter';
	const VERSION_KEY = 'nexfilter_cache_version';

	/**
	 * Register cache invalidation hooks.
	 */
	public static function init(): void {
		add_action( 'save_post_product', array( __CLASS__, 'bump_version' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'bump_version' ) );
		add_action( 'woocommerce_delete_product', array( __CLASS__, 'bump_version' ) );
		add_action( 'edited_term', array( __CLASS__, 'bump_version' ) );
		add_action( 'created_term', array( __CLASS__, 'bump_version' ) );
		add_action( 'delete_term', array( __CLASS__, 'bump_version' ) );
	}

	/**
	 * Detect active cache backend (Redis, Memcached, or Transients).
	 *
	 * @return string
	 */
	public static function get_backend_name(): string {
		if ( wp_using_ext_object_cache() ) {
			if ( class_exists( 'Redis' ) && ( defined( 'WP_REDIS_VERSION' ) || class_exists( 'WP_Redis' ) || function_exists( 'wp_redis_get_info' ) ) ) {
				return 'Redis (Object Cache)';
			}
			if ( class_exists( 'Memcached' ) || class_exists( 'Memcache' ) ) {
				return 'Memcached (Object Cache)';
			}
			return 'External Object Cache';
		}

		return 'WordPress Transients (DB)';
	}

	/**
	 * Get current cache version for key busting.
	 *
	 * @return int
	 */
	public static function get_version(): int {
		$ver = get_option( self::VERSION_KEY, 1 );
		return absint( $ver ) ?: 1;
	}

	/**
	 * Bump cache version to invalidate all cached filter results.
	 */
	public static function bump_version(): void {
		update_option( self::VERSION_KEY, self::get_version() + 1, false );
	}

	/**
	 * Build a versioned cache key.
	 *
	 * @param string $key Raw key.
	 * @return string
	 */
	private static function build_key( string $key ): string {
		return 'nf_v' . self::get_version() . '_' . md5( $key );
	}

	/**
	 * Retrieve a cached value.
	 *
	 * @param string $key Cache key.
	 * @return mixed|false
	 */
	public static function get( string $key ) {
		$settings = get_option( 'nexfilter_settings', array() );
		if ( empty( $settings['enable_cache'] ) ) {
			return false;
		}

		$full_key = self::build_key( $key );

		if ( wp_using_ext_object_cache() ) {
			return wp_cache_get( $full_key, self::CACHE_GROUP );
		}

		return get_transient( $full_key );
	}

	/**
	 * Store a value in cache.
	 *
	 * @param string $key   Cache key.
	 * @param mixed  $value Value to store.
	 * @param int    $ttl   Optional TTL in seconds.
	 * @return bool
	 */
	public static function set( string $key, $value, int $ttl = 0 ): bool {
		$settings = get_option( 'nexfilter_settings', array() );
		if ( empty( $settings['enable_cache'] ) ) {
			return false;
		}

		if ( $ttl <= 0 ) {
			$ttl = ! empty( $settings['cache_ttl'] ) ? absint( $settings['cache_ttl'] ) : 3600;
		}

		$full_key = self::build_key( $key );

		if ( wp_using_ext_object_cache() ) {
			return wp_cache_set( $full_key, $value, self::CACHE_GROUP, $ttl );
		}

		return set_transient( $full_key, $value, $ttl );
	}
}
