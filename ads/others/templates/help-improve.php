<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
// phpcs:disable 
$logo = plugins_url('../../../notice/img/logo.svg', __FILE__);    
// phpcs:enable
?>

<div class="digages-plugin-notice notice is-dismissible " style="border-left-color:  #533582 !important;padding:0 !important;">
<div class="digages-notice-container">

<div class="digages-notice-container-item1">

<div class="digages-notice-container-item1-txt">
<?php esc_html_e( 'Help Improve Direct Payments for WooCommerce', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="">
<?php esc_html_e( 'Hi, your support can make a big difference. Please opt in to receive email updates on security and features, and to share general website data solely to improve plugin compatibility and features.', 'direct-payments-for-woocommerce' ); ?>

</div>

<div class="digages-notice-container-item1-btn">
<div class=""> 
        <?php
        // phpcs:disable
        // Generate nonce-protected URL for "I Will Help"
        $yes_url = wp_nonce_url(
            add_query_arg('digages_data_usage_action', 'yes'),
            'digages_data_usage_action_nonce'
        );
        // phpcs:enable
        ?>
        <a href="<?php echo esc_url($yes_url); ?>"> 
<button type="button" class="btn1"><?php esc_html_e( 'I Will Help', 'direct-payments-for-woocommerce' ); ?></button>
</a>
</div>
<div class=""> 
        <?php
        // phpcs:disable
        // Generate nonce-protected URL for "I Don’t Help"
        $no_url = wp_nonce_url(
            add_query_arg('digages_data_usage_action', 'no'),
            'digages_data_usage_action_nonce'
        );
        // phpcs:enable
        ?>
        <a href="<?php echo esc_url($no_url); ?>">
            <button type="button" class="btn2"><?php esc_html_e( 'I Don’t Help', 'direct-payments-for-woocommerce' ); ?></button></a>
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


<!--  -->
 