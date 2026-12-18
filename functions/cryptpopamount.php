<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
/**
 * Digages Crypto Calculator - Simple PHP Handler
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue scripts
 */
function digages_crypto_enqueue_scripts() {
    wp_enqueue_script('jquery');
    
    // wp_enqueue_script(
    //     'digages-crypto-calculator',
    //     plugin_dir_url(__FILE__) . '../frontend/cryptpopamounts.js',
    //     array('jquery'),
    //     '2.6.2',
    //     true
    // );
    
$convertoptiondb = get_option( 'digages_crypto_transfer_convert' );
if ( function_exists( 'digages_woodp_get_active_payment_records' ) ) {
    $has_record_conversion_option = false;
    $has_auto_convert_record      = false;
    foreach ( digages_woodp_get_active_payment_records() as $record ) {
        if ( 'crypto' === $record['type'] && isset( $record['account']['conversion_option'] ) ) {
            $has_record_conversion_option = true;
            $has_auto_convert_record      = $has_auto_convert_record || 'auto' === $record['account']['conversion_option'];
        }
    }
    if ( $has_record_conversion_option ) {
        $convertoptiondb = $has_auto_convert_record ? 'yes' : 'no';
    }
}

if ($convertoptiondb =='yes' ) {
    wp_enqueue_script(
        'digages-crypto-calculatorr',
        plugin_dir_url(__FILE__) . '../frontend/cryptpopamountt.js',
        array('jquery'),
        digages_woodp_asset_version(),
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
 
    check_ajax_referer( 'digages_crypto_nonce', 'nonce' );
    
    // Get and sanitize data
    $cryptocurrency = isset($_POST['cryptocurrency']) ? sanitize_text_field(wp_unslash($_POST['cryptocurrency'])) : '2.6.3';
    $currency = isset($_POST['currency']) ? sanitize_text_field(wp_unslash($_POST['currency'])) : 'usd';
    $amount = isset($_POST['amount']) ? floatval(wp_unslash($_POST['amount'])) : 0;

    //error_log('Crypto: ' . $cryptocurrency . ', Currency: ' . $currency . ', Amount: ' . $amount);

    // Validate inputs
    if (empty($cryptocurrency) || $amount <= 0) {
        //error_log('Invalid input data');
        wp_send_json_error(__( 'Invalid input', 'direct-payments-for-woocommerce' ));
        return;
    }

    // Call your existing function
    $result = digages_crypto_get_price($cryptocurrency, $currency, $amount);
    //error_log('Function result: ' . $result);

    if ($result !== false) {
        wp_send_json_success(array('result' => $result));
    } else {
        wp_send_json_error(__( 'Unable to get price', 'direct-payments-for-woocommerce' ));
    }
}
add_action('wp_ajax_digages_crypto_get_price_ajax', 'digages_crypto_get_price_ajax');
add_action('wp_ajax_nopriv_digages_crypto_get_price_ajax', 'digages_crypto_get_price_ajax');
?>
