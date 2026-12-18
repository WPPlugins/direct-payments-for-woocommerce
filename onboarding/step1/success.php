<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable
$logo = plugins_url('../../assets/presentation/brand.svg', __FILE__); 
$thumb = plugins_url('../assets/img/thumb.svg', __FILE__); 
$settings = plugins_url('../assets/img/settings.svg', __FILE__); 
// phpcs:enable
?>
<div class="digages-onboard-main-container" id="digages-content" data-woodp-step="success">
<div class="digages-onboard-progress5"></div>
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

<div class="">
    <a href='admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments' class="digages-onboard-skip-setup-top"><?php esc_html_e( 'Return to Dashboard', 'direct-payments-for-woocommerce' ); ?></a>
</div>
</div>

 

<div class="digages-onboard-mainnewconta">
<div>
    
<?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?>
                    <img src="<?php echo esc_url($thumb) ?>" alt="logo">
                    <?php
                    // phpcs:enable
                    ?>
</div> 

<div class="digages-onboard-headertxt">
<?php esc_html_e( 'Success! Direct Payments for Woocommerce is enabled', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="digages-onboard-newconta">
<div class="digages-onboard-newtxt">
<?php esc_html_e( 'Congratulations! You can now start receiving direct payments. You can order to test the checkout process or customize further in settings.', 'direct-payments-for-woocommerce' ); ?>

</div> 

<!-- choose interest -->

    <div class="digages-intrest-check-container3">
        <?php
        // phpcs:disable 
        $shop_page_id = wc_get_page_id('shop');
        $shop_url = $shop_page_id > 0 ? esc_url(get_permalink($shop_page_id)) : esc_url(home_url('/shop/'));
        // phpcs:enable
        ?>
        <a href="<?php echo esc_url($shop_url); ?>" target="_blank" class="digages-success-btn-checkouta">
            <button type="button" class="digages-success-btn-checkout"><?php esc_html_e( 'Test Checkout', 'direct-payments-for-woocommerce' ); ?></button>
        </a> 
    <a href="admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments" target="_blank" class="digages-success-btn-checkouta">
        <button type="button" class="digages-success-btn-other">
        <?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?>
        <img src="<?php echo esc_url($settings) ?>" >
        <?php
        // phpcs:enable
        ?> Settings</button></a>
        <?php
        // phpcs:disable 
            $nonce = wp_create_nonce('digages_direct_payments_nonce');
            echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-about', '_wpnonce' => $nonce], admin_url('admin.php'))) . ( '" target="_blank" class="digages-success-btn-checkouta" ><button type="button" class="digages-success-btn-other">' . esc_html__( 'Help Center', 'direct-payments-for-woocommerce' ) . '</button></a>' );
            // phpcs:enable
        ?>
    </div>

    <div class="digages-intrest-check-container3">
        <div class="digages-success-txts">
        <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=cheb2o4" target="_blank"><?php esc_html_e( 'Write a review', 'direct-payments-for-woocommerce' ); ?></a> <span class="digages-intrest-methods-wall-txtp2">★</span>  &nbsp;|&nbsp;  
        by <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chef3u9" target="_blank"><?php esc_html_e( 'Digages', 'direct-payments-for-woocommerce' ); ?></a>  &nbsp;|&nbsp;  
        <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzu49" target="_blank"><?php esc_html_e( 'How to Confirm or Cancel Direct Payments', 'direct-payments-for-woocommerce' ); ?></a>  &nbsp;|&nbsp;  
        <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdztm8" target="_blank"><?php esc_html_e( 'Free vs PRO', 'direct-payments-for-woocommerce' ); ?></a>  &nbsp;|&nbsp;  
        <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzm95" target="_blank"><?php esc_html_e( 'How to Fix Website Compatibility Issues', 'direct-payments-for-woocommerce' ); ?></a>  &nbsp;|&nbsp;  
        <a href="https://digages.com/docs/" target="_blank"><?php esc_html_e( 'Docs', 'direct-payments-for-woocommerce' ); ?></a>
        </div>
    </div>


    <div class="digages-intrest-methods-wall">
        <div class="digages-intrest-methods-wall-txtp">
        <?php esc_html_e( 'Unlock the full power of Direct Payments for WooCommerce. Get', 'direct-payments-for-woocommerce' ); ?> <b><?php esc_html_e( '10% off', 'direct-payments-for-woocommerce' ); ?></b> <?php esc_html_e( 'your PRO upgrade today.', 'direct-payments-for-woocommerce' ); ?>

        </div> 
        <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-success-btn-checkouta">
            <button type="button" class="digages-success-btn-off"><?php esc_html_e( 'Get 10% off', 'direct-payments-for-woocommerce' ); ?></button> </a>
    </div>

    <!-- Continue button -->

<!-- <div>
    <button type="button" class="digages-onboard-continuebtn" data-page='available'>Continue</button>
</div>  -->
    
</div>



    

</div>