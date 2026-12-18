<?php
// Isolated AJAX response test. No real orders, wallets or database writes.
if(PHP_SAPI!=='cli')exit;
$tmp=sys_get_temp_dir().'/woodp-crypto-qa-'.bin2hex(random_bytes(6));
mkdir($tmp.'/wp-admin/includes',0777,true);
file_put_contents($tmp.'/wp-admin/includes/file.php','<?php');
define('ABSPATH',$tmp.'/');
define('DIGAGES_DIRECT_PAYMENTS_IS_PRO',($argv[1]??'')==='pro');
function add_action(...$a){}
function add_filter(...$a){}
function __($s,$d=''){return $s;}
function esc_html__($s,$d=''){return htmlspecialchars($s,ENT_QUOTES);}
function esc_attr($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function esc_url($s){return esc_attr($s);}
function sanitize_text_field($s){return trim(strip_tags((string)$s));}
function sanitize_key($s){return preg_replace('/[^a-z0-9_-]/','',strtolower($s));}
function wp_unslash($s){return $s;}
function absint($s){return abs((int)$s);}
function wp_verify_nonce($s,$action){return $s==='qa-nonce';}
function plugins_url($s,$f=''){return 'https://example.test/'.basename($s);}
function wc_price($n,$a=[]){return 'NGN '.number_format($n,2);}
function get_option($k,$d=false){return $GLOBALS['opts'][$k]??$d;}
function wc_clean($v){return sanitize_text_field($v);}
class WC_Order {function get_meta($key,$single=true){return $key==='_digages_selected_checkout_method'?($GLOBALS['qaSaved']??'crypto:0'):($key==='_digages_checkout_scope'?($GLOBALS['qaScope']??''):'');} function get_currency(){return 'NGN';}function get_formatted_order_total(){return 'NGN 30,000';}function get_total(){return 30000;}function get_billing_country(){return 'NG';}function get_shipping_country(){return 'NG';}}
function wc_get_order($id){return $id===123?new WC_Order():null;}
function digages_payment_center_can_access_order($order,$key=''){return $key==='qa-key';}
function WC(){return (object)['cart'=>new class{function get_total(){return 'NGN 30,000';}function get_cart_contents_total(){return 30000;}},'customer'=>new class{function get_billing_country(){return 'NG';}}];}
class QAResponse extends RuntimeException{public $payload;function __construct($s,$d){parent::__construct('response');$this->payload=['success'=>$s,'data'=>$d];}}
function wp_send_json_success($d){throw new QAResponse(true,$d);}
function wp_send_json_error($d,$status=200){throw new QAResponse(false,$d);}
$root=dirname(__DIR__,2).'/direct-payments-for-woocommerce'.(DIGAGES_DIRECT_PAYMENTS_IS_PRO?'-pro':'');
try{
require $root.'/functions/payment-methods-core.php';
require $root.'/frontend/paymethods.php';
$GLOBALS['opts']=['woocommerce_digages_direct_payments_settings'=>['active_payment_methods'=>['crypto:0','crypto:1']],'digages_direct_crypto_accounts'=>[
['crypto_name'=>'Bitcoin','crypto_symbol'=>'BTC','account_name'=>'Bitcoin test network','phone_number'=>'DEMO-WALLET-DO-NOT-SEND','crypto_country'=>['all'],'conversion_option'=>'manual','checkout_option'=>'default'],
['crypto_name'=>'Disabled','crypto_symbol'=>'DISABLED','phone_number'=>'DISABLED-WALLET','enabled'=>0]],'digages_geo_currency'=>1];
$scenario=$argv[2]??'crypto';
$GLOBALS['opts']['digages_direct_bank_accounts']=[
 ['bank_name'=>'QA Bank','account_number'=>'QA-BANK-NOT-PAYABLE','account_name'=>'QA Holder','bank_currency'=>'NGN','bank_country'=>['all'],'checkout_option'=>'default','enabled'=>1],
 ['bank_name'=>'QA Separate Bank','account_number'=>'QA-SEPARATE-NOT-PAYABLE','account_name'=>'QA Holder','bank_currency'=>'NGN','bank_country'=>['all'],'checkout_option'=>'separate','enabled'=>1]];
if($scenario==='bank'||$scenario==='denied')$GLOBALS['opts']['woocommerce_digages_direct_payments_settings']['active_payment_methods']=['bank:0'];
if($scenario==='separate'){$GLOBALS['opts']['woocommerce_digages_direct_payments_settings']['active_payment_methods']=['bank:1'];$GLOBALS['qaSaved']='bank:1';$GLOBALS['qaScope']='separate';}
if($scenario==='separate-disabled'){$GLOBALS['opts']['woocommerce_digages_direct_payments_settings']['active_payment_methods']=['bank:0'];$GLOBALS['qaSaved']='bank:1';$GLOBALS['qaScope']='separate';}
$_POST=['nonce'=>'qa-nonce','currency'=>'NGN','payment_gateway'=>'','record_id'=>'crypto:0','order_id'=>123,'order_key'=>$scenario==='denied'?'wrong-key':'qa-key'];
try{digages_fetch_payment_methods();}catch(QAResponse $e){$response=$e->payload;}
$b=$response['data']['bankTransfers']??[];$k=$response['data']['cryptoMoney']??[];
switch($scenario){
case 'bank':if(empty($response['success'])||count($b)!==1||count($k)!==0||strpos($b[0]['details'],'QA-BANK-NOT-PAYABLE')===false)throw new RuntimeException('Stale crypto selection did not fall back to current combined bank');break;
case 'separate':if(empty($response['success'])||count($b)!==1||count($k)!==0||strpos($b[0]['details'],'QA-SEPARATE-NOT-PAYABLE')===false)throw new RuntimeException('Separate gateway order failed');break;
case 'separate-disabled':if(empty($response['success'])||count($b)!==0||count($k)!==0)throw new RuntimeException('Disabled separate record should not silently switch');break;
case 'denied':if(!empty($response['success']))throw new RuntimeException('Invalid key permitted');break;
default:if(empty($response['success'])||count($k)!==1||count($b)!==0||strpos($k[0]['details'],'DEMO-WALLET-DO-NOT-SEND')===false||strpos($k[0]['details'],'DISABLED-WALLET')!==false)throw new RuntimeException('Legacy active crypto record missing or disabled record leaked');
}
echo json_encode($response,JSON_THROW_ON_ERROR);
}finally{unlink($tmp.'/wp-admin/includes/file.php');rmdir($tmp.'/wp-admin/includes');rmdir($tmp.'/wp-admin');rmdir($tmp);}
