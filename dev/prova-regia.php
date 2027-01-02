<?php
/** Prova da riga di comando di regia e storia: php dev/prova-regia.php */
require __DIR__ . '/../inc/layout-core.php';
require __DIR__ . '/../inc/thread-core.php';
$bad = 0;
function ok( $what, $cond ) { global $bad; echo ( $cond ? 'ok   ' : 'NO   ' ) . $what . "\n"; $bad += $cond ? 0 : 1; }
$p  = function ( $n = 300 ) { return '<p>' . str_repeat( 'parola ', (int) ( $n / 7 ) ) . '.</p>'; };
$x  = '<blockquote class="twitter-tweet"><p>post</p></blockquote>';
$at = function ( $html, $pos ) { return null === $pos ? null : substr_count( substr( $html, 0, $pos ), '</p>' ); };

$h = $p() . $p() . $p() . $p(); $r = zw_layout_plan( $h, true, true );
ok( 'quattro paragrafi: banner dopo il primo', 1 === $at( $h, $r['ad'] ) );
ok( 'quattro paragrafi: prodotti più sotto', $at( $h, $r['shop'] ) > 1 );
$h = $p() . $x . $p() . $p() . $p(); $r = zw_layout_plan( $h, true, true );
ok( 'post di X dopo il primo paragrafo: il banner scende', $r['ad'] > strpos( $h, '</blockquote>' ) );
ok( 'banner e prodotti non coincidono', $r['ad'] !== $r['shop'] );
$h = $p(); $r = zw_layout_plan( $h, true, true );
ok( 'un solo paragrafo: prodotti dopo il testo', null === $r['shop'] );
ok( 'inserimento: il testo resta identico', $h === str_replace( '[B]', '', zw_layout_insert( $h, array( $r['ad'] => '[B]' ) ) ) );
ok( 'dichiarazione scartata', ! zw_thread_usable( 'Bayley: “Voglio Liv Morgan”' ) );
ok( 'opinione scartata', ! zw_thread_usable( 'Bully Ray dice la sua su Chad Gable e Ethan Page' ) );
ok( 'fatto tenuto', zw_thread_usable( 'WWE: Bayley batte Stephanie Vaquer a Raw e sfiderà Liv Morgan' ) );
ok( 'commento dopo la virgola tenuto', zw_thread_usable( 'WWE: Bayley perde la title shot al Madison Square Garden, Liv Morgan commenta la decisione' ) );
ok( 'lutto riconosciuto', zw_thread_grave( 'WWE: Oba Femi rompe il silenzio dopo la morte di Bronson Reed' ) );
ok( 'cambio di titolo riconosciuto', zw_thread_title_change( 'WWE: Kendal Grey riconquista il titolo femminile NXT nel main event di TLC' ) );
ok( 'chance titolata: non è un cambio di titolo', ! zw_thread_title_change( 'WWE: Kendal Grey conquista una chance per il titolo' ) );
$t = array( 1 => 'bayley', 2 => 'LIV MORGAN', 3 => 'WWE', 4 => 'Madison Square Garden' );
ok( 'protagonisti dai tag nel titolo', array( 2, 1 ) === array_slice( zw_thread_people( 'WWE: Liv Morgan contro Bayley', $t ), 0, 2 ) );
exit( $bad ? 1 : 0 );
