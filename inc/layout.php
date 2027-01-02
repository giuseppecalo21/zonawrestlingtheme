<?php
/**
 * Regia dell'articolo: un posto solo decide l'ordine di tutti i riquadri.
 *
 * Sopra: «In breve». Nel testo: un banner (aggancio `zw_ad_in_text`) e i prodotti WWE Shop, mai
 * attaccati fra loro né a post di X, video e immagini. Dopo il testo, in quest'ordine: fonti,
 * banner di fine articolo, approfondimento («La storia fin qui» e statistiche nello stesso
 * riquadro), prodotti se nel testo non c'era posto. Le posizioni sono calcolate in layout-core.php.
 * I plugin restano autonomi: qui si sposta soltanto il loro HTML.
 */

defined( 'ABSPATH' ) || exit;

require_once ZW_DIR . '/inc/layout-core.php';

/** Toglie dal testo il riquadro <aside class="$class …"> (con il suo <style>) e lo restituisce. */
function zw_layout_take( &$html, $class ) {
	$regex = '#(?:<style>(?:(?!</style>).)*</style>\s*)?<aside class="' . preg_quote( $class, '#' ) . '[ "](?:(?!</aside>).)*</aside>#s';
	if ( ! preg_match( $regex, $html, $m ) ) {
		return '';
	}
	$html = str_replace( $m[0], '', $html );
	return $m[0];
}

/** HTML di uno spazio pubblicitario, vuoto se nessuno lo usa. */
function zw_layout_ad( $slot ) {
	ob_start();
	zw_ad_slot( $slot );
	return trim( ob_get_clean() );
}

/** Testo dell'articolo con i riquadri al loro posto; il resto lo stampa zw_article_tail(). Solo per single.php. */
function zw_article_body() {
	$GLOBALS['zw_article_layout'] = true;
	the_content();
	$GLOBALS['zw_article_layout'] = false;
}

// Dopo tutti gli altri: «In breve» e valutazione (20), statistiche (25), copertine dei video (30), WWE Shop (40).
add_filter( 'the_content', function ( $content ) {
	if ( empty( $GLOBALS['zw_article_layout'] ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$shop  = zw_layout_take( $content, 'zw-shop' );
	$stats = zw_layout_take( $content, 'zw-stats' );
	$ad    = zw_layout_ad( 'in_text' );
	$plan  = zw_layout_plan( $content, '' !== $ad, '' !== $shop );
	$boxes = array();
	if ( null !== $plan['ad'] ) {
		$boxes[ $plan['ad'] ] = '<div class="zw-ad-in-text">' . $ad . '</div>';
	}
	if ( null !== $plan['shop'] ) {
		$boxes[ $plan['shop'] ] = $shop;
		$shop                   = '';
	}
	$GLOBALS['zw_article_tail'] = array( 'stats' => $stats, 'shop' => $shop );
	return zw_in_breve_box() . zw_layout_insert( $content, $boxes );
}, 50 );

/** Tutto quello che segue il testo. */
function zw_article_tail() {
	$tail = isset( $GLOBALS['zw_article_tail'] ) ? $GLOBALS['zw_article_tail'] : array( 'stats' => '', 'shop' => '' );
	get_template_part( 'template-parts/single/sources' );
	zw_ad_slot( 'after_content' );
	$thread = zw_thread_box( get_post() );
	if ( $thread || $tail['stats'] ) {
		echo '<div class="zw-dossier">' . $thread . $tail['stats'] . '</div>'; // phpcs:ignore -- HTML già protetto.
	}
	echo $tail['shop']; // phpcs:ignore -- HTML del plugin WWE Shop.
	get_template_part( 'template-parts/single/event-block', null, array( 'compact' => $thread || $tail['stats'] || $tail['shop'] ) );
}
