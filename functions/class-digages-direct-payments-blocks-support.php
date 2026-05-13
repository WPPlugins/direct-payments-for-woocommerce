<?php

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Digages_Direct_Payments_Blocks_Support extends AbstractPaymentMethodType {
    protected $name = 'digages_direct_payments';
    protected $settings = array();

    public function initialize() {
        $this->settings = get_option( 'woocommerce_' . $this->name . '_settings', array() );
    }

    public function is_active() {
        return ! empty( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
    }

    public function get_payment_method_script_handles() {
        wp_register_script(
            'digages-direct-payments-blocks',
            plugin_dir_url( __FILE__ ) . '../assets/js/digages-blocks.js',
            array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
            '2.4.9.1',
            true
        );

        return array( 'digages-direct-payments-blocks' );
    }

    public function get_payment_method_data() {
        $title = ! empty( $this->settings['title'] ) ? $this->settings['title'] : __( 'Direct Payments for Woocommerce', 'direct-payments-for-woocommerce' );
        $description = ! empty( $this->settings['description'] ) ? $this->settings['description'] : __( 'Pay instantly with bank transfers, mobile money, and peer-to-peer apps.', 'direct-payments-for-woocommerce' );
        $supports = array( 'products' );

        if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
            $gateways = WC()->payment_gateways()->payment_gateways();

            if ( isset( $gateways[ $this->name ] ) && is_array( $gateways[ $this->name ]->supports ) ) {
                $supports = $gateways[ $this->name ]->supports;
            }
        }

        return array(
            'title'       => $title,
            'description' => $description,
            'supports'    => array_values( array_filter( $supports, 'is_string' ) ),
        );
    }
}
?>
