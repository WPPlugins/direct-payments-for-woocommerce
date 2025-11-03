<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_digages_woodp_open_plugin_url', 'digages_woodp_open_plugin_url' );

function digages_woodp_open_plugin_url() {
    // Verify nonce for security
    check_ajax_referer( 'woodp_nonce', 'nonce' );

    // Ensure user has permission
    if ( ! current_user_can( 'install_plugins' ) ) {
        wp_send_json_error( __( 'Insufficient permissions', 'direct-payments-for-woocommerce' ) );
    }

    // Get and sanitize URL
    $plugin_url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

    // Basic validation
    if ( empty( $plugin_url ) ) {
        wp_send_json_error( __( 'Invalid plugin URL', 'direct-payments-for-woocommerce' ) );
    }

    // Parse and validate structure
    $parsed = wp_parse_url( $plugin_url );
    if ( empty( $parsed['host'] ) || empty( $parsed['path'] ) ) {
        wp_send_json_error( __( 'Invalid URL format', 'direct-payments-for-woocommerce' ) );
    }

    // Restrict to allowed host(s)
    $allowed_hosts = array( 'downloads.wordpress.org' );
    if ( ! in_array( strtolower( $parsed['host'] ), $allowed_hosts, true ) ) {
        wp_send_json_error( __( 'Only WordPress.org downloads are allowed.', 'direct-payments-for-woocommerce' ) );
    }

    // Ensure it's a .zip file (optional)
    if ( ! preg_match( '#\.zip$#i', $parsed['path'] ) ) {
        wp_send_json_error( __( 'The URL must point to a .zip file.', 'direct-payments-for-woocommerce' ) );
    }

    // If all checks pass, return success with sanitized URL
    wp_send_json_success( array(
        'url' => esc_url( $plugin_url ),
        'message' => __( 'Validated. You can safely open the URL.', 'direct-payments-for-woocommerce' ),
    ) );
}
