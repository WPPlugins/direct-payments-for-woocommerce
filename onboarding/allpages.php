<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
 

// Handle AJAX Requests
add_action('wp_ajax_digages_load_page', 'digages_load_page_callback');

function digages_load_page_callback() { 
    
    
    // Verify nonce for security
    check_ajax_referer('digages_nonce', 'security'); 
    
    $page = isset($_GET['digages_page']) ? sanitize_text_field(wp_unslash($_GET['digages_page'])) : 'home';

    

    switch ($page) {
        case 'home':
            include_once(plugin_dir_path(__FILE__) . 'step1/setup.php'); //this line adds the wordpress enqueue function

            break;
            case 'interests':
                include_once(plugin_dir_path(__FILE__) . 'step1/interests.php'); //this line adds the wordpress enqueue function 
                break;
        case 'available':
            include_once(plugin_dir_path(__FILE__) . 'step1/available.php'); //this line adds the wordpress enqueue function 
            break;
            case 'addaccountsmain':
                include_once(plugin_dir_path(__FILE__) . 'addaccounts/main.php'); 
                //this line adds the wordpress enqueue function 
                break;
                case 'methods':
                    include_once(plugin_dir_path(__FILE__) . 'step1/methods.php'); //this line adds the wordpress enqueue function 
                    break;
                    case 'tools':
                        include plugin_dir_path(__FILE__).'step1/tools.php';
                        break;
                    case 'success':
                        include_once(plugin_dir_path(__FILE__) . 'step1/success.php'); //this line adds the wordpress enqueue function 
                        break;
                        case 'license':
                            include_once(plugin_dir_path(__FILE__) . 'step1/license.php'); //this line adds the wordpress enqueue function 
                            break;
            
        case 'services':
            echo ( '<h2>' . esc_html__( 'Our Services', 'direct-payments-for-woocommerce' ) . '</h2><p>' . esc_html__( 'We offer various services.', 'direct-payments-for-woocommerce' ) . '</p>
                  <p><a href=\'#\' data-page=\'home\'>' . esc_html__( 'Back to Home', 'direct-payments-for-woocommerce' ) . '</a></p>' );
            break;
        case 'contact':
            echo ( '<h2>' . esc_html__( 'Contact Us', 'direct-payments-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Reach out to us anytime.', 'direct-payments-for-woocommerce' ) . '</p>
                  <p><a href=\'#\' data-page=\'home\'>' . esc_html__( 'Back to Home', 'direct-payments-for-woocommerce' ) . '</a></p>' );
            break;
        default:
            echo ( '<h2>' . esc_html__( 'Page Not Found', 'direct-payments-for-woocommerce' ) . '</h2><p>' . esc_html__( 'The requested page does not exist.', 'direct-payments-for-woocommerce' ) . '</p>' );
            break;
    }

    wp_die();
}

?>