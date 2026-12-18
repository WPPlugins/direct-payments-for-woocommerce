<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$default_customer_email = "Bank Transfer Details\nBank Name: [bank_name]\nAccount Number: [account_number]\nAccount Name: [account_name]";
$customer_email         = get_option( 'digages_bank_transfer_customer_email', $default_customer_email );
$customer_email         = strtr(
    $customer_email,
    array(
        '[bank_name]'      => '<span class="tumazbankname"></span>',
        '[account_number]' => '<span class="tumazbanknumber"></span>',
        '[account_name]'   => '<span class="tumazbankaccount"></span>',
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
