<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// Register custom endpoint to handle order confirmation/cancellation
class Digages_Email_Order_Status_Update_URL {
    
    public function __construct() {
        add_action( 'init', [ $this, 'add_custom_rewrite_rules' ] );
         add_action( 'template_redirect', [ $this, 'process_order_status_update' ] );
         add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
    }

    // Only register rewrite rules — no flush here!
    public function add_custom_rewrite_rules() {
        add_rewrite_rule( '^digages-email-confirm-order/([0-9]+)/?$', 'index.php?order_id=$matches[1]&order_action=confirm', 'top' );
        add_rewrite_rule( '^digages-email-cancel-order/([0-9]+)/?$', 'index.php?order_id=$matches[1]&order_action=cancel', 'top' );
    }


    // Register custom query vars
    public function add_query_vars( $vars ) {
        $vars[] = 'order_id';
        $vars[] = 'order_action';
        return $vars;
    }

    // Process the order status update
// Process the order status update
public function process_order_status_update() {
    // Only check login status when accessing the custom order confirmation/cancellation URLs
    $order_id = absint( get_query_var( 'order_id' ) );
    $order_action = sanitize_text_field( get_query_var( 'order_action' ) );

    if ( $order_id && $order_action ) {
        // Restrict access to logged-in users for these actions only
        if ( ! is_user_logged_in() ) {
            wp_die( 'You must be logged in to perform this action.' );
        }

        $order = wc_get_order( $order_id );
        $confstatus = digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ); 
        $canlstatus = digages_woodp_get_option( 'payment_cancelled', 'wc-cancelled' );  

        if ( $order ) {
            if ( $order_action === 'confirm' ) {
                $order->update_status( $confstatus, 'Order completed via URL.' );
                wp_safe_redirect( home_url( '/wp-admin/admin.php?page=digages-direct-payments' ) );
                exit;
            } elseif ( $order_action === 'cancel' ) {
                $order->update_status( $canlstatus, 'Order cancelled via URL.' );
                wp_safe_redirect( home_url( '/wp-admin/admin.php?page=digages-direct-payments' ) );
                exit;
            }
        } else {
            wp_die( 'Invalid Order ID.' );
        }
    }
}


}

new Digages_Email_Order_Status_Update_URL();


// Flush rewrite rules only once on plugin activation
function digages_email_order_status_activate() {
    $handler = new Digages_Email_Order_Status_Update_URL();
    $handler->add_custom_rewrite_rules();
    flush_rewrite_rules();
}
//register_activation_hook( __FILE__, 'digages_email_order_status_activate' );

// Clean up on deactivation
function digages_email_order_status_deactivate() {
    flush_rewrite_rules();
}
//register_deactivation_hook( __FILE__, 'digages_email_order_status_deactivate' );


?>