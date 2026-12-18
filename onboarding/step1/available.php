<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
$logo = plugins_url('../../assets/presentation/brand.svg', __FILE__); 
$bank= plugins_url('../assets/img/bank.svg', __FILE__); 
$crypto = plugins_url('../assets/img/crypto.svg', __FILE__); 
$mobile = plugins_url('../assets/img/mobile.svg', __FILE__); 
$p2p = plugins_url('../assets/img/p2p.svg', __FILE__); 
// phpcs:enable
?>
<div class="digages-onboard-main-container" id="digages-content" data-woodp-step="available">
<div class="digages-onboard-progress2"></div>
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

<div class=""><a href='#' data-page='addaccountsmain' class="digages-onboard-skip-setup-top"><?php esc_html_e( 'Skip guided setup', 'direct-payments-for-woocommerce' ); ?></a></div>
</div>

 

<div class="digages-onboard-mainnewconta">

<div class="digages-onboard-headertxt">
<?php esc_html_e( 'Payment methods available', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="digages-onboard-newconta">
<div class="digages-onboard-newtxt">
<?php esc_html_e( 'With Direct Payments for Woocommerce, you can receive payments via bank transfer, mobile money, crypto and peer-to-peer (P2P) platforms.', 'direct-payments-for-woocommerce' ); ?>

</div> 

<!-- choose interest -->

<div class="digages-onboard-table-container">
        <table>
            <tr>
                <th>  <span class="digages-onboard-table-item"> <span class="icon"><?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?>
        <img src="<?php echo esc_url($bank) ?>" alt="logo">
        <?php
        // phpcs:enable
        ?></span> <?php esc_html_e( 'Bank Transfers', 'direct-payments-for-woocommerce' ); ?> </span></th>
                <td><?php esc_html_e( 'International', 'direct-payments-for-woocommerce' ); ?> & <?php esc_html_e( 'Local Banks supported', 'direct-payments-for-woocommerce' ); ?></td>
            </tr>
            <tr>
                <th>  <span class="digages-onboard-table-item"> <span class="icon"><?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?>
        <img src="<?php echo esc_url($mobile) ?>" alt="logo">
        <?php
        // phpcs:enable
        ?></span> <?php esc_html_e( 'Mobile Money', 'direct-payments-for-woocommerce' ); ?> </span></th>
                <td><?php esc_html_e( 'MTN MoMo, M-Pesa, Airtel, Vodafone, and many more', 'direct-payments-for-woocommerce' ); ?></td>
            </tr>
            <tr>
                <th>  <span class="digages-onboard-table-item"> <span class="icon"><?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?>
        <img src="<?php echo esc_url($crypto) ?>" alt="logo">
        <?php
        // phpcs:enable
        ?></span> <?php esc_html_e( 'Crypto', 'direct-payments-for-woocommerce' ); ?> </span></th>
                <td><?php esc_html_e( 'BTC, ETH, USDT, SOL, BNB, ADA, and many more', 'direct-payments-for-woocommerce' ); ?></td>
            </tr>
            <tr>
                <th>  <span class="digages-onboard-table-item"> <span class="icon"><?php
        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
        ?>
        <img src="<?php echo esc_url($p2p) ?>" alt="logo">
        <?php
        // phpcs:enable
        ?></span> <?php esc_html_e( 'P2P Platforms', 'direct-payments-for-woocommerce' ); ?> </span></th>
                <td><?php esc_html_e( 'Zelle, Venmo, PayPal, GCash, Cash App, Apple Pay, Skrill, Payoneer, Paytm, Wise, and many more', 'direct-payments-for-woocommerce' ); ?></td>
            </tr>
        </table>
    </div>

    

    


    <!-- Continue button -->

<div>
    <button class="digages-onboard-continuebtn" data-page='addaccountsmain'><?php esc_html_e( 'Continue', 'direct-payments-for-woocommerce' ); ?></button>
</div> 
    

</div>



    

</div>