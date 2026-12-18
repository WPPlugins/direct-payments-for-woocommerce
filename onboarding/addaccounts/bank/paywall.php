<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
$logo = plugins_url('../../../assets/presentation/brand.svg', __FILE__); 
$bank= plugins_url('../../assets/img/bank.svg', __FILE__); 
$crypto = plugins_url('../../assets/img/crypto.svg', __FILE__); 
$mobile = plugins_url('../../assets/img/mobile.svg', __FILE__); 
$p2p = plugins_url('../../assets/img/p2p.svg', __FILE__);


$banklimits = count($saved_bank_accounts); 
$mobilelimits = count($saved_mobile_accounts);
$cryptolimits = count($saved_crypto_accounts);
$p2plimits = count($saved_p2p_accounts);

$bankclass = '';

if($banklimits > 0)
{
    $bankclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact2"';
}
else
{
    $bankclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact digages-onboard-addacnt-popup-trigger" data-target="banktransfer"';
}

if($mobilelimits > 0)
{
    $mobileclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact2"';
}
else
{
    $mobileclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact digages-onboard-addacnt-popup-trigger" data-target="mobile"';
}

if($cryptolimits > 0)
{
    $cryptoclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact2"';
}
else
{
    $cryptoclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact digages-onboard-addacnt-popup-trigger" data-target="crypto"';
}

if($p2plimits > 0)
{
    $p2pclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact2"';
}
else
{
    $p2pclass = 'class="digages-onboard-addacnt-popup-paywall-acnt-optact digages-onboard-addacnt-popup-trigger" data-target="peer"';
}
// phpcs:enable

?>
<div class="digages-onboard-addacnt-popup-container-adjust">

<div class="digages-onboard-addacnt-popup-overlay" data-target="paywall"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="paywall">
        <div class="digages-onboard-addacnt-popup-header">
                <div class="digages-onboard-addacnt-popup-headtxt"><?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></div>
                <div>
                    <span class="digages-onboard-addacnt-popup-required">
                        <span class="digages-onboard-addacnt-popup-required-red">*</span> <?php esc_html_e( 'are required', 'direct-payments-for-woocommerce' ); ?>

                    </span>
                    <span class="digages-onboard-addacnt-popup-close">&times;</span>
                </div>
        </div>
        <div class="digages-onboard-addacnt-popup-content2 ">

            <div class="digages-onboard-addacnt-popup-input-containtxt1 digages-onboard-addacnt-popup-content3"> 
            <?php esc_html_e( 'Free users can add', 'direct-payments-for-woocommerce' ); ?> <b><?php esc_html_e( 'one (1) account per payment method.', 'direct-payments-for-woocommerce' ); ?></b> <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a> <?php esc_html_e( 'for unlimited accounts. Add other payment methods below.', 'direct-payments-for-woocommerce' ); ?>

            </div>
            
            <div class="digages-onboard-addacnt-popup-content4">

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-paywall-acnt digages-onboard-addacnt-popup-content3">
                <div <?php  
    
            echo wp_kses_post($bankclass);?>>
                <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?>
                    <img src="<?php echo esc_url($bank) ?>" alt="logo">
                    <?php
                    // phpcs:enable
                    ?>
                    <div> <?php esc_html_e( 'Bank Transfers', 'direct-payments-for-woocommerce' ); ?> </div>
                </div> 

                
                <div <?php  
    
            echo wp_kses_post($mobileclass);?>>
                <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?>
                    <img src="<?php echo esc_url($mobile) ?>" alt="logo">
                    <?php
                    // phpcs:enable
                    ?>
                    <div> <?php esc_html_e( 'Mobile Money', 'direct-payments-for-woocommerce' ); ?> </div>
                </div>

            </div>
            
            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-paywall-acnt">
                <div <?php  
    
            echo wp_kses_post($cryptoclass);?>>
                <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?>
                    <img src="<?php echo esc_url($crypto) ?>" alt="logo">
                    <?php
                    // phpcs:enable
                    ?>
                    <div> <?php esc_html_e( 'Crypto', 'direct-payments-for-woocommerce' ); ?> </div>
                </div>

                
                <div <?php  
    
            echo wp_kses_post($p2pclass);?>>
                <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?>
                    <img src="<?php echo esc_url($p2p) ?>" alt="logo">
                    <?php
                    // phpcs:enable
                    ?>
                    <div> <?php esc_html_e( 'P2P Platform', 'direct-payments-for-woocommerce' ); ?> </div>
                </div>
                
            </div>

</div>


<div class="digages-onboard-addacnt-popup-content3">
            <!-- currency -->
            <div class="digages-onboard-paywallbold">
            <?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?> 
            </div>

            <!-- platform name -->
            <div class="digages-onboard-paywallboltxt">
            <?php esc_html_e( 'Add unlimited accounts and unlock more features like:', 'direct-payments-for-woocommerce' ); ?>

            </div>
            

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-footer2">
            <span><i class="bi bi-check-circle-fill digages-onboard-addacntgreen"></i> </span>  
            <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Unlimited Payment Methods', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            
            <div class="digages-onboard-addacnt-popup-footer2">
            <span><i class="bi bi-check-circle-fill digages-onboard-addacntgreen"></i> </span>   
            <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Email Payment Confirmation', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            
            <div class="digages-onboard-addacnt-popup-footer2">
            <span><i class="bi bi-check-circle-fill digages-onboard-addacntgreen"></i> </span>    
            <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Customize Payment Popup Colors', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            
            <div class="digages-onboard-addacnt-popup-footer2">
            <span><i class="bi bi-check-circle-fill digages-onboard-addacntgreen"></i> </span>  
            <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Premium Support - 
                Fix all compatibility issues, request features e.t.c', 'direct-payments-for-woocommerce' ); ?>

                </span>
            </div>
      
            <div class="digages-onboard-addacnt-popup-input-containpdm"></div>
</div>
            
        </div>
        <div class="digages-onboard-addacnt-popup-footer">
                <div>
                <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" style="text-decoration:none;"> <button type="button" class="digages-onboard-addacnt-popup-save"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></button></a>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close"><?php esc_html_e( 'Close', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
        </div>
    </div>
    
</div>