<?php
/**
 * Convivenza con i plugin del sito: pagine fatte con tagDiv Composer e caroselli di X.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pagine costruite con tagDiv Composer (per esempio «Chi siamo» e «Contatti»): senza
 * Newspaper i codici [tdc_zone], [vc_row]… verrebbero stampati come testo. Si tolgono i
 * contenitori e si tiene quello che c'è dentro; i blocchi di Newspaper ([td_block_…])
 * spariscono. Il contenuto salvato non cambia: la modifica vale solo in lettura.
 */
function zw_composer_unwrap( $content ) {
	if ( ! preg_match( '/\[(?:tdc_|vc_)/', $content ) || shortcode_exists( 'vc_row' ) ) {
		return $content;
	}
	$content = preg_replace( '/\[(?:td_block_|td_flex_block|tdb_|tdm_)[^\]]*\]/', '', $content );
	$content = preg_replace( '/\[\/?(?:tdc_|vc_)[^\]]*\]/', "\n\n", $content );
	return trim( $content );
}

add_filter( 'the_posts', function ( $posts, $query ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! $query->is_main_query() || ! $query->is_singular() ) {
		return $posts;
	}
	foreach ( $posts as $post ) {
		$post->post_content = zw_composer_unwrap( $post->post_content );
	}
	return $posts;
}, 10, 2 );

/**
 * X Post Carousel Gallery: se le foto non arrivano (post cancellato o X che non risponde)
 * il plugin stampa un avviso tecnico. Chi scrive continua a vederlo; ai lettori si mostra
 * il collegamento al post.
 */
add_filter( 'render_block_xcg/carousel', function ( $html, $block ) {
	if ( false === strpos( $html, 'xcg-notice' ) || current_user_can( 'edit_posts' ) ) {
		return $html;
	}
	$url = isset( $block['attrs']['postUrl'] ) ? trim( $block['attrs']['postUrl'] ) : '';
	if ( ! preg_match( '#^https?://(?:www\.|mobile\.)?(?:x|twitter)\.com/[^/?]+/status/\d+#i', $url, $m ) ) {
		return '';
	}
	return '<p><a href="' . esc_url( $m[0] ) . '" target="_blank" rel="noopener">Guarda le foto nel post su X</a></p>';
}, 10, 2 );
