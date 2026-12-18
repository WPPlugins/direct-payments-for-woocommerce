<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Get and sanitize plugin setting (delay in hours)
$auto_cancel_hours = get_option( 'digages_woodp_test_order_delay', '' );

// Sanitize and validate
$auto_cancel_hours = is_numeric( $auto_cancel_hours ) ? absint( $auto_cancel_hours ) : 0;

// Stop if not set or is 0
if ( $auto_cancel_hours === 0 ) {
    return;
}

// Convert hours to seconds for comparison
$auto_cancel_seconds = $auto_cancel_hours * HOUR_IN_SECONDS;

// Get current timestamp
$current_time = current_time( 'timestamp' );

// Define the query to get orders with status 'wc-digagestest'
$args = array(
    'status' => array( 'wc-digagestest' ),
    'return' => 'ids',
    'limit'  => -1,
);

// Get matching orders
$orders = wc_get_orders( $args );

if ( ! empty( $orders ) && is_array( $orders ) ) {
    foreach ( $orders as $order_id ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            continue;
        }

        // Get the order creation time as timestamp
        $order_date = strtotime( $order->get_date_created() );

        // Calculate time difference in seconds
        $time_diff = $current_time - $order_date;

        // If order has passed the allowed delay, update status
        if ( $time_diff >= $auto_cancel_seconds ) {
            $order->update_status(
                'wc-test',
                esc_html__( 'Order automatically updated to test status.', 'direct-payments-for-woocommerce' )
            );
        }
    }
}
// phpcs:enable
?>