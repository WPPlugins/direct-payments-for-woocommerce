<?php

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Digages_Direct_Payments_Blocks_Support extends AbstractPaymentMethodType {
    protected $name = 'digages_direct_payments';
    protected $settings = array();
    protected $record = null;

    public function __construct( $name = 'digages_direct_payments', $record = null ) {
        $this->name   = $name;
        $this->record = $record;
    }

    public function initialize() {
        $this->settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
    }

    public function is_active() {
        return ! empty( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
    }

    public function get_payment_method_script_handles() {
        static $localized = false;
        wp_register_script(
            'digages-direct-payments-blocks',
            plugin_dir_url( __FILE__ ) . '../assets/js/digages-blocks.js',
            array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
            digages_woodp_asset_version(),
            true
        );

        $methods = array();
        $default_records = function_exists( 'digages_woodp_get_checkout_records' ) ? digages_woodp_get_checkout_records( 'default' ) : array();
        $separate_records = function_exists( 'digages_woodp_get_checkout_records' ) ? digages_woodp_get_checkout_records( 'separate' ) : array();
        if ( ! empty( $default_records ) || empty( $separate_records ) ) {
            $methods[] = array(
                'id'          => 'digages_direct_payments',
                'title'       => ! empty( $this->settings['title'] ) ? $this->settings['title'] : __( 'Direct Payments', 'direct-payments-for-woocommerce' ),
                'description' => ! empty( $this->settings['description'] ) ? digages_woodp_format_message( $this->settings['description'] ) : '',
                'icon'        => '',
                'icons'       => digages_woodp_group_checkout_logos(),
            );
        }
        foreach ( $separate_records as $record ) {
            $methods[] = array(
                'id'          => $record['gateway_id'],
                'title'       => digages_woodp_checkout_title( $record ),
                'description' => isset( $record['account']['checkout_description'] ) ? digages_woodp_format_message( $record['account']['checkout_description'] ) : '',
                'icon'        => digages_woodp_logo_for_placement($record['account'],'default'),
            );
        }
        if ( ! $localized ) {
            wp_localize_script( 'digages-direct-payments-blocks', 'digagesWoodpBlockMethods', array( 'methods' => $methods ) );
            $localized = true;
        }

        return array( 'digages-direct-payments-blocks' );
    }

    public function get_payment_method_data() {
        if ( $this->record ) {
            return array(
                'id'          => $this->name,
                'title'       => digages_woodp_checkout_title( $this->record ),
                'description' => isset( $this->record['account']['checkout_description'] ) ? digages_woodp_format_message( $this->record['account']['checkout_description'] ) : '',
                'icon'        => digages_woodp_logo_for_placement($this->record['account'],'default'),
                'supports'    => function_exists( 'digages_woodp_recurring_payments_enabled' ) && digages_woodp_recurring_payments_enabled()
                    ? array( 'products', 'subscriptions' )
                    : array( 'products' ),
            );
        }
        $title = ! empty( $this->settings['title'] ) ? $this->settings['title'] : __( 'Direct Payments for Woocommerce', 'direct-payments-for-woocommerce' );
        $description = ! empty( $this->settings['description'] ) ? $this->settings['description'] : __( 'Pay instantly with bank transfers, mobile money, and peer-to-peer apps.', 'direct-payments-for-woocommerce' );
        $supports = array( 'products' );

        if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
            $gateways = WC()->payment_gateways()->payment_gateways();

            if ( isset( $gateways[ $this->name ] ) && is_array( $gateways[ $this->name ]->supports ) ) {
                $supports = $gateways[ $this->name ]->supports;
            }
        }

        if ( ! function_exists( 'digages_woodp_recurring_payments_enabled' ) || ! digages_woodp_recurring_payments_enabled() ) {
            $subscription_features = function_exists( 'digages_woodp_subscription_features' ) ? digages_woodp_subscription_features() : array( 'subscriptions' );
            $supports = array_diff( $supports, $subscription_features );
        }

        return array(
            'title'       => $title,
            'icons'       => digages_woodp_group_checkout_logos(),
            'description' => digages_woodp_format_message( $description ),
            'supports'    => array_values( array_filter( $supports, 'is_string' ) ),
        );
    }
}
?>
