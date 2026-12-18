<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function digages_plugin_notice_v26() {
    if ( get_user_meta( get_current_user_id(), 'digages_plugin_notice_dismissed_v26', true ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $logo          = plugins_url( 'img/logo.svg', __FILE__ );
    $dismiss       = plugins_url( 'img/dismiss.svg', __FILE__ );
    $settings_url  = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments' );
    $preferences   = add_query_arg(
        array(
            'page'     => 'direct-payments-workflow',
            '_wpnonce' => wp_create_nonce( 'digages_direct_payments_nonce' ),
        ),
        admin_url( 'admin.php' )
    );
    $dashboard_url = function_exists( 'digages_payment_center_account_url' ) ? digages_payment_center_account_url() : ( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'direct-payments' ) : site_url( '/my-account/direct-payments/' ) );
    $is_pro        = defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO;
    $third_url     = $is_pro
        ? add_query_arg(
            array(
                'page'     => 'direct-payments-payment-methods',
                '_wpnonce' => wp_create_nonce( 'digages_direct_payments_nonce' ),
            ),
            admin_url( 'admin.php' )
        )
        : 'https://digages.com/direct-payments-for-woocommerce/';
    $third_label   = $is_pro ? __( 'Payment Methods', 'direct-payments-for-woocommerce' ) : __( 'Upgrade to PRO', 'direct-payments-for-woocommerce' );
    ?>
    <div class="digages-plugin-notice notice is-dismissible" style="border-left-color:#533582 !important;padding:0 !important;">
        <div class="digages-notice-container">
            <div class="digages-notice-container-item1">
                <div class="digages-notice-container-item1-txt">🚀 <?php esc_html_e( 'Welcome to Direct Payments v2.6', 'direct-payments-for-woocommerce' ); ?></div>
                <div>
                    <?php esc_html_e( 'Meet our new Direct Payments ', 'direct-payments-for-woocommerce' ); ?><a href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'customer dashboard', 'direct-payments-for-woocommerce' ); ?></a><?php esc_html_e( ', along with separated payment methods at checkout and checkout icons. You can also remove the payment popup for faster checkout, recover abandoned payments, and more. Read the ', 'direct-payments-for-woocommerce' ); ?><a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=cwu5u75" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'full blog announcement', 'direct-payments-for-woocommerce' ); ?></a>.
                </div>
                <div class="digages-notice-container-item1-btn">
                    <div><a href="<?php echo esc_url( $settings_url ); ?>"><button type="button" class="btn1"><?php esc_html_e( 'Settings', 'direct-payments-for-woocommerce' ); ?></button></a></div>
                    <div><a href="<?php echo esc_url( $preferences ); ?>"><button type="button" class="btn2"><div><?php esc_html_e( 'Preferences', 'direct-payments-for-woocommerce' ); ?></div></button></a></div>
                    <div><a href="<?php echo esc_url( $third_url ); ?>"<?php echo $is_pro ? '' : ' target="_blank" rel="noopener noreferrer"'; ?>><button type="button" class="btn2"><div><?php echo esc_html( $third_label ); ?></div></button></a></div>
                    <div class="digages-notice-container-item1-btn-dismiss"><a href="#" class="digages-dismiss-notice-v26"><div><img src="<?php echo esc_url( $dismiss ); ?>" alt=""></div><div><?php esc_html_e( 'Dismiss', 'direct-payments-for-woocommerce' ); ?></div></a></div>
                </div>
            </div>
            <div class="digages-notice-container-item2"><img src="<?php echo esc_url( $logo ); ?>" alt=""></div>
        </div>
    </div>
    <?php
}
add_action( 'admin_notices', 'digages_plugin_notice_v26' );

function digages_dismiss_notice_v26() {
    check_ajax_referer( 'digages-dismiss-notice', 'security' );
    update_user_meta( get_current_user_id(), 'digages_plugin_notice_dismissed_v26', true );
    wp_die();
}
add_action( 'wp_ajax_digages_dismiss_notice_v26', 'digages_dismiss_notice_v26' );
