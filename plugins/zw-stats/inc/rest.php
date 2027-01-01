<?php
/**
 * API per chi gestisce il sito: /wp-json/zw-stats/v1/…
 */

defined( 'ABSPATH' ) || exit;

/** Azioni comuni a bacheca e API. */
function zw_stats_do( $action, $args ) {
	switch ( $action ) {
		case 'options':
			$o = zw_stats_options();
			if ( isset( $args['start'] ) && ( '' === $args['start'] || preg_match( '/^\d{4}-\d{2}-\d{2}$/', $args['start'] ) ) ) {
				$o['start'] = $args['start'];
			}
			if ( isset( $args['mode'] ) && in_array( $args['mode'], array( 'off', 'preview', 'on' ), true ) ) {
				$o['mode'] = $args['mode'];
			}
			if ( isset( $args['min'] ) ) {
				$o['min'] = max( 1, (int) $args['min'] );
			}
			if ( isset( $args['email'] ) ) {
				$o['email'] = sanitize_email( $args['email'] );
			}
			update_option( 'zw_stats_options', $o );
			break;
		case 'fix': // Riga riscritta a mano; vuota = da ignorare.
			$fixes = (array) get_option( 'zw_stats_fixes', array() );
			if ( preg_match( '/^[0-9a-f]{32}$/', (string) $args['line'] ) ) {
				$fixes[ $args['line'] ] = sanitize_text_field( $args['text'] );
				update_option( 'zw_stats_fixes', $fixes, false );
			}
			break;
		case 'unfix':
			$fixes = (array) get_option( 'zw_stats_fixes', array() );
			unset( $fixes[ $args['line'] ] );
			update_option( 'zw_stats_fixes', $fixes, false );
			break;
		case 'noair': // Puntata non andata in onda.
			$list = (array) get_option( 'zw_stats_noair', array() );
			if ( preg_match( '/^(?:[A-Za-z]+\|\d{4}-W\d{2}|(?:taped|event|few)\|\d+|name\|[\p{L}\p{N} ]+~[\p{L}\p{N} ]+)$/u', (string) $args['week'] ) ) {
				$list[] = $args['week'];
				update_option( 'zw_stats_noair', array_values( array_unique( $list ) ), false );
			}
			break;
		case 'same': // Due modi di scrivere lo stesso nome: il primo vale come il secondo.
		case 'notsame':
			$names = (array) get_option( 'zw_stats_aliases', array() );
			if ( preg_match( '/^([\p{L}\p{N} ]+)~([\p{L}\p{N} ]+)$/u', (string) $args['pair'], $m ) && $m[1] !== $m[2] ) {
				if ( 'same' === $action ) {
					$names[ $m[1] ] = isset( $names[ $m[2] ] ) ? $names[ $m[2] ] : $m[2];
				} else {
					unset( $names[ $m[1] ] );
				}
				update_option( 'zw_stats_aliases', $names, false );
			}
			break;
		case 'air':
			update_option( 'zw_stats_noair', array_values( array_diff( (array) get_option( 'zw_stats_noair', array() ), array( $args['week'] ) ) ), false );
			break;
	}
	return zw_stats_rebuild();
}

add_action( 'rest_api_init', function () {
	$auth = function () {
		return current_user_can( 'manage_options' );
	};
	register_rest_route( 'zw-stats/v1', '/status', array(
		'methods'             => 'GET',
		'permission_callback' => $auth,
		'callback'            => function () {
			global $wpdb;
			return array(
				'options' => zw_stats_options(),
				'start'   => zw_stats_start(),
				'counts'  => $wpdb->get_results( 'SELECT status, COUNT(*) n FROM ' . zw_stats_table( 'matches' ) . ' GROUP BY status' ), // phpcs:ignore
				'health'  => zw_stats_health(),
			);
		},
	) );
	register_rest_route( 'zw-stats/v1', '/wrestler', array(
		'methods'             => 'GET',
		'permission_callback' => $auth,
		'args'                => array( 'name' => array( 'required' => true ) ),
		'callback'            => function ( $r ) {
			$s = zw_stats_get( $r['name'], true );
			return $s ? $s + array( 'text' => zw_stats_sentences( $s ) ) : new WP_Error( 'zw_stats_none', 'Nessun dato per questo nome', array( 'status' => 404 ) );
		},
	) );
	register_rest_route( 'zw-stats/v1', '/mail', array( // Prova: invia subito gli avvisi aperti.
		'methods'             => 'POST',
		'permission_callback' => $auth,
		'callback'            => function () {
			return zw_stats_mail_alerts( true );
		},
	) );
	register_rest_route( 'zw-stats/v1', '/do/(?P<action>rebuild|options|fix|unfix|noair|air)', array(
		'methods'             => 'POST',
		'permission_callback' => $auth,
		'callback'            => function ( $r ) {
			$args = $r->get_params() + array( 'line' => '', 'text' => '', 'week' => '' );
			return zw_stats_do( $r['action'], $args ) + array( 'health' => zw_stats_health() );
		},
	) );
} );
