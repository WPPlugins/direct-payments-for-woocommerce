<?php
/**
 * Function to update draft orders to before_payment status
 */
function digages_woodp_update_draft_orders() {
    //error_log( 'DIGAGES_WOODP: Starting digages_woodp_update_draft_orders' );
    
    // Get the target status
    $before_payment_status = digages_woodp_get_option( 'before_payment', 'wc-checkout-draft' );
    //error_log( 'DIGAGES_WOODP: before_payment_status = ' . $before_payment_status );
    
    // Remove 'wc-' prefix if present for status comparison
    $before_payment_status_clean = str_replace( 'wc-', '', $before_payment_status );
    //error_log( 'DIGAGES_WOODP: before_payment_status_clean = ' . $before_payment_status_clean );
    
    // Try to query for 'checkout-draft' status (the status we're looking for)
    // We need to search for the actual current status, not 'draft'
    $search_statuses = array( 'draft', 'checkout-draft' );
    
    //error_log( 'DIGAGES_WOODP: Searching for statuses: ' . implode( ', ', $search_statuses ) );
    
    // Query for oldest 10 orders with specific payment method
    $args = array(
        'limit' => 10,
        'orderby' => 'date',
        'order' => 'ASC',
        'payment_method' => 'digages_direct_payments',
        'status' => $search_statuses,
        'return' => 'ids',
    );
    
    //error_log( 'DIGAGES_WOODP: Query args = ' . print_r( $args, true ) );
    
    $order_ids = wc_get_orders( $args );
    
    //error_log( 'DIGAGES_WOODP: Found ' . count( $order_ids ) . ' orders with draft/checkout-draft status' );
    
    if ( empty( $order_ids ) ) {
        //error_log( 'DIGAGES_WOODP: No draft/checkout-draft orders found' );
        return 0;
    }
    
    $updated_count = 0;
    
    foreach ( $order_ids as $order_id ) {
        //error_log( 'DIGAGES_WOODP: Processing order ID: ' . $order_id );
        
        $order = wc_get_order( $order_id );
        
        if ( ! $order ) {
            //error_log( 'DIGAGES_WOODP: Could not load order ' . $order_id );
            continue;
        }
        
        $current_status = $order->get_status();
        $payment_method = $order->get_payment_method();
        
        //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' - Status: ' . $current_status . ', Payment Method: ' . $payment_method );
        
        // Check if it's draft or checkout-draft and has correct payment method
        if ( ( $current_status === 'draft' || $current_status === 'checkout-draft' ) && $payment_method === 'digages_direct_payments' ) {
            $result = $order->update_status( $before_payment_status_clean, __( 'Status updated from draft to before payment.', 'digages-woodp' ) );
            
            if ( $result ) {
                $updated_count++;
                //error_log( 'DIGAGES_WOODP: Successfully updated order ' . $order_id . ' from ' . $current_status . ' to ' . $before_payment_status_clean );
            } else {
                //error_log( 'DIGAGES_WOODP: Failed to update order ' . $order_id );
            }
        } else {
            //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' does not meet criteria (Status: ' . $current_status . ', Payment: ' . $payment_method . ')' );
        }
    }
    
    //error_log( 'DIGAGES_WOODP: Updated ' . $updated_count . ' orders from draft to before_payment' );
    
    return $updated_count;
}

/**
 * Function to update abandoned orders based on time settings
 */
function digages_woodp_update_abandoned_orders() {
    //error_log( 'DIGAGES_WOODP: Starting digages_woodp_update_abandoned_orders' );
    
    // Get abandoned time settings
    $abandoned_time_value = digages_woodp_get_option( 'abandoned_time_value', '' );
    
    //error_log( 'DIGAGES_WOODP: abandoned_time_value = ' . $abandoned_time_value );
    
    // Check if time value is empty or zero
    if ( empty( $abandoned_time_value ) || $abandoned_time_value <= 0 ) {
        //error_log( 'DIGAGES_WOODP: Abandoned time value is empty or zero, skipping' );
        return 0;
    }
    
    $abandoned_time_unit = digages_woodp_get_option( 'abandoned_time_unit', 'hours' );
    $before_payment_status = digages_woodp_get_option( 'before_payment', 'wc-checkout-draft' );
    $abandoned_status = digages_woodp_get_option( 'abandoned_status', 'wc-abandoned' );
    
    //error_log( 'DIGAGES_WOODP: abandoned_time_unit = ' . $abandoned_time_unit );
    //error_log( 'DIGAGES_WOODP: before_payment_status = ' . $before_payment_status );
    //error_log( 'DIGAGES_WOODP: abandoned_status = ' . $abandoned_status );
    
    // Remove 'wc-' prefix if present
    $before_payment_status_clean = str_replace( 'wc-', '', $before_payment_status );
    $abandoned_status_clean = str_replace( 'wc-', '', $abandoned_status );
    
    //error_log( 'DIGAGES_WOODP: before_payment_status_clean = ' . $before_payment_status_clean );
    //error_log( 'DIGAGES_WOODP: abandoned_status_clean = ' . $abandoned_status_clean );
    
    // Calculate the time threshold
    $time_threshold = digages_woodp_calculate_time_threshold( $abandoned_time_value, $abandoned_time_unit );
    
    if ( ! $time_threshold ) {
        //error_log( 'DIGAGES_WOODP: Failed to calculate time threshold' );
        return 0;
    }
    
    //error_log( 'DIGAGES_WOODP: time_threshold timestamp = ' . $time_threshold . ' (' . date( 'Y-m-d H:i:s', $time_threshold ) . ')' );
    
    // Query for oldest 10 orders with specific payment method and before_payment status
    $args = array(
        'limit' => 10,
        'orderby' => 'date',
        'order' => 'ASC',
        'payment_method' => 'digages_direct_payments',
        'status' => $before_payment_status_clean,
        'return' => 'objects', // Changed to objects to get full order data
    );
    
    //error_log( 'DIGAGES_WOODP: Query args = ' . print_r( $args, true ) );
    
    $orders = wc_get_orders( $args );
    
    //error_log( 'DIGAGES_WOODP: Found ' . count( $orders ) . ' orders with before_payment status' );
    
    if ( empty( $orders ) ) {
        //error_log( 'DIGAGES_WOODP: No orders found to mark as abandoned' );
        return 0;
    }
    
    $updated_count = 0;
    
    foreach ( $orders as $order ) {
        $order_id = $order->get_id();
        //error_log( 'DIGAGES_WOODP: Processing order ID: ' . $order_id );
        
        $order_date = $order->get_date_created();
        $current_status = $order->get_status();
        $payment_method = $order->get_payment_method();
        
        if ( $order_date ) {
            $order_timestamp = $order_date->getTimestamp();
            //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' - Created: ' . date( 'Y-m-d H:i:s', $order_timestamp ) . ', Status: ' . $current_status . ', Payment Method: ' . $payment_method );
            //error_log( 'DIGAGES_WOODP: Order timestamp: ' . $order_timestamp . ', Threshold: ' . $time_threshold . ', Comparison: ' . ( $order_timestamp <= $time_threshold ? 'OLD ENOUGH' : 'TOO NEW' ) );
            
            if ( $order_timestamp <= $time_threshold && $payment_method === 'digages_direct_payments' && $current_status === $before_payment_status_clean ) {
                $result = $order->update_status( $abandoned_status_clean, __( 'Order marked as abandoned due to time threshold.', 'digages-woodp' ) );
                
                if ( $result ) {
                    $updated_count++;
                    //error_log( 'DIGAGES_WOODP: Successfully updated order ' . $order_id . ' to abandoned' );
                } else {
                    //error_log( 'DIGAGES_WOODP: Failed to update order ' . $order_id );
                }
            } else {
                //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' does not meet criteria for abandonment' );
            }
        } else {
            //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' has no creation date' );
        }
    }
    
    //error_log( 'DIGAGES_WOODP: Updated ' . $updated_count . ' orders to abandoned status' );
    
    return $updated_count;
}

/**
 * Function to cancel old payment_sent orders based on cleanup time settings
 */
function digages_woodp_cleanup_old_orders() {
    //error_log( 'DIGAGES_WOODP: Starting digages_woodp_cleanup_old_orders' );
    
    // Get cleanup time settings
    $cleanup_time_value = digages_woodp_get_option( 'cleanup_time_value', '' );
    
    //error_log( 'DIGAGES_WOODP: cleanup_time_value = ' . $cleanup_time_value );
    
    // Check if time value is empty or zero
    if ( empty( $cleanup_time_value ) || $cleanup_time_value <= 0 ) {
        //error_log( 'DIGAGES_WOODP: Cleanup time value is empty or zero, skipping' );
        return 0;
    }
    
    $cleanup_time_unit = digages_woodp_get_option( 'cleanup_time_unit', 'days' );
    $payment_sent_status = digages_woodp_get_option( 'payment_sent', 'wc-on-hold' );
    $payment_cancelled_status = digages_woodp_get_option( 'payment_cancelled', 'wc-cancelled' );
    
    //error_log( 'DIGAGES_WOODP: cleanup_time_unit = ' . $cleanup_time_unit );
    //error_log( 'DIGAGES_WOODP: payment_sent_status = ' . $payment_sent_status );
    //error_log( 'DIGAGES_WOODP: payment_cancelled_status = ' . $payment_cancelled_status );
    
    // Remove 'wc-' prefix if present
    $payment_sent_status_clean = str_replace( 'wc-', '', $payment_sent_status );
    $payment_cancelled_status_clean = str_replace( 'wc-', '', $payment_cancelled_status );
    
    //error_log( 'DIGAGES_WOODP: payment_sent_status_clean = ' . $payment_sent_status_clean );
    //error_log( 'DIGAGES_WOODP: payment_cancelled_status_clean = ' . $payment_cancelled_status_clean );
    
    // Calculate the time threshold
    $time_threshold = digages_woodp_calculate_time_threshold( $cleanup_time_value, $cleanup_time_unit );
    
    if ( ! $time_threshold ) {
        //error_log( 'DIGAGES_WOODP: Failed to calculate time threshold' );
        return 0;
    }
    
    //error_log( 'DIGAGES_WOODP: time_threshold timestamp = ' . $time_threshold . ' (' . date( 'Y-m-d H:i:s', $time_threshold ) . ')' );
    
    // Query for oldest 10 orders with specific payment method and payment_sent status
    $args = array(
        'limit' => 10,
        'orderby' => 'date',
        'order' => 'ASC',
        'payment_method' => 'digages_direct_payments',
        'status' => $payment_sent_status_clean,
        'return' => 'objects', // Changed to objects to get full order data
    );
    
    //error_log( 'DIGAGES_WOODP: Query args = ' . print_r( $args, true ) );
    
    $orders = wc_get_orders( $args );
    
    //error_log( 'DIGAGES_WOODP: Found ' . count( $orders ) . ' orders with payment_sent status' );
    
    if ( empty( $orders ) ) {
        //error_log( 'DIGAGES_WOODP: No orders found to cleanup' );
        return 0;
    }
    
    $updated_count = 0;
    
    foreach ( $orders as $order ) {
        $order_id = $order->get_id();
        //error_log( 'DIGAGES_WOODP: Processing order ID: ' . $order_id );
        
        $order_date = $order->get_date_created();
        $current_status = $order->get_status();
        $payment_method = $order->get_payment_method();
        
        if ( $order_date ) {
            $order_timestamp = $order_date->getTimestamp();
            //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' - Created: ' . date( 'Y-m-d H:i:s', $order_timestamp ) . ', Status: ' . $current_status . ', Payment Method: ' . $payment_method );
            //error_log( 'DIGAGES_WOODP: Order timestamp: ' . $order_timestamp . ', Threshold: ' . $time_threshold . ', Comparison: ' . ( $order_timestamp <= $time_threshold ? 'OLD ENOUGH' : 'TOO NEW' ) );
            
            if ( $order_timestamp <= $time_threshold && $payment_method === 'digages_direct_payments' && $current_status === $payment_sent_status_clean ) {
                $result = $order->update_status( $payment_cancelled_status_clean, __( 'Order cancelled due to cleanup time threshold.', 'digages-woodp' ) );
                
                if ( $result ) {
                    $updated_count++;
                    //error_log( 'DIGAGES_WOODP: Successfully updated order ' . $order_id . ' to cancelled' );
                } else {
                    //error_log( 'DIGAGES_WOODP: Failed to update order ' . $order_id );
                }
            } else {
                //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' does not meet criteria for cleanup' );
            }
        } else {
            //error_log( 'DIGAGES_WOODP: Order ' . $order_id . ' has no creation date' );
        }
    }
    
    //error_log( 'DIGAGES_WOODP: Updated ' . $updated_count . ' orders to cancelled status' );
    
    return $updated_count;
}

/**
 * Helper function to calculate time threshold based on unit
 *
 * @param int $value Time value
 * @param string $unit Time unit (minutes, hours, days, weeks, month, year)
 * @return int|false Timestamp threshold or false on error
 */
function digages_woodp_calculate_time_threshold( $value, $unit ) {
    //error_log( 'DIGAGES_WOODP: Calculating time threshold - Value: ' . $value . ', Unit: ' . $unit );
    
    $current_time = current_time( 'timestamp' );
    //error_log( 'DIGAGES_WOODP: Current time: ' . $current_time . ' (' . date( 'Y-m-d H:i:s', $current_time ) . ')' );
    
    $unit_lower = strtolower( $unit );
    
    switch ( $unit_lower ) {
        case 'minutes':
            $seconds = $value * MINUTE_IN_SECONDS;
            break;
        case 'hours':
            $seconds = $value * HOUR_IN_SECONDS;
            break;
        case 'days':
            $seconds = $value * DAY_IN_SECONDS;
            break;
        case 'weeks':
            $seconds = $value * WEEK_IN_SECONDS;
            break;
        case 'month':
            $seconds = $value * MONTH_IN_SECONDS;
            break;
        case 'year':
            $seconds = $value * YEAR_IN_SECONDS;
            break;
        default:
            //error_log( 'DIGAGES_WOODP: Unknown time unit: ' . $unit );
            return false;
    }
    
    $threshold = $current_time - $seconds;
    //error_log( 'DIGAGES_WOODP: Calculated threshold: ' . $threshold . ' (' . date( 'Y-m-d H:i:s', $threshold ) . '), Seconds to subtract: ' . $seconds );
    
    return $threshold;
}

/**
 * Main function to run all order status updates
 * This runs on every page load (admin and frontend) - processes 10 orders per load
 */
function digages_woodp_run_order_updates() {
    // Check if WooCommerce is active
    if ( ! function_exists( 'wc_get_orders' ) ) {
        //error_log( 'DIGAGES_WOODP: WooCommerce is not active' );
        return;
    }
    
    //error_log( 'DIGAGES_WOODP: ========== Starting order status update process ==========' );
    
    // Run the three functions
    $draft_updated = digages_woodp_update_draft_orders();
    $abandoned_updated = digages_woodp_update_abandoned_orders();
    $cleanup_updated = digages_woodp_cleanup_old_orders();
    
    //error_log( 'DIGAGES_WOODP: ========== Order status update complete ==========' );
    //error_log( 'DIGAGES_WOODP: Summary - Draft updated: ' . $draft_updated . ', Abandoned updated: ' . $abandoned_updated . ', Cleanup updated: ' . $cleanup_updated );
}

// Hook to run on both admin and frontend page loads
add_action( 'wp_loaded', 'digages_woodp_run_order_updates' );
 