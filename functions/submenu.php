<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

// Main Submenu page (Direct Payments)
function digages_direct_payments_menu() {
    add_submenu_page(
        'woocommerce',
        __( 'Direct Payments', 'direct-payments-for-woocommerce' ),
        __( 'Direct Payments', 'direct-payments-for-woocommerce' ),
        'manage_woocommerce',
        'digages-direct-payments',
        'digages_direct_orders_page_callback'
    );
}
// Calls the function to admin section
add_action('admin_menu', 'digages_direct_payments_menu');

/** Render the shared plugin header before setup widgets and admin notices. */
function digages_woodp_admin_page_header() {
    $screen = get_current_screen();
    if ( ! $screen ) {
        return;
    }
    $titles = array(
        'woocommerce_page_digages-direct-payments' => __( 'Direct Payments', 'direct-payments-for-woocommerce' ),
        'admin_page_direct-payments-refunds' => __( 'Refunds', 'direct-payments-for-woocommerce' ),
    );
    if ( ! isset( $titles[ $screen->id ] ) ) {
        return;
    }
    $digages_page_title = $titles[ $screen->id ];
    include_once dirname( __DIR__ ) . '/directpayment/header.php';
}
add_action( 'in_admin_header', 'digages_woodp_admin_page_header' );

/** Explain an enabled gateway with no selected, enabled payment records. */
function digages_woodp_missing_payment_details_notice() {
    $screen = get_current_screen();
    if ( ! current_user_can( 'manage_woocommerce' ) || ! $screen ) {
        return;
    }
    $is_settings = 'woocommerce_page_wc-settings' === $screen->id
        && isset( $_GET['section'] ) && 'digages_direct_payments' === sanitize_key( wp_unslash( $_GET['section'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only screen check.
    // WooCommerce hides generic notices; render inside its checkout settings form.
    if ( $is_settings && 'admin_notices' === current_action() ) {
        return;
    }
    if ( ! $is_settings && 'woocommerce_page_digages-direct-payments' !== $screen->id ) {
        return;
    }
    $settings = get_option( 'woocommerce_digages_direct_payments_settings', array() );
    if ( 'yes' !== ( $settings['enabled'] ?? 'no' ) || digages_woodp_get_active_record_ids() ) {
        return;
    }
    ?>
    <div class="digages-woodp-configuration-warning" role="alert">
        <p><?php esc_html_e( "You haven't selected a payment method for checkout.", 'direct-payments-for-woocommerce' ); ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments#woodp-checkout-payment-methods' ) ); ?>"><?php esc_html_e( 'Select Payment Method', 'direct-payments-for-woocommerce' ); ?></a></p>
    </div>
    <?php
}
add_action( 'admin_notices', 'digages_woodp_missing_payment_details_notice' );
add_action( 'woocommerce_settings_checkout', 'digages_woodp_missing_payment_details_notice', 5 );


/** Keep fragment navigation aligned after WooCommerce enhances the selector. */
function digages_woodp_enqueue_payment_methods_anchor( $hook ) {
    if ( 'woocommerce_page_wc-settings' !== $hook
        || ! isset( $_GET['section'] )
        || 'digages_direct_payments' !== sanitize_key( wp_unslash( $_GET['section'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only screen check.
        return;
    }
    $file = dirname( __DIR__ ) . '/assets/js/checkout-payment-methods-anchor.js';
    wp_enqueue_script( 'digages-checkout-payment-methods-anchor', plugins_url( 'assets/js/checkout-payment-methods-anchor.js', dirname( __DIR__ ) . '/digages.php' ), array( 'jquery' ), digages_woodp_asset_version( $file ), true );
}
add_action( 'admin_enqueue_scripts', 'digages_woodp_enqueue_payment_methods_anchor' );

?>