<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

if ( ! function_exists( 'wc_get_order' ) ) {
    return;
} 
// phpcs:disable
// Get WooCommerce order statuses
$wc_statuses = wc_get_order_statuses();

// Define excluded status ONCE
$excluded_status = 'wc-digagestest';

// Get all status keys and exclude digagestest
$all_status_keys = array_diff( array_keys( $wc_statuses ), array( $excluded_status ) );

// Function to count orders (excludes digagestest always)
function digages_count_orders_by_status_and_payment( $status, $payment_method, $wc_statuses, $excluded_status ) {
    $all_status_keys = array_diff( array_keys( $wc_statuses ), array( $excluded_status ) );

    if ( $status === 'any' ) {
        $query_status = $all_status_keys;
    } else {
        $query_status = ( strpos( $status, 'wc-' ) === 0 ) ? $status : 'wc-' . $status;
        // Ensure we're not querying the excluded status
        if ( $query_status === $excluded_status ) {
            return 0;
        }
    }

    $args = array(
        'status'         => $query_status,
        'payment_method' => $payment_method,
        'return'         => 'ids',
        'limit'          => -1,
    );
    $orders = wc_get_orders( $args );
    return count( $orders );
}

// Get current status from URL
$current_status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'any';
$payment_method = 'digages_direct_payments';

// === COUNT: All orders (excluding digagestest) ===
$all_orders_count = digages_count_orders_by_status_and_payment( 'any', $payment_method, $wc_statuses, $excluded_status );

// === Generate Status Links (only for statuses with orders > 0) ===
echo '<p>';
echo wp_kses_post( digages_get_status_link( 'any', $current_status, $all_orders_count, 'All', $excluded_status ) ) . ' | ';

$status_links = array();
foreach ( $wc_statuses as $status_key => $status_label ) {
    if ( $status_key === $excluded_status ) {
        continue; // Skip digagestest completely
    }

    $status_slug  = str_replace( 'wc-', '', $status_key );
    $status_count = digages_count_orders_by_status_and_payment( $status_slug, $payment_method, $wc_statuses, $excluded_status );

    if ( $status_count > 0 ) {
        $status_links[] = wp_kses_post( digages_get_status_link( $status_slug, $current_status, $status_count, $status_label, $excluded_status ) );
    }
}
echo implode( ' | ', $status_links );
echo '</p>';

// === Pagination & Main Query ===
$items_per_page = 20;
$current_page   = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset         = ( $current_page - 1 ) * $items_per_page;

$selected_status = $current_status;

// Build status for query
$query_status = ( 'any' === $selected_status ) ? $all_status_keys : 'wc-' . $selected_status;

// Ensure excluded status is never queried
if ( $query_status === $excluded_status ) {
    $query_status = array();
}

$args = array(
    'limit'          => $items_per_page,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'status'         => $query_status,
    'payment_method' => $payment_method,
    'offset'         => $offset,
    'return'         => 'objects',
);

// === Total count for pagination (consistent with display) ===
$total_orders_count = $all_orders_count; // Already excludes digagestest

// === Get Orders ===
$orders = wc_get_orders( $args );

// === Status Link Helper Function ===
function digages_get_status_link( $status, $current_status, $count, $label, $excluded_status ) {
    if ( 'wc-' . $status === $excluded_status ) {
        return '';
    }
    $is_active   = ( $status === $current_status );
    $link_style  = $is_active ? 'color: #000; text-decoration: none; font-weight: 600;' : 'color: #0073aa;';
    $count_style = 'color: #666;';

    return sprintf(
        ( '<a href="%s" style="%s">' . esc_html__( '%s', 'direct-payments-for-woocommerce' ) . ' <span style="%s">' . esc_html__( '(%s)', 'direct-payments-for-woocommerce' ) . '</span></a>' ),
        esc_url( add_query_arg( array( 'page' => 'digages-direct-payments', 'status' => esc_attr( $status ) ) ) ),
        esc_attr( $link_style ),
        esc_html( $label ),
        esc_attr( $count_style ),
        esc_html( $count )
    );
}


// Status icons mapping
$status_icons = [
    'wc-pending' => '<i class="bi bi-clock-fill pendingicn"></i>',
    'wc-on-hold' => '<i class="bi bi-clock-fill pendingicn"></i>',
    'wc-processing' => '<i class="bi bi-hourglass-split processicn"></i>',
    'wc-completed' => '<i class="bi bi-check-circle-fill complticn"></i>',
    'wc-cancelled' => '<i class="bi bi-x-circle-fill cancelicn"></i>',
    'wc-test' => '<i class="bi-circle-fill testicn"></i>',
];


// Display the orders in a form with bulk action options
echo '<form method="post">';
wp_nonce_field('digages_desktop_form_submitted', 'digages_desktop_form_nonce');
include_once(plugin_dir_path(__FILE__) . 'headerpart.php');

// Check if orders are available
if (!empty($orders)) {
    foreach ($orders as $order) {
        $order_status = 'wc-' . $order->get_status();
        
        // Use predefined icon if available, otherwise use status text
        if (isset($status_icons[$order_status])) {
            $status_icon = $status_icons[$order_status];
        } else {
            $status_icon = esc_html($order->get_status());
        }
        
        $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
        
    }
}

 
// Pagination links
$total_pages = ceil($all_orders_count / $items_per_page);
 
$pagination_nonce = wp_create_nonce('pagination_nonce');
// phpcs:enable
?>
