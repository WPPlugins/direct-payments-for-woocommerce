<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}    
// phpcs:disable 
// Fetch saved crypto Accounts from the database or settings
$saved_crypto_accounts = get_option('digages_direct_crypto_accounts', array());

// Fetch saved title and instructions
$title = sanitize_text_field(get_option('digages_crypto_transfer_title', __( 'Crypto', 'direct-payments-for-woocommerce' ))); // Sanitize the title
$instructions = wp_kses_post(get_option('digages_crypto_transfer_instructions', __( 'After making the payment, make sure you take a screenshot or save your receipt.', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions

$instructions_transaction = wp_kses_post(get_option('digages_crypto_transfer_instructions_transaction', __( 'Transfer [Amount] to the wallet address below', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions
$customer_email = sanitize_textarea_field(get_option('digages_crypto_transfer_customer_email', __( 'Crypto Details
Cryptocurrency: [cryptocurrency]
Wallet Address: [wallet_address]
Network: [network]', 'direct-payments-for-woocommerce' )));

$convert = wp_kses_post(get_option('digages_crypto_transfer_convert', 'no')); // Sanitize the convert
$convertoptiondb = get_option( 'digages_crypto_transfer_convert' );

include plugin_dir_path(__FILE__) . '../others/conditions.php';
$webimg = plugins_url('../../../assets/img/coin.svg', __FILE__);

include plugin_dir_path(__FILE__) . './cypto/disclaimer.php';


$webimg = plugins_url('../../../assets/img/coin.svg', __FILE__);  
$qrcodeimg = plugins_url('../../../assets/img/qrcode.svg', __FILE__);  
$editqrcodeimg = plugins_url('../../../assets/img/editqrcode.svg', __FILE__);    
$placqrcodeimg = plugins_url('../../../assets/img/noimage.jpg', __FILE__);     
$ideaimg= plugins_url('../../../assets/img/idea.svg', __FILE__);   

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


// Handle form submission
if ( isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST' && 
    isset($_POST['crypto_transfer_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['crypto_transfer_nonce'])), 'save_crypto_transfer_settings') ) {
      
    // Sanitize and save title
   // Check if title and instructions are set before using them
   if ( isset($_POST['digages_crypto_transfer_title']) ) {
    // Unsplash and sanitize title
    $new_title = sanitize_text_field(wp_unslash($_POST['digages_crypto_transfer_title'])); // Unsplash before sanitization
    update_option('digages_crypto_transfer_title', $new_title);
}

    // Sanitize and save instructions

    if ( isset($_POST['digages_crypto_transfer_instructions']) ) {
        // Unsplash and sanitize instructions
        $new_instructions = wp_kses_post(wp_unslash($_POST['digages_crypto_transfer_instructions'])); // Unsplash before sanitization
        update_option('digages_crypto_transfer_instructions', $new_instructions);
    }
    
    // Sanitize and save convert

    if ( isset($_POST['digages_crypto_transfer_convert']) ) {
        // Unsplash and sanitize convert
        $new_convert = wp_kses_post(wp_unslash($_POST['digages_crypto_transfer_convert'])); // Unsplash before sanitization
        update_option('digages_crypto_transfer_convert', $new_convert);
    }
    
    
    if ( isset($_POST['digages_crypto_transfer_instructions_transaction']) ) {
        // Unsplash and sanitize instructions
        $new_instructions_transaction = wp_kses_post(wp_unslash($_POST['digages_crypto_transfer_instructions_transaction'])); // Unsplash before sanitization
        update_option('digages_crypto_transfer_instructions_transaction', $new_instructions_transaction);
    }

    if ( isset($_POST['digages_crypto_transfer_customer_email']) ) {
        $new_customer_email = sanitize_textarea_field(wp_unslash($_POST['digages_crypto_transfer_customer_email']));
        update_option('digages_crypto_transfer_customer_email', $new_customer_email);
        $customer_email = $new_customer_email;
    }
    

    // Display success message
          echo wp_kses_post(( '<div class="digages_messages_updated digages_messages_notice"><p>' . esc_html__( 'Settings saved successfully! Refreshing...', 'direct-payments-for-woocommerce' ) . '</p></div>' )); 
 
}
// phpcs:disable 
?>

<div class="tumaz-direct-container"> 
<div class="wrap">
    <h1><b><?php esc_html_e( 'Crypto Payments', 'direct-payments-for-woocommerce' ); ?></b></h1><br/>

    <form method="post" action="">
        <?php wp_nonce_field('save_crypto_transfer_settings', 'crypto_transfer_nonce'); ?>

    <div class="text-start">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="crypto_transfer_title"><?php esc_html_e( 'Title', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp"><input type="text" name="digages_crypto_transfer_title" value="<?php echo esc_attr($title); ?>" readonly /></div>
  </div>
</div>




<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="crypto_transfer_instructions_transaction"><?php esc_html_e( 'Top Instructions', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp"><textarea name="digages_crypto_transfer_instructions_transaction" class="digage_widthmodalbord"><?php echo esc_textarea($instructions_transaction); ?></textarea> 
      <div>
              <div class="digages-woodp-messages-bg-item-left-label">
                  <div>
                    <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                    <img src="<?php echo esc_url($ideaimg) ?>" />
                    <?php
                    // phpcs:enable
                    ?>
                  </div>
                  <div><?php esc_html_e( '[Amount] is a shortcode that displays the total order amount', 'direct-payments-for-woocommerce' ); ?></div>
              </div> 
            
        </div>
    </div>
  </div>
</div>

<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="crypto_transfer_instructions"><?php esc_html_e( 'Bottom Instructions', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp"><textarea name="digages_crypto_transfer_instructions" class="digage_widthmodalbord"><?php echo esc_textarea($instructions); ?></textarea></div>
  </div>
</div>


<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="digages_crypto_transfer_customer_email"><?php esc_html_e( 'Customer Email Details', 'direct-payments-for-woocommerce' ); ?></label></div>
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp">
      <textarea id="digages_crypto_transfer_customer_email" name="digages_crypto_transfer_customer_email" class="digage_widthmodalbord" rows="6"><?php echo esc_textarea($customer_email); ?></textarea>
      <div class="digages-woodp-messages-bg-item-left-label"><?php esc_html_e( 'Available placeholders: [cryptocurrency], [wallet_address], [network]', 'direct-payments-for-woocommerce' ); ?></div>
    </div>
  </div>
</div>


<!-- Convert -->


<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="crypto_transfer_convert"><?php esc_html_e( 'Conversion options', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp">
      <div class="digage_crypto_checkbg">
        <div class="digage_crypto_checkbg_item">
          <div><input type="radio" name="digages_crypto_transfer_convert" value="no" 
          <?php
          if($convert =='no') 
          echo 'checked'; ?> /></div>
          <div><?php esc_html_e( 'Don\'t Convert', 'direct-payments-for-woocommerce' ); ?></div>
        </div>
        <div class="digage_crypto_checkbg_item">
          <?php esc_html_e( 'Displays the order amount in your store’s currency (fiat) and instructs customers to send the equivalent in crypto.', 'direct-payments-for-woocommerce' ); ?>

        </div>
        <div class="digage_crypto_checkbg_item" style="margin-top:12px">
          <div><input type="radio" name="digages_crypto_transfer_convert" value="yes" <?php echo esc_attr($convert); ?> 
          <?php
          if($convert =='yes') 
          echo 'checked'; ?> /></div>
          <div><?php esc_html_e( 'Auto-Convert', 'direct-payments-for-woocommerce' ); ?></div>
        </div>
        <div class="digage_crypto_checkbg_item2">
          <?php esc_html_e( 'Automatically converts the order amount from fiat to crypto and display the exact crypto amount.', 'direct-payments-for-woocommerce' ); ?> 
          <span class="open-add-popup-pay-import digagagescryptdisclaim" ><?php esc_html_e( 'View Important Disclaimer', 'direct-payments-for-woocommerce' ); ?></span>
           
        </div>

      </div>
    </div>
  </div>
</div>

 

<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3">
  <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">
    <div class="colt rrwtp llbd"><?php esc_html_e( 'Crypto details', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="colt rrwtp"><?php esc_html_e( 'Add the wallet addresses your customers can use for payments.', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="colt rrwtp">
              <?php if($cryptolimits > 0) { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="paywall" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
        <?php }  else { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="crypto" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
          <?php } ?> 
    </div>
  </div>
    </div>
    
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp table-responsive">
        
    <table class="wp-list-table widefat striped" style="margin-bottom:160px;">
    <thead>
        <tr>
            <th class="teeb" style="padding:16px 20px !important;">
              <?php
                // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                ?> 
                <img src="<?php echo esc_url($webimg) ?>" />
                <?php
                // phpcs:enable
              ?>
            </th>
            <th class="teeb" style="padding:16px 20px !important; width:50%;"><?php esc_html_e( 'Payment Details', 'direct-payments-for-woocommerce' ); ?></th> 
            <th class="teeb" style="padding:16px 20px !important;"><?php esc_html_e( 'Countries', 'direct-payments-for-woocommerce' ); ?></th> 
            <th class="teeb" style="padding:16px 20px !important;"> 
              <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?>
              <img src="<?php echo wp_kses_post($qrcodeimg); ?>" />
            <?php
                    // phpcs:enable
                    ?>
                    </th>
              <?php if($cryptolimits > 0) { ?>
                <th class="teeb text-end digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger"  data-target="paywall" style="padding:16px 20px !important;"><span class="btact"><i class="bi bi-plus"></i></span></th>
              <?php }  else { ?>
                <th class="teeb text-end digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="crypto" style="padding:16px 20px !important;"><span class="btact"><i class="bi bi-plus"></i></span></th>
                <?php } ?> 
                
        </tr>
    </thead>
    <tbody>
      <?php 
      // phpcs:disable 
      ?>
        <?php if (!empty($saved_crypto_accounts)): ?>
            <?php foreach ($saved_crypto_accounts as $index => $account): ?>
                <tr> 
     
                    <td style="padding:16px 20px !important;">
                      <span class="digages-woodp-table-currency">
                        <?php
                        $convertoption = ($account['crypto_symbol']);
                        if ( ! empty( $convertoption ) ) {
                                // Value exists
                                echo  esc_html($account['crypto_symbol']);
                            } else {
                                // Value is empty or not set
                                echo esc_html( '❓' );
                            }
                            ?></span> 
                     
                    </td>
                    <td style="padding:16px 20px !important;">  
                        <span class="digages-woodp-table-texts"><?php echo esc_html($account['phone_number']); ?>  <span class="digages-woodp-table-slash"> | </span> 
                        <?php echo esc_html($account['account_name']); ?>     
                        <?php
                        if ( ! empty( $convertoption ) ) {
                                // Value exists
                            } else {
                                // Value is empty or not set
                                echo ' ('. esc_html($account['crypto_name']).')';
                            }
                            ?> 
                        </span> 
                    </td>  
                    <td style="padding:16px 20px !important;">
                        <?php
                        if (!empty($account['crypto_country']) && is_array($account['crypto_country'])) {
                            if (in_array('all', $account['crypto_country'])) {
                                echo __( 'All', 'direct-payments-for-woocommerce' );
                            } else {
                                echo esc_html(count($account['crypto_country'])) ;
                            }
                        } else {
                            echo __( 'N/A', 'direct-payments-for-woocommerce' );
                        }
                        // phpcs:enable
                        ?>  
                        </td>   
                        
                        <td style="padding:16px 20px !important;"><?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                          <img src="<?php echo !empty($account['crypto_qr_code_url']) ? esc_url($account['crypto_qr_code_url']) : esc_url( $placqrcodeimg); ?>" class="digages-woodp-table-qrimg" /><?php
                    // phpcs:enable
                    ?> 
                        </td> 

    <td class="text-end" style="padding:16px 20px !important;"> 
      
      <div class="tumaz_mob_tab_menu2">
        <div>
    <input type="checkbox" id="tbkp" name="status" 
           value="1" 
           class="digages-form-check-input" 
           data-account="<?php echo esc_attr($index); ?>" 
           <?php checked($account['enabled'], 1); ?> checked disabled>
            </div>
          <div class="digages-pay-table-actionbg">
<?php include plugin_dir_path(__FILE__) . './menu/menu.php'; ?> 
            </div>
                      </div>

                    </td> 

                    </td>  
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            
          <tr>
          
          <td colspan="5" style="padding:16px 20px !important;">
              <div class="container text-center digages_no_recordstable d-none d-sm-block">
                
  <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1"> 
    <div class="colt"><?php esc_html_e( 'Start by adding a Cryptocurrency below to accept payments via Crypto transfer.', 'direct-payments-for-woocommerce' ); ?><br/><br/></div>
    <div class="colt">
      
        <?php if($cryptolimits > 0) { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="paywall" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
        <?php }  else { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="crypto" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
          <?php } ?>  

      </div>

  </div>
</div>    
</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</div>


</div>
</div>
 
<!-- Add Account Button -->

<div class="text-start">
  <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">
    <div class="colt"> <p class="submit">
            <button type="submit" class="trddbtn"><?php esc_html_e( 'Save Changes', 'direct-payments-for-woocommerce' ); ?></button>
        </p></div>
  </div>
</div>
 
    </form>
</div>

<!-- Modal -->
  
<?php
include plugin_dir_path(__FILE__) . 'cypto/edit.php';
?>
    <form id="crypto_account_form">

    <!-- for popup --> 
        
             <?php
        if (count($saved_crypto_accounts) < 1) {
            include plugin_dir_path(__FILE__) . 'cypto/add.php';
            } 
            else {
            include plugin_dir_path(__FILE__) . 'cypto/paywall.php';
            } 
            ?> 
    </form> 
