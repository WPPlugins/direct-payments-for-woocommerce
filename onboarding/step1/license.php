<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
$logo = plugins_url('../../assets/presentation/brand.svg', __FILE__); 
// phpcs:enable
?>
<div class="digages-onboard-main-container" id="digages-content" data-woodp-step="license">
<div class="digages-onboard-progress1"></div>
<div class="digages-onboard-container-topme">
    
        <div class="">
        <div class="digages-onboard-logo-part-container">
        <div class=""><?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?>
        <img class="digages-onboard-logo-top" src="<?php echo esc_url($logo) ?>" alt="logo">
        <?php
        // phpcs:enable
        ?></div>
        <div class="digages-onboard-logo-part"><?php esc_html_e( 'Direct Payments', 'direct-payments-for-woocommerce' ); ?></div>
        </div>
        </div>

<div class=""><a href='#' data-page='available' class="digages-onboard-skip-setup-top"><?php esc_html_e( 'Skip guided setup', 'direct-payments-for-woocommerce' ); ?></a></div>
</div>

 

<div class="digages-onboard-mainnewconta">

<div class="digages-onboard-headertxt">
<?php esc_html_e( 'Activate your license', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="digages-onboard-newconta">
<div class="digages-onboard-newtxt">
<?php esc_html_e( 'Enter the license key from your', 'direct-payments-for-woocommerce' ); ?> 
<a href="https://digages.com/my-account/license/" target="_blank"><?php esc_html_e( 'License', 'direct-payments-for-woocommerce' ); ?></a> 
<?php esc_html_e( 'page below. If you can’t find the key after your PRO purchase,', 'direct-payments-for-woocommerce' ); ?> 
<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzxb" target="_blank">
    <?php esc_html_e( 'please create a support ticket.', 'direct-payments-for-woocommerce' ); ?></a>
</div> 

<!-- choose interest -->

    <div class="digages-intrest-check-containerm">
        <div>
            <input type="text" class="digages-licensekey-input" id="p2p" name="p2p" >
        </div>


    <!-- Continue button -->

<div>
    <button type="button" class="digages-onboard-continuebtn digages-onboard-continuebtnweq" data-page='available'><?php esc_html_e( 'Continue', 'direct-payments-for-woocommerce' ); ?></button>
</div> 
    
</div>



    

</div>