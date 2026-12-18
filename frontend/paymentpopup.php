<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// Function to display enabled payment methods
function digages_display_enabled_payment_methods() {
// Get gateway options
$currency = get_woocommerce_currency();

// Get the current user's email address and order details
$order_id = WC()->session->get('order_id');
$cart_total = WC()->cart->get_total();
$user = wp_get_current_user();
$user_email = $user->user_email; 

$options = get_option('woocommerce_digages_direct_payments_settings');
$currencies = get_option( 'digages_fiat_currencies', [] ); 
$digages_currency_conversion = get_option('digages_currency_conversion');

?> 
<?php
// Check if the gateway itself is enabled
if (isset($options['enabled']) && $options['enabled'] === 'yes') {
include_once(plugin_dir_path(__FILE__) . 'step1.php'); 
include_once(plugin_dir_path(__FILE__) . 'step2.php'); 
include_once(plugin_dir_path(__FILE__) . 'step3.php'); 
include_once(plugin_dir_path(__FILE__) . 'step4.php'); 
?>
<?php

$popconvertoptiondb = get_option( 'digages_crypto_transfer_convert' );
$digagespopcyp = 'no';
if ($popconvertoptiondb =='yes' ) 
    {
        $digagespopcyp = 'yes';
    } 
    else 
        {
            $digagespopcyp = 'no';
        }

// Enqueue the jQuery script

function digages_enqueue_scripts_woodppaypop() {

$popconvertoptiondb = get_option( 'digages_crypto_transfer_convert' );
$digagespopcyp = 'no';
if ($popconvertoptiondb =='yes' ) 
    {
        $digagespopcyp = 'yes';
    } 
    else 
        {
            $digagespopcyp = 'no';
        }


        
wp_enqueue_script(
'digages-qrcode-script', // Handle
plugin_dir_url(__FILE__) . 'qrcode.js', // Path to your script
array('jquery'), // Dependencies
digages_woodp_asset_version(), // Version number
true // Load in footer
); 
    
wp_enqueue_script(
'digages-qrcode-scripte', // Handle
plugin_dir_url(__FILE__) . 'qrcode2.js', // Path to your script
array('jquery'), // Dependencies
digages_woodp_asset_version(), // Version number
true // Load in footer
); 
 
wp_enqueue_script(
'digages-pop-script', // Handle
plugin_dir_url(__FILE__) . 'pop.js', // Path to your script
array('jquery', 'wp-i18n'), // Dependencies
digages_woodp_asset_version( plugin_dir_path(__FILE__) . 'pop.js' ), // Cache-bust whenever the popup behavior changes
true // Load in footer
); 

 
wp_localize_script('digages-pop-script', 'digagesPopupAjax', array(
'ajaxurl' => admin_url('admin-ajax.php'),
'site_url' => site_url(),
'digagespopcyp' => $digagespopcyp,
'nonce' => wp_create_nonce('digages_send_p2p_confirmation'), // Pass the nonce to JavaScript
'timeline_nonce' => function_exists( 'digages_payment_timeline_enabled' ) && ! digages_payment_timeline_enabled() ? '' : wp_create_nonce('digages_payment_timeline')
));

$digages_currency_conversiona = get_option('digages_currency_conversion');

if ($digages_currency_conversiona =='1')
{
 wp_enqueue_script(
        'digages-country-script', // Handle
        plugin_dir_url(__FILE__) . 'country.js', // Path to your script
        array('jquery'), // Dependencies
        digages_woodp_asset_version(plugin_dir_path(__FILE__).'country.js'), // Version number
        true // Load in footer
    ); 
    wp_localize_script('digages-country-script', 'woodpCurrencyAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'site_url' => site_url(),
        'nonce' => wp_create_nonce('digages_send_p2p_confirmation') // Pass the nonce to JavaScript
    ));

 }
 else
    {
 wp_enqueue_script(
        'digages-country-script', // Handle
        plugin_dir_url(__FILE__) . 'countrya.js', // Path to your script
        array('jquery'), // Dependencies
        digages_woodp_asset_version(), // Version number
        true // Load in footer
    ); 
    }    
    
// Get the total amount from the cart
$total_amount = WC()->cart->get_total('edit'); // Get the total amount (as a float)

// Localize the script
wp_localize_script('digages-pop-script', 'digagesData', array(
'dtumamount' => $total_amount, // Pass the total amount
));

}
add_action('wp_footer', 'digages_enqueue_scripts_woodppaypop');

} else {
echo ( '<h3>' . esc_html__( 'Direct Payments for Woocommerce is disabled.', 'direct-payments-for-woocommerce' ) . '</h3>' );
}

}
?>

