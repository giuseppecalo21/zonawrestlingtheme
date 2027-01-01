<?php
/** Disinstallazione: via tabelle, impostazioni e immagini create dal gioco. */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
foreach ( array( 'players', 'cards', 'lineups', 'weeks', 'leagues', 'members', 'reigns' ) as $t ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}zwf_$t" ); // phpcs:ignore
}
foreach ( array( 'zwf_options', 'zwf_db', 'zwf_world', 'zwf_ticked', 'zwf_characters', 'zwf_demo' ) as $o ) {
	delete_option( $o );
}
$dir = wp_upload_dir()['basedir'] . '/zw-fanta';
foreach ( glob( "$dir/*.png" ) ?: array() as $f ) {
	wp_delete_file( $f );
}
