<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 


// Callback functions for hidden pages
function digages_direct_payments_settings_tabs() {

     // Only verify the nonce for actions where it is needed, not for navigation.
    if (isset($_POST['action']) && sanitize_text_field( wp_unslash($_POST['action']) ) === 'some_sensitive_action') {
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field( wp_unslash($_POST['_wpnonce'])), 'digages_direct_payments_nonce')) {
            wp_die(esc_html__('Nonce verification failed', 'direct-payments-for-woocommerce'));
        }
    }

    $current_pagq='style="font-weight: 800;color:#3858E9 !important;border-bottom:2px solid #3858E9"';
     $current_page = '';
     $current_pagea = '';
     $current_pageb = '';
     $current_pagec = '';
     $current_paged =  '';
     $current_pagef = '';
     $current_pagee = '';
     $current_pageh = '';
     $current_pagei = '';
     $current_pagej = '';
     $current_pagek = '';

     
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'wc-settings'){
     $current_pagea = $current_pagq;
     ?>
     <style>
     body.woocommerce_page_wc-settings .nav-tab-wrapper 
     {
      
height: 100% !important;
     }
     </style>
    <?php
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-bank-transfer'){
     $current_pageb = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-mobile-money'){
     $current_pagec = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-cryptocurrency'){
     $current_paged = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-p2p'){
     $current_pagee = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-about'){
     $current_pagef = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-messages'){
     $current_pageh = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-currencies'){
     $current_pagei = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-workflow'){
     $current_pagej = $current_pagq;
}
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-payment-methods'){
     $current_pagek = $current_pagq;
}


    // Show subsection links if on the digages_direct_payments settings page
    if (isset($_GET['section']) && in_array(sanitize_text_field( wp_unslash($_GET['section'])), ['digages_direct_payments', 'direct-payments-bank-transfer', 'direct-payments-mobile-money'])) {
       // echo '<h2 class="nav-tab-wrapper"></h2>';
       echo '<div style="width: 100%;"><br/></div>';

        // Links to subsections
     
        echo '<div class="digage_tabahref" style="margin-top:0;">';
        $nonce = wp_create_nonce('digages_direct_payments_nonce');
        
        echo '<a href="' . esc_url(add_query_arg(['page' => 'wc-settings', 'tab' => 'checkout', 'section' => 'digages_direct_payments', '_wpnonce' => $nonce], admin_url('admin.php'))) . '" '.wp_kses_post($current_pagea).( ' >' . esc_html__( 'General', 'direct-payments-for-woocommerce' ) . '</a>' ); 
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-currencies', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagei).( ' >' . esc_html__( 'Currencies', 'direct-payments-for-woocommerce' ) . '</a>' );   
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-workflow', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagej).( ' >' . esc_html__( 'Preferences', 'direct-payments-for-woocommerce' ) . '</a>' );
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-payment-methods', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagek).( ' >' . esc_html__( 'Payment Methods', 'direct-payments-for-woocommerce' ) . '</a>' );
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-messages', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pageh).( ' >' . esc_html__( 'Messages', 'direct-payments-for-woocommerce' ) . '</a>' );
        echo '<a href="' . esc_url(add_query_arg(array('page'=>'direct-payments-customize','_wpnonce'=>$nonce),admin_url('admin.php'))) . '" ' . (($_GET['page'] ?? '')==='direct-payments-customize' ? $current_pagq : '') . '>' . esc_html__('Customize','direct-payments-for-woocommerce') . '</a>';
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-about', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagef).( ' >' . esc_html__( 'Help Center', 'direct-payments-for-woocommerce' ) . '</a>' );
        echo '</div>';
    }
}


// Callback functions for hidden pages
function digages_direct_payments_settings_tabys() {
     echo( '<div class="digages_header_wrapper_settings">' . esc_html__( 'Settings', 'direct-payments-for-woocommerce' ) . '</div>' );

    echo '<nav class="nav-tab-wrapper digage-woo-nav-tab-wrapper">';
    echo '<a href="' . esc_url(add_query_arg('tab', 'general', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'General', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'products', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Products', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'shipping', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Shipping', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'checkout', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab nav-tab-active">' . esc_html__( 'Payments', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'account', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Accounts & Privacy', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'email', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Emails', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'integration', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Integration', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'site-visibility', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Site visibility', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg('tab', 'advanced', admin_url('admin.php?page=wc-settings'))) . ( '" class="nav-tab">' . esc_html__( 'Advanced', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '</nav>';
}

function digages_direct_payments_settings_tabyis() {

     $current_pagea = '';
     $current_pageb = '';
     $current_pagec = '';
     $current_paged =  '';
     $current_pagef = '';
     $current_pagee = '';
     $current_pageh = '';
     $current_pagei = '';
     $current_pagej = '';
     $current_pagek = '';

    $current_pagq='style="font-weight: 600;color:#3858E9 !important;border-bottom:2px solid #3858E9;padding-bottom:12px;"';
$current_page = '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'wc-settings'){
     $current_pagea = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-bank-transfer'){
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 
     $current_pageb = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-mobile-money'){
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 
     $current_pagec = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-cryptocurrency'){
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 
     $current_paged = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-p2p'){
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 
     $current_pagee = $current_pagq;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-about'){
     $current_pagef = $current_pagq;
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 
} 
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-messages'){
     $current_pageh = $current_pagq;
        // Enqueue Notice Update 
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 
	 $digages_workflow_css = dirname( __DIR__ ) . '/assets/css/workflow-preferences.css';
	 wp_enqueue_style( 'digages-workflow-preferences', plugin_dir_url( __FILE__ ) . '../assets/css/workflow-preferences.css', array( 'digages-admin-woodp-removenotice' ), digages_woodp_asset_version( $digages_workflow_css ), 'all' );

}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-currencies'){
     $current_pagei = $current_pagq;
        // Enqueue Notice Update 
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 

}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-workflow'){
     $current_pagej = $current_pagq;
        // Enqueue Notice Update 
        wp_enqueue_script('digages-notice-update-scripts', plugin_dir_url(__FILE__) . '../assets/js/notice.js', array('jquery'), digages_woodp_asset_version(), true);
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all'); 

}
if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash($_GET['page']) ) === 'direct-payments-payment-methods'){
     $current_pagek = $current_pagq;
     wp_enqueue_style('digages-admin-woodp-removenotice', plugin_dir_url(__FILE__) . '../assets/css/removenotice.css', array(), digages_woodp_asset_version(), 'all');
}
       //echo '<div><br/></div>';

        // Links to subsections
     
        echo '<div class="digage_tabahref" style="margin-top:15px;">';
    $nonce = wp_create_nonce('digages_direct_payments_nonce');
    echo '<a href="' . esc_url(add_query_arg(['page' => 'wc-settings', 'tab' => 'checkout', 'section' => 'digages_direct_payments', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagea).( ' >' . esc_html__( 'General', 'direct-payments-for-woocommerce' ) . '</a>' );    
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-currencies', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagei).( ' >' . esc_html__( 'Currencies', 'direct-payments-for-woocommerce' ) . '</a>' );        
        echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-workflow', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagej).( ' >' . esc_html__( 'Preferences', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-payment-methods', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagek).( ' >' . esc_html__( 'Payment Methods', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-messages', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pageh).( ' >' . esc_html__( 'Messages', 'direct-payments-for-woocommerce' ) . '</a>' );
        echo '<a href="' . esc_url(add_query_arg(array('page'=>'direct-payments-customize','_wpnonce'=>$nonce),admin_url('admin.php'))) . '" ' . (($_GET['page'] ?? '')==='direct-payments-customize' ? $current_pagq : '') . '>' . esc_html__('Customize','direct-payments-for-woocommerce') . '</a>';
    echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-about', '_wpnonce' => $nonce], admin_url('admin.php'))) . '"  '.wp_kses_post($current_pagef).( ' >' . esc_html__( 'Help Center', 'direct-payments-for-woocommerce' ) . '</a>' );
    echo '</div>';
}

add_action('woocommerce_settings_tabs', 'digages_direct_payments_settings_tabs');


?>
