<?php
/**
 * Il file delle forme ammesse (RISULTATI-FORME.md, nel repository zw-dirette-live) e il lettore dei risultati devono andare d'accordo.
 * Uso: php tests/forme.php /percorso/RISULTATI-FORME.md
 */
define( 'ZW_STATS_TEST', 1 );
require dirname( __DIR__ ) . '/inc/parser.php';

$rows = array();
foreach ( file( $argv[1], FILE_IGNORE_NEW_LINES ) as $line ) {
	$in = isset( $in ) ? $in : false;
	if ( 0 !== strpos( $line, '|' ) ) {
		$in = false;
		continue;
	}
	$c = array_map( 'trim', explode( '|', trim( $line, '| ' ) ) );
	if ( 'Caso' === $c[0] ) {
		$in = true;
	} elseif ( $in && ! preg_match( '/^-+$/', $c[0] ) ) {
		$rows[] = $c;
	}
}

$bad = 0;
foreach ( $rows as list( $case, $line ) ) {
	$p = zw_stats_parse_line( $line, array() );
	// Quello che la riga dice, letto in modo indipendente dal plugin.
	if ( false !== strpos( $line, 'non è mai iniziato' ) ) {
		$want = 'void';
	} elseif ( preg_match( '/ vince(?: |$)/', $line ) ) {
		$want = 'battle';
	} elseif ( false !== strpos( $line, 'no contest' ) ) {
		$want = 'ok nc';
	} elseif ( false !== strpos( $line, 'pareggio' ) ) {
		$want = 'ok draw';
	} else {
		$want = 'ok win' . ( preg_match( '/ per (squalifica|count-out|sottomissione|interruzione|KO|abbandono|forfait)/', $line, $m ) ? ' ' . $m[1] : '' );
	}
	$got     = trim( $p['status'] . ' ' . $p['outcome'] . ' ' . $p['how'] );
	$unknown = array_merge( array(), ...array_map( function ( $s ) {
		return $s['unknown'];
	}, $p['sides'] ) );
	$people  = array_map( function ( $s ) {
		return implode( ' + ', $s['people'] );
	}, $p['sides'] );
	if ( $want !== $got || $unknown ) {
		$bad++;
		echo "NO  $line\n    atteso: $want\n    letto:  $got " . implode( ' | ', $unknown ) . ' ' . $p['why'] . "\n";
	} elseif ( getenv( 'ALL' ) ) {
		echo "$got  [" . implode( ' | ', $people ) . "]  <= $line\n";
	}
}
echo $bad ? "$bad forme non lette bene\n" : count( $rows ) . " forme lette bene\n";
exit( $bad || ! $rows ? 1 : 0 );
