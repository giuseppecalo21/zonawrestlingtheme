<?php
/**
 * Archivio dei match: due tabelle riempite dai report pubblicati.
 */

defined( 'ABSPATH' ) || exit;

function zw_stats_options() {
	return wp_parse_args( get_option( 'zw_stats_options', array() ), array(
		'start'    => '2026-10-01', // Primo giorno contato (scelta di Giuseppe); vuoto = 1° gennaio dell'anno in corso.
		'mode'     => 'preview', // off | preview (solo chi gestisce il sito) | on.
		'category' => 'risultati',
		'min'      => 3,         // Sotto questo numero di match il box non esce.
		'email'    => '',        // Vuoto = nessun avviso via email.
	) );
}

function zw_stats_start() {
	$o = zw_stats_options();
	return $o['start'] ? $o['start'] : wp_date( 'Y' ) . '-01-01';
}

function zw_stats_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'zw_stats_' . $name;
}

function zw_stats_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . zw_stats_table( 'matches' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		post_id bigint(20) unsigned NOT NULL,
		line_no smallint(5) unsigned NOT NULL,
		line_id char(32) NOT NULL,
		fed varchar(8) NOT NULL,
		show_name varchar(120) NOT NULL,
		show_type varchar(8) NOT NULL,
		show_date date NOT NULL,
		date_ok tinyint(1) NOT NULL DEFAULT 1,
		status varchar(12) NOT NULL,
		outcome varchar(8) NOT NULL DEFAULT '',
		how varchar(40) NOT NULL DEFAULT '',
		label varchar(255) NOT NULL DEFAULT '',
		raw text NOT NULL,
		why varchar(255) NOT NULL DEFAULT '',
		sides longtext NOT NULL,
		unknown_names text NOT NULL,
		PRIMARY KEY  (id),
		KEY post_id (post_id),
		KEY show_date (show_date)
	) $charset;" );
	dbDelta( 'CREATE TABLE ' . zw_stats_table( 'people' ) . " (
		match_id bigint(20) unsigned NOT NULL,
		wkey varchar(100) NOT NULL,
		name varchar(120) NOT NULL,
		result char(1) NOT NULL,
		side tinyint(3) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (match_id,wkey),
		KEY wkey (wkey)
	) $charset;" );
	update_option( 'zw_stats_db', ZW_STATS_VERSION );
}

// Aggiornando il plugin da zip l'attivazione non riparte: le tabelle si controllano qui.
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'zw_stats_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'zw_stats_daily' );
	}
	if ( ZW_STATS_VERSION !== get_option( 'zw_stats_db' ) ) {
		zw_stats_install();
	}
}, 5 );

/** Varianti dei nomi: quelle del plugin più quelle confermate in bacheca. */
function zw_stats_aliases() {
	return (array) get_option( 'zw_stats_aliases', array() ) + zw_stats_default_aliases();
}

function zw_stats_context() {
	return array(
		'aliases'  => zw_stats_aliases(),
		'teams'    => zw_stats_default_teams(),
		'factions' => (array) get_option( 'zw_stats_factions', array() ),
	);
}

function zw_stats_forget( $post_id ) {
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . zw_stats_table( 'matches' ) . ' WHERE post_id = %d', $post_id ) ); // phpcs:ignore
	if ( $ids ) {
		$wpdb->query( 'DELETE FROM ' . zw_stats_table( 'people' ) . ' WHERE match_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' ); // phpcs:ignore
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . zw_stats_table( 'matches' ) . ' WHERE post_id = %d', $post_id ) ); // phpcs:ignore
	}
}

/** Il post è un report da contare? Restituisce i dati dello show o null. */
function zw_stats_post_show( $post ) {
	$o = zw_stats_options();
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || ! has_term( $o['category'], 'category', $post ) ) {
		return null;
	}
	$show = zw_stats_show( $post->post_title );
	if ( ! $show ) {
		return null;
	}
	$show['date_ok'] = true;
	if ( ! $show['date'] ) {
		$show['date'] = zw_stats_intro_date( $post->post_content, $post->post_date );
		if ( ! $show['date'] ) {
			$show['date']    = substr( $post->post_date, 0, 10 );
			$show['date_ok'] = false; // Giorno solo indicativo: non viene mai mostrato.
		}
	}
	return $show['date'] >= zw_stats_start() ? $show : null;
}

/** Legge (o rilegge) un report. Restituisce il numero di righe salvate. */
function zw_stats_index_post( $post, $learn = true ) {
	global $wpdb;
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$show = zw_stats_post_show( $post );
	if ( ! $show ) {
		zw_stats_forget( $post->ID );
		return 0;
	}

	$ctx   = zw_stats_context();
	$fixes = (array) get_option( 'zw_stats_fixes', array() );
	$lines = zw_stats_parse_report( $post->post_content, $ctx, $fixes );
	if ( $learn && zw_stats_learn( $lines ) ) {
		$lines = zw_stats_parse_report( $post->post_content, zw_stats_context(), $fixes );
	}

	$base = array(
		'post_id'   => $post->ID,
		'fed'       => $show['fed'],
		'show_name' => mb_substr( $show['show'], 0, 120 ),
		'show_type' => $show['type'],
		'show_date' => $show['date'],
		'date_ok'   => $show['date_ok'] ? 1 : 0,
	);
	if ( ! $lines ) {
		$lines = array( array( 'id' => md5( 'post' . $post->ID ), 'status' => 'nolist', 'outcome' => '', 'how' => '', 'label' => '', 'raw' => '', 'why' => 'Nel report non c’è un elenco puntato con i risultati', 'sides' => array(), 'unknown' => array() ) );
	}
	// Tutto o niente: chi apre una pagina mentre il report viene riletto non vede mai dati a metà.
	$wpdb->query( 'START TRANSACTION' );
	zw_stats_forget( $post->ID );
	foreach ( $lines as $n => $l ) {
		$wpdb->insert( zw_stats_table( 'matches' ), $base + array(
			'line_no'       => $n,
			'line_id'       => $l['id'],
			'status'        => $l['status'],
			'outcome'       => $l['outcome'],
			'how'           => mb_substr( $l['how'], 0, 40 ),
			'label'         => mb_substr( $l['label'], 0, 255 ),
			'raw'           => $l['raw'],
			'why'           => mb_substr( $l['why'], 0, 255 ),
			'sides'         => wp_json_encode( array_map( function ( $s ) {
				return array( 'people' => $s['people'], 'champ' => $s['champ'], 'open' => (bool) $s['unknown'], 'groups' => count( $s['teams'] ) );
			}, $l['sides'] ), JSON_UNESCAPED_UNICODE ),
			'unknown_names' => wp_json_encode( $l['unknown'], JSON_UNESCAPED_UNICODE ),
		) );
		$id = (int) $wpdb->insert_id;
		if ( 'ok' !== $l['status'] || ! $id ) {
			continue;
		}
		foreach ( $l['sides'] as $i => $side ) {
			foreach ( $side['people'] as $key => $name ) {
				$wpdb->insert( zw_stats_table( 'people' ), array(
					'match_id' => $id,
					'wkey'     => mb_substr( $key, 0, 100 ),
					'name'     => mb_substr( $name, 0, 120 ),
					'result'   => 'win' === $l['outcome'] ? ( 0 === $i ? 'w' : 'l' ) : 'd',
					'side'     => $i,
				) );
			}
		}
	}
	$wpdb->query( 'COMMIT' );
	return count( $lines );
}

/** Impara i gruppi citati con i componenti ("la Bloodline (Reigns, …)"): servono a capire chi può mancare quando il report scrive solo il nome del gruppo. */
function zw_stats_learn( $lines ) {
	$known = (array) get_option( 'zw_stats_factions', array() );
	$new   = $known;
	foreach ( $lines as $l ) {
		foreach ( isset( $l['teams'] ) ? $l['teams'] : array() as $key => $team ) {
			$old         = isset( $new[ $key ] ) ? $new[ $key ] : array( 'name' => $team['name'], 'members' => array() );
			$old['members'] += $team['members'];
			ksort( $old['members'] );
			$new[ $key ] = $old;
		}
	}
	ksort( $new );
	if ( $new === $known ) {
		return false;
	}
	update_option( 'zw_stats_factions', $new, false );
	return true;
}

/** Rilegge da zero tutti i report del periodo. */
function zw_stats_rebuild() {
	global $wpdb;
	$o   = zw_stats_options();
	$ids = get_posts( array(
		'category_name'    => $o['category'],
		'post_status'      => 'publish',
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'orderby'          => 'date',
		'order'            => 'ASC',
		'suppress_filters' => true,
		'date_query'       => array( array( 'after' => zw_stats_start(), 'inclusive' => true ) ),
	) );
	$fixes = (array) get_option( 'zw_stats_fixes', array() );
	delete_option( 'zw_stats_factions' );
	$lines = array();
	$posts = array();
	foreach ( $ids as $id ) { // Primo giro: impara i gruppi.
		$post = get_post( $id );
		if ( zw_stats_post_show( $post ) ) {
			$posts[] = $id;
			$lines   = array_merge( $lines, zw_stats_parse_report( $post->post_content, zw_stats_context(), $fixes ) );
		}
	}
	zw_stats_learn( $lines );
	$old = $wpdb->get_col( 'SELECT DISTINCT post_id FROM ' . zw_stats_table( 'matches' ) ); // phpcs:ignore
	foreach ( array_diff( $old, $posts ) as $gone ) {
		zw_stats_forget( $gone );
	}
	$n = 0;
	foreach ( $posts as $id ) { // Secondo giro: salva.
		$n += zw_stats_index_post( $id, false );
	}
	zw_stats_refresh_health();
	return array( 'reports' => count( $posts ), 'lines' => $n );
}

/*
 * Aggiornamento automatico. wp_after_insert_post parte quando categorie e tag sono già salvati,
 * anche dall'editor a blocchi (save_post arriverebbe troppo presto).
 */
add_action( 'wp_after_insert_post', function ( $post_id, $post ) {
	if ( 'post' !== $post->post_type || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	global $wpdb;
	$had = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . zw_stats_table( 'matches' ) . ' WHERE post_id = %d', $post_id ) ); // phpcs:ignore
	$is  = (bool) zw_stats_post_show( $post );
	if ( $had || $is ) {
		zw_stats_index_post( $post_id );
		zw_stats_refresh_health();
	}
}, 20, 2 );

add_action( 'deleted_post', function ( $post_id, $post = null ) {
	if ( ! $post || 'post' === $post->post_type ) {
		zw_stats_forget( $post_id );
	}
}, 10, 2 );

// Ogni notte rilegge tutto: corregge da solo ciò che dipende da report arrivati dopo.
add_action( 'zw_stats_daily', function () {
	zw_stats_rebuild();
	zw_stats_mail_alerts();
} );
