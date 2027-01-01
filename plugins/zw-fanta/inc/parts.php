<?php
/**
 * Il guardaroba: tutti i pezzi con cui si compone un personaggio, e il disegno di ciascuno.
 * Per aggiungere un pezzo basta una voce nel catalogo e, se serve, il suo disegno qui sotto.
 */

defined( 'ABSPATH' ) || defined( 'ZW_FANTA_TEST' ) || exit;

function zwf_skins() {
	return array(
		'molto_chiara' => '#f8d8c0', 'chiara' => '#f0c098', 'rosata' => '#f0b090', 'abbronzata' => '#d89860', 'olivastra' => '#c88850',
		'ambrata'      => '#b07040', 'bruna' => '#8a5230', 'scura' => '#6a3c24', 'molto_scura' => '#4c2a1c',
	);
}

/**
 * Capelli. up/wide = volume oltre la testa; line = attaccatura [[d,y]…]; side = fin dove scendono le basette;
 * back = [larghezza, fondo, onda] dietro la testa; lock = ciocche davanti alle spalle [d0,d1,fondo].
 */
function zwf_hair_styles() {
	$low  = array( array( 0, 12 ), array( 9, 12 ), array( 13, 15 ), array( 16, 18 ) );
	$high = array( array( 0, 10 ), array( 8, 10 ), array( 12, 13 ), array( 16, 17 ) );
	return array(
		'rasato'        => array( 'nota' => 'testa rasata, resta solo un’ombra di capelli', 'shade' => true ),
		'calvo'         => array( 'nota' => 'nessun capello' ),
		'cortissimo'    => array( 'nota' => 'taglio militare', 'up' => 1, 'wide' => 0, 'line' => $high, 'side' => 18 ),
		'corto'         => array( 'nota' => 'corto classico', 'up' => 3, 'wide' => 1, 'line' => $low, 'side' => 19 ),
		'sfumato'       => array( 'nota' => 'corto sopra, lati rasati', 'up' => 3, 'wide' => -3, 'line' => $low, 'side' => 0, 'fade' => true ),
		'ciuffo'        => array( 'nota' => 'ciuffo alto pettinato di lato (Cody Rhodes)', 'up' => 5, 'wide' => 0, 'line' => $high, 'side' => 17, 'sweep' => true ),
		'indietro'      => array( 'nota' => 'pettinati all’indietro, lucidi', 'up' => 3, 'wide' => 0, 'line' => $high, 'side' => 19, 'slick' => true ),
		'spettinato'    => array( 'nota' => 'corto con punte', 'up' => 3, 'wide' => 2, 'line' => $low, 'side' => 20, 'spikes' => true ),
		'medio'         => array( 'nota' => 'fino alla mascella', 'up' => 3, 'wide' => 2, 'line' => $low, 'side' => 27, 'back' => array( 17, 31, 1 ) ),
		'caschetto'     => array( 'nota' => 'caschetto pari', 'up' => 3, 'wide' => 2, 'line' => $low, 'side' => 30, 'back' => array( 18, 32, 0 ) ),
		'lungo_liscio'  => array( 'nota' => 'lungo liscio sulle spalle', 'up' => 3, 'wide' => 2, 'line' => $low, 'side' => 26, 'back' => array( 18, 45, 0 ), 'lock' => array( 12, 17, 43 ) ),
		'lungo_mosso'   => array( 'nota' => 'lungo mosso o riccio sulle spalle', 'up' => 4, 'wide' => 3, 'line' => $low, 'side' => 26, 'back' => array( 19, 45, 2 ), 'lock' => array( 12, 18, 42 ) ),
		'lungo_dietro'  => array( 'nota' => 'lungo, tirato dietro le spalle', 'up' => 2, 'wide' => 1, 'line' => $high, 'side' => 20, 'back' => array( 17, 42, 1 ) ),
		'bagnato'       => array( 'nota' => 'lungo e bagnato, ciocche sul viso', 'up' => 1, 'wide' => 1, 'line' => $high, 'side' => 27, 'back' => array( 17, 43, 1 ), 'lock' => array( 12, 15, 40 ), 'slick' => true ),
		'chignon'       => array( 'nota' => 'raccolto in una crocchia sulla nuca/in alto', 'up' => 1, 'wide' => 0, 'line' => $high, 'side' => 18, 'slick' => true, 'bun' => true ),
		'coda_alta'     => array( 'nota' => 'coda di cavallo alta', 'up' => 1, 'wide' => 0, 'line' => $high, 'side' => 18, 'slick' => true, 'tail' => 'alta' ),
		'coda_bassa'    => array( 'nota' => 'coda bassa su una spalla', 'up' => 2, 'wide' => 0, 'line' => $high, 'side' => 20, 'slick' => true, 'tail' => 'bassa' ),
		'codini'        => array( 'nota' => 'due codini laterali', 'up' => 2, 'wide' => 0, 'line' => $low, 'side' => 18, 'pigtails' => true ),
		'trecce'        => array( 'nota' => 'due trecce davanti', 'up' => 2, 'wide' => 0, 'line' => $high, 'side' => 20, 'braids' => true ),
		'treccine'      => array( 'nota' => 'treccine o dreadlock lunghi', 'up' => 2, 'wide' => 2, 'line' => $high, 'side' => 25, 'back' => array( 18, 42, 0 ), 'lock' => array( 12, 17, 41 ), 'ropes' => true ),
		'treccine_su'   => array( 'nota' => 'dreadlock corti legati in alto', 'up' => 1, 'wide' => 0, 'line' => $high, 'side' => 17, 'ropes' => true, 'top' => true ),
		'cornrows'      => array( 'nota' => 'treccine aderenti alla testa', 'up' => 1, 'wide' => 0, 'line' => $high, 'side' => 18, 'rows' => true ),
		'afro'          => array( 'nota' => 'afro', 'up' => 6, 'wide' => 4, 'line' => $low, 'side' => 20, 'curly' => true ),
		'ricci'         => array( 'nota' => 'ricci corti in alto, lati rasati', 'up' => 5, 'wide' => -1, 'line' => $low, 'side' => 0, 'curly' => true, 'fade' => true ),
		'cresta'        => array( 'nota' => 'cresta', 'mohawk' => 7 ),
		'cresta_bassa'  => array( 'nota' => 'cresta larga e bassa, lati rasati', 'mohawk' => 4 ),
		'rasatura'      => array( 'nota' => 'lungo da un lato, rasato dall’altro (Rhea Ripley)', 'up' => 3, 'wide' => 1, 'line' => $low, 'side' => 28, 'back' => array( 15, 33, 1 ), 'onesided' => true ),
		'frangia'       => array( 'nota' => 'lungo con frangia', 'up' => 3, 'wide' => 2, 'line' => array( array( 0, 15 ), array( 12, 15 ), array( 16, 18 ) ), 'side' => 27, 'back' => array( 18, 45, 0 ), 'lock' => array( 12, 17, 43 ) ),
	);
}

/** Catalogo completo: lo legge chi crea le schede (anche via MCP). */
function zwf_catalog() {
	$notes = array();
	foreach ( zwf_hair_styles() as $k => $s ) {
		$notes[ $k ] = $s['nota'];
	}
	return array(
		'corpo'    => array( 'snello' => 'atleta leggero', 'normale' => '', 'muscoloso' => '', 'robusto' => 'grosso, pancia', 'gigante' => 'enorme', 'donna' => '', 'donna_forte' => 'spalle larghe' ),
		'altezza'  => 'numero da -2 (basso) a 2 (altissimo)',
		'pelle'    => zwf_skins(),
		'testa'    => array( 'tonda' => '', 'squadrata' => 'mascella larga', 'ovale' => 'viso stretto' ),
		'capelli'  => array( 'stile' => $notes, 'colore' => '#rrggbb', 'colore2' => 'punte o metà destra (facoltativo)', 'dove2' => array( 'punte' => '', 'meta' => 'lato destro dell’immagine', 'ciuffo' => 'solo davanti', 'radici' => '' ) ),
		'barba'    => array( 'stile' => array( 'ombra' => 'barba di due giorni', 'corta' => 'piena e corta', 'piena' => 'piena', 'lunga' => 'lunga sul petto', 'pizzetto' => '', 'baffi' => '', 'manubrio' => 'baffi che scendono ai lati', 'mosca' => 'solo sotto il labbro', 'basette' => '' ), 'colore' => '#rrggbb' ),
		'occhi'    => array( 'sopracciglia' => array( 'normali' => '', 'arrabbiate' => '', 'folte' => '', 'sottili' => '', 'alzata' => 'una alzata', 'nessuna' => '' ), 'trucco' => '#rrggbb ombretto (facoltativo)', 'ciglia' => 'true/false', 'bianchi' => 'true = occhi senza pupille, da maschera' ),
		'bocca'    => array( 'nessuna' => '', 'seria' => '', 'sorriso' => '', 'ghigno' => '', 'urlo' => '', 'rossetto' => '', 'lingua' => '' ),
		'rossetto' => '#rrggbb (facoltativo)',
		'maschera' => array( 'tipo' => array( 'intera' => 'bocca scoperta', 'chiusa' => 'copre anche la bocca', 'mezza' => 'solo intorno agli occhi' ), 'colore' => '#rrggbb', 'colore2' => '#rrggbb', 'colore3' => 'contorno occhi', 'disegno' => array( 'liscia' => '', 'fiamme' => '', 'croce' => '', 'ali' => '', 'teschio' => '', 'strisce' => '', 'stella' => '', 'ragnatela' => '', 'denti' => 'bocca disegnata' ), 'corna' => 'true/false', 'frange' => 'true/false: nastri dietro la testa' ),
		'pittura'  => array( 'tipo' => array( 'occhi' => 'fascia nera sugli occhi', 'lacrime' => 'righe sotto gli occhi', 'meta' => 'metà viso', 'bianca' => 'viso bianco, occhi neri', 'demone' => 'rosso e nero', 'guerra' => 'due strisce sulle guance', 'stella' => 'stella su un occhio' ), 'colore' => '#rrggbb', 'colore2' => '#rrggbb' ),
		'sopra'    => array( 'tipo' => array( 'nudo' => 'petto nudo', 'canotta' => '', 'maglietta' => '', 'smanicato' => 'gilet aperto', 'giacca' => 'aperta sul petto', 'giacca_chiusa' => '', 'cappotto' => 'lungo, aperto', 'mantello' => 'sulle spalle', 'singlet' => 'body da lottatore con spalline', 'monospalla' => 'body con una spallina', 'top' => 'donna: pancia scoperta', 'top_maniche' => 'top con maniche lunghe', 'body' => 'donna: pezzo unico', 'corsetto' => '', 'rete' => 'maglia a rete' ), 'colore' => '#rrggbb', 'colore2' => 'bordi e risvolti', 'simbolo' => array( 'nessuno' => '', 'stella' => '', 'teschio' => '', 'fulmine' => '', 'cuore' => '', 'croce' => '', 'x' => '', 'triangolo' => '', 'corona' => '', 'fiamma' => '', 'corvo' => '', 'righe' => '' ), 'colore_simbolo' => '#rrggbb' ),
		'sotto'    => array( 'tipo' => array( 'slip' => '', 'pantaloncini' => '', 'calzamaglia' => 'tights lunghi', 'pantaloni' => 'larghi', 'jeans' => '', 'gonna' => '', 'mezza' => 'una gamba sola coperta' ), 'colore' => '#rrggbb', 'colore2' => 'bordo o banda', 'disegno' => array( 'liscio' => '', 'banda' => 'riga laterale', 'fiamme' => '', 'stelle' => '', 'righe' => '', 'mimetico' => '', 'bicolore' => 'gamba destra di colore2' ) ),
		'stivali'  => array( 'colore' => '#rrggbb', 'colore2' => 'suola e lacci', 'alti' => 'true/false' ),
		'ginocchiere' => '#rrggbb (facoltativo)',
		'polsi'    => array( 'tipo' => array( 'nastro' => '', 'guanti' => '', 'polsiere' => '', 'gomitiere' => '', 'maniche' => 'manicotti lunghi' ), 'colore' => '#rrggbb', 'lato' => array( 'entrambi' => '', 'dx' => 'destra dell’immagine', 'sx' => '' ) ),
		'tatuaggi' => array( 'braccio_sx' => 'sinistra dell’immagine', 'braccio_dx' => '', 'petto' => '', 'petto_sx' => 'mezzo petto', 'petto_dx' => '', 'collo' => '', 'viso' => '' ),
		'colore_tatuaggi' => '#rrggbb (facoltativo)',
		'extra'    => array( 'occhiali_sole' => '', 'occhiali' => '', 'cappello' => 'berretto con visiera', 'cowboy' => '', 'cilindro' => '', 'bandana' => '', 'fascia' => 'sulla fronte', 'corona' => '', 'collana' => 'catena', 'ula_fala' => 'collana samoana rossa', 'orecchini' => '', 'cerchietto' => 'cuffie o cerchietto', 'piume' => 'collo di piume', 'bretelle' => '', 'orecchie' => 'orecchie a punta', 'paradenti' => '', 'benda' => 'su un occhio', 'guanto_oro' => '' ),
		'colori_extra' => 'oggetto { nome_extra: #rrggbb }',
		'timbri'   => 'ritocchi a mano, al massimo 6: { x, y, righe: ["..aa..","abba"], colori: { a: #rrggbb } }. Il punto è trasparente. Tela 48×64, viso tra x 9-38 e y 8-32, petto y 35-45.',
	);
}

/** Controlla una scheda. Restituisce l'elenco degli errori, in parole chiare. */
function zwf_validate( $r ) {
	$cat = zwf_catalog();
	$err = array();
	$hex = function ( $v ) {
		return is_string( $v ) && preg_match( '/^#[0-9a-f]{6}$/i', $v );
	};
	$walk = function ( $val, $def, $path ) use ( &$walk, &$err, $hex ) {
		if ( is_string( $def ) ) {
			if ( 0 === strpos( $def, '#' ) || false !== strpos( $path, 'colore' ) ) {
				$hex( $val ) || $err[] = "$path: serve un colore come #aabbcc";
			}
			return;
		}
		$choices = array_keys( $def );
		if ( ! is_array( $val ) ) {
			in_array( $val, $choices, true ) || $err[] = "$path: «" . ( is_scalar( $val ) ? $val : '?' ) . '» non esiste. Valori: ' . implode( ', ', $choices );
			return;
		}
		if ( $val === array_values( $val ) ) {
			foreach ( $val as $v ) {
				$walk( is_array( $v ) ? '?' : $v, $def, $path );
			}
			return;
		}
		foreach ( $val as $k => $v ) {
			isset( $def[ $k ] ) ? $walk( $v, $def[ $k ], "$path.$k" ) : $err[] = "$path.$k: campo sconosciuto. Campi: " . implode( ', ', $choices );
		}
	};
	if ( ! is_array( $r ) || ! $r ) {
		return array( 'La scheda è vuota o non è un oggetto' );
	}
	foreach ( $r as $k => $v ) {
		if ( in_array( $k, array( 'nota', 'altezza', 'timbri', 'colori_extra' ), true ) ) {
			continue;
		}
		if ( ! isset( $cat[ $k ] ) ) {
			$err[] = "$k: campo sconosciuto. Campi: " . implode( ', ', array_keys( $cat ) );
		} elseif ( 'pelle' === $k ) {
			$hex( $v ) || ( is_string( $v ) && isset( $cat['pelle'][ $v ] ) ) || $err[] = 'pelle: un colore #aabbcc oppure ' . implode( ', ', array_keys( $cat['pelle'] ) );
		} else {
			$walk( $v, $cat[ $k ], $k );
		}
	}
	foreach ( isset( $r['colori_extra'] ) ? (array) $r['colori_extra'] : array() as $k => $v ) {
		isset( $cat['extra'][ $k ] ) && $hex( $v ) || $err[] = "colori_extra.$k: extra sconosciuto o colore non valido";
	}
	if ( isset( $r['altezza'] ) && ( ! is_numeric( $r['altezza'] ) || abs( $r['altezza'] ) > 2 ) ) {
		$err[] = 'altezza: da -2 a 2';
	}
	$stamps = isset( $r['timbri'] ) ? $r['timbri'] : array();
	if ( ! is_array( $stamps ) || count( $stamps ) > 6 ) {
		$err[] = 'timbri: un elenco di al massimo 6 elementi';
	} else {
		foreach ( $stamps as $n => $s ) {
			if ( ! is_array( $s ) || ! isset( $s['x'], $s['y'], $s['righe'], $s['colori'] ) || ! is_array( $s['righe'] ) || ! is_array( $s['colori'] ) || count( $s['righe'] ) > 64 || array_filter( $s['colori'], function ( $c ) use ( $hex ) { return ! $hex( $c ); } ) || array_filter( $s['righe'], function ( $x ) { return ! is_string( $x ) || strlen( $x ) > 48; } ) ) {
				$err[] = "timbri[$n]: servono x, y, righe (testi) e colori (#aabbcc)";
			}
		}
	}
	return $err;
}
