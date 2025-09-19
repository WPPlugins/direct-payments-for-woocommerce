<?php
// Add this function to your main plugin file or functions.php

// phpcs:disable

// Simple AJAX handler to check currency availability
function digages_check_currency_availability() {
    // Verify nonce for security
    if (!wp_verify_nonce($_POST['nonce'], 'digages_send_p2p_confirmation')) {
        wp_die('Security check failed');
    }
    
    // Get the selected currency from the AJAX request
    $selected_currency = sanitize_text_field($_POST['currency']);
    
    // Get data from WordPress options
    $bankTransfers = get_option('digages_direct_bank_accounts', []);
    $mobileMoney = get_option('digages_direct_mobile_accounts', []);
    $cryptoMoney = get_option('digages_direct_crypto_accounts', []);
    $p2pPayments = get_option('digages_direct_p2p_accounts', []);
    
    // Get currency rates and calculate exchange rate
    $currency_rates = get_option('digages_currency_rates', []); 
    $exchange_rate = digages_get_currency_exchange_rate($selected_currency, $currency_rates);
    $decimals = digages_get_currency_decimals($selected_currency, $currency_rates); 
    
    // Check each payment method separately
    $availability = array(
        'bank' => digages_check_currency_in_method($selected_currency, $bankTransfers, 'bank_currency'),
        'mobile' => digages_check_currency_in_method($selected_currency, $mobileMoney, 'mobile_currency'),
        'crypto' => digages_check_currency_in_method($selected_currency, $cryptoMoney, 'crypto_currency'),
        'p2p' => digages_check_currency_in_method($selected_currency, $p2pPayments, 'p2p_currency'),
        'selected_currency' => $selected_currency,
        'exchange_rate' => $exchange_rate,
        'decimals' => $decimals, 
    );
    
    // Return the response
    wp_send_json_success($availability);
}

// Helper function to get exchange rate for selected currency
function digages_get_currency_exchange_rate($selected_currency, $currency_rates) {
    // Default rate if currency not found
    $default_rate = 1.0;
    
    if (!is_array($currency_rates) || empty($currency_rates)) {
        return $default_rate;
    }
    
    if (isset($currency_rates[$selected_currency]['rate'])) {
        return floatval($currency_rates[$selected_currency]['rate']);
    }
    
    return $default_rate;
}

// Helper function to get currency decimals
function digages_get_currency_decimals($selected_currency, $currency_rates) {
    // Default decimals
    $default_decimals = 2;
    
    if (!is_array($currency_rates) || empty($currency_rates)) {
        return $default_decimals;
    }
    
    if (isset($currency_rates[$selected_currency]['decimals'])) {
        return intval($currency_rates[$selected_currency]['decimals']);
    }
    
    return $default_decimals;
}

// Helper function to check if currency exists in a specific payment method
function digages_check_currency_in_method($currency, $paymentMethods, $currencyField) {
    if (!is_array($paymentMethods) || empty($paymentMethods)) {
        return false;
    }
    
    foreach ($paymentMethods as $method) {
        if (isset($method[$currencyField]) && $method[$currencyField] === $currency) {
            return true;
        }
    }
    return false;
}

// Hook the AJAX actions
add_action('wp_ajax_digages_check_currency_availability', 'digages_check_currency_availability');
add_action('wp_ajax_nopriv_digages_check_currency_availability', 'digages_check_currency_availability');
?>


<?php // phpcs:enable ?> 
