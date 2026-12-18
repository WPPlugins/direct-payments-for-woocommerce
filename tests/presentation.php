<?php
/** CLI contract checks. No payments, customer records, account saves or remote requests. */
if (PHP_SAPI !== 'cli') { exit; }
define('WP_ADMIN',true); define('DISABLE_WP_CRON',true); define('WP_USE_THEMES',false);
$edition=($argv[1] ?? '')==='pro' ? 'direct-payments-for-woocommerce-pro' : 'direct-payments-for-woocommerce';
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_METHOD']='GET'; $_SERVER['REQUEST_URI']='/smetest/wp-admin/admin.php';
$GLOBALS['wp_filter']['option_active_plugins'][1][]=array('function'=>function()use($edition){return array('woocommerce/woocommerce.php',$edition.'/digages.php');},'accepted_args'=>1);
$GLOBALS['wp_filter']['pre_http_request'][1][]=array('function'=>function(){return new WP_Error('qa','External HTTP disabled');},'accepted_args'=>1);
$GLOBALS['wp_filter']['pre_wp_mail'][1][]=array('function'=>'__return_true','accepted_args'=>1);
$GLOBALS['wp_filter']['pre_schedule_event'][1][]=array('function'=>'__return_false','accepted_args'=>1);
require dirname(__DIR__,4).'/wp-load.php'; require_once ABSPATH.'wp-admin/includes/admin.php';
$admins=get_users(array('role'=>'administrator','number'=>1,'fields'=>'ID')); wp_set_current_user($admins[0]);
function ui_assert($ok,$label){if(!$ok){throw new RuntimeException($label);}echo 'PASS '.$label.PHP_EOL;}
$snapshots=array();foreach(array('woocommerce_digages_direct_payments_settings','digages_direct_bank_accounts','digages_direct_mobile_accounts','digages_direct_crypto_accounts','digages_direct_p2p_accounts','digages_wdpp_data_usage','digages_current_page')as$key){$snapshots[$key]=get_option($key);}
$_GET=array('page'=>'direct-payments-payment-methods','_wpnonce'=>wp_create_nonce('digages_direct_payments_nonce'));
set_current_screen('admin_page_direct-payments-payment-methods');
do_action('admin_enqueue_scripts');
ob_start();digages_woodp_render_payment_methods_page();$html=ob_get_clean();
ui_assert(strpos($html,'woodp-chooser-layout')!==false && strpos($html,'data-woodp-method-search')!==false,'New chooser and search render');
preg_match('/<div id="woodp-method-chooser">(.*?)<form id="woodp-payment-method-form"/s',$html,$chooser);
ui_assert(!empty($chooser[1]) && !preg_match('/\b(?:stripe|paystack)\b/i',$chooser[1]),'No Stripe or Paystack in the WooCommerce chooser');
foreach(array('nonce','record_index','fees','account_type','currency','provider_name','account_name','account_number','sort_code','iban','bic_swift','routing_number','phone_number','account_id','id_type','crypto_currency','conversion_option','network_name','wallet_address','qr_code_url','qr_display','qr_link','checkout_option','checkout_title','checkout_description','checkout_logo','payment_flow')as$name){
    ui_assert(strpos($html,'name="'.$name.'"')!==false,'Existing field preserved: '.$name);
}
ui_assert(wp_style_is('woodp-design-methods','enqueued') && wp_script_is('woodp-design-methods','enqueued'),'Scoped chooser presentation assets load');
ui_assert(DIGAGES_DIRECT_PAYMENTS_IS_PRO === ($edition==='direct-payments-for-woocommerce-pro'),'Original edition and account limits retained');
foreach(array('digages_woodp_save_payment_method','digages_woodp_delete_payment_method','digages_fetch_payment_methods')as$action){ui_assert(has_action('wp_ajax_'.$action)!==false,'Existing handler registered: '.$action);}
$_GET=array('page'=>'digages-woodp-onboarding'); do_action('admin_enqueue_scripts');
foreach(array('step1/setup.php'=>'home','step1/interests.php'=>'interests','step1/available.php'=>'available','addaccounts/main.php'=>'addaccountsmain','step1/methods.php'=>'methods','step1/success.php'=>'success','step1/license.php'=>'license')as$file=>$step){
    $source=file_get_contents(dirname(__DIR__).'/onboarding/'.$file);
    ui_assert(strpos($source,'data-woodp-step="'.$step.'"')!==false,'Wizard step preserved: '.$step);
}
ui_assert(wp_style_is('woodp-design-wizard','enqueued') && wp_style_is('woodp-design-methods','enqueued'),'Wizard and its account dialogs use the presentation layer');
ob_start();digages_woodp_render_payment_methods_page(true);$wizard_editor=ob_get_clean();
ui_assert(strpos($wizard_editor,'woodp-payment-method-form')!==false && strpos($wizard_editor,'data-panel-content="options"')!==false,'Wizard shares complete account editor including Options');
ui_assert(strpos($wizard_editor,'woodp-methods-table')===false,'Wizard does not duplicate settings table');
ui_assert(!wp_script_is('digages-admin-script-onboaard-popup','enqueued'),'Wizard uses shared account handlers without legacy popup handlers');
foreach($snapshots as$key=>$value){ui_assert(get_option($key)===$value,'Rendering leaves saved data unchanged: '.$key);}
echo 'PASS WooCommerce presentation: '.$edition.PHP_EOL;

