<?php
/**
 * Motore dei personaggi: da una scheda (JSON) a uno sprite a 16 bit, 48×64 pixel.
 *
 * PHP puro, senza WordPress e senza GD: la stessa scheda dà sempre la stessa immagine.
 * Tutto è disegnato per metà e specchiato; una distanza "d" vale 0 al centro e cresce verso i lati.
 */

defined( 'ABSPATH' ) || defined( 'ZW_FANTA_TEST' ) || exit;

const ZWF_W = 48;
const ZWF_H = 64;

/* ---------- Colori ---------- */

function zwf_rgb( $hex ) {
	$h = ltrim( $hex, '#' );
	return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ) );
}

function zwf_mix( $a, $b, $t ) {
	return array( (int) round( $a[0] + ( $b[0] - $a[0] ) * $t ), (int) round( $a[1] + ( $b[1] - $a[1] ) * $t ), (int) round( $a[2] + ( $b[2] - $a[2] ) * $t ) );
}

/** Quattro toni come su SNES: [contorno, ombra, base, luce]. L'ombra vira al viola, la luce al giallo. Il 15 bit è voluto. */
function zwf_ramp( $hex ) {
	$c    = zwf_rgb( $hex );
	$lum  = ( $c[0] * 3 + $c[1] * 6 + $c[2] ) / 10;
	$snes = function ( $x ) {
		return array_map( function ( $v ) {
			$v = max( 0, min( 255, $v ) ) >> 3;
			return ( $v << 3 ) | ( $v >> 2 );
		}, $x );
	};
	$ramp = array(
		$snes( zwf_mix( $c, array( 14, 8, 24 ), 0.78 ) ),
		$snes( zwf_mix( $c, array( 40, 14, 66 ), $lum > 60 ? 0.34 : 0.45 ) ),
		$snes( $c ),
		$snes( zwf_mix( $c, array( 255, 246, 210 ), $lum < 50 ? 0.24 : 0.38 ) ),
	);
	foreach ( $ramp as $t => $x ) {
		zwf_tone( $x, array( $c, $t ) );
	}
	return $ramp;
}

/** Ricorda di quale colore è ogni tono: serve agli stili (looks.php) per ridipingere la figura con altre ombre. */
function zwf_tone( $rgb, $set = null ) {
	static $map = array();
	$k = ( $rgb[0] << 16 ) | ( $rgb[1] << 8 ) | $rgb[2];
	if ( $set && ( ! isset( $map[ $k ] ) || 2 === $set[1] ) ) {
		$map[ $k ] = $set;
	}
	return isset( $map[ $k ] ) ? $map[ $k ] : null;
}

/** Ruota la tinta: serve per i colori "Player 2". */
function zwf_hue( $hex, $deg ) {
	list( $r, $g, $b ) = zwf_rgb( $hex );
	$a = deg2rad( $deg );
	$c = cos( $a );
	$s = sin( $a );
	$m = array(
		array( .299 + .701 * $c + .168 * $s, .587 - .587 * $c + .330 * $s, .114 - .114 * $c - .497 * $s ),
		array( .299 - .299 * $c - .328 * $s, .587 + .413 * $c + .035 * $s, .114 - .114 * $c + .292 * $s ),
		array( .299 - .300 * $c + 1.25 * $s, .587 - .588 * $c - 1.05 * $s, .114 + .886 * $c - .203 * $s ),
	);
	$o = '#';
	foreach ( $m as $x ) {
		$o .= sprintf( '%02x', max( 0, min( 255, (int) round( $x[0] * $r + $x[1] * $g + $x[2] * $b ) ) ) );
	}
	return $o;
}

/* ---------- Forme: una maschera è [ indice pixel => 1 ] ---------- */

/** Righe specchiate: [ y => [ d0, d1 ] ] oppure [ y => [ [d0,d1], [d0,d1] ] ]. */
function zwf_half( $rows, $side = 0 ) {
	$m = array();
	foreach ( $rows as $y => $spans ) {
		foreach ( is_array( $spans[0] ) ? $spans : array( $spans ) as $s ) {
			for ( $d = max( 0, (int) round( $s[0] ) ); $d <= min( 23, (int) round( $s[1] ) ); $d++ ) {
				if ( $y >= 0 && $y < ZWF_H ) {
					if ( $side <= 0 ) {
						$m[ $y * ZWF_W + 23 - $d ] = 1;
					}
					if ( $side >= 0 ) {
						$m[ $y * ZWF_W + 24 + $d ] = 1;
					}
				}
			}
		}
	}
	return $m;
}

/** Ellisse "squadrata" centrata sull'asse: $n = 2 tonda, 3-4 quasi quadrata. */
function zwf_blob( $cy, $rx, $ry, $n = 2.0, $from = 0, $to = 63 ) {
	$rows = array();
	for ( $y = max( $from, (int) ceil( $cy - $ry ) ); $y <= min( $to, (int) floor( $cy + $ry ) ); $y++ ) {
		$t = 1 - pow( abs( $y - $cy ) / $ry, $n );
		if ( $t > 0 ) {
			$rows[ $y ] = array( 0, $rx * pow( $t, 1 / $n ) - 0.5 );
		}
	}
	return zwf_half( $rows );
}

/** Cerchio in un punto qualsiasi (non specchiato). */
function zwf_disc( $cx, $cy, $rx, $ry = null ) {
	$ry = null === $ry ? $rx : $ry;
	$m  = array();
	for ( $y = (int) floor( $cy - $ry ); $y <= $cy + $ry; $y++ ) {
		for ( $x = (int) floor( $cx - $rx ); $x <= $cx + $rx; $x++ ) {
			if ( $x >= 0 && $x < ZWF_W && $y >= 0 && $y < ZWF_H && pow( ( $x - $cx ) / $rx, 2 ) + pow( ( $y - $cy ) / $ry, 2 ) <= 1.02 ) {
				$m[ $y * ZWF_W + $x ] = 1;
			}
		}
	}
	return $m;
}

/** Interpola [[d,y],…]. */
function zwf_line( $pts, $d ) {
	$prev = $pts[0];
	foreach ( $pts as $p ) {
		if ( $d <= $p[0] ) {
			return $p[0] === $prev[0] ? $p[1] : $prev[1] + ( $p[1] - $prev[1] ) * ( $d - $prev[0] ) / ( $p[0] - $prev[0] );
		}
		$prev = $p;
	}
	return $prev[1];
}

/* ---------- Tela ---------- */

class ZWF_Canvas {
	public $px  = array();
	public $log = null;    // Se è un array, tiene l'elenco delle forme dipinte: lo usano gli stili.
	public $dy  = 0;
	private $snap = array();

	/** Registra i pixel scritti a mano dall'ultima forma in poi, un gruppo per colore. */
	public function flush() {
		if ( null === $this->log ) {
			return;
		}
		$g = array();
		foreach ( $this->px as $i => $c ) {
			if ( ! isset( $this->snap[ $i ] ) || $this->snap[ $i ] !== $c ) {
				$g[ ( $c[0] << 16 ) | ( $c[1] << 8 ) | $c[2] ][ $i ] = 1;
			}
		}
		foreach ( $g as $k => $m ) {
			$this->log[] = array( 'dot', $m, array( $k >> 16, ( $k >> 8 ) & 255, $k & 255 ), null );
		}
		$this->snap = $this->px;
	}

	/** Colora una maschera con luce da in alto a sinistra e, se richiesto, contorno interno. */
	public function fill( $mask, $ramp, $o = array() ) {
		$o += array( 'line' => true, 'flat' => false, 'deep' => 2, 'clip' => null, 'lit' => true );
		if ( $o['clip'] ) {
			$mask = array_intersect_key( $mask, $o['clip'] );
		}
		$this->flush();
		if ( null !== $this->log ) {
			$this->log[] = array( 'fill', $mask, $ramp[2], $o );
		}
		if ( $o['line'] ) {
			foreach ( $mask as $i => $_ ) {
				$x = $i % ZWF_W;
				foreach ( array( $x > 0 ? $i - 1 : -1, $x < ZWF_W - 1 ? $i + 1 : -1, $i - ZWF_W, $i + ZWF_W ) as $n ) {
					if ( $n >= 0 && $n < ZWF_W * ZWF_H && ! isset( $mask[ $n ] ) && ( ! $o['clip'] || isset( $o['clip'][ $n ] ) ) ) {
						$this->px[ $n ] = $ramp[0];
					}
				}
			}
		}
		foreach ( $mask as $i => $_ ) {
			$t = 2;
			if ( ! $o['flat'] ) {
				$deep = $o['deep'];
				if ( ! isset( $mask[ $i + ZWF_W * $deep ] ) || ! isset( $mask[ $i + $deep ] ) ) {
					$t = 1;
				} elseif ( $o['lit'] && ( ! isset( $mask[ $i - ZWF_W * 2 ] ) || ! isset( $mask[ $i - 1 ] ) ) && $i % ZWF_W < 30 ) {
					$t = 3;
				}
			}
			$this->px[ $i ] = $ramp[ $t ];
		}
		$this->snap = null === $this->log ? array() : $this->px;
	}

	/** Colore pieno, senza ombre. */
	public function dot( $mask, $rgb, $clip = null ) {
		$mask = $clip ? array_intersect_key( $mask, $clip ) : $mask;
		$this->flush();
		foreach ( $mask as $i => $_ ) {
			$this->px[ $i ] = $rgb;
		}
		if ( null !== $this->log ) {
			$this->log[] = array( 'dot', $mask, $rgb, null );
			$this->snap  = $this->px;
		}
	}

	/** Contorno esterno di tutta la figura. */
	public function outline() {
		$add = array();
		foreach ( $this->px as $i => $c ) {
			$x = $i % ZWF_W;
			foreach ( array( $x > 0 ? $i - 1 : -1, $x < ZWF_W - 1 ? $i + 1 : -1, $i - ZWF_W, $i + ZWF_W ) as $n ) {
				if ( $n >= 0 && $n < ZWF_W * ZWF_H && ! isset( $this->px[ $n ] ) ) {
					$add[ $n ] = array( 18, 12, 30 );
				}
			}
		}
		$this->px += $add;
	}

	public function shift( $dy ) {
		$this->flush();
		$this->dy += $dy;
		$out = array();
		foreach ( $this->px as $i => $c ) {
			$n = $i + $dy * ZWF_W;
			if ( $n >= 0 && $n < ZWF_W * ZWF_H ) {
				$out[ $n ] = $c;
			}
		}
		$this->px = $out;
	}

	/** PNG a tavolozza piena (RGBA), ingrandito $scale volte. */
	public function png( $scale = 1, $bg = null ) {
		return zwf_png( $this->px, ZWF_W, ZWF_H, $scale, $bg );
	}
}

/** Scrive un PNG senza librerie grafiche. */
function zwf_png( $px, $w, $h, $scale = 1, $bg = null ) {
	$raw   = '';
	$empty = $bg ? pack( 'C4', $bg[0], $bg[1], $bg[2], 255 ) : "\0\0\0\0";
	for ( $y = 0; $y < $h; $y++ ) {
		$row = "\0";
		for ( $x = 0; $x < $w; $x++ ) {
			$i    = $y * $w + $x;
			$row .= str_repeat( isset( $px[ $i ] ) ? pack( 'C4', $px[ $i ][0], $px[ $i ][1], $px[ $i ][2], 255 ) : $empty, $scale );
		}
		$raw .= str_repeat( $row, $scale );
	}
	$chunk = function ( $type, $data ) {
		return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
	};
	return "\x89PNG\r\n\x1a\n" . $chunk( 'IHDR', pack( 'NNCCCCC', $w * $scale, $h * $scale, 8, 6, 0, 0, 0 ) ) . $chunk( 'IDAT', gzcompress( $raw, 9 ) ) . $chunk( 'IEND', '' );
}
