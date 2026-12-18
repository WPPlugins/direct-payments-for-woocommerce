<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly
// phpcs:disable
// Get today's date and currency for filtering
$today = gmdate('Y-m-d');
$currencyreport = get_woocommerce_currency();
// phpcs:enable
// Function to get cached total amount and record count from WooCommerce orders
function digages_get_total_amount_woodp($currency, $status, $date) {
    // Generate cache keys
    $cache_key_amount = 'digages_direct_woodp_' . strtolower($status) . '_total_' . $currency . '_' . $date;
    $cache_key_count = 'digages_direct_woodp_' . strtolower($status) . '_count_' . $currency . '_' . $date;

    // Attempt to retrieve cached values
    $total_amount = wp_cache_get($cache_key_amount, 'digages_direct_woodp');
    $total_count = wp_cache_get($cache_key_count, 'digages_direct_woodp');

    if (false === $total_amount || false === $total_count) {
            // Map your custom status to WooCommerce order statuses 
    $confirmed_payments = get_option('digages_woodp_confirmed_payments', array());

    if ( is_serialized( $confirmed_payments ) ) {
        $confirmed_payments = maybe_unserialize( $confirmed_payments );
    }

    // Now you can use it like a normal array
    $statuses = $confirmed_payments;

        $wc_status = strtolower($status) === 'confirmed' ? $statuses : 'pending';
 

        // Prepare query arguments
        $args = array(
            'status' => $wc_status,
            'payment_method' => 'digages_direct_payments', // Your payment gateway ID
            'currency' => $currency,
            'date_created' => $date, // Format: YYYY-MM-DD or timestamp
            'return' => 'ids',
            'limit' => -1
        );
        
        // Get order IDs
        $order_ids = wc_get_orders($args);
        
        // Calculate totals
        $total_amount = 0;
        $total_count = count($order_ids);
        
        foreach ($order_ids as $order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $total_amount += $order->get_total();
            }
        }

        // Cache the results for 10 minutes
        wp_cache_set($cache_key_amount, $total_amount, 'digages_direct_woodp', 600);
        wp_cache_set($cache_key_count, $total_count, 'digages_direct_woodp', 600);
    }

    return [
        'total_amount' => $total_amount,
        'total_count' => $total_count,
    ];
}
// phpcs:disable
// Fetch confirmed and pending totals and counts
$confirmed_data = digages_get_total_amount_woodp($currencyreport, 'Confirmed', $today);
$pending_data = digages_get_total_amount_woodp($currencyreport, 'Pending', $today);

// Combine totals
$total_amount = $confirmed_data['total_amount'] + $pending_data['total_amount'];
$total_records = $confirmed_data['total_count'] + $pending_data['total_count'];
// phpcs:enable
?>