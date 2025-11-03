<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }  

// Get WooCommerce order statuses
$wc_statuses = function_exists('wc_get_order_statuses') ? wc_get_order_statuses() : array();

// Remove a specific status if it exists
$excluded_status = 'wc-digagestest';
if (isset($wc_statuses[$excluded_status])) {
    unset($wc_statuses[$excluded_status]);
}

// Get saved options
$confirmed_payments = get_option('digages_woodp_confirmed_payments', array());
$pending_payments = get_option('digages_woodp_pending_payments', '');
$test_order_emails = get_option('digages_woodp_test_order_emails', '');
$test_order_delay = get_option('digages_woodp_test_order_delay', '');
?>  

<div class="digages-onboard-addacnt-popup-container-adjustw">

<div class="digages-onboard-addacnt-popup-overlay" data-target="addform"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="addform">
        <div class="digages-onboard-addacnt-popup-header">
                <div class="digages-onboard-addacnt-popup-headtxt">Setup Dashboard</div>
                <div>
                    <span class="digages-onboard-addacnt-popup-required">
                    </span>
                    <span class="digages-onboard-addacnt-popup-close">&times;</span>
                </div>
        </div>


        <div class="digages-onboard-addacnt-popup-tab" style="display:none;">
            <div class="digages-onboard-addacnt-popup-tab-click digages-onboard-addacnt-popup-tab-active pop-tab-accntdetails">Account Details <span class="digages-onboard-addacnt-popup-required-red">*</span></div> 
        </div>

        
        <div class="digages-onboard-addacnt-popup-content pop-tab-accntdetails-show">

            <div class="digages-onboard-addacnt-popup-input-containtxt1">  
              
              <form id="digages-woodp-setup-form-creation-form">
              <input type="hidden" id="digages-woodp-setup-form-id" name="digages-woodp-setup-form-id">
               Customize how payment data appears in your dashboard.
            </div>  
         

            <!-- Confirmed Payments -->
            <div class="digages-onboard-addacnt-popup-input-contain" style="margin-right: 21px;">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Confirmed Payments </span>
                <select class="form-control digages-add-form-options-pop digages-add-form-options-border digages_general_form_select" id="digages-woodp-setup-confirmedpayments" name="confirmedpayments[]" multiple>
                    <?php foreach ( $wc_statuses as $slug => $label ) : ?>
                        <option value="<?php echo esc_attr( $slug ); ?>" <?php echo in_array($slug, (array)$confirmed_payments) ? 'selected' : ''; ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
              </select> 
                <span class="digages-onboard-addacnt-popup-input-containtxt-woodp">Order statuses to count as <i><b>Confirmed</i></b></span>
            </div>


            <!-- Pending Confirmation -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Pending Confirmation </span>
                <select class="digages-onboard-addacnt-popup-input" id="digages-woodp-setup-pendingpayments" name="pendingpayments">
                    <?php foreach ( $wc_statuses as $slug => $label ) : ?>
                        <option value="<?php echo esc_attr( $slug ); ?>" <?php selected($pending_payments, $slug); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
              </select> 
                <span class="digages-onboard-addacnt-popup-input-containtxt-woodp">Order statuses to count as <i><b>Pending</i></b></span>
            </div>
              

            <!-- Test Order Emails -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Test Order Emails </span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="digages-woodp-setup-testorderemails" name="testorderemails" value="<?php echo esc_attr($test_order_emails); ?>" />
                <span class="digages-onboard-addacnt-popup-input-containtxt-woodp">
                    Orders from these emails will be marked as <i><b>Test</i></b>. Use commas to separate emails.</span>
            </div>
            
            <!-- Test Orders Delay -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Test Orders Delay (Hours) </span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="digages-woodp-setup-testorderdelay" name="testorderdelay" value="<?php echo esc_attr($test_order_delay); ?>" />
                <span class="digages-onboard-addacnt-popup-input-containtxt-woodp">
                    How many hours before marking as <i><b>Test</i></b>. Leave blank to mark instantly </span>
            </div>

             

            <div class="digages-onboard-addacnt-popup-input-containpdm"></div>
            
        </div>


       
</form>  


        <div class="digages-onboard-addacnt-popup-footer">
                <div>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="digages-woodp-setup-save-form" >Save</button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close">Cancel</button>
                </div>
        </div>
    </div>
    
</div>