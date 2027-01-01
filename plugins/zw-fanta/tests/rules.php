<?php
/** Prove delle regole: php tests/rules.php [matches.json points.json] */
define( 'ZW_FANTA_TEST', 1 );
require __DIR__ . '/../inc/rules.php';
$bad = 0;
$ok  = function ( $name, $got, $want ) use ( &$bad ) {
	if ( $got !== $want ) { $bad++; echo "NO  $name: " . json_encode( $got ) . ' invece di ' . json_encode( $want ) . "\n"; }
};
$m = function ( $raw, $sides, $x = array() ) {
	return $x + array( 'status' => 'ok', 'outcome' => 'win', 'raw' => $raw, 'type' => 'tv', 'sides' => array_map( function ( $s ) { return array( 'people' => array_combine( $s[0], $s[0] ), 'champ' => ! empty( $s[1] ) ); }, $sides ) );
};
$p = function ( $x ) { return array_map( function ( $r ) { return $r['pts']; }, zwf_match_points( $x ) ); };
$ok( 'vittoria', $p( $m( 'A batte B', array( array( array( 'a' ) ), array( array( 'b' ) ) ) ) ), array( 'a' => 10, 'b' => 3 ) );
$ok( 'titolo difeso', $p( $m( 'WWE Championship: A (c) batte B', array( array( array( 'a' ), 1 ), array( array( 'b' ) ) ) ) ), array( 'a' => 15, 'b' => 3 ) );
$ok( 'titolo conquistato in PLE', $p( $m( 'WWE Championship: A batte B (c) e conquista il titolo', array( array( array( 'a' ) ), array( array( 'b' ), 1 ) ), array( 'type' => 'ple' ) ) ), array( 'a' => 50, 'b' => 6 ) );
$ok( 'vittoria per squalifica: il titolo resta', $p( $m( 'Women’s World Championship: A batte B (c) per squalifica, B mantiene il titolo', array( array( array( 'a' ) ), array( array( 'b' ), 1 ) ) ) ), array( 'a' => 10, 'b' => 3 ) );
$ok( 'campione in un match senza titolo', $p( $m( 'A (c) batte B', array( array( array( 'a' ), 1 ), array( array( 'b' ) ) ) ) ), array( 'a' => 10, 'b' => 3 ) );
$ok( 'qualificazione al MITB', $p( $m( 'Triple Threat di qualificazione al Money in the Bank Ladder Match: A batte B', array( array( array( 'a' ) ), array( array( 'b' ) ) ) ) ), array( 'a' => 10, 'b' => 3 ) );
$ok( 'MITB', $p( $m( 'Men’s Money in the Bank Ladder Match — A batte B', array( array( array( 'a' ) ), array( array( 'b' ) ) ), array( 'type' => 'ple' ) ) ), array( 'a' => 50, 'b' => 6 ) );
$ok( 'no contest', $p( $m( 'A contro B finisce in no contest', array( array( array( 'a' ) ), array( array( 'b' ) ) ), array( 'outcome' => 'nc' ) ) ), array( 'a' => 5, 'b' => 5 ) );
$ok( 'Royal Rumble', $p( array( 'status' => 'battle', 'outcome' => '', 'raw' => 'Men’s Royal Rumble Match: vince Cody Rhodes, eliminando per ultimo Gunther', 'type' => 'ple', 'sides' => array() ) ), array( 'Cody Rhodes' => 50 ) );
// SPECIAL e capitano.
$ok( 'SPECIAL ×3 e capitano', zwf_team_points( array( 'a', 'b' ), 'a', array( 'a' => 10 ), array( 'a' => 2, 'b' => 1 ) )['total'], 60 );
$ok( 'la barra si carica e si svuota', zwf_team_points( array( 'a', 'b' ), 'a', array( 'a' => 10 ), array( 'a' => 2, 'b' => 1 ) )['charge'], array( 'a' => 0, 'b' => 2 ) );
// Settimane: si chiude il lunedì alle 20 italiane, anche a cavallo d'anno e con l'ora legale.
$at = function ( $s ) { return ( new DateTime( $s, new DateTimeZone( 'Europe/Rome' ) ) )->getTimestamp(); };
$ok( 'venerdì 1 gennaio 2027', zwf_open_week( $at( '2027-01-01 20:00' ) ), '2027-W01' );
$ok( 'lunedì alle 19:59', zwf_open_week( $at( '2027-01-04 19:59' ) ), '2027-W01' );
$ok( 'lunedì alle 20:00', zwf_open_week( $at( '2027-01-04 20:00' ) ), '2027-W02' );
$ok( 'chiusura con ora legale', gmdate( 'H:i', zwf_lock_time( '2027-W27' ) ), '18:00' );
$ok( 'settimana prima', zwf_week_add( '2027-W01', -1 ), '2026-W53' );
$ok( 'date', zwf_week( '2027-01-03' ), '2026-W53' );
// Duelli.
$d = array( 'id' => 'd0', 'a' => 'x', 'b' => 'y' );
$ok( 'duello', array( zwf_duel_result( $d, array( 'x' => 10 ), true ), zwf_duel_result( $d, array(), true ), zwf_duel_result( $d, array( 'x' => 10 ), false ) ), array( 'a', 'x', '' ) );
// Schedina PLE.
$c  = array( 'options' => array( array( 'keys' => array( 'a' ) ), array( 'keys' => array( 'b' ) ) ) );
$mm = array( $m( 'A batte C', array( array( array( 'a' ) ), array( array( 'c' ) ) ), array( 'type' => 'ple' ) ), $m( 'B batte A', array( array( array( 'b' ) ), array( array( 'a' ) ) ), array( 'type' => 'ple' ) ) );
$ok( 'schedina', zwf_card_result( $c, $mm ), '1' );
$ok( 'schedina senza risultato', zwf_card_result( $c, array( $mm[0] ) ), '' );
echo $bad ? "$bad prove fallite\n" : "Tutte le prove superate\n";
exit( $bad ? 1 : 0 );
