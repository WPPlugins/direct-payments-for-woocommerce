<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function digages_woodp_should_render_order_received_modal( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return false;
    }

    if ( $order->get_payment_method() !== 'digages_direct_payments' ) {
        return false;
    }

    $before_payment = digages_woodp_get_option( 'before_payment', 'checkout-draft' );

    // Remove wc- prefix if it exists
    $before_payment = preg_replace( '/^wc-/', '', $before_payment );

    return in_array(
        $order->get_status(),
        array(
            'pending',
            'checkout-draft',
            $before_payment,
        ),
        true
    );

}

function digages_woodp_get_order_received_context( $order ) {
    $order_currency = $order->get_currency();
    $currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
        ? get_woocommerce_currency_symbol( $order_currency )
        : $order_currency;

    return array(
        'orderId'     => $order->get_id(),
        'firstName'   => $order->get_billing_first_name(),
        'lastName'    => $order->get_billing_last_name(),
        'email'       => $order->get_billing_email(),
        'currency'    => $currency_symbol,
        'amount'      => wc_format_decimal( $order->get_total(), wc_get_price_decimals() ),
        'redirectUrl' => $order->get_checkout_order_received_url(),
        'autoOpen'    => true,
    );
}

function digages_woodp_enqueue_order_received_modal_assets( $order ) {
    if ( ! digages_woodp_should_render_order_received_modal( $order ) ) {
        return;
    }

    wp_enqueue_script(
        'digages-direct-payments-order-received',
        plugin_dir_url( __FILE__ ) . '../assets/js/digages-blocks-order-received.js',
        array( 'jquery' ),
        '2.4.9.1',
        true
    );

    wp_localize_script(
        'digages-direct-payments-order-received',
        'digagesDirectPaymentContext',
        digages_woodp_get_order_received_context( $order )
    );
}

function digages_woodp_render_order_received_modal( $order_id ) {
    $order = wc_get_order( $order_id );

    if ( ! digages_woodp_should_render_order_received_modal( $order ) ) {
        return;
    }

    digages_woodp_enqueue_order_received_modal_assets( $order );
    digages_render_direct_payment_modal();
}
add_action( 'woocommerce_thankyou', 'digages_woodp_render_order_received_modal', 5 );

function digages_woodp_register_blocks_integration() {
    if ( ! class_exists( 'Automattic\\WooCommerce\\Blocks\\Payments\\Integrations\\AbstractPaymentMethodType' ) ) {
        return;
    }

    require_once plugin_dir_path( __FILE__ ) . 'class-digages-direct-payments-blocks-support.php';

    add_action(
        'woocommerce_blocks_payment_method_type_registration',
        function( $payment_method_registry ) {
            $payment_method_registry->register( new Digages_Direct_Payments_Blocks_Support() );
        }
    );
}
add_action( 'woocommerce_blocks_loaded', 'digages_woodp_register_blocks_integration' );
?>
