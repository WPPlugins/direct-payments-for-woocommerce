<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

                        // Get all bank accounts
                        $all_accounts = get_option('digages_direct_bank_accounts', []);  
?>
<div class="digages-onboard-addacnt-popup-container-adjust">

<div class="digages-onboard-addacnt-popup-overlay" data-target="editbanktransfer"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="editbanktransfer">
        <div class="digages-onboard-addacnt-popup-header">
                <div class="digages-onboard-addacnt-popup-headtxt">Edit Account</div>
                <div>
                    <span class="digages-onboard-addacnt-popup-required">
                        <span class="digages-onboard-addacnt-popup-required-red">*</span> are required
                    </span>
                    <span class="digages-onboard-addacnt-popup-close">&times;</span>
                </div>
        </div>
        <div class="digages-onboard-addacnt-popup-content">

            <!-- currency -->
          <div class="digages-onboard-addacnt-popup-input-contain">
    <span class="digages-onboard-addacnt-popup-input-containtxt2">Currency <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
    <select id="edit_bank_currency" name="bank_currency" class="digages_general_form_selects">
        <?php foreach ($currencies as $currency): ?>
            <option value="<?php echo esc_attr($currency); ?>">
                <?php echo esc_html($all_currencies[$currency] . ' (' . $currency . ')'); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

 
            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Bank Name <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_bank_name" name="bank_name" />
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Account Name <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_name" name="account_name" />
            </div>
            
            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Account Number <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_number" name="account_number" />
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Sort Code</span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_sort_code" name="sort_code" />
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">IBAN</span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_iban" name="iban" />
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">BIC / Swift</span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_bic_swift" name="bic_swift" />
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Routing Number</span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_routing_number" name="edit_routing_number" />
            </div>

            <!-- currency -->
           <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Countries <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <select id="edit_bank_country" name="bank_country[]" multiple="multiple" class="digages_general_form_selects">
                    <option value="all">All countries</option>
                    <?php foreach ($countries as $code => $name) : ?>
                        <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="digages-onboard-addacnt-popup-input-containtxt">Select countries where this account is available</span>
            </div>
             
            

            <div class="digages-onboard-addacnt-popup-input-containpdm"></div>
            
        </div>
        <div class="digages-onboard-addacnt-popup-footer">
                <div> 
        <?php wp_nonce_field('save_bank_transfer_settings', 'bank_transfer_nonce'); ?>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="edit_bank_account_button">Update</button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close">Cancel</button>
                </div>
        </div>
    </div>
    

</div>