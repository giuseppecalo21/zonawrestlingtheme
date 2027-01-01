<?php
/**
 * Le regole del gioco, senza WordPress: si provano da riga di comando (tests/rules.php).
 * Ogni voce si ricava con certezza dai report: niente promo, tavoli rotti o interferenze, che nei risultati non ci sono.
 */

defined( 'ABSPATH' ) || defined( 'ZW_FANTA_TEST' ) || exit;

const ZWF_CAP    = 100; // Crediti per la squadra.
const ZWF_TEAM   = 5;
const ZWF_PICK   = 5;   // Punti per ogni pronostico giusto.
const ZWF_METER  = array( 1, 2, 3 ); // Barra SPECIAL: 0, 1, 2 o più settimane in squadra senza lottare.

function zwf_tiers() {
	return array( // costo in crediti, peso nei pacchetti, prezzo in bottega, gettoni per un doppione.
		'oro'     => array( 'cost' => 30, 'weight' => 8, 'price' => 120, 'dup' => 20, 'share' => .10 ),
		'argento' => array( 'cost' => 20, 'weight' => 20, 'price' => 60, 'dup' => 10, 'share' => .20 ),
		'bronzo'  => array( 'cost' => 15, 'weight' => 32, 'price' => 30, 'dup' => 5, 'share' => .30 ),
		'grigio'  => array( 'cost' => 10, 'weight' => 40, 'price' => 15, 'dup' => 3, 'share' => .40 ),
	);
}

/** Settimana di gioco (da lunedì a domenica) di una data Y-m-d: "2026-W51". */
function zwf_week( $date ) {
	return gmdate( 'o-\WW', strtotime( $date . ' 12:00 UTC' ) );
}

function zwf_week_add( $week, $n ) {
	return gmdate( 'o-\WW', strtotime( $week . '-1 12:00 UTC' ) + $n * 7 * 86400 );
}

/** Settimana ancora aperta alle formazioni: si chiude il lunedì alle 20 (ora italiana), prima di Raw anche quando va in onda dall'Europa. */
function zwf_open_week( $now = null ) {
	$t    = new DateTime( $now ? "@$now" : 'now' );
	$t->setTimezone( new DateTimeZone( 'Europe/Rome' ) );
	$week = $t->format( 'o-\WW' );
	return ( '1' === $t->format( 'N' ) && (int) $t->format( 'G' ) < 20 ) ? $week : zwf_week_add( $week, 1 );
}

function zwf_lock_time( $week ) {
	$t = new DateTime( $week . '-1 20:00', new DateTimeZone( 'Europe/Rome' ) );
	return $t->getTimestamp();
}

/** Lo sfidante ha vinto ma il titolo resta dov'è: squalifica, conteggio fuori dal ring o report che lo dice. */
function zwf_keeps_title( $raw ) {
	return preg_match( '/per squalifica|count[- ]?out|conteggio|mantien|mantengono|conserva/iu', $raw ) && ! preg_match( '/conquist|nuov[oaie] campion/iu', $raw );
}

/**
 * Cosa vale un match per chi lo ha disputato.
 *
 * @param array $m [ status, outcome, raw, type (tv|ple), show, sides => [ [ people => [chiave => nome], champ ] ] ].
 * @return array [ chiave => [ name, res (w|l|d), pts, why => [testi], title (new|def|''), ple ] ].
 */
function zwf_match_points( $m ) {
	$out  = array();
	$ple  = 'ple' === $m['type'];
	$raw  = $m['raw'];
	$mult = $ple ? 2 : 1;
	$big  = preg_match( '/money in the bank ladder match|royal rumble|elimination chamber|(?:king|queen) of the ring|\bfinale\b/iu', $raw )
		&& ! preg_match( '/qualificazion|quart|semifinal|turno|sfidant|advantage/iu', $raw );
	if ( 'battle' === $m['status'] ) { // Il report dice solo chi ha vinto.
		if ( preg_match( '/:\s*(?:la\s+)?vince\s+([^,.(]+)/iu', $raw, $w ) ) {
			$name = trim( $w[1] );
			$rumble = preg_match( '/royal rumble/iu', $raw );
			$out[ $name ] = array( 'name' => $name, 'res' => 'w', 'pts' => ( 10 + ( $rumble ? 15 : 0 ) ) * $mult, 'why' => $rumble ? array( 'Vince la Royal Rumble' ) : array( 'Vince la battle royal' ), 'title' => '', 'ple' => $ple, 'byname' => true );
		}
		return $out;
	}
	if ( 'ok' !== $m['status'] ) {
		return $out;
	}
	$title = preg_match( '/championship|titol|\btitle\b/iu', $raw ) && ! preg_match( '/qualificazion|sfidant|contender|advantage/iu', $raw );
	$win   = 'win' === $m['outcome'];
	$champ = false;
	foreach ( array_slice( $m['sides'], 1 ) as $s ) {
		$champ = $champ || ! empty( $s['champ'] );
	}
	$new = $title && $win && ! zwf_keeps_title( $raw ) && empty( $m['sides'][0]['champ'] ) && ( $champ || preg_match( '/conquist|nuov[oaie] campion/iu', $raw ) );
	foreach ( $m['sides'] as $i => $s ) {
		foreach ( (array) $s['people'] as $k => $name ) {
			$w   = $win && 0 === $i;
			$res = $w ? 'w' : ( $win ? 'l' : 'd' );
			$pts = array( 'w' => 10, 'd' => 5, 'l' => 3 )[ $res ];
			$why = array( array( 'w' => 'Vittoria', 'd' => 'Nessun vincitore', 'l' => 'Sconfitta' )[ $res ] );
			$t   = '';
			if ( $w && $new ) {
				$pts  += 15;
				$why[] = 'titolo conquistato';
				$t     = 'new';
			} elseif ( $title && ! empty( $s['champ'] ) && ( $w || 'd' === $res ) ) {
				$pts  += 5;
				$why[] = 'titolo difeso';
				$t     = 'def';
			}
			if ( $w && $big ) {
				$pts  += 15;
				$why[] = 'grande match vinto';
			}
			if ( $ple ) {
				$why[] = 'PLE ×2';
			}
			$out[ $k ] = array( 'name' => $name, 'res' => $res, 'pts' => $pts * $mult, 'why' => $why, 'title' => $t, 'ple' => $ple );
		}
	}
	return $out;
}

/** Forma e fasce di prezzo: contano le ultime sei settimane, corrette verso la media per chi ha lottato poco. */
function zwf_market( $roster, $points, $weeks, $floor = array() ) {
	$weeks = array_slice( $weeks, -6 );
	$form  = array();
	$n     = max( 1, count( $weeks ) );
	$tot   = 0;
	foreach ( $roster as $k ) {
		$form[ $k ] = 0;
		foreach ( $weeks as $w ) {
			$form[ $k ] += isset( $points[ $w ][ $k ] ) ? $points[ $w ][ $k ] : 0;
		}
		$tot += $form[ $k ];
	}
	$avg = $tot / $n / max( 1, count( $roster ) );
	foreach ( $form as $k => $v ) {
		$form[ $k ] = round( ( $v + 2 * $avg ) / ( $n + 2 ), 2 );
	}
	$order = array_map( 'strval', array_keys( $form ) );
	usort( $order, function ( $a, $b ) use ( $form ) {
		return $form[ $b ] === $form[ $a ] ? strcmp( $a, $b ) : ( $form[ $b ] < $form[ $a ] ? -1 : 1 );
	} );
	$tier  = array();
	$count = count( $order );
	foreach ( $order as $i => $k ) {
		$t = $i < .10 * $count ? 'oro' : ( $i < .30 * $count ? 'argento' : ( $i < .60 * $count ? 'bronzo' : 'grigio' ) );
		// Le stelle non scendono sotto la fascia minima decisa a mano, anche se lottano di rado.
		if ( isset( $floor[ $k ] ) ) {
			$all = array_keys( zwf_tiers() );
			$t   = $all[ min( array_search( $t, $all, true ), array_search( $floor[ $k ], $all, true ) ) ];
		}
		$tier[ $k ] = $t;
	}
	return array( 'form' => $form, 'tier' => $tier );
}

/**
 * Punti di una squadra.
 *
 * @param array $team    Chiavi dei cinque.
 * @param array $points  [ chiave => punti ] della settimana (presente = ha lottato).
 * @param array $charge  [ chiave => settimane a vuoto ] prima di questa settimana.
 * @return array [ total, cards => [ [k, base, meter, cap, pts] ], charge => nuovo stato ].
 */
function zwf_team_points( $team, $captain, $points, $charge ) {
	$out = array( 'total' => 0, 'cards' => array(), 'charge' => array() );
	foreach ( $team as $k ) {
		$c      = isset( $charge[ $k ] ) ? (int) $charge[ $k ] : 0;
		$meter  = ZWF_METER[ min( $c, count( ZWF_METER ) - 1 ) ];
		$fought = isset( $points[ $k ] );
		$cap    = $k === $captain ? 2 : 1;
		$pts    = $fought ? $points[ $k ] * $meter * $cap : 0;
		$out['total'] += $pts;
		$out['cards'][] = array( 'k' => $k, 'base' => $fought ? $points[ $k ] : null, 'meter' => $meter, 'cap' => $cap, 'pts' => $pts );
		$out['charge'][ $k ] = $fought ? 0 : min( $c + 1, count( ZWF_METER ) - 1 );
	}
	return $out;
}

/** Costo della squadra. */
function zwf_team_cost( $team, $tier ) {
	$all = zwf_tiers();
	$sum = 0;
	foreach ( $team as $k ) {
		$sum += $all[ isset( $tier[ $k ] ) ? $tier[ $k ] : 'grigio' ]['cost'];
	}
	return $sum;
}

/** Duelli della settimana: coppie tra chi lotta più spesso, con una forma simile. Stessa settimana = stesse coppie. */
function zwf_make_duels( $week, $roster, $points, $weeks, $form, $n = 3 ) {
	$weeks = array_slice( $weeks, -6 );
	$often = array();
	foreach ( $roster as $k ) {
		$often[ $k ] = 0;
		foreach ( $weeks as $w ) {
			$often[ $k ] += isset( $points[ $w ][ $k ] ) ? 1 : 0;
		}
	}
	uksort( $often, function ( $a, $b ) use ( $often, $form ) {
		return $often[ $b ] === $often[ $a ] ? ( $form[ $b ] <=> $form[ $a ] ?: strcmp( $a, $b ) ) : $often[ $b ] - $often[ $a ];
	} );
	$pool = array_map( 'strval', array_slice( array_keys( $often ), 0, 24 ) );
	usort( $pool, function ( $a, $b ) use ( $form ) {
		return $form[ $b ] <=> $form[ $a ] ?: strcmp( $a, $b );
	} );
	// Mai due compagni di squadra: prendono quasi sempre gli stessi punti e il duello finirebbe pari.
	$mates = function ( $a, $b ) use ( $points, $weeks ) {
		foreach ( $weeks as $w ) {
			if ( isset( $points[ $w ][ $a ], $points[ $w ][ $b ] ) && $points[ $w ][ $a ] === $points[ $w ][ $b ] && $points[ $w ][ $a ] > 5 ) {
				return true;
			}
		}
		return false;
	};
	$pairs = array();
	while ( count( $pool ) > 1 ) {
		$a = array_shift( $pool );
		foreach ( $pool as $i => $b ) {
			if ( ! $mates( $a, $b ) ) {
				$pairs[] = array( $a, $b );
				array_splice( $pool, $i, 1 );
				break;
			}
		}
	}
	usort( $pairs, function ( $a, $b ) use ( $week ) {
		return strcmp( md5( $week . $a[0] . $a[1] ), md5( $week . $b[0] . $b[1] ) );
	} );
	$out = array();
	foreach ( array_slice( $pairs, 0, $n ) as $i => $p ) {
		$out[] = array( 'id' => 'd' . $i, 'a' => $p[0], 'b' => $p[1] );
	}
	return $out;
}

/** Esito di un duello: 'a', 'b', 'x' (pari o nessuno dei due ha lottato: vale per tutti) o '' se non è ancora deciso. */
function zwf_duel_result( $d, $points, $final ) {
	if ( ! $final ) {
		return '';
	}
	$a = isset( $points[ $d['a'] ] ) ? $points[ $d['a'] ] : 0;
	$b = isset( $points[ $d['b'] ] ) ? $points[ $d['b'] ] : 0;
	return $a === $b ? 'x' : ( $a > $b ? 'a' : 'b' );
}

/**
 * Esito di un match in schedina PLE: indice dell'opzione vincente, 'x' se senza vincitore, '' se non trovato.
 * Il match si riconosce perché ogni opzione ha almeno un suo lottatore tra i partecipanti.
 */
function zwf_card_result( $c, $matches ) {
	foreach ( $matches as $m ) {
		if ( 'ok' !== $m['status'] || 'ple' !== $m['type'] ) {
			continue;
		}
		$who = array();
		foreach ( $m['sides'] as $s ) {
			$who += array_flip( array_map( 'strval', array_keys( (array) $s['people'] ) ) );
		}
		$in = 0;
		foreach ( $c['options'] as $o ) {
			$in += array_intersect_key( array_flip( $o['keys'] ), $who ) ? 1 : 0;
		}
		if ( $in < count( $c['options'] ) ) {
			continue;
		}
		if ( 'win' !== $m['outcome'] ) {
			return 'x';
		}
		foreach ( $c['options'] as $i => $o ) {
			if ( array_intersect_key( array_flip( $o['keys'] ), (array) $m['sides'][0]['people'] ) ) {
				return (string) $i;
			}
		}
	}
	return '';
}
