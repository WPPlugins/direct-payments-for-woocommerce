<?php
/** WordPress language packs and bundled translations for both plugin editions. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the bundled catalogue without overriding WordPress language packs. */
function digages_woodp_load_translations() {
	load_plugin_textdomain(
		'direct-payments-for-woocommerce',
		false,
		dirname( plugin_basename( dirname( __DIR__ ) . '/digages.php' ) ) . '/languages'
	);
}
add_action( 'init', 'digages_woodp_load_translations', 0 );

/** Attach translations before registered plugin scripts are printed. */
function digages_woodp_register_script_translations() {
	$scripts = wp_scripts();
	$base    = plugin_dir_url( dirname( __DIR__ ) . '/digages.php' );
	$files   = require dirname( __DIR__ ) . '/languages/scripts.php';

	foreach ( $scripts->registered as $handle => $script ) {
		if ( ! is_string( $script->src ) || 0 !== strpos( $script->src, $base ) ) {
			continue;
		}
		$relative = strtok( substr( $script->src, strlen( $base ) ), '?' );
		$parts    = array();
		foreach ( explode( '/', $relative ) as $part ) {
			if ( '..' === $part ) {
				array_pop( $parts );
			} elseif ( '' !== $part && '.' !== $part ) {
				$parts[] = $part;
			}
		}
		$relative = implode( '/', $parts );
		if ( ! in_array( $relative, $files, true ) ) {
			continue;
		}
		if ( ! in_array( 'wp-i18n', $script->deps, true ) ) {
			$script->deps[] = 'wp-i18n';
		}
		// Canonical paths let WordPress match each script to its bundled JSON catalogue.
		$query       = strpos( $script->src, '?' );
		$script->src = $base . $relative . ( false !== $query ? substr( $script->src, $query ) : '' );
		// Updated display strings must refresh even when the plugin version stays the same.
		$script->ver = digages_woodp_asset_version( dirname( __DIR__ ) . '/' . $relative );
		wp_set_script_translations( $handle, 'direct-payments-for-woocommerce', dirname( __DIR__ ) . '/languages' );
	}
}
add_action( 'wp_enqueue_scripts', 'digages_woodp_register_script_translations', 999 );
add_action( 'admin_enqueue_scripts', 'digages_woodp_register_script_translations', 999 );
add_action( 'wp_print_scripts', 'digages_woodp_register_script_translations', 1 );
add_action( 'wp_print_footer_scripts', 'digages_woodp_register_script_translations', 1 );
add_action( 'admin_print_footer_scripts', 'digages_woodp_register_script_translations', 1 );
