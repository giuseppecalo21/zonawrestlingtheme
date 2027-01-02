<?php
/**
 * Regia dell'articolo: dove mettere banner e prodotti nel testo. Solo PHP, senza funzioni di
 * WordPress, così si prova da riga di comando (`dev/prova-regia.php`).
 *
 * Regole: un riquadro sta solo fra due pezzi di testo, mai attaccato a un post di X, a un video,
 * a un'immagine o a un altro riquadro; fra banner e prodotti c'è almeno un paragrafo vero.
 */

const ZW_LAYOUT_TEXT = 200; // Caratteri di testo che devono separare due riquadri.

/**
 * Pezzi di primo livello del testo: [ tipo, inizio, fine, caratteri, ultimo carattere ].
 * Tipi: p (paragrafo con testo), h (titoletto), list, x (tutto il resto: post, video, immagini, tabelle…).
 */
function zw_layout_blocks( $html ) {
	$void = '/^(area|base|br|col|embed|hr|img|input|link|meta|source|track|wbr)$/';
	$out  = array();
	if ( ! preg_match_all( '#<!--.*?-->|<(script|style)\b.*?</\1\s*>|<(/?)([a-z][a-z0-9]*)\b[^>]*>#is', $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $out;
	}
	$stack = array();
	$start = 0;
	$top   = '';
	foreach ( $m as $t ) {
		$raw = $t[0][0];
		$pos = $t[0][1];
		if ( empty( $t[3][0] ) ) {
			continue; // Commenti, script e stili: non si vedono.
		}
		$name = strtolower( $t[3][0] );
		if ( '/' !== $t[2][0] ) {
			if ( ! $stack ) {
				$start = $pos;
				$top   = $name;
			}
			if ( preg_match( $void, $name ) || '/>' === substr( $raw, -2 ) ) {
				if ( ! $stack && 'br' !== $name ) {
					$out[] = zw_layout_block( $name, $html, $pos, $pos + strlen( $raw ) );
				}
				continue;
			}
			$stack[] = $name;
			continue;
		}
		$at = array_search( $name, array_reverse( $stack, true ), true );
		if ( false === $at ) {
			continue;
		}
		$stack = array_slice( $stack, 0, $at );
		if ( ! $stack ) {
			$out[] = zw_layout_block( $top, $html, $start, $pos + strlen( $raw ) );
		}
	}
	return array_values( array_filter( $out ) );
}

function zw_layout_block( $name, $html, $start, $end ) {
	$part  = substr( $html, $start, $end - $start );
	$text  = trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( strip_tags( preg_replace( '#<(script|style)\b.*?</\1\s*>#is', '', $part ) ), ENT_QUOTES, 'UTF-8' ) ) );
	$media = preg_match( '#<(img|iframe|video|audio|blockquote|figure|table|form|button)\b#i', $part );
	if ( 'p' === $name && $media && mb_strlen( $text ) < 80 ) {
		$type = 'x';
	} elseif ( in_array( $name, array( 'p', 'em', 'strong', 'a', 'span' ), true ) ) {
		$type = '' === $text ? '' : 'p';
	} elseif ( preg_match( '/^h[1-6]$/', $name ) ) {
		$type = '' === $text ? '' : 'h';
	} elseif ( in_array( $name, array( 'ul', 'ol' ), true ) ) {
		$type = 'list';
	} else {
		$type = '' === $text && ! $media ? '' : 'x';
	}
	return '' === $type ? null : array( 'type' => $type, 'start' => $start, 'end' => $end, 'len' => mb_strlen( $text ), 'last' => mb_substr( $text, -1 ) );
}

/** Punti in cui può stare un riquadro: [ posizione => caratteri di testo letti fin lì ]. L'ultimo paragrafo non conta. */
function zw_layout_gaps( $blocks ) {
	$gaps = array();
	$read = 0;
	foreach ( $blocks as $i => $b ) {
		$read += in_array( $b['type'], array( 'p', 'list', 'h' ), true ) ? $b['len'] : 0;
		$next  = isset( $blocks[ $i + 1 ] ) ? $blocks[ $i + 1 ]['type'] : '';
		if ( 'p' === $b['type'] && ':' !== $b['last'] && in_array( $next, array( 'p', 'h' ), true ) ) {
			$gaps[ $b['end'] ] = $read;
		}
	}
	return $gaps;
}

/**
 * Posizioni di banner e prodotti nel testo.
 *
 * @return array [ 'ad' => int|null, 'shop' => int|null ]; null = non c'è posto nel testo.
 */
function zw_layout_plan( $html, $ad, $shop ) {
	$blocks = zw_layout_blocks( $html );
	$gaps   = zw_layout_gaps( $blocks );
	$total  = 0;
	$first  = null;
	foreach ( $blocks as $b ) {
		$total += in_array( $b['type'], array( 'p', 'list', 'h' ), true ) ? $b['len'] : 0;
		if ( null === $first && 'p' === $b['type'] ) {
			$first = $b['end'];
		}
	}
	$plan = array( 'ad' => null, 'shop' => null );
	$used = null;
	if ( $ad ) {
		foreach ( $gaps as $pos => $read ) {
			if ( $read >= 60 && $total - $read >= ZW_LAYOUT_TEXT ) { // Di regola dopo il primo paragrafo, anche breve.
				$plan['ad'] = $pos;
				$used       = $read;
				break;
			}
		}
		if ( null === $plan['ad'] ) {
			// Nessuno spazio libero: dopo il primo paragrafo, come oggi.
			$plan['ad'] = $first;
			$used       = $first ? 0 : null;
		}
	}
	if ( $shop ) {
		$best = null;
		foreach ( $gaps as $pos => $read ) {
			$far = null === $used || ( $pos !== $plan['ad'] && abs( $read - $used ) >= ZW_LAYOUT_TEXT );
			if ( ! $far || $read < ZW_LAYOUT_TEXT || $total - $read < ZW_LAYOUT_TEXT ) {
				continue;
			}
			$dist = abs( $read - $total / 2 );
			if ( null === $best || $dist < $best ) {
				$best         = $dist;
				$plan['shop'] = $pos;
			}
		}
	}
	return $plan;
}

/** Inserisce i riquadri nelle posizioni scelte, dalla fine all'inizio. */
function zw_layout_insert( $html, $boxes ) {
	krsort( $boxes );
	foreach ( $boxes as $pos => $box ) {
		$html = substr_replace( $html, $box, $pos, 0 );
	}
	return $html;
}
