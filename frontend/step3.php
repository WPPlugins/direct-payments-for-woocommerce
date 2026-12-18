<?php
 if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// phpcs:disable 
$nonce = wp_create_nonce('digages_add_order_to_cart_nonce');
  
$successheading = get_option('digages_popup_messages_title');
$successheading = !empty($successheading) ? $successheading : 'Success! Your payment proof has been submitted.';

$instruction = get_option('digages_popup_messages_instructions');
// If it's empty or null, use a default
$instruction = !empty($instruction) ? $instruction : 'We’ll confirm your payment soon and start processing your order. The receipt will be sent to [Customer_email]';
// Replace placeholder with HTML
$instruction = str_replace('[Customer_email]', '<span class="links"><span class="tumaz_displayEmail"></span></span>', $instruction);
// phpcs:enable
?>
<div class="conta step digage_stylenone" id="step3"><!-- side bar -->
<div class="rowt rowt-colts-auto"><!-- side tab -->
<div class="colt yusd digages_popmodal allbtn digages_hidden"> 
<div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1 btnx">
<div class="colt d-sm-none"> 
<div class="modal-headerx modhe">
<div class="container text-center">
<div class="rowt">
<div class="colt-12 text-start urtmidkk">
<div class="digages-woodp-popmob-head">
<div><?php echo esc_html__('Direct Payments', 'direct-payments-for-woocommerce') ;?></div>
<div class="xcsxt"><i class="bi bi-x ticonduzs digages_add-order-to-cart-button" data-nonce="<?php echo esc_attr($nonce); ?>"></i></div>
</div>
</div> 
</div>
</div>
</div>
</div>
<div class="colt ppsjzzx trstxt d-sm-none"><?php echo esc_html__('Use one of the payment methods below to pay', 'direct-payments-for-woocommerce') ;?> <b> <span class="digages-woodp-order-currency"></span><span class="digages-woodp-order-amount"></span> </b> <?php echo esc_html__('for Order #', 'direct-payments-for-woocommerce') ;?><b><span class="orderNumberDisplay"></span></b></div>
<div class="colt rsdsd text-start lpllx d-none d-sm-block"><?php echo esc_html__('PAY WITH', 'direct-payments-for-woocommerce') ;?></div>

<?php include(plugin_dir_path(__FILE__) . 'sidebar.php');  ?>

</div> 
</div> 
<div class="colt digages_popmodal2 llks"><!-- side tab ends --><!-- Content section -->
<div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1" style="display:contents;">
<div class="colt d-sm-none" style="padding:0px;"> 
<div class="modal-headerx modheq">
<div class="rowt">
<div class="colt-12 text-start urtmidkk">
<div class="digages-woodp-popmob-head">
<div>
<span class="mobhedtumaz">
<?php
// phpcs:disable 
// Determine the active payment method name
$activePaymentMethod = null;
if (isset($options['enable_bank_transfers']) && $options['enable_bank_transfers'] === 'yes') {
$activePaymentMethod = 'Bank Transfer';
} elseif (isset($options['enable_mobile_money']) && $options['enable_mobile_money'] === 'yes') {
$activePaymentMethod = 'Mobile Money';
} 
elseif (isset($options['enable_crypto_money']) && $options['enable_crypto_money'] === 'yes') {
$activePaymentMethod = 'Cryptocurrency';
}
elseif (isset($options['enable_p2p_payments']) && $options['enable_p2p_payments'] === 'yes') {
// For P2P, get the exact account name
$p2pAccounts = digages_woodp_filter_active_accounts('p2p', get_option('digages_direct_p2p_accounts', array()));
if (is_array($p2pAccounts) && !empty($p2pAccounts)) {
$activePaymentMethod = $p2pAccounts[0]['p2p_name']; // Use the first P2P account's name
}
}
// Print the active payment method name
echo esc_html($activePaymentMethod);
// phpcs:enable
?>
</span>
</div>
<div class="xcsxt text-center ticonduzs"><i class="bi bi-x digages_add-order-to-cart-button" data-nonce="<?php echo esc_attr($nonce); ?>"></i></div>
</div>
</div>
</div>
</div> 
</div><!-- Top details -->
<div class="colt dvvcsb">
<div class="rowt">
<div class="colt-12 text-center xzzs">
<div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">



                                <?php                                
                                    if ($digages_currency_conversion =='1')
                                    { ?>
                                    
                                <div class="colt digages-woodp-payment-popup-currency-bg">
                                    <div class="digages-woodp-payment-popup-currency-item-left">
                                        <div class="tumaz_paaeer"><?php echo esc_html__('Order #', 'direct-payments-for-woocommerce') ;?><span class="orderNumberDisplay"></span></div>
                                        <div class="dvvcs text-truncate"><span class="tumaz_displayEmail"></span></div>
                                    </div>
                                    <div class="digages-woodp-payment-popup-currency-item-right2">
                                        <?php include(plugin_dir_path(__FILE__) . 'geocurrencies.php'); ?>
                                    </div>
                                </div>

                                  <?php  }
                                    else
                                    { ?>
                                    
                                <div class="colt digages-woodp-payment-popup-currency-bg2">
                                    <div class="digages-woodp-payment-popup-currency-item-left2" style="padding-bottom: 1px;">
                                        <div class="tumaz_paaeer"><?php echo esc_html__('Order #', 'direct-payments-for-woocommerce') ;?><span class="orderNumberDisplay"></span></div>
                                        <div class="dvvcs text-truncate"><span class="tumaz_displayEmail"></span></div>
                                    </div> 
                                </div>

                                    <?php }
                                ?>

</div>
</div>
</div>
</div> 
<div class="lpll"></div><!-- Top details ends --><!-- Payment details -->
<div class="colt tab-content" id="myTabContent"><!-- Bank transfer content --> 
<div class="ppsj trstxt2e trstxt2e2">
<svg class="woodp-success-check" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="30" fill="currentColor"/><path d="m18 32 9 9 19-19" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
</div>  
<div class="ppsj23"><?php echo wp_kses_post( $successheading ); ?></div> 
<div class="ppsj24"><?php echo digages_woodp_format_message( $instruction ); ?></div> 
</div> 
<div class="colt text-center kfls"><!-- Navigation Buttons for Step 2 --> 
<button type="button" class="ppopbtnq6 digageclosepop" id="nextToStepm3"><?php echo esc_html__('Close Window', 'direct-payments-for-woocommerce') ;?></button></div>
<div class="qqwqm">
<div class="colt text-center qqwqr">
<span class="trstxt2y"><?php echo esc_html__('Window closes in', 'direct-payments-for-woocommerce') ;?> <span class="digages_countdownDisplay">5</span> <?php echo esc_html__('seconds', 'direct-payments-for-woocommerce') ;?></span>
</div></div>
</div>
</div> 
</div>
</div>  
