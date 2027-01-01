<?php
/**
 * Riga del percorso («Home / WWE / …»), da tablet in su.
 *
 * @var array $args [ class (margine sotto), current (mostra anche la pagina corrente) ]
 */

defined( 'ABSPATH' ) || exit;

$zw_current = ! empty( $args['current'] ) ? zw_breadcrumb_current() : null;
?>
<nav class="hidden sm:flex items-center gap-2 text-xs text-white/55 font-medium <?php echo esc_attr( isset( $args['class'] ) ? $args['class'] : 'mb-5' ); ?>" aria-label="Percorso">
	<?php foreach ( zw_breadcrumb() as $zw_i => $zw_crumb ) : ?>
		<?php echo $zw_i ? '<span aria-hidden="true">/</span>' : ''; ?>
		<a href="<?php echo esc_url( $zw_crumb['url'] ); ?>" class="hover:text-white transition-colors"><?php echo esc_html( $zw_crumb['name'] ); ?></a>
	<?php endforeach; ?>
	<?php if ( $zw_current ) : ?>
		<span aria-hidden="true">/</span>
		<span aria-current="page"><?php echo esc_html( $zw_current['name'] ); ?></span>
	<?php endif; ?>
</nav>
