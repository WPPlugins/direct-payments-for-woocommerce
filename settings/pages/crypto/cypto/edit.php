<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } 
// phpcs:disable 
$qrplaceholderimg = plugins_url('../../../../assets/img/qrplaceholder.svg', __FILE__);  
$uplimg = plugins_url('../../../../assets/img/upl.svg', __FILE__);  
$canlimg = plugins_url('../../../../assets/img/cancelx.svg', __FILE__);  
$delimg = plugins_url('../../../../assets/img/deletex.svg', __FILE__);
// phpcs:enable
?>
<div class="digages-onboard-addacnt-popup-container-adjust">

<div class="digages-onboard-addacnt-popup-overlay" data-target="editcrypto"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="editcrypto">
        <div class="digages-onboard-addacnt-popup-header">
                <div class="digages-onboard-addacnt-popup-headtxt"><?php esc_html_e( 'Edit Account', 'direct-payments-for-woocommerce' ); ?></div>
                <div>
                    <span class="digages-onboard-addacnt-popup-required">
                        <span class="digages-onboard-addacnt-popup-required-red">*</span> <?php esc_html_e( 'are required', 'direct-payments-for-woocommerce' ); ?>

                    </span>
                    <span class="digages-onboard-addacnt-popup-close">&times;</span>
                </div>
        </div>
        

        <div class="digages-onboard-addacnt-popup-tab">
            <div class="digages-onboard-addacnt-popup-tab-click digages-onboard-addacnt-popup-tab-active pop-tab-accntdetails"><?php esc_html_e( 'Account Details', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></div>
            <div class="digages-onboard-addacnt-popup-tab-click pop-tab-qrcode"><i class="bi bi-qr-code"></i> <?php esc_html_e( 'QR Code', 'direct-payments-for-woocommerce' ); ?></div>
        </div>

        <div class="digages-onboard-addacnt-popup-content pop-tab-accntdetails-show">
            
            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Cryptocurrency', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>                              
                        <?php        
                        // phpcs:disable                 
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
                    // phpcs:enable
                    ?>
                <?php
                    ?>   
                <span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'Your cryptocurrency e.g. BTC, USDT, ETH', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Network', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_namec" name="account_name" />
                <span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'Network associated with your wallet address', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Wallet Address', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_phone_numberc" name="phone_number" />
            </div>

            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Countries', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                      <?php
                      // phpcs:disable 
                      ?>
                        <select id="edit_crypto_country" name="crypto_country[]" multiple="multiple" class="digages_general_form_selects"> 
                        <option value="all"><?php esc_html_e( 'All countries', 'direct-payments-for-woocommerce' ); ?></option>
                        <?php foreach ($countries as $code => $name) : ?>
                            <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option>
                        <?php endforeach; ?> 
                    </select> 
                    <?php
                    // phpcs:disable 
                    ?>
                <span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'Select countries where this account is available', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            
            <div class="digages-onboard-addacnt-popup-input-containpdm"></div>
            
        </div>
        
        <!-- QR Code Tab Content -->
        <div class="digages-onboard-addacnt-popup-content pop-tab-qrcode-show" style="display: none;">
            <div class="digages-onboard-addacnt-popup-input-containtxt1"> 
                <?php esc_html_e( 'Upload a clear QR code (640 × 640px recommended)', 'direct-payments-for-woocommerce' ); ?>

            </div>  

            <div class="digages-onboard-addacnt-popup-input-contain">
 
                    <div class="digages-onboard-addacnt-popup-qr-contain"> 
                        <div id="edit-crypto-file-upload-container">                    <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> <img src="<?php echo wp_kses_post($qrplaceholderimg); ?>" />                    <?php
                    // phpcs:enable
                    ?> </div>  
                
                        <div class="digages-onboard-qr-form-container" onclick="edittriggerFileInputdigagesqrcode_imagecrypto()">
                            <div class="digages-onboard-qr-form-container-item1">
                                <div>                    <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> <img src="<?php echo wp_kses_post($uplimg); ?>" />                    <?php
                    // phpcs:enable
                    ?> </div>
                                <div class="digages-onboard-qr-form-container-item1-txt"><?php esc_html_e( 'Choose file', 'direct-payments-for-woocommerce' ); ?></div>
                            </div>
                            
                            <div class="digages-onboard-qr-form-container-item2">
                                <div><?php esc_html_e( 'Min:', 'direct-payments-for-woocommerce' ); ?></div>
                                <div><?php esc_html_e( '240 × 240px', 'direct-payments-for-woocommerce' ); ?></div>
                            </div> 
                            
                            <input type="file" id="crypto_edit_qrcode"  name="crypto_qrcode" class="digages-onboard-qr-form-container-file" onchange="edithandleFileChangedigagesqrcode_imagecrypto(event)" accept="image/*" />
                        </div>
                    </div> 
            </div>

 
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Display Option', 'direct-payments-for-woocommerce' ); ?></span>
                <select id="crypto_edit_display" name="crypto_display"  class="digages_general_form_selectqr">
                    <option value="default"><?php esc_html_e( 'Default (Click to view)', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="qrcodefirst"><?php esc_html_e( 'Display QR Code First', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="onlyqrcode"><?php esc_html_e( 'Display QR Code Only', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="hideqrcode"><?php esc_html_e( 'Hide QR Code', 'direct-payments-for-woocommerce' ); ?></option> 
                </select>  
            </div>

            
            <!-- QR Code url -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'QR Code URL', 'direct-payments-for-woocommerce' ); ?></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_crypto_qrcodeurl" name="edit_crypto_qrcodeurl" />
            </div>

               
        </div>

        <div class="digages-onboard-addacnt-popup-footer">
                <div>
                <?php wp_nonce_field('save_crypto_transfer_settings', 'crypto_transfer_nonce'); ?>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="edit_crypto_account_button"><?php esc_html_e( 'Update', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close"><?php esc_html_e( 'Cancel', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
        </div>
    </div>
    
</div>