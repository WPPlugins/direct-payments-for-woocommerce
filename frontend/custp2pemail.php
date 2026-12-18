<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$default_customer_email = "Peer-to-Peer Details\nPlatform Name: [platform_name]\n[account_type]: [account_id]\nAccount Name: [account_name]";
$customer_email         = get_option( 'digages_p2p_transfer_customer_email', $default_customer_email );
$customer_email         = strtr(
    $customer_email,
    array(
        '[platform_name]' => esc_html( $p2p['p2p_name'] ?? '' ),
        '[account_type]'  => esc_html( $p2p['account_type'] ?? '' ),
        '[account_id]'    => esc_html( $p2p['account_id'] ?? '' ),
        '[account_name]'  => esc_html( $p2p['account_name'] ?? '' ),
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
