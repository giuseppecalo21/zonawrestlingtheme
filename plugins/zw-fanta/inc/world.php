<?php
/**
 * Il "mondo" uguale per tutti: roster, prezzi, punti per settimana, duelli, campioni. Si ricava dalle tabelle di ZW Statistiche.
 */

defined( 'ABSPATH' ) || exit;

/** Match letti dai report, divisi per settimana. */
function zwf_matches() {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	global $wpdb;
	$memo = array();
	if ( ! zwf_ready() ) {
		return $memo;
	}
	$o    = zwf_options();
	$h    = zw_stats_health();
	$skip = array_map( 'intval', isset( $h['duplicates'] ) ? (array) $h['duplicates'] : array() );
	$in   = implode( ',', array_fill( 0, count( $o['feds'] ), '%s' ) );
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, show_name, show_type, show_date, status, outcome, raw, sides FROM ' . zw_stats_table( 'matches' ) . " WHERE status IN ('ok','battle') AND fed IN ($in) ORDER BY show_date, post_id, line_no", $o['feds'] ) ); // phpcs:ignore
	foreach ( $rows as $r ) {
		if ( in_array( (int) $r->post_id, $skip, true ) ) {
			continue;
		}
		$memo[ zwf_week( $r->show_date ) ][] = array(
			'post'    => (int) $r->post_id,
			'show'    => $r->show_name,
			'type'    => $r->show_type,
			'date'    => $r->show_date,
			'status'  => $r->status,
			'outcome' => $r->outcome,
			'raw'     => $r->raw,
			'sides'   => (array) json_decode( $r->sides, true ),
		);
	}
	return $memo;
}

/**
 * Punti, episodi, roster e campioni.
 *
 * @return array [ points => [settimana => [chiave => punti]], log => [settimana => [chiave => [episodi]]], names, champs, count ].
 */
function zwf_facts() {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	$f     = array( 'points' => array(), 'log' => array(), 'names' => array(), 'champs' => array(), 'count' => array() );
	$names = array();
	foreach ( zwf_matches() as $week => $list ) {
		$f['points'][ $week ] = array();
		foreach ( $list as $m ) {
			$fresh = false;
			foreach ( zwf_match_points( $m ) as $k => $p ) {
				$k     = (string) $k;
				$flag  = ! array_filter( array_slice( $m['sides'], 1 ), function ( $s ) { return ! empty( $s['champ'] ); } );
				$fresh = $fresh || ( 'new' === $p['title'] && $flag && ! preg_match( '/crown jewel/iu', $m['raw'] ) );
				if ( ! empty( $p['byname'] ) ) {
					$k       = zw_stats_key( $p['name'] );
					$aliases = zw_stats_aliases();
					$k       = isset( $aliases[ $k ] ) ? $aliases[ $k ] : $k;
				}
				$f['points'][ $week ][ $k ] = ( isset( $f['points'][ $week ][ $k ] ) ? $f['points'][ $week ][ $k ] : 0 ) + $p['pts'];
				$f['log'][ $week ][ $k ][]  = array( 'show' => $m['show'], 'date' => $m['date'], 'pts' => $p['pts'], 'why' => implode( ', ', $p['why'] ), 'post' => $m['post'] );
				$names[ $k ][ $p['name'] ]  = ( isset( $names[ $k ][ $p['name'] ] ) ? $names[ $k ][ $p['name'] ] : 0 ) + 1;
				$f['count'][ $k ]           = ( isset( $f['count'][ $k ] ) ? $f['count'][ $k ] : 0 ) + 1;
				if ( $p['title'] && ! preg_match( '/crown jewel/iu', $m['raw'] ) ) {
					$mine = array();
					foreach ( $m['sides'] as $s ) {
						$mine = isset( $s['people'][ $k ] ) ? array_map( 'strval', array_keys( (array) $s['people'] ) ) : $mine;
					}
					$f['champs'][ $k ] = $mine;
					foreach ( $f['champs'] as $x => $team ) { // Compagno sostituito (infortunio): il titolo di coppia non è più suo.
						if ( ! in_array( (string) $x, $mine, true ) && count( $team ) > 1 && array_intersect( $team, $mine ) ) {
							unset( $f['champs'][ $x ] );
						}
					}
				}
			}
			// Chi era campione e ha perso un match titolato non lo è più (nei match a più persone il report non distingue: meglio togliere che inventare).
			if ( 'win' === $m['outcome'] && ! zwf_keeps_title( $m['raw'] ) && preg_match( '/championship|titol|\btitle\b/iu', $m['raw'] ) ) {
				foreach ( array_slice( $m['sides'], 1 ) as $s ) {
					// Anche quando il report non segna (c): chi perde contro un nuovo campione il titolo non ce l'ha più.
					foreach ( ! empty( $s['champ'] ) || $fresh ? (array) $s['people'] : array() as $k => $n ) {
						unset( $f['champs'][ $k ] );
					}
				}
			}
		}
	}
	foreach ( $names as $k => $n ) { // Il nome scritto più spesso; a parità, quello non tutto maiuscolo.
		uksort( $n, function ( $a, $b ) use ( $n ) {
			return $n[ $b ] - $n[ $a ] ?: ( mb_strtoupper( $a ) === $a ) - ( mb_strtoupper( $b ) === $b );
		} );
		$f['names'][ $k ] = (string) key( $n );
	}
	$memo = $f;
	return $f;
}

/** Chi è nel gioco: almeno due match nel periodo contato, oppure un personaggio già pronto e almeno un match. */
function zwf_roster() {
	$o     = zwf_options();
	$f     = zwf_facts();
	$chars = zwf_characters();
	$out   = array();
	foreach ( $f['count'] as $k => $n ) {
		if ( ( $n >= 2 || isset( $chars[ $k ] ) ) && ! in_array( (string) $k, $o['exclude'], true ) ) {
			$out[] = (string) $k;
		}
	}
	sort( $out );
	return $out;
}

/** Tre duelli, al massimo uno di NXT: così chi segue solo Raw e SmackDown sa di chi si parla. */
function zwf_week_duels( $week, $roster, $f, $weeks, $form ) {
	$nxt    = array();
	$chars  = zwf_characters();
	$roster = array_values( array_filter( $roster, function ( $k ) use ( $chars ) { return isset( $chars[ $k ] ); } ) ); // Niente sagome.
	foreach ( array_slice( $weeks, -6 ) as $w ) {
		foreach ( isset( $f['log'][ $w ] ) ? $f['log'][ $w ] : array() as $k => $list ) {
			foreach ( $list as $e ) {
				$nxt[ $k ] = ( isset( $nxt[ $k ] ) ? $nxt[ $k ] : 0 ) + ( 'NXT' === $e['show'] ? 1 : -1 );
			}
		}
	}
	$is  = array_values( array_filter( $roster, function ( $k ) use ( $nxt ) { return isset( $nxt[ $k ] ) && $nxt[ $k ] > 0; } ) );
	$out = array_merge( zwf_make_duels( $week, array_values( array_diff( $roster, $is ) ), $f['points'], $weeks, $form, 2 ), zwf_make_duels( $week, $is, $f['points'], $weeks, $form, 1 ) );
	foreach ( $out as $i => $d ) {
		$out[ $i ]['id'] = 'd' . $i;
	}
	return $out;
}

/** Una settimana di gioco. Prezzi e duelli si fissano quando la settimana si apre e non cambiano più. */
function zwf_week_row( $week ) {
	global $wpdb;
	global $zwf_weeks; // Memoria della richiesta: la svuota chi chiude la settimana.
	if ( isset( $zwf_weeks[ $week ] ) ) {
		return $zwf_weeks[ $week ];
	}
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . zwf_table( 'weeks' ) . ' WHERE week = %s', $week ) ); // phpcs:ignore
	if ( ! $row ) {
		$o      = zwf_options();
		$f      = zwf_facts();
		$roster = zwf_roster();
		if ( ! $roster ) {
			return (object) array( 'week' => $week, 'final' => 0, 'tiers' => array( 'form' => array(), 'tier' => array() ), 'duels' => array(), 'card' => array() );
		}
		$weeks = array_values( array_filter( array_keys( $f['points'] ), function ( $w ) use ( $week ) { return $w < $week; } ) );
		$mk    = zwf_market( $roster, $f['points'], $weeks, $o['floor'] );
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . zwf_table( 'weeks' ) . ' (week, final, tiers, duels, card) VALUES (%s, 0, %s, %s, %s)', // phpcs:ignore
			$week, wp_json_encode( $mk ), wp_json_encode( zwf_week_duels( $week, $roster, $f, $weeks, $mk['form'] ) ), '[]' ) );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . zwf_table( 'weeks' ) . ' WHERE week = %s', $week ) ); // phpcs:ignore
	}
	foreach ( array( 'tiers', 'duels', 'card' ) as $c ) {
		$row->$c = (array) json_decode( $row->$c, true );
	}
	$zwf_weeks[ $week ] = $row;
	return $row;
}

/** La settimana è finita e i report ci sono tutti? Dopo il giovedì successivo si chiude comunque. */
function zwf_week_complete( $week ) {
	$next = zwf_lock_time( zwf_week_add( $week, 1 ) ); // Lunedì dopo, ore 20.
	if ( time() < $next ) {
		return false;
	}
	if ( time() > $next + 2 * DAY_IN_SECONDS + 16 * HOUR_IN_SECONDS ) {
		return true;
	}
	$h   = zw_stats_health();
	$end = gmdate( 'Y-m-d', strtotime( $week . '-7 12:00 UTC' ) );
	foreach ( zwf_options()['feds'] as $fed ) {
		if ( empty( $h['until'][ $fed ] ) || $h['until'][ $fed ] < gmdate( 'Y-m-d', strtotime( $end ) - 2 * DAY_IN_SECONDS ) ) {
			return false;
		}
	}
	return true;
}

/** Dati pubblici per il gioco. In cache finché non cambia qualcosa, al massimo mezz'ora. */
function zwf_world( $fresh = false ) {
	$open = zwf_open_week();
	$w    = get_option( 'zwf_world' );
	if ( ! $fresh && is_array( $w ) && $w['open'] === $open && $w['v'] === ZW_FANTA_VERSION && time() - $w['built'] < 30 * MINUTE_IN_SECONDS ) {
		return $w;
	}
	$f     = zwf_facts();
	$row   = zwf_week_row( $open );
	$live  = zwf_week_add( $open, -1 );
	$lrow  = zwf_week_row( $live );
	$chars = zwf_characters();
	$weeks = array_slice( array_keys( $f['points'] ), -6 );
	$tiers = zwf_tiers();
	$ros   = array();
	foreach ( zwf_roster() as $k ) {
		$t     = isset( $row->tiers['tier'][ $k ] ) ? $row->tiers['tier'][ $k ] : 'grigio';
		$old   = isset( $lrow->tiers['tier'][ $k ] ) ? $lrow->tiers['tier'][ $k ] : $t;
		$has   = isset( $chars[ $k ] );
		$champ = isset( $f['champs'][ $k ] );
		$rec   = $has ? $chars[ $k ] : zwf_mystery();
		$ros[ $k ] = array(
			'n'  => $f['names'][ $k ],
			't'  => $t,
			'c'  => $tiers[ $t ]['cost'],
			'tr' => $tiers[ $t ]['cost'] <=> $tiers[ $old ]['cost'], // 1 = rincarato, -1 = sceso.
			'f'  => array_map( function ( $x ) use ( $f, $k ) { return isset( $f['points'][ $x ][ $k ] ) ? $f['points'][ $x ][ $k ] : null; }, $weeks ),
			'i'  => $has ? zwf_sprite( $k, $rec, $champ ? 'belt' : '' ) : zwf_sprite( 'mistero', $rec, 'shadow' ),
			'i2' => $has ? zwf_sprite( $k, $rec, 'p2' ) : '',
			'ch' => $champ ? 1 : 0,
			'm'  => $has ? 0 : 1,
			'l'  => isset( $f['log'][ $live ][ $k ] ) ? $f['log'][ $live ][ $k ] : array(),
		);
	}
	$final = (bool) $lrow->final;
	$pts   = isset( $f['points'][ $live ] ) ? $f['points'][ $live ] : array();
	$lm    = zwf_matches();
	$lm    = isset( $lm[ $live ] ) ? $lm[ $live ] : array();
	$w     = array(
		'v'      => ZW_FANTA_VERSION,
		'built'  => time(),
		'season' => zwf_options()['season'],
		'open'   => $open,
		'lock'   => zwf_lock_time( $open ),
		'live'   => $live,
		'final'  => $final,
		'weeks'  => $weeks,
		'tiers'  => array_map( function ( $t ) { unset( $t['weight'], $t['share'] ); return $t; }, $tiers ),
		'cap'    => ZWF_CAP,
		'feds'   => zwf_options()['feds'],
		'pack'   => 50,
		'roster' => $ros,
		'duels'  => $row->duels,
		'card'   => $row->card,
		'ldue'   => array_map( function ( $d ) use ( $pts, $final ) { return $d + array( 'r' => zwf_duel_result( $d, $pts, $final ), 'pa' => isset( $pts[ $d['a'] ] ) ? $pts[ $d['a'] ] : 0, 'pb' => isset( $pts[ $d['b'] ] ) ? $pts[ $d['b'] ] : 0 ); }, $lrow->duels ),
		'lcard'  => array_map( function ( $c ) use ( $lm ) { return $c + array( 'r' => zwf_card_result( $c, $lm ) ); }, $lrow->card ),
		'shows'  => array_values( array_unique( array_map( function ( $m ) { return $m['show']; }, $lm ) ) ),
		'past'   => count( array_filter( array_keys( $f['points'] ), function ( $x ) use ( $live ) { return $x < $live; } ) ),
	);
	update_option( 'zwf_world', $w, false );
	return $w;
}
