<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } 
?>
<div class="digages-onboard-addacnt-popup-container-adjust">

<div class="digages-onboard-addacnt-popup-overlay" data-target="editpeer"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="editpeer">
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
                <select id="edit_p2p_currency" name="p2p_currency" class="digages_general_form_selects">
                    <?php foreach ($currencies as $currency): ?>
                        <option value="<?php echo esc_attr($currency); ?>">
                            <?php echo esc_html($all_currencies[$currency] . ' (' . $currency . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
 
            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">P2P Platform <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_p2p_name" name="p2p_name" />
                <span class="digages-onboard-addacnt-popup-input-containtxt">P2P platform e.g. Venmo, Zelle, PayPal e.t.c</span>
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Account Name <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_namep" name="account_name" />
                <span class="digages-onboard-addacnt-popup-input-containtxt">The name associated with the P2P account</span>
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">ID <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_id" name="account_id" />
                <span class="digages-onboard-addacnt-popup-input-containtxt">Email, username, or phone number</span>
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">ID Type <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <select class="digages-onboard-addacnt-popup-input" id="edit_account_type" name="account_type">
                    <option>Select</option>
                    <option value="Username">Username</option>
                    <option value="Email address">Email address</option>
                    <option value="Phone number">Phone number</option>
                    <option value="Tag">Tag</option>
                </select>
            </div>

            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Countries <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                    
                        <select id="edit_p2p_country" name="p2p_country[]" multiple="multiple" class="digages_general_form_selects">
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
                <?php wp_nonce_field('save_p2p_transfer_settings', 'p2p_transfer_nonce'); ?>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="edit_p2p_account_button">Save</button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close">Cancel</button>
                </div>
        </div>
    </div>
    
</div>