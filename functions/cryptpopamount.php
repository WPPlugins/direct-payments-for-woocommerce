<?php
/**
 * Digages Crypto Calculator - Simple PHP Handler
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}


// phpcs:disable

/**
 * Enqueue scripts
 */
function digages_crypto_enqueue_scripts() {
    wp_enqueue_script('jquery');
    
    // wp_enqueue_script(
    //     'digages-crypto-calculator',
    //     plugin_dir_url(__FILE__) . '../frontend/cryptpopamounts.js',
    //     array('jquery'),
    //     '1.0.0',
    //     true
    // );  
    
   $convertoptiondb = get_option( 'digages_crypto_transfer_convert' );

if ($convertoptiondb =='yes' ) {
    wp_enqueue_script(
        'digages-crypto-calculatorr',
        plugin_dir_url(__FILE__) . '../frontend/cryptpopamountt.js',
        array('jquery'),
        '1.0.0',
        true
    );
    // Value exists
} else {
}


    


    // Get site currency
    $site_currency = 'usd';
    if (function_exists('get_woocommerce_currency')) {
        $site_currency = strtolower(get_woocommerce_currency());
    }

    wp_localize_script('digages-crypto-calculatorr', 'digages_crypto_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('digages_crypto_nonce'),
        'site_currency' => $site_currency
    ));
}
add_action('wp_enqueue_scripts', 'digages_crypto_enqueue_scripts');

/**
 * AJAX handler
 */
function digages_crypto_get_price_ajax() {
    //error_log('Digages Crypto AJAX called');

    // Verify nonce
    if (!wp_verify_nonce(wp_unslash($_POST['nonce']), 'digages_crypto_nonce')) {
        //error_log('Nonce verification failed');
        wp_send_json_error('Security check failed');
        return;
    }

    // Get and sanitize data
    $cryptocurrency = isset($_POST['cryptocurrency']) ? sanitize_text_field(wp_unslash($_POST['cryptocurrency'])) : '';
    $currency = isset($_POST['currency']) ? sanitize_text_field(wp_unslash($_POST['currency'])) : 'usd';
    $amount = isset($_POST['amount']) ? floatval(wp_unslash($_POST['amount'])) : 0;

    //error_log('Crypto: ' . $cryptocurrency . ', Currency: ' . $currency . ', Amount: ' . $amount);

    // Validate inputs
    if (empty($cryptocurrency) || $amount <= 0) {
        //error_log('Invalid input data');
        wp_send_json_error('Invalid input');
        return;
    }

    // Call your existing function
    $result = digages_crypto_get_price($cryptocurrency, $currency, $amount);
    //error_log('Function result: ' . $result);

    if ($result !== false) {
        wp_send_json_success(array('result' => $result));
    } else {
        wp_send_json_error('Unable to get price');
    }
}
add_action('wp_ajax_digages_crypto_get_price_ajax', 'digages_crypto_get_price_ajax');
add_action('wp_ajax_nopriv_digages_crypto_get_price_ajax', 'digages_crypto_get_price_ajax');
?>


<?php // phpcs:enable ?> 
