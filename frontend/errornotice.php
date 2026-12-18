    <?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly     
// phpcs:disable 
$oopsimage_urlz = plugins_url('../assets/img/oops.svg', __FILE__); 
      $nocurrenyinstructions = get_option('digages_popup_messages_method', __( 'Oops! This payment method doesn’t support the selected currency. Please change payment method or currency', 'direct-payments-for-woocommerce' ));
    
    $nocurrenyinstructionshtml = '
    <div class="digages-woodp-no-currency-textw">
    <div><span class="">'.
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    '
                    <img src="'. wp_kses_post($oopsimage_urlz) .'" />'. 
                    // phpcs:enable
                    '</span></div>
    <div>' . digages_woodp_format_message($nocurrenyinstructions) . '</div>
    </div>'    
    ;
     // phpcs:enable
    ?>
