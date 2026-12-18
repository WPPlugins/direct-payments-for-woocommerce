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

<div class="digages-onboard-addacnt-popup-overlay" data-target="editpeer"></div>
    
    <div class="digages-onboard-addacnt-popup-container" id="editpeer">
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
                <select id="edit_p2p_currency" name="p2p_currency" class="digages_general_form_selects">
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
 
            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'P2P Platform', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_p2p_name" name="p2p_name" />
                <span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'P2P platform e.g. Venmo, Zelle, PayPal e.t.c', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Account Name', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_namep" name="account_name" />
                <span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'The name associated with the P2P account', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            <!-- platform name -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2">ID <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_account_id" name="account_id" />
                <span class="digages-onboard-addacnt-popup-input-containtxt"><?php esc_html_e( 'Email, username, or phone number', 'direct-payments-for-woocommerce' ); ?></span>
            </div>

            <!-- address -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'ID Type', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                <select class="digages-onboard-addacnt-popup-input" id="edit_account_type" name="account_type">
                    <option><?php esc_html_e( 'Select', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="Username"><?php esc_html_e( 'Username', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="Email address"><?php esc_html_e( 'Email address', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="Phone number"><?php esc_html_e( 'Phone number', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="Tag"><?php esc_html_e( 'Tag', 'direct-payments-for-woocommerce' ); ?></option>
                </select>
            </div>

            <!-- currency -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Countries', 'direct-payments-for-woocommerce' ); ?> <span class="digages-onboard-addacnt-popup-required-red">*</span></span>
                    <?php
                    // phpcs:disable 
                    ?>
                        <select id="edit_p2p_country" name="p2p_country[]" multiple="multiple" class="digages_general_form_selects">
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
                        <div id="edit-p2p-file-upload-container">
                                                <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                    <img src="<?php echo wp_kses_post($qrplaceholderimg); ?>" />
                                    <?php
                    // phpcs:enable 
                    ?> 
                    </div>  
                
                        <div class="digages-onboard-qr-form-container" onclick="edittriggerFileInputdigagesqrcode_imagep2p()">
                            <div class="digages-onboard-qr-form-container-item1">
                                <div>
                                                        <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                    <img src="<?php echo wp_kses_post($uplimg); ?>" />
                                    <?php
                    // phpcs:enable 
                    ?> 
                    </div>
                                <div class="digages-onboard-qr-form-container-item1-txt"><?php esc_html_e( 'Choose file', 'direct-payments-for-woocommerce' ); ?></div>
                            </div>
                            
                            <div class="digages-onboard-qr-form-container-item2">
                                <div><?php esc_html_e( 'Min:', 'direct-payments-for-woocommerce' ); ?></div>
                                <div><?php esc_html_e( '240 × 240px', 'direct-payments-for-woocommerce' ); ?></div>
                            </div> 
                            
                            <input type="file" id="p2p_edit_qrcode"  name="p2p_qrcode" class="digages-onboard-qr-form-container-file" onchange="edithandleFileChangedigagesqrcode_imagep2p(event)" accept="image/*" />
                        </div>
                    </div> 
            </div>

 
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'Display Option', 'direct-payments-for-woocommerce' ); ?></span>
                <select id="p2p_edit_display" name="p2p_display" class="digages_general_form_selectqr">
                    <option value="default"><?php esc_html_e( 'Default (Click to view)', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="qrcodefirst"><?php esc_html_e( 'Display QR Code First', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="onlyqrcode"><?php esc_html_e( 'Display QR Code Only', 'direct-payments-for-woocommerce' ); ?></option>
                    <option value="hideqrcode"><?php esc_html_e( 'Hide QR Code', 'direct-payments-for-woocommerce' ); ?></option> 
                </select>  
            </div>

            
            <!-- QR Code url -->
            <div class="digages-onboard-addacnt-popup-input-contain">
                <span class="digages-onboard-addacnt-popup-input-containtxt2"><?php esc_html_e( 'QR Code URL', 'direct-payments-for-woocommerce' ); ?></span>
                <input type="text" class="digages-onboard-addacnt-popup-input" id="edit_p2p_qrcodeurl" name="edit_p2p_qrcodeurl" />
            </div>

            
        </div>

        <div class="digages-onboard-addacnt-popup-footer">
                <div>
                <?php wp_nonce_field('save_p2p_transfer_settings', 'p2p_transfer_nonce'); ?>
                    <button type="button" class="digages-onboard-addacnt-popup-save" id="edit_p2p_account_button"><?php esc_html_e( 'Save', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
                <div class="">
                    <button type="button" class="digages-onboard-addacnt-popup-cancel digages-onboard-addacnt-popup-close"><?php esc_html_e( 'Cancel', 'direct-payments-for-woocommerce' ); ?></button>
                </div>
        </div>
    </div>
    
</div>