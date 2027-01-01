<?php
/**
 * Plugin Name: ZW Statistiche
 * Description: Legge i report della categoria Risultati, conta i match di WWE e AEW e mostra le statistiche dei wrestler negli articoli e nelle pagine dei tag. I numeri vengono solo dai report pubblicati; se qualcosa non torna, il box non esce.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Author: Zona Wrestling
 */

defined( 'ABSPATH' ) || exit;

define( 'ZW_STATS_VERSION', '1.0.2' );
define( 'ZW_STATS_FILE', __FILE__ );

require __DIR__ . '/inc/parser.php';
require __DIR__ . '/inc/store.php';
require __DIR__ . '/inc/events.php';
require __DIR__ . '/inc/stats.php';
require __DIR__ . '/inc/display.php';
require __DIR__ . '/inc/rest.php';
if ( is_admin() ) {
	require __DIR__ . '/inc/admin.php';
}

register_activation_hook( __FILE__, function () {
	zw_stats_install();
	if ( ! wp_next_scheduled( 'zw_stats_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'zw_stats_daily' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'zw_stats_daily' );
} );
