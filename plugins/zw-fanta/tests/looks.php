<?php
/** php tests/looks.php cartella "chiave1,chiave2|*" stile[,stile] [varianti: n,belt,p2] — disegna i personaggi negli stili di inc/looks.php. */
define( 'ZW_FANTA_TEST', 1 );
foreach ( array( 'pixel', 'parts', 'draw', 'looks' ) as $f ) {
	require __DIR__ . "/../inc/$f.php";
}
list( , $dir, $keys, $looks ) = $argv;
$vars = explode( ',', isset( $argv[4] ) ? $argv[4] : 'n' );
$all  = json_decode( file_get_contents( __DIR__ . '/../data/characters.json' ), true );
if ( preg_match( '/^(\d+)\/(\d+)$/', $keys, $m ) ) { // Una parte su N, per lavorare in parallelo.
	$keys = implode( ',', array_filter( array_keys( $all ), function ( $i ) use ( $m, $all ) { return true; } ) );
	$keys = implode( ',', array_values( array_intersect_key( explode( ',', $keys ), array_flip( range( $m[1], count( $all ) - 1, $m[2] ) ) ) ) );
}
foreach ( explode( ',', $looks ) as $look ) {
	is_dir( "$dir/$look" ) || mkdir( "$dir/$look", 0755, true );
	$t = microtime( true );
	foreach ( explode( ',', $keys ) as $k ) {
		foreach ( $vars as $v ) {
			$o = 'n' === $v ? array() : array( $v => true );
			file_put_contents( "$dir/$look/" . preg_replace( '/[^a-z0-9]+/', '-', $k ) . ( 'n' === $v ? '' : "-$v" ) . '.png', 'pupazzi' === $look ? zwf_draw( $all[ $k ], $o )->png() : zwf_look_png( $all[ $k ], $look, $o ) );
		}
	}
	printf( "%s %.2fs\n", $look, microtime( true ) - $t );
}
