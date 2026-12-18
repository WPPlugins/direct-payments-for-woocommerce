<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<?php
// phpcs:disable 
$logo = plugins_url('../../assets/presentation/brand.svg', __FILE__); 
$bank= plugins_url('../assets/img/bank.svg', __FILE__); 
$crypto = plugins_url('../assets/img/crypto.svg', __FILE__); 
$mobile = plugins_url('../assets/img/mobile.svg', __FILE__); 
$p2p = plugins_url('../assets/img/p2p.svg', __FILE__); 

// Fetch saved bank accounts from the database or settings
$saved_bank_accounts = get_option('digages_direct_bank_accounts', array());
$saved_crypto_accounts = get_option('digages_direct_crypto_accounts', array());
$saved_mobile_accounts = get_option('digages_direct_mobile_accounts', array());
$saved_p2p_accounts = get_option('digages_direct_p2p_accounts', array());

$currencies = '';
$multi_currency_system = get_option('digages_multi_currency_system', 'default');
if($multi_currency_system == 'yaycurrency')
{
  
if ( function_exists( 'digages_yay_currency_get_serialized' ) ) {
    $currencies = digages_yay_currency_get_serialized();
} 
else 
{
  $currencies = get_option( 'digages_fiat_currencies', [] ); 
}
}
else
{
  $currencies = get_option( 'digages_fiat_currencies', [] ); 
}

$countries = WC()->countries->get_countries();  
$all_currencies = get_woocommerce_currencies();
$convertoptiondb = get_option( 'digages_crypto_transfer_convert' );
$limits = count($saved_bank_accounts) + count($saved_mobile_accounts) + count($saved_crypto_accounts) + count($saved_p2p_accounts);

if($limits == 1)
{
    $bg1 = '1';
    $bg2 = '0';
    $bg3 = '0';
    $bg4 = '0';
}
elseif($limits == 2)
{
    $bg1 = '1';
    $bg2 = '2';
    $bg3 = '0';
    $bg4 = '0'; 
}
elseif($limits == 3)
{
    $bg1 = '1';
    $bg2 = '2';
    $bg3 = '3';
    $bg4 = '0'; 
}
elseif($limits >= 4)
{
    $bg1 = '1';
    $bg2 = '2';
    $bg3 = '3';
    $bg4 = '4'; 
}
else
{
    $bg1 = '0';
    $bg2 = '0';
    $bg3 = '0';
    $bg4 = '0'; 
}
include(plugin_dir_path(__FILE__) . 'bank/paywall.php'); 
// phpcs:enable
?>
<div class="digages-onboard-main-container" id="digages-content" data-woodp-step="addaccountsmain">
<div class="digages-onboard-progress3"></div>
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

<div class=""><a href='admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments' class="digages-onboard-skip-setup-top"><?php esc_html_e( 'Skip guided setup', 'direct-payments-for-woocommerce' ); ?></a></div>
</div>

 
<div class="digages-onboard-mainnewconta">

<div class="digages-onboard-headertxt">
<?php esc_html_e( 'Add your accounts', 'direct-payments-for-woocommerce' ); ?>

</div>
<div class="digages-onboard-newconta">
<div class="digages-onboard-newtxt">
<?php esc_html_e( 'Click the', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacntbold"><?php esc_html_e( 'Add account', 'direct-payments-for-woocommerce' ); ?></span> <?php esc_html_e( 'button to add your bank account, mobile money, crypto wallet address, and P2P account.', 'direct-payments-for-woocommerce' ); ?>

</div> 

<!-- choose interest -->


    <style>
    </style>

    <div> 

        <div class="digages-onboard-addacnt-info">
            <span><?php esc_html_e( 'Type:', 'direct-payments-for-woocommerce' ); ?> <strong><?php esc_html_e( 'Free', 'direct-payments-for-woocommerce' ); ?></strong></span>
            <span>
        <div class="digages-onboard-addacnt-infofill" >
            <div class="digages-onboard-addacnt-infofillitemfr"></div> 
            <div class="digages-onboard-addacnt-infofillitem digages-onboard-addacnt-infofillitembg<?php  
    
            echo wp_kses_post($bg1);?> digages-onboard-addacnt-infofillitemfr"></div> 
            <div class="digages-onboard-addacnt-infofillitem digages-onboard-addacnt-infofillitembg<?php  
    
            echo wp_kses_post($bg2);?>"></div> 
            <div class="digages-onboard-addacnt-infofillitem digages-onboard-addacnt-infofillitembg<?php  
    
            echo wp_kses_post($bg3);?>"></div> 
            <div class="digages-onboard-addacnt-infofillitem2 digages-onboard-addacnt-infofillitembg<?php  
    
            echo wp_kses_post($bg4);?>"></div>
        </div></span>
            <span><?php esc_html_e( 'Limits:', 'direct-payments-for-woocommerce' ); ?> <strong><?php  
    
            echo esc_html($limits);?>/4 accounts</strong></span>
        </div>
        
        <details class="digages-onboard-addacnt-checked" open>
            <summary> 
                <div class="digages-onboard-addacnt-summarytxtalign"><div class="digages-onboard-addacnt-radio" onclick="toggleRadio(event, this)"></div> <div><?php esc_html_e( 'Bank Accounts', 'direct-payments-for-woocommerce' ); ?></div></div> 
                <div class="digages-onboard-addacnt-summarytxtalign2"><div class="digages-onboard-addacnt-count"><?php echo esc_html(count($saved_bank_accounts));?></div><div class="digages-onboard-addacnt-chevron"></div></div> 
                </summary> 
            <?php include(plugin_dir_path(__FILE__) . 'bank/addeddetails.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'bank/add.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'bank/edit.php'); ?>
            
        </details>
        
        <details>
            <summary> 
                <div class="digages-onboard-addacnt-summarytxtalign"><div class="digages-onboard-addacnt-radio" onclick="toggleRadio(event, this)"></div> <div><?php esc_html_e( 'Mobile Money Accounts', 'direct-payments-for-woocommerce' ); ?></div></div> 
                <div class="digages-onboard-addacnt-summarytxtalign2"><div class="digages-onboard-addacnt-count">
                    <?php echo esc_html(count($saved_mobile_accounts));?></div><div class="digages-onboard-addacnt-chevron"></div></div> 
            </summary>
            <?php include(plugin_dir_path(__FILE__) . 'mobile/addeddetails.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'mobile/add.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'mobile/edit.php'); ?>
        </details>
        
        <details>
            <summary> 
                <div class="digages-onboard-addacnt-summarytxtalign"><div class="digages-onboard-addacnt-radio" onclick="toggleRadio(event, this)"></div> <div><?php esc_html_e( 'Crypto Wallet Addresses', 'direct-payments-for-woocommerce' ); ?></div></div> 
                <div class="digages-onboard-addacnt-summarytxtalign2"><div class="digages-onboard-addacnt-count"><?php echo esc_html(count($saved_crypto_accounts));?></div><div class="digages-onboard-addacnt-chevron"></div></div> 
            </summary>
            
            <?php include(plugin_dir_path(__FILE__) . 'crypto/addeddetails.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'crypto/add.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'crypto/edit.php'); ?>
        </details>
        
        <details>
            <summary> 
                <div class="digages-onboard-addacnt-summarytxtalign"><div class="digages-onboard-addacnt-radio" onclick="toggleRadio(event, this)"></div> <div><?php esc_html_e( 'Peer-to-Peer (P2P) Accounts', 'direct-payments-for-woocommerce' ); ?></div></div> 
                <div class="digages-onboard-addacnt-summarytxtalign2"><div class="digages-onboard-addacnt-count"><?php echo esc_html(count($saved_p2p_accounts));?></div><div class="digages-onboard-addacnt-chevron"></div></div> 
            </summary>
            
            <?php include(plugin_dir_path(__FILE__) . 'p2p/addeddetails.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'p2p/add.php'); ?>
            <?php include(plugin_dir_path(__FILE__) . 'p2p/edit.php'); ?>
        </details>
        
    </div> 

    
    
    

    <!-- Continue button -->

<div>
    <button type="button" class="digages-onboard-continuebtn" data-page='methods'><?php esc_html_e( 'Continue', 'direct-payments-for-woocommerce' ); ?></button>
</div> 
    

</div>


    

</div>
