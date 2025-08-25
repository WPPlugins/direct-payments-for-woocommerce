<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } 
?>
<div class="digages-onboard-addacnt-popup-container-adjust">

<div class="digages-onboard-addacnt-popup-overlay" data-target="editcrypto"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="editcrypto">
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
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Cryptocurrency <span class="digages-onboard-addacnt-popup-required-red">*</span></span>                              
                        <?php                        
                    // Get all crypto accounts
                    $all_crypto_accounts = get_option('digages_direct_crypto_accounts', []);
                    // Get all cryptocurrencies
                    $cryptos = digages_get_all_cryptocurrencies();
                    // Get selected crypto from the account data
                    $selected_crypto = !empty($crypto_account['crypto_name']) ? $crypto_account['crypto_name'] : '';

                    if ($convertoptiondb =='yes' ) { 
                    ?>
                    <select id="edit_crypto_name" name="crypto_name" class="digages_general_form_selects">
                        <?php if (!is_wp_error($cryptos)) : ?>
                            <?php foreach ($cryptos as $crypto) : ?>
                                <option value="<?php echo esc_attr($crypto->id); ?>" 
                        data-symbol="<?php echo esc_attr($crypto->symbol); ?>" <?php echo ($selected_crypto === $crypto->id) ? 'selected' : ''; ?> >
                                    <?php echo esc_html($crypto->name . ' (' . $crypto->symbol . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <?php
                    } 
                    else { 
                        ?>
                    <input type="text" id="edit_crypto_name" name="crypto_name" class="digages-onboard-addacnt-popup-input" value="<?php echo esc_attr($crypto->name); ?>" /> 
                    <?php 
                    }
                    ?>
                <?php
                    ?>   
                <span class="digages-onboard-addacnt-popup-input-containtxt">Your cryptocurrency e.g. BTC, USDT, ETH</span>
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Network <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_namec" name="account_name" />
                <span class="digages-onboard-addacnt-popup-input-containtxt">Network associated with your wallet address</span>
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Wallet Address <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_phone_numberc" name="phone_number" />
            </div>

            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">Countries <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                      
                        <select id="edit_crypto_country" name="crypto_country[]" multiple="multiple" class="digages_general_form_selects"> 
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
                <?php wp_nonce_field('save_crypto_transfer_settings', 'crypto_transfer_nonce'); ?>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="edit_crypto_account_button">Update</button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close">Cancel</button>
                </div>
        </div>
    </div>
    
</div>