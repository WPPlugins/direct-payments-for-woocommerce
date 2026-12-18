<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
$qrplaceholderimg = plugins_url('../../../../assets/img/qrplaceholder.svg', __FILE__);  
$uplimg = plugins_url('../../../../assets/img/upl.svg', __FILE__);  
$canlimg = plugins_url('../../../../assets/img/cancelx.svg', __FILE__);  
$delimg = plugins_url('../../../../assets/img/deletex.svg', __FILE__);  
                        // Get all bank accounts
                        $all_accounts = get_option('digages_direct_bank_accounts', []);  
// phpcs:enable
?>
<div class="digages-onboard-addacnt-popup-container-adjust">

<div class="digages-onboard-addacnt-popup-overlay" data-target="editbanktransfer"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="editbanktransfer">
        <div class="digages-onboard-addacnt-popup-header">
                <div class="digages-onboard-addacnt-popup-headtxt"><?php esc_html_e( 'Edit Account', 'direct-payments-for-woocommerce' ); ?></div>
                <div>
                    <span class="digages-onboard-addacnt-popup-required">
                        <span class="digages-onboard-addacnt-popup-required-red">*</span> <?php esc_html_e( 'are required', 'direct-payments-for-woocommerce' ); ?>

                    </span>
                    <span class="digages-onboard-addacnt-popup-close">&times;</span>
                </div>
        </div>

        <!-- Add Tab Navigation -->
        <div class="digages-onboard-addacnt-popup-tab">
            <div class="digages-onboard-addacnt-popup-tab-click digages-onboard-addacnt-popup-tab-active pop-tab-accntdetails"><?php esc_html_e( 'Account Details', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></div>
            <div class="digages-onboard-addacnt-popup-tab-click pop-tab-qrcode"><i class="bi bi-qr-code"></i> <?php esc_html_e( 'QR Code', 'direct-payments-for-woocommerce' ); ?></div>
        </div>

        <!-- Account Details Tab Content -->
        <div class="digages-onboard-addacnt-popup-content pop-tab-accntdetails-show">

            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Currency', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <?php
                // phpcs:disable 
                ?>
                <select id="edit_bank_currency" name="bank_currency" class="digages_general_form_selects">
                    <?php foreach ($currencies as $currency): ?>
                        <option value="<?php echo esc_attr($currency); ?>">
                            <?php echo esc_html($all_currencies[$currency] . ' (' . $currency . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php
                // phpcs:enable
                ?>
            </div>

            <!-- Bank Name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Bank Name', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_bank_name" name="bank_name" />
            </div>

            <!-- Account Name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Account Name', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_name" name="account_name" />
            </div>
            
            <!-- Account Number -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Account Number', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_number" name="account_number" />
            </div>

            <!-- Sort Code -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Sort Code', 'direct-payments-for-woocommerce' ); ?></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_sort_code" name="sort_code" />
            </div>

            <!-- IBAN -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">IBAN</span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_iban" name="iban" />
            </div>

            <!-- BIC/Swift -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'BIC / Swift', 'direct-payments-for-woocommerce' ); ?></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_bic_swift" name="bic_swift" />
            </div>

            <!-- Routing Number -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Routing Number', 'direct-payments-for-woocommerce' ); ?></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_routing_number" name="routing_number" />
            </div>

            <!-- Countries -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Countries', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <?php
                // phpcs:disable 
                ?>
                <select id="edit_bank_country" name="bank_country[]" multiple="multiple" class="digages_general_form_selects">
                    <option value="all"><?php esc_html_e( 'All countries', 'direct-payments-for-woocommerce' ); ?></option>
                    <?php foreach ($countries as $code => $name) : ?>
                        <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php
                // phpcs:enable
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
                        <div id="edit-file-upload-container">                    <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> <img src="<?php echo wp_kses_post($qrplaceholderimg); ?>" />                    <?php
                    // phpcs:enable
                    ?> </div>  
                
                        <div class="digages-onboard-qr-form-container" onclick="edittriggerFileInputdigagesqrcode_image()">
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
                            
                            <input type="file" id="edit_qrcode"  name="qrcode" class="digages-onboard-qr-form-container-file" onchange="edithandleFileChangedigagesqrcode_image(event)" accept="image/*" />
                        </div>
                    </div> 
            </div>

 
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Display Option', 'direct-payments-for-woocommerce' ); ?></span>
                <select id="edit_display" name="display"  class="digages_general_form_selectqr">
                    <option value="default"><?php esc_html_e( 'Default (Click to view)', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="qrcodefirst"><?php esc_html_e( 'Display QR Code First', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="onlyqrcode"><?php esc_html_e( 'Display QR Code Only', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="hideqrcode"><?php esc_html_e( 'Hide QR Code', 'direct-payments-for-woocommerce' ); ?></option> 
                </select>  
            </div>

            
            <!-- QR Code url -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'QR Code URL', 'direct-payments-for-woocommerce' ); ?></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_bank_qrcodeurl" name="edit_bank_qrcodeurl" />
            </div>


        </div>

        <div class="digages-onboard-addacnt-popup-footer">
                <div> 
        <?php wp_nonce_field('save_bank_transfer_settings', 'bank_transfer_nonce'); ?>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="edit_bank_account_button"><?php esc_html_e( 'Update', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close"><?php esc_html_e( 'Cancel', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
        </div>
    </div>
</div>