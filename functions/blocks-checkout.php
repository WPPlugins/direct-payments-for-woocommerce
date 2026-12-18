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

    if ( function_exists( 'digages_woodp_selected_order_record' ) ) {
        $selected_record = digages_woodp_selected_order_record( $order );
        if ( $selected_record && 'thankyou' === ( isset( $selected_record['account']['payment_flow'] ) ? $selected_record['account']['payment_flow'] : 'popup' ) ) {
            return false;
        }
    }

    if ( $order->get_meta( '_digages_popup_payment_submitted_at', true ) ) {
        return false;
    }

    // A customer coming from the Payment Center may reopen the existing
    // instructions. Access remains protected by ownership or the order key.
    $payment_center_request = isset( $_GET['digages_payment_center'] )
        && '1' === sanitize_text_field( wp_unslash( $_GET['digages_payment_center'] ) );

    if (
        $payment_center_request
        && function_exists( 'digages_payment_center_can_access_order' )
        && digages_payment_center_can_access_order( $order )
    ) {
        return true;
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
    $currency_symbol = function_exists( 'digages_woodp_currency_symbol_text' )
        ? digages_woodp_currency_symbol_text( $order_currency )
        : ( function_exists( 'get_woocommerce_currency_symbol' )
            ? html_entity_decode( get_woocommerce_currency_symbol( $order_currency ), ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) )
            : $order_currency );

    $scope = digages_woodp_order_popup_scope( $order );

    return array(
        'orderId'     => $order->get_id(),
        'orderKey'    => $order->get_order_key(),
        'firstName'   => $order->get_billing_first_name(),
        'lastName'    => $order->get_billing_last_name(),
        'email'       => $order->get_billing_email(),
        'currency'    => $currency_symbol,
        'currencyCode' => $order_currency,
        'paymentGateway' => 'digages_direct_payments',
        'amount'      => wc_format_decimal( $order->get_total(), wc_get_price_decimals() ),
        'redirectUrl' => $order->get_checkout_order_received_url(),
        'autoOpen'    => true,
        'selectedRecord' => 'digages_direct_payments' === $scope ? '' : $scope,
    );
}

function digages_woodp_enqueue_order_received_modal_assets( $order ) {
    if ( ! digages_woodp_should_render_order_received_modal( $order ) ) {
        return;
    }

    $script_file = dirname( __DIR__ ) . '/assets/js/digages-blocks-order-received.js';

    wp_enqueue_script(
        'digages-direct-payments-order-received',
        plugin_dir_url( __FILE__ ) . '../assets/js/digages-blocks-order-received.js',
        array( 'jquery' ),
        digages_woodp_asset_version( $script_file ),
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
            if ( function_exists( 'digages_woodp_get_checkout_records' ) ) {
                foreach ( digages_woodp_get_checkout_records( 'separate' ) as $record ) {
                    $payment_method_registry->register( new Digages_Direct_Payments_Blocks_Support( $record['gateway_id'], $record ) );
                }
            }
        }
    );
}
add_action( 'woocommerce_blocks_loaded', 'digages_woodp_register_blocks_integration' );
?>
