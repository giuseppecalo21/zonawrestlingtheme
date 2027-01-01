<?php
/** Prova del confronto fra nome in calendario e nome nei risultati: php events.php */
define( 'ZW_STATS_TEST', 1 );
require __DIR__ . '/../inc/parser.php';
$cases = array(
	array( 'WWE Survivor Series 2026', 'Survivor Series WarGames 2026', true ),
	array( 'WWE Saturday Night&#8217;s Main Event: Orlando 2027', 'Saturday Night’s Main Event 2027', true ),
	array( 'WWE Saturday Night&#8217;s Main Event: Orlando 2027', 'RISULTATI: WWE SNME 06.03.2027', true ),
	array( 'WWE WrestleMania 43', 'WrestleMania 43 – Notte 2', true ),
	array( 'WWE Royal Rumble 2027', 'Royal Rumble 2027', true ),
	array( 'WWE NXT TLC 2026', 'NXT TLC 2026', true ),
	array( 'AEW Worlds End 2026', 'WORLDS END 2026', true ),
	array( 'WWE Wrestlepalooza 2026', 'NXT TLC 2026', false ),
	array( 'WWE Elimination Chamber 2027', 'NXT Stand &amp; Deliver 2027', false ),
	array( 'WWE Money in the Bank 2026', 'NXT Halloween Havoc 2026', false ),
	array( 'AEW Full Gear 2026', 'Worlds End 2026', false ),
	array( 'WWE SummerSlam 2027', 'NXT Heatwave 2027', false ),
);
$bad = 0;
foreach ( $cases as $c ) {
	$got  = zw_stats_same_event( zw_stats_clean( $c[0] ), zw_stats_clean( $c[1] ) );
	$bad += $got === $c[2] ? 0 : 1;
	echo ( $got === $c[2] ? 'ok   ' : 'ERRORE ' ) . $c[0] . ' / ' . $c[1] . "\n";
}
// Speciali televisivi: match TV, ma sempre controllati con il calendario.
foreach ( array(
	'RISULTATI: WWE Saturday Night&#8217;s Main Event: Orlando 2027' => 'tv',
	"RISULTATI: WWE Saturday Night's Main Event 06.03.2027"          => 'tv',
	'RISULTATI: WWE SNME 06.03.2027'                                 => 'tv',
	'RISULTATI: WWE Worlds Collide: Doomsday 16.12.2026'             => 'tv',
	'RISULTATI: WWE John Cena Classic 14.12.2026'                    => 'tv',
	'RISULTATI: WWE Royal Rumble 2027'                               => 'ple',
	'RISULTATI: WWE Main Event 06.03.2027'                           => null,
) as $title => $want ) {
	$s    = zw_stats_show( $title );
	$ok   = null === $want ? null === $s : $s && $want === $s['type'] && ! empty( $s['special'] );
	$bad += $ok ? 0 : 1;
	echo ( $ok ? 'ok   ' : 'ERRORE ' ) . $title . ' => ' . ( $s ? $s['type'] . ' / ' . $s['show'] : 'escluso' ) . "\n";
}
exit( $bad ? 1 : 0 );
