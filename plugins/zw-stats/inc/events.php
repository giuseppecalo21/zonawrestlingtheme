<?php
/**
 * Eventi WWE e AEW presi dal calendario del sito (ZW Events Calendar).
 */

defined( 'ABSPATH' ) || exit;

/** [ [ id, fed, title, date ] ] dei grandi eventi. Lettura diretta: il calendario può nascondere gli eventi passati dalle query normali. */
function zw_stats_calendar() {
	global $wpdb;
	if ( ! post_type_exists( 'zw_event' ) || ! taxonomy_exists( 'zw_federation' ) ) {
		return array();
	}
	$rows = $wpdb->get_results( // phpcs:ignore
		"SELECT DISTINCT p.ID, p.post_title, m.meta_value AS day, t.slug
		FROM {$wpdb->posts} p
		JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_zw_event_date'
		JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
		JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'zw_federation'
		JOIN {$wpdb->terms} t ON t.term_id = x.term_id
		WHERE p.post_type = 'zw_event' AND p.post_status = 'publish' AND t.slug IN ('wwe', 'aew')
		ORDER BY m.meta_value, p.ID"
	);
	$out = array();
	foreach ( $rows as $r ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r->day ) ) {
			continue;
		}
		$fed   = strtoupper( $r->slug );
		$title = zw_stats_clean( $r->post_title );
		// Stesse esclusioni dei risultati: live event, Evolve e simili non si contano; gli speciali degli show settimanali hanno già il loro controllo.
		$show = zw_stats_show( 'RISULTATI: ' . ( preg_match( '/\b' . $fed . '\b/u', $title ) ? '' : $fed . ' ' ) . $title );
		if ( $show && ! empty( $show['special'] ) ) {
			$out[] = array( 'id' => (int) $r->ID, 'fed' => $fed, 'title' => $title, 'date' => $r->day );
		}
	}
	return $out;
}

// Un evento aggiunto o spostato cambia subito lo stato dei dati.
add_action( 'wp_after_insert_post', function ( $post_id, $post ) {
	if ( 'zw_event' === $post->post_type && ! wp_is_post_revision( $post_id ) ) {
		zw_stats_refresh_health();
	}
}, 30, 2 );
