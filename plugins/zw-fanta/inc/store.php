<?php
/**
 * Tabelle e impostazioni.
 */

defined( 'ABSPATH' ) || exit;

function zwf_options() {
	return wp_parse_args( get_option( 'zwf_options', array() ), array(
		'mode'    => 'preview',      // off | preview (solo chi gestisce il sito) | on.
		'feds'    => array( 'WWE' ), // Con 'AEW' entrano anche i suoi wrestler.
		'start'   => '',             // Prima settimana che conta per la classifica ("2027-W02"); vuota = quella aperta all'attivazione.
		'season'  => 'Stagione 1',
		'exclude' => array( 'bronson reed' ), // Chi non deve comparire nel gioco.
		'stili'   => false,          // Prova degli stili: menu per cambiare grafica e personaggi.
		'floor'   => array(),        // Fascia minima: chiave => oro|argento|bronzo.
	) );
}

function zwf_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'zwf_' . $name;
}

function zwf_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . zwf_table( 'players' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(40) NOT NULL,
		secret char(64) NOT NULL,
		coins int(10) unsigned NOT NULL DEFAULT 0,
		packs int(10) unsigned NOT NULL DEFAULT 0,
		opened int(10) unsigned NOT NULL DEFAULT 0,
		streak smallint(5) unsigned NOT NULL DEFAULT 0,
		last_pack date DEFAULT NULL,
		season_points int(11) NOT NULL DEFAULT 0,
		created datetime NOT NULL,
		seen date DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY secret (secret),
		UNIQUE KEY name (name),
		KEY season_points (season_points)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . zwf_table( 'cards' ) . " (
		player_id bigint(20) unsigned NOT NULL,
		wkey varchar(100) NOT NULL,
		copies smallint(5) unsigned NOT NULL DEFAULT 1,
		PRIMARY KEY  (player_id,wkey)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . zwf_table( 'lineups' ) . " (
		player_id bigint(20) unsigned NOT NULL,
		week char(8) NOT NULL,
		team text NOT NULL,
		captain varchar(100) NOT NULL DEFAULT '',
		picks text NOT NULL,
		points int(11) NOT NULL DEFAULT 0,
		detail text NOT NULL,
		charge text NOT NULL,
		paid tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (player_id,week),
		KEY week (week,points)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . zwf_table( 'weeks' ) . " (
		week char(8) NOT NULL,
		final tinyint(1) NOT NULL DEFAULT 0,
		tiers longtext NOT NULL,
		duels text NOT NULL,
		card text NOT NULL,
		PRIMARY KEY  (week)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . zwf_table( 'leagues' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(40) NOT NULL,
		code char(6) NOT NULL,
		owner bigint(20) unsigned NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY code (code)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . zwf_table( 'members' ) . " (
		league_id bigint(20) unsigned NOT NULL,
		player_id bigint(20) unsigned NOT NULL,
		PRIMARY KEY  (league_id,player_id),
		KEY player_id (player_id)
	) $c;" );
	dbDelta( 'CREATE TABLE ' . zwf_table( 'reigns' ) . " (
		league_id bigint(20) unsigned NOT NULL,
		week char(8) NOT NULL,
		player_id bigint(20) unsigned NOT NULL,
		points int(11) NOT NULL DEFAULT 0,
		PRIMARY KEY  (league_id,week)
	) $c;" );
	$o = get_option( 'zwf_options', array() );
	if ( empty( $o['start'] ) ) {
		$o['start'] = zwf_open_week();
		update_option( 'zwf_options', $o );
	}
	update_option( 'zwf_db', ZW_FANTA_VERSION );
	if ( ! wp_next_scheduled( 'zwf_hourly' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'zwf_hourly' );
	}
}

add_action( 'init', function () {
	if ( ZW_FANTA_VERSION !== get_option( 'zwf_db' ) ) {
		zwf_install();
	}
}, 6 );

/** ZW Statistiche c'è ed è attivo? Senza, il gioco resta fermo ma non rompe nulla. */
function zwf_ready() {
	return function_exists( 'zw_stats_table' ) && function_exists( 'zw_stats_health' );
}

/** Blocco a livello di database: due visite insieme non fanno due volte lo stesso lavoro. */
function zwf_lock( $name, $wait = 0 ) {
	global $wpdb;
	return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', DB_NAME . '.' . $wpdb->prefix . 'zwf.' . $name, $wait ) );
}

function zwf_unlock( $name ) {
	global $wpdb;
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', DB_NAME . '.' . $wpdb->prefix . 'zwf.' . $name ) );
}
