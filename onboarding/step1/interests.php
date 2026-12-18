<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
$logo = plugins_url('../../assets/presentation/brand.svg', __FILE__); 
// phpcs:enable
?>
<div class="digages-onboard-main-container" id="digages-content" data-woodp-step="interests">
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
<?php esc_html_e( 'What features of Direct Payments for WooCommerce drive your interest?', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="digages-onboard-newconta">
<div class="digages-onboard-newtxt">
<?php esc_html_e( 'Select the features that interest you most. This helps us understand what matters most to you and improve your experience.', 'direct-payments-for-woocommerce' ); ?>

</div> 

<!-- choose interest -->

    <div class="digages-intrest-check-container digages-intrest-check-containeryyt">
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="p2p" name="p2p" >
            <label class="digages-intrest-check-label" for="p2p">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'Peer-to-Peer (P2P) Payments', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="quick" name="quick">
            <label class="digages-intrest-check-label" for="quick">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'Quick setup', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="mobile" name="mobile">
            <label class="digages-intrest-check-label" for="mobile">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'Mobile Money', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>
        
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="bank" name="bank">
            <label class="digages-intrest-check-label" for="bank">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'Bank Transfers', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>
        
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="crypto" name="crypto">
            <label class="digages-intrest-check-label" for="crypto">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'Crypto Payments', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>



        <div class="digages-intrest-check-option">
            <input type="checkbox" id="no-api" name="no-api" >
            <label class="digages-intrest-check-label" for="no-api">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'No API Keys', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>


        
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="recurring" name="recurring" >
            <label class="digages-intrest-check-label" for="recurring">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( 'Recurring Payments', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>
        <div class="digages-intrest-check-option">
            <input type="checkbox" id="zero-fee" name="zero-fee">
            <label class="digages-intrest-check-label" for="zero-fee">
                <div class="digages-intrest-check-custom-checkbox"></div>
                <?php esc_html_e( '0.0% Transaction Fees', 'direct-payments-for-woocommerce' ); ?>

            </label>
        </div>
        
    </div>


    <!-- Continue button -->

<div>
    <button type="button" class="digages-onboard-continuebtn digages-onboard-continuebtnweq" data-page='available'><?php esc_html_e( 'Continue', 'direct-payments-for-woocommerce' ); ?></button>
</div> 
    
</div>



    

</div>