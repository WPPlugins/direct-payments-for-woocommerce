<?php
/** Presentation adapters only. Payment processing remains in the existing WooCommerce handlers. */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__.'/library-template-catalog.php';
require_once __DIR__.'/library-logo-library.php';

function digages_woodp_enqueue_presentation($surface) {
    $base = dirname(__DIR__) . '/assets/presentation/';
    $url = plugin_dir_url(dirname(__DIR__).'/digages.php') . 'assets/presentation/';
    wp_enqueue_style('woodp-design-'.$surface, $url.$surface.'.css', array(), digages_woodp_asset_version($base.$surface.'.css'));
    wp_enqueue_script('woodp-design-'.$surface, $url.$surface.'.js', array('jquery'), digages_woodp_asset_version($base.$surface.'.js'), true);
}
add_action('wp_enqueue_scripts', function () {
    $base=dirname(__DIR__);$url=plugin_dir_url(dirname(__DIR__).'/digages.php');$prefs=woodp_popup_preferences();
    wp_enqueue_style('woodp-checkout-component',$url.'assets/checkout-preview/checkout.css',array(),digages_woodp_asset_version($base.'/assets/checkout-preview/checkout.css'));
    wp_enqueue_style('woodp-checkout-icons',$url.'assets/css/phosphoricons/regular/style.css',array(),digages_woodp_asset_version());
    wp_enqueue_style('woodp-checkout-icons-fill',$url.'assets/css/phosphoricons/fill/style.css',array(),digages_woodp_asset_version());
    wp_add_inline_style('woodp-checkout-component','.woodp-canonical-host{position:fixed!important;left:-10000px!important;right:auto!important;visibility:hidden!important;pointer-events:none!important}.woodp-canonical-host .digages-cancel-payment-dialog{visibility:hidden!important}');
    wp_enqueue_script('woodp-checkout-view',$url.'assets/checkout-preview/view.js',array(),digages_woodp_asset_version($base.'/assets/checkout-preview/view.js'),true);
    wp_enqueue_script('woodp-checkout-canonical',$url.'assets/presentation/checkout-canonical.js',array('jquery','woodp-checkout-view'),digages_woodp_asset_version($base.'/assets/presentation/checkout-canonical.js'),true);
    wp_localize_script('woodp-checkout-canonical','woodpCanonicalCheckout',array(
        'labels'=>woodp_checkout_labels(),'theme'=>woodp_popup_appearance_variables(),'accent'=>sanitize_hex_color((get_option('woocommerce_digages_direct_payments_settings',array())['accent_color']??'#222222'))?:'#222222',
        'currencyCode'=>get_woocommerce_currency(),'currencySymbol'=>html_entity_decode(get_woocommerce_currency_symbol(),ENT_QUOTES,'UTF-8'),'minutes'=>woodp_popup_expiry_minutes(),'proof'=>$prefs['proof'],'close'=>$prefs['close'],'showTimer'=>$prefs['show_timer'],'expiration'=>$prefs['expiration'],
        'maxBytes'=>wp_max_upload_size(),'instructions'=>wp_strip_all_tags(get_option('digages_payment_methods_top_instructions','Transfer to the account details below')),
        'note'=>wp_strip_all_tags(get_option('digages_payment_methods_bottom_instructions',''))));
},1000);
add_action('admin_enqueue_scripts', function () {
    $page = sanitize_key(wp_unslash($_GET['page'] ?? ''));
    if(in_array($page,array('direct-payments-payment-methods','digages-woodp-onboarding','wc-settings'),true)){
        $url=plugins_url('../assets/presentation/',__FILE__);
        wp_enqueue_style('woodp-pro-features',$url.'pro-features.css',array(),digages_woodp_asset_version());
        wp_enqueue_script('woodp-pro-features',$url.'pro-features.js',array(),digages_woodp_asset_version(),true);
        wp_add_inline_script('woodp-pro-features',"window.digagesProUpgradeUrl='https://digages.com/direct-payments-for-woocommerce/';",'before');
    }
    if($page==='wc-settings' && ($_GET['section']??'')==='digages_direct_payments'){foreach(array('digages-woodp-digagespqselect-dev','digages-woodp-select-single-correction','digages-woodp-selectd','digages-auto-all-select-js') as $handle)wp_dequeue_script($handle);digages_woodp_enqueue_presentation('selects');}
    if(!in_array($page,array('direct-payments-payment-methods','direct-payments-gateways','digages-woodp-onboarding'),true))return;
    if(in_array($page,array('direct-payments-payment-methods','direct-payments-gateways','digages-woodp-onboarding'),true)){digages_woodp_enqueue_presentation('selects');}
    wp_enqueue_style('woodp-canonical-method-dialog',plugins_url('../assets/css/payment-method-dialog.css',__FILE__),array(),digages_woodp_asset_version(dirname(__DIR__).'/assets/css/payment-method-dialog.css'));
    if(in_array($page,array('direct-payments-payment-methods','direct-payments-gateways'),true)){foreach(array('digages-woodp-selectd','digages-woodp-script-admincurrencies','digages-auto-all-select-js')as$handle)wp_dequeue_script($handle);}
    if ($page === 'direct-payments-payment-methods') { digages_woodp_enqueue_presentation('methods'); digages_woodp_enqueue_presentation('logos'); }
    if ($page === 'digages-woodp-onboarding') {
        require_once dirname(__DIR__).'/onboarding/enqueue.php';
        digages_woodp_enqueue_payment_methods_admin_assets();
        digages_woodp_enqueue_presentation('logos');
        wp_enqueue_style('woodp-presentation-icons',plugin_dir_url(__FILE__).'../assets/css/phosphoricons/regular/style.css',array(),digages_woodp_asset_version());
        digages_woodp_enqueue_presentation('methods');
        digages_woodp_enqueue_presentation('wizard');
        wp_localize_script('woodp-design-wizard', 'woodpWizardDesign', array(
            'steps'=>array_merge(DIGAGES_DIRECT_PAYMENTS_IS_PRO ? array('license'=>__('License','direct-payments-for-woocommerce')) : array('interests'=>__('Interests','direct-payments-for-woocommerce')), array('available'=>__('Payment Options','direct-payments-for-woocommerce'),'addaccountsmain'=>__('Payment Accounts','direct-payments-for-woocommerce'),'methods'=>__('Payment Methods','direct-payments-for-woocommerce'),'tools'=>__('Do More','direct-payments-for-woocommerce'),'success'=>__('Success','direct-payments-for-woocommerce'))),
            'back'=>__('Back','direct-payments-for-woocommerce'),'skip'=>__('Skip','direct-payments-for-woocommerce'),
        ));
    }
}, 1000);
add_filter('admin_body_class', function ($classes) {
    if(in_array($_GET['page']??'',array('direct-payments-payment-methods','direct-payments-gateways','digages-woodp-onboarding','wc-settings'),true))$classes.=' dpwp-select-ui-onboarding';
    return ($_GET['page'] ?? '') === 'digages-woodp-onboarding' ? $classes.' woodp-modern-setup' : $classes;
});
