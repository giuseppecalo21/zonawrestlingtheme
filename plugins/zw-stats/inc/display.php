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
@media(max-width:480px){.zw-stats{padding:18px 16px}.zw-stats table{font-size:13px}}
' ) . '</style>';
}

function zw_stats_foot( $s, $link = '' ) {
	return '<p class="zw-stats-foot">Dati Zona Wrestling, dai nostri report di ' . esc_html( zw_stats_sources( $s ) ) . '. Aggiornati al <time datetime="' . esc_attr( $s['until'] ) . '">' . esc_html( zw_stats_day( $s['until'] ) ) . '</time>. Esclusi live event e battle royal.' . $link . '</p>';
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

/** Box breve per gli articoli. */
function zw_stats_box( $s, $url = '' ) {
	$t    = zw_stats_sentences( $s );
	$link = $url ? ' <a href="' . esc_url( $url ) . '">Tutte le statistiche di ' . esc_html( $s['name'] ) . ' →</a>' : '';
	return zw_stats_css() . '<aside class="zw-stats not-prose" aria-label="Statistiche"><p class="zw-stats-title">' . esc_html( $s['name'] ) . ' in numeri</p>'
		. '<p>' . esc_html( $t['main'] ) . ( isset( $t['streak'] ) ? ' ' . esc_html( $t['streak'] ) : '' ) . '</p>'
		. '<p>' . esc_html( $t['last'] ) . '</p>' . zw_stats_foot( $s, $link ) . '</aside>';
}

/** Scheda completa per la pagina del tag. */
function zw_stats_card( $s ) {
	$t    = zw_stats_sentences( $s );
	$html = zw_stats_css() . '<section class="zw-stats" style="margin-top:0"><h2 class="zw-stats-title">Le statistiche di ' . esc_html( $s['name'] ) . '</h2>'
		. '<p>' . esc_html( $t['main'] ) . ( isset( $t['streak'] ) ? ' ' . esc_html( $t['streak'] ) : '' ) . '</p>';

	$html .= '<div class="zw-stats-scroll"><table><thead><tr><th scope="col">' . esc_html( zw_stats_period() ) . '</th><th scope="col" class="n">Match</th><th scope="col" class="n">Vittorie</th><th scope="col" class="n">Sconfitte</th><th scope="col" class="n">Senza vincitore</th></tr></thead><tbody>';
	foreach ( array( 'tv' => 'Puntate televisive', 'ple' => ucfirst( zw_stats_ple_name( $s ) ), 'total' => 'Totale', 'solo' => 'Di cui uno contro uno' ) as $k => $label ) {
		if ( $s[ $k ]['n'] ) {
			$html .= '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( array( 'n', 'w', 'l', 'd' ) as $c ) {
				$html .= '<td class="n">' . (int) $s[ $k ][ $c ] . '</td>';
			}
			$html .= '</tr>';
		}
	}
	$html .= '</tbody></table></div>';

	$rows = array_slice( array_reverse( $s['matches'] ), 0, 50 );
	$row  = function ( $m ) {
		return '<tr><td class="d">' . ( $m['date'] ? '<time datetime="' . esc_attr( $m['date'] ) . '">' . esc_html( gmdate( 'd.m.Y', strtotime( $m['date'] ) ) ) . '</time>' : '—' ) . '</td><td><a href="' . esc_url( get_permalink( $m['post'] ) ) . '">' . esc_html( $m['show'] ) . '</a></td><td>' . esc_html( mb_strtoupper( mb_substr( zw_stats_match_text( $m, false ), 0, 1 ) ) . mb_substr( zw_stats_match_text( $m, false ), 1 ) ) . '</td></tr>';
	};
	$head  = '<thead><tr><th scope="col">Data</th><th scope="col">Show</th><th scope="col">Esito</th></tr></thead>';
	$html .= '<div class="zw-stats-scroll"><table><caption>Ultimi match</caption>' . $head . '<tbody>' . implode( '', array_map( $row, array_slice( $rows, 0, 5 ) ) ) . '</tbody></table></div>';
	if ( count( $rows ) > 5 ) {
		$html .= '<details><summary>Mostra i match precedenti</summary><div class="zw-stats-scroll"><table>' . $head . '<tbody>' . implode( '', array_map( $row, array_slice( $rows, 5 ) ) ) . '</tbody></table></div></details>';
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
