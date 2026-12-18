<?php
/** CLI gateway verification against disposable WooCommerce orders; no provider calls. */
if(PHP_SAPI!=='cli')exit;
define('DISABLE_WP_CRON',true);
$edition=($argv[1]??'free')==='pro'?'direct-payments-for-woocommerce-pro':'direct-payments-for-woocommerce';
$GLOBALS['wp_filter']['option_active_plugins'][1][]=array('function'=>function()use($edition){return array('woocommerce/woocommerce.php',$edition.'/digages.php');},'accepted_args'=>1);
$GLOBALS['wp_filter']['pre_http_request'][PHP_INT_MAX][]=array('function'=>function(){return new WP_Error('qa','Provider calls disabled');},'accepted_args'=>1);
$GLOBALS['wp_filter']['pre_wp_mail'][1][]=array('function'=>'__return_true','accepted_args'=>1);
require dirname(__DIR__,4).'/wp-load.php';
function card_assert($ok,$label){if(!$ok)throw new RuntimeException('FAIL '.$label);echo 'PASS '.$label.PHP_EOL;}
$orders=array();
$requests=array();
add_filter('pre_option_woodp_stripe_settings',function(){return array('publishable_key_test'=>'pk_test_qa','secret_key_test'=>'sk_test_qa');});
add_filter('pre_option_woodp_paystack_settings',function(){return array('public_test'=>'pk_test_qa','secret_test'=>'sk_test_qa');});
add_filter('pre_option_woodp_stripe_mode',function(){return 'test';});
add_filter('pre_option_woodp_paystack_mode',function(){return 'test';});
add_filter('pre_http_request',function($pre,$args,$url)use(&$requests){
 if($url==='https://api.stripe.com/v1/payment_intents'){
  parse_str($args['body'],$body);$requests['stripe'][]=$args;
  card_assert((int)$body['amount']===2975&&$body['currency']==='usd','Stripe preparation uses the server order amount and currency');
  return array('response'=>array('code'=>200),'body'=>wp_json_encode(array('id'=>'stripe-qa','client_secret'=>'pi_qa_secret_qa')));
 }
 if($url==='https://api.paystack.co/transaction/initialize'){
  $body=json_decode($args['body'],true);$requests['paystack'][]=$args;
  card_assert((int)$body['amount']===2975&&$body['currency']==='USD','Paystack preparation uses the server order amount and currency');
  return array('response'=>array('code'=>200),'body'=>wp_json_encode(array('status'=>true,'data'=>array('authorization_url'=>'https://checkout.paystack.com/qa'))));
 }
 return $pre;
},PHP_INT_MAX,3);
try{
 card_assert(class_exists('WC_Gateway_WOODP_Stripe')&&class_exists('WC_Gateway_WOODP_Paystack'),'both native WooCommerce gateways are registered');
 card_assert(woodp_stripe_minor_amount(29.75,'USD')===2975&&woodp_stripe_minor_amount(100,'JPY')===100,'currency minor units match DPWP');
 foreach(array('stripe','paystack')as$provider){
  $order=wc_create_order();$orders[]=$order->get_id();$order->set_payment_method('woodp_'.$provider);$order->set_total(29.75);$order->set_currency('USD');$order->set_billing_email('qa@example.invalid');$order->update_meta_data('_woodp_'.$provider.'_reference',$provider.'-qa');$order->save();
  $_POST['amount']=1;$prepared=woodp_card_prepare($order);$again=woodp_card_prepare($order);
  card_assert(!is_wp_error($prepared)&&!is_wp_error($again),$provider.' prepares and resumes the payment session');
  if($provider==='stripe')card_assert($requests['stripe'][0]['headers']['Idempotency-Key']===$requests['stripe'][1]['headers']['Idempotency-Key'],'Stripe retries retain the idempotency key');
  else card_assert(count($requests['paystack'])===1&&$prepared['authorizationUrl']===$again['authorizationUrl'],'Paystack retries reuse the initialized checkout');
  $reference=$order->get_meta('_woodp_'.$provider.'_reference');
  $data=array('id'=>$reference,'reference'=>$reference,'status'=>$provider==='stripe'?'succeeded':'success','amount'=>2975,'amount_received'=>2975,'currency'=>'usd','metadata'=>array('woodp_order_id'=>(string)$order->get_id()));
  $bad=$data;$bad['amount']=$bad['amount_received']=1;card_assert(is_wp_error(woodp_card_verify($order,$provider,$bad))&&!$order->is_paid(),$provider.' rejects wrong amount');
  $bad=$data;$bad['currency']='NGN';card_assert(is_wp_error(woodp_card_verify($order,$provider,$bad)),$provider.' rejects wrong currency');
  $bad=$data;$bad['metadata']['woodp_order_id']='1';card_assert(is_wp_error(woodp_card_verify($order,$provider,$bad)),$provider.' rejects a different order');
  $bad=$data;$bad['id']=$bad['reference']='foreign';card_assert(is_wp_error(woodp_card_verify($order,$provider,$bad)),$provider.' rejects a different transaction');
  $bad=$data;$bad['status']='pending';card_assert(is_wp_error(woodp_card_verify($order,$provider,$bad)),$provider.' rejects pending payment');
  $result=woodp_card_verify($order,$provider,$data);card_assert(!is_wp_error($result)&&$order->is_paid(),$provider.' confirms verified payment');
  $notes=count(wc_get_order_notes(array('order_id'=>$order->get_id())));woodp_card_verify($order,$provider,$data);card_assert(count(wc_get_order_notes(array('order_id'=>$order->get_id())))===$notes,$provider.' repeated verification is idempotent');
  $order->update_status('cancelled');woodp_card_verify($order,$provider,$data);card_assert($order->has_status('cancelled'),$provider.' replay cannot reopen a subsequently cancelled order');
 }
 card_assert(!woodp_stripe_verify_signature('{}','t=1,v1=bad',''),'unsigned webhook rejected');
 $request=new WP_REST_Request('POST');$request->set_body('{}');card_assert(is_wp_error(woodp_handle_paystack_webhook($request)),'unsigned Paystack webhook rejected');
 if(class_exists('\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType'))card_assert(class_exists('WOODP_Card_Blocks_Integration'),'WooCommerce Checkout block adapter is registered');
 $user=get_current_user_id();wp_set_current_user(1);$_GET['page']='digages-woodp-onboarding';$connect=woodp_stripe_connect_url('test');parse_str(wp_parse_url($connect,PHP_URL_QUERY),$query);$flow=get_transient(woodp_stripe_connect_transient_key($query['state']));
 card_assert(!empty($flow['setup_return'])&&(int)$flow['user_id']===1,'Stripe setup return is bound to the initiating administrator');
 delete_transient(woodp_stripe_connect_transient_key($query['state']));delete_transient(woodp_stripe_probe_transient_key($query['site_token']));wp_set_current_user($user);unset($_GET['page']);
 echo "ALL PASS ($edition)\n";
}finally{foreach($orders as$id){$order=wc_get_order($id);if($order)$order->delete(true);}}
