<?php
/**
 * La pagina del gioco: shortcode [zw_fanta]. Con il tema di Zona Wrestling occupa tutta la larghezza tra testata e footer.
 */

defined( 'ABSPATH' ) || exit;

function zwf_is_page() {
	return is_page() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'zw_fanta' );
}

add_shortcode( 'zw_fanta', function () {
	if ( ! zwf_visible() ) {
		return '<p>Il gioco non è ancora aperto.</p>';
	}
	zwf_assets();
	return '<div id="zwf" class="zwf" data-boot><div class="zwf-boot"><p class="zwf-logo"><b>FANTA</b> <i>ZW</i></p><p>CARICAMENTO…</p><noscript>Per giocare serve JavaScript.</noscript></div></div>';
} );

function zwf_assets() {
	$url = plugins_url( 'assets/', ZW_FANTA_FILE );
	$dir = dirname( ZW_FANTA_FILE ) . '/assets/';
	wp_enqueue_style( 'zw-fanta', $url . 'fanta.css', array(), ZW_FANTA_VERSION . '.' . filemtime( $dir . 'fanta.css' ) );
	if ( ! empty( zwf_options()['stili'] ) && is_dir( $dir . 'stili' ) ) { // Prova degli stili: solo dove l'opzione è accesa.
		wp_enqueue_style( 'zw-fanta-stili', $url . 'stili/stili.css', array( 'zw-fanta' ), filemtime( $dir . 'stili/stili.css' ) );
		wp_enqueue_script( 'zw-fanta-stili', $url . 'stili/stili.js', array(), filemtime( $dir . 'stili/stili.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'zw-fanta-stili', 'window.ZWFStiliExt=' . wp_json_encode( array_map( function ( $l ) { return zwf_look_webp( $l ) ? 'webp' : 'png'; }, array_combine( array_keys( zwf_looks() ), array_keys( zwf_looks() ) ) ) ) . ';', 'before' );
	}
	wp_enqueue_script( 'zw-fanta', $url . 'fanta.js', array(), ZW_FANTA_VERSION . '.' . filemtime( $dir . 'fanta.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script( 'zw-fanta', 'window.ZWF=' . wp_json_encode( array(
		'api'   => esc_url_raw( rest_url( 'zw-fanta/v1/' ) ),
		'nonce' => is_user_logged_in() && 'preview' === zwf_options()['mode'] ? wp_create_nonce( 'wp_rest' ) : '', // Solo in anteprima: la pagina pubblica può stare in cache.
		'page'  => get_permalink(),
		'home'  => home_url( '/' ),
	) ) . ';', 'before' );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( zwf_is_page() && zwf_visible() ) {
		zwf_assets();
	}
} );

add_filter( 'template_include', function ( $tpl ) {
	return zwf_is_page() && file_exists( get_template_directory() . '/template-parts/site-header.php' ) ? __DIR__ . '/template.php' : $tpl;
}, 50 );
