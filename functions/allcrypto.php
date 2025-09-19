<?php

// phpcs:disable

/**
 * Get list of all cryptocurrencies from CoinGecko.
 *
 * @return array|WP_Error Array of cryptocurrencies or WP_Error on failure.
 */
function digages_get_all_cryptocurrencies() {
    $transient_key = 'digages_crypto_list';
    $cryptos = get_transient( $transient_key );

    // Return cached data if available
    if ( false !== $cryptos ) {
        return $cryptos;
    }
    $time = date("His"); 
    // Fetch from CoinGecko API
    $response = wp_remote_get( 'https://app.digages.com/api/crypto_details.json?v='.$time, array(
        'timeout' => 20,
    ) );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body );

    if ( ! is_array( $data ) || empty( $data ) ) {
        return new WP_Error( 'no_data', __( 'No cryptocurrency data found.', 'direct-payments-for-woocommerce' ) );
    }

    // Cache for 24 hours
    set_transient( $transient_key, $data, DAY_IN_SECONDS );

    return $data;
}
?>

<?php // phpcs:enable ?> 
