<?php
/**
 * Box negli articoli e scheda nella pagina del tag. HTML semplice, senza JavaScript.
 */

defined( 'ABSPATH' ) || exit;

function zw_stats_visible() {
	$mode = zw_stats_options()['mode'];
	return 'on' === $mode || ( 'preview' === $mode && current_user_can( 'manage_options' ) );
}

/** Protagonista dell'articolo: il tag di un wrestler con statistiche il cui nome (o cognome) compare per primo nel titolo. */
function zw_stats_post_wrestler( $post ) {
	$o = zw_stats_options();
	if ( 'post' !== $post->post_type || substr( $post->post_date, 0, 10 ) < zw_stats_start() || has_term( $o['category'], 'category', $post ) ) {
		return null;
	}
	$tags = get_the_tags( $post->ID );
	if ( ! $tags || is_wp_error( $tags ) ) {
		return null;
	}
	$title = ' ' . zw_stats_key( str_replace( array( '“', '”', '"' ), ' ', html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) ) ) . ' ';
	$best  = null;
	$min   = PHP_INT_MAX;
	foreach ( $tags as $tag ) {
		$key   = zw_stats_key( $tag->name );
		$words = explode( ' ', $key );
		$last  = end( $words );
		foreach ( array_unique( array( $key, $last ) ) as $needle ) {
			$pos = mb_strlen( $needle ) >= 3 ? strpos( $title, ' ' . $needle . ' ' ) : false;
			if ( false !== $pos && $pos < $min ) {
				$s = zw_stats_get( $tag->name );
				if ( $s ) {
					$min  = $pos;
					$best = array( 'stats' => $s, 'tag' => $tag );
				}
			}
		}
	}
	return $best;
}

function zw_stats_css() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	return '<style>' . preg_replace( '/\s+/', ' ', '
.zw-stats{background:#fff;color:#0f1117;border-radius:22px;padding:20px 22px;margin:32px 0;box-shadow:0 8px 28px -12px rgba(15,17,23,.18);font-size:15px;line-height:1.5}
.zw-stats .zw-stats-title{font-family:"Sofia Sans",sans-serif;font-weight:900;font-size:20px;line-height:1.2;letter-spacing:-.01em;margin:0 0 12px!important;padding:0 0 0 20px;position:relative;color:#0f1117}
.zw-stats .zw-stats-title:before{content:"";position:absolute;left:0;top:0;bottom:0;width:10px;border-radius:99px;background:#d7182a}
.zw-stats p{margin:0 0 8px!important;font-size:15px;line-height:1.5}
.zw-stats .zw-stats-foot{font-size:12px;color:#64687a;margin:12px 0 0!important}
.zw-stats a{color:#d7182a;font-weight:700;text-decoration:none}
.zw-stats a:hover{text-decoration:underline}
.zw-stats-scroll{overflow-x:auto;margin:14px 0 0}
.zw-stats table{width:100%;border-collapse:collapse;margin:0;font-size:14px;background:none;border:0}
.zw-stats caption{text-align:left;font-weight:700;padding:6px 0;caption-side:top;color:#0f1117}
.zw-stats th,.zw-stats td{padding:8px 10px 8px 0;text-align:left;border:0;border-bottom:1px solid #e6e8ee;vertical-align:top;background:none;color:#0f1117}
.zw-stats tr>:not(:first-child).n{text-align:right;font-variant-numeric:tabular-nums}
.zw-stats thead th{font-size:12px;color:#64687a;font-weight:700}
.zw-stats .d{white-space:nowrap}
.zw-stats details{margin-top:14px}
.zw-stats summary{cursor:pointer;font-weight:700;font-size:14px}
.zw-stats-tiles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:14px 0 0;padding:0;list-style:none}
.zw-stats-tiles li{margin:0;padding:12px 12px 10px;border-radius:12px;background:#f2f4f8;font-size:12px;line-height:1.3;color:#4d5160;font-weight:600}
.zw-stats-tiles b{display:block;font-family:"Sofia Sans",sans-serif;font-weight:900;font-size:32px;line-height:1;letter-spacing:-.03em;color:#0f1117;font-variant-numeric:tabular-nums;margin-bottom:4px}
.zw-stats-bar{display:flex;gap:3px;height:8px;margin:10px 0 0;border-radius:99px;overflow:hidden}
.zw-stats-bar i{display:block;min-width:4px}
.zw-stats .zw-stats-form{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:14px 0 0!important;font-size:13px!important;font-weight:700}
.zw-stats .zw-stats-form span{margin-right:4px}
.zw-stats .r{display:inline-flex;align-items:center;justify-content:center;flex:none;width:26px;height:26px;border-radius:8px;color:#fff;font:800 13px/1 "Sofia Sans",sans-serif;font-style:normal}
.zw-stats .rw,.zw-stats-bar .rw{background:#14713c}.zw-stats .rl,.zw-stats-bar .rl{background:#c01425}.zw-stats .rd,.zw-stats-bar .rd{background:#5d6272}
.zw-stats .zw-stats-h{font-family:"Sofia Sans",sans-serif;font-weight:900!important;font-size:17px!important;margin:22px 0 2px!important}
.zw-stats-list{list-style:none;margin:0;padding:0}
.zw-stats-list li{display:flex;gap:12px;margin:0;padding:11px 0;border-bottom:1px solid #e6e8ee;font-size:15px;line-height:1.4}
.zw-stats-list li:last-child{border-bottom:0}
.zw-stats-list small{display:block;margin-top:2px;font-size:12.5px;color:#64687a}
@media(max-width:480px){.zw-stats{padding:18px 16px}.zw-stats table{font-size:13px}.zw-stats-tiles{gap:6px}.zw-stats-tiles li{padding:10px 8px 8px;font-size:11px}.zw-stats-tiles b{font-size:26px}}
' ) . '</style>';
}

function zw_stats_foot( $s, $link = '' ) {
	return '<p class="zw-stats-foot">Conteggio di Zona Wrestling basato sui nostri articoli dei risultati di ' . esc_html( zw_stats_sources( $s ) ) . '. Aggiornati al <time datetime="' . esc_attr( $s['until'] ) . '">' . esc_html( zw_stats_day( $s['until'] ) ) . '</time>. Esclusi live event e battle royal. Non sostituiscono le statistiche ufficiali delle federazioni.' . $link . '</p>';
}

function zw_stats_sources( $s ) {
	$list = array();
	foreach ( zw_stats_weekly() as $show => $info ) {
		if ( isset( $s['feds'][ $info[0] ] ) ) {
			$list[] = $show;
		}
	}
	return implode( ', ', $list ) . ' e ' . zw_stats_ple_name( $s );
}

/** Lettera dell'esito (V, S, N), con il testo completo per chi usa uno screen reader. */
function zw_stats_badge( $result ) {
	$t = array( 'w' => array( 'V', 'vittoria' ), 'l' => array( 'S', 'sconfitta' ), 'd' => array( 'N', 'senza vincitore' ) );
	return '<i class="r r' . esc_attr( $result ) . '" role="img" aria-label="' . esc_attr( $t[ $result ][1] ) . '">' . $t[ $result ][0] . '</i>';
}

/** Ultimi cinque esiti, dal più vecchio al più recente. */
function zw_stats_form_row( $s ) {
	if ( count( $s['matches'] ) < 3 ) {
		return '';
	}
	$last = array_slice( $s['matches'], -5 );
	return '<p class="zw-stats-form"><span>' . ( 5 === count( $last ) ? 'Ultimi cinque match' : 'Andamento' ) . '</span>' . implode( '', array_map( function ( $m ) {
		return zw_stats_badge( $m['result'] );
	}, $last ) ) . '</p>';
}

/** Numeri grandi e barra delle proporzioni. */
function zw_stats_tiles( $r ) {
	$html = '<ul class="zw-stats-tiles">';
	foreach ( array( 'n' => 'Match', 'w' => 1 === $r['w'] ? 'Vittoria' : 'Vittorie', 'l' => 1 === $r['l'] ? 'Sconfitta' : 'Sconfitte', 'd' => 'Senza vincitore' ) as $k => $label ) {
		$html .= '<li><b>' . (int) $r[ $k ] . '</b>' . $label . '</li>';
	}
	$html .= '</ul><div class="zw-stats-bar" aria-hidden="true">';
	foreach ( array( 'w', 'd', 'l' ) as $k ) {
		$html .= $r[ $k ] ? '<i class="r' . $k . '" style="flex:' . (int) $r[ $k ] . '"></i>' : '';
	}
	return $html . '</div>';
}

/** Box breve per gli articoli. */
function zw_stats_box( $s, $url = '' ) {
	$t    = zw_stats_sentences( $s );
	$link = $url ? ' <a href="' . esc_url( $url ) . '">Tutte le statistiche di ' . esc_html( $s['name'] ) . ' →</a>' : '';
	return zw_stats_css() . '<aside class="zw-stats not-prose" aria-label="Statistiche"><p class="zw-stats-title">' . esc_html( $s['name'] ) . ' in numeri</p>'
		. '<p>' . esc_html( $t['main'] ) . ( isset( $t['streak'] ) ? ' ' . esc_html( $t['streak'] ) : '' ) . '</p>'
		. '<p>' . esc_html( $t['last'] ) . '</p>' . zw_stats_form_row( $s ) . zw_stats_foot( $s, $link ) . '</aside>';
}

/** Scheda completa per la pagina del tag. */
function zw_stats_card( $s ) {
	$t    = zw_stats_sentences( $s );
	$html = zw_stats_css() . '<section class="zw-stats" style="margin-top:0"><h2 class="zw-stats-title">Le statistiche di ' . esc_html( $s['name'] ) . '</h2>'
		. '<p>' . esc_html( $t['main'] ) . ( isset( $t['streak'] ) ? ' ' . esc_html( $t['streak'] ) : '' ) . '</p>'
		. zw_stats_tiles( $s['total'] ) . zw_stats_form_row( $s );

	// La tabella serve solo se c'è qualcosa da distinguere.
	$parts = array_filter( array( 'tv' => 'Match televisivi', 'ple' => ucfirst( zw_stats_ple_name( $s ) ), 'solo' => 'Uno contro uno' ), function ( $k ) use ( $s ) {
		return $s[ $k ]['n'] && $s[ $k ]['n'] < $s['total']['n'];
	}, ARRAY_FILTER_USE_KEY );
	if ( $parts ) {
		$html .= '<div class="zw-stats-scroll"><table><thead><tr><th scope="col">Nel dettaglio</th><th scope="col" class="n">Match</th><th scope="col" class="n"><abbr title="Vittorie" style="text-decoration:none">V</abbr></th><th scope="col" class="n"><abbr title="Sconfitte" style="text-decoration:none">S</abbr></th><th scope="col" class="n"><abbr title="Senza vincitore" style="text-decoration:none">N</abbr></th></tr></thead><tbody>';
		foreach ( $parts as $k => $label ) {
			$html .= '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( array( 'n', 'w', 'l', 'd' ) as $c ) {
				$html .= '<td class="n">' . (int) $s[ $k ][ $c ] . '</td>';
			}
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';
	}

	$rows = array_slice( array_reverse( $s['matches'] ), 0, 50 );
	$row  = function ( $m ) {
		$text = zw_stats_match_text( $m, false );
		return '<li>' . zw_stats_badge( $m['result'] ) . '<div>' . esc_html( mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 ) ) . '<small><a href="' . esc_url( get_permalink( $m['post'] ) ) . '">' . esc_html( $m['show'] ) . '</a>' . ( $m['date'] ? ', <time datetime="' . esc_attr( $m['date'] ) . '">' . esc_html( zw_stats_day( $m['date'] ) ) . '</time>' : '' ) . '</small></div></li>';
	};
	$html .= '<h3 class="zw-stats-h">Ultimi match</h3><ul class="zw-stats-list">' . implode( '', array_map( $row, array_slice( $rows, 0, 5 ) ) ) . '</ul>';
	if ( count( $rows ) > 5 ) {
		$html .= '<details><summary>Mostra i match precedenti (' . ( count( $rows ) - 5 ) . ')</summary><ul class="zw-stats-list">' . implode( '', array_map( $row, array_slice( $rows, 5 ) ) ) . '</ul></details>';
	}
	return $html . zw_stats_foot( $s ) . '</section>';
}

add_filter( 'the_content', function ( $content ) {
	if ( is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || ! zw_stats_visible() ) {
		return $content;
	}
	$hit = zw_stats_post_wrestler( get_post() );
	return $hit ? $content . zw_stats_box( $hit['stats'], get_tag_link( $hit['tag'] ) ) : $content;
}, 25 );

// Pagina del tag: scheda prima dell'elenco degli articoli, solo sulla prima pagina.
add_action( 'loop_start', function ( $query ) {
	if ( ! $query->is_main_query() || ! $query->is_tag() || $query->is_paged() || $query->is_feed() || is_admin() || ! zw_stats_visible() ) {
		return;
	}
	$s = zw_stats_get( single_tag_title( '', false ) );
	if ( $s ) {
		echo zw_stats_card( $s ); // phpcs:ignore -- HTML costruito qui sopra, già protetto.
	}
} );
