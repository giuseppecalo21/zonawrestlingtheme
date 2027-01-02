<?php
/**
 * Gli stili: lo stesso pupazzo, ridipinto con altre ombre, altri contorni o più definizione.
 *
 * draw.php registra le forme in ordine; qui ogni forma viene ridisegnata alla scala dello stile (scala 1 = gli stessi
 * pixel di sempre) e riceve una luce nuova. Una correzione alla scheda vale quindi per tutti gli stili.
 */

defined( 'ABSPATH' ) || defined( 'ZW_FANTA_TEST' ) || exit;

function zwf_looks() {
	return array(
		// scala; toni; retino; luce [x,y]; contrasto; bordo interno ed esterno (in pixel della tela 48×64); riflesso di taglio.
		'sfumato'   => array( 'nome' => 'Ombre morbide', 'k' => 1, 'steps' => 9, 'light' => array( -.6, -.8 ), 'contrast' => 1.15, 'round' => .85 ),
		'arena'     => array( 'nome' => 'Luci d’arena', 'k' => 1, 'steps' => 4, 'dither' => .62, 'light' => array( -.95, -.4 ), 'contrast' => 1.38, 'round' => .9, 'rim' => array( 96, 190, 255 ) ),
		'tascabile' => array( 'nome' => 'Tascabile', 'k' => 1, 'steps' => 3, 'light' => array( -.2, -1 ), 'contrast' => .95, 'round' => .35, 'strand' => .5 ),
		'trentadue' => array( 'nome' => '32 bit', 'k' => 2, 'steps' => 8, 'dither' => .35, 'light' => array( -.6, -.75 ), 'contrast' => 1.05, 'round' => .8, 'in' => .5, 'out' => .5 ),
		'liscio'    => array( 'nome' => 'Senza pixel', 'k' => 6, 'steps' => 0, 'light' => array( -.55, -.8 ), 'contrast' => 1, 'round' => .85, 'strand' => .15, 'in' => .34, 'out' => .75 ),
	);
}

/** Colore di una tinta a una certa luce: 0 = ombra piena, .5 = base, 1 = luce piena. */
function zwf_lit( $c, $t, $look ) {
	$lum = ( $c[0] * 3 + $c[1] * 6 + $c[2] ) / 10;
	$t   = max( -.25, min( 1.15, $t ) );
	switch ( $look ) {
		case 'arena':
			$d = $t < .5 ? zwf_mix( $c, array( 22, 6, 58 ), ( .5 - $t ) * 1.42 ) : zwf_mix( $c, array( 255, 232, 170 ), ( $t - .5 ) * ( $lum < 50 ? .5 : .9 ) );
			break;
		case 'tascabile':
			$m = ( $c[0] + $c[1] + $c[2] ) / 3; // Più chiaro e più acceso, come sugli schermi senza luce.
			$c = array_map( function ( $v ) use ( $m ) { return max( 0, min( 255, 30 + ( $m + ( $v - $m ) * 1.2 ) * .9 ) ); }, $c );
			$d = $t < .5 ? zwf_mix( $c, array( 74, 56, 138 ), ( .5 - $t ) * .8 ) : zwf_mix( $c, array( 255, 255, 236 ), ( $t - .5 ) * .9 );
			break;
		default:
			$d = $t < .5 ? zwf_mix( $c, array( 34, 12, 74 ), ( .5 - $t ) * ( $lum < 60 ? 1.05 : .98 ) ) : zwf_mix( $c, array( 255, 240, 200 ), ( $t - .5 ) * ( $lum < 50 ? .62 : .84 ) );
	}
	return $d;
}

/** Porta una maschera alla scala dello stile: i gradini diventano curve. Valori fra 0 e 1, bordo a 0.5. */
function zwf_grow( $mask, $k, $dy, $soft ) {
	$rows = array();
	$x0   = 99; $x1 = -1; $y0 = 99; $y1 = -1;
	foreach ( $mask as $i => $_ ) {
		$x = $i % ZWF_W;
		$y = intdiv( $i, ZWF_W ) + $dy;
		$rows[ $y ][ $x ] = 1;
		$x0 = min( $x0, $x ); $x1 = max( $x1, $x ); $y0 = min( $y0, $y ); $y1 = max( $y1, $y );
	}
	$pad = $soft ? 3 : 2;
	$x0 -= $pad; $x1 += $pad; $y0 -= $pad; $y1 += $pad;
	$sharp = $k < 3; // Trame fitte (denti, lacci) e scala 2: niente sfumature, o i vuoti si chiudono.
	if ( ! $soft && ! $sharp ) {
		$gap = 0;
		foreach ( $mask as $i => $_ ) {
			$gap += ! isset( $mask[ $i + 1 ] ) && isset( $mask[ $i + 2 ] ) ? 1 : 0;
		}
		$sharp = $gap > 5;
	}
	$tap = array(); // Pesi per ogni posizione dentro il pixel di partenza.
	$rad = $soft ? 3 : 2;
	for ( $s = 0; $s < $k; $s++ ) {
		$f = ( $s + .5 ) / $k - .5;
		$w = array();
		for ( $n = -$rad; $n <= $rad; $n++ ) {
			$e       = abs( $n - $f );
			$w[ $n ] = exp( -$e * $e / ( $soft ? 1.62 : ( $sharp ? .12 : .5 ) ) );
		}
		$sum = array_sum( $w );
		foreach ( $w as $n => $v ) {
			$w[ $n ] = $v / $sum;
		}
		$tap[ $s ] = array_filter( $w );
	}
	$mid = array();
	foreach ( $rows as $y => $row ) {
		$line = array();
		for ( $x = $x0; $x <= $x1; $x++ ) {
			foreach ( $tap as $s => $w ) {
				$v = 0;
				foreach ( $w as $n => $p ) {
					if ( isset( $row[ $x + $n ] ) ) {
						$v += $p;
					}
				}
				if ( $v ) {
					$line[ $x * $k + $s ] = $v;
				}
			}
		}
		$mid[ $y ] = $line;
	}
	$out = array();
	$ww  = ZWF_W * $k;
	for ( $y = max( 0, $y0 ); $y <= min( ZWF_H - 1, $y1 ); $y++ ) {
		foreach ( $tap as $s => $w ) {
			$acc = array();
			foreach ( $w as $n => $p ) {
				if ( isset( $mid[ $y + $n ] ) ) {
					foreach ( $mid[ $y + $n ] as $x => $v ) {
						$acc[ $x ] = ( isset( $acc[ $x ] ) ? $acc[ $x ] : 0 ) + $v * $p;
					}
				}
			}
			$o = ( $y * $k + $s ) * $ww;
			foreach ( $acc as $x => $v ) {
				if ( $v > .02 && $x >= 0 && $x < $ww ) {
					$out[ $o + $x ] = $v;
				}
			}
		}
	}
	return $out;
}

/** Volume di una forma: quanto ogni punto è rivolto verso la luce, da -1 a 1. Si calcola sulla tela 48×64. */
function zwf_relief( $mask, $light, $deep, $round = .6 ) {
	$h = array();
	$n = max( 1, min( 5, $deep + 2 ) );
	foreach ( $mask as $i => $_ ) { // Altezza = quanto è pieno il quadrato intorno, su due raggi.
		$sx = 0; $sy = 0;
		foreach ( array( 1, 2, $n ) as $r ) {
			$sx += ( isset( $mask[ $i + $r ] ) ? 1 : 0 ) - ( isset( $mask[ $i - $r ] ) ? 1 : 0 );
			$sy += ( isset( $mask[ $i + $r * ZWF_W ] ) ? 1 : 0 ) - ( isset( $mask[ $i - $r * ZWF_W ] ) ? 1 : 0 );
		}
		$h[ $i ] = ( $sx * -$light[0] + $sy * -$light[1] ) / 3; // Il pieno è a destra → guardo a sinistra.
	}
	for ( $pass = 0; $pass < 2; $pass++ ) { // Ammorbidisce.
		$g = array();
		foreach ( $h as $i => $v ) {
			$s = $v * 2; $c = 2;
			foreach ( array( $i - 1, $i + 1, $i - ZWF_W, $i + ZWF_W ) as $j ) {
				if ( isset( $h[ $j ] ) ) { $s += $h[ $j ]; $c++; }
			}
			$g[ $i ] = $s / $c;
		}
		$h = $g;
	}
	if ( count( $mask ) > 110 ) { // Le forme grandi sono anche tonde nel loro insieme.
		$xs = array(); $ys = array();
		foreach ( $mask as $i => $_ ) { $xs[] = $i % ZWF_W; $ys[] = intdiv( $i, ZWF_W ); }
		$cx = ( min( $xs ) + max( $xs ) ) / 2; $rx = max( 4, ( max( $xs ) - min( $xs ) ) / 2 );
		$cy = ( min( $ys ) + max( $ys ) ) / 2; $ry = max( 6, ( max( $ys ) - min( $ys ) ) / 2 );
		foreach ( $h as $i => $v ) {
			$a       = ( $i % ZWF_W - $cx ) / $rx;
			$b       = ( intdiv( $i, ZWF_W ) - $cy ) / $ry;
			$h[ $i ] = $v * .7 + ( $a * abs( $a ) * $light[0] + $b * abs( $b ) * $light[1] ) * $round;
		}
	}
	return $h;
}

/** @return array [ pixel => [r,g,b,a], larghezza, altezza ] */
function zwf_look( $recipe, $look, $opt = array() ) {
	$st  = zwf_looks()[ $look ] + array( 'round' => .6, 'strand' => .34, 'dither' => 0, 'rim' => null, 'in' => 1, 'out' => 1 );
	$k   = $st['k'];
	$ww  = ZWF_W * $k;
	$hh  = ZWF_H * $k;
	$aa  = 0 === $st['steps'];
	$bay = array( array( 0, 8, 2, 10 ), array( 12, 4, 14, 6 ), array( 3, 11, 1, 9 ), array( 15, 7, 13, 5 ) );
	$px  = array(); // [r,g,b,a] con a fra 0 e 1
	$ton = array(); // luce dell'ultima forma
	$bas = array(); // tinta dell'ultima forma: serve al contorno colorato

	$tone = function ( $t, $i ) use ( $st, $ww, $bay ) { // Porta la luce sui gradini dello stile.
		if ( ! $st['steps'] ) {
			return $t;
		}
		$q = $t * ( $st['steps'] - 1 );
		if ( $st['dither'] ) {
			$q += ( ( $bay[ intdiv( $i, $ww ) % 4 ][ $i % $ww % 4 ] + .5 ) / 16 - .5 ) * $st['dither'];
		}
		return round( $q ) / ( $st['steps'] - 1 );
	};
	$put = function ( $i, $c, $a ) use ( &$px, $aa ) {
		if ( ! $aa || $a >= 1 || ! isset( $px[ $i ] ) ) {
			$px[ $i ] = array( $c[0], $c[1], $c[2], $aa ? min( 1, $a ) : 1 );
			return;
		}
		$p  = $px[ $i ];
		$oa = $a + $p[3] * ( 1 - $a );
		$f  = $a / $oa;
		$px[ $i ] = array( $p[0] + ( $c[0] - $p[0] ) * $f, $p[1] + ( $c[1] - $p[1] ) * $f, $p[2] + ( $c[2] - $p[2] ) * $f, $oa );
	};
	$thin = function ( $mask ) {
		$n = 0;
		foreach ( $mask as $i => $_ ) {
			$n += isset( $mask[ $i - 1 ], $mask[ $i + 1 ], $mask[ $i - ZWF_W ], $mask[ $i + ZWF_W ] ) ? 1 : 0;
		}
		return $n < count( $mask ) * .42;
	};
	// Soglie del contorno: quanto fuori dal bordo arriva la riga.
	$reach = function ( $w, $soft ) { return $soft ? max( .03, .5 - $w * .36 ) : max( .03, .5 - $w * .5 ); };

	foreach ( zwf_draw( $recipe, $opt + array( 'log' => true ) ) as $layer ) {
		foreach ( $layer->log as $op ) {
			list( $type, $mask, $rgb, $o ) = $op;
			if ( ! $mask ) {
				continue;
			}
			$soft = $k > 1 && ! $thin( $mask );
			$f    = 1 === $k ? null : zwf_grow( $mask, $k, $layer->dy, $soft );
			if ( 1 === $k ) {
				$f = array();
				foreach ( $mask as $i => $_ ) {
					$i += $layer->dy * ZWF_W;
					if ( $i >= 0 && $i < ZWF_W * ZWF_H ) {
						$f[ $i ] = 1;
					}
				}
			}
			$known = zwf_tone( $rgb );
			$cut   = $soft || $k < 3 ? .5 : .4; // Le righe sottili non devono sparire.
			if ( 'dot' === $type ) {
				foreach ( $f as $i => $v ) {
					$a = $aa ? min( 1, max( 0, ( $v - $cut ) * $k * 1.3 + .5 ) ) : ( $v >= $cut ? 1 : 0 );
					if ( $a <= 0 ) {
						continue;
					}
					$under = isset( $ton[ $i ] ) ? $ton[ $i ] : .5;
					if ( $known ) {
						$c = zwf_lit( $known[0], $tone( array( -.2, $under - $st['strand'], $under, $under + .36 )[ $known[1] ], $i ), $look );
					} else {
						$c = 'tascabile' === $look && max( $rgb ) < 70 ? zwf_mix( $rgb, array( 60, 44, 104 ), .55 ) : ( 250 === $rgb[2] ? zwf_lit( $rgb, $tone( $under, $i ), $look ) : $rgb );
					}
					$put( $i, $c, $a );
					if ( $known && 2 === $known[1] && $a > .5 ) {
						$bas[ $i ] = $known[0];
					}
				}
				continue;
			}
			$base = $known ? $known[0] : $rgb;
			if ( $o['line'] ) { // Riga intorno alla forma.
				$line = zwf_lit( $base, 'tascabile' === $look ? -.12 : -.2, $look );
				if ( 1 === $k ) {
					if ( 'tascabile' !== $look ) {
						$line = zwf_mix( $line, array( 16, 8, 30 ), 'arena' === $look ? .7 : .3 );
					}
					foreach ( $f as $i => $_ ) {
						foreach ( array( $i % $ww ? $i - 1 : -1, ( $i + 1 ) % $ww ? $i + 1 : -1, $i - $ww, $i + $ww ) as $n ) {
							if ( $n >= 0 && $n < $ww * $hh && ! isset( $f[ $n ] ) && ( ! $o['clip'] || isset( $o['clip'][ $n - $layer->dy * ZWF_W ] ) ) ) {
								$put( $n, $line, 1 );
								$bas[ $n ] = $base;
							}
						}
					}
				} else {
					$line = zwf_mix( $line, array( 16, 8, 30 ), .35 );
					$lim  = $reach( $st['in'], $soft );
					$cl   = $o['clip'] ? zwf_grow( $o['clip'], $k, $layer->dy, true ) : null;
					foreach ( $f as $i => $v ) {
						$a = $aa ? min( 1, max( 0, ( $v - $lim ) * $k * 1.4 + .5 ) ) : ( $v >= $lim ? 1 : 0 );
						if ( $a > 0 && ( ! $cl || ( isset( $cl[ $i ] ) && $cl[ $i ] > .5 ) ) ) {
							$put( $i, $line, $a );
							$bas[ $i ] = $base;
						}
					}
				}
			}
			$rel = $o['flat'] ? null : zwf_relief( $mask, $st['light'], $o['deep'], $st['round'] );
			$low = $layer->dy * ZWF_W;
			foreach ( $f as $i => $v ) {
				$a = $aa ? min( 1, max( 0, ( $v - .5 ) * $k * 1.5 + .5 ) ) : ( $v >= .5 ? 1 : 0 );
				if ( $a <= 0 ) {
					continue;
				}
				$t = .5;
				if ( $rel ) {
					if ( 1 === $k ) {
						$r = $rel[ $i - $low ];
					} else { // Media fra i quattro punti vicini.
						$u  = ( $i % $ww + .5 ) / $k - .5;
						$w  = ( intdiv( $i, $ww ) + .5 ) / $k - .5 - $layer->dy;
						$u0 = (int) floor( $u ); $w0 = (int) floor( $w );
						$r  = 0; $q = 0;
						foreach ( array( array( 0, 0 ), array( 1, 0 ), array( 0, 1 ), array( 1, 1 ) ) as $c ) {
							$j = ( $w0 + $c[1] ) * ZWF_W + $u0 + $c[0];
							if ( isset( $rel[ $j ] ) ) {
								$p  = ( $c[0] ? $u - $u0 : 1 - $u + $u0 ) * ( $c[1] ? $w - $w0 : 1 - $w + $w0 ) + .001;
								$r += $rel[ $j ] * $p;
								$q += $p;
							}
						}
						$r = $q ? $r / $q : 0;
					}
					$x = ( $i % $ww ) / $ww - .5; // La figura intera gira: il lato lontano dalla luce è più scuro.
					$t = .5 + $r * .42 * $st['contrast'] + $x * $st['light'][0] * .62 * $st['contrast'];
				}
				$ton[ $i ] = $t;
				$bas[ $i ] = $base;
				$put( $i, zwf_lit( $base, $tone( $t, $i ), $look ), $a );
			}
		}
	}

	// Luce di taglio sul bordo opposto.
	if ( $st['rim'] ) {
		$add = array();
		foreach ( $px as $i => $c ) {
			$x = $i % $ww;
			if ( $x > 22 && ( ! isset( $px[ $i + 1 ] ) || ( ! isset( $px[ $i - $ww ] ) && $x > 30 ) ) ) {
				$add[ $i ] = zwf_mix( $c, $st['rim'], .78 );
			}
		}
		foreach ( $add as $i => $c ) {
			$px[ $i ] = array( $c[0], $c[1], $c[2], 1 );
		}
	}

	// Contorno esterno.
	$edge = array();
	if ( 1 === $k || ! $aa ) {
		foreach ( $px as $i => $c ) {
			foreach ( array( $i % $ww ? $i - 1 : -1, ( $i + 1 ) % $ww ? $i + 1 : -1, $i - $ww, $i + $ww ) as $n ) {
				if ( $n >= 0 && $n < $ww * $hh && ! isset( $px[ $n ] ) ) {
					if ( 'sfumato' === $look || 'trentadue' === $look ) { // Il bordo prende il colore di quello che tocca.
						$edge[ $n ] = zwf_mix( zwf_lit( isset( $bas[ $i ] ) ? $bas[ $i ] : array( 40, 30, 60 ), -.25, $look ), array( 14, 6, 30 ), .45 );
					} else {
						$edge[ $n ] = 'tascabile' === $look ? zwf_mix( zwf_lit( isset( $bas[ $i ] ) ? $bas[ $i ] : array( 40, 30, 60 ), -.25, $look ), array( 50, 36, 92 ), .6 ) : array( 8, 4, 18 );
					}
				}
			}
		}
		foreach ( $edge as $i => $c ) {
			$px[ $i ] = array( $c[0], $c[1], $c[2], 1 );
		}
	} else { // Bordo pieno intorno a tutta la figura.
		$r  = $st['out'] * $k;
		$ri = (int) ceil( $r ) + 1;
		$bd = array();
		foreach ( $px as $i => $c ) {
			if ( $c[3] > .5 && ( ! isset( $px[ $i - 1 ] ) || ! isset( $px[ $i + 1 ] ) || ! isset( $px[ $i - $ww ] ) || ! isset( $px[ $i + $ww ] ) || $px[ $i - 1 ][3] < .6 || $px[ $i + 1 ][3] < .6 || $px[ $i - $ww ][3] < .6 || $px[ $i + $ww ][3] < .6 ) ) {
				$bd[] = $i;
			}
		}
		$disc = array();
		for ( $y = -$ri; $y <= $ri; $y++ ) {
			for ( $x = -$ri; $x <= $ri; $x++ ) {
				$a = min( 1, max( 0, $r - sqrt( $x * $x + $y * $y ) + .5 ) );
				if ( $a > 0 ) {
					$disc[] = array( $x, $y, $a );
				}
			}
		}
		foreach ( $bd as $i ) {
			$x = $i % $ww;
			$y = intdiv( $i, $ww );
			foreach ( $disc as $d ) {
				$X = $x + $d[0];
				$Y = $y + $d[1];
				if ( $X >= 0 && $X < $ww && $Y >= 0 && $Y < $hh ) {
					$n = $Y * $ww + $X;
					if ( ! isset( $edge[ $n ] ) || $edge[ $n ] < $d[2] ) {
						$edge[ $n ] = $d[2];
					}
				}
			}
		}
		foreach ( $edge as $n => $a ) {
			if ( ! isset( $px[ $n ] ) ) {
				$px[ $n ] = array( 22, 12, 38, $a );
			} elseif ( $px[ $n ][3] < 1 ) {
				$p  = $px[ $n ];
				$oa = $p[3] + $a * ( 1 - $p[3] );
				$px[ $n ] = array( ( $p[0] * $p[3] + 22 * $a * ( 1 - $p[3] ) ) / $oa, ( $p[1] * $p[3] + 12 * $a * ( 1 - $p[3] ) ) / $oa, ( $p[2] * $p[3] + 38 * $a * ( 1 - $p[3] ) ) / $oa, $oa );
			}
		}
	}
	if ( ! empty( $opt['shadow'] ) ) { // Chi non ha ancora un personaggio: solo la sagoma.
		foreach ( $px as $i => $c ) {
			$px[ $i ] = isset( $edge[ $i ] ) ? array( 120, 104, 200, $c[3] ) : array( 32, 26, 62, $c[3] );
		}
	}
	return array( $px, $ww, $hh );
}

/** PNG con trasparenza, righe compresse per differenza. */
function zwf_look_png( $recipe, $look, $opt = array() ) {
	list( $px, $w, $h ) = zwf_look( $recipe, $look, $opt );
	$raw  = '';
	$prev = array_fill( 0, $w * 4, 0 );
	for ( $y = 0; $y < $h; $y++ ) {
		$cur = array();
		for ( $x = 0; $x < $w; $x++ ) {
			$p = isset( $px[ $y * $w + $x ] ) ? $px[ $y * $w + $x ] : array( 0, 0, 0, 0 );
			array_push( $cur, max( 0, min( 255, (int) round( $p[0] ) ) ), max( 0, min( 255, (int) round( $p[1] ) ) ), max( 0, min( 255, (int) round( $p[2] ) ) ), (int) round( $p[3] * 255 ) );
		}
		$d = array();
		foreach ( $cur as $n => $v ) {
			$d[] = ( $v - $prev[ $n ] ) & 255;
		}
		$raw .= "\2" . pack( 'C*', ...$d );
		$prev = $cur;
	}
	$chunk = function ( $type, $data ) { return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) ); };
	return "\x89PNG\r\n\x1a\n" . $chunk( 'IHDR', pack( 'NNCCCCC', $w, $h, 8, 6, 0, 0, 0 ) ) . $chunk( 'IDAT', gzcompress( $raw, 9 ) ) . $chunk( 'IEND', '' );
}
