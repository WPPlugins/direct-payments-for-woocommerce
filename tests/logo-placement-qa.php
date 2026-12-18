<?php
/** Isolated tests for the real WOODP record and checkout logo helpers. */
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH',__DIR__.'/');
define('DIGAGES_DIRECT_PAYMENTS_IS_PRO',($argv[1]??'')==='pro');
function add_action(...$args){}
function add_filter(...$args){}
function __($s,$domain=''){return $s;}
function sanitize_text_field($s){return trim(strip_tags((string)$s));}
function sanitize_textarea_field($s){return sanitize_text_field($s);}
function sanitize_key($s){return preg_replace('/[^a-z0-9_-]/','',strtolower($s));}
function absint($s){return abs((int)$s);}
function wp_unslash($s){return $s;}
function wp_kses_post($s){return $s;}
function esc_url_raw($s){return filter_var($s,FILTER_VALIDATE_URL)?$s:'';}
function esc_url($s){return esc_url_raw($s);}
function wc_format_decimal($s,$dp=2){return number_format((float)$s,$dp,'.','');}
function wc_get_price_decimals(){return 2;}
function get_option($key,$default=false){return $GLOBALS['opts'][$key]??$default;}
function expect($ok,$label){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$root=dirname(__DIR__,2).'/direct-payments-for-woocommerce'.(DIGAGES_DIRECT_PAYMENTS_IS_PRO?'-pro':'');
require $root.'/functions/payment-methods-core.php';
require $root.'/functions/payment-methods-admin.php';
$logo='https://example.test/logo.svg';
foreach(array('default','checkout') as $placement){
 $_POST=array('checkout_option'=>'separate','checkout_title'=>'M-Pesa test','checkout_description'=>'Test description','logo_placement'=>$placement,'checkout_logo'=>$logo,'fees'=>'[{"type":"fixed","value":"2.50"},{"type":"percentage","value":"3"}]');
 $account=digages_woodp_common_record_fields();
 expect($account['checkout_option']==='separate'&&$account['checkout_title']==='M-Pesa test','Separate option retained by save handler');
 expect(count($account['fees'])===2&&digages_woodp_record_fee_amounts(array('account'=>$account),100)===array(2.5,3.0),'Fee payload and calculation');
 expect(digages_woodp_logo_for_placement($account,$placement)===$logo,'Logo retained at '.$placement.' destination');
 expect(digages_woodp_logo_for_placement($account,$placement==='default'?'checkout':'default')==='','Logo excluded from opposite destination');
 $GLOBALS['opts']=array('woocommerce_digages_direct_payments_settings'=>array('active_payment_methods'=>array('mobile:0')),'digages_direct_mobile_accounts'=>array(array_merge($account,array('mobile_name'=>'M-Pesa'))));
 expect(count(digages_woodp_get_checkout_records('separate'))===1&&count(digages_woodp_get_checkout_records('default'))===0,'Separate gateway isolated');
 $icon=digages_woodp_gateway_icon('','digages_direct_payments__mobile__0');
 expect(($placement==='default')===(strpos($icon,$logo)!==false),'Separate classic checkout icon follows placement');
 $GLOBALS['opts']['digages_direct_mobile_accounts'][0]['checkout_option']='default';
 expect(count(digages_woodp_get_checkout_records('default'))===1&&count(digages_woodp_get_checkout_records('separate'))===0,'Grouped gateway restored');
 expect(digages_woodp_group_checkout_logos()===($placement==='default'?array($logo):array()),'Grouped checkout logos follow placement');
 expect(($placement==='default')===(strpos(digages_woodp_gateway_icon('','digages_direct_payments'),$logo)!==false),'Grouped classic checkout icon follows placement');
}

$default='https://example.test/default.svg';$checkout='https://example.test/sidebar.svg';
$_POST['method_logos']=json_encode(array('default'=>array('url'=>$default,'name'=>'Default','size'=>100),'checkout'=>array('url'=>$checkout,'name'=>'Sidebar','size'=>200)));
$account=digages_woodp_common_record_fields();
expect(count($account['method_logos'])===2,'Both roles saved in one record');
expect(digages_woodp_logo_for_placement($account,'default')===$default&&digages_woodp_logo_for_placement($account,'checkout')===$checkout,'Independent frontend routing');
$GLOBALS['opts']=array('woocommerce_digages_direct_payments_settings'=>array('active_payment_methods'=>array('mobile:0')),'digages_direct_mobile_accounts'=>array(array_merge($account,array('mobile_name'=>'M-Pesa','checkout_option'=>'default'))));
expect(digages_woodp_group_checkout_logos()===array($default),'Grouped checkout never includes sidebar logo');
$_POST['method_logos']=json_encode(array('checkout'=>array('url'=>$checkout)));
$account=digages_woodp_common_record_fields($account);
expect(digages_woodp_logo_for_placement($account,'default')===''&&digages_woodp_logo_for_placement($account,'checkout')===$checkout,'Removing default retains checkout');
$_POST['method_logos']='{}';
$account=digages_woodp_common_record_fields($account);
expect($account['method_logos']===array()&&digages_woodp_logo_for_placement($account,'checkout')==='','Explicit empty roles do not resurrect old logos');
$_POST['method_logos']=json_encode(array('default'=>array('url'=>'javascript:alert(1)'),'checkout'=>array('url'=>$checkout)));
$account=digages_woodp_common_record_fields();
expect(!isset($account['method_logos']['default'])&&isset($account['method_logos']['checkout']),'Invalid logo URL rejected without removing other slot');

/* Exercise the actual AJAX handler with an isolated in-memory WordPress option store. */
class WoodpQaResponse extends RuntimeException {public $response;public function __construct($success,$data,$status){parent::__construct('AJAX response');$this->response=array('success'=>$success,'data'=>$data,'status'=>$status);}}
function check_ajax_referer($action,$field){if(($_POST[$field]??'')!=='qa-valid')wp_send_json_error(array('message'=>'Invalid nonce'),403);}
function current_user_can($cap){return true;}
function wp_send_json_error($data=array(),$status=200){throw new WoodpQaResponse(false,$data,$status);}
function wp_send_json_success($data=array(),$status=200){throw new WoodpQaResponse(true,$data,$status);}
function update_option($key,$value){if(!empty($GLOBALS['qa_fail_write'])&&$key===$GLOBALS['qa_fail_write'])return false;if(get_option($key)===$value)return false;$GLOBALS['opts'][$key]=$value;return true;}
function qa_save_method(){try{digages_woodp_ajax_save_payment_method();}catch(WoodpQaResponse $e){return $e->response;}throw new RuntimeException('No AJAX response');}
$bank_option=digages_woodp_payment_type_config()['bank']['option'];
$old=array('bank_name'=>'QA Bank','bank_currency'=>'USD','account_name'=>'QA Holder','account_number'=>'12345','enabled'=>1);
$GLOBALS['opts']=array($bank_option=>array($old),'woocommerce_digages_direct_payments_settings'=>array('active_payment_methods'=>array('bank:0')));
$_POST=array('nonce'=>'qa-valid','account_type'=>'bank','record_index'=>'0','provider_name'=>'QA Bank','currency'=>'USD','account_name'=>'QA Holder','account_number'=>'12345','checkout_option'=>'separate','checkout_title'=>'QA Separate Bank','checkout_description'=>'<p>Edited QA description</p>','payment_flow'=>'thankyou','countries'=>array('all'),'fees'=>'[{"type":"fixed","value":"2.50"}]','method_logos'=>json_encode(array('default'=>array('url'=>$default),'checkout'=>array('url'=>$checkout))));
$result=qa_save_method();expect($result['success'],'Actual AJAX save handler returns success');
$reopened=digages_woodp_get_payment_record('bank:0')['account'];
expect($reopened['checkout_description']==='<p>Edited QA description</p>'&&$reopened['checkout_title']==='QA Separate Bank'&&$reopened['payment_flow']==='thankyou','Saved options restored when record is reopened');
expect($reopened['bank_currency']==='USD'&&$reopened['account_number']==='12345'&&count($reopened['method_logos'])===2&&count($reopened['fees'])===1,'Details, both logos and fees survive Options save');
expect(qa_save_method()['success'],'Unchanged record can be saved again');
$_POST['checkout_description']='Changed but not stored';$GLOBALS['qa_fail_write']=$bank_option;
$result=qa_save_method();expect(!$result['success']&&$result['status']===500,'Failed database update returns error');
unset($GLOBALS['qa_fail_write']);expect(digages_woodp_get_payment_record('bank:0')['account']['checkout_description']==='<p>Edited QA description</p>','Failed update preserves previous record');
$_POST['record_index']='99';expect(qa_save_method()['status']===409,'Stale edit index cannot create a new method');
$_POST['record_index']='0';$_POST['account_number']='';expect(!qa_save_method()['success'],'Missing required field rejected by backend');
$_POST['account_number']='12345';$_POST['nonce']='invalid';expect(qa_save_method()['status']===403,'Invalid nonce cannot save');
