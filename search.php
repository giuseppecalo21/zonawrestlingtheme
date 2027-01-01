<?php
/**
 * Risultati della ricerca: campo per riprovare, filtri per sezione, pagine collegate e articoli.
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$zw_query  = get_search_query( false );
$zw_total  = (int) $wp_query->found_posts;
$zw_find   = isset( $wp_query->zw_find ) ? $wp_query->zw_find : array( 'counts' => array(), 'fixed' => '', 'tokens' => array() );
$zw_filter = zw_find_filter();
$zw_all    = array_sum( $zw_find['counts'] );
$zw_base   = add_query_arg( 's', rawurlencode( $zw_query ), home_url( '/' ) );
$zw_pages  = $zw_find['tokens'] && ! is_paged() && ! $zw_filter ? zw_find_pages( $zw_find['tokens'], 4, 2 ) : array( 'tags' => array(), 'events' => array() );

zw_stage_open( 'pb-8 sm:pb-10' );
?>
	<section class="relative z-10 max-w-[1380px] mx-auto px-4 sm:px-6 pt-8 sm:pt-12">
		<h1 class="font-sofia-display font-black text-3xl sm:text-5xl text-white">Risultati per «<?php echo esc_html( $zw_query ); ?>»</h1>
		<p class="text-sm sm:text-base text-white/75 mt-3">
			<?php
			if ( $zw_find['fixed'] ) {
				printf( 'Nessun risultato con questa scritta: ecco quelli per <strong class="text-white">%s</strong>. ', esc_html( $zw_find['fixed'] ) );
			}
			echo esc_html( 1 === $zw_total ? '1 articolo trovato' : ( $zw_total ? number_format( $zw_total, 0, ',', '.' ) . ' articoli trovati' : 'Nessun articolo trovato' ) );
			?>
		</p>

		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center gap-2 mt-6 max-w-2xl">
			<label class="screen-reader-text" for="zw-search-field">Cerca</label>
			<input id="zw-search-field" type="search" name="s" maxlength="80" value="<?php echo esc_attr( $zw_query ); ?>" placeholder="Un nome, uno show, una notizia…" class="zw-geo-pill flex-1 min-w-0 px-5 py-3.5 bg-white/10 focus:bg-white/[0.16] text-base text-white placeholder-white/50 border-0 focus:outline-none focus:ring-2 focus:ring-zw-redSoft" />
			<button type="submit" class="px-6 py-3.5 rounded-full bg-zw-red hover:bg-zw-redDark text-white font-sofia font-extrabold text-sm shrink-0 transition-colors">Cerca</button>
		</form>

		<?php if ( count( $zw_find['counts'] ) > 1 || $zw_filter ) : ?>
			<nav class="flex gap-2 overflow-x-auto no-scrollbar mt-6 -mx-4 px-4 sm:mx-0 sm:px-0 sm:flex-wrap" aria-label="Filtra i risultati">
				<?php
				foreach ( array( '' => 'Tutto' ) + zw_find_sections() as $zw_key => $zw_name ) :
					$zw_n = '' === $zw_key ? $zw_all : ( isset( $zw_find['counts'][ $zw_key ] ) ? $zw_find['counts'][ $zw_key ] : 0 );
					if ( ! $zw_n && $zw_key !== $zw_filter ) {
						continue;
					}
					$zw_on = $zw_key === $zw_filter;
					?>
					<a href="<?php echo esc_url( $zw_key ? add_query_arg( 'sez', $zw_key, $zw_base ) : $zw_base ); ?>" <?php echo $zw_on ? 'aria-current="true"' : ''; ?> class="shrink-0 px-4 py-2.5 rounded-full font-sofia font-bold text-sm transition-colors <?php echo $zw_on ? 'bg-white text-zw-ink' : 'bg-white/10 hover:bg-white/20 text-white'; ?>"><?php echo esc_html( $zw_name ); ?> <span class="<?php echo $zw_on ? 'text-zw-muted' : 'text-white/60'; ?> font-semibold"><?php echo esc_html( number_format( $zw_n, 0, ',', '.' ) ); ?></span></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</section>

	<?php if ( $zw_pages['tags'] || $zw_pages['events'] ) : ?>
		<section class="relative z-10 max-w-[1380px] mx-auto px-4 sm:px-6 mt-7" aria-label="Pagine collegate">
			<div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
				<?php foreach ( array_slice( array_merge( $zw_pages['tags'], $zw_pages['events'] ), 0, 4 ) as $zw_card ) : ?>
					<a href="<?php echo esc_url( $zw_card['u'] ); ?>" class="block min-w-0 p-3.5 sm:p-4 rounded-2xl bg-white/[0.07] hover:bg-white/[0.13] transition-colors">
						<span class="block font-sofia font-extrabold text-base sm:text-lg text-white truncate"><?php echo esc_html( $zw_card['t'] ); ?></span>
						<span class="block text-[13px] text-white/70 mt-0.5"><?php echo esc_html( ! empty( $zw_card['info'] ) ? $zw_card['info'] : ( isset( $zw_card['n'] ) ? number_format( $zw_card['n'], 0, ',', '.' ) . ( 1 === $zw_card['n'] ? ' articolo' : ' articoli' ) : $zw_card['d'] ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
	<h2 class="screen-reader-text">Articoli</h2>
</div><!-- fascia scura -->
<?php
get_template_part( 'template-parts/loop' );
get_footer();
