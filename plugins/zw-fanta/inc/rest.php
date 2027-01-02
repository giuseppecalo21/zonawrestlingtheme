<?php
/**
 * API del gioco: /wp-json/zw-fanta/v1/…
 * Tutto ciò che riguarda un giocatore passa in POST con il codice nell'intestazione X-ZWF: così né Varnish né il browser lo tengono in cache.
 */

defined( 'ABSPATH' ) || exit;

function zwf_visible() {
	$m = zwf_options()['mode'];
	return zwf_ready() && ( 'on' === $m || ( 'preview' === $m && current_user_can( 'edit_others_posts' ) ) );
}

/** Freno alle raffiche. Dietro un proxy che non passa l'indirizzo del visitatore il limite non si applica: bloccherebbe tutti. */
function zwf_throttle( $what, $max, $ttl ) {
	$ip = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? trim( explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'] )[0] ) : ( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		return true;
	}
	$key = 'zwf_t_' . substr( md5( wp_salt() . $what . $ip ), 0, 20 );
	$n   = (int) get_transient( $key );
	set_transient( $key, $n + 1, $ttl );
	return $n < $max;
}

/** Lo stato completo di un giocatore. */
function zwf_me( $p ) {
	global $wpdb;
	$p     = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . zwf_table( 'players' ) . ' WHERE id = %d', $p->id ) ); // phpcs:ignore
	$open  = zwf_open_week();
	$live  = zwf_week_add( $open, -1 );
	$next  = zwf_current_lineup( $p->id, $open );
	$now   = zwf_lineup( $p->id, $live );
	return array(
		'name'    => $p->name,
		'coins'   => (int) $p->coins,
		'packs'   => (int) $p->packs,
		'daily'   => $p->last_pack !== zwf_today(),
		'streak'  => $p->last_pack >= gmdate( 'Y-m-d', strtotime( zwf_today() . ' 12:00 UTC' ) - DAY_IN_SECONDS ) ? (int) $p->streak : 0,
		'season'  => (int) $p->season_points + ( $now && ! $now->paid ? $now->points : 0 ),
		'cards'   => (object) zwf_cards( $p->id ),
		'team'    => $next->team,
		'captain' => $next->captain,
		'picks'   => (object) $next->picks,
		'charge'  => (object) ( $now ? $now->charge : array() ),
		'live'    => $now ? array( 'team' => $now->team, 'captain' => $now->captain, 'picks' => (object) $now->picks, 'points' => $now->points, 'detail' => $now->detail ) : null,
		'leagues' => zwf_my_leagues( $p->id ),
	);
}

add_action( 'rest_api_init', function () {
	$ns    = 'zw-fanta/v1';
	$reply = function ( $data ) {
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$r = new WP_REST_Response( $data );
		$r->header( 'Cache-Control', 'no-store, private' );
		return $r;
	};
	register_rest_route( $ns, '/world', array(
		'methods'             => 'GET',
		'permission_callback' => 'zwf_visible',
		'callback'            => function () {
			zwf_maybe_tick();
			$r = new WP_REST_Response( array( 'now' => time() ) + zwf_world() );
			$r->header( 'Cache-Control', 'on' === zwf_options()['mode'] ? 'public, max-age=60' : 'no-store, private' );
			return $r;
		},
	) );
	register_rest_route( $ns, '/new', array(
		'methods'             => 'POST',
		'permission_callback' => 'zwf_visible',
		'callback'            => function ( $r ) use ( $reply ) {
			if ( ! zwf_throttle( 'new', 8, HOUR_IN_SECONDS ) ) {
				return zwf_err( 'Troppe iscrizioni da questa connessione: riprova tra un’ora.', 429 );
			}
			$n = zwf_register( $r['name'] );
			return $reply( is_wp_error( $n ) ? $n : array( 'code' => $n['code'], 'me' => zwf_me( $n['player'] ) ) );
		},
	) );
	$player = array(
		'me'     => function () { return array(); },
		'pack'   => function ( $p ) { return zwf_open_pack( $p ); },
		'team'   => function ( $p, $r ) { return zwf_save_lineup( $p, $r['team'], $r['captain'] ); },
		'pick'   => function ( $p, $r ) { return zwf_save_pick( $p, (string) $r['id'], (string) $r['choice'] ); },
		'buy'    => function ( $p, $r ) { return zwf_buy( $p, (string) $r['what'] ); },
		'arcade' => function ( $p, $r ) { return zwf_arcade( $p, $r['team'], $r['captain'] ); },
		'league' => function ( $p, $r ) { return $r['code'] ? zwf_league_join( $p, $r['code'] ) : zwf_league_create( $p, $r['name'] ); },
		'rank'   => function ( $p, $r ) { return zwf_ranking( (int) $r['league'], $p->id ); },
	);
	foreach ( $player as $path => $fn ) {
		register_rest_route( $ns, "/$path", array(
			'methods'             => 'POST',
			'permission_callback' => 'zwf_visible',
			'callback'            => function ( $r ) use ( $fn, $path, $reply ) {
				$p = zwf_player_by_code( $r->get_header( 'X-ZWF' ) );
				if ( ! $p ) {
					return zwf_throttle( 'bad', 30, HOUR_IN_SECONDS ) ? zwf_err( 'Codice non valido.', 401 ) : zwf_err( 'Troppi tentativi: riprova tra un’ora.', 429 );
				}
				$out = $fn( $p, $r );
				if ( is_wp_error( $out ) ) {
					return $out;
				}
				return $reply( in_array( $path, array( 'rank', 'arcade' ), true ) ? $out : array( 'res' => $out, 'me' => zwf_me( $p ) ) );
			},
		) );
	}
	// Gestione: conteggio immediato e impostazioni.
	register_rest_route( $ns, '/admin/(?P<what>tick|options|status|delete-player|demo|looks)', array(
		'methods'             => array( 'GET', 'POST' ),
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function ( $r ) use ( $reply ) {
			return $reply( zwf_admin_do( $r['what'], $r ) );
		},
	) );
} );

/** Azioni comuni a bacheca e API. */
function zwf_admin_do( $what, $a ) {
	global $wpdb;
	if ( 'options' === $what ) {
		$o = zwf_options();
		if ( in_array( $a['mode'], array( 'off', 'preview', 'on' ), true ) ) {
			$o['mode'] = $a['mode'];
		}
		if ( preg_match( '/^\d{4}-W\d{2}$/', (string) $a['start'] ) ) {
			$o['start'] = $a['start'];
		}
		if ( is_string( $a['season'] ) && '' !== $a['season'] ) {
			$name = sanitize_text_field( $a['season'] );
			if ( $name !== $o['season'] ) { // Stagione nuova: riparte solo la classifica. Album, gettoni e cinture restano.
				$wpdb->query( 'UPDATE ' . zwf_table( 'players' ) . ' SET season_points = 0' ); // phpcs:ignore
			}
			$o['season'] = $name;
		}
		if ( isset( $a['stili'] ) ) {
			$o['stili'] = (bool) $a['stili'];
		}
		if ( null !== $a['exclude'] ) {
			$list         = is_array( $a['exclude'] ) ? $a['exclude'] : preg_split( '/\R/u', (string) $a['exclude'] );
			$o['exclude'] = array_values( array_filter( array_map( 'zw_stats_key', $list ) ) );
		}
		if ( null !== $a['feds'] ) {
			$o['feds'] = array_values( array_intersect( array( 'WWE', 'AEW' ), (array) $a['feds'] ) );
			$o['feds'] = $o['feds'] ? $o['feds'] : array( 'WWE' );
		}
		if ( null !== $a['floor'] ) {
			$o['floor'] = array();
			foreach ( is_array( $a['floor'] ) ? $a['floor'] : array() as $k => $t ) {
				if ( isset( zwf_tiers()[ $t ] ) ) {
					$o['floor'][ zw_stats_key( $k ) ] = $t;
				}
			}
		}
		update_option( 'zwf_options', $o );
		delete_option( 'zwf_world' );
	}
	if ( 'looks' === $what ) { // Immagini degli stili in prova: si richiama finché "left" non è zero.
		return zwf_looks_fill();
	}
	if ( 'delete-player' === $what ) {
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . zwf_table( 'players' ) . ' WHERE name = %s', (string) $a['name'] ) ); // phpcs:ignore
		foreach ( $id ? array( 'cards', 'lineups', 'members', 'reigns' ) : array() as $t ) {
			$wpdb->delete( zwf_table( $t ), array( 'player_id' => $id ) );
		}
		return array( 'deleted' => $id ? (int) $wpdb->delete( zwf_table( 'players' ), array( 'id' => $id ) ) : 0 );
	}
	$demo = array();
	if ( 'demo' === $what ) {
		$demo = zwf_demo( (string) $a['start'], (bool) $a['via'] );
		if ( is_wp_error( $demo ) ) {
			return $demo;
		}
	}
	$ok = zwf_tick();
	$w  = zwf_world();
	return $demo + array(
		'ticked'  => $ok,
		'options' => zwf_options(),
		'players' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . zwf_table( 'players' ) ), // phpcs:ignore
		'open'    => $w['open'],
		'live'    => $w['live'],
		'final'   => $w['final'],
		'roster'  => count( $w['roster'] ),
		'missing' => array_values( array_map( function ( $r ) { return $r['n']; }, array_filter( $w['roster'], function ( $r ) { return $r['m']; } ) ) ),
	);
}
