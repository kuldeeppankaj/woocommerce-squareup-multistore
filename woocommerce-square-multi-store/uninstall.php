<?php
/**
 * Uninstall routine.
 *
 * Removes the configuration this plugin created. It deliberately leaves
 * WooCommerce orders, products, customers and the Square payment metadata
 * recorded on past orders untouched: that metadata is what ties a WooCommerce
 * order to the Square payment that settled it, and deleting it would make
 * historical reconciliation and refunds impossible. Remote Square accounts,
 * payments and refunds are never touched.
 *
 * @package WooCommerce_Square_Multi_Store
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the plugin's data from the current site.
 *
 * @return void
 */
function wqms_uninstall_site() {
	global $wpdb;

	$options = array(
		'woocommerce_wqms_square_settings',
		'wqms_stores',
		'wqms_accounts',
		'wqms_version',
		'wqms_price_index_version',
		'wqms_postcode_index',
		'wqms_postcode_index_meta',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// The store price index is created by this plugin, so it goes with it.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'wqms_store_price' );

	// The payment log is created by this plugin too, so it goes with it.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'wqms_payment_log' );
	delete_option( 'wqms_payment_log_db_version' );
	wp_clear_scheduled_hook( 'wqms_payment_log_cleanup' );

	// The sync log is this plugin's too.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'wqms_sync_log' );
	delete_option( 'wqms_sync_log_db_version' );
	wp_clear_scheduled_hook( 'wqms_sync_log_cleanup' );

	wp_clear_scheduled_hook( 'wqms_token_maintenance' );

	// Remove the role this plugin created. Core roles were never modified.
	remove_role( 'wqms_store_owner' );
	$administrator = get_role( 'administrator' );
	if ( $administrator ) {
		$administrator->remove_cap( 'wqms_manage_own_store' );
		$administrator->remove_cap( 'wqms_view_payment_logs' );
	}

	// Remove the plugin's transients, including their timeout companions.
	$prefixes = array( 'wqms_oauth_', 'wqms_locations_', 'wqms_notices_', 'wqms_evt_', 'wqms_refresh_lock_' );

	foreach ( $prefixes as $prefix ) {
		$like = $wpdb->esc_like( '_transient_' . $prefix ) . '%';
		$keys = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		foreach ( $keys as $key ) {
			delete_transient( substr( $key, strlen( '_transient_' ) ) );
		}
	}

	wp_cache_flush();
}

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		wqms_uninstall_site();
		restore_current_blog();
	}
} else {
	wqms_uninstall_site();
}
