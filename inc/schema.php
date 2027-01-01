<?php
/**
 * Dati strutturati (JSON-LD). Li scrive tutti il tema, in un solo blocco per pagina:
 *
 * - Home: NewsMediaOrganization (la testata) e WebSite (nome del sito).
 * - Articoli: NewsArticle e BreadcrumbList; in più Review della puntata per le analisi
 *   con voto e VideoObject per i video.
 * - Dirette: come gli articoli, più il LiveBlogPosting del plugin WP Wrestling Live.
 * - Autori: ProfilePage e BreadcrumbList.
 * - Eventi: SportsEvent (solo se si conosce il luogo) e BreadcrumbList.
 * - Categorie, tag, calendario, federazioni e pagine: solo BreadcrumbList.
 *
 * Regola: niente informazioni che possono diventare false senza che nessuno se ne accorga
 * (federazione di un wrestler, ruolo di un autore, evento "confermato"). Se un dato non è
 * certo non si scrive. Le decisioni, con i motivi, sono in CLAUDE.md.
 *
 * Il NewsArticle del plugin Gemini/SEO viene tolto dalla pagina: lo sostituisce quello del
 * tema. Con Yoast, Rank Math, SEOPress o All in One SEO attivi il tema si fa da parte.
 * Ogni blocco si può spegnere o modificare con il filtro 'zw_schema_graph'.
 */

defined( 'ABSPATH' ) || exit;

function zw_schema_text( $text ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/* ---------------------------------------------------------------------------
 * Testata e autori
 * ------------------------------------------------------------------------- */

/**
 * Logo per Google: dev'essere leggibile su fondo bianco, quindi non è quello della
 * testata del sito (bianco). Personalizza → Zona Wrestling → Social e Google; senza
 * un'immagine scelta lì si usa il bollo su fondo nero già in uso come icona del sito.
 */
function zw_schema_logo() {
	$id   = (int) zw_opt( 'schema_logo' );
	$logo = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( ! $logo ) {
		$logo = array( ZW_URI . '/assets/img/logo-testata.png', 152, 152 );
	}
	return array( '@type' => 'ImageObject', 'url' => $logo[0], 'width' => (int) $logo[1], 'height' => (int) $logo[2] );
}

/** La testata: completa in home, ridotta all'essenziale come editore degli articoli. */
function zw_schema_organization( $full = false ) {
	$org = array(
		'@type' => 'NewsMediaOrganization',
		'@id'   => home_url( '/#organization' ),
		'name'  => zw_schema_text( get_bloginfo( 'name' ) ),
		'url'   => home_url( '/' ),
		'logo'  => zw_schema_logo(),
	);
	if ( $full ) {
		$org['foundingDate'] = '2004';
		$same_as = array_values( wp_list_pluck( zw_social_links(), 'url' ) );
		if ( $same_as ) {
			$org['sameAs'] = $same_as;
		}
	}
	return $org;
}

/** Firme collettive, come «Redazione di Zona Wrestling»: per Google sono organizzazioni, non persone. */
function zw_schema_is_team( $user_id ) {
	return in_array( get_the_author_meta( 'user_nicename', $user_id ), zw_opt_list( 'team_authors' ), true );
}

/** Autore: nome e pagina; con $full anche biografia, foto vera e profili social. */
function zw_schema_author( $user_id, $full = false ) {
	$url    = get_author_posts_url( $user_id );
	$author = array(
		'@type' => zw_schema_is_team( $user_id ) ? 'Organization' : 'Person',
		'@id'   => $url . '#author',
		'name'  => zw_schema_text( get_the_author_meta( 'display_name', $user_id ) ),
		'url'   => $url,
	);
	if ( ! $full ) {
		return $author;
	}
	$bio = zw_schema_text( get_the_author_meta( 'description', $user_id ) );
	if ( $bio ) {
		$author['description'] = $bio;
	}
	// Google non vuole immagini segnaposto. Da Gravatar non si può sapere se la foto è
	// vera o è la sagoma predefinita: si indicano solo le foto caricate sul sito.
	$avatar = (string) get_avatar_url( $user_id, array( 'size' => 256 ) );
	if ( $avatar && false === stripos( $avatar, 'gravatar.com' ) ) {
		$author['image'] = $avatar;
	}
	$same_as = array_values( zw_author_socials( $user_id ) );
	$website = trim( (string) get_the_author_meta( 'user_url', $user_id ) );
	if ( $website ) {
		$same_as[] = $website;
	}
	if ( $same_as ) {
		$author['sameAs'] = array_values( array_unique( $same_as ) );
	}
	return $author;
}

/* ---------------------------------------------------------------------------
 * Articolo, recensione, video, evento, percorso
 * ------------------------------------------------------------------------- */

function zw_schema_article( $post ) {
	$labels  = zw_post_labels( $post );
	$url     = get_permalink( $post );
	$article = array(
		'@type'            => 'NewsArticle',
		'@id'              => $url . '#article',
		'headline'         => zw_schema_text( get_the_title( $post ) ),
		'description'      => zw_seo_description( $post ),
		'datePublished'    => get_the_date( 'c', $post ),
		'dateModified'     => get_the_modified_date( 'c', $post ),
		'mainEntityOfPage' => $url,
		'url'              => $url,
		'inLanguage'       => 'it-IT',
		'author'           => array( zw_schema_author( (int) $post->post_author ) ),
		'publisher'        => zw_schema_organization(),
	);
	$image = zw_seo_image( get_post_thumbnail_id( $post ) );
	if ( $image ) {
		$article['image'] = array( '@type' => 'ImageObject', 'url' => $image[0], 'width' => $image[1], 'height' => $image[2] );
	}
	if ( $labels['label'] ) {
		$article['articleSection'] = zw_schema_text( $labels['label'] );
	}
	// "In breve" e fonti scritti dalla redazione.
	$points = zw_in_breve( $post );
	if ( $points ) {
		$article['abstract'] = implode( ' ', $points );
	}
	foreach ( zw_sources( $post ) as $source ) {
		$article['citation'][] = array_filter( array( '@type' => 'CreativeWork', 'name' => $source['name'], 'url' => $source['url'] ) );
	}
	return array_filter( $article );
}

/**
 * Puntata analizzata, ricavata dal titolo: programma e data devono starci all'inizio
 * ("Raw 23.09.2019 Sharing is caring!"). Il programma dev'essere una sottocategoria di
 * Show Analysis e la data plausibile rispetto all'uscita dell'articolo; nel dubbio null.
 *
 * @return array|null [ name, series ]
 */
function zw_review_episode( $post ) {
	$analysis = zw_cat_id( 'cat_analysis' );
	$title    = zw_schema_text( get_the_title( $post ) );
	$date     = '(\d{1,2})[.\/](\d{1,2})[.\/](\d{4}|\d{2})(?!\d)';
	if ( ! $analysis || ! zw_in_cat( $post, 'cat_analysis' )
		|| 1 !== preg_match_all( '/' . $date . '/u', $title )
		|| ! preg_match( '/^(\D.{1,29}?)\s+' . $date . '/u', $title, $m ) ) {
		return null;
	}
	$year = 2 === strlen( $m[4] ) ? 2000 + (int) $m[4] : (int) $m[4];
	if ( ! checkdate( (int) $m[3], (int) $m[2], $year ) ) {
		return null;
	}
	$days = ( strtotime( get_the_date( 'Y-m-d', $post ) ) - gmmktime( 0, 0, 0, (int) $m[3], (int) $m[2], $year ) ) / DAY_IN_SECONDS;
	if ( $days < -1 || $days > 60 ) {
		return null; // Probabile refuso nella data.
	}
	$flat = function ( $text ) {
		return preg_replace( '/[^a-z0-9]/', '', strtolower( remove_accents( zw_schema_text( $text ) ) ) );
	};
	foreach ( get_terms( array( 'taxonomy' => 'category', 'parent' => $analysis, 'hide_empty' => false ) ) as $show ) {
		if ( false !== strpos( $flat( $m[1] ), $flat( $show->name ) ) ) {
			return array( 'name' => sprintf( '%s %02d.%02d.%d', $m[1], $m[2], $m[3], $year ), 'series' => $m[1] );
		}
	}
	return null;
}

/** Voto di un'analisi come recensione della puntata. */
function zw_schema_review( $post ) {
	$review  = zw_review( $post->ID );
	$episode = $review ? zw_review_episode( $post ) : null;
	if ( ! $episode ) {
		return null;
	}
	return array(
		'@type'         => 'Review',
		'@id'           => get_permalink( $post ) . '#review',
		'url'           => get_permalink( $post ),
		'name'          => zw_schema_text( get_the_title( $post ) ),
		'datePublished' => get_the_date( 'c', $post ),
		'author'        => zw_schema_author( (int) $post->post_author ),
		'itemReviewed'  => array(
			'@type'        => 'Episode',
			'name'         => $episode['name'],
			'partOfSeries' => array( '@type' => 'TVSeries', 'name' => $episode['series'] ),
		),
		'reviewRating'  => array(
			'@type'       => 'Rating',
			'ratingValue' => $review['total'],
			'bestRating'  => $review['max'],
			'worstRating' => 0,
		),
	);
}

/**
 * Video dell'articolo, attribuito al canale che l'ha pubblicato e con la sua data.
 * La data è obbligatoria per Google: se il servizio non la comunica il video non si
 * dichiara, perché quella dell'articolo sarebbe un'altra cosa.
 */
function zw_schema_video( $post ) {
	$video = zw_is_video_post( $post ) ? zw_video_from_raw( $post->post_content ) : null;
	if ( ! $video ) {
		return null;
	}
	$own    = 'file' === $video['provider'];
	$info   = zw_video_info( $post->ID, $video );
	$date   = $own ? get_the_date( 'c', $post ) : ( isset( $info['upload'] ) ? $info['upload'] : '' );
	$poster = zw_video_poster( $post, $video );
	if ( ! $date || ! $poster ) {
		return null;
	}
	$title = zw_schema_text( get_the_title( $post ) );
	$desc  = zw_seo_description( $post );
	$data  = array(
		'@type'        => 'VideoObject',
		'@id'          => get_permalink( $post ) . '#video',
		'name'         => $title,
		'description'  => $desc ? $desc : $title,
		'uploadDate'   => $date,
		'thumbnailUrl' => array( $poster ),
	);
	if ( $own ) {
		$data['contentUrl'] = $video['src'];
	} else {
		$data['embedUrl'] = zw_video_embed_url( $video, false );
	}
	if ( ! empty( $info['duration'] ) ) {
		$data['duration'] = zw_video_duration_iso( $info['duration'] );
	}
	if ( ! empty( $info['author'] ) ) {
		$data['creator'] = array_filter( array( '@type' => 'Organization', 'name' => $info['author'], 'url' => isset( $info['author_url'] ) ? $info['author_url'] : '' ) );
	}
	return $data;
}

/**
 * Evento. Senza un luogo Google lo considera non valido, quindi non si stampa. Lo stato
 * (confermato, rinviato…) non c'è: nessuno lo aggiornerebbe.
 */
function zw_schema_event( $post ) {
	$event = zw_event( $post );
	if ( ! $event || ! $event['date'] || ( ! $event['venue'] && ! $event['city'] ) ) {
		return null;
	}
	$data  = array(
		'@type'       => 'SportsEvent',
		'@id'         => $event['url'] . '#event',
		'name'        => zw_schema_text( $event['title'] ),
		'url'         => $event['url'],
		'description' => zw_seo_description( $post ),
		'startDate'   => $event['start'] ? $event['start'] : $event['date'],
		'sport'       => 'Professional wrestling',
		'location'    => array(
			'@type'   => 'Place',
			'name'    => zw_schema_text( $event['venue'] ? $event['venue'] : $event['city'] ),
			'address' => zw_schema_text( $event['city'] ? $event['city'] : $event['venue'] ),
		),
	);
	$image = zw_seo_image( $event['thumb'] );
	if ( $image ) {
		$data['image'] = array( $image[0] );
	}
	foreach ( $event['feds'] as $fed ) {
		if ( in_array( $fed->slug, zw_opt_list( 'not_feds' ), true ) ) {
			continue; // «Show italiani» raccoglie federazioni diverse: non organizza nulla.
		}
		$data['organizer'][] = array( '@type' => 'Organization', 'name' => zw_schema_text( $fed->name ) );
	}
	// Evento concluso: l'articolo con i risultati collegato nel testo dalla redazione.
	$results = 'past' === zw_event_status( $event ) ? zw_event_results( $event['id'] ) : null;
	if ( $results && $results['post'] ) {
		$data['subjectOf'] = array(
			'@type'         => 'NewsArticle',
			'headline'      => zw_schema_text( get_the_title( $results['post'] ) ),
			'url'           => get_permalink( $results['post'] ),
			'datePublished' => get_the_date( 'c', $results['post'] ),
		);
	}
	return array_filter( $data );
}

/** Percorso della pagina corrente: lo stesso mostrato ai lettori, più la pagina stessa. */
function zw_schema_breadcrumb() {
	$current = zw_breadcrumb_current();
	if ( ! $current ) {
		return null;
	}
	$items = array();
	foreach ( array_merge( zw_breadcrumb(), array( $current ) ) as $i => $crumb ) {
		$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => zw_schema_text( $crumb['name'] ), 'item' => $crumb['url'] );
	}
	return array( '@type' => 'BreadcrumbList', 'itemListElement' => $items );
}

/* ---------------------------------------------------------------------------
 * Stampa
 * ------------------------------------------------------------------------- */

/** Il JSON-LD della pagina corrente: elenco di nodi (vuoto se non serve nulla). */
function zw_schema_graph() {
	$graph = array();
	if ( is_front_page() ) {
		if ( ! is_paged() ) {
			$graph[] = zw_schema_organization( true );
			$graph[] = array(
				'@type'         => 'WebSite',
				'@id'           => home_url( '/#website' ),
				'url'           => home_url( '/' ),
				'name'          => zw_schema_text( get_bloginfo( 'name' ) ),
				'alternateName' => preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
				'inLanguage'    => 'it-IT',
				'publisher'     => array( '@id' => home_url( '/#organization' ) ),
			);
		}
	} else {
		if ( is_singular( 'post' ) ) {
			$post    = get_queried_object();
			$graph[] = zw_schema_article( $post );
			$graph[] = zw_schema_review( $post );
			$graph[] = zw_schema_video( $post );
		} elseif ( is_singular( ZW_EVENT_TYPE ) ) {
			$graph[] = zw_schema_event( get_queried_object() );
		} elseif ( is_author() && ! is_paged() ) {
			$user_id = (int) get_queried_object_id();
			$graph[] = array(
				'@type'      => 'ProfilePage',
				'url'        => get_author_posts_url( $user_id ),
				'mainEntity' => zw_schema_author( $user_id, true ),
			);
		}
		$graph[] = zw_schema_breadcrumb();
	}
	return apply_filters( 'zw_schema_graph', array_values( array_filter( $graph ) ) );
}

/*
 * Toglie dall'<head> l'articolo stampato da un plugin: quello valido è del tema. La cronaca
 * delle dirette (LiveBlogPosting) resta al plugin WP Wrestling Live, l'unico a conoscere gli
 * aggiornamenti: si sistemano solo la testata (il suo logo può essere vuoto) e la descrizione.
 */
add_filter( 'zw_head_html', function ( $head ) {
	if ( ! is_singular( 'post' ) || zw_seo_plugin_active() ) {
		return $head;
	}
	$out = preg_replace_callback( '#<script\b[^>]*application/ld\+json[^>]*>(.*?)</script>\s*#is', function ( $m ) {
		$data = json_decode( trim( $m[1] ), true );
		$type = is_array( $data ) && isset( $data['@type'] ) ? (array) $data['@type'] : array();
		if ( in_array( 'LiveBlogPosting', $type, true ) ) {
			$data['publisher']   = zw_schema_organization();
			$data['description'] = zw_schema_text( isset( $data['description'] ) ? $data['description'] : '' );
			$json                = wp_json_encode( array_filter( $data ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
			return $json ? '<script type="application/ld+json">' . $json . "</script>\n" : $m[0];
		}
		return array_intersect( $type, array( 'NewsArticle', 'Article', 'BlogPosting' ) ) ? '' : $m[0];
	}, $head );
	return null === $out ? $head : $out;
} );

add_action( 'zw_head_missing', function () {
	$graph = zw_seo_plugin_active() ? array() : zw_schema_graph();
	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
	}
}, 20 );
