<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

// Function to enqueue custom JavaScript for the admin
function digages_enqueue_bank_scripts() {
    // Check if the current admin page is 'direct-payments-bank-transfer' 
            if ( isset( $_GET['page'] ) && $_GET['page'] === 'direct-payments-bank-transfer') {
             
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'digages_direct_payments_nonce')) {
            wp_die(esc_html__('Nonce verification failed', 'direct-payments-for-woocommerce'));
        }

        // Enqueue Notice Update
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), '2.2.4', true);
     
        // Enqueue bank transfer JavaScript for the modal
        wp_enqueue_script('bank-transfer-edit', plugin_dir_url(__FILE__) . '../assets/js/bank/bank-transfer-edit.js', array('jquery'), '2.2.4', true);

        $saved_bank_accounts = get_option('digages_direct_bank_accounts', array());
        // Localize the script with data for AJAX and translation
        wp_localize_script('bank-transfer-edit', 'bank_transfer_object', array(
            'ajax_url' => admin_url('admin-ajax.php'), 
            'nonce' => wp_create_nonce('edit_bank_account_nonce'),
            'success_message' => __('Bank account updated successfully.', 'direct-payments-for-woocommerce'),
            'error_message' => __('An error occurred while updating the account.', 'direct-payments-for-woocommerce'),
            'savedBankAccounts' => wp_json_encode($saved_bank_accounts) // Add saved bank accounts to the localized object
        ));
        
        wp_enqueue_script(
            'bank-transfer-save',
            plugin_dir_url(__FILE__) . '../assets/js/bank/bank-transfer-save.js', // Path to your JavaScript file.
            array('jquery'), // Dependencies.
            '2.2.4',
            true // Load in the footer.
        );
 
        wp_localize_script('bank-transfer-save', 'bankTransferData', array(
            'savedBankAccounts' => get_option('digages_direct_bank_accounts', array()),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('save_bank_transfer_settings')
        ));


        wp_enqueue_script(
            'digages-bank-transfer-fixaccountselect',
            plugins_url('../assets/js/fixaccountselect.js', __FILE__), 
            array('jquery'), 
            '2.2.4', 
            true
        );
        
        wp_enqueue_script(
            'digages-bank-transfer-checkbox',
            plugins_url('../assets/js/bank/bank-transfer-checkbox.js', __FILE__), 
            array('jquery'), 
            '2.2.4', 
            true
        );

        wp_localize_script(
            'digages-bank-transfer-checkbox',
            'digages_ajax',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('digages_ajax_nonce')
            )
        );
        
        wp_enqueue_style('digages-admin-woodp-onboarding-popup', plugin_dir_url(__FILE__) . '../onboarding/assets/css/popup.css', array(), '2.2.4', 'all'); 

        wp_enqueue_style('digages-admin-woodp_onboarding', plugin_dir_url(__FILE__) . '../onboarding/assets/css/styles.css', array(), '2.2.4', 'all'); 
        wp_enqueue_script(
            'digages-admin-script-onboaard-popup',
            plugin_dir_url(__FILE__) . '../onboarding/assets/js/popup.js',
            array('jquery'), 
            '2.2.4', 
            true
        );

    }
}

//}

// Hook into the admin_enqueue_scripts action for admin scripts
add_action('admin_enqueue_scripts', 'digages_enqueue_bank_scripts');
?>
