<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// Include WooCommerce functions if not already included
if ( ! function_exists( 'wc_get_order' ) ) {
    return;
}

// Verify the nonce before processing form data
if ( isset($_GET['_wpnonce']) && ! wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'pagination_nonce') ) {
    wp_die('Nonce verification failed');
}


// Get counts for each order status
$all_orders_count = wc_orders_count('any');
$processing_orders_count = wc_orders_count('processing');
$on_hold_orders_count = wc_orders_count('on-hold');
$completed_orders_count = wc_orders_count('completed');
$cancelled_orders_count = wc_orders_count('cancelled');

// Display order status counts with links
echo '<p>';
echo '<a href="' . esc_url(add_query_arg(array('page' => 'digages-direct-payments', 'status' => 'any'))) . '">All (' . esc_html($all_orders_count) . ')</a> | ';
echo '<a href="' . esc_url(add_query_arg(array('page' => 'digages-direct-payments', 'status' => 'processing'))) . '">Confirmed (' . esc_html($processing_orders_count) . ')</a> | ';
echo '<a href="' . esc_url(add_query_arg(array('page' => 'digages-direct-payments', 'status' => 'on-hold'))) . '">On hold (' . esc_html($on_hold_orders_count) . ')</a> | ';
echo '<a href="' . esc_url(add_query_arg(array('page' => 'digages-direct-payments', 'status' => 'completed'))) . '">Completed (' . esc_html($completed_orders_count) . ')</a> | ';
echo '<a href="' . esc_url(add_query_arg(array('page' => 'digages-direct-payments', 'status' => 'cancelled'))) . '">Cancelled (' . esc_html($cancelled_orders_count) . ')</a>';
echo '</p>';

// Set the number of orders per page
$items_per_page = 30;
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Determine the selected status
$selected_status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : 'any';

// Arguments for retrieving orders
$args = array(
    'limit'    => $items_per_page,
    'orderby'  => 'date',
    'order'    => 'DESC',
    'status'   => 'any' === $selected_status ? array('wc-pending', 'wc-processing', 'wc-completed', 'wc-on-hold', 'wc-cancelled') : $selected_status,
    'payment_method' => 'digages_direct_payments',
    'offset'   => $offset,
);

// Get total number of orders for pagination
$total_orders = wc_get_orders(array(
    'status' => array('wc-pending', 'wc-processing', 'wc-completed', 'wc-on-hold'),
    'payment_method' => 'digages_direct_payments',
    'return' => 'ids',
));
$total_orders_count = count($total_orders);

// Retrieve orders
$orders = wc_get_orders($args);
// Status icons mapping
$status_icons = [
    'wc-pending' => '<i class="bi bi-clock-fill pendingicn"></i>',
    'wc-on-hold' => '<i class="bi bi-clock-fill pendingicn"></i>',
    'wc-processing' => '<i class="bi bi-hourglass-split processicn"></i>',
    'wc-completed' => '<i class="bi bi-check-circle-fill complticn"></i>',
    'wc-cancelled' => '<i class="bi bi-x-circle-fill cancelicn"></i>',
];
// Display the orders in a form with bulk action options 
//echo '<div class="alignleft actions bulkactions">';
echo '<form method="post">';
wp_nonce_field( 'digages_desktop_form_submitted', 'digages_desktop_form_nonce' );
include_once(plugin_dir_path(__FILE__) . 'headerpart.php'); //this line sends bulk marked orders 

// Check if orders are available
if ( ! empty($orders) ) {
    foreach ( $orders as $order ) {
// Get order details
        $order_status = $order->get_status();
        $status_icon = isset($status_icons[$order_status]) ? $status_icons[$order_status] : esc_html($order->get_status());
        $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();

    }
} else {
}



// Pagination links
$total_pages = ceil($total_orders_count / $items_per_page);
$pagination_nonce = wp_create_nonce('pagination_nonce');
for ($i = 1; $i <= $total_pages; $i++) {
    if ($i == $current_page) {
       
    } else {
         }
}
?>