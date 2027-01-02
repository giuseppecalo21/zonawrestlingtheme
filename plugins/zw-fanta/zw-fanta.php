<?php
/**
 * Plugin Name: ZW Fanta
 * Description: FANTA ZW, il fantawrestling a 16 bit di Zona Wrestling. Pacchetti, squadra da cinque, pronostici e leghe con la cintura in palio. I punti si calcolano da soli dai risultati letti da ZW Statistiche.
 * Version: 0.1.0
 * Requires PHP: 7.4
 * Requires Plugins: zw-stats
 * Author: Zona Wrestling
 */

defined( 'ABSPATH' ) || exit;

define( 'ZW_FANTA_VERSION', '0.1.0' );
define( 'ZW_FANTA_FILE', __FILE__ );

foreach ( array( 'pixel', 'parts', 'draw', 'looks', 'rules', 'store', 'characters', 'world', 'game', 'demo', 'rest', 'mcp', 'page' ) as $zwf_file ) {
	require __DIR__ . "/inc/$zwf_file.php";
}
unset( $zwf_file );
if ( is_admin() ) {
	require __DIR__ . '/inc/admin.php';
}

register_activation_hook( __FILE__, 'zwf_install' );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'zwf_hourly' );
} );
