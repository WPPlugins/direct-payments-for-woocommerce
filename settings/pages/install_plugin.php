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

add_action( 'wp_ajax_digages_woodp_install_direct_invoices', 'digages_woodp_install_direct_invoices' );

/** Locate an installed Direct Invoices package. */
function digages_woodp_find_direct_invoices_plugin() {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    foreach ( array_keys( get_plugins() ) as $plugin_file ) {
        if ( 0 === strpos( $plugin_file, 'digages-direct-invoices/' ) || 0 === strpos( $plugin_file, 'digages-direct-invoices-pro/' ) ) {
            return $plugin_file;
        }
    }
    return '';
}

/** Install the latest WordPress.org Direct Invoices release and activate it. */
function digages_woodp_install_direct_invoices() {
    check_ajax_referer( 'woodp_nonce', 'nonce' );

    if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
        wp_send_json_error( array( 'message' => __( 'You do not have permission to install and activate plugins.', 'direct-payments-for-woocommerce' ) ), 403 );
    }

    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader-skin.php';
    require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

    $plugin_file = digages_woodp_find_direct_invoices_plugin();
    if ( ! $plugin_file ) {
        $api = plugins_api(
            'plugin_information',
            array(
                'slug'   => 'digages-direct-invoices',
                'fields' => array( 'sections' => false ),
            )
        );
        if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
            wp_send_json_error( array( 'message' => is_wp_error( $api ) ? $api->get_error_message() : __( 'Could not retrieve Direct Invoices from WordPress.org.', 'direct-payments-for-woocommerce' ) ) );
        }

        if ( ! class_exists( 'Digages_Woodp_Quiet_Upgrader_Skin' ) ) {
            class Digages_Woodp_Quiet_Upgrader_Skin extends WP_Upgrader_Skin {
                public function feedback( $feedback, ...$args ) {}
                public function header() {}
                public function footer() {}
            }
        }

        $upgrader  = new Plugin_Upgrader( new Digages_Woodp_Quiet_Upgrader_Skin() );
        $installed = $upgrader->install( $api->download_link );
        if ( is_wp_error( $installed ) ) {
            wp_send_json_error( array( 'message' => $installed->get_error_message() ) );
        }
        if ( ! $installed ) {
            wp_send_json_error( array( 'message' => __( 'Direct Invoices could not be installed.', 'direct-payments-for-woocommerce' ) ) );
        }
        wp_clean_plugins_cache( true );
        $plugin_file = digages_woodp_find_direct_invoices_plugin();
    }

    if ( ! $plugin_file ) {
        wp_send_json_error( array( 'message' => __( 'Direct Invoices was installed, but WordPress could not locate the plugin entry.', 'direct-payments-for-woocommerce' ) ) );
    }

    if ( ! is_plugin_active( $plugin_file ) ) {
        $activated = activate_plugin( $plugin_file );
        if ( is_wp_error( $activated ) ) {
            wp_send_json_error( array( 'message' => $activated->get_error_message() ) );
        }
    }

    wp_send_json_success(
        array(
            'plugin_file' => $plugin_file,
            'message'     => __( 'Direct Invoices is installed and active. Payment receipt downloads are now available.', 'direct-payments-for-woocommerce' ),
        )
    );
}

