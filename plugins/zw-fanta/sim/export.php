<?php
/**
 * Dai report di Risultati ai dati per le simulazioni, con lo stesso lettore di ZW Statistiche.
 * Uso: php export.php pagina1.json pagina2.json > matches.json
 * Le pagine sono risposte di /wp-json/wp/v2/posts?categories=<Risultati>&per_page=100&page=N, dalla più recente.
 */
define( 'ZW_STATS_TEST', 1 );
date_default_timezone_set( 'UTC' );
require __DIR__ . '/../../zw-stats/inc/parser.php';
$posts = array();
foreach ( array_slice( $argv, 1 ) as $file ) {
	$posts = array_merge( $posts, json_decode( file_get_contents( $file ), true ) );
}
$posts = array_reverse( $posts );
$fact  = array();
$out   = array();
foreach ( array( 1, 2 ) as $pass ) { // Primo giro: i componenti dei gruppi. Secondo: i match.
	foreach ( $posts as $p ) {
		$s = zw_stats_show( $p['title']['rendered'] );
		if ( ! $s ) {
			continue;
		}
		$h = $p['content']['rendered'];
		$d = $s['date'] ?: zw_stats_intro_date( $h, $p['date'] ) ?: substr( $p['date'], 0, 10 );
		if ( $d < '2026-10-01' ) {
			continue;
		}
		foreach ( zw_stats_parse_report( $h, array( 'factions' => $fact ) ) as $n => $l ) {
			if ( 1 === $pass ) {
				$fact += $l['teams'];
				continue;
			}
			$out[] = array( 'post' => $p['id'], 'date' => $d, 'fed' => $s['fed'], 'show' => $s['show'], 'type' => $s['type'], 'n' => $n, 'status' => $l['status'], 'outcome' => $l['outcome'], 'how' => $l['how'], 'label' => $l['label'], 'raw' => $l['raw'], 'sides' => array_map( function ( $x ) { return array( 'p' => $x['people'], 'c' => $x['champ'] ); }, $l['sides'] ) );
		}
	}
}
echo json_encode( $out, JSON_UNESCAPED_UNICODE );
