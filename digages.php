<?php
/*
Plugin Name: Direct Payments for Woocommerce
Description: Enable instant payments from your customers via bank transfers, mobile money, cryptocurrency and popular P2P platforms like PayPal, Venmo, Zelle, GCash e.t.c—all with zero transaction fees. No API keys or KYC required.
Version: 3.0.1
Author: Digages
Author URI: http://digages.com/
Plugin URI: https://digages.com/direct-payments-for-woocommerce/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 7.0
WC tested up to: 10.2
Requires Plugins: woocommerce
Text Domain: direct-payments-for-woocommerce
Domain Path: /languages
*/

defined('ABSPATH') || exit;
require_once __DIR__.'/shared/digages-admin.php';
require_once __DIR__.'/shared/payment-workspace-notices.php';
Digages_Admin_Companion_V1::register('direct-payments-for-woocommerce',__FILE__);

 
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// Shared release version for plugin assets and update checks.
define( 'DIGAGES_DIRECT_PAYMENTS_VERSION', '3.0.1' );

/**
 * Get the asset cache version, preserving file-change refreshes where used.
 *
 * @param string $asset_file Optional absolute path to a local asset.
 * @return string
 */
function digages_woodp_asset_version( $asset_file = '' ) {
    $version = DIGAGES_DIRECT_PAYMENTS_VERSION;
    if ( '' !== $asset_file && is_file( $asset_file ) ) {
        $modified = filemtime( $asset_file );
        if ( false !== $modified ) {
            $version .= '.' . $modified;
        }
    }
    return $version;
}

ob_start(); // Start output buffering
include_once(plugin_dir_path(__FILE__) . 'functions/i18n.php'); // WordPress language packs and bundled translations.
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables', // HPOS feature name
            __FILE__,
            true // true means compatible
        );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'cart_checkout_blocks',
            __FILE__,
            true
        );
    }
});


define( 'DIGAGES_WOODP_PREFIX', 'digages_woodp_' );
define( 'DIGAGES_PAYMENT_EVIDENCE_LEGACY_FORCE_SCREENSHOT', true );
define( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO', false );



include_once(plugin_dir_path(__FILE__) . 'functions/allcrypto.php'); //this line adds the wordpress enqueue 
include_once(plugin_dir_path(__FILE__) . 'functions/cryptofiat.php'); //this line adds the wordpress enqueue 
include_once(plugin_dir_path(__FILE__) . 'functions/cryptoidsymbol.php'); //this line adds the wordpress enqueue 
include_once(plugin_dir_path(__FILE__) . 'functions/cryptpopamount.php'); //this line adds the wordpress enqueue 

include_once(plugin_dir_path(__FILE__) . 'functions/enqueue.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'functions/frontadminenqueue.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'functions/submenu.php'); //this line adds submenu to WooCommerce menu
include_once(plugin_dir_path(__FILE__) . 'directpayment/direct-payment.php'); //this line adds the direct payment orders to woocommerce submenu
include_once(plugin_dir_path(__FILE__) . 'directpayment/orderdetails.php'); //this line displays the desktop orders

include_once(plugin_dir_path(__FILE__) . 'functions/otherpages.php'); 
include_once(plugin_dir_path(__FILE__) . 'functions/subtab.php'); 
include_once(plugin_dir_path(__FILE__) . 'functions/pages.php');  
include_once(plugin_dir_path(__FILE__) . 'functions/payment-evidence.php'); // Shared screenshot/reference/none evidence rules.
include_once(plugin_dir_path(__FILE__) . 'functions/payment-timeline.php'); // Payment lifecycle audit log and timeline UI.
include_once(plugin_dir_path(__FILE__) . 'functions/stock-management.php'); // Reliable stock reduction and cancellation restores.
include_once(plugin_dir_path(__FILE__) . 'functions/email-style.php'); // Shared inline styling for feature emails.
include_once(plugin_dir_path(__FILE__) . 'functions/file-upload-ui.php'); // Shared Payment Center and refund upload UI.
include_once(plugin_dir_path(__FILE__) . 'functions/payment-methods-core.php'); // Unified payment records and checkout behavior.
include_once(plugin_dir_path(__FILE__) . 'functions/message-editor.php'); // WordPress editors and safe message formatting.
include_once(plugin_dir_path(__FILE__) . 'functions/order-emails.php'); // Avoid duplicate customer order receipts.
include_once(plugin_dir_path(__FILE__) . 'functions/presentation.php');
require_once __DIR__.'/functions/popup-customize.php';
require_once __DIR__.'/functions/frontend-messages.php';
require_once __DIR__.'/functions/card-gateways.php'; // Scoped visual adapters.
include_once(plugin_dir_path(__FILE__) . 'functions/payment-methods-admin.php'); // Consolidated Payment Methods settings page.
include_once(plugin_dir_path(__FILE__) . 'settings/gateway.php'); // General Settings page

// Bank transfer, Mobile Money and P2P settings 

include_once(plugin_dir_path(__FILE__) . 'settings/pages/banktransfer/bank_transfer_common.php');  // Checks if Bank transfer is selected from General settings, then shows options in frontend payment
include_once(plugin_dir_path(__FILE__) . 'settings/pages/mobilemoney/mobile_transfer_common.php');  // Checks if Mobile Money is selected from General settings, then shows options in frontend payment
include_once(plugin_dir_path(__FILE__) . 'settings/pages/crypto/crypto_transfer_common.php');  // Checks if Mobile Money is selected from General settings, then shows options in frontend payment
include_once(plugin_dir_path(__FILE__) . 'settings/pages/p2p/p2p_transfer_common.php');  // Checks if P2P is selected from General settings, then shows options in frontend payment

include_once(plugin_dir_path(__FILE__) . 'settings/pages/banktransfer/bank_transfer_backend.php'); // Calls Bank transfer Backend Processing
include_once(plugin_dir_path(__FILE__) . 'settings/pages/mobilemoney/mobile_transfer_backend.php'); // Calls Mobile Money Backend Processing
include_once(plugin_dir_path(__FILE__) . 'settings/pages/crypto/crypto_transfer_backend.php'); // Calls Mobile Money Backend Processing
include_once(plugin_dir_path(__FILE__) . 'settings/pages/p2p/p2p_transfer_backend.php'); // Calls P2P Backend Processing



include_once(plugin_dir_path(__FILE__) . 'functions/bankenqueue.php'); //this line adds the Bank transfer enqueue function
include_once(plugin_dir_path(__FILE__) . 'functions/mobilequeue.php'); //this line adds the Mobile Money enqueue function
include_once(plugin_dir_path(__FILE__) . 'functions/cryptoqueue.php'); //this line adds the Mobile Money enqueue function
include_once(plugin_dir_path(__FILE__) . 'functions/p2penqueue.php'); //this line adds the P2P enqueue function 

//Frontend Popup payment codes
include_once(plugin_dir_path(__FILE__) . 'functions/popupenqueue.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'frontend/main.php'); // popup entry file
include_once(plugin_dir_path(__FILE__) . 'frontend/paymentpopup.php'); // frontend popup interface entry file
include_once(plugin_dir_path(__FILE__) . 'frontend/paymethods.php'); // Gets the Bank transfer and Mobile Money details
include_once(plugin_dir_path(__FILE__) . 'functions/payment-center.php'); // Customer and guest Direct Payments Payment Center
include_once(plugin_dir_path(__FILE__) . 'functions/recurring-payments.php'); // Manual subscription renewal workflow
include_once(plugin_dir_path(__FILE__) . 'refunds/bootstrap.php'); // Manual refund workflow, dashboard, and customer refund center
include_once(plugin_dir_path(__FILE__) . 'functions/blocks-checkout.php'); // WooCommerce Blocks checkout support

register_activation_hook( __FILE__, 'digages_payment_center_activate' );
register_deactivation_hook( __FILE__, 'digages_payment_center_deactivate' );
register_activation_hook( __FILE__, 'digages_payment_timeline_install' );
register_deactivation_hook( __FILE__, 'digages_payment_timeline_unschedule_cleanup' );

include_once(plugin_dir_path(__FILE__) . 'others.php'); // Calls functions of frontend pop after step 3
include_once(plugin_dir_path(__FILE__) . 'functions/initialorder.php'); // Calls the first order trigger
include_once(plugin_dir_path(__FILE__) . 'functions/sendmail.php'); // Calls order emails, confirm and cancel function 
// Flush rewrite rules only once on plugin activation
register_activation_hook( __FILE__, 'digages_email_order_status_activate' );
// Clean up on deactivation
register_deactivation_hook( __FILE__, 'digages_email_order_status_deactivate' );


include_once(plugin_dir_path(__FILE__) . 'functions/titles.php'); // sets custom page titles for all the admin pages

include_once(plugin_dir_path(__FILE__) . 'functions/canceledpage.php'); // sets custom page titles for all the admin pages

// Register endpoint
register_activation_hook(__FILE__, 'digages_activate_plugin');
register_deactivation_hook(__FILE__, 'digages_deactivate_plugin');



// Add custom links to the plugin row
function digages_dpwcm_plugin_custom_meta($links, $file) { 
    if ($file === plugin_basename(__FILE__)) {
        $links[] = ( '<a href="https://digages.com/docs/" target="_blank">' . esc_html__( 'Docs', 'direct-payments-for-woocommerce' ) . '</a>' ); 
        $links[] = ( '<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzxb1" target="_blank">' . esc_html__( 'Support', 'direct-payments-for-woocommerce' ) . '</a>' );
    }
    return $links;
}

add_filter('plugin_row_meta', 'digages_dpwcm_plugin_custom_meta', 10, 2);


 
// Add custom links to the plugin row
function digages_dpwcm_settings_custom_links($links) {
    $custom_links = array(
        
        ( '<a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" style="color: #00A32A !important;font-weight: 600 !important;">' . esc_html__( 'Buy PRO Version', 'direct-payments-for-woocommerce' ) . '</a>' ),
        ( '<a href="./admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments">' . esc_html__( 'Settings', 'direct-payments-for-woocommerce' ) . '</a>' ),
    );
    
    return array_merge($links, $custom_links);
}

// Replace 'your-plugin-slug' with the correct plugin slug
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'digages_dpwcm_settings_custom_links');


// // Add this code to your theme's functions.php file or a custom plugin.
// add_filter('woocommerce_email_subject_customer_completed_order', 'digages_custom_completed_order_email_subject', 10, 2);
// add_filter('woocommerce_email_subject_customer_processing_order', 'digages_custom_completed_order_email_subject', 10, 2);

// function digages_custom_completed_order_email_subject($subject, $order) {
//     if (!is_object($order)) {
//         return $subject;
//     }
//     return sprintf('Thank You! Your order #%s has been confirmed', $order->get_order_number());
// }


// Hook for plugin activation
function digages_plugin_on_activation() {
    
    $current_version = DIGAGES_DIRECT_PAYMENTS_VERSION; // plugin's current version
    
    $confirmed_payments = array(
    'wc-processing',
    'wc-completed'
    );

    update_option('digages_woodp_confirmed_payments', $confirmed_payments);    
    update_option('digages_woodp_pending_payments', 'wc-on-hold'); 

    update_option('digages_woodp_option_plugin_version', $current_version);

    update_option('digages_wdpp_data_usage', 'yes'); 
    update_option('digages_wdpp_onboard_interest', 'none'); 
    add_option('digages_plugin_onboarding_redirect', true);

    add_option('digages_wdpp_data_usage_second', 'no');
    add_option('digages_wdpp_optional_ai_auto', 'no'); 
}
register_activation_hook(__FILE__, 'digages_plugin_on_activation');

//add_action('admin_init', 'digages_plugin_redirect_on_activation');

include_once(plugin_dir_path(__FILE__) . 'onboarding/main.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'onboarding/allpages.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'onboarding/save-methods.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'onboarding/data-usage.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'onboarding/save-interests.php'); //this line adds the wordpress enqueue function
include_once(plugin_dir_path(__FILE__) . 'onboarding/current-page.php'); //this line adds the wordpress enqueue function


register_activation_hook(__FILE__, 'digages_save_info_create_table');
include_once(plugin_dir_path(__FILE__) . 'functions/data.php'); //this line adds the wordpress enqueue function

register_activation_hook(__FILE__, 'digages_pay_save_info_create_table');
include_once(plugin_dir_path(__FILE__) . 'functions/paydata.php'); //this line adds the wordpress enqueue function


include_once(plugin_dir_path(__FILE__) . 'settings/pages/install_plugin.php');
include_once(plugin_dir_path(__FILE__) . 'settings/pages/activate_plugin.php');


// All notifications
include_once(plugin_dir_path(__FILE__) . 'notice/enqueue.php');
// Retired version announcement; the setup reminder remains available.

include_once(plugin_dir_path(__FILE__) . 'notice/firstpay.php');
include_once(plugin_dir_path(__FILE__) . 'notice/tenpay.php');
include_once(plugin_dir_path(__FILE__) . 'notice/hundredpay.php');
include_once(plugin_dir_path(__FILE__) . 'notice/home.php');
include_once(plugin_dir_path(__FILE__) . 'notice/interests.php');
include_once(plugin_dir_path(__FILE__) . 'notice/available.php');
include_once(plugin_dir_path(__FILE__) . 'notice/addaccountsmain.php');

function digages_woodp_check_install_time_option() {
    if ( get_option( 'digages_woodp_install_time_new' ) === false ) {
        $current_time = current_time('mysql'); // Get current time in site timezone
        add_option( 'digages_woodp_install_time_new', $current_time );
    }
}
add_action('admin_init', 'digages_woodp_check_install_time_option');


// allow users to upload files
function digages_add_upload_capability_to_subscribers() {
    $role = get_role('subscriber');
    if ($role && ! $role->has_cap('upload_files')) {
        $role->add_cap('upload_files');
    }
}
add_action('init', 'digages_add_upload_capability_to_subscribers');

//USA Ads
add_action('admin_notices', 'digages_july_notice_display');
//add_action('admin_init', 'digages_july_notice_handle_action');
include_once(plugin_dir_path(__FILE__) . 'ads/usa/main.php');

//Help improve Ads
add_action('admin_notices', 'digages_data_usage_notice_help_improve');
add_action('admin_init', 'digages_handle_data_usage_actions_help_improve');
include_once(plugin_dir_path(__FILE__) . 'ads/others/help-improve.php');

//Help improve Ads
// add_action('admin_notices', 'digages_optional_proof_notice_optional_proof');
// add_action('admin_init', 'digages_handle_optional_proof_actions_optional_proof');
// include_once(plugin_dir_path(__FILE__) . 'ads/others/optional-proof.php');
 
 


//Currency management AJAX handlers
include_once(plugin_dir_path(__FILE__) . 'settings/pages/currencies/functions.php');


include_once(plugin_dir_path(__FILE__) . 'frontend/realtime-currency.php');

add_action('init', 'digages_schedule_rate_updates'); 
include_once(plugin_dir_path(__FILE__) . 'settings/pages/currencies/rate-autoupdate.php');


add_action('init', 'digages_check_and_fix_accounts_once'); 
include_once(plugin_dir_path(__FILE__) . 'functions/missing-payment-options.php'); // sets custom page titles for all the admin 
include_once(plugin_dir_path(__FILE__) . 'frontend/realtime-currency.php');



// Get currency symbols
function digages_woodp_get_currency_symbol($currency_code) {
    if (!function_exists('get_woocommerce_currency_symbol')) {
        return $currency_code;
    }
    return get_woocommerce_currency_symbol($currency_code);
}



 
/**
 * Create or update the digages_fiat_currencies option with WooCommerce default currency
 * This function runs on both plugin activation and update
 */
function digages_create_fiat_currencies_option() {
    // Get the existing option
    $existing_option = get_option('digages_fiat_currencies', '');
    
    // Check if option doesn't exist or is empty
    if (empty($existing_option)) {
        // Get WooCommerce default currency, fallback to 'USD' if WooCommerce is not active
        $default_currency = 'USD';
        
        if (function_exists('get_woocommerce_currency')) {
            $default_currency = get_woocommerce_currency();
        } elseif (class_exists('WC')) {
            $default_currency = get_option('woocommerce_currency', 'USD');
        }
        
        // Create the serialized array with the default currency
        $fiat_currencies = array($default_currency);
        
        // Add or update the option
        update_option('digages_fiat_currencies', $fiat_currencies);
        
        // Optional: Log the action for debugging
        if (WP_DEBUG) {
           // error_log('digages_fiat_currencies option created/updated with currency: ' . $default_currency);
        }
    }
}

/**
 * Plugin activation hook
 */
function digages_plugin_activate() {
    digages_create_fiat_currencies_option();
    
    // Flush rewrite rules if needed
    flush_rewrite_rules();
}

/**
 * Plugin update/upgrade hook
 */
function digages_plugin_update() {
    digages_create_fiat_currencies_option();
}

// Hook the functions to WordPress actions
register_activation_hook(__FILE__, 'digages_plugin_activate');

// For plugin updates, you can use the upgrader_process_complete hook
add_action('upgrader_process_complete', function($upgrader_object, $options) {
    // Check if this is a plugin update and it's our plugin
    if ($options['action'] == 'update' && $options['type'] == 'plugin') {
        // Get the plugin basename (adjust this to your actual plugin file)
        $our_plugin = plugin_basename(__FILE__);
        
        if (isset($options['plugins'])) {
            foreach ($options['plugins'] as $plugin) {
                if ($plugin == $our_plugin) {
                    digages_plugin_update();
                    break;
                }
            }
        }
    }
}, 10, 2);

// Alternative method for updates using version checking
add_action('plugins_loaded', function() {
    $plugin_version = DIGAGES_DIRECT_PAYMENTS_VERSION; // current plugin version
    $stored_version = get_option('digages_plugin_version', '0.0.0');
    
    if (version_compare($stored_version, $plugin_version, '<')) {
        digages_plugin_update();
        update_option('digages_plugin_version', $plugin_version);
    }
});

/**
 * Helper function to manually trigger the option creation (for testing)
 * You can call this function from anywhere in your code if needed
 */
function digages_force_create_fiat_option() {
    delete_option('digages_fiat_currencies'); // Remove existing option
    digages_create_fiat_currencies_option(); // Recreate it
}

//

include_once(plugin_dir_path(__FILE__) . 'payment-records.php'); // sets custom page titles for all the admin pages
include_once(plugin_dir_path(__FILE__) . 'functions/dashboard-setup.php'); // sets custom page titles for all the admin pages
include_once(plugin_dir_path(__FILE__) . 'custom-orders/create-test-status.php'); // sets custom page titles for all the admin pages

include_once(plugin_dir_path(__FILE__) . 'custom-orders/create-digagestest-status.php'); // sets custom page titles for all the admin pages

include_once(plugin_dir_path(__FILE__) . 'custom-orders/create-abandoned-status.php'); // sets custom page titles for all the admin pages



include_once(plugin_dir_path(__FILE__) . 'functions/workflow.php'); // sets custom page titles for all the admin pages
add_action( 'admin_init', 'digages_woodp_handle_form_submission' );
include_once(plugin_dir_path(__FILE__) . 'functions/workflowhelper.php'); // sets custom page titles for all the admin pages


/**
 * Add a monthly cron interval
 */
add_filter( 'cron_schedules', function ( $schedules ) {
    if ( ! isset( $schedules['monthly'] ) ) {
        $schedules['monthly'] = array(
            'interval' => 30 * DAY_IN_SECONDS,
            'display'  => __( 'Once Monthly', 'direct-payments-for-woocommerce' ),
        );
    }
    return $schedules;
});

/**
 * Schedule event on plugin activation
 */
register_activation_hook( __FILE__, function () {

    if ( ! wp_next_scheduled( 'digages_reset_ai_auto_option' ) ) {

        // Get timestamp for the next 28th at 00:00
        $now = current_time( 'timestamp' );
        $year  = gmdate( 'Y', $now );
        $month = gmdate( 'm', $now );

        $scheduled_time = strtotime( "$year-$month-28 00:00:00" );

        // If the 28th has already passed this month, schedule for next month
        if ( $scheduled_time <= $now ) {
            $scheduled_time = strtotime( '+1 month', $scheduled_time );
        }

        wp_schedule_event(
            $scheduled_time,
            'monthly',
            'digages_reset_ai_auto_option'
        );
    }
});

/**
 * Clear scheduled event on deactivation
 */
register_deactivation_hook( __FILE__, function () {
    wp_clear_scheduled_hook( 'digages_reset_ai_auto_option' );
});

/**
 * Hook the function to the scheduled event
 */
add_action( 'digages_reset_ai_auto_option', 'digages_reset_ai_auto_option_function' );

/**
 * Function to reset the option
 */
function digages_reset_ai_auto_option_function() {
    update_option( 'digages_wdpp_optional_ai_auto', 'no' );
}


ob_end_clean(); // Clean (erase) the output buffer and turn off output buffering

?>
