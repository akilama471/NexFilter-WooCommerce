<?php
/**
 * Uninstall handler for NexFilter.
 *
 * Cleans up plugin options and transients when uninstalled.
 *
 * @package NexFilter
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'nexfilter_settings' );
delete_option( 'nexfilter_cache_version' );

global $wpdb;
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_nf_v' ) . '%',
		$wpdb->esc_like( '_transient_timeout_nf_v' ) . '%'
	)
);
