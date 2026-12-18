
<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}    
// phpcs:disable 
$hintimg= plugins_url('../../assets/img/hint.svg', __FILE__); 
$ideaimg= plugins_url('../../assets/img/idea.svg', __FILE__); 
  

if ( ! current_user_can( 'manage_woocommerce' ) ) {
    wp_die( esc_html__( 'You are not allowed to manage these messages.', 'direct-payments-for-woocommerce' ) );
}

// Handle form submission
if ( isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST' && 
    isset($_POST['popup_messages_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['popup_messages_nonce'])), 'save_popup_messages_settings') ) {
      
    $message_result=woodp_save_frontend_messages(wp_unslash($_POST['messages']??array()));
    if(is_wp_error($message_result)){add_settings_error('woodp_messages','invalid',$message_result->get_error_message());}
    // Sanitize and save title
   // Check if title and instructions are set before using them
   if ( isset($_POST['digages_popup_messages_title']) ) {
    // phpcs:disable 
    // Unsplash and sanitize title
    $new_title = sanitize_text_field(wp_unslash($_POST['digages_popup_messages_title'])); // Unsplash before sanitization
    update_option('digages_popup_messages_title', $new_title);
    
    }

    // Sanitize and save instructions

    if ( isset($_POST['digages_popup_messages_instructions']) ) {
        // Unsplash and sanitize instructions
        $new_instructions = wp_kses_post(wp_unslash($_POST['digages_popup_messages_instructions'])); // Unsplash before sanitization
        update_option('digages_popup_messages_instructions', $new_instructions);
    }

    if ( isset($_POST['digages_popup_messages_method']) ) {
        // Unsplash and sanitize instructions
        $new_method = wp_kses_post(wp_unslash($_POST['digages_popup_messages_method'])); // Unsplash before sanitization
        update_option('digages_popup_messages_method', $new_method);
    }
    

    if ( isset($_POST['digages_popup_messages_paymentproof']) ) {
        // Unsplash and sanitize instructions
        $new_paymentproof = wp_kses_post(wp_unslash($_POST['digages_popup_messages_paymentproof'])); // Unsplash before sanitization
        update_option('digages_popup_messages_paymentproof', $new_paymentproof);
    }
 

    if ( isset($_POST['digages_popup_messages_changepayment']) ) {
        // Unsplash and sanitize instructions
        $new_changepayment = wp_kses_post(wp_unslash($_POST['digages_popup_messages_changepayment'])); // Unsplash before sanitization
        update_option('digages_popup_messages_changepayment', $new_changepayment);
    }

    if ( isset($_POST['digages_popup_messages_reference']) ) {
        $new_reference = wp_kses_post(wp_unslash($_POST['digages_popup_messages_reference']));
        update_option('digages_popup_messages_reference', $new_reference);
    }

 // phpcs:enable

    // Display success message
     echo ( '<div class="digages_messages_updated digages_messages_notice"><p>' . esc_html__( 'Settings saved successfully! Refreshing...', 'direct-payments-for-woocommerce' ) . '</p></div>' ); 
}
// Fetch saved title and instructions
$title = sanitize_text_field(get_option('digages_popup_messages_title', __( 'Success! Your payment proof has been submitted.', 'direct-payments-for-woocommerce' ))); // Sanitize the title
$instructions = wp_kses_post(get_option('digages_popup_messages_instructions', __( 'We’ll confirm your payment soon and start processing your order. The receipt will be sent to [Customer_email]', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions
$method = wp_kses_post(get_option('digages_popup_messages_method', __( 'Oops! This payment method doesn’t support the selected currency. Please change payment method or currency', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions

$paymentproof = wp_kses_post(get_option('digages_popup_messages_paymentproof', __( 'Upload your proof of payment below - receipt or screenshot. We’ll verify and confirm your payment soon.', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions

$changepayment = wp_kses_post(get_option('digages_popup_messages_changepayment', __( 'Choose your preferred [Payment_method] to make payment', 'direct-payments-for-woocommerce' ))); // Sanitize the instructions

$reference = wp_kses_post(get_option('digages_popup_messages_reference', __( 'Enter the transaction reference shown by your bank, wallet, or transfer provider. We’ll use it to confirm your payment.', 'direct-payments-for-woocommerce' )));
 
// phpcs:enable

?>
 
<div class="wrap">

  <div class="digages-woodp-messages-bg-title"><?php esc_html_e( 'Messages', 'direct-payments-for-woocommerce' ); ?></div>

  <form method="post" action="">
    <?php wp_nonce_field('save_popup_messages_settings', 'popup_messages_nonce'); ?>
    
    <div class="digages-woodp-messages-bg">
      <div class="digages-woodp-messages-bg-item"> 
          <div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Success heading', 'direct-payments-for-woocommerce' ); ?></b></div>
          <div class="digages-woodp-messages-bg-item-right"> 
            <div><input type="text" maxlength="64" class="digages-woodp-messages-bg-item-input" name="digages_popup_messages_title" value="<?php echo esc_attr($title); ?>" /></div>
          </div> 
      </div> 

      <div class="digages-woodp-messages-bg-item"> 
          <div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Description', 'direct-payments-for-woocommerce' ); ?></b></div>
          <div class="digages-woodp-messages-bg-item-right"> 
            <div class="digages-woodp-messages-bg-item-left-label-bg">
              <div><textarea name="digages_popup_messages_instructions" class="digages-woodp-messages-bg-item-textarea"><?php echo esc_textarea($instructions); ?></textarea></div>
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
                  <div><?php esc_html_e( '[Customer_email] is a shortcode to get customer email address e.g johndoe@gmail.com', 'direct-payments-for-woocommerce' ); ?></div>
              </div> 
            </div>
          </div> 
      </div>
         

      <div class="digages-woodp-messages-bg-item"> 
          <div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'No payment method', 'direct-payments-for-woocommerce' ); ?></b></div>
          <div class="digages-woodp-messages-bg-item-right"> 
            <div class="digages-woodp-messages-bg-item-left-label-bg">
              <div><textarea name="digages_popup_messages_method" class="digages-woodp-messages-bg-item-textarea"><?php echo esc_textarea($method); ?></textarea></div>
               <div><?php esc_html_e( 'Shown when the payment method doesn\'t support the selected currency', 'direct-payments-for-woocommerce' ); ?></div>  
            </div>
          </div> 
      </div>

      
      <div class="digages-woodp-messages-bg-item"> 
          <div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Payment proof', 'direct-payments-for-woocommerce' ); ?></b></div>
          <div class="digages-woodp-messages-bg-item-right"> 
            <div class="digages-woodp-messages-bg-item-left-label-bg">
              <div><textarea name="digages_popup_messages_paymentproof" class="digages-woodp-messages-bg-item-textarea"><?php echo esc_textarea($paymentproof); ?></textarea></div>
               <div><?php esc_html_e( 'Shows when customer is at the payment proof screen.', 'direct-payments-for-woocommerce' ); ?></div>  
            </div>
          </div> 
      </div>

      <div class="digages-woodp-messages-bg-item">
          <div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Transaction reference', 'direct-payments-for-woocommerce' ); ?></b></div>
          <div class="digages-woodp-messages-bg-item-right">
            <div class="digages-woodp-messages-bg-item-left-label-bg">
              <div><textarea name="digages_popup_messages_reference" class="digages-woodp-messages-bg-item-textarea"><?php echo esc_textarea($reference); ?></textarea></div>
              <div><?php esc_html_e( 'Shown when the customer selects transaction reference number.', 'direct-payments-for-woocommerce' ); ?></div>
            </div>
          </div>
      </div>

      <div class="digages-woodp-messages-bg-item"> 
          <div class="digages-woodp-messages-bg-item-left"><b><?php esc_html_e( 'Change Payment', 'direct-payments-for-woocommerce' ); ?></b></div>
          <div class="digages-woodp-messages-bg-item-right"> 
            <div class="digages-woodp-messages-bg-item-left-label-bg">
              <div><textarea name="digages_popup_messages_changepayment" class="digages-woodp-messages-bg-item-textarea"><?php echo esc_textarea($changepayment); ?></textarea></div>
              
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
                  <div><?php esc_html_e( '[Payment_method] is a shortcode to get payment method e.g Bank Transfer,', 'direct-payments-for-woocommerce' ); ?> <br/><?php esc_html_e( 'Mobile Money or Cryptocurrency', 'direct-payments-for-woocommerce' ); ?></div>
              </div>  
            </div>
          </div> 
      </div>
 

        <div><?php woodp_render_frontend_messages_section(true); ?><button type="submit" class="trddbtn"><?php esc_html_e( 'Save Changes', 'direct-payments-for-woocommerce' ); ?></button></div> 

    </div>
  </form>
</div> 

  


