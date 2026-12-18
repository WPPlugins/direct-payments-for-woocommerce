<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly

function digages_direct_payment_register_ajax_woodp() {
    add_action('wp_ajax_digages_direct_payment_report_woodp', 'digages_direct_payment_ajax_report_woodp');
    add_action('wp_ajax_nopriv_digages_direct_payment_report_woodp', 'digages_direct_payment_ajax_report_woodp');
}
add_action('init', 'digages_direct_payment_register_ajax_woodp');

function digages_direct_payment_ajax_report_woodp() {
    // Verify the nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'payment_records')) {
        wp_send_json_error(array('message' => __( 'Nonce verification failed.', 'direct-payments-for-woocommerce' )));
        return;
    }
    
    // Get parameters from AJAX request
    $time_range = isset($_POST['time_range']) ? sanitize_text_field(wp_unslash($_POST['time_range'])) : 'All';
    $currency = isset($_POST['currency']) ? sanitize_text_field(wp_unslash($_POST['currency'])) : 'All';
    $payment_method = 'digages_direct_payments';
    
    // Prepare base query arguments
    $base_args = array(
        'payment_method' => $payment_method,
        'return' => 'ids',
        'limit' => -1,
        'paginate' => false,
    );
    
    // Add currency filter if specified
    if ($currency !== 'All') {
        $base_args['currency'] = $currency;
    }
    
    // Add date filter based on time range
    $current_time = current_time('timestamp');
    
    switch ($time_range) {
        case 'today':
            $base_args['date_created'] = gmdate('Y-m-d', $current_time);
            break;
        case 'yesterday':
            $base_args['date_created'] = gmdate('Y-m-d', strtotime('-1 day', $current_time));
            break;
        case 'last_7_days':
            $base_args['date_created'] = '>=' . gmdate('Y-m-d', strtotime('-7 days', $current_time));
            break;
        case 'this_month':
            $start_of_month = gmdate('Y-m-01', $current_time);
            $base_args['date_created'] = '>=' . $start_of_month;
            break;
        case 'this_year':
            $start_of_year = gmdate('Y-01-01', $current_time);
            $base_args['date_created'] = '>=' . $start_of_year;
            break;
        case 'all_time':
            // No date filter
            break;
        default:
            wp_send_json_error(array('message' => __( 'Invalid time range.', 'direct-payments-for-woocommerce' )));
            return;
    }
    
    // Get confirmed and pending status from options
    $confirmed_statuses = get_option('digages_woodp_confirmed_payments', array());
    $pending_statuses = get_option('digages_woodp_pending_payments', array());
    
    // Ensure they are arrays
    if (!is_array($confirmed_statuses)) {
        $confirmed_statuses = !empty($confirmed_statuses) ? array($confirmed_statuses) : array();
    }
    
    if (!is_array($pending_statuses)) {
        $pending_statuses = !empty($pending_statuses) ? array($pending_statuses) : array();
    }
    
    // Default fallback if empty
    if (empty($confirmed_statuses)) {
        $confirmed_statuses = array('wc-completed', 'wc-processing');
    }
    
    if (empty($pending_statuses)) {
        $pending_statuses = array('wc-on-hold');
    }
    
    // Remove 'wc-' prefix if it's already in the saved values
    // WooCommerce accepts both 'completed' and 'wc-completed'
    $confirmed_statuses = array_map(function($status) {
        return strpos($status, 'wc-') === 0 ? $status : 'wc-' . $status;
    }, $confirmed_statuses);
    
    $pending_statuses = array_map(function($status) {
        return strpos($status, 'wc-') === 0 ? $status : 'wc-' . $status;
    }, $pending_statuses);
    
    // Initialize totals
    $total_confirmed = 0;
    $total_pending = 0;
    $confirmed_count = 0;
    $pending_count = 0;
    
    // Get confirmed orders with proper status filter
    if (!empty($confirmed_statuses)) {
        $confirmed_args = array_merge($base_args, array('status' => $confirmed_statuses));
        $confirmed_order_ids = wc_get_orders($confirmed_args);
        
        foreach ($confirmed_order_ids as $order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $total_confirmed += $order->get_total();
                $confirmed_count++;
            }
        }
    }
    
    // Get pending orders
    if (!empty($pending_statuses)) {
        $pending_args = array_merge($base_args, array('status' => $pending_statuses));
        $pending_order_ids = wc_get_orders($pending_args);
        
        foreach ($pending_order_ids as $order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $total_pending += $order->get_total();
                $pending_count++;
            }
        }
    }
    
    // Total records (both confirmed and pending)
    $total_records = $confirmed_count + $pending_count;
    
    wp_send_json([
        'confirmed' => number_format((float)$total_confirmed, 2),
        'pending' => number_format((float)$total_pending, 2),
        'records' => (int)$total_records,
    ]);
    
    wp_die();
}
?>