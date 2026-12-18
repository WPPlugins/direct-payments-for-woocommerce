<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly

// Register the custom order status
function digages_register_checkout_draft_order_status() {
    register_post_status('wc-checkout-draft', array(
        'label'                     => __( 'Checkout Draft', 'direct-payments-for-woocommerce' ),
        'public'                    => true,
        'exclude_from_search'       => false,
        'show_in_admin_all_list'    => true,
        'show_in_admin_status_list' => true,
        /* translators: %s: number of orders in Checkout Draft status */
        'label_count'               => _n_noop(
            ( 'Checkout Draft <span class="count">' . esc_html__( '(%s)', 'direct-payments-for-woocommerce' ) . '</span>' ),
            ( 'Checkout Draft <span class="count">' . esc_html__( '(%s)', 'direct-payments-for-woocommerce' ) . '</span>' ),
            'direct-payments-for-woocommerce'
        )
    ));
}
add_action('init', 'digages_register_checkout_draft_order_status');

// Add the custom status to WooCommerce order statuses
function digages_add_checkout_draft_to_order_statuses($order_statuses) {
    $new_order_statuses = array();
    foreach ($order_statuses as $key => $status) {
        $new_order_statuses[$key] = $status;
        if ('wc-pending' === $key) {
            $new_order_statuses['wc-checkout-draft'] = 'Checkout Draft';
        }
    }
    return $new_order_statuses;
}
add_filter('wc_order_statuses', 'digages_add_checkout_draft_to_order_statuses');

// Set custom order status only for classic checkout-created front-end orders.
function digages_set_custom_order_status($order_id) {
    if (is_admin()) {
        return;
    }

    // Let WooCommerce Blocks / Store API manage its own draft-order lifecycle.
    if ( defined('REST_REQUEST') && REST_REQUEST ) {
        return;
    }

    $order = wc_get_order($order_id);

    if ($order && $order->get_payment_method() === 'digages_direct_payments' && $order->get_status() !== 'on-hold') {
        $order->update_status('wc-checkout-draft', 'Order set to draft for payment processing.');
        $order->save();
    }
}
add_action('woocommerce_new_order', 'digages_set_custom_order_status', 10, 1);

function digages_allow_admin_status_changes($order_statuses) {
    if (is_admin()) {
        return $order_statuses;
    }
    return $order_statuses;
}
add_filter('wc_order_statuses', 'digages_allow_admin_status_changes', 20);

?>
