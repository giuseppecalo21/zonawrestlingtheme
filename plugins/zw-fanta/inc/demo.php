<?php
/**
 * Giocatori finti per le prove (solo amministratori): riempiono classifiche, cinture e albo d'oro con le settimane già passate.
 * Si creano con admin/demo e si tolgono con admin/demo?via=1. I nomi cominciano tutti con "CPU", tranne quello da provare.
 */

defined( 'ABSPATH' ) || exit;

function zwf_demo( $start, $off = false ) {
	global $wpdb;
	foreach ( (array) get_option( 'zwf_demo', array() ) as $id ) {
		foreach ( array( 'cards', 'lineups', 'members', 'reigns' ) as $t ) {
			$wpdb->delete( zwf_table( $t ), array( 'player_id' => $id ) );
		}
		$wpdb->delete( zwf_table( 'players' ), array( 'id' => $id ) );
		$wpdb->delete( zwf_table( 'leagues' ), array( 'owner' => $id ) );
	}
	delete_option( 'zwf_demo' );
	if ( $off ) {
		return array( 'demo' => 0 );
	}
	$open = zwf_open_week();
	if ( ! preg_match( '/^\d{4}-W\d{2}$/', (string) $start ) || $start >= $open ) {
		return zwf_err( 'Serve la settimana da cui partire, per esempio 2026-W46.' );
	}
	$o          = zwf_options();
	$o['start'] = $start;
	update_option( 'zwf_options', $o );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . zwf_table( 'weeks' ) . ' WHERE week >= %s AND week < %s', $start, $open ) ); // phpcs:ignore
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . zwf_table( 'reigns' ) . ' WHERE week >= %s', $start ) ); // phpcs:ignore
	$GLOBALS['zwf_weeks'] = array();

	$ids  = array();
	$code = '';
	foreach ( array( 'Sfidante di prova', 'CPU Moonsault', 'CPU Suplex', 'CPU Lariat', 'CPU Piledriver', 'CPU Powerslam', 'CPU Chokeslam', 'CPU Dropkick', 'CPU Backbreaker', 'CPU Headlock', 'CPU Armdrag', 'CPU Splash' ) as $i => $name ) {
		$n = zwf_register( $name );
		if ( is_wp_error( $n ) ) {
			continue;
		}
		$id    = (int) $n['player']->id;
		$ids[] = $id;
		$code  = $i ? $code : $n['code'];
		for ( $x = 0; $x < 10 + $i % 4 * 5; $x++ ) {
			zwf_open_cards( $id );
		}
		$own = array_map( 'strval', array_keys( zwf_cards( $id ) ) );
		for ( $w = $start; $w <= $open; $w = zwf_week_add( $w, 1 ) ) {
			$row  = zwf_week_row( $w );
			$form = $row->tiers['form'];
			$luck = array();
			foreach ( $own as $k ) { // Chi guarda la forma e chi va a sentimento.
				$luck[ $k ] = ( isset( $form[ $k ] ) ? $form[ $k ] : 0 ) + random_int( 0, 4 + $i % 5 * 4 );
			}
			arsort( $luck );
			$team = array();
			foreach ( array_keys( $luck ) as $k ) {
				$left = ZWF_TEAM - count( $team ) - 1;
				if ( $left >= 0 && zwf_team_cost( array_merge( $team, array( (string) $k ) ), $row->tiers['tier'] ) + 10 * $left <= ZWF_CAP ) {
					$team[] = (string) $k;
				}
			}
			$picks = array();
			foreach ( $row->duels as $d ) {
				$picks[ $d['id'] ] = random_int( 0, 1 ) ? 'a' : 'b';
			}
			$wpdb->replace( zwf_table( 'lineups' ), array( 'player_id' => $id, 'week' => $w, 'team' => wp_json_encode( $team ), 'captain' => $team[0], 'picks' => wp_json_encode( (object) ( $w === $open ? array() : $picks ) ), 'detail' => '[]', 'charge' => '{}' ) );
		}
	}
	update_option( 'zwf_demo', $ids, false );
	if ( $ids ) {
		$p = (object) array( 'id' => $ids[0] );
		$l = zwf_league_create( $p, 'Spogliatoio ZW' );
		foreach ( array_slice( $ids, 1, 5 ) as $id ) {
			zwf_league_join( (object) array( 'id' => $id ), $l['code'] );
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . zwf_table( 'players' ) . ' SET coins = 95, packs = 2 WHERE id = %d', $ids[0] ) ); // phpcs:ignore
	}
	return array( 'demo' => count( $ids ), 'code' => $code );
}
