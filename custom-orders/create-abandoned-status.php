<?php
// Prevent direct access to the file
if (!defined('ABSPATH')) {
    exit;
} 

// Register a custom order status
function digages_custom_abandoned_register_order_status() {
    register_post_status( 'wc-abandoned', array(
        'label'                     => _x( 'Abandoned', 'Order status', 'direct-payments-for-woocommerce' ),
        'public'                    => true,
        'show_in_admin_status_list'  => true,
        'show_in_admin_all_list'     => true,
        'exclude_from_search'        => false,
        /* translators: %s: Number of abandoned orders. */
        'label_count'                => _n_noop( ( 'Abandoned <span class="count">' . esc_html__( '(%s)', 'direct-payments-for-woocommerce' ) . '</span>' ), ( 'Abandoned <span class="count">' . esc_html__( '(%s)', 'direct-payments-for-woocommerce' ) . '</span>' ), 'direct-payments-for-woocommerce' ),

    ));
}
add_action( 'init', 'digages_custom_abandoned_register_order_status' );

// Add the status to WooCommerce order statuses
function digages_custom_abandoned_add_order_statuses( $order_statuses ) {
    $order_statuses['wc-abandoned'] = _x( 'Abandoned', 'Order status', 'direct-payments-for-woocommerce' );
    return $order_statuses;
}
add_filter( 'wc_order_statuses', 'digages_custom_abandoned_add_order_statuses' );

// Add abandoned to the order list filters for bulk actions
function digages_custom_abandoned_add_bulk_order_status($bulk_actions) {
    $bulk_actions['mark_abandoned'] = __('Change to Abandoned', 'direct-payments-for-woocommerce');
    return $bulk_actions;
}
// This is the hook that WooCommerce currently uses for bulk actions
add_filter('bulk_actions-woocommerce_page_wc-orders', 'digages_custom_abandoned_add_bulk_order_status');
// Keep the legacy hook for backward compatibility
add_filter('bulk_actions-edit-shop_order', 'digages_custom_abandoned_add_bulk_order_status');


// Process the bulk action
function digages_custom_abandoned_handle_bulk_action($redirect_to, $action, $post_ids) {
    if ($action !== 'mark_abandoned') {
        return $redirect_to;
    }

    foreach ($post_ids as $post_id) {
        $order = wc_get_order($post_id);
        if ($order) {
            $order->update_status('Abandoned', __('Order status changed to Abandoned via bulk action.', 'direct-payments-for-woocommerce'));
        }
    }

    return $redirect_to;
}
add_filter('handle_bulk_actions-edit-shop_order', 'digages_custom_abandoned_handle_bulk_action', 10, 3);
add_filter('handle_bulk_actions-woocommerce_page_wc-orders', 'digages_custom_abandoned_handle_bulk_action', 10, 3);



// Add abandoned to the admin orders list
function digages_custom_abandoned_add_order_status_admin_styles() {
    echo '<style> 
        .order-status.status-abandoned { 
            color: #FFFFFF !important;
            background-color: #888888 !important;  
        }

    </style>';
}
add_action( 'admin_head', 'digages_custom_abandoned_add_order_status_admin_styles' );
?>