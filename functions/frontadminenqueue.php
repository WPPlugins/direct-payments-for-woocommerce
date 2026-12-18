<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 


// Function to enqueue custom JavaScript for the admin
function digages_enqueue_frontadmin_scripts() { 
    // Only enqueue on WooCommerce checkout page or digages-logs page
    if (is_checkout() || is_page('digages-logs')) {
        //Bootstrap js
        
        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments', plugin_dir_url(__FILE__) . '../assets/css/digages-direct-payments.css', array(), digages_woodp_asset_version( dirname(__DIR__) . '/assets/css/digages-direct-payments.css' ), 'all');
        wp_enqueue_style('bootstrap-css', plugin_dir_url(__FILE__) . '../assets/css/bootstrap.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_style('bootstrap-font', plugin_dir_url(__FILE__) . '../assets/css/bootstrap-icons.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('bootstrap-js', plugin_dir_url(__FILE__) . '../assets/js/bootstrap.bundle.min.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('icomoon-css', plugin_dir_url(__FILE__) . '../assets/css/icomoon.css', array(), digages_woodp_asset_version(), 'all');
        
        // Enqueue popup CSS and JS
        wp_enqueue_style('digages-new-popup-css', plugin_dir_url(__FILE__) . '../assets/css/popup.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('digages-new-popup-js', plugin_dir_url(__FILE__) . '../assets/js/popup.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_script('digages-new-getamount-js', plugin_dir_url(__FILE__) . '../assets/js/get-amount.js', array('jquery'), digages_woodp_asset_version(), true); 
        
        wp_enqueue_script('digages-cryptocopy-js', plugin_dir_url(__FILE__) . '../assets/js/cryptocopy.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_script('digages-auto-adjust-popup-js', plugin_dir_url(__FILE__) . '../assets/js/adjustpopup.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('digages-new-grid-css', plugin_dir_url(__FILE__) . '../assets/css/grid.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('digages-mobile-option-change', plugin_dir_url(__FILE__) . '../assets/js/mobile-option-change.js', array('jquery'), digages_woodp_asset_version(), true);
    }
}

// Hook into the wp_enqueue_scripts action for frontend scripts
add_action('wp_enqueue_scripts', 'digages_enqueue_frontadmin_scripts'); // Frontend 

// Function to enqueue custom JavaScript for the admin
function digages_enqueue_frontadminw_scripts() {
    // Get the current screen
    $screen = get_current_screen();
    
    // Array of allowed page parameters
    $allowed_pages = array(
        'direct-payments-p2p',
        'direct-payments-bank-transfer',
        'direct-payments-mobile-money',
        'direct-payments-cryptocurrency',
        'direct-payments-about',
        'direct-payments-messages',
        'direct-payments-customize',
        'digages-direct-payments',
        'direct-payments-currencies', 
        'direct-payments-workflow',
        'direct-payments-refunds',
		'direct-payments-payment-methods',
    );
    
    // Check if we're on an admin page and on one of our specific pages

    if (is_admin() && $screen && (
        in_array($screen->base, array('toplevel_page_digages-direct-payments')) || 
    
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        (isset($_GET['page']) && in_array($_GET['page'], $allowed_pages)) 
    ))
        {
        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments', plugin_dir_url(__FILE__) . '../assets/css/digages-direct-payments.css', array(), digages_woodp_asset_version( dirname(__DIR__) . '/assets/css/digages-direct-payments.css' ), 'all');
        // Keep the Direct Invoices-derived Help Center design isolated to About.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['page'] ) && 'direct-payments-about' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
            wp_enqueue_style( 'digages-direct-payments-about', plugin_dir_url( __FILE__ ) . '../assets/css/about.css', array( 'bootstrap-css' ), digages_woodp_asset_version( dirname(__DIR__) . '/assets/css/about.css' ), 'all' );
            wp_enqueue_style( 'digages-direct-payments-phosphor-regular', plugin_dir_url( __FILE__ ) . '../assets/css/phosphoricons/regular/style.css', array(), digages_woodp_asset_version(), 'all' );
            wp_enqueue_style( 'digages-direct-payments-phosphor-fill', plugin_dir_url( __FILE__ ) . '../assets/css/phosphoricons/fill/style.css', array(), digages_woodp_asset_version(), 'all' );
        }
        wp_enqueue_style('bootstrap-css', plugin_dir_url(__FILE__) . '../assets/css/bootstrap.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_style('bootstrap-font', plugin_dir_url(__FILE__) . '../assets/css/bootstrap-icons.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('bootstrap-js', plugin_dir_url(__FILE__) . '../assets/js/bootstrap.bundle.min.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('icomoon-css', plugin_dir_url(__FILE__) . '../assets/css/icomoon.css', array(), digages_woodp_asset_version(), 'all');
        
        // Enqueue popup CSS and JS
        wp_enqueue_style('digages-new-popup-css', plugin_dir_url(__FILE__) . '../assets/css/popup.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('digages-new-popup-js', plugin_dir_url(__FILE__) . '../assets/js/popup.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('digages-new-grid-css', plugin_dir_url(__FILE__) . '../assets/css/grid.css', array(), digages_woodp_asset_version(), 'all');

     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 


        wp_enqueue_script('digages-woodp-script', plugin_dir_url(__FILE__) . '../assets/js/plugin-install.js', array('jquery'), digages_woodp_asset_version(), true);
    
        wp_enqueue_script('digages-auto-all-select-js', plugin_dir_url(__FILE__) . '../assets/js/allselect.js', array('jquery'), digages_woodp_asset_version(), true);
        
        // Localize script for AJAX
        wp_localize_script('digages-woodp-script', 'woodpAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('woodp_nonce')
        ));

        // Receipt preference uses the existing popup design and a one-click WordPress.org installer.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reading the current admin page slug.
        if ( isset( $_GET['page'] ) && 'direct-payments-workflow' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
            wp_enqueue_script(
                'digages-direct-payment-preferences',
                plugin_dir_url(__FILE__) . '../assets/js/preferences.js',
                array('jquery'),
                digages_woodp_asset_version( dirname(__DIR__) . '/assets/js/preferences.js' ),
                true
            );
            wp_localize_script(
                'digages-direct-payment-preferences',
                'digagesDirectPaymentPreferences',
                array(
                    'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
                    'nonce'             => wp_create_nonce( 'woodp_nonce' ),
                    'invoicesAvailable' => function_exists( 'digages_direct_invoices_is_available' ) && digages_direct_invoices_is_available(),
                    'installingText'    => __( 'Installing Direct Invoices…', 'direct-payments-for-woocommerce' ),
                    'successText'       => __( 'Direct Invoices is ready.', 'direct-payments-for-woocommerce' ),
                    'errorText'         => __( 'Direct Invoices could not be installed. Please try again.', 'direct-payments-for-woocommerce' ),
                )
            );
        }

        
        wp_enqueue_script('digages-woodp-script-admincurrencies', plugin_dir_url(__FILE__) . '../assets/js/admincurrencies.js', array('jquery'), digages_woodp_asset_version(), true);
    
        $default_currency = get_woocommerce_currency();
        // Localize script for AJAX
        wp_localize_script('digages-woodp-script-admincurrencies', 'woodpadmincurrenciesAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('currency_nonce'),
            'currency' => $default_currency
        ));


     $digages_check_proof_file = dirname( __DIR__ ) . '/assets/js/check_proof.js';
     wp_enqueue_script('digages-woodp-script_check_proof', plugin_dir_url(__FILE__) . '../assets/js/check_proof.js', array('jquery'), digages_woodp_asset_version( $digages_check_proof_file ), true);
    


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
            plugin_dir_url(__FILE__) . '../assets/js/selectd.js',
            array('jquery'),
            digages_woodp_asset_version( dirname(__DIR__) . '/assets/js/selectd.js' ),
            true
        );
        wp_localize_script(
            'digages-woodp-selectd',
            'digagesActivePaymentMethods',
            array(
                'limit' => ( defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO ) ? 0 : 1,
            )
        );


        // 
            
    wp_enqueue_script('digages-woodp-payment-report', plugins_url('../assets/js/payment-report.js', __FILE__), ['jquery'], digages_woodp_asset_version(), true);
    wp_localize_script('digages-woodp-payment-report', 'digagesDirectPayment', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('payment_records')
    ]);   


    
		$digages_onboarding_popup_css = dirname( __DIR__ ) . '/onboarding/assets/css/popup.css';
        wp_enqueue_style('digages-admin-woodp-onboarding-popup', plugin_dir_url(__FILE__) . '../onboarding/assets/css/popup.css', array(), digages_woodp_asset_version( $digages_onboarding_popup_css ), 'all'); 

        wp_enqueue_style('digages-admin-woodp_onboarding', plugin_dir_url(__FILE__) . '../onboarding/assets/css/styles.css', array(), digages_woodp_asset_version(), 'all'); 
        wp_enqueue_script(
            'digages-admin-script-onboaard-popup',
            plugin_dir_url(__FILE__) . '../onboarding/assets/js/popup.js',
            array('jquery'), 
            digages_woodp_asset_version(), 
            true
        );
 
        
    // Enqueue your JavaScript file
    wp_enqueue_script(
        'digages-woodp-setup-js',
        plugin_dir_url(__FILE__) . '../assets/js/dashboard-setup.js', // Adjust path as needed
        array('jquery'),
        digages_woodp_asset_version(),
        true
    );
    
    // Localize script with AJAX URL and nonce
    wp_localize_script('digages-woodp-setup-js', 'digages_woodp_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('digages_woodp_setup_nonce')
    ));

    }
}

// Hook into the admin_enqueue_scripts action for admin scripts only
add_action('admin_enqueue_scripts', 'digages_enqueue_frontadminw_scripts');



// Function to enqueue custom JavaScript for the admin
function digages_enqueue_frontadminw_scripts_currency() {
    // Get the current screen
    $screen = get_current_screen();
    
    // Array of allowed page parameters
    $allowed_pages = array(
        'direct-payments-currencies',
    );
    
    // Check if we're on an admin page and on one of our specific pages 
    if (is_admin() && $screen && (
        in_array($screen->base, array('toplevel_page_digages-direct-payments')) || 
        (isset($_GET['page']) && in_array($_GET['page'], $allowed_pages)) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reading safe GET param
    )) {
   
        
        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments', plugin_dir_url(__FILE__) . '../assets/css/digages-direct-payments.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_style('bootstrap-css', plugin_dir_url(__FILE__) . '../assets/css/bootstrap.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_style('bootstrap-font', plugin_dir_url(__FILE__) . '../assets/css/bootstrap-icons.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('bootstrap-js', plugin_dir_url(__FILE__) . '../assets/js/bootstrap.bundle.min.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('icomoon-css', plugin_dir_url(__FILE__) . '../assets/css/icomoon.css', array(), digages_woodp_asset_version(), 'all');
        
        // Enqueue popup CSS and JS
        wp_enqueue_style('digages-new-popup-css', plugin_dir_url(__FILE__) . '../assets/css/popup.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('digages-new-popup-js', plugin_dir_url(__FILE__) . '../assets/js/popup.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('digages-new-grid-css', plugin_dir_url(__FILE__) . '../assets/css/grid.css', array(), digages_woodp_asset_version(), 'all');

        wp_enqueue_script('digages-auto-all-select-js', plugin_dir_url(__FILE__) . '../assets/js/allselect.js', array('jquery'), digages_woodp_asset_version(), true);
    
     $digages_check_proof_file = dirname( __DIR__ ) . '/assets/js/check_proof.js';
     wp_enqueue_script('digages-woodp-script_check_proof', plugin_dir_url(__FILE__) . '../assets/js/check_proof.js', array('jquery'), digages_woodp_asset_version( $digages_check_proof_file ), true);
     
     wp_enqueue_script('digages-woodp-script_paystack_blocker', plugin_dir_url(__FILE__) . '../assets/js/paystack-blocker.js', array('jquery'), digages_woodp_asset_version(), true);
    
    

        wp_enqueue_script('digages-woodp-script', plugin_dir_url(__FILE__) . '../assets/js/plugin-install.js', array('jquery'), digages_woodp_asset_version(), true);
    
        // Localize script for AJAX
        wp_localize_script('digages-woodp-script', 'woodpAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('woodp_nonce')
        ));

        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments-currency', plugin_dir_url(__FILE__) . '../assets/css/currency-css.css', array(), digages_woodp_asset_version(), 'all');  
        
    }
}

// Hook into the admin_enqueue_scripts action for admin scripts only
add_action('admin_enqueue_scripts', 'digages_enqueue_frontadminw_scripts_currency');





// Function to enqueue custom JavaScript for the admin
function digages_enqueue_frontadminw_scriptssettings() {
    // Get the current screen
    $screen = get_current_screen();
     
    
    // Check if we're on an admin page and on one of our specific pages  
        if (is_admin() && $screen && (
    $screen->id === 'woocommerce_page_wc-settings' &&
    isset($_GET['tab']) && sanitize_text_field( wp_unslash($_GET['tab'])) === 'checkout' && // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reading safe GET param
    isset($_GET['section']) && sanitize_text_field( wp_unslash($_GET['section'])) === 'digages_direct_payments' // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reading safe GET param
)) {


        // Enqueue Bootstrap CSS and JS 
     wp_enqueue_script('digages-woodp-script_paystack_blocker', plugin_dir_url(__FILE__) . '../assets/js/paystack-blocker.js', array('jquery'), digages_woodp_asset_version(), true);
    
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 

     wp_enqueue_style('digages-admin-woodp-settingss', plugin_dir_url(__FILE__) . '../assets/css/settings.css', array(), digages_woodp_asset_version(), 'all'); 
     
        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments-currency', plugin_dir_url(__FILE__) . '../assets/css/currency-css.css', array(), digages_woodp_asset_version(), 'all');  
        

        // Enqueue Bootstrap CSS and JS
        wp_enqueue_style('digages-admin-direct-payments', plugin_dir_url(__FILE__) . '../assets/css/digages-direct-payments.css', array(), digages_woodp_asset_version( dirname(__DIR__) . '/assets/css/digages-direct-payments.css' ), 'all');
        wp_enqueue_style('bootstrap-css', plugin_dir_url(__FILE__) . '../assets/css/bootstrap.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_style('bootstrap-font', plugin_dir_url(__FILE__) . '../assets/css/bootstrap-icons.min.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('bootstrap-js', plugin_dir_url(__FILE__) . '../assets/js/bootstrap.bundle.min.js', array('jquery'), digages_woodp_asset_version(), true);
        wp_enqueue_style('icomoon-css', plugin_dir_url(__FILE__) . '../assets/css/icomoon.css', array(), digages_woodp_asset_version(), 'all');
        
        // Enqueue popup CSS and JS
        wp_enqueue_style('digages-new-popup-css', plugin_dir_url(__FILE__) . '../assets/css/popup.css', array(), digages_woodp_asset_version(), 'all');
        wp_enqueue_script('digages-new-popup-js', plugin_dir_url(__FILE__) . '../assets/js/popup.js', array('jquery'), digages_woodp_asset_version(), true);
        
    wp_enqueue_script(
        'digages-admin-script-onboaard-qrsele-freeonw',
        plugin_dir_url(__FILE__) . '../onboarding/assets/js/qrsele.js',
        array('jquery'), 
        digages_woodp_asset_version(), 
        true
    );


        wp_enqueue_style('digages-new-grid-css', plugin_dir_url(__FILE__) . '../assets/css/grid.css', array(), digages_woodp_asset_version(), 'all');

        wp_enqueue_script('digages-auto-all-select-js', plugin_dir_url(__FILE__) . '../assets/js/allselect.js', array('jquery'), digages_woodp_asset_version(), true);
    
     $digages_check_proof_file = dirname( __DIR__ ) . '/assets/js/check_proof.js';
     wp_enqueue_script('digages-woodp-script_check_proof', plugin_dir_url(__FILE__) . '../assets/js/check_proof.js', array('jquery'), digages_woodp_asset_version( $digages_check_proof_file ), true);
    
    

        wp_enqueue_script('digages-woodp-script', plugin_dir_url(__FILE__) . '../assets/js/plugin-install.js', array('jquery'), digages_woodp_asset_version(), true);
    
        // Localize script for AJAX
        wp_localize_script('digages-woodp-script', 'woodpAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('woodp_nonce')
        ));


        
    }
}

// Hook into the admin_enqueue_scripts action for admin scripts only
add_action('admin_enqueue_scripts', 'digages_enqueue_frontadminw_scriptssettings');



?>

