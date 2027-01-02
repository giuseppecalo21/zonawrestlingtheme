<?php
/**
 * «La storia fin qui»: scelta delle tappe. Solo regole fisse, nessuna AI e nessun testo nuovo:
 * le tappe sono titoli già pubblicati. Senza funzioni di WordPress, così si prova da riga di comando.
 *
 * Articolo: [ id, date (Y-m-d H:i:s), title, tags: [ id => nome ], skip: bool (categoria da escludere) ].
 */

const ZW_THREAD_DAYS  = 183; // Quanto indietro si guarda.
const ZW_THREAD_GAP   = 75;  // Oltre questi giorni di silenzio la storia è considerata un'altra.
const ZW_THREAD_MIN   = 3;
const ZW_THREAD_MAX   = 5;

/** Minuscole, senza accenti né punteggiatura, con uno spazio prima e dopo. */
function zw_thread_key( $s ) {
	$s = mb_strtolower( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ), 'UTF-8' );
	$s = strtr( $s, array( 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'ø' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c' ) );
	$s = str_replace( array( '’', '‘', "'", '.' ), '', $s );
	return ' ' . trim( preg_replace( '/[^a-z0-9]+/u', ' ', $s ) ) . ' ';
}

/** Il nome compare nel titolo? Vale il nome intero o l'ultima parola (il cognome), se non è ambigua. */
function zw_thread_pos( $name, $title_key ) {
	$key = zw_thread_key( $name );
	$pos = strpos( $title_key, $key );
	if ( false !== $pos ) {
		return $pos;
	}
	$words = explode( ' ', trim( $key ) );
	$last  = end( $words );
	if ( count( $words ) < 2 || strlen( $last ) < 4 || in_array( $last, array( 'junior', 'king', 'page', 'black', 'rose', 'cage', 'team', 'bros', 'boys', 'match', 'women' ), true ) ) {
		return false;
	}
	return strpos( $title_key, ' ' . $last . ' ' );
}

/** Protagonisti: tag il cui nome è nel titolo, esclusi show, federazioni, eventi e cinture. Ordine del titolo. */
function zw_thread_people( $title, $tags ) {
	$generic = '/ (wwe|aew|tna|roh|nxt|njpw|cmll|aaa|nwa|mlw|gcw|stardom|impact|raw|smackdown|dynamite|collision|rampage|evolve|xplosion|fusion|wrestlemania|summerslam|rumble|series|backlash|payback|revolution|forbidden|all in|all out|full gear|dynasty|genesis|worlds|slam|kingdom|night|nights|main event|champion|champions|championship|campione|titolo|title|titles|cup|classic|tournament|torneo|match|gauntlet|chamber|club|network|netflix|espn|tko|ufc|wrestling|puroresu|lucha|podcast|video|youtube|news|risultati|spoiler|rumor|infortunio|contratto|backstage|italia|live|tour|ple|ppv|ratings|hall of fame|\d{4}) /';
	$key     = zw_thread_key( $title );
	$found   = array();
	foreach ( $tags as $id => $name ) {
		if ( preg_match( $generic, zw_thread_key( $name ) ) ) {
			continue;
		}
		$pos = zw_thread_pos( $name, $key );
		if ( false !== $pos && ! in_array( $pos, $found, true ) ) {
			$found[ $id ] = $pos;
		}
	}
	asort( $found );
	return array_slice( array_keys( $found ), 0, 4 );
}

/** Coppie di protagonisti da cercare: prima i due nominati per primi. */
function zw_thread_pairs( $people ) {
	$pairs = array();
	$n     = count( $people );
	for ( $i = 0; $i < $n; $i++ ) {
		for ( $j = $i + 1; $j < $n; $j++ ) {
			$pairs[] = array( $people[ $i ], $people[ $j ] );
		}
	}
	usort( $pairs, function ( $a, $b ) use ( $people ) {
		return array_sum( array_keys( array_intersect( $people, $a ) ) ) <=> array_sum( array_keys( array_intersect( $people, $b ) ) );
	} );
	return array_slice( $pairs, 0, 3 );
}

/** Il titolo racconta un fatto (non una dichiarazione, un video, una quota dei bookmaker)? */
function zw_thread_usable( $title ) {
	$title = html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' );
	// Opinioni e commenti, se sono la notizia (prima della virgola): non fanno andare avanti la storia.
	$lead = preg_split( '/,/u', $title )[0];
	if ( preg_match( '/\b(dice la sua|pensa che|secondo|commenta\w*|critic\w+|elogi\w+|loda|perla|non ci crede|fuorviante|ammette|rivela|spiega|parla (di|del\w*)|ricorda|ritiene|crede che|retroscena|backstage|dietro le quinte|piani|andato storto|non era previst\w+)\b/iu', $lead ) ) {
		return false;
	}
	return ! preg_match( '/[“”"«»]|^\s*(video|foto|risultati|diretta|podcast|zw show|italian uppercut|analisi|voti|preview|sondaggio)\b|\b(quote|bookmaker|scommesse|preview|ascolti|biglietti|podcast|line ?up|rumor|rumors)\b|\?/iu', $title );
}

/** Lutti, malattie, tribunali: qui la cronologia di una rivalità è fuori luogo. */
function zw_thread_grave( $title ) {
	return (bool) preg_match( '/ (mort[eoi]|morta|decess\w*|decedut\w+|scompars[aoi]|lutto|funeral\w*|cordoglio|condoglianze|tragedia famil\w+|tributo|omaggio|in memoria|ricoverat\w+|ospedale|tumore|cancro|malattia|arrest\w+|accusat\w+|accuse|denunci\w+|processo|tribunale|violenz\w+|abus[oi]|molesti\w+|suicid\w+) /u', zw_thread_key( $title ) );
}

/** Parole che fanno pensare a una rivalità o a un titolo in palio. */
function zw_thread_ring( $title ) {
	return (bool) preg_match( '/ (batt\w+|sconf\w+|vinc\w+|vitt\w+|sfid\w+|contro|match|titol\w+|campion\w+|attacc\w+|aggred\w+|aggress\w+|rival\w+|conquist\w+|difend\w+|difes\w+|trad\w+|intervien\w+|chance|vs|scontr\w+|faccia|stende|distrugge|beff\w+|prevale|supera|ko) /u', zw_thread_key( $title ) );
}

/** Il titolo annuncia un cambio di titolo già avvenuto? */
function zw_thread_title_change( $title ) {
	$key = zw_thread_key( $title );
	return preg_match( '/ ((ri)?conquista(no)? (il|lo|i|la|le) (\w+ ){0,4}(titol\w+|championship|cintur\w+)|nuov[aoi] campion\w+|torna(no)? campion\w+|detronizza\w*|perd(e|ono) (il|i) titol\w+) /u', $key )
		&& ! preg_match( '/ (chance|shot|vuole|potrebbe|favorit\w+|sfider\w+|dopo|perche|motivo|festeggia\w*|celebra\w*|primi|prima) /u', $key );
}

/**
 * Tappe della storia fra due protagonisti, dalla più vecchia alla più recente; array vuoto se non c'è una storia.
 *
 * @param array $post  Articolo che si sta leggendo.
 * @param array $pair  Nomi dei due protagonisti.
 * @param array $list  Articoli precedenti con entrambi i tag.
 */
function zw_thread_steps( $post, $pair, $list ) {
	// Anche l'articolo che si legge deve raccontare un fatto; un lutto che riguarda i due spegne il riquadro.
	if ( ! zw_thread_usable( $post['title'] ) ) {
		return array();
	}
	foreach ( array_merge( array( $post ), $list ) as $p ) {
		if ( $p['date'] <= $post['date'] && zw_thread_grave( $p['title'] ) ) {
			return array();
		}
	}
	$days = array();
	foreach ( $list as $p ) {
		$day = substr( $p['date'], 0, 10 );
		if ( $p['id'] === $post['id'] || $p['date'] >= $post['date'] || $day === substr( $post['date'], 0, 10 ) || ! empty( $p['skip'] ) || ! zw_thread_usable( $p['title'] ) ) {
			continue;
		}
		$key = zw_thread_key( $p['title'] );
		$named = ( false !== zw_thread_pos( $pair[0], $key ) ? 1 : 0 ) + ( false !== zw_thread_pos( $pair[1], $key ) ? 1 : 0 );
		// Di regola servono tutti e due i nomi; per un cambio di titolo ne basta uno (l'altro è fra i tag).
		if ( 2 !== $named && ! ( 1 === $named && zw_thread_title_change( $p['title'] ) ) ) {
			continue;
		}
		$p['ring'] = zw_thread_ring( $p['title'] );
		$p['rank'] = ( $p['ring'] ? 1 : 0 ) + ( preg_match( '/ (batt\w+|sconf\w+|conquist\w+|vinc\w+|nuov[aoi] campion\w+) /u', $key ) ? 2 : 0 );
		// Una tappa al giorno: resta quella che racconta l'esito.
		if ( ! isset( $days[ $day ] ) || $p['rank'] > $days[ $day ]['rank'] ) {
			$days[ $day ] = $p;
		}
	}
	krsort( $days );
	$steps = array();
	$prev  = strtotime( substr( $post['date'], 0, 10 ) );
	$first = $prev;
	foreach ( $days as $day => $p ) {
		$t = strtotime( $day );
		if ( $prev - $t > ZW_THREAD_GAP * 86400 || $first - $t > ZW_THREAD_DAYS * 86400 ) {
			break;
		}
		$steps[] = $p;
		$prev    = $t;
	}
	$steps = array_slice( $steps, 0, ZW_THREAD_MAX );
	$ring  = count( array_filter( array_column( $steps, 'ring' ) ) );
	return count( $steps ) >= ZW_THREAD_MIN && $ring * 3 >= count( $steps ) * 2 ? array_reverse( $steps ) : array();
}
