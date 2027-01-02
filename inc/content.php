<?php
/**
 * Testo dell'articolo, tempo di lettura, condivisione, breadcrumb, podcast.
 */

defined( 'ABSPATH' ) || exit;

/** Minuti di lettura stimati (200 parole al minuto). */
function zw_reading_time( $post = null ) {
	$post  = get_post( $post );
	$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) round( $words / 200 ) );
}

/** Riquadro "In breve", in cima al testo (lo mette al suo posto layout.php). */
function zw_in_breve_box() {
	$points = zw_in_breve();
	if ( ! $points ) {
		return '';
	}
	$box = '<section aria-label="In breve" class="zw-in-breve not-prose bg-white rounded-[22px] nf-shadow-light p-5 sm:p-6 mb-8"><div class="flex items-center gap-2.5 mb-4"><span class="w-2.5 h-6 rounded-full bg-zw-red inline-block nf-red-glow"></span><h2 class="font-sofia font-black text-xl text-zw-ink tracking-tight" style="margin:0">In breve</h2></div><ol class="space-y-3" style="list-style:none;padding:0;margin:0">';
	foreach ( $points as $i => $point ) {
		$box .= sprintf( '<li class="flex gap-3.5" style="margin:0 0 .7rem"><span class="font-sofia font-black text-lg text-zw-red leading-none pt-0.5">%02d</span><span class="text-sm sm:text-[15px] text-zw-ink font-medium leading-snug">%s</span></li>', $i + 1, esc_html( $point ) );
	}
	return $box . '</ol></section>';
}

// Valutazione (se presente) in fondo al testo. Fuori dalla regia (pagine dei video) anche «In breve» si mette qui.
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	return ( empty( $GLOBALS['zw_article_layout'] ) ? zw_in_breve_box() : '' ) . $content . zw_review_box();
}, 20 );

// Video incorporati sempre in 16:9 e mai più larghi della colonna.
add_filter( 'embed_oembed_html', function ( $html, $url ) {
	if ( preg_match( '#(youtube\.com|youtu\.be|vimeo\.com|dailymotion\.com|twitch\.tv)#i', (string) $url ) && false === strpos( $html, 'zw-video-wrap' ) ) {
		return '<div class="zw-video-wrap">' . $html . '</div>';
	}
	return $html;
}, 10, 2 );

/*
 * YouTube nel testo: al posto del player (centinaia di KB di script, pesanti per l'INP)
 * c'è la copertina con il tasto play; il player vero si carica al clic, nello stesso
 * riquadro 16:9 (nessuno spostamento della pagina). Vale per ogni iframe di YouTube:
 * blocco embed, oEmbed e iframe incollati negli articoli vecchi. Senza JavaScript resta
 * il link al video. Gli articoli video hanno già il loro player grande e restano esclusi.
 */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_singular() || false === stripos( $content, 'youtube' ) ) {
		return $content;
	}
	if ( function_exists( 'zw_is_video_post' ) && zw_is_video_post( get_post() ) ) {
		return $content;
	}
	return preg_replace_callback( '#<iframe\b[^>]*\bsrc=["\']([^"\']*(?:youtube\.com|youtube-nocookie\.com)/embed/([A-Za-z0-9_-]{11})[^"\']*)["\'][^>]*>\s*</iframe>#i', 'zw_youtube_facade', $content );
}, 30 );

/** Copertina cliccabile al posto di un iframe di YouTube (callback di preg_replace_callback). */
function zw_youtube_facade( $m ) {
	$src   = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
	$src   = 0 === strpos( $src, '//' ) ? 'https:' . $src : $src;
	$id    = $m[2];
	$title = preg_match( '#\btitle=["\']([^"\']*)["\']#i', $m[0], $t ) ? html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) : 'Video';
	return sprintf(
		'<span class="zw-yt" data-zw-player="%1$s" data-title="%2$s"><button type="button" aria-label="%3$s"><img src="https://i.ytimg.com/vi/%4$s/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" decoding="async" /><span class="zw-yt-play" aria-hidden="true"></span></button><noscript><a href="https://www.youtube.com/watch?v=%4$s">%2$s</a></noscript></span>',
		esc_url( add_query_arg( 'autoplay', '1', $src ) ),
		esc_attr( $title ),
		esc_attr( 'Guarda il video: ' . $title ),
		esc_attr( $id )
	);
}

/**
 * Script di un blocco di HTML resi "in attesa": li esegue main.js quando il blocco
 * si avvicina allo schermo. Usato per i commenti (Disqus carica embed.js appena la
 * pagina si apre, anche per chi non arriva mai in fondo all'articolo).
 */
function zw_defer_scripts( $html ) {
	return preg_replace_callback( '#<script\b([^>]*)>#i', function ( $m ) {
		$attrs = $m[1];
		if ( preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $attrs, $type ) ) {
			if ( ! in_array( strtolower( $type[1] ), array( 'text/javascript', 'application/javascript', 'module' ), true ) ) {
				return $m[0]; // JSON-LD, template e simili restano come sono.
			}
			$attrs = preg_replace( '#\btype\s*=\s*["\']?[^"\'\s>]+["\']?#i', '', $attrs );
		}
		return '<script type="text/zw-deferred"' . $attrs . '>';
	}, $html );
}

/**
 * Data dell'ultima modifica da mostrare al lettore, oppure stringa vuota se
 * l'articolo non è stato toccato dopo i primi dieci minuti dalla pubblicazione.
 */
function zw_modified_text( $post = null ) {
	$published = (int) get_post_time( 'U', true, $post );
	$modified  = (int) get_post_modified_time( 'U', true, $post );
	if ( $modified - $published < 10 * MINUTE_IN_SECONDS ) {
		return '';
	}
	return get_the_modified_date( 'd.m.Y', $post ) . ', ' . get_the_modified_date( 'H:i', $post );
}

/** Link di condivisione dell'articolo corrente. */
function zw_share_links( $post = null ) {
	$url   = rawurlencode( get_permalink( $post ) );
	$title = rawurlencode( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	return array(
		'facebook' => array( 'label' => 'Condividi su Facebook', 'url' => 'https://www.facebook.com/sharer.php?u=' . $url ),
		'x'        => array( 'label' => 'Condividi su X', 'url' => 'https://x.com/intent/post?text=' . $title . '&url=' . $url ),
		'telegram' => array( 'label' => 'Condividi su Telegram', 'url' => 'https://t.me/share/url?url=' . $url . '&text=' . $title ),
		'whatsapp' => array( 'label' => 'Condividi su WhatsApp', 'url' => 'https://api.whatsapp.com/send?text=' . $title . '%20' . $url ),
	);
}

/**
 * Percorso della pagina corrente, senza la pagina stessa: [ [ nome, url ] ].
 * Lo usano la riga «Home / …» in cima alle pagine e i dati strutturati.
 */
function zw_breadcrumb() {
	$trail = array( array( 'name' => 'Home', 'url' => home_url( '/' ) ) );
	$post  = is_singular() ? get_queried_object() : null;
	if ( $post && 'post' === $post->post_type ) {
		$labels = zw_post_labels( $post );
		if ( $labels['fed'] ) {
			$trail[] = array( 'name' => $labels['fed'], 'url' => $labels['fed_url'] );
		}
		if ( $labels['label'] ) {
			$trail[] = array( 'name' => $labels['label'], 'url' => $labels['label_url'] );
		}
	} elseif ( is_singular( ZW_EVENT_TYPE ) || is_tax( 'zw_federation' ) ) {
		$trail[] = array( 'name' => 'Eventi', 'url' => get_post_type_archive_link( ZW_EVENT_TYPE ) );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $id ) {
			$trail[] = array( 'name' => get_the_title( $id ), 'url' => get_permalink( $id ) );
		}
	} elseif ( is_category() ) {
		foreach ( array_reverse( get_ancestors( get_queried_object_id(), 'category', 'taxonomy' ) ) as $id ) {
			$trail[] = array( 'name' => get_cat_name( $id ), 'url' => get_category_link( $id ) );
		}
	}
	return $trail;
}

/** La pagina corrente come ultima voce del percorso, oppure null (home, ricerca, date, 404). */
function zw_breadcrumb_current() {
	if ( is_front_page() ) {
		return null;
	}
	if ( is_singular( array( 'post', 'page', ZW_EVENT_TYPE ) ) ) {
		return array( 'name' => get_the_title( get_queried_object_id() ), 'url' => get_permalink( get_queried_object_id() ) );
	}
	$url = zw_archive_url();
	if ( ! $url ) {
		return null;
	}
	$object = get_queried_object();
	$name   = is_author() ? $object->display_name : ( $object instanceof WP_Term ? $object->name : 'Eventi' );
	return array( 'name' => $name, 'url' => $url );
}

/** Indirizzo pulito (prima pagina) di categoria, tag, autore, calendario o federazione; '' per il resto. */
function zw_archive_url() {
	$url = '';
	if ( is_category() || is_tag() || is_tax( 'zw_federation' ) ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	} elseif ( is_post_type_archive( ZW_EVENT_TYPE ) ) {
		$url = get_post_type_archive_link( ZW_EVENT_TYPE );
	}
	return is_string( $url ) ? $url : '';
}

/**
 * File audio di un episodio del podcast: allegato "enclosure", blocco audio
 * oppure primo link a un file mp3/m4a nel testo. Stringa vuota se non c'è.
 */
function zw_podcast_audio( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$enclosure = get_post_meta( $post->ID, 'enclosure', true );
	if ( $enclosure ) {
		$parts = preg_split( '/\s+/', trim( $enclosure ) );
		if ( ! empty( $parts[0] ) && preg_match( '#^https?://#i', $parts[0] ) ) {
			return esc_url_raw( $parts[0] );
		}
	}
	if ( preg_match( '#https?://[^\s"\'<>\]]+\.(?:mp3|m4a|ogg)(?:\?[^\s"\'<>\]]*)?#i', $post->post_content, $match ) ) {
		return esc_url_raw( $match[0] );
	}
	return '';
}
