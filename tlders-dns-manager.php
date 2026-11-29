<?php
/**
 * Plugin Name:       TLDers DNS Manager
 * Plugin URI:        https://tlders.com/
 * Description:       DNS record lookup and propagation checks across public resolvers. Shortcodes: [tlders_dns_lookup] [tlders_dns_propagation]
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-dns-manager
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'tlders_core_loaded',
	static function (): void {
		require_once __DIR__ . '/src/Resolver.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\Dns\Module( __FILE__ ) )->boot();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers DNS Manager requires the TLDers Core plugin.', 'tlders-dns-manager' ) . '</p></div>';
		}
	}
);
