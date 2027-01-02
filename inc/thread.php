<?php
/**
 * «La storia fin qui»: riquadro con le tappe di una rivalità già raccontate dal sito.
 * La scelta è in thread-core.php; qui ci sono ricerca degli articoli, HTML e riquadro in bacheca.
 */

defined( 'ABSPATH' ) || exit;

require_once ZW_DIR . '/inc/thread-core.php';

/** Categorie (e sottocategorie) che non danno tappe e non mostrano il riquadro. */
function zw_thread_excluded_cats() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array();
		foreach ( apply_filters( 'zw_thread_excluded_cats', array( 'risultati', 'videonews', 'gallery', 'podcast', 'editoriali', 'blog', 'show-analysis', 'italia', 'news-italia' ) ) as $slug ) {
			$term = get_category_by_slug( $slug );
			if ( $term ) {
				$ids = array_merge( $ids, array( (int) $term->term_id ), array_map( 'intval', (array) get_term_children( $term->term_id, 'category' ) ) );
			}
		}
		$ids = array_unique( $ids );
	}
	return $ids;
}

function zw_thread_data( $post ) {
	$tags = array();
	foreach ( (array) get_the_tags( $post ) as $tag ) {
		if ( $tag instanceof WP_Term ) {
			$tags[ $tag->term_id ] = $tag->name;
		}
	}
	return array(
		'id'    => (int) $post->ID,
		'date'  => $post->post_date,
		'title' => $post->post_title,
		'tags'  => $tags,
		'skip'  => (bool) array_intersect( zw_thread_excluded_cats(), wp_get_post_categories( $post->ID ) ),
	);
}

/**
 * Storia di un articolo: [ 'names' => [ nome, nome ], 'steps' => tappe ] oppure null.
 * Con $all = true ignora le scelte fatte in bacheca (serve al riquadro dell'editor).
 */
function zw_thread( $post = null, $all = false ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type || ( ! $all && get_post_meta( $post->ID, 'zw_thread_off', true ) ) || zw_is_live( $post->ID ) ) {
		return null;
	}
	$data = zw_thread_data( $post );
	if ( $data['skip'] ) {
		return null;
	}
	$hidden = $all ? array() : array_map( 'intval', (array) get_post_meta( $post->ID, 'zw_thread_skip', true ) );
	foreach ( zw_thread_pairs( zw_thread_people( $data['title'], $data['tags'] ) ) as $pair ) {
		$query = new WP_Query( array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'tag__and'               => $pair,
			'posts_per_page'         => 80,
			'post__not_in'           => array( $post->ID ),
			'date_query'             => array( array( 'after' => gmdate( 'Y-m-d', strtotime( $post->post_date ) - ZW_THREAD_DAYS * DAY_IN_SECONDS ), 'before' => $post->post_date ) ),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
		) );
		$names  = array( $data['tags'][ $pair[0] ], $data['tags'][ $pair[1] ] );
		$steps  = zw_thread_steps( $data, $names, array_map( 'zw_thread_data', $query->posts ) );
		if ( $steps ) {
			$steps = array_values( array_filter( $steps, function ( $s ) use ( $hidden ) {
				return ! in_array( $s['id'], $hidden, true );
			} ) );
			// Tolte a mano troppe tappe: con una sola non è più una storia.
			return count( $steps ) < 2 ? null : array(
				'names' => array_map( function ( $n ) use ( $data ) {
					return zw_thread_name( $n, $data['title'] );
				}, $names ),
				'steps' => $steps,
			);
		}
	}
	return null;
}

/** Nome da mostrare: come è scritto nel titolo, se c'è per intero (i tag sono spesso tutti maiuscoli o minuscoli). */
function zw_thread_name( $name, $title ) {
	$name  = html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
	$regex = preg_replace( "/['’]/u", "['’]", preg_quote( $name, '/' ) );
	if ( preg_match( '/' . $regex . '/iu', html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ), $m ) ) {
		return $m[0];
	}
	$upper = mb_strtoupper( $name, 'UTF-8' ) === $name;
	return ( $upper && mb_strlen( $name ) > 4 ) || mb_strtolower( $name, 'UTF-8' ) === $name ? mb_convert_case( $name, MB_CASE_TITLE, 'UTF-8' ) : $name;
}

/** HTML del riquadro, o stringa vuota. */
function zw_thread_box( $post = null ) {
	$thread = zw_thread( $post );
	if ( ! $thread ) {
		return '';
	}
	$html = '<section class="zw-thread" aria-labelledby="storia-fin-qui"><h2 id="storia-fin-qui" class="zw-thread-title">La storia fin qui</h2><p class="zw-thread-names">' . esc_html( implode( ' e ', $thread['names'] ) ) . '</p><ol>';
	foreach ( $thread['steps'] as $s ) {
		$title = preg_replace( '/^[A-Z][A-Z0-9 ]{1,16}:\s+/u', '', get_the_title( $s['id'] ) );
		$title = mb_strtoupper( mb_substr( $title, 0, 1 ) ) . mb_substr( $title, 1 );
		$html .= '<li><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $s['id'] ) ) . '">' . esc_html( mb_strtolower( get_the_date( 'j F', $s['id'] ) ) ) . '</time><a href="' . esc_url( get_permalink( $s['id'] ) ) . '">' . esc_html( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) . '</a></li>';
	}
	return $html . '<li class="is-now"><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $post ) ) . '">' . esc_html( mb_strtolower( get_the_date( 'j F', $post ) ) ) . '</time><span>L’articolo che stai leggendo</span></li></ol></section>';
}

/* Bacheca: si vede quali tappe ha trovato il tema, se ne può togliere qualcuna o spegnere il riquadro. */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'zw_thread_box', 'La storia fin qui', 'zw_thread_metabox', 'post', 'side' );
} );

function zw_thread_metabox( $post ) {
	wp_nonce_field( 'zw_thread_save', 'zw_thread_nonce' );
	$thread = zw_thread( $post, true );
	$hidden = array_map( 'intval', (array) get_post_meta( $post->ID, 'zw_thread_skip', true ) );
	if ( $thread ) {
		echo '<p>' . esc_html( implode( ' e ', $thread['names'] ) ) . '. Togli la spunta alle tappe che non c’entrano.</p>';
		foreach ( $thread['steps'] as $s ) {
			printf( '<input type="hidden" name="zw_thread_seen[]" value="%1$d" /><p><label><input type="checkbox" name="zw_thread_keep[]" value="%1$d" %2$s /> <strong>%3$s</strong> %4$s</label></p>', (int) $s['id'], checked( in_array( $s['id'], $hidden, true ), false, false ), esc_html( get_the_date( 'j M', $s['id'] ) ), esc_html( get_the_title( $s['id'] ) ) );
		}
	} else {
		echo '<p>Nessuna storia trovata. Il riquadro compare da solo quando nel titolo ci sono due nomi, presenti anche fra i tag, con almeno tre articoli precedenti. Dopo aver cambiato titolo o tag, salva e ricarica la pagina.</p>';
	}
	printf( '<p><label><input type="checkbox" name="zw_thread_off" value="1" %s /> Non mostrare il riquadro in questo articolo</label></p>', checked( (bool) get_post_meta( $post->ID, 'zw_thread_off', true ), true, false ) );
}

add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['zw_thread_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zw_thread_nonce'] ) ), 'zw_thread_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( empty( $_POST['zw_thread_off'] ) ) {
		delete_post_meta( $post_id, 'zw_thread_off' );
	} else {
		update_post_meta( $post_id, 'zw_thread_off', 1 );
	}
	if ( isset( $_POST['zw_thread_seen'] ) ) {
		$seen = array_map( 'absint', (array) $_POST['zw_thread_seen'] );
		$keep = isset( $_POST['zw_thread_keep'] ) ? array_map( 'absint', (array) $_POST['zw_thread_keep'] ) : array();
		$skip = array_values( array_diff( $seen, $keep ) );
		if ( $skip ) {
			update_post_meta( $post_id, 'zw_thread_skip', $skip );
		} else {
			delete_post_meta( $post_id, 'zw_thread_skip' );
		}
	}
} );
