<?php
/**
 * Archivio dei personaggi: le schede di partenza stanno in data/characters.json, quelle create o corrette dopo
 * (MCP o API) nel database, con le ultime versioni conservate. Le immagini sono PNG in uploads/zw-fanta/.
 */

defined( 'ABSPATH' ) || exit;

function zwf_seed_characters() {
	static $all = null;
	if ( null === $all ) {
		$all = json_decode( (string) file_get_contents( dirname( ZW_FANTA_FILE ) . '/data/characters.json' ), true );
		$all = is_array( $all ) ? $all : array();
	}
	return $all;
}

/** [ chiave => scheda ]: quelle salvate vincono su quelle di partenza. */
function zwf_characters() {
	$saved = (array) get_option( 'zwf_characters', array() );
	$out   = zwf_seed_characters();
	foreach ( $saved as $k => $v ) {
		if ( $v ) {
			$out[ $k ] = end( $v )['r'];
		}
	}
	return $out;
}

/** Salva una nuova versione; restano le ultime cinque. */
function zwf_save_character( $key, $recipe ) {
	$err = zwf_validate( $recipe );
	if ( $err ) {
		return new WP_Error( 'zwf_recipe', implode( ' · ', $err ), array( 'status' => 400 ) );
	}
	$saved           = (array) get_option( 'zwf_characters', array() );
	$list            = isset( $saved[ $key ] ) ? $saved[ $key ] : array();
	$list[]          = array( 't' => current_time( 'mysql' ), 'r' => $recipe );
	$saved[ $key ]   = array_slice( $list, -5 );
	update_option( 'zwf_characters', $saved, false );
	delete_option( 'zwf_world' );
	return true;
}

/** Torna alla versione precedente (o alla scheda di partenza). */
function zwf_undo_character( $key ) {
	$saved = (array) get_option( 'zwf_characters', array() );
	if ( empty( $saved[ $key ] ) ) {
		return false;
	}
	array_pop( $saved[ $key ] );
	if ( ! $saved[ $key ] ) {
		unset( $saved[ $key ] );
	}
	update_option( 'zwf_characters', $saved, false );
	delete_option( 'zwf_world' );
	return true;
}

/** Indirizzi delle immagini di un wrestler: normale, con la cintura, con i colori alternativi. Crea i file che mancano. */
function zwf_sprite( $key, $recipe, $variant = '' ) {
	static $dir = null;
	if ( null === $dir ) {
		$up  = wp_upload_dir();
		$dir = array( $up['basedir'] . '/zw-fanta', set_url_scheme( $up['baseurl'] ) . '/zw-fanta' );
		wp_mkdir_p( $dir[0] );
	}
	$engine = filemtime( __DIR__ . '/draw.php' ) . filemtime( __DIR__ . '/parts.php' ) . filemtime( __DIR__ . '/pixel.php' );
	$file   = sanitize_title( $key ) . '-' . substr( md5( $engine . wp_json_encode( $recipe ) ), 0, 8 ) . ( $variant ? "-$variant" : '' ) . '.png';
	if ( ! file_exists( "$dir[0]/$file" ) ) {
		$tmp = "$dir[0]/$file." . wp_rand() . '.tmp';
		file_put_contents( $tmp, zwf_draw( $recipe, $variant ? array( $variant => true ) : array() )->png() ); // phpcs:ignore
		rename( $tmp, "$dir[0]/$file" ); // phpcs:ignore
	}
	return "$dir[1]/$file";
}

/** La sagoma di chi non ha ancora un personaggio. */
function zwf_mystery() {
	return array( 'corpo' => 'normale', 'capelli' => array( 'stile' => 'corto', 'colore' => '#202028' ) );
}

/** Foto del wrestler prese dagli articoli del sito: le usa chi disegna. */
function zwf_photos( $name, $max = 4 ) {
	$tag  = get_term_by( 'slug', sanitize_title( $name ), 'post_tag' );
	$tag  = $tag ? $tag : get_term_by( 'name', $name, 'post_tag' );
	$args = array( 'post_type' => 'post', 'posts_per_page' => 24, 'no_found_rows' => true, 'meta_key' => '_thumbnail_id' ); // phpcs:ignore
	$args += $tag ? array( 'tag_id' => $tag->term_id ) : array( 's' => $name );
	$last = mb_strtolower( (string) preg_replace( '/^.*\s/u', '', $name ) );
	$rows = array();
	foreach ( get_posts( $args ) as $n => $p ) {
		$id = (int) get_post_thumbnail_id( $p );
		if ( $id && ! isset( $rows[ $id ] ) && ! preg_match( '/^RISULTATI/iu', $p->post_title ) ) {
			$hit         = false !== mb_strpos( mb_strtolower( $p->post_title ), $last );
			$rows[ $id ] = array( 'id' => $id, 'title' => $p->post_title, 'date' => substr( $p->post_date, 0, 10 ), 'url' => wp_get_attachment_image_url( $id, 'medium_large' ), 'sort' => ( $hit ? 0 : 100 ) + $n );
		}
	}
	usort( $rows, function ( $a, $b ) { return $a['sort'] - $b['sort']; } );
	return array_slice( $rows, 0, $max );
}
