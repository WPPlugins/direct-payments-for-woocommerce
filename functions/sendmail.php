<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// Register custom endpoint to handle order confirmation/cancellation
add_action('init', 'digages_custom_order_action_endpoint');
function digages_custom_order_action_endpoint() {
    add_rewrite_rule('^order-action/?', 'index.php?order_action=1', 'top');
}

// Add custom query var
add_filter('query_vars', 'digages_custom_order_action_query_vars');
function digages_custom_order_action_query_vars($vars) {
    $vars[] = 'order_action';
    return $vars;
}

// Handle the Confirm/Cancel action
add_action('template_redirect', 'digages_handle_order_action');
function digages_handle_order_action() {
    if (get_query_var('order_action')) {
        $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';

        if ($order_id && $action && $nonce) {
            if ($action === 'confirm_order' && wp_verify_nonce($nonce, 'confirm_order_' . $order_id)) {
                // Confirm the order
                $order = wc_get_order($order_id);
                if ($order) {
                    $order->update_status('processing', 'Order confirmed by admin via email.');
                    wc_add_notice('Order confirmed successfully.', 'success');
                }
            } elseif ($action === 'cancel_order' && wp_verify_nonce($nonce, 'cancel_order_' . $order_id)) {
                // Cancel the order
                $order = wc_get_order($order_id);
                if ($order) {
                    $order->update_status('cancelled', 'Order cancelled by admin via email.');
                    wc_add_notice('Order cancelled successfully.', 'success');
                }
            }

            // Redirect after processing the action
            wp_redirect(home_url());
            exit;
        }
    }
}


// Register the custom endpoint
function digages_register_order_action_endpoint() {
    add_rewrite_rule(
        '^order-action/?',
        'index.php?order_action=1',
        'top'
    );
}
add_action('init', 'digages_register_order_action_endpoint');

// Add query var for the custom endpoint
function digages_order_action_query_vars($vars) {
    $vars[] = 'order_action';
    return $vars;
}
add_filter('query_vars', 'digages_order_action_query_vars');

// Handle the custom endpoint request
function digages_digages_handle_order_action() {
    global $digages_wp_query;

    // Check if the order_action query var is set
    if (isset($digages_wp_query->query_vars['order_action'])) {
        // Verify nonce 
        $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0; 
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';

        if (!wp_verify_nonce($nonce, $action . '_order_' . $order_id)) {
            wp_die('Invalid request.');
        }

        $order = wc_get_order($order_id);

        if ($order) {
            if ($action === 'confirm_order') {
                $order->update_status('processing', 'Payment confirmed by admin.');
                wc_add_notice('The order has been confirmed.', 'success');
            } elseif ($action === 'cancel_order') {
                $order->update_status('cancelled', 'Payment cancelled by admin.');
                wc_add_notice('The order has been cancelled.', 'notice');
            } else {
                wp_die('Invalid action.');
            }

            // Redirect to a success or confirmation page
            wp_redirect(home_url('/order-confirmation-page')); // Replace with your desired confirmation page
            exit;
        } else {
            wp_die('Order not found.');
        }
    }
}
add_action('template_redirect', 'digages_digages_handle_order_action');
 
?>