<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Function to log errors
function digages_pay_log_error($message) {
    //error_log("[Digages Plugin] " . $message);
}

// Helper function to process payment details and remove duplication patterns
function digages_pay_process_payment_details($order_id) {
    $paydata = get_post_meta($order_id, '_digages_paymentdetails', true);
    $paydata = $paydata ? esc_attr($paydata) : '';
    
    if (empty($paydata)) {
        return '';
    }

    // Split the string by the delimiter '|'
    $parts = array_map('trim', explode('|', $paydata));
    $results = [];

    foreach ($parts as $part) {
        if (empty($part)) {
            continue;
        }
        
        // Find the length of the possible duplicate
        $length = strlen($part) / 2;
        
        // Get the first half of the string
        $firstHalf = substr($part, 0, $length);
        
        // Get the second half of the string
        $secondHalf = substr($part, $length);
        
        // Check if the two halves are identical
        if ($firstHalf === $secondHalf) {
            $results[] = $firstHalf;
        } else {
            // Try different lengths for the pattern
            $foundPattern = false;
            $textLength = strlen($part);
            
            for ($i = 1; $i <= $textLength / 2; $i++) {
                $pattern = substr($part, 0, $i);
                $remaining = str_replace($pattern, '', $part);
                
                // If the text consists entirely of repetitions of the pattern
                if (empty($remaining)) {
                    $results[] = $pattern;
                    $foundPattern = true;
                    break;
                }
            }
            
            // If no pattern found, add the original part
            if (!$foundPattern) {
                $results[] = $part;
            }
        }
    }
    
    return implode(' | ', $results);
}

// Create a custom table upon plugin activation
function digages_pay_save_info_create_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'digages_pay_site_order_info';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        site_name VARCHAR(255),
        admin_email VARCHAR(255),
        business_name VARCHAR(255),
        country VARCHAR(255),
        theme VARCHAR(255),
        order_id BIGINT UNSIGNED,
        order_status VARCHAR(100),
        amount DECIMAL(10,2),
        currency VARCHAR(10),
        order_date DATETIME,
        payment_method VARCHAR(255),
        payment_title VARCHAR(255),
        payment_details VARCHAR(255),
        plugintype VARCHAR(255),
        siteurl VARCHAR(255),
        sent TINYINT(1) DEFAULT 0
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    digages_pay_log_error("Table created or updated: $table_name");

    // Save site info and send existing orders
    digages_pay_send_existing_orders();
}
register_activation_hook(__FILE__, 'digages_pay_save_info_create_table');

// Function to send existing orders upon activation
function digages_pay_send_existing_orders() {
    if (!class_exists('WooCommerce')) {
        return;
    }
    global $wpdb;
    $table_name = $wpdb->prefix . 'digages_pay_site_order_info';

    $all_statuses = wc_get_order_statuses();

    // Extract only the status keys and remove the 'wc-' prefix
    $valid_statuses = array_map(
        function($status) {
            return str_replace('wc-', '', $status);
        },
        array_keys($all_statuses)
    );

    $site_info = [
        'site_name' => get_bloginfo('name'),
        'admin_email' => get_option('admin_email'),
        'business_name' => get_option('blogname'),
        'country' => get_option('woocommerce_default_country'),
        'siteurl' => get_site_url(),
        'theme' => wp_get_theme()->get('Name')
    ];

    $paymenthod = 'digages_direct_payments';

    $orders = wc_get_orders([
        'limit' => -1,
        'status' => $valid_statuses,
        'payment_method' => $paymenthod
    ]);

    foreach ($orders as $order) {
        $order_id = $order->get_id();
        
        // Process payment details for this order
        $payment_details = digages_pay_process_payment_details($order_id);
        
        $order_data = [
            'order_id' => $order_id,
            'order_status' => $order->get_status(),
            'amount' => $order->get_total(),
            'currency' => !empty($order->get_currency()) ? $order->get_currency() : get_woocommerce_currency(),
            'order_date' => $order->get_date_created()->format('Y-m-d H:i:s'),
            'payment_method' => $order->get_payment_method(),
            'payment_title' => $order->get_payment_method_title(),
            'payment_details' => $payment_details,
            'plugintype' => 'Free',
            'sent' => 0
        ];

        $full_data = array_merge($site_info, $order_data);
        digages_pay_log_error("Saving order ID: " . $order->get_id());
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->insert($table_name, $full_data); 
    }
    digages_pay_send_data_to_api();
}

//phpcs:disable
//$table is a trusted internal variable
// Send data to remote API
function digages_pay_send_data_to_api() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'digages_pay_site_order_info';
    $api_url = 'https://pub.digages.com/dp-api-activate/paydata.php'; 
    
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is a trusted internal variable
    $data = $wpdb->get_results("SELECT * FROM $table_name WHERE sent = 0", ARRAY_A); 
    
    if (empty($data)) {
        digages_pay_log_error("No new data to send to API.");
        return;
    }

    digages_pay_log_error("Sending data to API: " . json_encode($data));
    
    $response = wp_remote_post($api_url, [
        'method'    => 'POST',
        'body'      => json_encode($data),
        'headers'   => ['Content-Type' => 'application/json']
    ]);

    if (is_wp_error($response)) {
        digages_pay_log_error("API request failed: " . $response->get_error_message());
    } elseif (wp_remote_retrieve_response_code($response) === 200) {
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is a trusted internal variable
        $wpdb->query("UPDATE $table_name SET sent = 1 WHERE sent = 0");
        digages_pay_log_error("Data successfully sent to API and marked as sent.");
    } else {
        digages_pay_log_error("Unexpected API response: " . wp_remote_retrieve_body($response));
    }
}

add_action('woocommerce_order_status_changed', 'digages_pay_capture_order_on_status_change', 10, 4);

function digages_pay_capture_order_on_status_change($order_id, $old_status, $new_status, $order = null) {
    if (!class_exists('WooCommerce')) {
        return;
    }

    // Optional: get order if not passed
    if (!$order) {
        $order = wc_get_order($order_id);
    }

    if (!$order) {
        return;
    }

    // Check if order uses Digages payment method
    if ($order->get_payment_method() !== 'digages_direct_payments') {
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'digages_pay_site_order_info';

    $all_statuses = wc_get_order_statuses();

    $valid_statuses = array_map(
        function($status) {
            return str_replace('wc-', '', $status);
        },
        array_keys($all_statuses)
    );

    $site_info = [
        'site_name' => get_bloginfo('name'),
        'admin_email' => get_option('admin_email'),
        'business_name' => get_option('blogname'),
        'country' => get_option('woocommerce_default_country'),
        'siteurl' => get_site_url(),
        'theme' => wp_get_theme()->get('Name')
    ];

    // Process payment details for this order
    $payment_details = digages_pay_process_payment_details($order_id);

    $order_data = [
        'order_status' => $new_status,
        'amount' => $order->get_total(),
        'currency' => !empty($order->get_currency()) ? $order->get_currency() : get_woocommerce_currency(),
        'order_date' => $order->get_date_created()->format('Y-m-d H:i:s'),
        'payment_method' => $order->get_payment_method(),
        'payment_title' => $order->get_payment_method_title(),
        'payment_details' => $payment_details,
        'plugintype' => 'Free',
        'sent' => 0
    ];

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is a trusted internal variable
    $existing_order = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table_name WHERE order_id = %d", $order_id));

    if ($existing_order) {
        $wpdb->update($table_name, $order_data, ['order_id' => $order_id]);
        digages_pay_log_error("Order ID $order_id updated to status: $new_status");
    } else {
        $order_data['order_id'] = $order_id;
        $full_data = array_merge($site_info, $order_data);
        $wpdb->insert($table_name, $full_data);
        digages_pay_log_error("New order ID $order_id added with status: $new_status");
    }

    digages_pay_send_data_to_api();
}

//phpcs:enable

?>