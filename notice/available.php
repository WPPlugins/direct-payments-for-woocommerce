<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
function digages_plugin_notice_available() {
    if (get_user_meta(get_current_user_id(), 'digages_plugin_notice_dismissed_available', true)) {
        return;
    }
$logo = plugins_url('img/logo.svg', __FILE__);  
$dismiss = plugins_url('img/dismiss.svg', __FILE__); 
$crown = plugins_url('img/crown.svg', __FILE__);   
$current_page = get_option('digages_current_page');
$valid_pages = ['available'];

if (in_array($current_page, $valid_pages, true)) 
    {
    ?>
    
<div class="digages-plugin-notice notice is-dismissible " style="border-left-color:  #533582 !important;padding:0 !important;">
<div class="digages-notice-container">

<div class="digages-notice-container-item1 digages-notice-container-item1ss">

<div class="digages-notice-container-item1-txt">
<?php esc_html_e( 'Direct Payments for Woocommerce Configuration •', 'direct-payments-for-woocommerce' ); ?> <span class="digages-notice-blue">2/5</span>
</div>
<div class="">
<?php esc_html_e( 'With Direct Payments for Woocommerce, you can receive payments via bank transfer, mobile money, crypto and peer-to-peer (P2P) platforms.', 'direct-payments-for-woocommerce' ); ?>

</div>

<div class="digages-notice-container-item1-btn">

<div class="">
    <?php
// Create a secure nonce for the onboarding page
$nonce = wp_create_nonce('digages_onboarding_nonce');

// Build redirect URL with nonce appended
$redirect_url = add_query_arg(
    array(
        'page'     => 'digages-woodp-onboarding',
        '_wpnonce' => $nonce,
    ),
    admin_url('admin.php')
);
?>

<a href="<?php echo esc_url($redirect_url); ?>"><button type="button" class="btn1"><?php esc_html_e( 'Continue Setup', 'direct-payments-for-woocommerce' ); ?></button></a>

</div>
<div class="digages-notice-container-item1-btn-dismiss">
<a href="#" class="digages-dismiss-notice-available">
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
add_action('admin_notices', 'digages_plugin_notice_available');


function digages_dismiss_notice_available() {
    check_ajax_referer('digages-dismiss-notice', 'security');
    update_user_meta(get_current_user_id(), 'digages_plugin_notice_dismissed_available', true);
    wp_die();
}
add_action('wp_ajax_digages_dismiss_notice_available', 'digages_dismiss_notice_available');


?>
