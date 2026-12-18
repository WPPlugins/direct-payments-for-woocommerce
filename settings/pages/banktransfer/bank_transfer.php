
<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}    
// phpcs:disable 

// Ensure WooCommerce is active
    // Check if WooCommerce is active
    if ( class_exists( 'WooCommerce' ) ) {
        // Optional: Check if you're on your specific admin page
        $screen = get_current_screen();
        //if ( $screen->id === 'your_plugin_admin_page' ) { // Replace with your admin page ID
            // Enqueue WooCommerce admin styles
            wp_enqueue_style( 'woocommerce_admin_styles', plugins_url( '/woocommerce/assets/css/admin.css', WC_PLUGIN_FILE ), array(), WC_VERSION );
       // }
    }

    // Enqueue popup CSS and JS
        wp_enqueue_style('digages-woocommerce-css', plugin_dir_url(__FILE__) . '../../../../woocommerce/assets/css/admin.css', array(), digages_woodp_asset_version(), 'all');
$webimg = plugins_url('../../../assets/img/web.svg', __FILE__);    
      
  
// Fetch saved bank accounts from the database or settings
$saved_bank_accounts = get_option('digages_direct_bank_accounts', array());
// Fetch saved title and instructions
$title = sanitize_text_field(get_option('digages_bank_transfer_title', __( 'Bank Transfer', 'direct-payments-for-woocommerce' ))); // Sanitize the title
$instructions = wp_kses_post(get_option('digages_bank_transfer_instructions', __( 'After making the payment, make sure you take a screenshot or save your receipt.', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions

$instructions_transaction = wp_kses_post(get_option('digages_bank_transfer_instructions_transaction', __( 'Transfer [Amount] to the bank account details below', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions
$customer_email = sanitize_textarea_field(get_option('digages_bank_transfer_customer_email', __( 'Bank Transfer Details
Bank Name: [bank_name]
Account Number: [account_number]
Account Name: [account_name]', 'direct-payments-for-woocommerce' )));

include plugin_dir_path(__FILE__) . '../others/conditions.php';

$webimg = plugins_url('../../../assets/img/web.svg', __FILE__);   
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
    isset($_POST['bank_transfer_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bank_transfer_nonce'])), 'save_bank_transfer_settings') ) {
      
    // Sanitize and save title
   // Check if title and instructions are set before using them
   if ( isset($_POST['digages_bank_transfer_title']) ) {
    // Unsplash and sanitize title
    $new_title = sanitize_text_field(wp_unslash($_POST['digages_bank_transfer_title'])); // Unsplash before sanitization
    update_option('digages_bank_transfer_title', $new_title);
}

    // Sanitize and save instructions

    if ( isset($_POST['digages_bank_transfer_instructions']) ) {
        // Unsplash and sanitize instructions
        $new_instructions = wp_kses_post(wp_unslash($_POST['digages_bank_transfer_instructions'])); // Unsplash before sanitization
        update_option('digages_bank_transfer_instructions', $new_instructions);
    }
    
    if ( isset($_POST['digages_bank_transfer_instructions_transaction']) ) {
        // Unsplash and sanitize instructions
        $new_instructions_transaction = wp_kses_post(wp_unslash($_POST['digages_bank_transfer_instructions_transaction'])); // Unsplash before sanitization
        update_option('digages_bank_transfer_instructions_transaction', $new_instructions_transaction);
    }

    if ( isset($_POST['digages_bank_transfer_customer_email']) ) {
        $new_customer_email = sanitize_textarea_field(wp_unslash($_POST['digages_bank_transfer_customer_email']));
        update_option('digages_bank_transfer_customer_email', $new_customer_email);
        $customer_email = $new_customer_email;
    }

    // Display success message
          echo wp_kses_post(( '<div class="digages_messages_updated digages_messages_notice"><p>' . esc_html__( 'Settings saved successfully! Refreshing...', 'direct-payments-for-woocommerce' ) . '</p></div>' )); 
 // phpcs:enable
}
?>

<div class="tumaz-direct-container"> 
<div class="wrap">
    <h1><b><?php esc_html_e( 'Bank Transfer', 'direct-payments-for-woocommerce' ); ?></b></h1><br/>

    <form method="post" action="">
        <?php wp_nonce_field('save_bank_transfer_settings', 'bank_transfer_nonce'); ?>

    <div class="text-start">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="bank_transfer_title"><?php esc_html_e( 'Title', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp"><input type="text" name="digages_bank_transfer_title" value="<?php echo esc_attr($title); ?>" readonly /></div>
  </div>
</div>



<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="bank_transfer_instructions_transaction"><?php esc_html_e( 'Top Instructions', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp"><textarea name="digages_bank_transfer_instructions_transaction" class="digage_widthmodalbord"><?php echo esc_textarea($instructions_transaction); ?></textarea>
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
                  <div><?php esc_html_e( '[Amount] is a shortcode to get total order amount', 'direct-payments-for-woocommerce' ); ?></div>
              </div>  
        </div>
    </div>
  </div>
</div>



<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="bank_transfer_instructions"><?php esc_html_e( 'Bottom Instructions', 'direct-payments-for-woocommerce' ); ?></label></div>
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp"><textarea name="digages_bank_transfer_instructions" class="digage_widthmodalbord"><?php echo esc_textarea($instructions); ?></textarea></div>
  </div>
</div>


<div class="text-start" style="margin-top:22px;">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3 llbd"><label for="digages_bank_transfer_customer_email"><?php esc_html_e( 'Customer Email Details', 'direct-payments-for-woocommerce' ); ?></label></div>
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp">
      <textarea id="digages_bank_transfer_customer_email" name="digages_bank_transfer_customer_email" class="digage_widthmodalbord" rows="6"><?php echo esc_textarea($customer_email); ?></textarea>
      <div class="digages-woodp-messages-bg-item-left-label"><?php esc_html_e( 'Available placeholders: [bank_name], [account_number], [account_name]', 'direct-payments-for-woocommerce' ); ?></div>
    </div>
  </div>
</div>



<div class="text-start" style="margin-top:22px">
  <div class="rowt">
    <div class="colt-12 colt-sm-3 colt-md-3 colt-lg-3">
  <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">
    <div class="colt rrwtp llbd"><?php esc_html_e( 'Account details', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="colt rrwtp"><?php esc_html_e( 'Add the bank accounts your customers can use for payments.', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="colt rrwtp"> 
        <?php if($banklimits > 0) { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="paywall" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
        <?php }  else { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="banktransfer" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
          <?php } ?>   
    </div>
  </div>
    </div>
    
    <!-- <div class="colt-2t"></div> -->
    <div class="colt-12 colt-sm-9 colt-md-9 colt-lg-9 rrwtp table-responsive">
        
    <table class="wp-list-table widefat striped"  style="margin-bottom:160px;">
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
              <?php if($banklimits > 0) { ?>
                <th class="teeb text-end digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger"  data-target="paywall" style="padding:16px 20px !important;"><span class="btact"><i class="bi bi-plus"></i></span></th>
              <?php }  else { ?>
                <th class="teeb text-end digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="banktransfer" style="padding:16px 20px !important;"><span class="btact"><i class="bi bi-plus"></i></span></th>
                <?php } ?> 
        </tr>
    </thead>
    <tbody>
      <?php
      // phpcs:disable 
      ?>
        <?php if (!empty($saved_bank_accounts)): ?>
            <?php foreach ($saved_bank_accounts as $index => $account): ?>
                <tr>
                    <td style="padding:16px 20px !important;">
                      <span class="digages-woodp-table-currency"><?php echo esc_html($account['bank_currency']); ?></span>
                    </td>
                    <td style="padding:16px 20px !important;">  
                        <span class="digages-woodp-table-texts"><?php echo esc_html($account['bank_name']); ?> <span class="digages-woodp-table-slash"> | </span> 
                        <?php echo esc_html($account['account_number']); ?> <span class="digages-woodp-table-slash"> | </span> 
                        <?php echo esc_html($account['account_name']); ?>  
                        <?php 
                        // Check if sort_code is not empty, and add <br/> before sort_code if available
                        if (!empty($account['sort_code'])) {
                            echo '<span class="digages-woodp-table-slash"> | </span>';
                            echo esc_html($account['sort_code']);
                        }

                        if (!empty($account['sort_code']) && !empty($account['bic_swift'])) { 
                            echo '<span class="digages-woodp-table-slash"> | </span>'; 
                        }

                        echo esc_html($account['bic_swift']); 
                        ?> 
                        <?php 
                        if (!empty($account['bic_swift']) && !empty($account['iban'])) { 
                            echo '<span class="digages-woodp-table-slash"> | </span>'; 
                        }
                        ?>  
                            <?php echo esc_html($account['iban']); ?> 
                         <?php 
                        if (!empty($account['routing_number'])) { 
                            echo '<span class="digages-woodp-table-slash"> | </span>'; 
                            echo esc_html($account['routing_number']); 
                        }
                        // phpcs:enable
                        ?>
                        </span>

                    </td>  
                    <td style="padding:16px 20px !important;"> 
                        <?php
                          if (!empty($account['bank_country']) && is_array($account['bank_country'])) {
                              if (in_array('all', $account['bank_country'])) {
                                  echo __( 'All', 'direct-payments-for-woocommerce' );
                              } else {
                                  echo esc_html(count($account['bank_country']));
                              }
                          } else {
                              echo __( 'N/A', 'direct-payments-for-woocommerce' );
                          }
                          ?>

                        </td>
                        
                        <td style="padding:16px 20px !important;"><?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                          <img src="<?php echo !empty($account['qr_code_url']) ? esc_url($account['qr_code_url']) : esc_url( $placqrcodeimg); ?>" class="digages-woodp-table-qrimg" /><?php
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
    <div class="colt"><?php esc_html_e( 'Start by adding a bank account below to accept payments via bank transfer.', 'direct-payments-for-woocommerce' ); ?><br/><br/></div>
    <div class="colt"> 
        <?php if($banklimits > 0) { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="paywall" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
        <?php }  else { ?>
              <button type="button" id="add_account_button" class="trddbtnot22 digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger" data-target="banktransfer" > <i class="bi bi-plus"></i> <?php esc_html_e( 'Add Account', 'direct-payments-for-woocommerce' ); ?></button>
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
include plugin_dir_path(__FILE__) . 'bank/edit.php';
?>
    <form id="bank_account_form">
        <!-- for popup -->
      <?php
            if (count($saved_bank_accounts) < 1) { 
            include plugin_dir_path(__FILE__) . 'bank/add.php';
            } 
            else {
            include plugin_dir_path(__FILE__) . 'bank/paywall.php';
              ?> 
        <?php } ?>

    </form>
