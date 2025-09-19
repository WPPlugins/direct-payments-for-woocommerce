<?php // phpcs:disable ?>
<?php

// Register AJAX handlers for currency management
add_action('wp_ajax_fetch_exchange_rate', 'digages_handle_fetch_exchange_rate');
add_action('wp_ajax_save_currency_rate', 'digages_handle_save_currency_rate');
add_action('wp_ajax_fetch_all_rates', 'digages_handle_fetch_all_rates');
add_action('wp_ajax_update_currency_order', 'digages_handle_update_currency_order');

// AJAX Handler Functions - Add these to your main plugin file
function digages_handle_fetch_exchange_rate() {
    // Check if user is logged in and has permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'currency_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    $from_currency = sanitize_text_field($_POST['from']);
    $to_currency = sanitize_text_field($_POST['to']);
    
    $rate = digages_fetch_exchange_rate($from_currency, $to_currency);
    
    if ($rate !== false) {
        wp_send_json_success(array('rate' => $rate));
    } else {
        wp_send_json_error('Failed to fetch exchange rate');
    }
}

function digages_handle_save_currency_rate() {
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'currency_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    $currency = sanitize_text_field($_POST['currency']);
    $rate = floatval($_POST['rate']);
    $decimals = intval($_POST['decimals']);
    
    $currency_rates = get_option('digages_currency_rates', array());
    $currency_rates[$currency] = array(
        'rate' => $rate,
        'decimals' => $decimals,
        'updated' => current_time('mysql')
    );
    
    update_option('digages_currency_rates', $currency_rates);
    wp_send_json_success('Rate saved successfully');
}

function digages_handle_fetch_all_rates() {
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'currency_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    $default_currency = get_woocommerce_currency();
    $selected_currencies = get_option('digages_fiat_currencies', array($default_currency));
    
    $updated_rates = array();
    
    foreach ($selected_currencies as $currency) {
       // if ($currency === $default_currency) continue;
        
        $rate = digages_fetch_exchange_rate($default_currency, $currency);
        if ($rate !== false) {
            $updated_rates[$currency] = $rate;
        }
    }
    
    wp_send_json_success($updated_rates);
}


function digages_handle_update_currency_order() {
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'currency_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    $order = array();
    if (isset($_POST['order']) && is_array($_POST['order'])) {
        $order = array_map('sanitize_text_field', $_POST['order']);
        // Remove empty values
        $order = array_filter($order);
    }
    
    // Log for debugging
    //error_log('Saving currency order: ' . print_r($order, true));
    
    $updated = update_option('digages_currency_order', $order);
    
    if ($updated !== false || get_option('digages_currency_order') === $order) {
        wp_send_json_success('Order updated successfully');
    } else {
        wp_send_json_error('Failed to update order');
    }
}

// Exchange rate fetching function - Add to main plugin file
function digages_fetch_exchange_rate($from, $to) {
    $time = date("His");
    $api_url = "https://app.digages.com/api/rate.php?from={$from}&to={$to}&amount=1&v=".$time;
    
    $response = wp_remote_get($api_url, array(
        'timeout' => 30,
        'sslverify' => false
    ));
    
    if (is_wp_error($response)) {
        //error_log('Exchange rate API error: ' . $response->get_error_message());
        return false;
    }
    
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    
    if (isset($data['success']) && $data['success'] && isset($data['result'])) {
        return floatval($data['result']);
    }
    
    //error_log('Exchange rate API response error: ' . $body);
    return false;
}


if ($action === 'save_and_update') {
    $selected_currencies = get_option('digages_fiat_currencies', array($default_currency));
    $currency_rates = get_option('digages_currency_rates', array());

    // ✅ Save default currency with rate = 1.00
    $currency_rates[$default_currency] = array(
        'rate' => 1.00,
        'decimals' => 2, // or 0 if you want no decimal for base currency
        'updated' => current_time('mysql')
    );

    foreach ($selected_currencies as $currency) {
        if ($currency === $default_currency) continue; // Already added above

        $rate = isset($_POST['rate_' . $currency]) ? floatval($_POST['rate_' . $currency]) : 1.00;
        $decimals = isset($_POST['decimals_' . $currency]) ? intval($_POST['decimals_' . $currency]) : 2;

        $currency_rates[$currency] = array(
            'rate' => $rate,
            'decimals' => $decimals,
            'updated' => current_time('mysql')
        );
    }

    update_option('digages_currency_rates', $currency_rates);
}
?>

<?php // phpcs:enable ?> 
