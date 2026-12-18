<?php  
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

// Function to enqueue custom JavaScript for the admin
function digages_enqueue_crypto_scripts() {
    // Check if the current admin page is 'direct-payments-cryptocurrency'
    if (isset($_GET['page']) && $_GET['page'] === 'direct-payments-cryptocurrency') {
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'digages_direct_payments_nonce')) {
            wp_die(esc_html__('Nonce verification failed', 'direct-payments-for-woocommerce'));
        }
     
        // Enqueue Notice Update
        wp_enqueue_style('digages-admin-woodp-cryptopop-popup', plugin_dir_url(__FILE__) . '../assets/css/cryptopop.css', array(), digages_woodp_asset_version(), 'all'); 
        wp_enqueue_script('digages-admin-woodp-cryptopop-popup-js', plugin_dir_url(__FILE__) . '../assets/js/cryptopop.js', array('jquery'), digages_woodp_asset_version(), true);
         
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     
        // Enqueue crypto transfer JavaScript for the modal
        wp_enqueue_script('crypto-transfer-edit', plugin_dir_url(__FILE__) . '../assets/js/crypto/crypto-transfer-edit.js', array('jquery'), digages_woodp_asset_version(), true);

        $saved_crypto_accounts = get_option('digages_direct_crypto_accounts', array());
        $qrplaceholderimg = plugins_url('../assets/img/qrplaceholder.svg', __FILE__);  

        // Localize the script with data for AJAX and translation
        wp_localize_script('crypto-transfer-edit', 'crypto_transfer_object', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('edit_crypto_account_nonce'),
            'success_message' => __('crypto account updated successfully.', 'direct-payments-for-woocommerce'),
            'error_message' => __('An error occurred while updating the account.', 'direct-payments-for-woocommerce'), 
            'placeholder' => $qrplaceholderimg,
            'savedcryptoAccounts' => wp_json_encode($saved_crypto_accounts) // Add saved crypto accounts to the localized object
        ));

        // Enqueue the script for saving crypto transfer settings
        wp_enqueue_script(
            'crypto-transfer-save',
            plugin_dir_url(__FILE__) . '../assets/js/crypto/crypto-transfer-save.js', // Path to your JavaScript file
            array('jquery'), // Dependencies
            digages_woodp_asset_version(),
            true // Load in the footer
        );

        // Localize the save script with data for AJAX
        wp_localize_script('crypto-transfer-save', 'cryptoTransferData', array(
            'savedcryptoAccounts' => get_option('digages_direct_crypto_accounts', array()),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('save_crypto_transfer_settings'),
            'placeholder' => $qrplaceholderimg

        ));


        wp_enqueue_script(
            'digages-bank-transfer-fixaccountselect',
            plugins_url('../assets/js/fixaccountselect.js', __FILE__), 
            array('jquery'), 
            digages_woodp_asset_version(), 
            true
        );
        
        wp_enqueue_script(
            'digages-crypto-transfer-checkbox',
            plugins_url('../assets/js/crypto/crypto-transfer-checkbox.js', __FILE__), 
            array('jquery'), 
            digages_woodp_asset_version(), 
            true
        );

        wp_localize_script(
            'digages-crypto-transfer-checkbox',
            'digages_ajax',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('digages_ajax_nonce')
            )
        );

        
        wp_enqueue_style('digages-admin-woodp-onboarding-popup', plugin_dir_url(__FILE__) . '../onboarding/assets/css/popup.css', array(), digages_woodp_asset_version(), 'all'); 

        wp_enqueue_style('digages-admin-woodp_onboarding', plugin_dir_url(__FILE__) . '../onboarding/assets/css/styles.css', array(), digages_woodp_asset_version(), 'all'); 
        wp_enqueue_script(
            'digages-admin-script-onboaard-popup',
            plugin_dir_url(__FILE__) . '../onboarding/assets/js/popup.js',
            array('jquery'), 
            digages_woodp_asset_version(), 
            true
        );
 
    wp_enqueue_script(
        'digages-admin-script-onboaard-qrsele-freeonw',
        plugin_dir_url(__FILE__) . '../onboarding/assets/js/qrsele.js',
        array('jquery'), 
        digages_woodp_asset_version(), 
        true
    );


    }
}

// Hook into the admin_enqueue_scripts action for admin scripts
add_action('admin_enqueue_scripts', 'digages_enqueue_crypto_scripts');
?>
