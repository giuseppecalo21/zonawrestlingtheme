<?php
/** Prove del lettore: php plugins/zw-stats/tests/parser.php — riga => esito atteso. */
define( 'ZW_STATS_TEST', 1 );
require __DIR__ . '/../inc/parser.php';
$cases = array(
	'Cody Rhodes batte Gunther per KO tecnico'                                     => 'ok win [KO] Cody Rhodes | Gunther',
	'Oba Femi batte Gunther per DQ'                                                => 'ok win [squalifica] Oba Femi | Gunther',
	'Randy Orton sconfigge Gunther via squalifica'                                 => 'ok win [squalifica] Randy Orton | Gunther',
	'MJF (c) batte Will Ospreay via sottomissione e mantiene il titolo'            => 'ok win [sottomissione] MJF | Will Ospreay',
	'Cody Rhodes vs Gunther termina in doppio count-out'                           => 'ok draw [] Cody Rhodes | Gunther',
	'Cody Rhodes contro Gunther: no contest'                                       => 'ok nc [] Cody Rhodes | Gunther',
	'Seth Rollins batte Jey Uso, Jimmy Uso e LA Knight in un Fatal 4-Way'          => 'ok win [] Seth Rollins | Jey Uso + Jimmy Uso + LA Knight',
	'Cody Rhodes ha la meglio su Gunther'                                          => 'ok win [] Cody Rhodes | Gunther',
	'WWE Title: Cody Rhodes perde contro Gunther'                                  => 'ok win [] Gunther | Cody Rhodes',
	'Cody Rhodes perde contro Gunther dopo un’interferenza'                        => 'card',
	'Penta batte CM Punk, Kevin Owens,s Trick Williams e Bron Breakker'            => 'ok win [] Penta | CM Punk + Kevin Owens + Trick Williams + Bron Breakker',
	'Je’Von Evans (con Penta) batte Dominik Mysterio (con Liv Morgan)'             => 'ok win [] Je’Von Evans | Dominik Mysterio',
	'Charlotte Flair (accompagnata da Tatum Paxley) batte Jacy Jayne (c) (accompagnata dalle Fatal Influence (Fallon Henley e Lainey Reid)) e conquista il titolo' => 'ok win [] Charlotte Flair | Jacy Jayne',
	'Jacy Jayne (con le Fatal Influence (Fallon Henley e Lainey Reid)) batte Bayley' => 'ok win [] Jacy Jayne | Bayley',
	'El Hijo de Dr. Wagner Jr. batte Galeno'                                       => 'ok win [] El Hijo de Dr. Wagner Jr. | Galeno',
	'“Hangman” Adam Page batte Orange Cassidy'                                     => 'ok win [] Adam Page | Orange Cassidy',
	'I Creed Brothers battono i War Raiders'                                       => 'ok win [] Julius Creed + Brutus Creed | Erik + Ivar',
	'Sol Ruca batte Zaria grazie a un errore dell’arbitro'                         => 'ok win [] Sol Ruca | ?Zaria grazie a un errore dell’arbitro',
	'MFT (Tama Tonga e Talla Tonga) vs Bakusai (Nakamura e Kyoki): match interrotto dai War Raiders' => 'review',
	'Cody Rhodes contro Gunther: il match non è mai iniziato'                      => 'void',
	'Royal Rumble Match: vince Penta'                                              => 'battle',
	'Ricochet contro Mark Briscoe'                                                 => 'card',
	'Dolph Ziggler vs JD McDonagh termina in pareggio (doppio count-out)'          => 'ok draw [] Dolph Ziggler | JD McDonagh',
	'L\'Imperium (Ludwig Kaiser e Giovanni Vinci) batte i Pretty Deadly (Elton Prince e Kit Wilson)' => 'ok win [] Ludwig Kaiser + Giovanni Vinci | Elton Prince + Kit Wilson',
);
$bad = 0;
foreach ( $cases as $line => $want ) {
	$p   = zw_stats_parse_line( $line, array() );
	$got = $p['status'];
	if ( 'ok' === $got ) {
		$got .= " {$p['outcome']} [{$p['how']}] " . implode( ' | ', array_map( function ( $s ) {
			return implode( ' + ', array_merge( $s['people'], array_map( function ( $u ) {
				return '?' . $u;
			}, $s['unknown'] ) ) );
		}, $p['sides'] ) );
	}
	if ( $got !== $want ) {
		$bad++;
		echo "NO  $line\n    atteso: $want\n    letto:  $got  {$p['why']}\n";
	}
}
$sim  = zw_stats_similar( array( 'will ospreay' => 9, 'will ospraey' => 1, 'tiffany stratton' => 7, 'stratton' => 1, 'tama tonga' => 2, 'talla tonga' => 1, 'matt jackson' => 7, 'nick jackson' => 7, 'erik' => 3 ), array( 'tama tonga~talla tonga' => 1 ) );
$want = array( array( 'will ospraey', 'will ospreay' ), array( 'stratton', 'tiffany stratton' ) );
if ( $sim !== $want ) {
	$bad++;
	echo 'NO  nomi simili: ' . json_encode( $sim ) . "\n";
}
// L'articolo maiuscolo a inizio riga non fa parte del nome del gruppo.
$team = array_keys( zw_stats_parse_line( 'L’Imperium (Ludwig Kaiser e Giovanni Vinci) batte Gunther', array() )['teams'] );
if ( array( 'imperium' ) !== $team ) {
	$bad++;
	echo 'NO  nome del gruppo: ' . json_encode( $team ) . "\n";
}
echo $bad ? "$bad prove non riuscite\n" : count( $cases ) + 2 . " prove riuscite\n";
exit( $bad ? 1 : 0 );
