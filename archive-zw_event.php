<?php
/**
 * Calendario eventi e pagine delle federazioni (taxonomy-zw_federation.php).
 *
 * Gli elenchi sono quelli del plugin: in programma (predefinito), conclusi con
 * ?zw_events=past, tutti con ?zw_events=all. Nella prima pagina degli eventi in
 * programma ci sono anche gli ultimi conclusi.
 */

defined( 'ABSPATH' ) || exit;

$zw_mode  = zw_event_mode();
$zw_fed   = is_tax( 'zw_federation' ) ? get_queried_object() : null;
$zw_base  = $zw_fed ? get_term_link( $zw_fed ) : get_post_type_archive_link( ZW_EVENT_TYPE );
$zw_type  = get_post_type_object( ZW_EVENT_TYPE );
$zw_list  = array_values( array_filter( array_map( 'zw_event', $wp_query->posts ) ) );
$zw_first = 'upcoming' === $zw_mode && ! is_paged();
$zw_past  = $zw_first ? zw_past_events( 8, $zw_fed ? $zw_fed->term_id : 0 ) : array();
$zw_tabs  = array( 'upcoming' => 'In programma', 'past' => 'Conclusi', 'all' => 'Tutti' );
$zw_heads = array( 'upcoming' => 'Prossimi eventi', 'past' => 'Eventi conclusi', 'all' => 'Tutti gli eventi' );
$zw_text  = 'Tutti i prossimi pay-per-view e show speciali, con data, sede e notizie collegate.';
if ( $zw_fed ) {
	$zw_text = $zw_fed->description;
} elseif ( $zw_type && $zw_type->description ) {
	$zw_text = esc_html( $zw_type->description );
}

get_header();
get_template_part( 'template-parts/page-hero', null, array(
	'kicker' => 'Calendario',
	'title'  => ( $zw_fed ? 'Eventi ' . $zw_fed->name : 'Eventi di wrestling' ) . ( is_paged() ? ' — pagina ' . (int) get_query_var( 'paged' ) : '' ),
	'text'   => $zw_text,
) );
?>
<main id="contenuto" class="max-w-[1380px] mx-auto px-4 sm:px-6 py-10">
	<nav class="flex flex-wrap gap-2 mb-8" aria-label="Quali eventi mostrare">
		<?php foreach ( $zw_tabs as $zw_key => $zw_label ) : ?>
			<a href="<?php echo esc_url( 'upcoming' === $zw_key ? $zw_base : add_query_arg( 'zw_events', $zw_key, $zw_base ) ); ?>"<?php echo $zw_key === $zw_mode ? ' aria-current="page"' : ''; ?> class="px-5 py-2.5 rounded-full font-sofia font-extrabold text-sm transition-all <?php echo $zw_key === $zw_mode ? 'bg-zw-ink text-white' : 'bg-white text-zw-ink hover:bg-zw-red hover:text-white nf-shadow-light'; ?>"><?php echo esc_html( $zw_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php if ( $zw_list ) : ?>
		<?php zw_section_title( $zw_heads[ $zw_mode ], array( 'size' => 'text-2xl sm:text-3xl' ) ); ?>
		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
			<?php foreach ( $zw_list as $zw_event ) : get_template_part( 'template-parts/event-banner', null, array( 'event' => $zw_event ) ); endforeach; ?>
		</div>
		<?php
		the_posts_pagination( array(
			'mid_size'           => 1,
			'prev_text'          => '‹<span class="screen-reader-text"> Pagina precedente</span>',
			'next_text'          => '<span class="screen-reader-text">Pagina successiva </span>›',
			'screen_reader_text' => 'Pagine',
			'class'              => 'zw-pagination mt-10',
		) );
		?>
	<?php else : ?>
		<p class="bg-white rounded-[22px] nf-shadow-light p-8 text-center text-zw-muted"><?php echo esc_html( 'upcoming' === $zw_mode ? 'Al momento non ci sono eventi in programma.' : 'Nessun evento da mostrare.' ); ?></p>
	<?php endif; ?>

	<?php if ( $zw_past ) : ?>
		<div class="mt-14">
			<?php zw_section_title( 'Eventi conclusi', array( 'size' => 'text-2xl sm:text-3xl', 'link' => add_query_arg( 'zw_events', 'past', $zw_base ), 'link_label' => 'Vedi tutti →' ) ); ?>
			<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
				<?php foreach ( $zw_past as $zw_event ) : get_template_part( 'template-parts/event-banner', null, array( 'event' => $zw_event ) ); endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
