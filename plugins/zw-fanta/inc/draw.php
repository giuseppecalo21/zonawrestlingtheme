<?php
/**
 * Disegno: mette insieme i pezzi della scheda. Ordine: gambe, capelli dietro, busto, braccia, testa, viso, capelli davanti, extra.
 */

defined( 'ABSPATH' ) || defined( 'ZW_FANTA_TEST' ) || exit;

/** Simboli da petto, 7×6. */
function zwf_symbols() {
	return array(
		'stella'    => array( '...a...', '...a...', 'aaaaaaa', '.aaaaa.', '.aa.aa.', '.a...a.' ),
		'teschio'   => array( '.aaaaa.', 'aaaaaaa', 'a..a..a', 'aaa.aaa', '.aaaaa.', '.a.a.a.' ),
		'fulmine'   => array( '...aaa.', '..aaa..', '.aaaaa.', '...aa..', '..aa...', '..a....' ),
		'cuore'     => array( '.aa.aa.', 'aaaaaaa', 'aaaaaaa', '.aaaaa.', '..aaa..', '...a...' ),
		'croce'     => array( '..aaa..', '..aaa..', 'aaaaaaa', 'aaaaaaa', '..aaa..', '..aaa..' ),
		'x'         => array( 'aa...aa', '.aa.aa.', '..aaa..', '..aaa..', '.aa.aa.', 'aa...aa' ),
		'triangolo' => array( '...a...', '..aaa..', '..a.a..', '.aa.aa.', '.a...a.', 'aaaaaaa' ),
		'corona'    => array( 'a..a..a', 'a.aaa.a', 'aaaaaaa', 'aaaaaaa', '.aaaaa.', '.......' ),
		'fiamma'    => array( '...a...', '..aa...', '..aaa..', '.aaaaa.', '.aa.aa.', '..aaa..' ),
		'corvo'     => array( 'a.....a', 'aa...aa', 'aaaaaaa', '.aaaaa.', '...a...', '..a.a..' ),
		'righe'     => array( 'aaaaaaa', '.......', 'aaaaaaa', '.......', 'aaaaaaa', '.......' ),
	);
}

function zwf_stamp( $c, $x0, $y0, $rows, $colors, $clip = null ) {
	foreach ( $rows as $dy => $row ) {
		foreach ( str_split( $row ) as $dx => $ch ) {
			$x = $x0 + $dx;
			$y = $y0 + $dy;
			$i = $y * ZWF_W + $x;
			if ( '.' !== $ch && ' ' !== $ch && isset( $colors[ $ch ] ) && $x >= 0 && $x < ZWF_W && $y >= 0 && $y < ZWF_H && ( ! $clip || isset( $clip[ $i ] ) ) ) {
				$c->px[ $i ] = $colors[ $ch ];
			}
		}
	}
}

/**
 * @param array $r   Scheda.
 * @param array $opt [ belt => bool, p2 => bool, shadow => bool (sagoma nera) ].
 */
function zwf_draw( $r, $opt = array() ) {
	$opt += array( 'belt' => false, 'p2' => false, 'shadow' => false, 'log' => false );
	if ( $opt['p2'] ) { // Colori alternativi: cambiano i vestiti, non la persona.
		array_walk_recursive( $r, function ( &$v, $k ) { // phpcs:ignore
			$v = is_string( $v ) && '#' === substr( $v, 0, 1 ) ? '~' . $v : $v;
		} );
		$keep = array( 'pelle', 'barba', 'capelli', 'occhi', 'tatuaggi', 'colore_tatuaggi', 'timbri' );
		foreach ( $r as $k => &$v ) {
			$fn = function ( $x ) use ( $k, $keep ) {
				if ( ! is_string( $x ) || '~' !== substr( $x, 0, 1 ) ) {
					return $x;
				}
				$hex = substr( $x, 1 );
				if ( in_array( $k, $keep, true ) ) {
					return $hex;
				}
				$c = zwf_rgb( $hex );
				if ( max( $c ) - min( $c ) < 36 ) { // Neri, bianchi e grigi: la tinta non gira, si tingono.
					return array_sum( $c ) > 480 ? '#ffe08a' : ( array_sum( $c ) > 200 ? '#6a7fd0' : '#4a1668' );
				}
				return zwf_hue( $hex, 150 );
			};
			$v = is_array( $v ) ? zwf_map_deep( $v, $fn ) : $fn( $v );
		}
		unset( $v );
	}

	$has   = function ( $x ) use ( $r ) {
		return isset( $r['extra'] ) && in_array( $x, (array) $r['extra'], true );
	};
	$xcol  = function ( $x, $def ) use ( $r ) {
		return isset( $r['colori_extra'][ $x ] ) ? $r['colori_extra'][ $x ] : $def;
	};
	$get   = function ( $a, $b, $def ) use ( $r ) {
		return isset( $r[ $a ][ $b ] ) ? $r[ $a ][ $b ] : $def;
	};
	$skins = zwf_skins();
	$hex   = isset( $r['pelle'] ) ? ( isset( $skins[ $r['pelle'] ] ) ? $skins[ $r['pelle'] ] : $r['pelle'] ) : $skins['chiara'];
	$skin  = zwf_ramp( $hex );
	$alt   = isset( $r['altezza'] ) ? (int) round( $r['altezza'] ) : 0;
	$build = isset( $r['corpo'] ) ? $r['corpo'] : 'normale';
	$dims  = array( // spalle, vita, fianchi, spessore braccia
		'snello'      => array( 9, 6.5, 7, 4 ),
		'normale'     => array( 10, 7.5, 7.5, 4 ),
		'muscoloso'   => array( 12, 7.5, 8, 5 ),
		'robusto'     => array( 12, 11, 10, 5 ),
		'gigante'     => array( 14, 10, 10, 6 ),
		'donna'       => array( 8, 5.5, 7.5, 3 ),
		'donna_forte' => array( 10, 6.5, 8, 4 ),
	);
	list( $sh, $wa, $hi, $ar ) = $dims[ $build ];
	$fem = 0 === strpos( $build, 'donna' );

	/* ----- Gambe ----- */
	$L    = new ZWF_Canvas();
	if ( $opt['log'] ) {
		$L->log = array();
	}
	$top  = 45 - $alt;
	$kind = $get( 'sotto', 'tipo', $fem ? 'calzamaglia' : 'slip' );
	$low  = zwf_ramp( $get( 'sotto', 'colore', '#202028' ) );
	$low2 = zwf_ramp( $get( 'sotto', 'colore2', $get( 'sotto', 'colore', '#202028' ) ) );
	$wide = in_array( $kind, array( 'pantaloni', 'jeans' ), true ) ? 1 : 0;
	$rows = array();
	for ( $y = $top + 4; $y <= 58; $y++ ) {
		$t          = ( $y - $top - 4 ) / max( 1, 54 - $top );
		$rows[ $y ] = array( 1, $hi - ( $wide ? 0 : 1.2 * $t ) );
	}
	$legs = zwf_half( $rows );
	$hip  = zwf_half( array_fill_keys( range( $top, $top + 4 ), array( 0, $hi ) ) );
	$L->fill( $legs, $skin );
	$L->fill( $hip, $skin, array( 'line' => false ) );
	$cloth = array();
	$cut   = array( 'slip' => $top + 4, 'pantaloncini' => $top + 9, 'calzamaglia' => 58, 'pantaloni' => 59, 'jeans' => 59, 'gonna' => $top + 6, 'mezza' => 58 );
	if ( 'gonna' === $kind ) {
		$g = array();
		for ( $y = $top; $y <= $cut['gonna']; $y++ ) {
			$g[ $y ] = array( 0, $hi + ( $y - $top ) * .5 );
		}
		$cloth = zwf_half( $g );
	} else {
		foreach ( $legs + $hip as $i => $_ ) {
			$y = intdiv( $i, ZWF_W );
			$x = $i % ZWF_W;
			$d = $x < 24 ? 23 - $x : $x - 24;
			if ( $y <= $cut[ $kind ] && ( 'slip' !== $kind || $y <= $top + 4 - max( 0, $d - 3 ) * .6 ) && ( 'mezza' !== $kind || $x >= 24 || $y <= $top + 5 ) ) {
				$cloth[ $i ] = 1;
			}
		}
	}
	$L->fill( $cloth, $low, array( 'line' => 'gonna' === $kind ) );
	$pat = $get( 'sotto', 'disegno', 'liscio' );
	foreach ( $cloth as $i => $_ ) {
		$y  = intdiv( $i, ZWF_W );
		$x  = $i % ZWF_W;
		$d  = $x < 24 ? 23 - $x : $x - 24;
		$on = ( 'banda' === $pat && $d >= $hi - 2 && $d < $hi )
			|| ( 'righe' === $pat && 0 === ( $y + intdiv( $d, 3 ) ) % 4 )
			|| ( 'bicolore' === $pat && $x >= 24 )
			|| ( 'fiamme' === $pat && $y > 50 + ( $d % 3 ) * 2 - ( $d % 2 ) )
			|| ( 'stelle' === $pat && ( 0 === ( $x * 3 + $y * 5 ) % 13 ) )
			|| ( 'mimetico' === $pat && ( ( $x * 7 + $y * 11 + ( $x * $y ) ) % 5 ) < 2 );
		if ( $on ) {
			$L->px[ $i ] = $low2[ isset( $cloth[ $i + 2 ] ) ? 2 : 1 ];
		}
	}
	if ( isset( $r['sotto']['colore2'] ) && in_array( $pat, array( 'liscio' ), true ) ) { // Bordo in vita.
		$L->dot( zwf_half( array( $top => array( 0, $hi ), $top + 1 => array( 0, $hi ) ) ), $low2[2], $cloth );
	}
	if ( isset( $r['ginocchiere'] ) ) {
		$k = zwf_ramp( $r['ginocchiere'] );
		$L->fill( zwf_half( array( 52 => array( 2, $hi - 1 ), 53 => array( 2, $hi - 1 ), 54 => array( 2, $hi - 1 ) ) ), $k, array( 'line' => false, 'deep' => 1 ) );
	}
	$boot  = zwf_ramp( $get( 'stivali', 'colore', '#18181c' ) );
	$boot2 = zwf_ramp( $get( 'stivali', 'colore2', '#d8d8e0' ) );
	$from  = ( isset( $r['stivali']['alti'] ) && ! $r['stivali']['alti'] ) || $wide ? 58 : 55;
	$rows  = array();
	for ( $y = $from; $y <= 61; $y++ ) {
		$rows[ $y ] = array( 1, $y >= 59 ? $hi + .6 : $hi - .8 );
	}
	$L->fill( zwf_half( $rows ), $boot );
	$L->dot( zwf_half( array( 61 => array( 1, $hi + .6 ) ) ), $boot2[1] );
	if ( 55 === $from ) {
		$L->dot( zwf_half( array( 56 => array( 3, 4 ), 58 => array( 3, 4 ) ) ), $boot2[2] );
	}

	/* ----- Parte alta ----- */
	$C     = new ZWF_Canvas();
	$B     = new ZWF_Canvas(); // Dietro a tutto: mantelli e cappotti.
	if ( $opt['log'] ) {
		$C->log = $B->log = array();
	}
	$shape = isset( $r['testa'] ) ? $r['testa'] : ( $fem ? 'ovale' : 'tonda' );
	$hdim  = array( 'tonda' => array( 15, 2.7 ), 'squadrata' => array( 15.5, 3.8 ), 'ovale' => array( 14.5, 2.4 ) );
	list( $hx, $hn ) = $hdim[ $shape ];
	$head  = zwf_blob( 20, $hx, 12.6, $hn );
	$hs    = zwf_hair_styles();
	$style = $hs[ $get( 'capelli', 'stile', 'corto' ) ];
	$hair  = zwf_ramp( $get( 'capelli', 'colore', '#2a1c14' ) );
	$hair2 = isset( $r['capelli']['colore2'] ) ? zwf_ramp( $r['capelli']['colore2'] ) : null;
	$where = $get( 'capelli', 'dove2', 'punte' );
	$mask  = isset( $r['maschera'] ) ? $r['maschera'] : null;
	$full  = $mask && 'mezza' !== ( isset( $mask['tipo'] ) ? $mask['tipo'] : 'intera' );

	$strands = function ( $m, $ramp, $s, $step = 4 ) use ( $C ) { // Ciocche.
		foreach ( $m as $i => $_ ) {
			$y = intdiv( $i, ZWF_W );
			$x = $i % ZWF_W;
			if ( ! empty( $s['ropes'] ) ) {
				if ( 0 === $x % 3 ) {
					$C->px[ $i ] = $ramp[0];
				} elseif ( 0 === ( $y + $x ) % 3 ) {
					$C->px[ $i ] = $ramp[1];
				}
			} elseif ( ! empty( $s['curly'] ) ) {
				if ( 0 === ( $x * 3 + $y * 2 ) % 7 || 0 === ( $x + $y * 3 ) % 8 ) {
					$C->px[ $i ] = $ramp[1];
				} elseif ( 0 === ( $x * 2 + $y * 5 ) % 11 ) {
					$C->px[ $i ] = $ramp[3];
				}
			} elseif ( 0 === ( $x + ( isset( $s['back'][2] ) && $s['back'][2] ? intdiv( $y, 3 ) : 0 ) ) % $step && $y > 15 ) {
				$C->px[ $i ] = $ramp[1];
			}
		}
	};
	$tint    = function ( $m, $s ) use ( $C, $hair2, $hair, $where ) { // Secondo colore dei capelli.
		if ( ! $hair2 ) {
			return;
		}
		$map = array();
		foreach ( $hair as $t => $rgb ) {
			$map[ implode( ',', $rgb ) ] = $t;
		}
		foreach ( $m as $i => $_ ) {
			$y  = intdiv( $i, ZWF_W );
			$x  = $i % ZWF_W;
			$on = 'meta' === $where ? $x >= 24 : ( 'ciuffo' === $where ? $x > 12 && $x < 36 && $y < 14 : ( 'radici' === $where ? $y < 9 : ( empty( $s['back'] ) && empty( $s['tail'] ) && empty( $s['pigtails'] ) ? $y < 6 + ( $x % 3 ) : $y > 30 + ( $x % 3 ) ) ) );
			if ( $on && isset( $C->px[ $i ] ) ) {
				$k = implode( ',', $C->px[ $i ] );
				if ( isset( $map[ $k ] ) ) {
					$C->px[ $i ] = $hair2[ $map[ $k ] ];
				}
			}
		}
	};

	// Mantello o piume dietro.
	$topk = $get( 'sopra', 'tipo', $fem ? 'top' : 'nudo' );
	$up   = zwf_ramp( $get( 'sopra', 'colore', '#202028' ) );
	$up2  = zwf_ramp( $get( 'sopra', 'colore2', $get( 'sopra', 'colore', '#d8d8e0' ) ) );
	if ( in_array( $topk, array( 'mantello', 'cappotto' ), true ) ) {
		$rows = array();
		for ( $y = 34; $y <= 58 + $alt; $y++ ) {
			$rows[ $y ] = array( 0, min( 20, $sh + 2 + ( $y - 34 ) * ( 'mantello' === $topk ? .26 : .1 ) ) );
		}
		$B->fill( zwf_half( $rows ), 'mantello' === $topk ? $up2 : $up, array( 'deep' => 3 ) );
	}
	if ( $mask && ! empty( $mask['frange'] ) ) {
		$C->fill( zwf_half( array_fill_keys( range( 26, 42 ), array( 13, 16 ) ) ), zwf_ramp( isset( $mask['colore2'] ) ? $mask['colore2'] : $mask['colore'] ), array( 'deep' => 1 ) );
	}
	if ( $has( 'piume' ) ) {
		$p = zwf_ramp( $xcol( 'piume', '#f0f0f8' ) );
		foreach ( array( 9, 13, 17 ) as $n => $d ) {
			$C->fill( zwf_disc( 23 - $d, 33 + $n, 4.2 ) + zwf_disc( 24 + $d, 33 + $n, 4.2 ), $p );
		}
	}

	// Capelli dietro.
	$hairback = array();
	if ( ! $full && ! empty( $style['back'] ) ) {
		list( $bw, $bb, $wave ) = $style['back'];
		$rows = array();
		for ( $y = 10; $y <= $bb; $y++ ) {
			$taper      = $y > $bb - 4 ? ( $y - $bb + 4 ) * .9 : 0;
			$rows[ $y ] = array( 0, $bw - $taper + ( $wave ? round( sin( $y * .9 ) * $wave * .6 ) : 0 ) - ( $y < 16 ? ( 16 - $y ) * .7 : 0 ) );
		}
		$hairback = zwf_half( $rows, 0 );
		if ( ! empty( $style['onesided'] ) ) {
			$hairback = array_filter( $hairback, function ( $k ) { return $k % ZWF_W > 24; }, ARRAY_FILTER_USE_KEY );
		}
		$C->fill( $hairback, $hair, array( 'deep' => 3 ) );
		$strands( $hairback, $hair, $style );
		$tint( $hairback, $style );
	}
	if ( ! $full && ! empty( $style['tail'] ) ) {
		if ( 'alta' === $style['tail'] ) {
			$m = zwf_disc( 36, 8, 5, 5 ) + zwf_disc( 41, 14, 4, 7 ) + zwf_disc( 42, 25, 3.4, 9 ) + zwf_disc( 41, 35, 2.2, 5 );
		} else {
			$m = zwf_disc( 39, 27, 3.5, 6 ) + zwf_disc( 39, 36, 3.2, 8 );
		}
		$C->fill( $m, $hair );
		$strands( $m, $hair, $style );
		$tint( $m, $style );
	}
	if ( ! $full && ! empty( $style['pigtails'] ) ) {
		$m = zwf_disc( 6, 13, 4.5, 4.5 ) + zwf_disc( 4.5, 22, 3.4, 8 ) + zwf_disc( 41, 13, 4.5, 4.5 ) + zwf_disc( 42.5, 22, 3.4, 8 );
		$C->fill( $m, $hair );
		$strands( $m, $hair, $style );
		$tint( $m, $style );
	}

	// Busto.
	$rows = array();
	for ( $y = 34; $y <= 46; $y++ ) {
		$t = ( $y - 34 ) / 12;
		if ( $fem ) {
			$w = $t < .55 ? $sh - ( $sh - $wa ) * ( $t / .55 ) : $wa + ( $hi - $wa ) * ( ( $t - .55 ) / .45 );
		} elseif ( 'robusto' === $build || 'gigante' === $build ) {
			$w = $sh - ( $sh - $wa ) * abs( $t - .35 ) * .9;
		} else {
			$w = $sh - ( $sh - $wa ) * $t;
		}
		$rows[ $y ] = array( 0, $w - ( 34 === $y ? 2.5 : ( 35 === $y ? 1 : 0 ) ) );
	}
	$torso = zwf_half( $rows );
	$C->fill( $torso, $skin );
	$neck = zwf_half( array_fill_keys( range( 31, 35 ), array( 0, $fem ? 3 : ( 'gigante' === $build || 'muscoloso' === $build ? 6 : 4 ) ) ) );
	$C->dot( $neck, $skin[1] );
	if ( $fem ) { // Una linea sola sotto il seno, come negli sprite dell'epoca.
		$C->dot( zwf_half( array( 40 => array( 1, $sh - 3 ) ) ), $skin[1], $torso );
		$C->dot( zwf_half( array( 43 => array( 0, 0 ) ) ), $skin[1] );
	} else { // Pettorali e addominali.
		$C->dot( zwf_half( array( 39 => array( 1, $sh - 4 ), 38 => array( $sh - 4, $sh - 3 ) ) ), $skin[1], $torso );
		$C->dot( zwf_half( array( 36 => array( 0, 0 ), 37 => array( 0, 0 ), 38 => array( 0, 0 ) ) ), $skin[1] );
		if ( in_array( $build, array( 'muscoloso', 'snello', 'normale' ), true ) ) {
			$C->dot( zwf_half( array( 41 => array( 0, 0 ), 42 => array( 0, 3 ), 43 => array( 0, 0 ), 44 => array( 0, 2 ) ) ), $skin[1] );
		} else {
			$C->dot( zwf_half( array( 44 => array( 0, 0 ), 43 => array( $wa - 4, $wa - 2 ) ) ), $skin[1] );
		}
	}
	// Tatuaggi.
	$tat   = isset( $r['tatuaggi'] ) ? (array) $r['tatuaggi'] : array();
	$tcol  = isset( $r['colore_tatuaggi'] ) ? zwf_rgb( $r['colore_tatuaggi'] ) : array( 34, 40, 64 );
	$ink   = function ( $m ) use ( $C, $tcol ) {
		foreach ( $m as $i => $_ ) {
			$x = $i % ZWF_W;
			$y = intdiv( $i, ZWF_W );
			if ( isset( $C->px[ $i ] ) && ( ( $x * 5 + $y * 3 + intdiv( $x * $y, 4 ) ) % 7 ) < 4 ) {
				$C->px[ $i ] = zwf_mix( $C->px[ $i ], $tcol, .62 );
			}
		}
	};
	foreach ( array( 'petto' => array( 36, 40, 0 ), 'petto_sx' => array( 35, 41, -1 ), 'petto_dx' => array( 35, 41, 1 ) ) as $k => $t ) {
		if ( in_array( $k, $tat, true ) ) {
			$ink( array_intersect_key( zwf_half( array_fill_keys( range( $t[0], $t[1] ), array( 1, $sh - 1 ) ), $t[2] ), $torso ) );
		}
	}
	if ( in_array( 'collo', $tat, true ) ) {
		$ink( zwf_half( array_fill_keys( range( 32, 35 ), array( 1, 5 ) ) ) );
	}

	// Vestiti sul busto.
	$open = array(); // Parte aperta al centro.
	$wear = $torso;
	$cutd = array( 'canotta' => 1, 'maglietta' => 1, 'giacca_chiusa' => 1, 'top_maniche' => 1, 'top' => 1, 'body' => 1, 'corsetto' => 1, 'singlet' => 1, 'monospalla' => 1, 'smanicato' => 1, 'giacca' => 1, 'cappotto' => 1, 'rete' => 1 );
	if ( isset( $cutd[ $topk ] ) ) {
		foreach ( $torso as $i => $_ ) {
			$y = intdiv( $i, ZWF_W );
			$x = $i % ZWF_W;
			$d = $x < 24 ? 23 - $x : $x - 24;
			$no = false;
			switch ( $topk ) {
				case 'canotta':
					$no = ( $y < 38 && $d < 4 - ( $y - 34 ) * .6 ) || ( $y < 39 && $d > $sh - 3 );
					break;
				case 'maglietta':
				case 'giacca_chiusa':
					$no = $y < 36 && $d < 3;
					break;
				case 'smanicato':
				case 'giacca':
				case 'cappotto':
					$no = $d < 3.5 - ( $y - 40 ) * .05 && ! ( $y < 34 );
					break;
				case 'top':
				case 'top_maniche':
					$no = $y > 40 || ( $y < 37 && $d < 4 ) || ( 'top' === $topk && $y < 37 && $d > $sh - 3 );
					break;
				case 'body':
					$no = ( $y < 38 && $d < 4 ) || ( $y < 37 && $d > $sh - 3 );
					break;
				case 'corsetto':
					$no = $y < 37;
					break;
				case 'singlet':
					$no = ( $y < 41 && $d < 5 - max( 0, $y - 37 ) ) || ( $y < 40 && $d > $sh - 3 );
					break;
				case 'monospalla':
					$no = $y < 41 && ( $x - 12 - ( $y - 34 ) * 2.2 > 0 );
					break;
				case 'rete':
					$no = 0 !== ( $x + $y ) % 2;
					break;
			}
			if ( $no ) {
				$open[ $i ] = 1;
			}
		}
		$wear = array_diff_key( $torso, $open );
		$C->fill( $wear, $up, array( 'line' => false, 'flat' => 'rete' === $topk ) );
		if ( isset( $r['sopra']['colore2'] ) && 'rete' !== $topk ) { // Bordo lungo lo scollo.
			foreach ( $wear as $i => $_ ) {
				foreach ( array( $i - 1, $i + 1, $i - ZWF_W, $i + ZWF_W ) as $n ) {
					if ( isset( $open[ $n ] ) ) {
						$C->px[ $i ] = $up2[2];
						break;
					}
				}
			}
		} elseif ( $open && 'rete' !== $topk ) {
			foreach ( $open as $i => $_ ) {
				if ( isset( $wear[ $i - ZWF_W ] ) || isset( $wear[ $i - 1 ] ) ) {
					$C->px[ $i ] = $skin[1];
				}
			}
		}
		if ( 'corsetto' === $topk ) {
			$C->dot( zwf_half( array( 38 => array( 0, 1 ), 40 => array( 0, 1 ), 42 => array( 0, 1 ), 44 => array( 0, 1 ) ) ), $up2[2] );
		}
		if ( 'giacca_chiusa' === $topk ) {
			$C->dot( zwf_half( array_fill_keys( range( 36, 46 ), array( 0, 0 ) ) ), $up[1] );
		}
	}
	$sym = $get( 'sopra', 'simbolo', 'nessuno' );
	if ( 'nessuno' !== $sym ) {
		$all = zwf_symbols();
		$rgb = zwf_ramp( $get( 'sopra', 'colore_simbolo', '#ffffff' ) );
		zwf_stamp( $C, 20, 37, $all[ $sym ], array( 'a' => $rgb[2] ), $torso );
		zwf_stamp( $C, 21, 37, array_map( function ( $row ) { return substr( $row, 1 ); }, $all[ $sym ] ), array( 'a' => $rgb[2] ), $torso );
	}
	if ( $has( 'bretelle' ) ) {
		$C->dot( zwf_half( array_fill_keys( range( 34, 46 ), array( 4, 5 ) ) ), zwf_ramp( $xcol( 'bretelle', '#c02020' ) )[2], $torso );
	}

	// Braccia.
	$rows = array();
	for ( $y = 35; $y <= 48; $y++ ) {
		$b          = ( $y > 36 && $y < 41 ) ? .6 : 0;
		$rows[ $y ] = array( $sh - 1.5 + ( $y > 41 ? 1 : 0 ), $sh + $ar - 1.5 + $b - ( 35 === $y ? 1.2 : 0 ) );
	}
	$arms  = zwf_half( $rows );
	$hands = zwf_half( array( 47 => array( $sh - 1, $sh + $ar - .5 ), 48 => array( $sh - 1, $sh + $ar - .5 ), 49 => array( $sh - 1, $sh + $ar - .5 ), 50 => array( $sh, $sh + $ar - 1.5 ) ) );
	$C->fill( $arms, $skin );
	$C->fill( $hands, $skin );
	foreach ( array( 'braccio_sx' => -1, 'braccio_dx' => 1 ) as $k => $s ) {
		if ( in_array( $k, $tat, true ) ) {
			$ink( array_filter( $arms, function ( $i ) use ( $s ) { return $s < 0 ? $i % ZWF_W < 24 : $i % ZWF_W >= 24; }, ARRAY_FILTER_USE_KEY ) );
		}
	}
	$sleeve = array( 'maglietta' => 39, 'giacca' => 47, 'giacca_chiusa' => 47, 'cappotto' => 47, 'top_maniche' => 47 );
	if ( isset( $sleeve[ $topk ] ) ) {
		$C->fill( array_filter( $arms, function ( $i ) use ( $sleeve, $topk ) { return $i < ( $sleeve[ $topk ] + 1 ) * ZWF_W; }, ARRAY_FILTER_USE_KEY ), $up, array( 'line' => false ) );
		if ( isset( $r['sopra']['colore2'] ) ) {
			$C->dot( array_filter( $arms, function ( $i ) use ( $sleeve, $topk ) { return intdiv( $i, ZWF_W ) === $sleeve[ $topk ]; }, ARRAY_FILTER_USE_KEY ), $up2[2] );
		}
	}
	if ( isset( $r['polsi'] ) ) {
		$pc   = zwf_ramp( $get( 'polsi', 'colore', '#f4f4f8' ) );
		$span = array( 'nastro' => array( 44, 46 ), 'polsiere' => array( 42, 46 ), 'guanti' => array( 44, 50 ), 'gomitiere' => array( 40, 42 ), 'maniche' => array( 40, 47 ) );
		$span = $span[ $get( 'polsi', 'tipo', 'nastro' ) ];
		$side = $get( 'polsi', 'lato', 'entrambi' );
		$C->fill( array_filter( $arms + $hands, function ( $i ) use ( $span, $side ) {
			$x = $i % ZWF_W;
			$y = intdiv( $i, ZWF_W );
			return $y >= $span[0] && $y <= $span[1] && ( 'entrambi' === $side || ( 'dx' === $side ) === ( $x >= 24 ) );
		}, ARRAY_FILTER_USE_KEY ), $pc, array( 'line' => false, 'deep' => 1 ) );
	}
	if ( 'mantello' === $topk ) {
		$C->fill( zwf_half( array( 34 => array( 4, $sh + 1 ), 35 => array( 4, $sh + 3 ), 36 => array( 5, $sh + 4 ), 37 => array( 7, $sh + 4 ), 38 => array( 9, $sh + 4 ) ) ), $up );
	}
	if ( $has( 'collana' ) ) {
		$k = zwf_ramp( $xcol( 'collana', '#f0c030' ) );
		$C->dot( zwf_half( array( 35 => array( 4, 5 ), 36 => array( 3, 4 ), 37 => array( 2, 3 ), 38 => array( 0, 2 ), 39 => array( 0, 0 ) ) ), $k[2] );
	}
	if ( $has( 'ula_fala' ) ) {
		$k = zwf_ramp( $xcol( 'ula_fala', '#c01820' ) );
		$C->fill( zwf_half( array( 34 => array( 4, 8 ), 35 => array( 4, 8 ), 36 => array( 4, 8 ), 37 => array( 3, 7 ), 38 => array( 3, 7 ), 39 => array( 2, 6 ), 40 => array( 0, 5 ), 41 => array( 0, 3 ) ) ), $k, array( 'deep' => 1 ) );
		$C->dot( zwf_half( array( 35 => array( 6, 6 ), 37 => array( 5, 5 ), 39 => array( 4, 4 ), 41 => array( 1, 1 ) ) ), $k[3] );
	}
	if ( $opt['belt'] ) {
		$g = zwf_ramp( '#e8b020' );
		$C->fill( zwf_half( array_fill_keys( range( 43, 46 ), array( 0, $hi + 1 ) ) ), zwf_ramp( '#2a2028' ), array( 'deep' => 1 ) );
		$C->fill( zwf_disc( 23.5, 44.5, 5.5, 3.6 ), $g, array( 'deep' => 1 ) );
		$C->dot( zwf_disc( 23.5, 44.5, 1.5, 1.2 ), zwf_rgb( '#d02030' ) );
		$C->fill( zwf_half( array( 44 => array( 7, 8 ), 45 => array( 7, 8 ) ) ), $g, array( 'line' => false, 'flat' => true ) );
	}

	// Testa.
	if ( ! $full && empty( $style['back'] ) || in_array( $get( 'capelli', 'stile', '' ), array( 'lungo_dietro', 'rasatura' ), true ) ) {
		$C->fill( zwf_half( array( 19 => array( 14, 15 ), 20 => array( 14, 16 ), 21 => array( 14, 16 ), 22 => array( 14, 16 ), 23 => array( 14, 15 ) ), 'rasatura' === $get( 'capelli', 'stile', '' ) ? -1 : 0 ), $skin, array( 'deep' => 1 ) );
	}
	$C->fill( $head, $skin, array( 'deep' => 2 ) );

	// Pittura e maschera.
	$dy    = 22;
	$eyeb  = zwf_half( array( 20 => array( 5, 8 ), 21 => array( 4, 9 ), 22 => array( 4, 9 ), 23 => array( 4, 9 ), 24 => array( 5, 8 ) ) );
	$paint = isset( $r['pittura'] ) ? $r['pittura'] : null;
	if ( $paint ) {
		$p1 = zwf_ramp( isset( $paint['colore'] ) ? $paint['colore'] : '#101014' );
		$p2 = zwf_ramp( isset( $paint['colore2'] ) ? $paint['colore2'] : '#c01820' );
		switch ( $paint['tipo'] ) {
			case 'occhi':
				$C->dot( zwf_half( array( 18 => array( 3, 11 ), 19 => array( 2, 12 ), 20 => array( 1, 14 ), 21 => array( 1, 14 ), 22 => array( 1, 14 ), 23 => array( 1, 13 ), 24 => array( 2, 12 ), 25 => array( 3, 10 ), 26 => array( 5, 8 ) ) ), $p1[2], $head );
				break;
			case 'lacrime':
				$C->dot( zwf_half( array_fill_keys( range( 24, 29 ), array( array( 5, 5 ), array( 8, 8 ) ) ) ), $p1[2], $head );
				break;
			case 'meta':
				$C->fill( array_filter( $head, function ( $i ) { return $i % ZWF_W >= 24; }, ARRAY_FILTER_USE_KEY ), $p1, array( 'line' => false ) );
				break;
			case 'bianca':
				$C->fill( $head, zwf_ramp( '#f0f0f0' ), array( 'line' => false ) );
				$C->dot( zwf_half( array( 17 => array( 6, 7 ), 18 => array( 4, 9 ), 19 => array( 3, 10 ), 20 => array( 3, 10 ), 21 => array( 2, 11 ), 22 => array( 2, 11 ), 23 => array( 2, 11 ), 24 => array( 3, 10 ), 25 => array( 3, 9 ), 26 => array( 5, 8 ), 27 => array( 6, 7 ), 28 => array( 6, 6 ) ) ), $p1[2] );
				break;
			case 'demone':
				$C->dot( array_filter( $head, function ( $i ) { return $i < 20 * ZWF_W; }, ARRAY_FILTER_USE_KEY ), $p2[2] );
				$C->dot( zwf_half( array( 12 => array( 0, 3 ), 13 => array( 2, 6 ), 15 => array( 4, 12 ), 16 => array( 3, 14 ), 17 => array( 2, 14 ), 18 => array( 2, 13 ), 19 => array( 2, 12 ), 20 => array( 2, 12 ), 21 => array( 2, 11 ), 22 => array( 2, 11 ), 23 => array( 2, 11 ), 24 => array( 3, 10 ), 26 => array( 8, 13 ), 27 => array( 0, 12 ), 28 => array( 0, 11 ), 29 => array( 0, 10 ), 30 => array( 2, 8 ), 31 => array( 3, 6 ) ) ), $p1[2], $head );
				$C->dot( zwf_half( array( 27 => array( array( 1, 1 ), array( 3, 3 ), array( 5, 5 ), array( 7, 7 ) ), 29 => array( array( 0, 0 ), array( 2, 2 ), array( 4, 4 ), array( 6, 6 ) ) ) ), array( 240, 240, 240 ) );
				break;
			case 'guerra':
				$C->dot( zwf_half( array( 26 => array( 8, 13 ), 28 => array( 7, 12 ) ) ), $p1[2], $head );
				break;
			case 'stella':
				zwf_stamp( $C, 25, 15, array( '.....a.....', '....aaa....', '....aaa....', 'aaaaaaaaaaa', '.aaaaaaaaa.', '..aaaaaaa..', '..aaaaaaa..', '.aaaaaaaaa.', '.aaa...aaa.', '.a.......a.' ), array( 'a' => $p1[2] ), $head );
				break;
		}
	}
	if ( $mask ) {
		$m1   = zwf_ramp( $mask['colore'] );
		$m2   = zwf_ramp( isset( $mask['colore2'] ) ? $mask['colore2'] : '#f0f0f0' );
		$m3   = zwf_ramp( isset( $mask['colore3'] ) ? $mask['colore3'] : ( isset( $mask['colore2'] ) ? $mask['colore2'] : '#f0f0f0' ) );
		$type = isset( $mask['tipo'] ) ? $mask['tipo'] : 'intera';
		$area = 'mezza' === $type ? zwf_half( array( 17 => array( 2, 13 ), 18 => array( 0, 14 ), 19 => array( 0, 14 ), 20 => array( 0, 14 ), 21 => array( 0, 14 ), 22 => array( 0, 14 ), 23 => array( 0, 14 ), 24 => array( 0, 13 ), 25 => array( 2, 12 ), 26 => array( 4, 10 ) ) ) : $head;
		$C->fill( array_intersect_key( $area, $head ), $m1, array( 'line' => 'mezza' === $type, 'clip' => $head ) );
		$des = isset( $mask['disegno'] ) ? $mask['disegno'] : 'liscia';
		$pts = array(
			'fiamme'    => array( 9 => array( 5, 7 ), 10 => array( 4, 8 ), 11 => array( array( 3, 5 ), array( 7, 10 ) ), 12 => array( array( 3, 4 ), array( 8, 11 ) ), 13 => array( array( 2, 4 ), array( 9, 12 ) ), 14 => array( array( 2, 5 ), array( 10, 13 ) ), 15 => array( array( 3, 8 ), array( 11, 14 ) ), 16 => array( 4, 14 ), 27 => array( 10, 13 ), 28 => array( 8, 12 ), 29 => array( 7, 11 ), 30 => array( 7, 9 ) ),
			'croce'     => array( 9 => array( 0, 1 ), 10 => array( 0, 1 ), 11 => array( 0, 1 ), 12 => array( 0, 5 ), 13 => array( 0, 5 ), 14 => array( 0, 1 ), 15 => array( 0, 1 ), 16 => array( 0, 1 ), 17 => array( 0, 1 ), 18 => array( 0, 0 ) ),
			'ali'       => array( 10 => array( 7, 9 ), 11 => array( 6, 11 ), 12 => array( 4, 12 ), 13 => array( 3, 13 ), 14 => array( 2, 13 ), 15 => array( 1, 6 ), 16 => array( 0, 4 ), 17 => array( 0, 2 ), 18 => array( 0, 2 ), 19 => array( 0, 1 ), 27 => array( 9, 13 ), 28 => array( 10, 12 ) ),
			'teschio'   => array( 12 => array( 5, 9 ), 13 => array( 3, 11 ), 14 => array( 2, 12 ), 25 => array( 0, 1 ), 26 => array( 0, 1 ), 28 => array( array( 0, 0 ), array( 2, 2 ), array( 4, 4 ), array( 6, 6 ), array( 8, 8 ) ), 29 => array( 0, 9 ), 30 => array( array( 0, 0 ), array( 2, 2 ), array( 4, 4 ), array( 6, 6 ) ) ),
			'strisce'   => array( 8 => array( 0, 1 ), 9 => array( array( 0, 1 ), array( 5, 6 ) ), 10 => array( array( 0, 1 ), array( 5, 6 ) ), 11 => array( array( 0, 1 ), array( 5, 6 ), array( 10, 11 ) ), 12 => array( array( 0, 1 ), array( 5, 6 ), array( 10, 11 ) ), 13 => array( array( 0, 1 ), array( 5, 6 ), array( 10, 11 ) ), 14 => array( array( 0, 1 ), array( 5, 6 ), array( 10, 11 ) ), 15 => array( array( 0, 1 ), array( 6, 7 ), array( 11, 12 ) ), 16 => array( 0, 1 ) ),
			'stella'    => array( 9 => array( 0, 0 ), 10 => array( 0, 1 ), 11 => array( 0, 1 ), 12 => array( 0, 5 ), 13 => array( 0, 4 ), 14 => array( 0, 3 ), 15 => array( 0, 3 ), 16 => array( array( 1, 4 ) ), 17 => array( 3, 4 ) ),
			'ragnatela' => array( 8 => array( 0, 0 ), 9 => array( 0, 0 ), 10 => array( 0, 4 ), 11 => array( array( 0, 0 ), array( 5, 7 ) ), 12 => array( array( 0, 0 ), array( 8, 10 ) ), 13 => array( array( 0, 4 ), array( 11, 12 ) ), 14 => array( array( 0, 0 ), array( 5, 8 ) ), 15 => array( array( 0, 0 ), array( 9, 12 ) ), 16 => array( 0, 3 ), 27 => array( 9, 13 ), 29 => array( 7, 11 ) ),
			'denti'     => array( 26 => array( 0, 8 ), 27 => array( array( 0, 0 ), array( 2, 2 ), array( 4, 4 ), array( 6, 6 ), array( 8, 9 ) ), 28 => array( 0, 9 ), 29 => array( array( 1, 1 ), array( 3, 3 ), array( 5, 5 ), array( 7, 8 ) ), 30 => array( 0, 7 ) ),
			'liscia'    => array(),
		);
		if ( $pts[ $des ] ) {
			$C->dot( zwf_half( $pts[ $des ] ), $m2[2], array_intersect_key( $area, $head ) );
		}
		// Bordo degli occhi.
		$C->dot( zwf_half( array( 18 => array( 6, 11 ), 19 => array( 4, 12 ), 20 => array( 3, 12 ), 21 => array( 2, 11 ), 22 => array( 2, 11 ), 23 => array( 2, 11 ), 24 => array( 3, 10 ), 25 => array( 4, 9 ) ) ), $m3[2], $head );
		if ( 'intera' === $type ) {
			$C->fill( zwf_half( array( 27 => array( 0, 4 ), 28 => array( 0, 5 ), 29 => array( 0, 5 ), 30 => array( 0, 4 ) ) ), $skin, array( 'deep' => 1 ) );
		}
		if ( ! empty( $mask['corna'] ) ) {
			$C->fill( zwf_half( array( 3 => array( 13, 14 ), 4 => array( 12, 14 ), 5 => array( 11, 14 ), 6 => array( 10, 14 ), 7 => array( 9, 13 ), 8 => array( 8, 13 ), 9 => array( 8, 12 ) ) ), $m2, array( 'deep' => 1 ) );
		}
	}

	// Occhi alla Funko: bottoni neri con un riflesso.
	$shade = $get( 'occhi', 'trucco', null );
	if ( $shade && ! $full ) {
		$C->dot( zwf_half( array( 18 => array( 5, 10 ), 19 => array( 4, 11 ), 20 => array( 3, 11 ), 21 => array( 3, 11 ) ) ), zwf_ramp( $shade )[2], $head );
	}
	$white = $get( 'occhi', 'bianchi', false );
	$C->dot( $eyeb, $white ? array( 246, 246, 250 ) : array( 16, 12, 24 ) );
	if ( ! $white ) {
		foreach ( array( 15, 30 ) as $x ) {
			$C->px[ 21 * ZWF_W + $x ]     = array( 255, 255, 255 );
			$C->px[ 21 * ZWF_W + $x + 1 ] = array( 255, 255, 255 );
			$C->px[ 22 * ZWF_W + $x ]     = array( 255, 255, 255 );
			$C->px[ 24 * ZWF_W + $x + 2 ] = array( 84, 76, 120 );
		}
	}
	if ( $get( 'occhi', 'ciglia', $fem ) && ! $full ) {
		$C->dot( zwf_half( array( 19 => array( 9, 10 ), 20 => array( 9, 11 ) ) ), array( 16, 12, 24 ) );
	}
	$brow = $get( 'occhi', 'sopracciglia', $fem ? 'sottili' : 'normali' );
	if ( ! $full && 'nessuna' !== $brow && ! ( $paint && in_array( $paint['tipo'], array( 'bianca', 'demone' ), true ) ) ) {
		$shapes = array(
			'normali'    => array( 17 => array( 4, 9 ), 16 => array( 6, 10 ) ),
			'arrabbiate' => array( 18 => array( 3, 5 ), 17 => array( 4, 8 ), 16 => array( 7, 10 ) ),
			'folte'      => array( 18 => array( 3, 7 ), 17 => array( 3, 10 ), 16 => array( 5, 10 ) ),
			'sottili'    => array( 17 => array( 4, 6 ), 16 => array( 6, 9 ) ),
			'alzata'     => array( 17 => array( 4, 9 ), 16 => array( 6, 10 ) ),
		);
		$bc = zwf_ramp( $get( 'barba', 'colore', $get( 'capelli', 'colore', '#2a1c14' ) ) );
		$bc = array_sum( $bc[2] ) > 500 ? $bc[1] : zwf_mix( $bc[2], $bc[0], .4 );
		if ( 'alzata' === $brow ) {
			$C->dot( zwf_half( $shapes['normali'], -1 ), $bc );
			$C->dot( zwf_half( array( 15 => array( 4, 9 ), 14 => array( 6, 10 ) ), 1 ), $bc );
		} else {
			$C->dot( zwf_half( $shapes[ $brow ] ), $bc );
		}
	}
	if ( ! $full ) {
		$C->dot( zwf_half( array( 26 => array( 0, 1 ) ) ), $skin[1] );
		$C->dot( zwf_half( array( 25 => array( 0, 0 ) ) ), $skin[3] );
	}

	// Barba.
	$beard = $get( 'barba', 'stile', null );
	if ( $beard && ( ! $full || in_array( $beard, array( 'lunga', 'piena' ), true ) ) ) {
		$b    = zwf_ramp( $get( 'barba', 'colore', $get( 'capelli', 'colore', '#2a1c14' ) ) );
		$edge = function ( $th, $chin ) use ( $head ) {
			$m = array();
			foreach ( $head as $i => $_ ) {
				$y = intdiv( $i, ZWF_W );
				$x = $i % ZWF_W;
				$d = $x < 24 ? 23 - $x : $x - 24;
				if ( $y >= $chin || ( $y >= 21 && $d >= $th + max( 0, 24 - $y ) * .8 - max( 0, $y - 25 ) * 1.2 ) ) {
					$m[ $i ] = 1;
				}
			}
			return $m;
		};
		$must = zwf_half( array( 27 => array( 0, 5 ), 28 => array( 3, 6 ) ) );
		$lip  = zwf_half( array( 28 => array( 0, 2 ) ) );
		switch ( $beard ) {
			case 'ombra':
				foreach ( $edge( 11, 29 ) + $must as $i => $_ ) {
					$C->px[ $i ] = zwf_mix( $C->px[ $i ], $b[1], .34 );
				}
				break;
			case 'corta':
				$C->fill( array_diff_key( $edge( 12, 30 ) + $must, $lip ), $b, array( 'line' => false, 'deep' => 1 ) );
				break;
			case 'piena':
			case 'lunga':
				$m = $edge( 11, 29 ) + $must;
				if ( 'lunga' === $beard ) {
					$m += zwf_half( array( 31 => array( 0, 10 ), 32 => array( 0, 10 ), 33 => array( 0, 9 ), 34 => array( 0, 8 ), 35 => array( 0, 7 ), 36 => array( 0, 6 ), 37 => array( 0, 5 ), 38 => array( 0, 3 ), 39 => array( 0, 1 ) ) );
				} else {
					$m += zwf_half( array( 32 => array( 0, 8 ), 33 => array( 0, 6 ) ) );
				}
				$m = array_diff_key( $m, $lip );
				$C->fill( $m, $b, array( 'line' => 'lunga' === $beard, 'deep' => 2 ) );
				foreach ( $m as $i => $_ ) {
					if ( 0 === ( $i % ZWF_W + intdiv( $i, ZWF_W * 2 ) ) % 4 ) {
						$C->px[ $i ] = $b[1];
					}
				}
				break;
			case 'pizzetto':
				$C->fill( array_diff_key( zwf_half( array( 27 => array( 0, 4 ), 28 => array( 3, 4 ), 29 => array( 0, 4 ), 30 => array( 0, 4 ), 31 => array( 0, 3 ), 32 => array( 0, 2 ) ) ), $lip ), $b, array( 'line' => false, 'deep' => 1 ) );
				break;
			case 'baffi':
				$C->fill( zwf_half( array( 26 => array( 1, 4 ), 27 => array( 0, 6 ) ) ), $b, array( 'line' => false, 'deep' => 1 ) );
				break;
			case 'manubrio':
				$C->fill( zwf_half( array( 26 => array( 1, 4 ), 27 => array( 0, 6 ), 28 => array( 4, 6 ), 29 => array( 4, 6 ), 30 => array( 4, 6 ), 31 => array( 4, 5 ) ) ), $b, array( 'line' => false, 'deep' => 1 ) );
				break;
			case 'mosca':
				$C->dot( zwf_half( array( 30 => array( 0, 1 ), 31 => array( 0, 0 ) ) ), $b[2] );
				break;
			case 'basette':
				$C->fill( array_intersect_key( zwf_half( array_fill_keys( range( 19, 28 ), array( 11, 15 ) ) ), $head ), $b, array( 'line' => false, 'deep' => 1 ) );
				break;
		}
	}
	// Bocca.
	$mouth = isset( $r['bocca'] ) ? $r['bocca'] : 'seria';
	if ( ! $mask || 'chiusa' !== ( isset( $mask['tipo'] ) ? $mask['tipo'] : 'intera' ) ) {
		$dark = array( 60, 18, 30 );
		$lip  = isset( $r['rossetto'] ) ? zwf_ramp( $r['rossetto'] )[2] : ( $fem ? zwf_mix( $skin[2], array( 200, 40, 60 ), .55 ) : $dark );
		switch ( $mouth ) {
			case 'seria':
				$C->dot( zwf_half( array( 28 => array( 0, $fem ? 1 : 2 ) ) + ( $fem ? array( 29 => array( 0, 0 ) ) : array() ) ), $lip );
				break;
			case 'sorriso':
				$C->dot( zwf_half( array( 27 => array( 4, 4 ), 28 => array( 0, 3 ), 29 => array( 0, 2 ) ) ), $lip );
				$C->dot( zwf_half( array( 28 => array( 0, 2 ) ) ), array( 250, 250, 250 ) );
				break;
			case 'ghigno':
				$C->dot( zwf_half( array( 28 => array( 0, 2 ) ) ) + zwf_half( array( 27 => array( 3, 4 ) ), 1 ), $lip );
				break;
			case 'urlo':
				$C->dot( zwf_half( array( 27 => array( 0, 3 ), 28 => array( 0, 4 ), 29 => array( 0, 4 ), 30 => array( 0, 3 ) ) ), $dark );
				$C->dot( zwf_half( array( 27 => array( 0, 2 ) ) ), array( 250, 250, 250 ) );
				break;
			case 'rossetto':
				$C->dot( zwf_half( array( 27 => array( 1, 2 ), 28 => array( 0, 3 ), 29 => array( 0, 2 ) ) ), $lip );
				break;
			case 'lingua':
				$C->dot( zwf_half( array( 28 => array( 0, 3 ) ) ), $dark );
				$C->dot( zwf_half( array( 29 => array( 0, 1 ), 30 => array( 0, 1 ) ) ), array( 232, 96, 120 ) );
				break;
		}
	}
	if ( in_array( 'viso', $tat, true ) ) {
		$C->dot( zwf_half( array( 25 => array( 11, 12 ), 26 => array( 11, 11 ) ), 1 ), $tcol, $head );
	}

	// Capelli davanti.
	if ( ! $full ) {
		if ( ! empty( $style['shade'] ) ) {
			foreach ( $head as $i => $_ ) {
				$y = intdiv( $i, ZWF_W );
				$d = $i % ZWF_W < 24 ? 23 - $i % ZWF_W : $i % ZWF_W - 24;
				if ( $y < zwf_line( array( array( 0, 11 ), array( 9, 11 ), array( 13, 15 ), array( 16, 19 ) ), $d ) ) {
					$C->px[ $i ] = zwf_mix( $C->px[ $i ], $hair[1], .38 );
				}
			}
		}
		$front = array();
		if ( isset( $style['line'] ) ) {
			$cap = zwf_blob( 20 - $style['up'] * .5, $hx + $style['wide'], 12.6 + $style['up'] * .5, $hn );
			foreach ( $cap as $i => $_ ) {
				$y = intdiv( $i, ZWF_W );
				$x = $i % ZWF_W;
				$d = $x < 24 ? 23 - $x : $x - 24;
				$l = zwf_line( $style['line'], $d );
				if ( ! empty( $style['sweep'] ) ) {
					$l += ( $x - 24 ) * .12;
				}
				if ( ! empty( $style['spikes'] ) ) {
					$l += array( 0, 2, 3, 1 )[ $x % 4 ] - 1;
				}
				if ( $y <= $l || ( $d >= 13 && $y <= $style['side'] ) ) {
					$front[ $i ] = 1;
				}
				if ( ! empty( $style['onesided'] ) && $x < 15 ) {
					unset( $front[ $i ] );
				}
			}
			if ( ! empty( $style['spikes'] ) ) {
				foreach ( array( 9, 14, 20, 27, 33, 38 ) as $n => $x ) {
					$y0      = array( 7, 4, 2, 2, 4, 7 )[ $n ];
					$front  += zwf_disc( $x, $y0 + 2, 1.6, 2.6 );
				}
			}
			if ( ! empty( $style['sweep'] ) ) {
				$front += zwf_disc( 29, 5, 9, 3.6 ) + zwf_disc( 34, 6, 5, 3.5 );
			}
			if ( ! empty( $style['curly'] ) ) {
				for ( $a = 0; $a < 12; $a++ ) {
					$rx = $hx + $style['wide'] - 1;
					$front += zwf_disc( 23.5 + cos( M_PI + $a * M_PI / 11 ) * $rx, 17 - $style['up'] * .5 + sin( M_PI + $a * M_PI / 11 ) * ( 9 + $style['up'] * .6 ), 2.6 );
				}
			}
			if ( ! empty( $style['fade'] ) || ! empty( $style['onesided'] ) ) {
				foreach ( $head as $i => $_ ) {
					$y = intdiv( $i, ZWF_W );
					$x = $i % ZWF_W;
					$d = $x < 24 ? 23 - $x : $x - 24;
					if ( $y < 20 && $d >= 11 && ( ! empty( $style['fade'] ) || $x < 16 ) ) {
						$C->px[ $i ] = zwf_mix( $C->px[ $i ], $hair[1], $y < 16 ? .6 : .35 );
					}
				}
			}
			$C->fill( $front, $hair, array( 'deep' => 2 ) );
			$strands( $front, $hair, $style, 5 );
			if ( ! empty( $style['slick'] ) ) {
				foreach ( $front as $i => $_ ) {
					$x = $i % ZWF_W;
					if ( 0 === $x % 3 && intdiv( $i, ZWF_W ) < 12 ) {
						$C->px[ $i ] = $hair[1];
					}
				}
			}
			if ( ! empty( $style['rows'] ) ) {
				foreach ( $front as $i => $_ ) {
					if ( 0 === $i % ZWF_W % 4 ) {
						$C->px[ $i ] = zwf_mix( $skin[1], $hair[2], .4 );
					} elseif ( 0 === ( intdiv( $i, ZWF_W ) % 2 ) ) {
						$C->px[ $i ] = $hair[1];
					}
				}
			}
			if ( empty( $style['curly'] ) && empty( $style['ropes'] ) && empty( $style['rows'] ) ) { // Riflesso.
				foreach ( $front as $i => $_ ) {
					$y = intdiv( $i, ZWF_W );
					$x = $i % ZWF_W;
					if ( $y === 7 - intdiv( $style['up'], 2 ) + intdiv( abs( $x - 19 ), 4 ) && $x > 11 && $x < 29 && $x % 5 ) {
						$C->px[ $i ] = $hair[3];
					}
				}
			}
		}
		if ( ! empty( $style['mohawk'] ) ) {
			$h    = $style['mohawk'];
			$wd   = $h > 5 ? 4 : 8;
			$rows = array();
			for ( $y = 9 - $h; $y <= 13; $y++ ) {
				$rows[ $y ] = array( 0, $wd - ( $y < 10 - $h + 2 ? 2 : 0 ) );
			}
			foreach ( $head as $i => $_ ) {
				if ( intdiv( $i, ZWF_W ) < 17 ) {
					$C->px[ $i ] = zwf_mix( $C->px[ $i ], $hair[1], .3 );
				}
			}
			$front = zwf_half( $rows );
			$C->fill( $front, $hair );
			$strands( $front, $hair, array( 'ropes' => false ), 3 );
		}
		if ( ! empty( $style['bun'] ) ) {
			$m      = zwf_disc( 23.5, 4, 5.5, 4 );
			$front += $m;
			$C->fill( $m, $hair );
			$C->dot( zwf_half( array( 8 => array( 0, 3 ) ) ), $hair[0] );
		}
		if ( ! empty( $style['top'] ) ) {
			$m = array();
			foreach ( array( 15, 19, 23, 27, 31 ) as $n => $x ) {
				$m += zwf_disc( $x + ( $n - 2 ) * .8, 5 + abs( $n - 2 ), 2, 4 );
			}
			$front += $m;
			$C->fill( $m, $hair );
		}
		if ( ! empty( $style['lock'] ) ) {
			list( $d0, $d1, $bot ) = $style['lock'];
			$rows = array();
			for ( $y = 24; $y <= $bot; $y++ ) {
				$w          = ! empty( $style['back'][2] ) ? round( sin( $y * .9 ) * .9 ) : 0;
				$rows[ $y ] = array( $d0 - 1 + max( 0, 28 - $y ) * .5 + $w, $d1 + $w - ( $y > $bot - 3 ? ( $y - $bot + 3 ) : 0 ) );
			}
			$m      = zwf_half( $rows );
			$front += $m;
			$C->fill( $m, $hair, array( 'deep' => 1 ) );
			$strands( $m, $hair, $style, 3 );
		}
		if ( ! empty( $style['braids'] ) ) {
			$m = zwf_half( array_fill_keys( range( 25, 43 ), array( 12, 15 ) ) );
			$front += $m;
			$C->fill( $m, $hair, array( 'deep' => 1 ) );
			foreach ( $m as $i => $_ ) {
				if ( 0 === ( intdiv( $i, ZWF_W ) + ( $i % ZWF_W < 24 ? $i : -$i ) % ZWF_W ) % 3 ) {
					$C->px[ $i ] = $hair[0];
				}
			}
		}
		$tint( $front, $style );
	}

	// Extra sul viso e sulla testa.
	if ( $has( 'occhiali_sole' ) || $has( 'occhiali' ) ) {
		$sun = $has( 'occhiali_sole' );
		$g   = zwf_ramp( $xcol( $sun ? 'occhiali_sole' : 'occhiali', '#101018' ) );
		$m   = zwf_half( array( 19 => array( 2, 12 ), 20 => array( 0, 14 ), 21 => array( 2, 12 ), 22 => array( 2, 12 ), 23 => array( 2, 12 ), 24 => array( 3, 11 ), 25 => array( 4, 9 ) ) );
		if ( $sun ) {
			$C->dot( $m, $g[2] );
			foreach ( array( 14, 30 ) as $x ) {
				$C->px[ 21 * ZWF_W + $x ] = $C->px[ 21 * ZWF_W + $x + 1 ] = $C->px[ 22 * ZWF_W + $x ] = $g[3];
			}
		} else {
			foreach ( $m as $i => $_ ) {
				if ( ! isset( $m[ $i - 1 ], $m[ $i + 1 ], $m[ $i - ZWF_W ], $m[ $i + ZWF_W ] ) ) {
					$C->px[ $i ] = $g[2];
				}
			}
		}
	}
	if ( $has( 'benda' ) ) {
		$C->dot( zwf_half( array( 19 => array( 4, 9 ), 20 => array( 3, 10 ), 21 => array( 3, 10 ), 22 => array( 3, 10 ), 23 => array( 3, 10 ), 24 => array( 4, 9 ), 25 => array( 5, 8 ) ), 1 ), zwf_rgb( $xcol( 'benda', '#141418' ) ) );
	}
	if ( $has( 'fascia' ) || $has( 'bandana' ) ) {
		$b  = zwf_ramp( $xcol( $has( 'fascia' ) ? 'fascia' : 'bandana', '#c02028' ) );
		$hh = zwf_blob( 20, $hx + .8, 13.4, $hn );
		$hb = $has( 'bandana' );
		$m  = array_filter( $hh, function ( $i ) use ( $hb ) { $y = intdiv( $i, ZWF_W ); return $y <= 15 && ( $hb || $y >= 12 ); }, ARRAY_FILTER_USE_KEY );
		$C->fill( $m, $b );
		if ( $hb ) {
			foreach ( $m as $i => $_ ) {
				if ( 0 === ( $i % ZWF_W * 2 + intdiv( $i, ZWF_W ) * 3 ) % 9 ) {
					$C->px[ $i ] = $b[3];
				}
			}
		}
	}
	if ( $has( 'cappello' ) ) {
		$b = zwf_ramp( $xcol( 'cappello', '#202028' ) );
		$C->fill( zwf_blob( 15, $hx + 1, 11, 2.6, 0, 14 ), $b );
		$C->fill( zwf_half( array( 14 => array( 0, 13 ), 15 => array( 0, 14 ), 16 => array( 0, 12 ) ) ), $b, array( 'deep' => 1 ) );
	}
	if ( $has( 'cowboy' ) ) {
		$b = zwf_ramp( $xcol( 'cowboy', '#5a3a20' ) );
		$C->fill( zwf_blob( 11, 10, 9, 3, 2, 11 ), $b );
		$C->fill( zwf_half( array( 9 => array( 19, 21 ), 10 => array( 15, 21 ), 11 => array( 0, 20 ), 12 => array( 0, 18 ), 13 => array( 0, 14 ) ) ), $b, array( 'deep' => 1 ) );
	}
	if ( $has( 'cilindro' ) ) {
		$b = zwf_ramp( $xcol( 'cilindro', '#181820' ) );
		$C->fill( zwf_half( array_fill_keys( range( 1, 10 ), array( 0, 9 ) ) ), $b );
		$C->dot( zwf_half( array( 8 => array( 0, 9 ), 9 => array( 0, 9 ) ) ), array( 192, 32, 40 ) );
		$C->fill( zwf_half( array( 11 => array( 0, 16 ), 12 => array( 0, 15 ) ) ), $b, array( 'deep' => 1 ) );
	}
	if ( $has( 'corona' ) ) {
		$b = zwf_ramp( $xcol( 'corona', '#f0c030' ) );
		$C->fill( zwf_half( array( 2 => array( array( 0, 0 ), array( 6, 6 ), array( 11, 11 ) ), 3 => array( array( 0, 1 ), array( 5, 7 ), array( 10, 11 ) ), 4 => array( array( 0, 2 ), array( 4, 11 ) ), 5 => array( 0, 11 ), 6 => array( 0, 11 ), 7 => array( 0, 11 ), 8 => array( 0, 11 ) ) ), $b, array( 'deep' => 1 ) );
		$C->dot( zwf_half( array( 6 => array( array( 0, 0 ), array( 6, 6 ) ) ) ), array( 208, 32, 48 ) );
	}
	if ( $has( 'cerchietto' ) ) {
		$b = zwf_ramp( $xcol( 'cerchietto', '#e02030' ) );
		$a = zwf_blob( 18, $hx + 2, 14, 2.4, 0, 18 );
		$C->fill( array_diff_key( $a, zwf_blob( 18.5, $hx, 12, 2.4, 0, 19 ) ), $b, array( 'flat' => true ) );
	}
	if ( $has( 'orecchie' ) ) {
		$b = zwf_ramp( $xcol( 'orecchie', $get( 'capelli', 'colore', '#202028' ) ) );
		$C->fill( zwf_half( array( 1 => array( 11, 11 ), 2 => array( 10, 12 ), 3 => array( 9, 13 ), 4 => array( 8, 13 ), 5 => array( 7, 14 ), 6 => array( 7, 14 ) ) ), $b, array( 'deep' => 1 ) );
	}
	if ( $has( 'orecchini' ) ) {
		$C->dot( zwf_half( array( 25 => array( 15, 15 ), 26 => array( 15, 15 ) ) ), zwf_ramp( $xcol( 'orecchini', '#f0c030' ) )[2] );
	}
	if ( $has( 'paradenti' ) ) {
		$C->dot( zwf_half( array( 28 => array( 0, 3 ) ) ), zwf_ramp( $xcol( 'paradenti', '#f0f0f0' ) )[2] );
	}
	if ( $has( 'guanto_oro' ) ) {
		$C->fill( array_filter( $arms + $hands, function ( $i ) { return $i % ZWF_W >= 24 && $i >= 42 * ZWF_W; }, ARRAY_FILTER_USE_KEY ), zwf_ramp( $xcol( 'guanto_oro', '#e8b020' ) ), array( 'deep' => 1 ) );
	}
	foreach ( isset( $r['timbri'] ) ? $r['timbri'] : array() as $s ) {
		zwf_stamp( $C, (int) $s['x'], (int) $s['y'], $s['righe'], array_map( 'zwf_rgb', $s['colori'] ) );
	}

	$C->shift( -$alt );
	$B->shift( -$alt );
	if ( $opt['log'] ) { // Per gli stili: le forme, dal fondo al primo piano.
		$L->flush();
		return array( $B, $L, $C );
	}
	$C->px += $L->px + $B->px;
	$C->outline();
	if ( $opt['shadow'] ) {
		foreach ( $C->px as $i => $c ) {
			$edge        = ! isset( $C->px[ $i - 1 ], $C->px[ $i + 1 ], $C->px[ $i - ZWF_W ], $C->px[ $i + ZWF_W ] );
			$C->px[ $i ] = $edge ? array( 120, 104, 200 ) : array( 32, 26, 62 );
		}
	}
	return $C;
}

function zwf_map_deep( $v, $fn ) {
	return is_array( $v ) ? array_map( function ( $x ) use ( $fn ) { return zwf_map_deep( $x, $fn ); }, $v ) : $fn( $v );
}
