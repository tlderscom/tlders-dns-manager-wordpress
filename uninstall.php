<?php
/**
 * TLDers DNS Manager uninstall.
 *
 * Settings are kept unless "Delete a TLDers plugin's data when the plugin is deleted" is ticked on the TLDers dashboard.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;


if ( ! get_option( 'tlders_delete_data' ) ) {
	return;
}

global $wpdb;
delete_option( 'tlders_dns' );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%tlders\\_dns\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
