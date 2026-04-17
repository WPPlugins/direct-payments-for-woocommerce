<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
//creates redirect

// Register endpoint
function digages_register_cancel_order_endpoint() {
    add_rewrite_endpoint('digages-order-canceledl', EP_ROOT);
}
add_action('init', 'digages_register_cancel_order_endpoint');

// Flush rewrite rules only on activation
function digages_activate_plugin() {
    digages_register_cancel_order_endpoint();
    flush_rewrite_rules();
}
//register_activation_hook(__FILE__, 'digages_activate_plugin');

// Flush rewrite rules on deactivation too
function digages_deactivate_plugin() {
    flush_rewrite_rules();
}
//register_deactivation_hook(__FILE__, 'digages_deactivate_plugin');



// Handle the custom endpoint
function digages_handle_cancel_order_page() {
    global $wp_query;
    
    if (!isset($wp_query->query_vars['digages-order-canceledl'])) {
        return;
    }

    $restore_data = WC()->session ? WC()->session->get( digages_get_cancel_order_session_key() ) : null;
    $return_url   = ! empty( $restore_data['return_url'] ) ? $restore_data['return_url'] : wc_get_checkout_url();
    $order_id     = ! empty( $restore_data['order_id'] ) ? absint( $restore_data['order_id'] ) : absint( get_transient( 'digages_cancelled_order_id' ) );

    if ( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( $order ) {
            digages_restore_order_to_cart( $order );
        }

        delete_transient( 'digages_cancelled_order_id' );
    }

    if ( WC()->session ) {
        WC()->session->__unset( digages_get_cancel_order_session_key() );
        WC()->session->__unset( 'digages_return_url' );
    }

    // Redirect back to the original page
    wp_safe_redirect($return_url);
    exit;
}
add_action('template_redirect', 'digages_handle_cancel_order_page');


?>
