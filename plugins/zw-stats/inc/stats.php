<?php
/**
 * Controlli di qualità e calcolo delle statistiche.
 */

defined( 'ABSPATH' ) || exit;

/** Show settimanali attesi: giorno della settimana (1 = lunedì). */
function zw_stats_weekly() {
	return array(
		'Raw'       => array( 'WWE', 1 ),
		'NXT'       => array( 'WWE', 2 ),
		'SmackDown' => array( 'WWE', 5 ),
		'Dynamite'  => array( 'AEW', 3 ),
		'Collision' => array( 'AEW', 6 ),
	);
}

/**
 * Ricalcola lo stato dei dati:
 *  - alerts: cosa c'è da controllare;
 *  - until:  fino a che giorno i dati di ogni federazione sono completi (si ferma prima della prima puntata mancante);
 *  - blocked: wrestler con un match incerto (il loro box non esce).
 */
function zw_stats_refresh_health() {
	global $wpdb;
	$rows     = $wpdb->get_results( 'SELECT * FROM ' . zw_stats_table( 'matches' ) . ' ORDER BY show_date, post_id, line_no' ); // phpcs:ignore
	$noair    = (array) get_option( 'zw_stats_noair', array() );
	$factions = (array) get_option( 'zw_stats_factions', array() );
	$ctx      = zw_stats_context();
	$alerts   = array();
	$blocked  = array();
	$weeks    = array();
	$last     = array();
	$seen     = array();
	$dup      = array();
	$ppv      = array(); // Settimane con un pay-per-view AEW.
	$taped    = array();
	$lines    = array(); // Match per report: uno show con pochissimi match può essere incompleto.
	$count    = array();
	$together = array();
	_prime_post_caches( array_unique( array_map( 'intval', array_column( $rows, 'post_id' ) ) ), false, false );

	foreach ( $rows as $r ) {
		if ( 'tv' === $r->show_type && in_array( $r->status, array( 'ok', 'battle', 'review' ), true ) ) {
			$lines[ $r->show_name ][ $r->post_id ] = isset( $lines[ $r->show_name ][ $r->post_id ] ) ? $lines[ $r->show_name ][ $r->post_id ] + 1 : 1;
		}
		if ( 'ok' === $r->status ) {
			$all = array();
			foreach ( (array) json_decode( $r->sides, true ) as $side ) {
				$all = array_merge( $all, array_map( 'strval', array_keys( (array) $side['people'] ) ) );
			}
			foreach ( $all as $a ) {
				$count[ $a ] = isset( $count[ $a ] ) ? $count[ $a ] + 1 : 1;
				foreach ( $all as $b ) {
					$together[ "$a~$b" ] = 1;
				}
			}
		}
		$weeks[ $r->show_name . '|' . gmdate( 'o-\WW', strtotime( $r->show_date ) ) ] = 1;
		$last[ $r->fed ] = max( isset( $last[ $r->fed ] ) ? $last[ $r->fed ] : '', $r->show_date );

		if ( 'AEW' === $r->fed && 'ple' === $r->show_type ) {
			$ppv[ gmdate( 'o-\WW', strtotime( $r->show_date ) ) ] = 1;
		}
		if ( ! isset( $taped[ $r->post_id ] ) ) {
			$info                 = zw_stats_show( get_post_field( 'post_title', $r->post_id ) );
			$taped[ $r->post_id ] = $info && $info['taped'] ? array( $r->fed, $r->show_name, $r->show_date ) : false;
		}
		$slot = $r->show_name . '|' . $r->show_date;
		if ( ! isset( $seen[ $slot ] ) ) {
			$seen[ $slot ] = $r->post_id;
		} elseif ( $seen[ $slot ] !== $r->post_id && ! isset( $dup[ $r->post_id ] ) ) {
			$dup[ $r->post_id ] = 1;
			$alerts[]           = array( 'type' => 'duplicate', 'post' => (int) $r->post_id, 'fed' => $r->fed, 'date' => $r->show_date, 'text' => $r->show_name . ': c’è già un altro report della stessa puntata. Questo non viene contato.' );
		}

		$unknown = array_filter( (array) json_decode( $r->unknown_names, true ) );
		if ( in_array( $r->status, array( 'review', 'nolist' ), true ) || $unknown ) {
			$who = array();
			foreach ( (array) json_decode( $r->sides, true ) as $side ) {
				$who += (array) $side['people'];
			}
			foreach ( $unknown as $u ) {
				$k    = preg_replace( '/^la /', '', zw_stats_key( $u ) );
				$who += isset( $factions[ $k ] ) ? $factions[ $k ]['members'] : array();
			}
			if ( 'review' === $r->status ) {
				$who += zw_stats_names_in( $r->raw, $ctx );
			}
			// Con un gruppo senza componenti i presenti sono comunque contati bene: resta fermo solo chi potrebbe mancare.
			foreach ( $who as $k => $n ) {
				$counted = 'ok' === $r->status && $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM ' . zw_stats_table( 'people' ) . ' WHERE match_id = %d AND wkey = %s', $r->id, $k ) ); // phpcs:ignore
				if ( ! $counted ) {
					$blocked[ $k ] = $n;
				}
			}
			$alerts[] = array(
				'type'  => $unknown && 'ok' === $r->status ? 'unknown' : $r->status,
				'post'  => (int) $r->post_id,
				'fed'   => $r->fed,
				'date'  => $r->show_date,
				'line'  => $r->line_id,
				'raw'   => $r->raw,
				'text'  => $unknown && 'ok' === $r->status ? 'Nome non riconosciuto o gruppo citato senza componenti: ' . implode( ', ', $unknown ) : $r->why,
				'hint'  => $unknown && 'ok' === $r->status ? zw_stats_hint( $r->raw, $unknown, $factions, $ctx ) : '',
			);
		}
	}

	// Forse la stessa persona scritta in due modi: i due box si fermano finché qualcuno non decide.
	foreach ( zw_stats_similar( $count, $together ) as $pair ) {
		$id = 'name|' . $pair[0] . '~' . $pair[1];
		if ( in_array( $id, $noair, true ) ) {
			continue;
		}
		$at = $wpdb->get_row( $wpdb->prepare( 'SELECT m.post_id, m.fed, m.show_date, m.raw, p.name FROM ' . zw_stats_table( 'people' ) . ' p JOIN ' . zw_stats_table( 'matches' ) . ' m ON m.id = p.match_id WHERE p.wkey = %s ORDER BY m.show_date DESC LIMIT 1', $pair[0] ) ); // phpcs:ignore
		if ( ! $at ) {
			continue;
		}
		$other                = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . zw_stats_table( 'people' ) . ' WHERE wkey = %s LIMIT 1', $pair[1] ) ); // phpcs:ignore
		$blocked[ $pair[0] ]  = $at->name;
		$blocked[ $pair[1] ]  = $other;
		$alerts[]             = array( 'type' => 'name', 'post' => (int) $at->post_id, 'fed' => $at->fed, 'date' => $at->show_date, 'week' => $id, 'pair' => $pair[0] . '~' . $pair[1], 'raw' => $at->raw, 'text' => '«' . $at->name . '» e «' . $other . '» sono la stessa persona?' );
	}

	// Meno della metà dei match abituali di quello show: si segnala soltanto, i dati non si fermano.
	foreach ( $lines as $show => $list ) {
		$sorted = array_values( $list );
		sort( $sorted );
		$usual = $sorted[ (int) floor( count( $sorted ) / 2 ) ];
		foreach ( count( $list ) >= 5 ? $list : array() as $post_id => $n ) {
			$id = 'few|' . $post_id;
			if ( $n * 2 < $usual && ! in_array( $id, $noair, true ) ) {
				$date     = get_post_field( 'post_date', $post_id );
				$alerts[] = array( 'type' => 'few', 'post' => (int) $post_id, 'fed' => '', 'date' => substr( $date, 0, 10 ), 'week' => $id, 'text' => $show . ': ' . ( 1 === $n ? 'un solo match' : 'solo ' . $n . ' match' ) . ', di solito sono ' . $usual . '. Il report è completo?' );
			}
		}
	}

	$events = zw_stats_calendar();
	foreach ( $events as $e ) {
		if ( 'AEW' === $e['fed'] ) {
			$ppv[ gmdate( 'o-\WW', strtotime( $e['date'] ) ) ] = 1;
		}
	}

	// Puntate mancanti. Due giorni di margine per pubblicare il report.
	$until = array( 'WWE' => '9999-12-31', 'AEW' => '9999-12-31' );
	$start = zw_stats_start();
	$limit = gmdate( 'Y-m-d', strtotime( wp_date( 'Y-m-d' ) ) - 2 * DAY_IN_SECONDS );
	foreach ( zw_stats_weekly() as $show => $info ) {
		$ts = strtotime( $start );
		$ts += ( ( $info[1] - (int) gmdate( 'N', $ts ) + 7 ) % 7 ) * DAY_IN_SECONDS;
		for ( ; gmdate( 'Y-m-d', $ts ) <= $limit; $ts += WEEK_IN_SECONDS ) {
			$id  = $show . '|' . gmdate( 'o-\WW', $ts );
			$day = gmdate( 'Y-m-d', $ts );
			// Nelle settimane dei pay-per-view AEW, al posto di Collision c'è il pre-show Tailgate Brawl (già nei risultati del pay-per-view).
			$tailgate = 'Collision' === $show && isset( $ppv[ gmdate( 'o-\WW', $ts ) ] );
			if ( isset( $weeks[ $id ] ) || $tailgate || in_array( $id, $noair, true ) ) {
				continue;
			}
			$alerts[]          = array( 'type' => 'missing', 'post' => 0, 'fed' => $info[0], 'date' => $day, 'week' => $id, 'text' => "$show: manca il report della settimana del " . zw_stats_day( $day ) );
			$until[ $info[0] ] = min( $until[ $info[0] ], gmdate( 'Y-m-d', $ts - DAY_IN_SECONDS ) );
		}
	}
	// Grandi eventi in calendario senza risultati.
	$done = array(); // Con il titolo dell'articolo si riconoscono anche gli speciali dentro gli show settimanali ("Dynamite Grand Slam France").
	foreach ( $rows as $r ) {
		if ( ! isset( $done[ $r->post_id ] ) ) {
			$done[ $r->post_id ] = array( $r->fed, get_post_field( 'post_title', $r->post_id ), strtotime( $r->show_date ) );
		}
	}
	$checked = 0;
	foreach ( $events as $e ) {
		$id = 'event|' . $e['id'];
		if ( $e['date'] < $start || $e['date'] > $limit ) {
			continue;
		}
		$checked++;
		if ( in_array( $id, $noair, true ) ) {
			continue;
		}
		foreach ( $done as $p ) {
			$days = ( $p[2] - strtotime( $e['date'] ) ) / DAY_IN_SECONDS;
			if ( $p[0] === $e['fed'] && $days >= -1 && $days <= 2 && zw_stats_same_event( $p[1], $e['title'] ) ) {
				continue 2;
			}
		}
		$alerts[]          = array( 'type' => 'event', 'post' => 0, 'fed' => $e['fed'], 'date' => $e['date'], 'week' => $id, 'text' => $e['title'] . ': l’evento è in calendario, ma mancano i risultati' );
		$until[ $e['fed'] ] = min( $until[ $e['fed'] ], gmdate( 'Y-m-d', strtotime( $e['date'] ) - DAY_IN_SECONDS ) );
	}

	// Risultati presi dalle registrazioni: l'elenco può non avere tutti i match poi trasmessi. Si aspetta una conferma.
	foreach ( array_filter( $taped ) as $post_id => $info ) {
		$id = 'taped|' . $post_id;
		if ( ! in_array( $id, $noair, true ) ) {
			$alerts[]          = array( 'type' => 'taped', 'post' => (int) $post_id, 'fed' => $info[0], 'date' => $info[2], 'week' => $id, 'text' => $info[1] . ': risultati scritti prima della messa in onda. Controlla che ci siano tutti i match.' );
			$until[ $info[0] ] = min( $until[ $info[0] ], gmdate( 'Y-m-d', strtotime( $info[2] ) - DAY_IN_SECONDS ) );
		}
	}
	foreach ( $until as $fed => $day ) {
		$until[ $fed ] = isset( $last[ $fed ] ) ? min( $day, $last[ $fed ] ) : '';
	}
	usort( $alerts, function ( $a, $b ) {
		return strcmp( $a['date'], $b['date'] );
	} );
	$health = array( 'alerts' => $alerts, 'until' => $until, 'blocked' => $blocked, 'duplicates' => array_keys( $dup ), 'events' => post_type_exists( 'zw_event' ) ? $checked : -1, 'checked' => wp_date( 'Y-m-d H:i' ) );
	update_option( 'zw_stats_health', $health, false );
	do_action( 'zw_stats_refreshed' ); // Il tema aggiorna i numeri mostrati nella ricerca.
	return $health;
}

/** Riga proposta: il gruppo con i componenti visti negli altri report. Vale solo dopo la conferma di una persona. */
function zw_stats_hint( $raw, $unknown, $factions, $ctx ) {
	$text = $raw;
	foreach ( $unknown as $u ) {
		$k = preg_replace( '/^la /', '', zw_stats_key( $u ) );
		if ( empty( $factions[ $k ]['members'] ) || count( $factions[ $k ]['members'] ) < 2 || false === strpos( $text, $u ) ) {
			return '';
		}
		$who  = array_values( $factions[ $k ]['members'] );
		$last = array_pop( $who );
		$text = substr_replace( $text, $u . ' (' . implode( ', ', $who ) . ' e ' . $last . ')', strpos( $text, $u ), strlen( $u ) );
	}
	$p = zw_stats_parse_line( $text, $ctx );
	// Lati di grandezza diversa: i componenti noti non bastano (o sono troppi), quindi nessuna proposta.
	return 'ok' === $p['status'] && ! $p['unknown'] && 2 === count( $p['sides'] ) && count( $p['sides'][0]['people'] ) === count( $p['sides'][1]['people'] ) ? $text : '';
}

function zw_stats_health() {
	$h = get_option( 'zw_stats_health' );
	return is_array( $h ) ? $h : zw_stats_refresh_health();
}

/** Wrestler già noti il cui nome compare in una riga non capita. */
function zw_stats_names_in( $raw, $ctx ) {
	global $wpdb;
	static $all = null;
	if ( null === $all ) {
		$all = $wpdb->get_results( 'SELECT DISTINCT wkey, name FROM ' . zw_stats_table( 'people' ) ); // phpcs:ignore
	}
	$hay = ' ' . zw_stats_key( str_replace( array( '“', '”', '"' ), '', $raw ) ) . ' ';
	$out = array();
	foreach ( $all as $p ) {
		if ( false !== strpos( $hay, ' ' . $p->wkey . ' ' ) || false !== strpos( $hay, ' ' . zw_stats_key( $p->name ) . ' ' ) ) {
			$out[ $p->wkey ] = $p->name;
		}
	}
	foreach ( $ctx['teams'] as $team => $members ) {
		if ( false !== strpos( $hay, ' ' . $team . ' ' ) ) {
			foreach ( $members as $m ) {
				$out[ zw_stats_key( $m ) ] = $m;
			}
		}
	}
	return $out;
}

/** "25 dicembre 2026" (o senza anno). */
function zw_stats_day( $ymd, $year = true ) {
	$months = array( 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' );
	list( $y, $m, $d ) = array_map( 'intval', explode( '-', $ymd ) );
	return ( 1 === $d ? '1°' : $d ) . ' ' . $months[ $m - 1 ] . ( $year ? ' ' . $y : '' );
}

function zw_stats_resolve_key( $name ) {
	$key = zw_stats_key( $name );
	$al  = zw_stats_aliases();
	return isset( $al[ $key ] ) ? $al[ $key ] : $key;
}

/**
 * Statistiche di un wrestler, o null se non ci sono o non sono pubblicabili.
 *
 * @param bool $force true = restituisce anche i dati bloccati, con il motivo in 'hold' (per la bacheca).
 */
function zw_stats_get( $name, $force = false ) {
	global $wpdb;
	static $cache = array();
	$key = zw_stats_resolve_key( $name );
	if ( '' === $key ) {
		return null;
	}
	if ( ! array_key_exists( $key, $cache ) ) {
		$cache[ $key ] = zw_stats_compute( $key );
	}
	$s = $cache[ $key ];
	return $s && ( $force || ! $s['hold'] ) ? $s : null;
}

function zw_stats_compute( $key ) {
	global $wpdb;
	$h    = zw_stats_health();
	$rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore
		'SELECT m.*, p.name, p.result, p.side FROM ' . zw_stats_table( 'people' ) . ' p JOIN ' . zw_stats_table( 'matches' ) . ' m ON m.id = p.match_id WHERE p.wkey = %s ORDER BY m.show_date, m.post_id, m.line_no', // phpcs:ignore
		$key
	) );
	$rows = array_values( array_filter( $rows, function ( $r ) use ( $h ) {
		return ! in_array( $r->post_id, array_map( 'strval', $h['duplicates'] ), true ) && ! empty( $h['until'][ $r->fed ] ) && $r->show_date <= $h['until'][ $r->fed ];
	} ) );
	if ( ! $rows ) {
		return null;
	}

	$zero = array( 'n' => 0, 'w' => 0, 'l' => 0, 'd' => 0 );
	$s    = array( 'key' => $key, 'total' => $zero, 'tv' => $zero, 'ple' => $zero, 'solo' => $zero, 'feds' => array(), 'matches' => array(), 'hold' => '' );
	$names = array();
	foreach ( $rows as $r ) {
		$sides = (array) json_decode( $r->sides, true );
		$n     = array_map( function ( $x ) {
			return count( $x['people'] );
		}, $sides );
		$open  = array_filter( array_column( $sides, 'open' ) );
		$solo  = 2 === count( $n ) && 1 === $n[0] && 1 === $n[1] && ! $open;
		foreach ( array_merge( array( 'total', $r->show_type ), $solo ? array( 'solo' ) : array() ) as $k ) {
			$s[ $k ]['n']++;
			$s[ $k ][ $r->result ]++;
		}
		$s['feds'][ $r->fed ] = 1;
		$names[ $r->name ]    = isset( $names[ $r->name ] ) ? $names[ $r->name ] + 1 : 1;
		// Tra gli sconfitti possono esserci squadre rivali (match a tre, a più squadre): in quel caso non si parla di compagni.
		$mates   = 'l' !== $r->result || ( 2 === count( $n ) && $n[0] === $n[1] && ! $open && $sides[1]['groups'] < 2 && ! preg_match( '/threat|\bway\b|a tre\b|a quattro/iu', $r->label ) );
		$against = array();
		$with    = array();
		foreach ( $sides as $i => $side ) {
			foreach ( $side['people'] as $k => $nm ) {
				if ( $k === $key ) {
					continue;
				}
				if ( (int) $r->side === $i && 1 < count( $sides ) ) {
					$mates && $with[] = $nm;
				} else {
					$against[] = $nm;
				}
			}
		}
		$s['matches'][] = array(
			'result' => $r->result, 'outcome' => $r->outcome, 'how' => $r->how, 'show' => $r->show_name, 'type' => $r->show_type, 'fed' => $r->fed,
			'date' => $r->date_ok ? $r->show_date : '', 'post' => (int) $r->post_id, 'label' => $r->label, 'raw' => $r->raw, 'solo' => $solo, 'against' => $against, 'with' => $with, 'one_side' => 1 === count( $sides ),
		);
	}
	arsort( $names );
	$s['name'] = (string) key( $names );
	if ( $s['name'] === mb_strtoupper( $s['name'] ) && count( $names ) > 1 ) {
		next( $names );
		$s['name'] = (string) key( $names );
	}

	// Striscia aperta: match consecutivi con lo stesso esito, dal più recente.
	$rev         = array_reverse( $s['matches'] );
	$s['streak'] = array( 'result' => $rev[0]['result'], 'n' => 0 );
	foreach ( $rev as $m ) {
		if ( $m['result'] !== $s['streak']['result'] ) {
			break;
		}
		$s['streak']['n']++;
	}

	$until = array();
	foreach ( array_keys( $s['feds'] ) as $fed ) {
		$until[] = $h['until'][ $fed ];
	}
	$s['until'] = min( $until );

	$o = zw_stats_options();
	if ( isset( $h['blocked'][ $key ] ) ) {
		$s['hold'] = 'C’è un match incerto da controllare';
	} elseif ( $s['total']['n'] < (int) $o['min'] ) {
		$s['hold'] = 'Meno di ' . (int) $o['min'] . ' match';
	} elseif ( strtotime( $s['until'] ) < time() - 21 * DAY_IN_SECONDS ) {
		$s['hold'] = 'Dati fermi al ' . zw_stats_day( $s['until'] ) . ': manca il report di una puntata';
	}
	return $s;
}

/** "Nel 2027" oppure "Dal 1° ottobre 2026". */
function zw_stats_period() {
	$start = zw_stats_start();
	return '01-01' === substr( $start, 5 ) && wp_date( 'Y' ) === substr( $start, 0, 4 ) ? 'Nel ' . substr( $start, 0, 4 ) : 'Dal ' . zw_stats_day( $start );
}

/** "4 vittorie, 1 sconfitta e 1 match senza vincitore" (salta gli zeri). */
function zw_stats_record_text( $r ) {
	$bits = array();
	$r['w'] && $bits[] = 1 === $r['w'] ? '1 vittoria' : $r['w'] . ' vittorie';
	$r['l'] && $bits[] = 1 === $r['l'] ? '1 sconfitta' : $r['l'] . ' sconfitte';
	$r['d'] && $bits[] = $r['d'] . ' match senza vincitore';
	$last = array_pop( $bits );
	return $bits ? implode( ', ', $bits ) . ' e ' . $last : $last;
}

/** Nome dei grandi eventi per la federazione. */
function zw_stats_ple_name( $s ) {
	$feds = array_keys( $s['feds'] );
	return array( 'AEW' ) === $feds ? 'pay-per-view' : ( array( 'WWE' ) === $feds ? 'premium live event' : 'pay-per-view e premium live event' );
}

/** Frasi pronte: modelli fissi, nessun testo generato. */
function zw_stats_sentences( $s ) {
	$t   = $s['total'];
	$out = array();
	$out['main'] = sprintf( '%s %s ha disputato %d match', zw_stats_period(), $s['name'], $t['n'] );
	if ( $s['tv']['n'] && $s['ple']['n'] ) {
		$out['main'] .= ' tra TV e ' . zw_stats_ple_name( $s );
	} else {
		$tv           = 1 === $t['n'] ? ' televisivo' : ' televisivi';
		$out['main'] .= $s['tv']['n'] ? $tv : ( 1 === $t['n'] ? ' in ' : ', tutti in ' ) . zw_stats_ple_name( $s ) . ( 1 < $t['n'] && in_array( $t['n'], array( $t['w'], $t['l'] ), true ) ? ',' : '' );
	}
	if ( 1 < $t['n'] && $t['w'] === $t['n'] ) {
		$out['main'] .= ' e li ha vinti tutti.';
	} elseif ( 1 < $t['n'] && $t['l'] === $t['n'] ) {
		$out['main'] .= ' e li ha persi tutti.';
	} else {
		$out['main'] .= ': ' . zw_stats_record_text( $t ) . '.';
	}
	$st = $s['streak'];
	if ( $st['n'] >= 3 && $st['n'] < $t['n'] && 'd' !== $st['result'] ) {
		$out['streak'] = 'w' === $st['result'] ? "Arriva da {$st['n']} vittorie consecutive." : "Arriva da {$st['n']} sconfitte consecutive.";
	}
	$m           = end( $s['matches'] );
	$out['last'] = 'Ultimo match: ' . zw_stats_match_text( $m, true, true ) . '.';
	return $out;
}

/** "vittoria contro Ricky Saints a SmackDown il 25 dicembre". */
function zw_stats_match_text( $m, $where = true, $short = false ) {
	$res  = array( 'w' => 'vittoria', 'l' => 'sconfitta', 'd' => 'nc' === $m['outcome'] ? 'no contest' : 'pareggio' );
	$text = $res[ $m['result'] ] . ( $m['how'] && 'd' !== $m['result'] ? ' per ' . $m['how'] : '' );
	$and  = function ( $names ) {
		$last = array_pop( $names );
		return $names ? implode( ', ', $names ) . ( preg_match( '/^e/iu', $last ) ? ' ed ' : ' e ' ) . $last : $last;
	};
	if ( $short && count( $m['with'] ) > 2 ) {
		$text .= ' in un match a squadre insieme a ' . $and( $m['with'] );
	} elseif ( $m['one_side'] ) {
		$text .= ' in un match con ' . $and( $m['against'] );
	} else {
		$text .= $m['with'] ? ' insieme a ' . $and( $m['with'] ) : '';
		$text .= $m['against'] ? ' contro ' . $and( $m['against'] ) : '';
	}
	if ( $where ) {
		$text .= ( preg_match( '/classic\b/iu', $m['show'] ) ? ' al ' : ' a ' ) . $m['show'] . ( $m['date'] ? ' (' . zw_stats_day( $m['date'] ) . ')' : '' );
	}
	return $text;
}

/** Avviso via email, solo se è cambiato qualcosa dall'ultimo ($force = invia comunque). Restituisce l'esito. */
function zw_stats_mail_alerts( $force = false ) {
	$o = zw_stats_options();
	$h = zw_stats_health();
	if ( ! is_email( $o['email'] ) || ! $h['alerts'] ) {
		return array( 'sent' => false, 'error' => is_email( $o['email'] ) ? 'Nessun avviso da inviare' : 'Nessun indirizzo' );
	}
	$sign = md5( wp_json_encode( $h['alerts'] ) );
	if ( ! $force && get_option( 'zw_stats_mailed' ) === $sign ) {
		return array( 'sent' => false, 'error' => 'Nessuna novità' );
	}
	$body = "Statistiche ZW: cose da controllare\n\n";
	foreach ( $h['alerts'] as $a ) {
		$body .= '- ' . zw_stats_day( $a['date'] ) . ' — ' . $a['text'] . ( empty( $a['raw'] ) ? '' : "\n  " . $a['raw'] ) . ( empty( $a['post'] ) ? '' : "\n  " . get_permalink( $a['post'] ) ) . "\n\n";
	}
	$body .= 'Per correggere: ' . admin_url( 'tools.php?page=zw-stats' ) . "\n";
	$error = '';
	$catch = function ( $e ) use ( &$error ) {
		$error = $e->get_error_message();
	};
	$n = count( $h['alerts'] );
	add_action( 'wp_mail_failed', $catch );
	$sent = wp_mail( $o['email'], 'Statistiche ZW: ' . ( 1 === $n ? '1 cosa' : $n . ' cose' ) . ' da controllare', $body );
	remove_action( 'wp_mail_failed', $catch );
	if ( $sent ) {
		update_option( 'zw_stats_mailed', $sign, false );
	}
	return array( 'sent' => $sent, 'error' => $error );
}
