<?php
/** Tavola di controllo: php tests/sheet.php uscita.png [chiave …] — disegna le schede di data/characters.json. */
define( 'ZW_FANTA_TEST', 1 );
error_reporting( E_ALL );
foreach ( array( 'pixel', 'parts', 'draw' ) as $f ) {
	require __DIR__ . "/../inc/$f.php";
}
$all  = json_decode( file_get_contents( __DIR__ . '/../data/characters.json' ), true );
if ( null === $all ) { die( 'JSON non valido: ' . json_last_error_msg() . "\n" ); }
$pick = array_slice( $argv, 2 );
$opt  = array();
foreach ( array( 'belt', 'p2', 'shadow' ) as $o ) { if ( getenv( strtoupper( $o ) ) ) { $opt[ $o ] = true; } }
$list = $pick ? array_intersect_key( $all, array_flip( $pick ) ) : $all;
$cols = (int) ( getenv( 'COLS' ) ?: 8 );
$sc   = (int) ( getenv( 'SCALE' ) ?: 4 );
$rows = (int) ceil( count( $list ) / $cols );
$im   = imagecreatetruecolor( $cols * ( 48 * $sc + 8 ), $rows * ( 64 * $sc + 20 ) );
imagefill( $im, 0, 0, imagecolorallocate( $im, 92, 104, 150 ) );
$n = 0;
foreach ( $list as $k => $r ) {
	if ( $e = zwf_validate( $r ) ) { echo "$k: " . implode( ' | ', $e ) . "\n"; }
	$s = imagecreatefromstring( zwf_draw( $r, $opt )->png( $sc ) );
	$x = ( $n % $cols ) * ( 48 * $sc + 8 );
	$y = intdiv( $n, $cols ) * ( 64 * $sc + 20 );
	imagecopy( $im, $s, $x + 4, $y, 0, 0, 48 * $sc, 64 * $sc );
	imagestring( $im, 3, $x + 8, $y + 64 * $sc + 2, $k, imagecolorallocate( $im, 255, 255, 255 ) );
	$n++;
}
imagepng( $im, $argv[1] );
