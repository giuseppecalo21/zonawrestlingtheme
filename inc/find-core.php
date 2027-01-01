<?php
/**
 * Ricerca: funzioni di base.
 *
 * Qui si usano solo PHP e $wpdb: il file serve anche a fast.php, che non carica tema e plugin.
 * L'indice è la tabella zw_find (una riga stretta per ogni articolo, tag, categoria ed evento,
 * già in ordine di data o di importanza) più zw_find_cards con i dati da mostrare.
 */

defined( 'ABSPATH' ) || defined( 'ZW_FIND_TEST' ) || exit;

/** Minuscole, senza accenti né segni. Le parole con apostrofo o trattino valgono sia unite sia divise. */
function zw_find_norm( $text ) {
	$text = mb_strtolower( html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'UTF-8' );
	$text = strtr( $text, array(
		'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ā' => 'a', 'æ' => 'ae', 'ç' => 'c', 'ć' => 'c', 'č' => 'c',
		'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i', 'ñ' => 'n',
		'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ō' => 'o', 'š' => 's', 'ß' => 'ss',
		'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ý' => 'y', 'ž' => 'z', '’' => "'", '‘' => "'", '`' => "'", '‐' => '-', '‑' => '-',
	) );
	$text = preg_replace( '/(?<=(?<!\p{L})\p{L})\.(?=\p{L}(?!\p{L}))/u', '', $text ); // E.K. -> ek.
	$join = '';
	if ( preg_match_all( "/[\p{L}\p{N}]+(?:['\-][\p{L}\p{N}]+)+/u", $text, $m ) ) {
		$join = ' ' . preg_replace( "/['\-]/", '', implode( ' ', $m[0] ) );
	}
	return trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text . $join ) );
}

/** Modi comuni di scrivere la stessa cosa: testo cercato -> testo presente in titoli e tag. */
function zw_find_synonyms() {
	return array(
		'smack down'    => 'smackdown',
		'summer slam'   => 'summerslam',
		'wrestle mania' => 'wrestlemania',
		'wm'            => 'wrestlemania',
		'mitb'          => 'money bank',
		'snme'          => 'saturday main event',
		'hbk'           => 'shawn michaels',
		'hhh'           => 'triple h',
		'taker'         => 'undertaker',
		'y2j'           => 'chris jericho',
		'rvd'           => 'rob van dam',
		'hitc'          => 'hell cell',
	);
}

/** Parole da cercare (al massimo sei), senza articoli e preposizioni. */
function zw_find_tokens( $query ) {
	$query = mb_substr( (string) $query, 0, 80 );
	$query = preg_replace( "/(?<!\p{L})(?:l|un|dell|all|dall|nell|sull|quell)['’]/iu", ' ', $query );
	$query = preg_replace( "/(?<=\p{L})['’](?=\p{L})/u", '', $query );
	$query = ' ' . zw_find_norm( str_replace( '-', ' ', $query ) ) . ' ';
	foreach ( zw_find_synonyms() as $from => $to ) {
		$query = str_replace( " $from ", " $to ", $query );
	}
	$all  = array_values( array_unique( preg_split( '/\s+/', trim( $query ), -1, PREG_SPLIT_NO_EMPTY ) ) );
	$skip = array( 'a', 'ad', 'ai', 'al', 'alla', 'allo', 'agli', 'alle', 'con', 'contro', 'da', 'dal', 'dalla', 'dei', 'degli', 'del', 'della', 'delle', 'di', 'e', 'ed', 'gli', 'i', 'il', 'in', 'la', 'le', 'lo', 'nel', 'nella', 'o', 'per', 'su', 'sul', 'sulla', 'the', 'un', 'una', 'uno', 'vs', 'of' );
	$good = array_values( array_diff( $all, $skip ) );
	return array_slice( $good ? $good : $all, 0, 6 );
}

function zw_find_table( $cards = false ) {
	global $wpdb;
	return $wpdb->prefix . ( $cards ? 'zw_find_cards' : 'zw_find' );
}

/** Condizione SQL: ogni parola deve essere l'inizio di una parola della riga. */
function zw_find_where( $tokens ) {
	global $wpdb;
	$sql = array();
	foreach ( $tokens as $t ) {
		$sql[] = $wpdb->prepare( 'hay LIKE %s', '% ' . $wpdb->esc_like( $t ) . '%' );
	}
	return $sql ? implode( ' AND ', $sql ) : '1=0';
}

/** Righe che corrispondono, dalla più recente (o importante). */
function zw_find_rows( $kind, $tokens, $limit, $extra = '' ) {
	global $wpdb;
	return (array) $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
		'SELECT obj_id, rank_no, sec, hay FROM ' . zw_find_table() . ' WHERE kind = %s AND ' . str_replace( '%', '%%', zw_find_where( $tokens ) ) . " $extra LIMIT %d", // phpcs:ignore WordPress.DB
		$kind,
		$limit
	) );
}

/** Dati da mostrare: [ id => array ]. */
function zw_find_cards( $kind, $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', $ids ) );
	$out = array();
	if ( $ids ) {
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT obj_id, card FROM ' . zw_find_table( true ) . ' WHERE kind = %s AND obj_id IN (' . implode( ',', $ids ) . ')', $kind ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $r ) {
			$card = json_decode( $r->card, true );
			if ( $card ) {
				$out[ (int) $r->obj_id ] = $card;
			}
		}
	}
	return $out;
}

/** Tutte le parole stanno nel titolo (e non solo nei tag)? */
function zw_find_in_title( $hay, $tokens ) {
	$title = strstr( $hay, '|', true );
	foreach ( $tokens as $t ) {
		if ( false === strpos( $title, ' ' . $t ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Corregge gli errori di battitura con le parole dei tag ("set rolins" -> "seth rollins").
 * Si usa solo quando la ricerca non trova nulla. null = nessuna correzione sensata.
 */
function zw_find_correct( $tokens ) {
	global $wpdb;
	$words = array();
	foreach ( (array) $wpdb->get_results( 'SELECT rank_no, hay FROM ' . zw_find_table() . " WHERE kind = 't' AND rank_no >= 3" ) as $r ) { // phpcs:ignore WordPress.DB
		foreach ( explode( ' ', trim( $r->hay, ' |' ) ) as $w ) {
			if ( strlen( $w ) > 2 ) {
				$words[ $w ] = max( isset( $words[ $w ] ) ? $words[ $w ] : 0, (int) $r->rank_no );
			}
		}
	}
	$out     = array();
	$changed = false;
	foreach ( $tokens as $t ) {
		$len  = strlen( $t );
		$best = $t;
		if ( $len >= 3 && ! isset( $words[ $t ] ) && ! is_numeric( $t ) ) {
			$max   = $len < 4 ? 1 : ( $len < 7 ? 2 : 3 );
			$score = PHP_INT_MAX;
			foreach ( $words as $w => $count ) {
				$w = (string) $w;
				if ( abs( strlen( $w ) - $len ) > $max ) {
					continue;
				}
				$d = levenshtein( $t, $w );
				// Due lettere scambiate sono un solo errore.
				if ( 2 === $d && strlen( $w ) === $len && count_chars( $t, 1 ) === count_chars( $w, 1 ) ) {
					$d = 1;
				}
				// La prima lettera si sbaglia di rado; a parità di distanza vince il nome più presente sul sito.
				$s = $d * 1000 + ( $w[0] === $t[0] ? 0 : 900 ) - min( 800, (int) ( 110 * log( 1 + $count ) ) );
				if ( $d <= $max && $d < $len / 2 && $s < $score ) {
					$score = $s;
					$best  = $w;
				}
			}
		}
		$changed = $changed || $best !== $t;
		$out[]   = $best;
	}
	return $changed ? $out : null;
}

/** Articoli, parole usate davvero ed eventuale correzione. */
function zw_find_posts( $query, $limit ) {
	$tokens = zw_find_tokens( $query );
	$rows   = $tokens ? zw_find_rows( 'p', $tokens, $limit, 'ORDER BY rank_no DESC' ) : array();
	$fixed  = '';
	if ( $tokens && ! $rows && ! zw_find_rows( 't', $tokens, 1 ) ) {
		$try = zw_find_correct( $tokens );
		if ( $try ) {
			$again = zw_find_rows( 'p', $try, $limit, 'ORDER BY rank_no DESC' );
			if ( $again ) {
				$tokens = $try;
				$rows   = $again;
				$fixed  = implode( ' ', $try );
			}
		}
	}
	return array( 'tokens' => $tokens, 'rows' => $rows, 'fixed' => $fixed );
}

/** Pagine da proporre prima degli articoli: wrestler e altri tag, categorie, eventi. */
function zw_find_pages( $tokens, $tags = 4, $events = 2 ) {
	$out = array( 'tags' => array(), 'events' => array() );
	if ( ! $tokens ) {
		return $out;
	}
	$all  = ' ' . implode( ' ', $tokens ) . ' ';
	$rows = array();
	foreach ( array( 'c', 't' ) as $kind ) {
		foreach ( zw_find_rows( $kind, $tokens, 12, 'ORDER BY rank_no DESC' ) as $r ) {
			$name = strstr( $r->hay, '|', true );
			if ( isset( $rows[ $name ] ) ) {
				continue; // Tag con lo stesso nome di una categoria: basta la categoria.
			}
			$rows[ $name ] = array( $kind, (int) $r->obj_id, (int) $r->rank_no * ( $name === $all ? 20 : 1 ) );
		}
	}
	usort( $rows, function ( $a, $b ) {
		return $b[2] - $a[2];
	} );
	foreach ( array_slice( $rows, 0, $tags ) as $r ) {
		if ( $r[2] * 50 < $rows[0][2] ) {
			break; // Doppioni con errori di battitura ("Roman Reings") e tag quasi vuoti.
		}
		$card = zw_find_cards( $r[0], array( $r[1] ) );
		if ( $card ) {
			$out['tags'][] = reset( $card );
		}
	}
	$today = time() - 86400;
	$next  = zw_find_rows( 'e', $tokens, $events, 'AND rank_no >= ' . $today . ' ORDER BY rank_no ASC' );
	$past  = count( $next ) < $events ? zw_find_rows( 'e', $tokens, $events - count( $next ), 'AND rank_no < ' . $today . ' ORDER BY rank_no DESC' ) : array();
	$ids   = array_map( function ( $r ) {
		return (int) $r->obj_id;
	}, array_merge( $next, $past ) );
	$cards = zw_find_cards( 'e', $ids );
	foreach ( $ids as $id ) {
		if ( isset( $cards[ $id ] ) ) {
			$out['events'][] = $cards[ $id ];
		}
	}
	return $out;
}

/** Risposta per la finestra di ricerca. */
function zw_find_quick( $query, $limit = 6 ) {
	$found = zw_find_posts( $query, 40 );
	$top   = array();
	$rest  = array();
	foreach ( $found['rows'] as $r ) { // Fra i quaranta più recenti, prima chi ha le parole nel titolo.
		if ( zw_find_in_title( $r->hay, $found['tokens'] ) ) {
			$top[] = (int) $r->obj_id;
		} else {
			$rest[] = (int) $r->obj_id;
		}
	}
	$ids   = array_slice( array_merge( $top, $rest ), 0, $limit );
	$cards = zw_find_cards( 'p', $ids );
	$posts = array();
	foreach ( $ids as $id ) {
		if ( isset( $cards[ $id ] ) ) {
			$posts[] = $cards[ $id ];
		}
	}
	return array( 'q' => (string) $query, 'words' => $found['tokens'], 'fixed' => $found['fixed'], 'more' => count( $found['rows'] ) > count( $posts ), 'posts' => $posts ) + zw_find_pages( $found['tokens'] );
}

/** Quando il campo è vuoto: nomi più ricorrenti negli articoli degli ultimi giorni e più lette. */
function zw_find_trend() {
	global $wpdb;
	$tags = array();
	$rows = (array) $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
		'SELECT t.obj_id, COUNT(*) n FROM ' . zw_find_table() . " p
		JOIN {$wpdb->term_relationships} r ON r.object_id = p.obj_id
		JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'post_tag'
		JOIN " . zw_find_table() . " t ON t.kind = 't' AND t.obj_id = x.term_id AND t.sec <> 'x'
		WHERE p.kind = 'p' AND p.rank_no > %d GROUP BY t.obj_id HAVING n > 1 ORDER BY n DESC, MAX(p.rank_no) DESC LIMIT 8", // phpcs:ignore WordPress.DB
		time() - 4 * 86400
	) );
	$ids   = array_map( 'intval', array_column( $rows, 'obj_id' ) );
	$cards = zw_find_cards( 't', $ids );
	foreach ( $ids as $id ) {
		if ( isset( $cards[ $id ] ) ) {
			$tags[] = $cards[ $id ];
		}
	}
	$top = array();
	foreach ( array( 0, 1 ) as $ago ) {
		if ( count( $top ) < 4 ) {
			$day = zw_find_day( $ago );
			$top = array_merge( $top, array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->prefix}zw_views WHERE day = %s ORDER BY views DESC LIMIT 6", $day ) ) ) );
		}
	}
	$top   = array_values( array_unique( $top ) );
	$cards = zw_find_cards( 'p', $top );
	$read  = array();
	foreach ( $top as $id ) {
		if ( isset( $cards[ $id ] ) && count( $read ) < 4 ) {
			$read[] = $cards[ $id ];
		}
	}
	return array( 'tags' => $tags, 'read' => $read );
}

/** Giorno del sito (fuso orario delle impostazioni), senza funzioni di data di WordPress. */
function zw_find_day( $ago = 0 ) {
	$zone = (string) get_option( 'timezone_string' );
	try {
		$date = new DateTime( 'now', new DateTimeZone( $zone ? $zone : 'UTC' ) );
	} catch ( Exception $e ) {
		$date = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$zone = '';
	}
	if ( ! $zone ) {
		$date->modify( (int) round( 60 * (float) get_option( 'gmt_offset' ) ) . ' minutes' );
	}
	return $date->modify( '-' . (int) $ago . ' days' )->format( 'Y-m-d' );
}

/** Registra una lettura. Vale solo per gli articoli pubblicati. */
function zw_count_view( $post_id ) {
	global $wpdb;
	if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'post' AND post_status = 'publish'", $post_id ) ) ) {
		return false;
	}
	return (bool) $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}zw_views (post_id, day, views) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1", $post_id, zw_find_day() ) );
}
