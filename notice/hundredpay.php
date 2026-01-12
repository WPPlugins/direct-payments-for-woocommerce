<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
function digages_plugin_notice_hundredpay() {
    if (get_user_meta(get_current_user_id(), 'digages_plugin_notice_dismissed_hundredpay', true)) {
        return;
    }
$logo = plugins_url('img/logo.svg', __FILE__);  
$dismiss = plugins_url('img/dismiss.svg', __FILE__); 
$crown = plugins_url('img/crown.svg', __FILE__);   



// Include WooCommerce functions if not already included
if ( ! function_exists( 'wc_get_orders' ) ) {
    return;
}

// Get the installation time from options
$install_time = get_option( 'digages_woodp_install_time_new' );

// Convert to timestamp for comparison
$install_timestamp = strtotime( $install_time );

// Define statuses and payment method
//$statuses = array( 'wc-pending', 'wc-processing', 'wc-completed', 'wc-on-hold', 'wc-cancelled' );

// Get all WooCommerce order statuses dynamically
$all_statuses = wc_get_order_statuses();
// Extract only the keys as they already have the 'wc-' prefix
$statuses = array_keys( $all_statuses );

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
    
<div class="digages-plugin-notice notice is-dismissible " style="border-left-color:  #533582 !important;padding:0 !important;">
<div class="digages-notice-container">

<div class="digages-notice-container-item1">

<div class="digages-notice-container-item1-txt">
🎉 Congrats! New payment received
</div>
<div class="">
You just received your 100th payment with the new update. Enable AI powered payment confirmation to automatically verify payments and save time on manual checks.
</div>


<div class="digages-notice-container-item1-btn">

<div class="">
<a href="./admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments" target="_blank"><button type="button" class="btn1">Enable AI Confirmation</button></a>
</div>
<div class="">
<a href="./admin.php?page=digages-direct-payments" target="_blank">
<button type="button" class="btn2"> 
<div>
Manage Payments
</div>
</button></a>
</div> 
<div class="digages-notice-container-item1-btn-dismiss">
<a href="#" class="digages-dismiss-notice-firstpay">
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
Dismiss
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
add_action('admin_notices', 'digages_plugin_notice_hundredpay');



function digages_dismiss_notice_hundredpay() {
    check_ajax_referer('digages-dismiss-notice', 'security');
    update_user_meta(get_current_user_id(), 'digages_plugin_notice_dismissed_hundredpay', true);
    wp_die();
}
add_action('wp_ajax_digages_dismiss_notice_hundredpay', 'digages_dismiss_notice_hundredpay');



?>
