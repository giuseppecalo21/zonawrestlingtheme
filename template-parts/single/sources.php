<?php
/**
 * Fonti dell'articolo (campo `zw_fonti`).
 */

defined( 'ABSPATH' ) || exit;
?>
<?php $zw_sources = zw_sources(); ?>
<?php if ( $zw_sources ) : ?>
	<p class="zw-fonti text-sm text-zw-muted leading-relaxed mt-6 mb-6">
		<strong class="text-zw-ink"><?php echo 1 === count( $zw_sources ) ? 'Fonte:' : 'Fonti:'; ?></strong>
		<?php foreach ( $zw_sources as $zw_i => $zw_source ) : ?><?php echo $zw_i ? ', ' : ''; ?><?php if ( $zw_source['url'] ) : ?><a href="<?php echo esc_url( $zw_source['url'] ); ?>" target="_blank" rel="noopener" class="underline hover:text-zw-red transition-colors"><?php echo esc_html( $zw_source['name'] ); ?></a><?php else : ?><cite class="not-italic"><?php echo esc_html( $zw_source['name'] ); ?></cite><?php endif; ?><?php endforeach; ?>
	</p>
<?php endif; ?>
