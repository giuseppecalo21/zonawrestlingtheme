<?php
/**
 * Giocatori, pacchetti, formazioni, conteggio dei punti, leghe.
 *
 * Nessun account WordPress e nessuna email: chi gioca riceve un codice segreto, come le password dei giochi a 16 bit.
 * Nel database c'è solo l'impronta del codice.
 */

defined( 'ABSPATH' ) || exit;

function zwf_err( $msg, $status = 400 ) {
	return new WP_Error( 'zwf', $msg, array( 'status' => $status ) );
}

function zwf_today() {
	return wp_date( 'Y-m-d', null, new DateTimeZone( 'Europe/Rome' ) );
}

/* ---------- Giocatori ---------- */

/** 16 caratteri senza lettere e numeri che si confondono: 80 bit. */
function zwf_new_code( $n = 16 ) {
	$abc = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
	$out = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$out .= $abc[ random_int( 0, 31 ) ];
	}
	return $out;
}

function zwf_secret( $code ) {
	return hash( 'sha256', strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) ) );
}

function zwf_player_by_code( $code ) {
	global $wpdb;
	if ( strlen( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) ) !== 16 ) {
		return null;
	}
	$p = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . zwf_table( 'players' ) . ' WHERE secret = %s', zwf_secret( $code ) ) ); // phpcs:ignore
	if ( $p && $p->seen !== zwf_today() ) {
		$wpdb->update( zwf_table( 'players' ), array( 'seen' => zwf_today() ), array( 'id' => $p->id ) );
	}
	return $p;
}

function zwf_clean_name( $name ) {
	$name = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $name ) ) );
	if ( ! preg_match( "/^[\p{L}\p{N} ._'’!&-]{3,20}$/u", $name ) ) {
		return zwf_err( 'Il nome va da 3 a 20 caratteri: lettere, numeri, spazi e . _ - \' ! &' );
	}
	$flat = strtr( remove_accents( mb_strtolower( $name ) ), array( '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', ' ' => '', '.' => '', '_' => '', '-' => '' ) );
	foreach ( apply_filters( 'zwf_blocked_words', array( 'zonawrestling', 'redazione', 'admin', 'negr', 'frocio', 'puttan', 'troia', 'cazz', 'merda', 'hitler', 'nazi', 'stupr', 'porcodio', 'diocan' ) ) as $bad ) {
		if ( false !== strpos( $flat, $bad ) ) {
			return zwf_err( 'Questo nome non si può usare: scegline un altro.' );
		}
	}
	return $name;
}

function zwf_register( $name ) {
	global $wpdb;
	$name = zwf_clean_name( $name );
	if ( is_wp_error( $name ) ) {
		return $name;
	}
	$world = zwf_world();
	if ( count( $world['roster'] ) < 20 ) {
		return zwf_err( 'Il gioco non ha ancora abbastanza risultati per cominciare.', 503 );
	}
	$code = zwf_new_code();
	$wpdb->suppress_errors( true );
	$ok = $wpdb->insert( zwf_table( 'players' ), array( 'name' => $name, 'secret' => zwf_secret( $code ), 'created' => current_time( 'mysql' ), 'seen' => zwf_today(), 'coins' => 30, 'packs' => 1 ) );
	$wpdb->suppress_errors( false );
	if ( ! $ok ) {
		return zwf_err( 'Questo nome è già preso.', 409 );
	}
	$id = (int) $wpdb->insert_id;
	// Carte di partenza: 1 oro, 2 argento, 2 bronzo, 3 grigio. Una squadra da 100 crediti esce sempre.
	$by = zwf_by_tier( $world );
	foreach ( array( 'oro' => 1, 'argento' => 2, 'bronzo' => 2, 'grigio' => 3 ) as $t => $n ) {
		$pool = $by[ $t ];
		for ( $i = 0; $i < $n && $pool; $i++ ) {
			$j = random_int( 0, count( $pool ) - 1 );
			zwf_give( $id, $pool[ $j ] );
			array_splice( $pool, $j, 1 );
		}
	}
	return array( 'code' => implode( '-', str_split( $code, 4 ) ), 'player' => zwf_player_by_code( $code ) );
}

function zwf_by_tier( $world ) {
	$by = array_fill_keys( array_keys( zwf_tiers() ), array() );
	foreach ( $world['roster'] as $k => $r ) {
		$by[ $r['t'] ][] = (string) $k;
	}
	return $by;
}

/** Aggiunge una carta. Restituisce true se è nuova. */
function zwf_give( $player_id, $key ) {
	global $wpdb;
	$n = $wpdb->query( $wpdb->prepare( 'INSERT INTO ' . zwf_table( 'cards' ) . ' (player_id, wkey, copies) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE copies = copies + 1', $player_id, $key ) ); // phpcs:ignore
	return 1 === $n;
}

function zwf_cards( $player_id ) {
	global $wpdb;
	$out = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT wkey, copies FROM ' . zwf_table( 'cards' ) . ' WHERE player_id = %d', $player_id ) ) as $r ) { // phpcs:ignore
		$out[ $r->wkey ] = (int) $r->copies;
	}
	return $out;
}

/* ---------- Pacchetti e bottega ---------- */

/** Tre carte. Con $good la prima è almeno d'argento. */
function zwf_open_cards( $player_id, $good = false ) {
	global $wpdb;
	$by    = zwf_by_tier( zwf_world() );
	$tiers = zwf_tiers();
	$out   = array();
	$coins = 0;
	for ( $i = 0; $i < 3; $i++ ) {
		$w    = $good && 0 === $i ? array( 'oro' => 3, 'argento' => 7 ) : array_column( $tiers, 'weight' );
		$w    = $good && 0 === $i ? $w : array_combine( array_keys( $tiers ), $w );
		$w    = array_intersect_key( $w, array_filter( $by ) );
		$roll = random_int( 1, array_sum( $w ) );
		foreach ( $w as $t => $x ) {
			$roll -= $x;
			if ( $roll <= 0 ) {
				break;
			}
		}
		$k      = $by[ $t ][ random_int( 0, count( $by[ $t ] ) - 1 ) ];
		$new    = zwf_give( $player_id, $k );
		$dup    = $new ? 0 : $tiers[ $t ]['dup'];
		$coins += $dup;
		$out[]  = array( 'k' => $k, 't' => $t, 'new' => $new, 'coins' => $dup );
	}
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . zwf_table( 'players' ) . ' SET coins = coins + %d, opened = opened + 1 WHERE id = %d', $coins, $player_id ) ); // phpcs:ignore
	return $out;
}

/** Apre il pacchetto del giorno o, se già preso, uno di quelli in più. */
function zwf_open_pack( $p ) {
	global $wpdb;
	$t     = zwf_table( 'players' );
	$today = zwf_today();
	$yest  = gmdate( 'Y-m-d', strtotime( $today . ' 12:00 UTC' ) - DAY_IN_SECONDS );
	$day   = $wpdb->query( $wpdb->prepare( "UPDATE $t SET streak = IF(last_pack = %s, streak + 1, 1), last_pack = %s WHERE id = %d AND (last_pack IS NULL OR last_pack < %s)", $yest, $today, $p->id, $today ) ); // phpcs:ignore
	if ( $day ) {
		$streak = (int) $wpdb->get_var( $wpdb->prepare( "SELECT streak FROM $t WHERE id = %d", $p->id ) ); // phpcs:ignore
		$good   = 0 === $streak % 7;
		return array( 'kind' => 'giorno', 'streak' => $streak, 'good' => $good, 'cards' => zwf_open_cards( $p->id, $good ) );
	}
	if ( $wpdb->query( $wpdb->prepare( "UPDATE $t SET packs = packs - 1 WHERE id = %d AND packs > 0", $p->id ) ) ) { // phpcs:ignore
		return array( 'kind' => 'extra', 'cards' => zwf_open_cards( $p->id ) );
	}
	return zwf_err( 'Il pacchetto di oggi è già aperto: il prossimo arriva a mezzanotte.' );
}

function zwf_buy( $p, $what ) {
	global $wpdb;
	$t     = zwf_table( 'players' );
	$world = zwf_world();
	if ( 'pack' === $what ) {
		if ( ! $wpdb->query( $wpdb->prepare( "UPDATE $t SET coins = coins - %d, packs = packs + 1 WHERE id = %d AND coins >= %d", $world['pack'], $p->id, $world['pack'] ) ) ) { // phpcs:ignore
			return zwf_err( 'Gettoni insufficienti.' );
		}
		return array( 'pack' => 1 );
	}
	if ( ! isset( $world['roster'][ $what ] ) ) {
		return zwf_err( 'Wrestler sconosciuto.', 404 );
	}
	if ( isset( zwf_cards( $p->id )[ $what ] ) ) {
		return zwf_err( 'Ce l’hai già.' );
	}
	$price = zwf_tiers()[ $world['roster'][ $what ]['t'] ]['price'];
	if ( ! $wpdb->query( $wpdb->prepare( "UPDATE $t SET coins = coins - %d WHERE id = %d AND coins >= %d", $price, $p->id, $price ) ) ) { // phpcs:ignore
		return zwf_err( 'Gettoni insufficienti.' );
	}
	zwf_give( $p->id, $what );
	return array( 'k' => $what );
}

/* ---------- Formazione e pronostici ---------- */

function zwf_lineup( $player_id, $week ) {
	global $wpdb;
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . zwf_table( 'lineups' ) . ' WHERE player_id = %d AND week = %s', $player_id, $week ) ); // phpcs:ignore
	return $r ? zwf_lineup_decode( $r ) : null;
}

function zwf_lineup_decode( $r ) {
	foreach ( array( 'team', 'picks', 'detail', 'charge' ) as $c ) {
		$r->$c = (array) json_decode( $r->$c, true );
	}
	$r->points = (int) $r->points;
	return $r;
}

/** La squadra che giocherà nella settimana, anche se il giocatore non ha toccato nulla. */
function zwf_current_lineup( $player_id, $week ) {
	$l = zwf_lineup( $player_id, $week );
	if ( $l ) {
		return $l;
	}
	$prev = zwf_lineup( $player_id, zwf_week_add( $week, -1 ) );
	return (object) array( 'player_id' => $player_id, 'week' => $week, 'team' => $prev ? $prev->team : array(), 'captain' => $prev ? $prev->captain : '', 'picks' => array(), 'points' => 0, 'detail' => array(), 'charge' => array(), 'paid' => 0, 'carried' => (bool) $prev );
}

/** Controlla una squadra: cinque carte possedute, entro il tetto, con un capitano. */
function zwf_check_team( $p, $team, $captain ) {
	$world = zwf_world();
	$team  = array_values( array_unique( array_map( 'strval', array_filter( (array) $team, 'is_scalar' ) ) ) );
	if ( ZWF_TEAM !== count( $team ) ) {
		return zwf_err( 'Servono cinque wrestler diversi.' );
	}
	$own  = zwf_cards( $p->id );
	$tier = array();
	foreach ( $team as $k ) {
		if ( ! isset( $own[ $k ], $world['roster'][ $k ] ) ) {
			return zwf_err( 'Hai schierato un wrestler che non possiedi.' );
		}
		$tier[ $k ] = $world['roster'][ $k ]['t'];
	}
	if ( zwf_team_cost( $team, $tier ) > ZWF_CAP ) {
		return zwf_err( 'La squadra costa più di ' . ZWF_CAP . ' crediti.' );
	}
	if ( ! in_array( (string) $captain, $team, true ) ) {
		return zwf_err( 'Scegli il capitano tra i cinque.' );
	}
	return $team;
}

function zwf_save_lineup( $p, $team, $captain ) {
	global $wpdb;
	$week = zwf_open_week();
	$team = zwf_check_team( $p, $team, $captain );
	if ( is_wp_error( $team ) ) {
		return $team;
	}
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . zwf_table( 'lineups' ) . " (player_id, week, team, captain, picks, detail, charge) VALUES (%d, %s, %s, %s, '{}', '[]', '{}') ON DUPLICATE KEY UPDATE team = VALUES(team), captain = VALUES(captain)", $p->id, $week, wp_json_encode( $team ), $captain ) ); // phpcs:ignore
	return array( 'ok' => true );
}

/** Un pronostico: duelli fino alla chiusura del lunedì, schedina fino all'inizio del PLE. */
function zwf_save_pick( $p, $id, $choice ) {
	global $wpdb;
	$open = zwf_open_week();
	$week = null;
	foreach ( array( $open, zwf_week_add( $open, -1 ) ) as $w ) {
		$row = zwf_week_row( $w );
		foreach ( $w === $open ? $row->duels : array() as $d ) {
			if ( $d['id'] === $id && in_array( $choice, array( 'a', 'b' ), true ) ) {
				$week = $w;
			}
		}
		foreach ( $row->card as $c ) {
			if ( $c['id'] === $id && ctype_digit( (string) $choice ) && isset( $c['options'][ (int) $choice ] ) ) {
				if ( time() >= $c['lock'] ) {
					return zwf_err( 'I pronostici per questo evento sono chiusi.' );
				}
				$week = $w;
			}
		}
		if ( $week ) {
			break;
		}
	}
	if ( ! $week ) {
		return zwf_err( 'Questo pronostico non è più aperto.' );
	}
	$lock = 'pick' . $p->id;
	zwf_lock( $lock, 3 );
	$l = zwf_current_lineup( $p->id, $week );
	// Una settimana già cominciata senza squadra resta senza squadra: contano solo i pronostici.
	$team = $week === $open || empty( $l->carried ) ? $l->team : array();
	$l->picks[ $id ] = (string) $choice;
	$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . zwf_table( 'lineups' ) . " (player_id, week, team, captain, picks, detail, charge) VALUES (%d, %s, %s, %s, %s, '[]', '{}') ON DUPLICATE KEY UPDATE picks = VALUES(picks)", $p->id, $week, wp_json_encode( $team ), $team ? $l->captain : '', wp_json_encode( $l->picks ) ) ); // phpcs:ignore
	zwf_unlock( $lock );
	return array( 'picks' => $l->picks );
}

/* ---------- Conteggio ---------- */

/** Chi non ha toccato la squadra gioca con quella della settimana prima (per due mesi dall'ultima visita). */
function zwf_carry( $week ) {
	global $wpdb;
	$l = zwf_table( 'lineups' );
	$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $l (player_id, week, team, captain, picks, detail, charge)
		SELECT p.player_id, %s, p.team, p.captain, '{}', '[]', '{}' FROM $l p JOIN " . zwf_table( 'players' ) . ' g ON g.id = p.player_id
		WHERE p.week = %s AND p.team <> %s AND g.seen >= %s', $week, zwf_week_add( $week, -1 ), '[]', gmdate( 'Y-m-d', time() - 60 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
}

/** Ricalcola i punti di tutti per una settimana. Si può ripetere: dà sempre lo stesso risultato. */
function zwf_settle( $week, $final ) {
	global $wpdb;
	$t    = zwf_table( 'lineups' );
	$row  = zwf_week_row( $week );
	$f    = zwf_facts();
	$all  = zwf_matches();
	$pts  = isset( $f['points'][ $week ] ) ? $f['points'][ $week ] : array();
	$good = array();
	foreach ( $row->duels as $d ) {
		$good[ $d['id'] ] = zwf_duel_result( $d, $pts, $final );
	}
	foreach ( $row->card as $c ) {
		$good[ $c['id'] ] = zwf_card_result( $c, isset( $all[ $week ] ) ? $all[ $week ] : array() );
	}
	$prev = zwf_week_add( $week, -1 );
	$from = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT a.*, b.charge AS was FROM $t a LEFT JOIN $t b ON b.player_id = a.player_id AND b.week = %s WHERE a.week = %s AND a.player_id > %d ORDER BY a.player_id LIMIT 500", $prev, $week, $from ) ); // phpcs:ignore
		foreach ( $rows as $r ) {
			$from = (int) $r->player_id;
			$old  = array( (int) $r->points, $r->detail, $r->charge );
			$l    = zwf_lineup_decode( $r );
			$res  = zwf_team_points( $l->team, $l->captain, $pts, (array) json_decode( (string) $r->was, true ) );
			$hit  = 0;
			foreach ( $l->picks as $id => $c ) {
				if ( isset( $good[ $id ] ) && '' !== $good[ $id ] && ( 'x' === $good[ $id ] || (string) $c === $good[ $id ] ) ) {
					$hit++;
				}
			}
			$total = $res['total'] + $hit * ZWF_PICK;
			$new   = array( $total, wp_json_encode( array( 'cards' => $res['cards'], 'hit' => $hit ) ), wp_json_encode( (object) $res['charge'] ) );
			if ( $new !== $old ) {
				$wpdb->update( $t, array( 'points' => $new[0], 'detail' => $new[1], 'charge' => $new[2] ), array( 'player_id' => $r->player_id, 'week' => $week ) );
			}
		}
	} while ( 500 === count( $rows ) );
	return $good;
}

/** Chiude la settimana: gettoni, pacchetti per l'en plein, classifica della stagione, cinture. */
function zwf_finalize( $week, $good ) {
	global $wpdb;
	$l = zwf_table( 'lineups' );
	$p = zwf_table( 'players' );
	$n = count( array_filter( $good, 'strlen' ) );
	// En plein: tutti i pronostici della settimana giusti (almeno tre).
	foreach ( $n >= 3 ? $wpdb->get_results( $wpdb->prepare( "SELECT player_id, detail FROM $l WHERE week = %s AND paid = 0", $week ) ) : array() as $r ) { // phpcs:ignore
		$d = json_decode( $r->detail, true );
		if ( isset( $d['hit'] ) && $d['hit'] === $n ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $p SET packs = packs + 1 WHERE id = %d", $r->player_id ) ); // phpcs:ignore
		}
	}
	$wpdb->query( $wpdb->prepare( "UPDATE $p p JOIN $l l ON l.player_id = p.id AND l.week = %s AND l.paid = 0 SET p.coins = p.coins + FLOOR(l.points / 5), p.season_points = p.season_points + l.points, l.paid = 1", $week ) ); // phpcs:ignore
	// Cinture: in ogni lega (0 = tutto il sito) la prende chi fa più punti; a parità resta al campione.
	$m       = zwf_table( 'members' );
	$reigns  = zwf_table( 'reigns' );
	$leagues = array_merge( array( 0 ), array_map( 'intval', $wpdb->get_col( 'SELECT id FROM ' . zwf_table( 'leagues' ) ) ) ); // phpcs:ignore
	foreach ( $leagues as $id ) {
		$champ = (int) $wpdb->get_var( $wpdb->prepare( "SELECT player_id FROM $reigns WHERE league_id = %d AND week < %s ORDER BY week DESC LIMIT 1", $id, $week ) ); // phpcs:ignore
		$join  = $id ? $wpdb->prepare( "JOIN $m m ON m.player_id = l.player_id AND m.league_id = %d", $id ) : ''; // phpcs:ignore
		$best  = $wpdb->get_row( $wpdb->prepare( "SELECT l.player_id, l.points FROM $l l $join WHERE l.week = %s AND l.points > 0 ORDER BY l.points DESC, (l.player_id = %d) DESC, l.player_id LIMIT 1", $week, $champ ) ); // phpcs:ignore
		if ( $best ) {
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $reigns (league_id, week, player_id, points) VALUES (%d, %s, %d, %d)", $id, $week, $best->player_id, $best->points ) ); // phpcs:ignore
		}
	}
	$wpdb->update( zwf_table( 'weeks' ), array( 'final' => 1 ), array( 'week' => $week ) );
	$GLOBALS['zwf_weeks'] = array();
}

/** Il battito del gioco: chiude le formazioni, aggiorna i punti, assegna i premi. */
function zwf_tick( $force = false ) {
	if ( ! zwf_ready() || 'off' === zwf_options()['mode'] || ! zwf_lock( 'tick' ) ) {
		return false;
	}
	global $wpdb;
	$live  = zwf_week_add( zwf_open_week(), -1 );
	$start = zwf_options()['start'];
	$done  = $wpdb->get_col( 'SELECT week FROM ' . zwf_table( 'weeks' ) . ' WHERE final = 1' ); // phpcs:ignore
	$f     = zwf_facts();
	for ( $w = $start, $i = 0; $w <= $live && $i < 60; $w = zwf_week_add( $w, 1 ), $i++ ) {
		if ( in_array( $w, $done, true ) ) {
			continue;
		}
		zwf_week_row( $w );
		zwf_carry( $w );
		$final = zwf_week_complete( $w );
		$good  = zwf_settle( $w, $final );
		if ( ! $final ) {
			break; // La settimana dopo dipende dalla barra SPECIAL di questa.
		}
		zwf_finalize( $w, $good );
	}
	update_option( 'zwf_ticked', time(), false );
	zwf_world( true );
	zwf_unlock( 'tick' );
	return true;
}

add_action( 'zwf_hourly', 'zwf_tick' );

// Un report appena pubblicato aggiorna subito i punti (dopo ZW Statistiche, che lavora a priorità 20).
add_action( 'wp_after_insert_post', function ( $post_id, $post ) {
	if ( 'post' === $post->post_type && zwf_ready() && ! wp_is_post_revision( $post_id ) && zw_stats_post_show( $post ) ) {
		zwf_tick();
	}
}, 60, 2 );

/** Se il cron del sito dorme, ci pensa la prima visita utile. */
function zwf_maybe_tick() {
	$last = (int) get_option( 'zwf_ticked' );
	if ( time() - $last > HOUR_IN_SECONDS || $last < zwf_lock_time( zwf_week_add( zwf_open_week(), -1 ) ) ) {
		zwf_tick();
	}
}

/* ---------- Leghe e classifiche ---------- */

function zwf_league_create( $p, $name ) {
	global $wpdb;
	$name = zwf_clean_name( $name );
	if ( is_wp_error( $name ) ) {
		return $name;
	}
	if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . zwf_table( 'leagues' ) . ' WHERE owner = %d', $p->id ) ) >= 5 ) { // phpcs:ignore
		return zwf_err( 'Puoi creare al massimo cinque leghe.' );
	}
	$code = zwf_new_code( 6 );
	$wpdb->insert( zwf_table( 'leagues' ), array( 'name' => $name, 'code' => $code, 'owner' => $p->id ) );
	$wpdb->insert( zwf_table( 'members' ), array( 'league_id' => $wpdb->insert_id, 'player_id' => $p->id ) );
	return array( 'code' => $code );
}

function zwf_league_join( $p, $code ) {
	global $wpdb;
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . zwf_table( 'leagues' ) . ' WHERE code = %s', strtoupper( trim( (string) $code ) ) ) ); // phpcs:ignore
	if ( ! $id ) {
		return zwf_err( 'Nessuna lega con questo codice.', 404 );
	}
	$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . zwf_table( 'members' ) . ' (league_id, player_id) VALUES (%d, %d)', $id, $p->id ) ); // phpcs:ignore
	return array( 'id' => $id );
}

function zwf_my_leagues( $player_id ) {
	global $wpdb;
	return array_map( function ( $r ) {
		return array( 'id' => (int) $r->id, 'name' => $r->name, 'code' => $r->code, 'n' => (int) $r->n );
	}, $wpdb->get_results( $wpdb->prepare( 'SELECT l.id, l.name, l.code, (SELECT COUNT(*) FROM ' . zwf_table( 'members' ) . ' x WHERE x.league_id = l.id) n FROM ' . zwf_table( 'leagues' ) . ' l JOIN ' . zwf_table( 'members' ) . ' m ON m.league_id = l.id WHERE m.player_id = %d ORDER BY l.id', $player_id ) ) ); // phpcs:ignore
}

/** Classifica di una lega (0 = tutto il sito): settimana in corso, stagione, campione e albo d'oro. */
function zwf_ranking( $league, $player_id ) {
	global $wpdb;
	$live = zwf_week_add( zwf_open_week(), -1 );
	$p    = zwf_table( 'players' );
	$l    = zwf_table( 'lineups' );
	$m    = zwf_table( 'members' );
	if ( $league && ! $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM $m WHERE league_id = %d AND player_id = %d", $league, $player_id ) ) ) { // phpcs:ignore
		return zwf_err( 'Non fai parte di questa lega.', 403 );
	}
	$join = $league ? $wpdb->prepare( "JOIN $m m ON m.player_id = p.id AND m.league_id = %d", $league ) : ''; // phpcs:ignore
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.id, p.name, COALESCE(l.points, 0) week_points, p.season_points + IF(l.paid = 0, l.points, 0) total, l.captain
		FROM $p p $join LEFT JOIN $l l ON l.player_id = p.id AND l.week = %s ORDER BY COALESCE(total, p.season_points) DESC, p.id LIMIT 100", $live ) ); // phpcs:ignore
	$base = array();
	foreach ( $rows as $r ) {
		$base[] = array( 'n' => $r->name, 'w' => (int) $r->week_points, 's' => (int) $r->total, 'c' => (string) $r->captain, 'me' => (int) $r->id === (int) $player_id ? 1 : 0, 'id' => (int) $r->id );
	}
	$re     = $wpdb->get_results( $wpdb->prepare( 'SELECT r.week, r.points, r.player_id, p.name FROM ' . zwf_table( 'reigns' ) . " r JOIN $p p ON p.id = r.player_id WHERE r.league_id = %d ORDER BY r.week DESC LIMIT 12", $league ) ); // phpcs:ignore
	$champ  = $re ? (int) $re[0]->player_id : 0;
	$streak = 0;
	foreach ( $re as $r ) {
		if ( (int) $r->player_id !== $champ ) {
			break;
		}
		$streak++;
	}
	foreach ( $base as &$b ) {
		$b['belt'] = $b['id'] === $champ ? 1 : 0;
		unset( $b['id'] );
	}
	return array( 'rows' => $base, 'champ' => $re ? array( 'n' => $re[0]->name, 'weeks' => $streak ) : null, 'history' => array_map( function ( $r ) { return array( 'w' => $r->week, 'n' => $r->name, 'p' => (int) $r->points ); }, $re ) );
}

/* ---------- Arcade: una settimana vera del passato, scelta a caso ---------- */

function zwf_arcade( $p, $team, $captain ) {
	$team = zwf_check_team( $p, $team, $captain );
	if ( is_wp_error( $team ) ) {
		return $team;
	}
	$f     = zwf_facts();
	$live  = zwf_week_add( zwf_open_week(), -1 );
	$weeks = array_values( array_filter( array_keys( $f['points'] ), function ( $w ) use ( $f, $live ) { return $w < $live && count( $f['points'][ $w ] ) > 20; } ) );
	if ( ! $weeks ) {
		return zwf_err( 'Non ci sono ancora settimane da rigiocare.', 503 );
	}
	$w   = $weeks[ random_int( 0, count( $weeks ) - 1 ) ];
	$res = zwf_team_points( $team, $captain, $f['points'][ $w ], array() );
	$log = array();
	foreach ( $team as $k ) {
		$log[ $k ] = isset( $f['log'][ $w ][ $k ] ) ? $f['log'][ $w ][ $k ] : array();
	}
	// Il massimo possibile con qualunque squadra da 100 crediti sarebbe un conto lungo: si dà il migliore della settimana.
	$best = $f['points'][ $w ];
	arsort( $best );
	return array( 'week' => $w, 'total' => $res['total'], 'cards' => $res['cards'], 'log' => $log, 'mvp' => array( 'k' => (string) key( $best ), 'n' => $f['names'][ key( $best ) ], 'pts' => current( $best ) ) );
}
