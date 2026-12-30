<?php
/** Cancellando il plugin spariscono tabelle e opzioni: gli articoli non vengono mai toccati. */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}zw_stats_people" ); // phpcs:ignore
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}zw_stats_matches" ); // phpcs:ignore
foreach ( array( 'zw_stats_options', 'zw_stats_fixes', 'zw_stats_noair', 'zw_stats_factions', 'zw_stats_health', 'zw_stats_db', 'zw_stats_mailed' ) as $option ) {
	delete_option( $option );
}
