<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// phpcs:disable 
$logo = plugins_url('/logo.svg', __FILE__);
// phpcs:enable
?>

<!-- Add Popup -->
<div class="digages-crypto-custom-popup" id="add-popup-pay-import">
    <div class="digages-crypto-popup-content digages-popup-content-import">
        <!-- top -->
        <div class="digages-aplwoo-shipping-add-top">
            <div class="digages-aplwoo-shipping-add-top-left">
                 <div><span class="digages-aplwoo-shipping-add-top-left-txt"><?php esc_html_e( 'Crypto Disclaimer', 'direct-payments-for-woocommerce' ); ?></div>
                <div></div>
            </div>
            <div class="digages-aplwoo-shipping-add-top-right"> 
                <div class="close-popup" aria-label="<?php esc_attr_e( 'Close Popup', 'direct-payments-for-woocommerce' ); ?>"><i class="bi bi-x-lg"></i></div>
            </div> 
        </div>

        <!-- middle -->
        <div class="digages-aplwoo-shipping-add-middle-import">
            
                <!--  -->
                <div class="digages-aplwoo-shipping-add-middle-import-item">

                    <div> 
                        <?php
                        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                        ?> <img src="<?php echo esc_url($logo) ?>" />
                        <?php
                        // phpcs:enable
                        ?>
                    </div>
                    <div class="digages-aplwoo-shipping-add-middle-import-txt"><?php esc_html_e( 'Crypto Auto-Conversion Disclaimer!', 'direct-payments-for-woocommerce' ); ?></div>
                    <div><?php esc_html_e( 'If you choose Auto-Convert, make sure to update each of your store’s wallet addresses and select the correct cryptocurrency from the dropdown.', 'direct-payments-for-woocommerce' ); ?><br/><br/>
                    <?php esc_html_e( 'Check the full name, e.g. Bitcoin (BTC), Tether (USDT) to ensure accurate conversion rates.', 'direct-payments-for-woocommerce' ); ?>

                    </div> 
                </div>
                
                <!--  -->
                <div>
                    <button type="button" class="digages-aplwoo-shipping-records-btn2 close-popup"><?php esc_html_e( 'Got it, thanks', 'direct-payments-for-woocommerce' ); ?></button>
                </div> 
                
                <!--  -->
                
                
        </div>

 


    </div>
</div>

