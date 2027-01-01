<?php
/**
 * Prova il motore su articoli scaricati dall'API pubblica: php report.php file1.json [file2.json …]
 * (file = risposta di /wp-json/wp/v2/posts con id, date, title, content). Stampa le righe da controllare.
 */
define( 'ZW_STATS_TEST', 1 );
date_default_timezone_set( 'UTC' );
require __DIR__ . '/../inc/parser.php';

$posts = array();
foreach ( array_slice( $argv, 1 ) as $f ) {
	$posts = array_merge( $posts, json_decode( file_get_contents( $f ), true ) );
}
$start = getenv( 'START' ) ?: '2026-10-01';
$who   = getenv( 'WHO' );
$fact  = array();
$tot   = array();
for ( $pass = 1; $pass <= 2; $pass++ ) {
	foreach ( array_reverse( $posts ) as $p ) {
		$show = zw_stats_show( $p['title']['rendered'] );
		if ( ! $show ) {
			continue;
		}
		$html = $p['content']['rendered'];
		$date = $show['date'] ?: zw_stats_intro_date( $html, $p['date'] );
		if ( ( $date ?: substr( $p['date'], 0, 10 ) ) < $start ) {
			continue;
		}
		if ( 2 === $pass && ! $who ) {
			echo "# $date {$show['type']} {$show['show']}" . ( $date ? '' : '  <-- SENZA DATA ' . $p['date'] ) . "\n";
		}
		foreach ( zw_stats_parse_report( $html, array( 'factions' => $fact ) ) as $l ) {
			if ( 1 === $pass ) {
				$fact += $l['teams'];
				continue;
			}
			@$tot[ $l['status'] ]++;
			$side = array_map( function ( $s ) { return implode( ' + ', $s['people'] ) . ( $s['champ'] ? ' [c]' : '' ); }, $l['sides'] );
			$out  = strtoupper( $l['outcome'] ) . ' ' . implode( ' || ', $side );
			if ( $who ) {
				if ( false !== strpos( $out, $who ) ) {
					echo "$date {$show['show']}: $out {$l['how']}\n";
				}
			} elseif ( 'ok' !== $l['status'] || $l['unknown'] || getenv( 'ALL' ) ) {
				echo '  [' . $l['status'] . '] ' . $l['raw'] . "\n      $out  {$l['why']}" . ( $l['unknown'] ? ' IGNOTI: ' . implode( ' / ', $l['unknown'] ) : '' ) . "\n";
			}
		}
	}
}
$who || print_r( $tot );
