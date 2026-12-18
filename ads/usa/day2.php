<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
// phpcs:disable
$logo = plugins_url('../../notice/img/logo.svg', __FILE__);  
$dismiss = plugins_url('../../notice/img/dismiss.svg', __FILE__); 
$crown = plugins_url('../../notice/img/crown.svg', __FILE__);   
// phpcs:enable
?>

<div class="digages-plugin-notice notice is-dismissible " style="border-left-color:  #533582 !important;padding:0 !important;">
<div class="digages-notice-container">

<div class="digages-notice-container-item1">

<div class="digages-notice-container-item1-txt">
<?php esc_html_e( '⭐ Stars, Stripes', 'direct-payments-for-woocommerce' ); ?> & <?php esc_html_e( 'Savings: Enjoy 50% Off!', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="">
<?php esc_html_e( 'Celebrate Independence Day with 50% off. Enjoy multiple payment methods, email payment confirmations, and so much more. Upgrade to PRO today at an unbeatable rate!', 'direct-payments-for-woocommerce' ); ?>

</div>

<div class="digages-notice-container-item1-btn">
<div class="">
<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=cl67vd8" target="_blank">
<button type="button" class="btn1">
<div>
<?php esc_html_e( 'Get 50% Discount', 'direct-payments-for-woocommerce' ); ?>

</div>
</button></a>
</div>
<div class="">
<a href="<?php echo esc_url($skip_url);?>" ><button type="button" class="btn2"><?php esc_html_e( 'Maybe Later', 'direct-payments-for-woocommerce' ); ?></button></a>
</div>
<div class="digages-notice-container-item1-btn-dismiss">
<a href="<?php echo esc_url($dismiss_url);?>" class="digages-dismiss-notice-firstpay">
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


<!--  -->
 