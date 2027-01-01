<?php
/**
 * Ricerca: indice, aggiornamento e pagina dei risultati.
 *
 * L'indice si costruisce da solo in background, dagli articoli più recenti ai più vecchi.
 * Finché non è completo, la pagina dei risultati resta quella normale di WordPress.
 */

defined( 'ABSPATH' ) || exit;

require_once ZW_DIR . '/inc/find-core.php';

const ZW_FIND_VER = '1';

function zw_find_install() {
	global $wpdb;
	// L'indice si ricrea da zero: contiene solo copie di dati che stanno già in WordPress.
	$wpdb->query( 'DROP TABLE IF EXISTS ' . zw_find_table() . ', ' . zw_find_table( true ) ); // phpcs:ignore WordPress.DB
	$charset = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin';
	$wpdb->query( 'CREATE TABLE IF NOT EXISTS ' . zw_find_table() . " (
		kind char(1) NOT NULL,
		rank_no int(10) unsigned NOT NULL,
		obj_id bigint(20) unsigned NOT NULL,
		sec varchar(20) NOT NULL DEFAULT '',
		hay varchar(700) NOT NULL,
		PRIMARY KEY (kind, rank_no, obj_id),
		UNIQUE KEY obj (kind, obj_id)
	) $charset" ); // phpcs:ignore WordPress.DB
	$wpdb->query( 'CREATE TABLE IF NOT EXISTS ' . zw_find_table( true ) . " (
		kind char(1) NOT NULL,
		obj_id bigint(20) unsigned NOT NULL,
		card text NOT NULL,
		PRIMARY KEY (kind, obj_id)
	) $charset" ); // phpcs:ignore WordPress.DB
	update_option( 'zw_find_state', array( 'next' => PHP_INT_MAX, 'done' => false, 'n' => 0 ), true );
	update_option( 'zw_find_ver', ZW_FIND_VER, true );
}

function zw_find_state() {
	return (array) get_option( 'zw_find_state', array() ) + array( 'next' => 0, 'done' => false, 'n' => 0 );
}

/** L'indice è completo? */
function zw_find_ready() {
	$s = zw_find_state();
	return ZW_FIND_VER === get_option( 'zw_find_ver' ) && $s['done'];
}

add_action( 'init', function () {
	if ( ZW_FIND_VER !== get_option( 'zw_find_ver' ) ) {
		zw_find_install();
	}
	$s = zw_find_state();
	if ( ! $s['done'] && ! wp_next_scheduled( 'zw_find_build' ) ) {
		wp_schedule_single_event( time() + 5, 'zw_find_build' );
	}
	if ( ! wp_next_scheduled( 'zw_find_daily' ) ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'zw_find_daily' );
	}
}, 20 );
add_action( 'switch_theme', function () {
	wp_clear_scheduled_hook( 'zw_find_build' );
	wp_clear_scheduled_hook( 'zw_find_daily' );
	delete_option( 'zw_find_ver' ); // Tornando a questo tema, l'indice riparte aggiornato.
} );

/* ---------------------------------------------------------------------------
 * Righe dell'indice
 * ------------------------------------------------------------------------- */

/** Sezioni usate come filtri nella pagina dei risultati. */
function zw_find_sections() {
	return array( 'news' => 'Notizie', 'risultati' => 'Risultati', 'analisi' => 'Analisi', 'editoriali' => 'Editoriali', 'podcast' => 'Podcast', 'gallery' => 'Gallery', 'video' => 'Video' );
}

function zw_find_section( $post ) {
	foreach ( array( 'risultati' => 'cat_results', 'analisi' => 'cat_analysis', 'editoriali' => 'cat_editorials', 'podcast' => 'cat_podcast', 'gallery' => 'cat_gallery', 'video' => 'cat_video' ) as $key => $cat ) {
		if ( zw_in_cat( $post, $cat ) ) {
			return $key;
		}
	}
	return 'news';
}

/** Scrive un blocco di righe: [ [ kind, rank, id, sec, hay, card ], ... ]. */
function zw_find_write( $rows ) {
	global $wpdb;
	$a = array();
	$b = array();
	foreach ( $rows as $r ) {
		$a[] = $wpdb->prepare( '(%s,%d,%d,%s,%s)', $r[0], max( 0, $r[1] ), $r[2], $r[3], mb_substr( $r[4], 0, 690 ) );
		$b[] = $wpdb->prepare( '(%s,%d,%s)', $r[0], $r[2], wp_json_encode( $r[5], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}
	if ( $a ) {
		$wpdb->query( 'REPLACE INTO ' . zw_find_table() . ' (kind, rank_no, obj_id, sec, hay) VALUES ' . implode( ',', $a ) ); // phpcs:ignore WordPress.DB
		$wpdb->query( 'REPLACE INTO ' . zw_find_table( true ) . ' (kind, obj_id, card) VALUES ' . implode( ',', $b ) ); // phpcs:ignore WordPress.DB
	}
}

function zw_find_delete( $kind, $id ) {
	global $wpdb;
	$wpdb->delete( zw_find_table(), array( 'kind' => $kind, 'obj_id' => $id ) );
	$wpdb->delete( zw_find_table( true ), array( 'kind' => $kind, 'obj_id' => $id ) );
}

function zw_find_thumb( $post_id ) {
	$thumb = (int) get_post_thumbnail_id( $post_id );
	return $thumb && preg_match( '/ src="([^"]+)"/', zw_image( $thumb, 200, array( 'alt' => '' ) ), $m ) ? html_entity_decode( $m[1] ) : '';
}

function zw_find_post_row( $post ) {
	$tags   = wp_list_pluck( (array) ( get_the_tags( $post->ID ) ?: array() ), 'name' );
	$cats   = array_diff( wp_list_pluck( (array) get_the_category( $post->ID ), 'name' ), array( 'Featured', 'Senza categoria', 'Altro' ) );
	$labels = zw_post_labels( $post );
	$title  = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return array(
		'p',
		(int) get_post_time( 'U', true, $post ),
		$post->ID,
		zw_find_section( $post ),
		' ' . zw_find_norm( $title ) . ' | ' . zw_find_norm( implode( ' ', array_merge( $tags, $cats ) ) ) . ' ',
		array( 't' => $title, 'u' => get_permalink( $post ), 'i' => zw_find_thumb( $post->ID ), 's' => html_entity_decode( $labels['label'] ), 'd' => get_the_date( 'd.m.Y', $post ) ),
	);
}

function zw_find_event_row( $post ) {
	$e     = zw_event( $post );
	$ts    = $e && $e['date'] ? strtotime( $e['date'] . ' 12:00 UTC' ) : 0;
	$feds  = wp_get_post_terms( $post->ID, 'zw_federation', array( 'fields' => 'names' ) );
	$feds  = is_wp_error( $feds ) ? array() : $feds;
	$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return array( 'e', $ts, $post->ID, '', ' ' . zw_find_norm( $title ) . ' | ' . zw_find_norm( implode( ' ', $feds ) ) . ' ',
		array( 't' => $title, 'u' => get_permalink( $post ), 'i' => zw_find_thumb( $post->ID ), 'd' => $e ? $e['date_txt'] : '', 'ts' => $ts ) );
}

/** Nomi generici: utili da cercare, ma non fanno "tendenza". */
function zw_find_generic() {
	static $list = null;
	if ( null === $list ) {
		$list = array( 'wrestling', 'raw', 'monday night raw', 'smackdown', 'friday night smackdown', 'smackdown live', 'dynamite', 'collision', 'aew collision', 'youtube', 'italia', 'wwe italia', 'risultati', 'report', 'diretta', 'live', 'spoiler', 'video', 'podcast', 'ple', 'ppv' );
		foreach ( get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) ) as $c ) {
			$list[] = zw_find_norm( $c->name );
		}
		$list = array_flip( $list );
	}
	return $list;
}

function zw_find_term_row( $term, $info = '' ) {
	$name = html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$norm = zw_find_norm( $name );
	$show = mb_strtolower( $name ) === $name && preg_match( '/^[\p{L} ]{4,}$/u', $name ) ? mb_convert_case( $name, MB_CASE_TITLE, 'UTF-8' ) : $name;
	$tag  = 'post_tag' === $term->taxonomy;
	$list = zw_find_generic();
	return array( $tag ? 't' : 'c', (int) $term->count, $term->term_id, $tag && isset( $list[ $norm ] ) ? 'x' : '', ' ' . $norm . ' |',
		array_filter( array( 't' => $show, 'u' => get_term_link( $term ), 'n' => (int) $term->count, 'info' => $info ) ) );
}

/** Tag e categorie (con i numeri delle statistiche, se il plugin è attivo e visibile a tutti). */
function zw_find_index_terms() {
	global $wpdb;
	$stats = zw_find_stats();
	$hide  = zw_opt_list( 'hidden_cats' );
	$last  = 0;
	$keep  = array();
	do {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy IN ('post_tag','category') AND count > 0 AND term_id > %d ORDER BY term_id LIMIT 1000", $last ) );
		if ( ! $ids ) {
			break;
		}
		$last = (int) end( $ids );
		$rows = array();
		foreach ( get_terms( array( 'taxonomy' => array( 'post_tag', 'category' ), 'include' => $ids, 'hide_empty' => false, 'orderby' => 'none', 'update_term_meta_cache' => false ) ) as $term ) {
			if ( 'category' === $term->taxonomy && in_array( $term->slug, $hide, true ) ) {
				continue;
			}
			$key    = $stats && 'post_tag' === $term->taxonomy ? zw_stats_resolve_key( $term->name ) : '';
			$rows[] = zw_find_term_row( $term, isset( $stats[ $key ] ) ? $stats[ $key ] : '' );
			$keep[] = (int) $term->term_id;
		}
		zw_find_write( $rows );
	} while ( count( $ids ) === 1000 );
	$old = $wpdb->get_results( 'SELECT kind, obj_id FROM ' . zw_find_table() . " WHERE kind IN ('t','c')" ); // phpcs:ignore WordPress.DB
	$keep = array_flip( $keep );
	foreach ( (array) $old as $r ) {
		if ( ! isset( $keep[ (int) $r->obj_id ] ) ) {
			zw_find_delete( $r->kind, (int) $r->obj_id );
		}
	}
}

/** Riassunto delle statistiche per chi ce l'ha: [ chiave => "Nel 2027: 5 vittorie e 2 sconfitte" ]. */
function zw_find_stats() {
	global $wpdb;
	$out = array();
	if ( ! function_exists( 'zw_stats_get' ) || ! function_exists( 'zw_stats_record_text' ) || 'on' !== zw_stats_options()['mode'] ) {
		return $out;
	}
	foreach ( (array) $wpdb->get_col( 'SELECT DISTINCT wkey FROM ' . zw_stats_table( 'people' ) ) as $key ) { // phpcs:ignore WordPress.DB
		$s = zw_stats_get( $key );
		if ( $s ) {
			$out[ $key ] = zw_stats_period() . ': ' . zw_stats_record_text( $s['total'] );
		}
	}
	return $out;
}

/* ---------------------------------------------------------------------------
 * Costruzione a blocchi
 * ------------------------------------------------------------------------- */

/** Lavora per $seconds secondi e si ferma: riprende da dove era arrivata. */
function zw_find_build( $seconds = 20 ) {
	global $wpdb;
	if ( get_transient( 'zw_find_lock' ) ) {
		return zw_find_state();
	}
	set_transient( 'zw_find_lock', 1, 2 * MINUTE_IN_SECONDS );
	$end = microtime( true ) + $seconds;
	$s   = zw_find_state();
	if ( 0 === $s['n'] ) {
		zw_find_index_terms();
		if ( zw_events_active() ) {
			$rows = array();
			foreach ( get_posts( array( 'post_type' => ZW_EVENT_TYPE, 'posts_per_page' => 1000, 'post_status' => 'publish', ZW_EVENT_NO_FILTER => true ) ) as $post ) {
				$rows[] = zw_find_event_row( $post );
			}
			zw_find_write( $rows );
		}
	}
	while ( ! $s['done'] && microtime( true ) < $end && memory_get_usage() < 110 * MB_IN_BYTES ) {
		$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID < %d AND post_type = 'post' AND post_status = 'publish' ORDER BY ID DESC LIMIT 200", $s['next'] ) ) );
		if ( $ids ) {
			$posts = get_posts( array( 'post__in' => $ids, 'posts_per_page' => 200, 'orderby' => 'none', 'ignore_sticky_posts' => true, 'suppress_filters' => true ) );
			$q     = new WP_Query();
			$q->posts = $posts;
			update_post_thumbnail_cache( $q );
			zw_find_write( array_map( 'zw_find_post_row', $posts ) );
			$s['next'] = min( $ids );
			$s['n']   += count( $ids );
			foreach ( $posts as $p ) { // La memoria resta stabile anche con 100.000 articoli.
				clean_object_term_cache( $p->ID, 'post' );
				wp_cache_delete( $p->ID, 'posts' );
				wp_cache_delete( $p->ID, 'post_meta' );
			}
			$wpdb->queries = array();
		}
		$s['done'] = count( $ids ) < 200;
		update_option( 'zw_find_state', $s, true );
	}
	delete_transient( 'zw_find_lock' );
	if ( ! $s['done'] && ! wp_next_scheduled( 'zw_find_build' ) ) {
		wp_schedule_single_event( time() + 30, 'zw_find_build' );
	}
	return $s;
}
add_action( 'zw_find_build', function () {
	zw_find_build();
} );
add_action( 'zw_find_daily', 'zw_find_index_terms' ); // Numero di articoli per tag, tag nuovi e cancellati.

// Le statistiche sono cambiate: si aggiornano i numeri accanto ai nomi.
add_action( 'zw_stats_refreshed', function () {
	if ( zw_find_ready() && ! wp_next_scheduled( 'zw_find_terms' ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'zw_find_terms' );
	}
} );
add_action( 'zw_find_terms', 'zw_find_index_terms' );

/* ---------------------------------------------------------------------------
 * Aggiornamento a ogni modifica (una volta sola per articolo, a fine richiesta)
 * ------------------------------------------------------------------------- */

function zw_find_touch( $post_id ) {
	static $queue = null;
	if ( null === $queue ) {
		$queue = array();
		add_action( 'shutdown', function () use ( &$queue ) {
			foreach ( array_keys( $queue ) as $id ) {
				$post = get_post( $id );
				$kind = $post && ZW_EVENT_TYPE === $post->post_type ? 'e' : 'p';
				if ( ! $post ) {
					zw_find_delete( 'p', $id );
					zw_find_delete( 'e', $id );
				} elseif ( 'publish' !== $post->post_status ) {
					zw_find_delete( $kind, $id );
				} elseif ( 'e' === $kind ) {
					zw_find_write( array( zw_find_event_row( $post ) ) );
				} else {
					zw_find_write( array( zw_find_post_row( $post ) ) );
					$rows = array();
					foreach ( (array) ( get_the_tags( $id ) ?: array() ) as $term ) {
						$old    = zw_find_cards( 't', array( $term->term_id ) );
						$rows[] = zw_find_term_row( $term, isset( $old[ $term->term_id ]['info'] ) ? $old[ $term->term_id ]['info'] : '' );
					}
					zw_find_write( $rows );
				}
			}
		}, 5 );
	}
	$queue[ (int) $post_id ] = 1;
}
add_action( 'wp_after_insert_post', function ( $post_id, $post ) {
	if ( in_array( $post->post_type, array( 'post', ZW_EVENT_TYPE ), true ) ) {
		zw_find_touch( $post_id );
	}
}, 30, 2 );
add_action( 'deleted_post', function ( $post_id, $post = null ) {
	if ( ! $post || in_array( $post->post_type, array( 'post', ZW_EVENT_TYPE ), true ) ) {
		zw_find_touch( $post_id );
	}
}, 10, 2 );
add_action( 'set_object_terms', function ( $post_id, $terms, $tt_ids, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'post_tag', 'category', 'zw_federation' ), true ) && 'publish' === get_post_status( $post_id ) ) {
		zw_find_touch( $post_id );
	}
}, 10, 4 );
foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $zw_hook ) {
	add_action( $zw_hook, function ( $meta_id, $post_id, $key ) {
		if ( ( '_thumbnail_id' === $key || 0 === strpos( (string) $key, '_zw_event_' ) ) && 'publish' === get_post_status( $post_id ) && in_array( get_post_type( $post_id ), array( 'post', ZW_EVENT_TYPE ), true ) ) {
			zw_find_touch( $post_id );
		}
	}, 10, 3 );
}
unset( $zw_hook );
add_action( 'delete_term', function ( $term_id, $tt_id, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'post_tag', 'category' ), true ) ) {
		zw_find_delete( 'post_tag' === $taxonomy ? 't' : 'c', $term_id );
	}
}, 10, 3 );

/* ---------------------------------------------------------------------------
 * API (di riserva, se fast.php non è raggiungibile) e stato dell'indice
 * ------------------------------------------------------------------------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'zw/v1', '/find', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $request ) {
			$q = trim( (string) $request->get_param( 'q' ) );
			return new WP_REST_Response( '' === $q ? zw_find_trend() : zw_find_quick( $q ), 200, array( 'Cache-Control' => 'public, max-age=300' ) );
		},
	) );
	register_rest_route( 'zw/v1', '/find/index', array(
		'methods'             => array( 'GET', 'POST' ),
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( WP_REST_Request $request ) {
			if ( 'POST' === $request->get_method() ) {
				if ( $request->get_param( 'reset' ) ) {
					zw_find_install();
				}
				zw_find_build( 20 );
			}
			return zw_find_state();
		},
	) );
} );

/* ---------------------------------------------------------------------------
 * Pagina dei risultati
 * ------------------------------------------------------------------------- */

/** Filtro scelto nella pagina dei risultati ('' = tutto). */
function zw_find_filter() {
	$sec = isset( $_GET['sez'] ) && is_string( $_GET['sez'] ) ? sanitize_key( $_GET['sez'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return isset( zw_find_sections()[ $sec ] ) ? $sec : '';
}

// I risultati arrivano dall'indice: niente lettura del testo di tutto l'archivio.
add_filter( 'posts_pre_query', function ( $posts, $query ) {
	if ( null !== $posts || is_admin() || ! $query->is_main_query() || ! $query->is_search() || $query->is_feed() || ! zw_find_ready() ) {
		return $posts;
	}
	global $wpdb;
	$found  = zw_find_posts( (string) $query->get( 's' ), 1 );
	$where  = "kind = 'p' AND " . zw_find_where( $found['tokens'] );
	$counts = array();
	foreach ( (array) $wpdb->get_results( 'SELECT sec, COUNT(*) n FROM ' . zw_find_table() . " WHERE $where GROUP BY sec" ) as $r ) { // phpcs:ignore WordPress.DB
		$counts[ $r->sec ] = (int) $r->n;
	}
	$sec   = zw_find_filter();
	$total = $sec ? ( isset( $counts[ $sec ] ) ? $counts[ $sec ] : 0 ) : array_sum( $counts );
	$per   = max( 1, (int) $query->get( 'posts_per_page' ) );
	$page  = max( 1, (int) $query->get( 'paged' ) );
	$where .= $sec ? $wpdb->prepare( ' AND sec = %s', $sec ) : '';
	$ids   = $wpdb->get_col( 'SELECT obj_id FROM ' . zw_find_table() . " WHERE $where ORDER BY rank_no DESC LIMIT " . ( ( $page - 1 ) * $per ) . ", $per" ); // phpcs:ignore WordPress.DB

	$query->found_posts   = $total;
	$query->max_num_pages = (int) ceil( $total / $per );
	$query->zw_find       = array( 'counts' => $counts, 'fixed' => $found['fixed'], 'tokens' => $found['tokens'] );
	return $ids ? zw_posts( array( 'post__in' => array_map( 'intval', $ids ), 'orderby' => 'post__in', 'posts_per_page' => $per ) ) : array();
}, 10, 2 );
