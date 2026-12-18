<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
  
 //Javascript enqueue script 
// Function to enqueue custom JavaScript for the admin
function digages_enqueue_admin_scripts() { 
    //Bootstrap js
     
    //popup order views 
    // Enqueue order-details script
    
    $testimg = plugins_url('../assets/img/test.svg', __FILE__);  
    $abandonedimg = plugins_url('../assets/img/abandoned.svg', __FILE__);  

    wp_enqueue_script('order-details-js', plugin_dir_url(__FILE__) . '../assets/js/order-details.js', array('jquery'), digages_woodp_asset_version(), true);
    wp_localize_script('order-details-js', 'orderDetailsAjax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('get_order_details_nonce'),
        'testimg' => $testimg,
        'abandonedimg' => $abandonedimg,
    ));

     
 
    
    $payment_methods_file = dirname( __DIR__ ) . '/assets/js/popup/payment-methods.js';
    wp_enqueue_script('woodp-payment-methods', plugin_dir_url(__FILE__) . '../assets/js/popup/payment-methods.js', array('jquery'), digages_woodp_asset_version( $payment_methods_file ), true);
    wp_localize_script('woodp-payment-methods', 'woodpPaymentMethodsAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('digages_fetch_payment_methods_nonce')
    ));


}

// Hook into the admin_enqueue_scripts action for admin scripts
add_action('admin_enqueue_scripts', 'digages_enqueue_admin_scripts');

?>
