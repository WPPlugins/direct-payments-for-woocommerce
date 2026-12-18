<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Display the 100th Direct Payments milestone notice. */
function digages_plugin_notice_hundredpay() {
    if ( get_user_meta( get_current_user_id(), 'digages_plugin_notice_dismissed_hundredpay', true ) ) {
        return;
    }

    if ( ! function_exists( 'wc_get_orders' ) || ! function_exists( 'wc_get_order_statuses' ) ) {
        return;
    }

    $install_time = get_option( 'digages_woodp_install_time_new', get_option( 'digages_woodp_install_time', '' ) );
    $install_timestamp = $install_time ? strtotime( $install_time ) : false;
    $args = array(
        'status'         => array_keys( wc_get_order_statuses() ),
        'payment_method' => 'digages_direct_payments',
        'return'         => 'ids',
        'limit'          => 100,
    );

    if ( $install_timestamp ) {
        $args['date_created'] = '>=' . $install_timestamp;
    }

    if ( count( wc_get_orders( $args ) ) < 100 ) {
        return;
    }

    $logo         = plugins_url( 'img/logo.svg', __FILE__ );
    $dismiss      = plugins_url( 'img/dismiss.svg', __FILE__ );
    $dismiss_url  = digages_notice_dismiss_url( 'hundredpay' );
    $payments_url = add_query_arg( 'page', 'digages-direct-payments', admin_url( 'admin.php' ) );
    $review_url   = 'https://digages.com/?fluentcrm=1&route=smart_url&slug=cheb2o4';
    ?>
    <div class="digages-plugin-notice digages-payment-milestone-notice notice is-dismissible" data-digages-dismiss-action="digages_dismiss_notice_hundredpay" style="border-left-color:#533582 !important;padding:0 !important;">
        <div class="digages-notice-container">
            <div class="digages-notice-container-item1">
                <div class="digages-notice-container-item1-txt">&#127881;&#127881; <?php esc_html_e( 'Congrats on your 100th Payment! Leave a Review', 'direct-payments-for-woocommerce' ); ?></div>
                <div><?php esc_html_e( 'Cheers to your 100th payment!', 'direct-payments-for-woocommerce' ); ?> &#127881; <?php esc_html_e( 'Leave a review to to encourage us', 'direct-payments-for-woocommerce' ); ?></div>
                <div class="digages-notice-container-item1-btn">
                    <div><a href="<?php echo esc_url( $payments_url ); ?>" class="btn1"><?php esc_html_e( 'Manage Payments', 'direct-payments-for-woocommerce' ); ?></a></div>
                    <div><a href="<?php echo esc_url( $review_url ); ?>" class="btn2" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a Review', 'direct-payments-for-woocommerce' ); ?></a></div>
                    <div class="digages-notice-container-item1-btn-dismiss">
                        <a href="<?php echo esc_url( $dismiss_url ); ?>" class="digages-dismiss-payment-notice">
                            <div><img src="<?php echo esc_url( $dismiss ); ?>" alt=""></div>
                            <div><?php esc_html_e( 'Dismiss', 'direct-payments-for-woocommerce' ); ?></div>
                        </a>
                    </div>
                </div>
            </div>
            <div class="digages-notice-container-item2"><img src="<?php echo esc_url( $logo ); ?>" alt=""></div>
        </div>
    </div>
    <?php
}
add_action( 'admin_notices', 'digages_plugin_notice_hundredpay' );

/** Persist dismissal of the 100th-payment notice for the current user. */
function digages_dismiss_notice_hundredpay() {
    check_ajax_referer( 'digages-dismiss-notice', 'security' );
    update_user_meta( get_current_user_id(), 'digages_plugin_notice_dismissed_hundredpay', true );
    wp_send_json_success();
}
add_action( 'wp_ajax_digages_dismiss_notice_hundredpay', 'digages_dismiss_notice_hundredpay' );
