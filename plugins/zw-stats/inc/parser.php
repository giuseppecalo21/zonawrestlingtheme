<?php
/**
 * Lettura delle righe dei report ("X batte Y e mantiene il titolo").
 *
 * PHP puro, senza funzioni di WordPress: si prova da riga di comando (tests/).
 * Regola di fondo: quello che non si capisce con certezza non si indovina, si segnala.
 */

defined( 'ABSPATH' ) || defined( 'ZW_STATS_TEST' ) || exit;

/** Testo pulito: niente tag, entità, spazi doppi. */
function zw_stats_clean( $html ) {
	$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}\x{200B}]+/u', ' ', $text ) );
}

/** Nome da mostrare: senza soprannomi tra virgolette ("Speedball" Mike Bailey -> Mike Bailey). */
function zw_stats_name( $name ) {
	$bare = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/[“”"][^“”"]*[“”"]/u', ' ', $name ) ) );
	return '' !== $bare ? $bare : trim( $name, " “”\"" );
}

/** Chiave di confronto: minuscole, senza accenti e punteggiatura, senza "The" iniziale. */
function zw_stats_key( $name ) {
	$key = mb_strtolower( zw_stats_name( $name ), 'UTF-8' );
	$key = strtr( $key, array(
		'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
		'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ō' => 'o',
		'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ý' => 'y',
	) );
	$key = preg_replace( "/[.'’‘`]/u", '', $key );
	$key = trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $key ) );
	return preg_replace( '/^the /', '', $key );
}

/** Varianti dello stesso nome: chiave trovata nei report -> chiave giusta. */
function zw_stats_default_aliases() {
	return array(
		'kofi'         => 'kofi kingston',
		'stacks'       => 'channing lorenzo',
		'stacks lorenzo' => 'channing lorenzo',
		'adam page'    => 'hangman adam page',
		'beast mortons' => 'beast mortos',
		'hangman page' => 'hangman adam page',
		'speedball mike bailey' => 'mike bailey',
	);
}

/** Tag team fissi, usati quando il report scrive solo il nome della coppia. Composizioni prese dai report di ZW. */
function zw_stats_default_teams() {
	return array(
		'young bucks'             => array( 'Matt Jackson', 'Nick Jackson' ),
		'ftr'                     => array( 'Dax Harwood', 'Cash Wheeler' ),
		'motor city machine guns' => array( 'Alex Shelley', 'Chris Sabin' ),
		'usos'                    => array( 'Jimmy Uso', 'Jey Uso' ),
		'war raiders'             => array( 'Erik', 'Ivar' ),
		'street profits'          => array( 'Montez Ford', 'Angelo Dawkins' ),
		'hank and tank'           => array( 'Hank Walker', 'Tank Ledger' ),
		'creed brothers'          => array( 'Julius Creed', 'Brutus Creed' ),
		'kasper brothers'         => array( 'Jacob Kasper', 'Drew Kasper' ),
		'los americanos'          => array( 'Rayo Americano', 'Bravo Americano' ),
		'cage and cope'           => array( 'Christian Cage', 'Adam Copeland' ),
		'fraxiom'                 => array( 'Nathan Frazer', 'Axiom' ),
	);
}

/** Stessa stringa con il contenuto delle parentesi coperto (stessa lunghezza in byte). */
function zw_stats_mask( $s ) {
	$depth = 0;
	$out   = '';
	for ( $i = 0, $n = strlen( $s ); $i < $n; $i++ ) {
		if ( '(' === $s[ $i ] ) {
			$depth++;
		}
		$out .= $depth ? '_' : $s[ $i ];
		if ( ')' === $s[ $i ] && $depth ) {
			$depth--;
		}
	}
	return $out;
}

/** Taglia la stringa al primo punto (fuori dalle parentesi) che corrisponde a uno degli schemi. */
function zw_stats_cut( $s, $patterns ) {
	$mask = zw_stats_mask( $s );
	$at   = strlen( $s );
	foreach ( $patterns as $p ) {
		if ( preg_match( $p, $mask, $m, PREG_OFFSET_CAPTURE ) ) {
			$at = min( $at, $m[0][1] );
		}
	}
	return trim( substr( $s, 0, $at ), ' ,;' );
}

/** Divide un elenco di nomi ("A, B e C (D)") fuori dalle parentesi. */
function zw_stats_split( $s ) {
	$mask  = zw_stats_mask( $s );
	$parts = array();
	$from  = 0;
	preg_match_all( '/\s*,\s+(?:e|ed)\s+|\s*,\s*|\s+(?:e|ed|&|and)\s+/u', $mask, $m, PREG_OFFSET_CAPTURE );
	foreach ( $m[0] as $hit ) {
		$parts[] = trim( substr( $s, $from, $hit[1] - $from ) );
		$from    = $hit[1] + strlen( $hit[0] );
	}
	$parts[] = trim( substr( $s, $from ) );
	return array_values( array_filter( $parts, 'strlen' ) );
}

/**
 * Un lato del match -> [ people => [chiave => nome], champ, unknown => [..], teams => [chiave => [nome, membri]] ].
 *
 * @param string $s   Testo del lato.
 * @param array  $ctx [ aliases, teams (coppie fisse), factions (chiavi dei gruppi già visti) ].
 */
function zw_stats_side( $s, $ctx ) {
	$out = array( 'people' => array(), 'champ' => false, 'unknown' => array(), 'teams' => array() );
	// Chi accompagna non combatte, anche se è un gruppo con i nomi tra parentesi: «(accompagnata dalle Fatal Influence (X e Y))».
	$s   = preg_replace( '/\s*\((?:accompagnat[oaie]\b|con\s|w\/)(?:[^()]|\([^()]*\))*\)/u', '', $s );
	$s   = zw_stats_cut( $s, array( '/,?\s*accompagnat[oaie]\b/u', '/,\s*con\s/u' ) );
	$s   = preg_replace( '/\b(Hank|Boom|Cage) (?:&|e|and) (Tank|Doom|Cope)\b/u', '$1-and-$2', $s );

	$add = function ( $name ) use ( &$out, $ctx ) {
		$name = zw_stats_name( $name );
		$key  = zw_stats_key( $name );
		$key  = isset( $ctx['aliases'][ $key ] ) ? $ctx['aliases'][ $key ] : $key;
		// In un nome le minuscole sono solo particelle ("El Hijo de Dr. Wagner Jr."): altro testo vuol dire che la riga è stata tagliata male.
		if ( preg_match( '/(?<![\p{L}-])(?!(?:de|del|della|di|da|la|las|los|el|y|van|von|der|dos|du|of|the|and)(?!\p{L}))\p{Ll}[\p{L}]*/u', preg_replace( "/['’]\p{L}+/u", '', $name ) ) ) {
			$out['unknown'][] = $name;
		} elseif ( '' !== $key ) {
			$out['people'][ $key ] = $name;
		}
	};

	foreach ( zw_stats_split( $s ) as $token ) {
		if ( ! preg_match( '/^([^(]*)((?:\([^()]*\)\s*)*)$/u', $token, $m ) ) {
			$out['unknown'][] = $token;
			continue;
		}
		$name   = trim( preg_replace( '/^(?:(?:i|le|il|la)\s+)?campion(?:e|i|essa|esse)\s+/u', '', $m[1] ) );
		$group  = '';
		$single = false;
		preg_match_all( '/\(([^()]*)\)/u', $m[2], $groups );
		foreach ( $groups[1] as $g ) {
			$g = trim( preg_replace( '/,?\s*\b(?:con|w\/|accompagnat[oaie] da|insieme a)\b.*$/u', '', $g ) );
			if ( 'c' === mb_strtolower( $g ) ) {
				$out['champ'] = true;
			} elseif ( '' === $g || preg_match( '/^[\d:.,\s]+(?:punt[oi])?$/u', $g ) || preg_match( '/^w\//', $g ) ) {
				continue;
			} elseif ( count( zw_stats_split( $g ) ) > 1 ) {
				$group = $g;
			} else {
				$single = true; // Nome della stable dopo i componenti: "Davis e Doyle (Don Callis Family)".
			}
		}

		// "due jobber", "altri sei lottatori": persone senza nome, non riguardano nessuno in particolare.
		if ( ! $group && preg_match( '/\b(jobber|lottator|lottatric|wrestler|squadra)/iu', $name ) ) {
			continue;
		}
		$article = preg_match( "/^(?:i|gli|il|la|le|lo|un|una)\s+|^[lL]['’]\s*/u", $name );
		$plural  = preg_match( '/^(?:I|Gli|Il|Le)\s+/u', $name );
		$bare    = preg_replace( "/^(?:i|gli|il|le|lo|un|una)\s+|^la\s+|^[lL]['’]\s*/u", '', $name );
		$bare    = $plural ? preg_replace( '/^(?:I|Gli|Il|Le)\s+/u', '', $bare ) : $bare;
		$key     = zw_stats_key( $bare );
		$key     = $group ? preg_replace( '/^la /', '', $key ) : $key;
		$fixed   = isset( $ctx['teams'][ $key ] ) ? $ctx['teams'][ $key ] : null;

		if ( $group ) {
			$inner = zw_stats_side( $group, $ctx );
			if ( $fixed && count( $fixed ) === count( $inner['people'] ) ) {
				array_map( $add, $fixed ); // "Matt e Nick Jackson" -> nomi completi.
				$inner['people'] = array();
			} else {
				$out['teams'][ $key ] = array( 'name' => $bare, 'members' => $inner['people'] );
			}
			$out['people'] += $inner['people'];
			$out['unknown'] = array_merge( $out['unknown'], $inner['unknown'] );
			$out['teams']  += $inner['teams'];
			$out['champ']   = $out['champ'] || $inner['champ'];
		} elseif ( $fixed ) {
			array_map( $add, $fixed );
		} elseif ( isset( $ctx['aliases'][ $key ] ) ) {
			$add( $bare );
		} elseif ( $article || $plural || isset( $ctx['factions'][ $key ] ) || preg_match( '/^\p{Ll}/u', $name ) || mb_strlen( $name ) > 45 ) {
			$out['unknown'][] = $bare; // Gruppo senza componenti, o testo che non è un nome.
		} else {
			$add( $name );
		}
	}
	return $out;
}

/**
 * Una riga di report.
 *
 * status: ok (match), battle (battle royal: si sa solo chi ha vinto), card (match annunciato, senza esito),
 *         void (match mai iniziato), review (non capita), empty.
 */
function zw_stats_parse_line( $raw, $ctx ) {
	$ctx += array( 'aliases' => zw_stats_default_aliases(), 'teams' => zw_stats_default_teams(), 'factions' => array() );
	$r    = array( 'raw' => $raw, 'status' => 'review', 'why' => '', 'label' => '', 'outcome' => '', 'how' => '', 'sides' => array(), 'unknown' => array(), 'teams' => array() );
	$s    = zw_stats_clean( $raw );
	if ( '' === $s ) {
		$r['status'] = 'empty';
		return $r;
	}
	if ( preg_match( '/\bmai (?:iniziat|cominciat|disputat)|non si è (?:disputat|svolt)/iu', $s ) ) {
		$r['status'] = 'void';
		return $r;
	}
	$s    = preg_replace( '/(?<=\p{L}),s?\s+(?=\p{L})/u', ', ', $s ); // Refuso "Kevin Owens,s Trick Williams".
	$open = substr_count( $s, '(' ) - substr_count( $s, ')' );
	$s   .= $open > 0 ? str_repeat( ')', $open ) : '';
	// Solo la prima frase (i punti di "Jr.", "Dr." o "E.K." non chiudono una frase).
	if ( preg_match( '/(?<!\bJr|\bDr|\bMr|\bSt|\bvs|\b\p{Lu})\.\s+(?=\p{Lu})/u', zw_stats_mask( $s ), $dot, PREG_OFFSET_CAPTURE ) ) {
		$s = substr( $s, 0, $dot[0][1] );
	}
	if ( preg_match( '/,\s+eliminat[oa] da\s/u', $s ) ) {
		$r['status'] = 'empty'; // Ordine di eliminazione di una Rumble.
		return $r;
	}
	$s    = preg_replace( '/^(.*?)\s+incassa(?:no)? (?:il |la valigetta del )?Money in the Bank,?\s*(?:e )?batte\b/u', '$1 batte', $s );

	$label = function ( $text ) use ( &$r ) {
		$mask = zw_stats_mask( $text );
		if ( preg_match_all( '/:\s+|\s+[—–]\s+/u', $mask, $m, PREG_OFFSET_CAPTURE ) ) {
			$last       = end( $m[0] );
			$r['label'] = trim( substr( $text, 0, $last[1] ) );
			return trim( substr( $text, $last[1] + strlen( $last[0] ) ) );
		}
		return $text;
	};
	$finish = function ( $sides ) use ( &$r ) {
		$seen = array();
		foreach ( $sides as $side ) {
			$r['unknown'] = array_merge( $r['unknown'], $side['unknown'] );
			$r['teams']  += $side['teams'];
			foreach ( $side['people'] as $k => $n ) {
				if ( isset( $seen[ $k ] ) ) {
					$r['why'] = 'Lo stesso nome compare su entrambi i lati: ' . $n;
					return $r;
				}
				$seen[ $k ] = 1;
			}
			if ( ! $side['people'] && ! $side['unknown'] && 'win' !== $r['outcome'] ) {
				$r['why'] = 'Partecipanti non riconosciuti';
				return $r;
			}
		}
		if ( ! $seen ) {
			$r['why'] = 'Partecipanti non riconosciuti';
			return $r;
		}
		$r['sides']  = $sides;
		$r['status'] = 'ok';
		return $r;
	};

	$mask = zw_stats_mask( $s );
	$verb = '/\s+(?:batte|battono|sconfigge|sconfiggono|supera|superano|ha battuto|hanno battuto|ha sconfitto|hanno sconfitto|(?:ha|hanno) la meglio (?:su|sul|sui|sugli|sulla|sulle)|si impon(?:e|gono) (?:su|sul|sui|sugli|sulla|sulle))\s+/u';
	// "X perde contro Y": stessa riga, a lati invertiti.
	if ( preg_match( '/^(.*?)\s+(?:perde|perdono)\s+contro\s+(.+)$/u', $mask, $lost, PREG_OFFSET_CAPTURE ) && ! preg_match( $verb, $mask ) ) {
		$first = $label( substr( $s, 0, $lost[1][1] + strlen( $lost[1][0] ) ) );
		$then  = substr( $s, $lost[2][1] );
		if ( ! preg_match( '/,|\s(?:per|in|dopo|nel)\s/u', zw_stats_mask( $then ) ) ) { // Con altro testo in coda non si rischia.
			$s    = ( $r['label'] ? $r['label'] . ': ' : '' ) . $then . ' batte ' . $first;
			$mask = zw_stats_mask( $s );
		}
	}
	if ( preg_match_all( $verb, $mask, $m, PREG_OFFSET_CAPTURE ) ) {
		if ( count( $m[0] ) > 1 ) {
			$r['why'] = 'Più di un esito nella stessa riga';
			return $r;
		}
		$at = $m[0][0][1];
		$a  = $label( substr( $s, 0, $at ) );
		$b  = substr( $s, $at + strlen( $m[0][0][0] ) );
		if ( preg_match( '/\b(?:per|via|tramite)\s+(squalifica|DQ|sottomissione|(?:doppio )?count-?\s?out|interruzione|KO|conteggio|abbandono|forfait)\b/iu', zw_stats_mask( $b ), $how ) ) {
			$r['how'] = str_replace( array( 'dq', 'ko' ), array( 'squalifica', 'KO' ), mb_strtolower( $how[1] ) );
		}
		$full = $b;
		$b    = zw_stats_cut( $b, array(
			'/,?\s+e\s+(?:mantien|manteng|conquist|divent|vinc|resta|si prend|riconquist)/u',
			'/,?\s+(?:per|via|tramite)\s+(?:squalifica|DQ\b|sottomissione|(?:doppio )?count|interruzione|schienamento|KO|conteggio|abbandono|forfait|decisione|il titolo)/iu',
			'/,\s+(?:(?!\s(?:e|ed)\s)[^,])+\s+(?:mantien|manteng|unic[oa] sopravvissut)/u',
			'/,\s+(?:vinc|conquist|mantien|manteng|elimin|poi)/u',
			'/\s+nel main event/u', '/\s+\d+\s?-\s?\d+/u', '/\s+(?:in|dopo)\s+(?:\d|un)/u', '/\s+[—–-]\s+/u', '/,?\s+e\s+(?:lo|la|li|le|si|ne)\s+\p{Ll}/u',
		) );
		$r['outcome'] = 'win';
		$sides        = array( zw_stats_side( $a, $ctx ), zw_stats_side( $b, $ctx ) );

		// Rete di sicurezza: nella parte tagliata non deve restare il nome di qualcuno che non è fra i partecipanti.
		$known = ' ' . zw_stats_key( $r['label'] . ' ' . implode( ' ', array_merge( $sides[0]['people'], $sides[1]['people'] ) ) ) . ' ';
		$tail  = preg_replace( '/\([^()]*\)|\baccompagnat[oaie] da\b.*?(?=,|\se\s(?:mant|conq)|$)/u', ' ', substr( $full, strlen( $b ) ) );
		preg_match_all( '/(?<!\p{L})\p{Lu}[\p{L}’\'-]+/u', $tail, $caps );
		foreach ( $caps[0] as $word ) {
			if ( false === strpos( $known, ' ' . zw_stats_key( $word ) . ' ' ) && ! preg_match( '/^(?:Cup|Dusty|Crown|Jewel|Championship|Title|Money|Bank|WWE|AEW|NXT|KO|DQ|Match|League|Fatal|Way|Triple|Threat|Singles|Steel|Cage|Ladder|Tables?|Chairs|Street|Fight|Deathmatch|No|Disqualification|Holds|Barred|Last|Man|Woman|Standing|Submission|Falls|Count|Anywhere|Tag|Team)$/u', $word ) ) {
				$r['why'] = 'Possibile nome non letto: ' . $word;
				return $r;
			}
		}
		return $finish( $sides );
	}

	// Senza vincitore: no contest, pareggio.
	$end = '/(?::\s*|\s+)(?:(?:il match\s+)?(?:finisc\w+|termina\w*|si chiude)\s+)?(?:in\s+)?(no[\s-]contest|pareggi\w*|doppi[oa] (?:count|squalifica)|(?:per )?(?:limite di tempo|time[\s-]limit))\b/iu';
	if ( preg_match( $end, $mask, $m, PREG_OFFSET_CAPTURE ) ) {
		$r['outcome'] = preg_match( '/no[\s-]contest/iu', $m[0][0] ) ? 'nc' : 'draw';
		$body         = $label( substr( $s, 0, $m[0][1] ) );
		$bits         = preg_split( '/\s+(?:contro|vs\.?)\s+/iu', $body );
		$sides        = array();
		foreach ( $bits as $bit ) {
			$sides[] = zw_stats_side( $bit, $ctx );
		}
		return $finish( $sides );
	}

	// Battle royal e Rumble: il report dice solo chi ha vinto.
	if ( preg_match( '/battle royal|rumble|gauntlet/iu', $s ) && preg_match( '/\bvince\b/u', $mask ) ) {
		$r['status'] = 'battle';
		$r['label']  = $s;
		return $r;
	}
	if ( preg_match( '/interrott|intervent/iu', $s ) ) {
		$r['why'] = 'Match interrotto: il report non dice se è finito per squalifica o senza vincitore';
		return $r;
	}
	if ( preg_match( '/\s(?:contro|vs\.?)\s/iu', $mask ) ) {
		$r['status'] = 'card';
		$r['why']    = 'Match senza esito';
		return $r;
	}
	$r['why'] = 'Riga non riconosciuta';
	return $r;
}

/** Le liste puntate di un report: [ [righe], [righe] ]. */
function zw_stats_lists( $html ) {
	$lists = array();
	if ( ! preg_match_all( '#<(ul|ol)\b[^>]*>(.*?)</\1>#is', $html, $m ) ) {
		return $lists;
	}
	foreach ( $m[2] as $list ) {
		preg_match_all( '#<li\b[^>]*>(.*?)</li>#is', $list, $li );
		$rows = array_values( array_filter( array_map( 'zw_stats_clean', $li[1] ), 'strlen' ) );
		if ( $rows ) {
			$lists[] = $rows;
		}
	}
	return $lists;
}

/**
 * Tutte le righe utili di un report. Le liste di soli match annunciati (la card del prossimo show) si saltano.
 *
 * @param array $fixes Correzioni fatte a mano: md5(riga) => riga corretta ('' = ignora).
 */
function zw_stats_parse_report( $html, $ctx, $fixes = array() ) {
	$out = array();
	foreach ( zw_stats_lists( $html ) as $rows ) {
		$parsed = array();
		$real   = 0;
		foreach ( $rows as $row ) {
			$id   = md5( $row );
			$text = isset( $fixes[ $id ] ) ? $fixes[ $id ] : $row;
			$p    = '' === $text ? array( 'status' => 'void' ) + zw_stats_parse_line( '', $ctx ) : zw_stats_parse_line( $text, $ctx );
			$p['raw'] = $row;
			$p['id']  = $id;
			$real    += in_array( $p['status'], array( 'ok', 'battle' ), true ) ? 1 : 0;
			$parsed[] = $p;
		}
		if ( ! $real ) {
			continue;
		}
		foreach ( $parsed as $p ) {
			if ( 'card' === $p['status'] ) {
				$p['status'] = 'review';
			}
			$out[] = $p;
		}
	}
	return $out;
}

/**
 * Di che show parla il titolo: [ fed, show, type (tv|ple), date (Y-m-d o '') ] oppure null se non ci interessa.
 * Restano fuori live event, Evolve, Main Event e tutto ciò che non è WWE o AEW.
 */
function zw_stats_show( $title ) {
	$t = zw_stats_clean( $title );
	if ( ! preg_match( '/^RISULTATI\b/iu', $t ) || ! preg_match( '/\b(WWE|AEW)\b/u', $t, $fed ) ) {
		return null;
	}
	if ( preg_match( '/live event|live tour|holiday live|road to|house show|european tour|supershow|\bevolve\b|WWE Main Event|\bLFG\b|WWE ID|\bROH\b/iu', $t ) ) {
		return null;
	}
	$date = '';
	if ( preg_match( '/(\d{1,2})[.\/](\d{1,2})[.\/](\d{4})/', $t, $d ) && checkdate( (int) $d[2], (int) $d[1], (int) $d[3] ) ) {
		$date = sprintf( '%04d-%02d-%02d', $d[3], $d[2], $d[1] );
	}
	$show = array( 'fed' => $fed[1], 'show' => '', 'type' => 'tv', 'date' => $date, 'taped' => (bool) preg_match( '/spoiler|registrazion/iu', $t ) );
	foreach ( array( 'SmackDown' => '/SmackDown/i', 'Dynamite' => '/Dynamite/i', 'Collision' => '/Collision/i', 'Raw' => '/\bRaw\b/i' ) as $name => $re ) {
		if ( preg_match( $re, $t ) ) {
			$show['show'] = $name;
			return $show;
		}
	}
	if ( $date && preg_match( '/\bNXT\s+\d/', $t ) ) {
		$show['show'] = 'NXT';
		return $show;
	}
	// Speciali televisivi: contano come match TV, non come premium live event (scelta di Giuseppe).
	$show['type']    = preg_match( '/worlds collide|john cena classic|saturday night\W?s main event|\bSNME\b/iu', $t ) ? 'tv' : 'ple';
	$show['special'] = true;
	$show['show']    = trim( preg_replace( array( '/^RISULTATI\s*:?\s*(?:(?:WWE|AEW)\s+)?/iu', '/\s*(?:del\s+)?\d{1,2}[.\/]\d{1,2}[.\/]\d{4}/u' ), '', $t ) );
	return $show;
}

/** Parole che distinguono un evento: senza federazione, anno e parole generiche. */
function zw_stats_event_words( $name ) {
	$words = explode( ' ', zw_stats_key( preg_replace( '/\bSNME\b/iu', 'Saturday Night’s Main Event', $name ) ) );
	return array_values( array_unique( array_filter( $words, function ( $w ) {
		return mb_strlen( $w ) > 1 && ! preg_match( '/^(?:\d{4}|risultati|wwe|aew|nxt|the|in|at|of|a|di|il|la|night|notte|part|parte)$/', $w );
	} ) ) );
}

/** Stesso evento? Almeno metà delle parole del nome più corto devono coincidere ("Survivor Series" = "Survivor Series WarGames"). */
function zw_stats_same_event( $a, $b ) {
	$x = zw_stats_event_words( $a );
	$y = zw_stats_event_words( $b );
	$n = min( count( $x ), count( $y ) );
	return $n > 0 && count( array_intersect( $x, $y ) ) * 2 > $n - ( 2 === $n ? 0 : 1 );
}

/** Data scritta per esteso nell'introduzione ("23 dicembre 2026"), se vicina alla pubblicazione. */
function zw_stats_intro_date( $html, $published ) {
	$months = array( 'gennaio' => 1, 'febbraio' => 2, 'marzo' => 3, 'aprile' => 4, 'maggio' => 5, 'giugno' => 6, 'luglio' => 7, 'agosto' => 8, 'settembre' => 9, 'ottobre' => 10, 'novembre' => 11, 'dicembre' => 12 );
	$text   = mb_substr( zw_stats_clean( $html ), 0, 700 );
	$pub    = strtotime( substr( $published, 0, 10 ) );
	if ( preg_match_all( '/\b(\d{1,2})[°º]?\s+(' . implode( '|', array_keys( $months ) ) . ')\b(?:\s+(\d{4}))?/iu', $text, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $hit ) {
			$year = ! empty( $hit[3] ) ? (int) $hit[3] : (int) substr( $published, 0, 4 );
			$ts   = strtotime( sprintf( '%04d-%02d-%02d', $year, $months[ mb_strtolower( $hit[2] ) ], $hit[1] ) );
			if ( $ts && $ts <= $pub && $pub - $ts <= 3 * 86400 ) {
				return gmdate( 'Y-m-d', $ts );
			}
		}
	}
	return '';
}

/**
 * Nomi che potrebbero essere la stessa persona scritta in due modi ("Will Ospreay" / "Will Ospraey", "Stratton" / "Tiffany Stratton").
 *
 * @param array $count    [ chiave => numero di match ].
 * @param array $together [ "a~b" => 1 ] coppie viste nello stesso match: sono per forza persone diverse.
 * @return array [ [ chiave rara, chiave frequente ], ... ]
 */
function zw_stats_similar( $count, $together ) {
	$out  = array();
	$keys = array_map( 'strval', array_keys( $count ) );
	foreach ( $keys as $a ) {
		if ( $count[ $a ] > 2 ) {
			continue; // Un errore di battitura capita una volta o due.
		}
		foreach ( $keys as $b ) {
			if ( $a === $b || $count[ $b ] < $count[ $a ] || ( $count[ $b ] === $count[ $a ] && $a > $b ) || isset( $together[ "$a~$b" ] ) || isset( $together[ "$b~$a" ] ) ) {
				continue;
			}
			$min   = min( strlen( $a ), strlen( $b ) );
			$typo  = $min >= 5 && abs( strlen( $a ) - strlen( $b ) ) <= 2 && levenshtein( $a, $b ) <= ( $min >= 9 ? 2 : 1 );
			$short = $min >= 4 && false === strpos( $a, ' ' ) && false !== strpos( " $b ", " $a " );
			if ( $typo || $short ) {
				$out[] = array( $a, $b );
			}
		}
	}
	return $out;
}
