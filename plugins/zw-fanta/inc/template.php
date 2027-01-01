<?php
/**
 * Pagina a tutta larghezza dentro il tema.
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
zw_stage_open();
echo '</div>';
?>
<main id="contenuto" class="zwf-main">
	<h1 class="screen-reader-text"><?php the_title(); ?></h1>
	<?php echo do_shortcode( get_post_field( 'post_content', get_the_ID() ) ); ?>
</main>
<?php
get_footer();
