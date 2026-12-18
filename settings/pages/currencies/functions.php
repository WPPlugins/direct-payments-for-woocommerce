<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// Register AJAX handlers for currency management
add_action('wp_ajax_fetch_exchange_rate', 'digages_handle_fetch_exchange_rate');
add_action('wp_ajax_save_currency_rate', 'digages_handle_save_currency_rate');
add_action('wp_ajax_fetch_all_rates', 'digages_handle_fetch_all_rates');
add_action('wp_ajax_update_currency_order', 'digages_handle_update_currency_order');

/**
 * Handle AJAX request to fetch exchange rate.
 */
function digages_handle_fetch_exchange_rate() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( esc_html__( 'Insufficient permissions', 'direct-payments-for-woocommerce' ) );
    }

    // Verify nonce
    check_ajax_referer( 'currency_nonce', 'nonce' );

    // Validate and sanitize inputs
    $from_currency = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
    $to_currency   = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';

    if ( empty( $from_currency ) || empty( $to_currency ) ) {
        wp_send_json_error( esc_html__( 'Missing currency parameters.', 'direct-payments-for-woocommerce' ) );
    }

    $rate = digages_fetch_exchange_rate( $from_currency, $to_currency );

    if ( false !== $rate ) {
        wp_send_json_success( array( 'rate' => $rate ) );
    } else {
        wp_send_json_error( esc_html__( 'Failed to fetch exchange rate', 'direct-payments-for-woocommerce' ) );
    }
}

/**
 * Handle AJAX request to save currency rate.
 */
function digages_handle_save_currency_rate() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( esc_html__( 'Insufficient permissions', 'direct-payments-for-woocommerce' ) );
    }

    check_ajax_referer( 'currency_nonce', 'nonce' );

    $currency = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : '';
    $rate     = isset( $_POST['rate'] ) ? floatval( wp_unslash( $_POST['rate'] ) ) : 0;
    $decimals = isset( $_POST['decimals'] ) ? intval( wp_unslash( $_POST['decimals'] ) ) : 2;

    if ( empty( $currency ) ) {
        wp_send_json_error( esc_html__( 'Currency not provided', 'direct-payments-for-woocommerce' ) );
    }

    $currency_rates = get_option( 'digages_currency_rates', array() );

    $currency_rates[ $currency ] = array(
        'rate'     => $rate,
        'decimals' => $decimals,
        'updated'  => current_time( 'mysql' ),
    );

    update_option( 'digages_currency_rates', $currency_rates );

    wp_send_json_success( esc_html__( 'Rate saved successfully', 'direct-payments-for-woocommerce' ) );
}

/**
 * Handle AJAX request to fetch all exchange rates.
 */
function digages_handle_fetch_all_rates() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( esc_html__( 'Insufficient permissions', 'direct-payments-for-woocommerce' ) );
    }

    check_ajax_referer( 'currency_nonce', 'nonce' );

    $default_currency     = get_woocommerce_currency();
    $selected_currencies  = get_option( 'digages_fiat_currencies', array( $default_currency ) );

    $updated_rates = array();

    foreach ( $selected_currencies as $currency ) {
        $rate = digages_fetch_exchange_rate( $default_currency, $currency );
        if ( false !== $rate ) {
            $updated_rates[ $currency ] = $rate;
        }
    }

    wp_send_json_success( $updated_rates );
}

/**
 * Handle AJAX request to update currency order.
 */
function digages_handle_update_currency_order() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( esc_html__( 'Insufficient permissions', 'direct-payments-for-woocommerce' ) );
    }

    check_ajax_referer( 'currency_nonce', 'nonce' );

    $order = array();

    if ( isset( $_POST['order'] ) && is_array( $_POST['order'] ) ) {
        $order = array_map(
            'sanitize_text_field',
            wp_unslash( $_POST['order'] )
        );
        $order = array_filter( $order );
    }

    $updated = update_option( 'digages_currency_order', $order );

    if ( false !== $updated || get_option( 'digages_currency_order' ) === $order ) {
        wp_send_json_success( esc_html__( 'Order updated successfully', 'direct-payments-for-woocommerce' ) );
    } else {
        wp_send_json_error( esc_html__( 'Failed to update order', 'direct-payments-for-woocommerce' ) );
    }
}

/**
 * Fetch live exchange rate from API.
 */
function digages_fetch_exchange_rate( $from, $to ) {
    $time    = gmdate( 'His' );
    $api_url = esc_url_raw( "https://pub.digages.com/api/rate.php?from={$from}&to={$to}&amount=1&v={$time}" );

    $response = wp_remote_get(
        $api_url,
        array(
            'timeout'   => 30,
            'sslverify' => false,
        )
    );

    if ( is_wp_error( $response ) ) {
        return false;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( isset( $data['success'], $data['result'] ) && true === $data['success'] ) {
        return floatval( $data['result'] );
    }

    return false;
}

/**
 * Save and update currency rates (non-AJAX context).
 */
if ( isset( $action ) && 'save_and_update' === $action ) {
    if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'currency_nonce' ) ) {
        wp_die( esc_html__( 'Nonce verification failed', 'direct-payments-for-woocommerce' ) );
    }
// phpcs:disable 
    $default_currency    = get_woocommerce_currency();
    $selected_currencies = get_option( 'digages_fiat_currencies', array( $default_currency ) );
    $currency_rates      = get_option( 'digages_currency_rates', array() );

    $currency_rates[ $default_currency ] = array(
        'rate'     => 1.00,
        'decimals' => 2,
        'updated'  => current_time( 'mysql' ),
    );

    foreach ( $selected_currencies as $currency ) {
        if ( $currency === $default_currency ) {
            continue;
        }

        $rate     = isset( $_POST[ 'rate_' . $currency ] ) ? floatval( wp_unslash( $_POST[ 'rate_' . $currency ] ) ) : 1.00;
        $decimals = isset( $_POST[ 'decimals_' . $currency ] ) ? intval( wp_unslash( $_POST[ 'decimals_' . $currency ] ) ) : 2;

        $currency_rates[ $currency ] = array(
            'rate'     => $rate,
            'decimals' => $decimals,
            'updated'  => current_time( 'mysql' ),
        );
    }

    update_option( 'digages_currency_rates', $currency_rates );
    // phpcs:enable
}

?>