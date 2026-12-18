<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
function digages_plugin_notice_tenpay() {
    if (get_user_meta(get_current_user_id(), 'digages_plugin_notice_dismissed_tenpay', true)) {
        return;
    }
$logo = plugins_url('img/logo.svg', __FILE__);  
$dismiss = plugins_url('img/dismiss.svg', __FILE__); 
$crown = plugins_url('img/crown.svg', __FILE__);   
$dismiss_url = digages_notice_dismiss_url( 'tenpay' );



// Include WooCommerce functions if not already included
if ( ! function_exists( 'wc_get_orders' ) ) {
    return;
}

// Get the installation time from options
$install_time = get_option( 'digages_woodp_install_time' );

// Convert to timestamp for comparison
$install_timestamp = strtotime( $install_time );

// Define statuses and payment method
$statuses = array( 'wc-pending', 'wc-processing', 'wc-completed', 'wc-on-hold', 'wc-cancelled' );
$payment_method = 'digages_direct_payments';

// Set up arguments for order query
$args = array(
    'status' => $statuses,
    'payment_method' => $payment_method,
    'date_created' => '>=' . $install_timestamp, // Only get orders after install time
    'return' => 'ids',
    'limit' => -1
);

// Get orders
$orders = wc_get_orders( $args );

// Count orders
$count = count( $orders );

// Uncomment to output count
// echo $count;

    if ($count == 10) {
    ?>
    
<div class="digages-plugin-notice digages-payment-milestone-notice notice is-dismissible" data-digages-dismiss-action="digages_dismiss_notice_tenpay" style="border-left-color:  #533582 !important;padding:0 !important;">
<div class="digages-notice-container">

<div class="digages-notice-container-item1">

<div class="digages-notice-container-item1-txt">
<?php esc_html_e( '🎉🎉 Congrats on your 10th Payment! Leave a Review', 'direct-payments-for-woocommerce' ); ?> & <?php esc_html_e( 'Claim $10 Off', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="">
<?php esc_html_e( 'Cheers to your 10th payment! 🎉 Leave a review to earn $10 off any of our PRO plan. 
Need help? See', 'direct-payments-for-woocommerce' ); ?> 
<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chcfc87" target="_blank"><?php esc_html_e( 'the guide', 'direct-payments-for-woocommerce' ); ?></a>
 or 
 <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzxb1" target="_blank"><?php esc_html_e( 'contact support', 'direct-payments-for-woocommerce' ); ?></a> 
 <?php esc_html_e( 'for assistance.', 'direct-payments-for-woocommerce' ); ?>


</div>

<div class="digages-notice-container-item1-btn">

<div class="">
<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chcfc87" target="_blank"><button class="btn1"><?php esc_html_e( 'Get $10 Coupon', 'direct-payments-for-woocommerce' ); ?></button></a>
</div>
<div class="">
<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=cheb2o4" target="_blank"><button class="btn2"><?php esc_html_e( 'Leave a Review', 'direct-payments-for-woocommerce' ); ?></button></a>
</div>
<div class="digages-notice-container-item1-btn-dismiss">
<a href="<?php echo esc_url( $dismiss_url ); ?>" class="digages-dismiss-payment-notice">
<div>
<?php
// phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
?> 
<img src="<?php echo esc_url($dismiss) ?>" />
<?php
// phpcs:enable
?>
</div>
<div>
<?php esc_html_e( 'Dismiss', 'direct-payments-for-woocommerce' ); ?>

</div>
</a>
</div>

</div>
</div>


<div class="digages-notice-container-item2">
<?php
// phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
?> 
<img src="<?php echo esc_url($logo) ?>" />
<?php
// phpcs:enable
?>
</div>


</div>
</div> 
<?php
    }

}
add_action('admin_notices', 'digages_plugin_notice_tenpay');



function digages_dismiss_notice_tenpay() {
    check_ajax_referer('digages-dismiss-notice', 'security');
    update_user_meta(get_current_user_id(), 'digages_plugin_notice_dismissed_tenpay', true);
    wp_send_json_success();
}
add_action('wp_ajax_digages_dismiss_notice_tenpay', 'digages_dismiss_notice_tenpay');



?>
