<?php
/**
 * Porta veloce per ricerca istantanea e contatore delle letture.
 *
 * WordPress parte in versione minima (SHORTINIT): solo il database, senza plugin né tema.
 *   GET  fast.php?q=testo   primi risultati
 *   GET  fast.php?trend=1   nomi di tendenza e articoli più letti
 *   POST fast.php?v=ID      registra una lettura
 * Se il server non permette di aprire questo file, il browser usa da solo le API di WordPress (zw/v1).
 */

$zw_root = dirname( __DIR__, 3 );
if ( ! is_file( $zw_root . '/wp-load.php' ) && isset( $_SERVER['SCRIPT_FILENAME'] ) ) {
	$zw_root = dirname( (string) $_SERVER['SCRIPT_FILENAME'], 4 ); // Cartella del tema raggiunta con un collegamento. phpcs:ignore
}
if ( ! is_file( $zw_root . '/wp-load.php' ) ) {
	http_response_code( 404 );
	exit;
}
define( 'SHORTINIT', true );
// La cache delle pagine (WP Rocket) non deve occuparsi di queste risposte.
define( 'DONOTCACHEPAGE', true );
$GLOBALS['wp_filter'] = array( 'enable_loading_advanced_cache_dropin' => array( 10 => array( 'zw' => array( 'function' => function () { // phpcs:ignore
	return false;
}, 'accepted_args' => 0 ) ) ) );
require $zw_root . '/wp-load.php';
require __DIR__ . '/inc/find-core.php';

global $wpdb;
$wpdb->suppress_errors();
header( 'X-Robots-Tag: noindex' );

if ( isset( $_GET['v'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	header( 'Cache-Control: no-store' );
	$zw_from = (string) ( isset( $_SERVER['HTTP_ORIGIN'] ) ? $_SERVER['HTTP_ORIGIN'] : ( isset( $_SERVER['HTTP_REFERER'] ) ? $_SERVER['HTTP_REFERER'] : '' ) ); // phpcs:ignore
	$zw_bare = function ( $url ) {
		return preg_replace( '/^www\./', '', strtolower( (string) parse_url( $url, PHP_URL_HOST ) ) );
	};
	$zw_bot  = preg_match( '/bot|crawl|spider|lighthouse|headless|curl|python|wget/i', isset( $_SERVER['HTTP_USER_AGENT'] ) ? $_SERVER['HTTP_USER_AGENT'] : 'bot' ); // phpcs:ignore
	$zw_ok   = 'POST' === $_SERVER['REQUEST_METHOD'] && ! $zw_bot && $zw_bare( $zw_from ) === $zw_bare( get_option( 'home' ) ); // phpcs:ignore
	if ( $zw_ok ) {
		zw_count_view( (int) $_GET['v'] ); // phpcs:ignore
	}
	http_response_code( 204 );
	exit;
}

header( 'Content-Type: application/json; charset=utf-8' );
if ( ! get_option( 'zw_find_ver' ) ) {
	http_response_code( 503 );
	echo '{"error":"indice non pronto"}';
	exit;
}
$zw_q = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? stripslashes( $_GET['q'] ) : ''; // phpcs:ignore
header( 'Cache-Control: public, max-age=' . ( '' === $zw_q ? 600 : 300 ) );
echo json_encode( '' === $zw_q ? zw_find_trend() : zw_find_quick( $zw_q ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE );
