<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

 
 wp_enqueue_style('digages-admin-woodp-remove-onboarding', plugin_dir_url(__FILE__) . 'assets/css/removewordpress.css', array(), digages_woodp_asset_version(), 'all'); 
    
wp_enqueue_style('digages-admin-woodp-onboarding', plugin_dir_url(__FILE__) . 'assets/css/styles.css', array(), digages_woodp_asset_version(), 'all'); 
wp_enqueue_style('digages-admin-woodp-onboarding-form', plugin_dir_url(__FILE__) . 'assets/css/forms.css', array(), digages_woodp_asset_version(), 'all'); 
wp_enqueue_style('digages-admin-woodp-onboarding-table', plugin_dir_url(__FILE__) . 'assets/css/table.css', array(), digages_woodp_asset_version(), 'all'); 
wp_enqueue_style('digages-admin-woodp-onboarding-menu', plugin_dir_url(__FILE__) . 'assets/css/menu.css', array(), digages_woodp_asset_version(), 'all'); 
wp_enqueue_style('digages-admin-woodp-onboarding-popup', plugin_dir_url(__FILE__) . 'assets/css/popup.css', array(), digages_woodp_asset_version(), 'all'); 
wp_enqueue_style('bootstrap-font', plugin_dir_url(__FILE__) . '../assets/css/bootstrap-icons.min.css', array(), digages_woodp_asset_version(), 'all');
    

        wp_enqueue_script(
            'digages-bank-transfer-fixaccountselect',
            plugins_url('../assets/js/fixaccountselect.js', __FILE__), 
            array('jquery'), 
            digages_woodp_asset_version(), 
            true
        );
    

        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments-currency', plugin_dir_url(__FILE__) . '../assets/css/currency-css.css', array(), digages_woodp_asset_version(), 'all');  


        // Enqueue custom script for admin select form   

         wp_enqueue_script('jquery');

    // Enqueue jQuery UI CSS (optional, if needed for styling)
        wp_enqueue_style('digagespqselect-style', plugin_dir_url(__FILE__) . '../assets/css/digagespqselect.dev.css', array(), digages_woodp_asset_version(), 'all');
 
        wp_enqueue_style('digagesjquery-uijquery-ui', plugin_dir_url(__FILE__) . '../assets/css/jquery-ui.css', array(), digages_woodp_asset_version(), 'all');  

        wp_enqueue_style('digagesjquery-jquerysctipttop', plugin_dir_url(__FILE__) . '../assets/css/jquerysctipttop.css', array(), digages_woodp_asset_version(), 'all');  
 
        wp_enqueue_script('digages-woodp-jquery-min', plugin_dir_url(__FILE__) . '../assets/js/ajquery.min.js', array('jquery'), digages_woodp_asset_version(), true); 

        wp_enqueue_script('digages-woodp-jquery-ui-min', plugin_dir_url(__FILE__) . '../assets/js/ajquery-ui.min.js', array('jquery'), digages_woodp_asset_version(), true);

        wp_enqueue_script('digages-woodp-digagespqselect-dev', plugin_dir_url(__FILE__) . '../assets/js/digagespqselect.dev.js', array('jquery'), digages_woodp_asset_version(), true); 

        wp_enqueue_script('digages-woodp-select-single-correction', plugin_dir_url(__FILE__) . '../assets/js/select-single-correction.js', array('jquery'), digages_woodp_asset_version(), true); 
        
        wp_enqueue_script(
            'digages-woodp-selectd',
            plugin_dir_url(__FILE__) . '../assets/js/selectb.js',
            array('jquery'),
            digages_woodp_asset_version(),
            true
        );


        // bank enqueue

        
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     
        // Enqueue bank transfer JavaScript for the modal
        wp_enqueue_script('bank-transfer-edit', plugin_dir_url(__FILE__) . '../assets/js/bank/bank-transfer-edit.js', array('jquery'), digages_woodp_asset_version(), true);
        // phpcs:disable 
        $saved_bank_accounts = get_option('digages_direct_bank_accounts', array());
        $qrplaceholderimg = plugins_url('../assets/img/qrplaceholder.svg', __FILE__);  
        // phpcs:enable
        // Localize the script with data for AJAX and translation
        wp_localize_script('bank-transfer-edit', 'bank_transfer_object', array(
            'ajax_url' => admin_url('admin-ajax.php'), 
            'nonce' => wp_create_nonce('edit_bank_account_nonce'),
            'success_message' => __('Bank account updated successfully.', 'direct-payments-for-woocommerce'),
            'error_message' => __('An error occurred while updating the account.', 'direct-payments-for-woocommerce'), 
            'placeholder' => $qrplaceholderimg,
            'savedBankAccounts' => wp_json_encode($saved_bank_accounts) // Add saved bank accounts to the localized object
        ));
        
        wp_enqueue_script(
            'bank-transfer-save',
            plugin_dir_url(__FILE__) . '../assets/js/bank/bank-transfer-save.js', // Path to your JavaScript file.
            array('jquery'), // Dependencies.
            digages_woodp_asset_version(),
            true // Load in the footer.
        );
 
        wp_localize_script('bank-transfer-save', 'bankTransferData', array(
            'savedBankAccounts' => get_option('digages_direct_bank_accounts', array()),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('save_bank_transfer_settings'),
            'placeholder' => $qrplaceholderimg 
        ));


        // crypto enqueue

        

        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     
        // Enqueue crypto transfer JavaScript for the modal
        wp_enqueue_script('crypto-transfer-edit', plugin_dir_url(__FILE__) . '../assets/js/crypto/crypto-transfer-edit.js', array('jquery'), digages_woodp_asset_version(), true);
        // phpcs:disable 
        $saved_crypto_accounts = get_option('digages_direct_crypto_accounts', array());
        $qrplaceholderimg = plugins_url('../assets/img/qrplaceholder.svg', __FILE__);  
        // phpcs:enable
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


        // mobile enqueue

        
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     
        // Enqueue mobile transfer JavaScript for the modal
        wp_enqueue_script('mobile-transfer-edit', plugin_dir_url(__FILE__) . '../assets/js/mobilemon/mobile-transfer-edit.js', array('jquery'), digages_woodp_asset_version(), true);
        // phpcs:disable 
        $saved_mobile_accounts = get_option('digages_direct_mobile_accounts', array());
        $qrplaceholderimg = plugins_url('../assets/img/qrplaceholder.svg', __FILE__);  
        // phpcs:enable
        // Localize the script with data for AJAX and translation
        wp_localize_script('mobile-transfer-edit', 'mobile_transfer_object', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('edit_mobile_account_nonce'),
            'success_message' => __('Mobile account updated successfully.', 'direct-payments-for-woocommerce'),
            'error_message' => __('An error occurred while updating the account.', 'direct-payments-for-woocommerce'), 
            'placeholder' => $qrplaceholderimg,
            'savedMobileAccounts' => wp_json_encode($saved_mobile_accounts) // Add saved mobile accounts to the localized object
        ));
 
        // Enqueue the script for saving mobile transfer settings
        wp_enqueue_script(
            'mobile-transfer-save',
            plugin_dir_url(__FILE__) . '../assets/js/mobilemon/mobile-transfer-save.js', // Path to your JavaScript file
            array('jquery'), // Dependencies
            digages_woodp_asset_version(),
            true // Load in the footer
        );

        // Localize the save script with data for AJAX
        wp_localize_script('mobile-transfer-save', 'mobileTransferData', array(
            'savedMobileAccounts' => get_option('digages_direct_mobile_accounts', array()),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('save_mobile_transfer_settings'), 
            'placeholder' => $qrplaceholderimg 
        ));


        // p2p enqueue
        
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     
        // Enqueue p2p transfer JavaScript for the modal
        wp_enqueue_script('p2p-transfer-edit', plugin_dir_url(__FILE__) . '../assets/js/p2p/p2p-transfer-edit.js', array('jquery'), digages_woodp_asset_version(), true);
        // phpcs:disable 
        $saved_p2p_accounts = get_option('digages_direct_p2p_accounts', array());
        $qrplaceholderimg = plugins_url('../assets/img/qrplaceholder.svg', __FILE__);  
        // phpcs:enable
        // Localize the script with data for AJAX and translation
        wp_localize_script('p2p-transfer-edit', 'p2p_transfer_object', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('edit_p2p_account_nonce'),
            'success_message' => __('p2p account updated successfully.', 'direct-payments-for-woocommerce'),
            'error_message' => __('An error occurred while updating the account.', 'direct-payments-for-woocommerce'), 
            'placeholder' => $qrplaceholderimg,
            'savedp2pAccounts' => wp_json_encode($saved_p2p_accounts) // Add saved P2P accounts to the localized object
        ));
 
         
        wp_enqueue_script(
            'p2p-transfer-save',
            plugin_dir_url(__FILE__) . '../assets/js/p2p/p2p-transfer-save.js', // Path to your JavaScript file.
            array('jquery'), // Dependencies.
            digages_woodp_asset_version(),
            true // Load in the footer.
        );

        wp_localize_script('p2p-transfer-save', 'p2pTransferData', array(
            'savedp2pAccounts' => get_option('digages_direct_p2p_accounts', array()),
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('save_p2p_transfer_settings'),
            'placeholder' => $qrplaceholderimg 
        ));



wp_enqueue_style('digages-admin-woodp-onboarding-addaccount', plugin_dir_url(__FILE__) . 'assets/css/addaccount.css', array(), digages_woodp_asset_version(), 'all'); 
        
wp_enqueue_script(
    'digages-admin-script-onboaard-freeon',
    plugin_dir_url(__FILE__) . 'assets/js/freeon.js',
    array('jquery'), 
    digages_woodp_asset_version(), 
    true
);


    wp_enqueue_script(
        'digages-admin-script-onboaard-qrsele-freeon',
        plugin_dir_url(__FILE__) . 'assets/js/qrsele.js',
        array('jquery'), 
        digages_woodp_asset_version(), 
        true
    );

    

wp_enqueue_script(
    'digages-admin-script-onboaard',
    plugin_dir_url(__FILE__) . 'assets/js/allpages.js',
    array('jquery'), 
    digages_woodp_asset_version(__DIR__ . '/assets/js/allpages.js'), 
    true
);

wp_localize_script('digages-admin-script-onboaard', 'digages_admin_ajax', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('digages_nonce')
));




wp_enqueue_script(
        'digages-interest-settings-onboard',
        plugins_url('assets/js/digages-interest-settings.js', __FILE__), 
        array('jquery'), 
        digages_woodp_asset_version(), 
        true
    );

    wp_localize_script(
        'digages-interest-settings-onboards',
        'digages_ajax_onboard_int_sett',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('digages_interest_nonce')
        )
    );

    
wp_enqueue_script(
        'digages-data-usage-woodp-onboard',
        plugins_url('assets/js/digages-data-usage.js', __FILE__), 
        array('jquery'), 
        digages_woodp_asset_version(), 
        true
    );

    wp_localize_script(
        'digages-data-usage-woodp-onboard',
        'digages_ajax_onboard_data',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('digages_data_usage_nonce')
        )
    );

    
// Enqueue the script
    wp_enqueue_script(
        'digages-admin-script-onboaard-methods',
        plugins_url('assets/js/methods.js', __FILE__), 
        array('jquery'), 
        digages_woodp_asset_version(), 
        true
    );

    // Localize script to pass AJAX URL and nonce
    wp_localize_script(
        'digages-admin-script-onboaard-methods',
        'digages_ajax',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('digages_update_settings_nonce')
        )
    );




wp_enqueue_script(
    'digages-admin-script-onboaard-popadj',
    plugin_dir_url(__FILE__) . 'assets/js/popadj.js',
    array('jquery'), 
    digages_woodp_asset_version(), 
    true
);

wp_enqueue_script(
    'digages-admin-script-onboaard-popup',
    plugin_dir_url(__FILE__) . 'assets/js/popup.js',
    array('jquery'), 
    digages_woodp_asset_version(), 
    true
);

wp_enqueue_script(
    'digages-admin-script-onboaard-menu',
    plugin_dir_url(__FILE__) . 'assets/js/menu.js',
    array('jquery'), 
    digages_woodp_asset_version(), 
    true
);

wp_enqueue_script(
    'digages-admin-script-onboaard-addaccount',
    plugin_dir_url(__FILE__) . 'assets/js/addaccount.js',
    array('jquery'), 
    digages_woodp_asset_version(), 
    true
);


wp_enqueue_script(
    'digages-admin-script-onboaard-overlaywait',
    plugin_dir_url(__FILE__) . 'assets/js/overlaywait.js',
    array('jquery'), 
    digages_woodp_asset_version(), 
    true
);

wp_enqueue_script(
    'digages-admin-script-onboaard',
    plugin_dir_url(__FILE__) . 'assets/js/allpages.js',
    array('jquery'), 
    digages_woodp_asset_version(__DIR__ . '/assets/js/allpages.js'), 
    true
);

wp_localize_script('digages-admin-script-onboaard', 'digages_admin_ajax', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('digages_nonce')
));

// phpcs:disable 
$site_url = site_url(); 
// phpcs:enable
    // Pass the SVG path to JavaScript
    wp_localize_script('custom-digages-mobilemoney-modal', 'loadersvg', array(
        'svgPath' => plugins_url('../assets/img/poploader.svg', __FILE__),
        'siteUrl' => $site_url,
        'currency' => get_woocommerce_currency(),
        'nonce' => wp_create_nonce('digages_send_p2p_confirmation') // Pass the nonce to JavaScript
    ));


// Function to enqueue custom JavaScript for the admin
function digages_enqueue_woodp_onboarding_scripts() {
    // Get the current screen
    // $screen = get_current_screen();
    
    // // Array of allowed page parameters
    // $allowed_pages = array(
    //     'digages-woodp-onboarding'
    // );
    
    // // Check if we're on an admin page and on one of our specific pages
    // if (is_admin() && $screen && ( 
    //     (isset($_GET['page']) && in_array($_GET['page'], $allowed_pages))
    // )) {
        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-woodp_onboarding', plugin_dir_url(__FILE__) . 'assets/css/styles.css', array(), digages_woodp_asset_version(), 'all'); 
    // }
}

// Hook into the admin_enqueue_scripts action for admin scripts only
add_action('admin_enqueue_scripts', 'digages_enqueue_woodp_onboarding_scripts');

?>
