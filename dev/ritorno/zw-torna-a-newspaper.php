<?php
/**
 * Plugin Name: ZW — Torna a Newspaper
 * Description: Uscita di emergenza con il solo FTP. Si carica in wp-content/mu-plugins/ e, alla prima pagina aperta, rimette il tema di prima. Lavora una volta sola.
 * Version: 1.0
 *
 * Istruzioni: RITORNO.md, nella stessa cartella del repository.
 *
 * Cosa fa:
 *  1. riattiva i plugin di tagDiv (cartelle td-…) che erano attivi prima del cambio;
 *  2. rimette il tema di prima (di norma Newspaper) PRIMA che WordPress carichi il tema nuovo:
 *     funziona quindi anche se il tema nuovo dà errore;
 *  3. svuota la cache di WP Rocket;
 *  4. scrive l'esito in wp-content/zw-ritorno-esito.txt e cambia nome a sé stesso (.fatto).
 * Non cancella nulla e non tocca articoli, menu, widget o impostazioni.
 */

defined( 'ABSPATH' ) || exit;

// Di norma lasciare vuoto: il tema nuovo si ricorda quale tema c'era prima.
// Per indicarlo a mano, scrivere il nome esatto della cartella, es. 'Newspaper' o 'Newspaper-child'.
const ZW_BACK_THEME = '';

if ( ! defined( 'WP_INSTALLING' ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	zw_back_start();
}

function zw_back_log( $line ) {
	static $log = array();
	$log[] = $line;
	$text  = 'Ritorno al tema precedente — ' . gmdate( 'd.m.Y H:i:s' ) . " (ora UTC)\n\n- " . implode( "\n- ", $log ) . "\n";
	@file_put_contents( WP_CONTENT_DIR . '/zw-ritorno-esito.txt', $text ); // phpcs:ignore
}

/** Tema da rimettere: quello scritto sopra, quello di prima del cambio, oppure la cartella Newspaper. */
function zw_back_target() {
	$before = (array) get_option( 'zw_before_switch', array() );
	$names  = array( ZW_BACK_THEME, isset( $before['theme'] ) ? (string) $before['theme'] : '', 'Newspaper-child', 'Newspaper' );
	foreach ( $names as $name ) {
		if ( '' !== $name && 'zonawrestling' !== $name && preg_match( '/^[\w.-]+$/', $name ) && is_file( WP_CONTENT_DIR . '/themes/' . $name . '/style.css' ) ) {
			return $name;
		}
	}
	return '';
}

function zw_back_start() {
	// Già fatto con questo stesso file (succede se il server non permette di cambiargli nome).
	if ( (string) get_option( 'zw_back_done' ) === md5_file( __FILE__ ) . filemtime( __FILE__ ) ) {
		return;
	}
	$theme = zw_back_target();
	if ( ! $theme ) {
		zw_back_log( 'NON FATTO: in wp-content/themes/ non trovo la cartella di Newspaper. Ricaricala via FTP e riapri il sito.' );
		return;
	}
	if ( get_option( 'stylesheet' ) === $theme ) {
		zw_back_log( "Il sito usa già il tema «{$theme}»: non c'era nulla da cambiare." );
		zw_back_finish();
		return;
	}

	// I plugin normali non sono ancora stati caricati: quelli riattivati qui partono già in questa richiesta.
	$before = (array) get_option( 'zw_before_switch', array() );
	$active = (array) get_option( 'active_plugins', array() );
	$wanted = ! empty( $before['plugins'] ) ? (array) $before['plugins'] : array( 'td-composer/td-composer.php', 'td-cloud-library/td-cloud-library.php', 'td-standard-pack/td-standard-pack.php' );
	$added  = array();
	foreach ( $wanted as $file ) {
		if ( is_string( $file ) && preg_match( '#^td-[\w-]+/[\w-]+\.php$#', $file ) && ! in_array( $file, $active, true ) && is_file( WP_PLUGIN_DIR . '/' . $file ) ) {
			$added[]  = $file;
			$active[] = $file;
		}
	}
	if ( $added ) {
		update_option( 'active_plugins', array_values( $active ) );
		zw_back_log( 'Plugin riattivati: ' . implode( ', ', $added ) );
	} else {
		zw_back_log( 'Plugin di tagDiv: nessuno da riattivare.' );
	}

	// setup_theme arriva prima che WordPress carichi il functions.php del tema.
	add_action( 'setup_theme', function () use ( $theme ) {
		$object = wp_get_theme( $theme );
		if ( ! $object->exists() || $object->errors() ) {
			zw_back_log( "NON FATTO: la cartella del tema «{$theme}» è incompleta. Ricaricala via FTP e riapri il sito." );
			return;
		}
		switch_theme( $theme );
		zw_back_log( 'Tema attivo adesso: ' . get_option( 'stylesheet' ) );
		zw_back_finish();
		add_action( 'wp_loaded', function () {
			if ( function_exists( 'rocket_clean_domain' ) ) {
				rocket_clean_domain();
				if ( function_exists( 'rocket_clean_minify' ) ) {
					rocket_clean_minify();
				}
				zw_back_log( 'Cache di WP Rocket svuotata.' );
			} else {
				zw_back_log( 'WP Rocket non risponde: la cache non è stata svuotata da qui.' );
			}
			zw_back_log( 'FATTO.' );
		}, 1 );
	}, 0 );
}

function zw_back_finish() {
	update_option( 'zw_back_done', md5_file( __FILE__ ) . filemtime( __FILE__ ), true );
	if ( @rename( __FILE__, __FILE__ . '.fatto' ) ) { // phpcs:ignore
		zw_back_log( 'Questo file ha cambiato nome in «.fatto»: non si ripeterà.' );
	} else {
		zw_back_log( 'Il server non mi lascia cambiare nome a questo file: cancellalo tu via FTP da wp-content/mu-plugins/.' );
	}
}
