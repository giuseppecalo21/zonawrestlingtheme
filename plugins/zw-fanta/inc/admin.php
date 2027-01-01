<?php
/**
 * Strumenti → FANTA ZW: stato, modalità, esclusi.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_management_page( 'FANTA ZW', 'FANTA ZW', 'manage_options', 'zw-fanta', 'zwf_admin_page' );
} );

function zwf_admin_page() {
	if ( ! zwf_ready() ) {
		echo '<div class="wrap"><h1>FANTA ZW</h1><p>Serve il plugin ZW Statistiche attivo: i punti si calcolano dai suoi dati.</p></div>';
		return;
	}
	if ( isset( $_POST['zwf'] ) && check_admin_referer( 'zwf' ) ) {
		$in = wp_unslash( $_POST['zwf'] ); // phpcs:ignore
		zwf_admin_do( 'options', array( 'mode' => $in['mode'], 'start' => $in['start'], 'season' => $in['season'], 'exclude' => $in['exclude'], 'feds' => isset( $in['feds'] ) ? (array) $in['feds'] : array(), 'floor' => null ) );
		echo '<div class="notice notice-success"><p>Salvato.</p></div>';
	}
	$s = zwf_admin_do( 'status', array() );
	$o = $s['options'];
	echo '<div class="wrap"><h1>FANTA ZW</h1><p>Giocatori: <b>' . (int) $s['players'] . '</b> · Roster: <b>' . (int) $s['roster'] . '</b> · Settimana in corso: <b>' . esc_html( $s['live'] ) . '</b>' . ( $s['final'] ? ' (chiusa)' : ' (punti provvisori)' ) . '</p>';
	echo '<p>Senza personaggio (sagoma misteriosa): ' . esc_html( $s['missing'] ? implode( ', ', $s['missing'] ) : 'nessuno' ) . '</p><form method="post">';
	wp_nonce_field( 'zwf' );
	echo '<table class="form-table"><tr><th>Visibilità</th><td><select name="zwf[mode]">';
	foreach ( array( 'off' => 'Spento', 'preview' => 'Anteprima: solo la redazione', 'on' => 'Aperto a tutti' ) as $k => $t ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $o['mode'], $k, false ) . '>' . esc_html( $t ) . '</option>';
	}
	echo '</select></td></tr><tr><th>Prima settimana che conta</th><td><input name="zwf[start]" value="' . esc_attr( $o['start'] ) . '" pattern="\d{4}-W\d{2}"></td></tr>';
	echo '<tr><th>Nome della stagione</th><td><input name="zwf[season]" value="' . esc_attr( $o['season'] ) . '"><p class="description">Cambiando il nome comincia una stagione nuova: la classifica riparte da zero; album, gettoni e cinture restano.</p></td></tr><tr><th>Federazioni</th><td>';
	foreach ( array( 'WWE', 'AEW' ) as $fed ) {
		echo '<label><input type="checkbox" name="zwf[feds][]" value="' . esc_attr( $fed ) . '"' . checked( in_array( $fed, $o['feds'], true ), true, false ) . '> ' . esc_html( $fed ) . '</label> ';
	}
	echo '</td></tr><tr><th>Wrestler esclusi<br><small>uno per riga</small></th><td><textarea name="zwf[exclude]" rows="5" cols="40">' . esc_textarea( implode( "\n", $o['exclude'] ) ) . '</textarea></td></tr></table>';
	submit_button( 'Salva' );
	echo '</form><p>La pagina del gioco è una pagina normale con dentro <code>[zw_fanta]</code>.</p></div>';
}
