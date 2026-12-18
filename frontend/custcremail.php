<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$default_customer_email = "Crypto Details\nCryptocurrency: [cryptocurrency]\nWallet Address: [wallet_address]\nNetwork: [network]";
$customer_email         = get_option( 'digages_crypto_transfer_customer_email', $default_customer_email );
$customer_email         = strtr(
    $customer_email,
    array(
        '[cryptocurrency]' => '<span class="tumazcrypname"></span>',
        '[wallet_address]' => '<span class="tumazcrypnumber"></span>',
        '[network]'        => '<span class="tumazcrypaccount"></span>',
    )
);

$customer_email_lines = preg_split( '/\r\n|\r|\n/', trim( $customer_email ) );
if ( '' !== trim( $customer_email ) && ! empty( $customer_email_lines ) ) {
    echo '<h2>' . wp_kses_post( array_shift( $customer_email_lines ) ) . '</h2>';
    if ( ! empty( $customer_email_lines ) ) {
        echo '<ul>';
        foreach ( $customer_email_lines as $customer_email_line ) {
            echo '<li>' . wp_kses_post( $customer_email_line ) . '</li>';
        }
        echo '</ul>';
    }
}
