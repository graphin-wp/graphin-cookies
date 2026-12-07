<?php
// Suppression complète des réglages et du registre. Les pages (politique de cookies, confidentialité) sont conservées.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function gcook_uninstall_site() {
	global $wpdb;
	delete_option( 'gcook_settings' );
	delete_option( 'gcook_db_version' );
	delete_option( 'gcook_migrated_cn' );
	delete_option( 'gcook_policy_updated' );
	delete_transient( 'gcook_cn_deactivated' );
	wp_clear_scheduled_hook( 'gcook_purge_log' );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}gcook_log" ); // phpcs:ignore
}

if ( is_multisite() ) {
	$sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $sites as $site_id ) {
		switch_to_blog( $site_id );
		gcook_uninstall_site();
		restore_current_blog();
	}
} else {
	gcook_uninstall_site();
}
delete_site_transient( 'gcook_gh_release' );
delete_site_transient( 'ggh_' . substr( md5( 'graphin-wp/graphin-cookies' ), 0, 12 ) );
