<?php
/**
 * Bacheca: Strumenti → Statistiche ZW.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	$n = current_user_can( 'manage_options' ) ? count( zw_stats_health()['alerts'] ) : 0;
	add_management_page( 'Statistiche ZW', 'Statistiche ZW' . ( $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '' ), 'manage_options', 'zw-stats', 'zw_stats_admin_page' );
} );

add_action( 'admin_post_zw_stats', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Non hai i permessi per farlo.' );
	}
	check_admin_referer( 'zw_stats' );
	$args = wp_unslash( $_POST ) + array( 'line' => '', 'text' => '', 'week' => '', 'pair' => '' );
	$do   = isset( $args['do'] ) ? sanitize_key( $args['do'] ) : '';
	if ( 'ignore' === $do ) {
		$do           = 'fix';
		$args['text'] = '';
	} elseif ( 'fix' === $do && '' === trim( $args['text'] ) ) {
		$do = '';
	}
	zw_stats_do( $do, $args );
	wp_safe_redirect( admin_url( 'tools.php?page=zw-stats&fatto=1' ) );
	exit;
} );

function zw_stats_form( $inner, $style = '' ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="' . esc_attr( $style ) . '"><input type="hidden" name="action" value="zw_stats">' . wp_nonce_field( 'zw_stats', '_wpnonce', true, false ) . $inner . '</form>';
}

function zw_stats_admin_page() {
	global $wpdb;
	$h = zw_stats_health();
	$o = zw_stats_options();
	$c = $wpdb->get_row( 'SELECT COUNT(DISTINCT post_id) posts, SUM(status = "ok") ok FROM ' . zw_stats_table( 'matches' ) ); // phpcs:ignore
	echo '<div class="wrap"><h1>Statistiche ZW</h1>';
	if ( isset( $_GET['fatto'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>Fatto: dati ricalcolati.</p></div>';
	}
	echo '<p>' . esc_html( zw_stats_period() ) . ': <strong>' . (int) $c->posts . '</strong> report letti, <strong>' . (int) $c->ok . '</strong> match contati. ';
	foreach ( $h['until'] as $fed => $day ) {
		echo esc_html( $fed ) . ': ' . ( $day ? 'dati completi fino al <strong>' . esc_html( zw_stats_day( $day ) ) . '</strong>. ' : 'nessun dato. ' );
	}
	$ev = isset( $h['events'] ) ? (int) $h['events'] : 0;
	echo $ev < 0 ? '<strong>Calendario eventi non trovato: i pay-per-view senza risultati non vengono segnalati.</strong>' : 'Eventi del calendario controllati: <strong>' . $ev . '</strong>.'; // phpcs:ignore
	echo '</p>';

	echo '<h2>Da controllare (' . count( $h['alerts'] ) . ')</h2>';
	if ( ! $h['alerts'] ) {
		echo '<p>Tutto in ordine.</p>';
	} else {
		echo '<p>Una riga incerta ferma solo il box dei wrestler coinvolti. Una puntata o un evento mancante ferma i dati di quella federazione al giorno prima.</p>';
		echo '<table class="widefat striped"><thead><tr><th style="width:110px">Data</th><th>Cosa</th><th style="width:48%">Come risolvere</th></tr></thead><tbody>';
		foreach ( $h['alerts'] as $a ) {
			echo '<tr><td>' . esc_html( gmdate( 'd.m.Y', strtotime( $a['date'] ) ) ) . '</td><td><strong>' . esc_html( $a['text'] ) . '</strong>';
			if ( ! empty( $a['raw'] ) ) {
				echo '<br>' . esc_html( $a['raw'] );
			}
			if ( $a['post'] ) {
				echo '<br><a href="' . esc_url( (string) get_edit_post_link( $a['post'] ) ) . '">Modifica il report</a> · <a href="' . esc_url( get_permalink( $a['post'] ) ) . '">Vedi</a>';
			}
			echo '</td><td>';
			if ( 'name' === $a['type'] ) {
				echo zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $a['week'] ) . '"><input type="hidden" name="pair" value="' . esc_attr( $a['pair'] ) . '"><button class="button button-primary" name="do" value="same">Sì, unisci i dati</button> <button class="button" name="do" value="noair">No, sono due persone</button>' ); // phpcs:ignore
			} elseif ( 'few' === $a['type'] ) {
				echo zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $a['week'] ) . '"><button class="button" name="do" value="noair">Sì, è completo</button> <span class="description">oppure aggiungi i match mancanti nel report. Intanto i box restano visibili.</span>' ); // phpcs:ignore
			} elseif ( 'event' === $a['type'] ) {
				echo zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $a['week'] ) . '"><button class="button" name="do" value="noair">Non serve</button> <span class="description">oppure pubblica i risultati (o correggi la data nel calendario)</span>' ); // phpcs:ignore
			} elseif ( 'missing' === $a['type'] ) {
				echo zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $a['week'] ) . '"><button class="button" name="do" value="noair">Non è andata in onda</button> <span class="description">oppure pubblica il report</span>' ); // phpcs:ignore
			} elseif ( 'taped' === $a['type'] ) {
				echo zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $a['week'] ) . '"><button class="button" name="do" value="noair">L’elenco è completo</button>' ); // phpcs:ignore
			} elseif ( ! empty( $a['raw'] ) ) {
				echo zw_stats_form( '<input type="hidden" name="line" value="' . esc_attr( $a['line'] ) . '">' . ( empty( $a['hint'] ) ? '' : '<p style="margin-top:0">Ho aggiunto i componenti visti negli altri report: controlla che siano loro prima di confermare.</p>' ) . '<textarea name="text" rows="3" style="width:100%" aria-label="Riga corretta">' . esc_textarea( empty( $a['hint'] ) ? $a['raw'] : $a['hint'] ) . '</textarea><button class="button button-primary" name="do" value="fix">Usa questa versione</button> <button class="button" name="do" value="ignore">Non contare</button>' ); // phpcs:ignore
			} else {
				echo 'Correggi il report.';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table><p class="description">La versione corretta serve solo al conteggio: l’articolo resta com’è.</p>';
	}

	$noair = (array) get_option( 'zw_stats_noair', array() );
	$fixes = (array) get_option( 'zw_stats_fixes', array() );
	$same  = (array) get_option( 'zw_stats_aliases', array() );
	if ( $noair || $fixes || $same ) {
		echo '<h2>Scelte fatte a mano</h2><table class="widefat striped"><tbody>';
		foreach ( $same as $from => $to ) {
			echo '<tr><td>«' . esc_html( $from ) . '» conta come «' . esc_html( $to ) . '»</td><td style="width:120px">' . zw_stats_form( '<input type="hidden" name="pair" value="' . esc_attr( $from . '~' . $to ) . '"><button class="button" name="do" value="notsame">Annulla</button>' ) . '</td></tr>'; // phpcs:ignore
		}
		foreach ( $noair as $w ) {
			list( $show, $week ) = explode( '|', $w );
			if ( 'name' === $show || 'few' === $show ) {
				echo '<tr><td>' . esc_html( 'few' === $show ? get_the_title( (int) $week ) . ': report completo' : '«' . str_replace( '~', '» e «', $week ) . '»: due persone diverse' ) . '</td><td style="width:120px">' . zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $w ) . '"><button class="button" name="do" value="air">Annulla</button>' ) . '</td></tr>'; // phpcs:ignore
				continue;
			}
			echo '<tr><td>' . esc_html( 'taped' === $show ? get_the_title( (int) $week ) . ': elenco completo' : ( 'event' === $show ? get_the_title( (int) $week ) . ': da non controllare' : $show . ', settimana ' . substr( $week, 6 ) . ' del ' . substr( $week, 0, 4 ) . ': non andata in onda' ) ) . '</td><td style="width:120px">' . zw_stats_form( '<input type="hidden" name="week" value="' . esc_attr( $w ) . '"><button class="button" name="do" value="air">Annulla</button>' ) . '</td></tr>'; // phpcs:ignore
		}
		foreach ( $fixes as $id => $text ) {
			$raw = $wpdb->get_var( $wpdb->prepare( 'SELECT raw FROM ' . zw_stats_table( 'matches' ) . ' WHERE line_id = %s LIMIT 1', $id ) ); // phpcs:ignore
			echo '<tr><td>' . esc_html( (string) $raw ) . '<br>→ <strong>' . ( '' === $text ? 'non contare' : esc_html( $text ) ) . '</strong></td><td style="width:120px">' . zw_stats_form( '<input type="hidden" name="line" value="' . esc_attr( $id ) . '"><button class="button" name="do" value="unfix">Annulla</button>' ) . '</td></tr>'; // phpcs:ignore
		}
		echo '</tbody></table>';
	}

	$find = isset( $_GET['nome'] ) ? sanitize_text_field( wp_unslash( $_GET['nome'] ) ) : ''; // phpcs:ignore
	echo '<h2>Prova un wrestler</h2><form method="get"><input type="hidden" name="page" value="zw-stats"><input type="text" name="nome" value="' . esc_attr( $find ) . '" class="regular-text" placeholder="Es. Danhausen" aria-label="Nome del wrestler"> <button class="button">Cerca</button></form>';
	if ( '' !== $find ) {
		$s = zw_stats_get( $find, true );
		if ( ! $s ) {
			echo '<p>Nessun match contato per questo nome.</p>';
		} else {
			echo $s['hold'] ? '<div class="notice notice-warning inline"><p>Il box non esce: ' . esc_html( $s['hold'] ) . '.</p></div>' : '';
			echo '<div style="max-width:760px">' . zw_stats_card( $s ) . '</div>'; // phpcs:ignore
		}
	}

	echo '<h2>Impostazioni</h2>' . zw_stats_form( // phpcs:ignore
		'<table class="form-table"><tr><th><label for="zws-mode">Box sul sito</label></th><td><select id="zws-mode" name="mode">'
		. implode( '', array_map( function ( $v, $l ) use ( $o ) {
			return '<option value="' . $v . '"' . selected( $o['mode'], $v, false ) . '>' . $l . '</option>';
		}, array( 'off', 'preview', 'on' ), array( 'Spento', 'Anteprima: li vedi solo tu', 'Visibile a tutti' ) ) )
		. '</select></td></tr><tr><th><label for="zws-start">Conta dal</label></th><td><input id="zws-start" type="date" name="start" value="' . esc_attr( $o['start'] ) . '"><p class="description">Vuoto = 1° gennaio dell’anno in corso.</p></td></tr>'
		. '<tr><th><label for="zws-min">Match minimi</label></th><td><input id="zws-min" type="number" min="1" name="min" value="' . (int) $o['min'] . '" class="small-text"></td></tr>'
		. '<tr><th><label for="zws-mail">Avvisi a</label></th><td><input id="zws-mail" type="email" name="email" value="' . esc_attr( $o['email'] ) . '" class="regular-text"><p class="description">Una volta al giorno, solo se c’è qualcosa di nuovo da controllare. Vuoto = nessuna email.</p></td></tr></table>'
		. '<button class="button button-primary" name="do" value="options">Salva e ricalcola</button>'
	);
	echo '</div>';
}
