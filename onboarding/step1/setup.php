<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
$logo = plugins_url('../../assets/presentation/brand.svg', __FILE__); 
// phpcs:enable
?>
<div class="digages-onboard-main-container digages-fade-in" id="digages-content" data-woodp-step="home">
<div>
<?php
// phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
?>
<img class="digages-onboard-logo" src="<?php echo esc_url($logo) ?>" alt="logo">
<?php
// phpcs:enable
?>
</div>

<div class="digages-onboard-mainnewconta">

<div class="digages-onboard-headertxt">
<?php esc_html_e( 'Welcome to Direct Payments for Woocommerce', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="digages-onboard-newconta">
<div class="digages-onboard-newtxt">
<?php esc_html_e( 'We’re thrilled to have you on board! Follow the setup wizard, and you’ll be ready to start receiving direct payments in no time.', 'direct-payments-for-woocommerce' ); ?>

</div>
<div>
    <button class="digages-onboard-launchbtn" data-page='interests'><?php esc_html_e( 'Launch Setup Wizard', 'direct-payments-for-woocommerce' ); ?></button> 
</div>

<div class="digages-onboard-skip-setup">
<a href='./plugins.php' class="digages-onboard-skip-setup"><?php esc_html_e( 'Skip guided setup', 'direct-payments-for-woocommerce' ); ?></a>
</div>


</div>

<div class="digages-onboard-agree">

    <label class="digages-onboard-checkbox-container digages-onboard-checkbox-containerdataus">
        <input type="checkbox" id="digages_data_usage_checkbox" checked>
        <span class="digages-onboard-checkmark"></span>
        <span class="digages-onboard-text">
            <?php esc_html_e( 'I agree to share my usage data to help improve Direct Payments for WooCommerce for everyone.', 'direct-payments-for-woocommerce' ); ?>

        </span>
    </label>

</div>





    

</div>