<?php
/** WooCommerce order adapter for the DPWP gateway services and checkout component. */
defined('ABSPATH') || exit;
require_once __DIR__.'/stripe-connect.php';
require_once __DIR__.'/card-gateway-blocks.php';
function woodp_admin_link($page,$args=array()){return add_query_arg(array_merge(array('page'=>$page),$args),admin_url('admin.php'));}
function woodp_methods_post_text($key){return sanitize_text_field(wp_unslash($_POST[$key]??''));}
function woodp_card_settings($provider){return (array)get_option('woodp_'.$provider.'_settings',array());}
function woodp_card_gateway_added($provider) {
    if (get_option('woodp_' . $provider . '_method_options', array())) {
        return true;
    }
    if ($provider === 'stripe') {
        return woodp_stripe_is_configured('live') || woodp_stripe_is_configured('test');
    }
    $settings = woodp_card_settings('paystack');
    return (!empty($settings['public_live']) && !empty($settings['secret_live']))
        || (!empty($settings['public_test']) && !empty($settings['secret_test']));
}
function woodp_card_country_allowed($provider){
    $options=(array)get_option('woodp_'.$provider.'_method_options',array());$countries=$options['countries']??array('all');
    $country=WC()->customer?WC()->customer->get_billing_country():'';
    return in_array('all',$countries,true)||in_array($country,$countries,true);
}
function woodp_paystack_request($mode,$path,$params=null,$override_secret=''){
    $settings=woodp_card_settings('paystack');$secret=$override_secret?:($settings['secret_'.$mode]??'');
    if(!$secret)return new WP_Error('connection',__('Connect Paystack first.','direct-payments-for-woocommerce'));
    $args=array('method'=>$params===null?'GET':'POST','timeout'=>30,'redirection'=>0,'headers'=>array('Authorization'=>'Bearer '.$secret,'Content-Type'=>'application/json'));
    if($params!==null)$args['body']=wp_json_encode($params);
    $response=wp_remote_request('https://api.paystack.co/'.ltrim($path,'/'),$args);
    if(is_wp_error($response))return $response;
    $data=json_decode(wp_remote_retrieve_body($response),true);
    if(wp_remote_retrieve_response_code($response)!==200||empty($data['status']))return new WP_Error('paystack',sanitize_text_field($data['message']??__('Paystack could not complete the request.','direct-payments-for-woocommerce')));
    return $data['data'];
}
add_action('wp_ajax_woodp_test_paystack',function(){
    if(!current_user_can('manage_woocommerce'))wp_send_json_error(array('message'=>__('Unauthorized.','direct-payments-for-woocommerce')),403);
    check_ajax_referer('woodp_card_settings','_wpnonce');$mode=woodp_methods_post_text('mode')==='live'?'live':'test';$secret=woodp_methods_post_text('secret');
    if($secret==='******')$secret='';
    if($secret&&!preg_match('/^sk_'.$mode.'_[a-zA-Z0-9]+$/D',$secret))wp_send_json_error(array('message'=>__('The secret key does not match this mode.','direct-payments-for-woocommerce')),400);
    $result=woodp_paystack_request($mode,'balance',null,$secret);
    if(is_wp_error($result))wp_send_json_error(array('message'=>$result->get_error_message()),400);
    wp_send_json_success(array('message'=>__('Your Paystack account is connected.','direct-payments-for-woocommerce')));
});
function woodp_card_order($id){
    $order=wc_get_order(absint($id));
    if(!$order)wp_send_json_error(array('message'=>__('Order not found.','direct-payments-for-woocommerce')),404);
    digages_require_order_access($order);
    if(!in_array($order->get_payment_method(),array('woodp_stripe','woodp_paystack'),true))wp_send_json_error(array('message'=>__('Invalid order payment method.','direct-payments-for-woocommerce')),409);
    return $order;
}
function woodp_card_expected_amount($order){return woodp_stripe_minor_amount($order->get_total(),$order->get_currency());}
function woodp_card_verify($order,$provider,$data){
    if(is_wp_error($data))return $data;
    if(is_string($data['metadata']??null))$data['metadata']=json_decode($data['metadata'],true)?:array();
    $stripe=$provider==='stripe';
    $reference=$stripe?($data['id']??''):($data['reference']??'');
    $expected=(string)$order->get_meta('_woodp_'.$provider.'_reference');
    if(!$expected||!hash_equals($expected,(string)$reference)||($data['status']??'')!==($stripe?'succeeded':'success')||
       (int)($stripe?($data['amount_received']??0):($data['amount']??0))!==woodp_card_expected_amount($order)||
       strtoupper((string)($data['currency']??''))!==strtoupper($order->get_currency())||
       (string)($data['metadata']['woodp_order_id']??'')!==(string)$order->get_id()){
        return new WP_Error('verification',__('The payment has not been verified for this order.','direct-payments-for-woocommerce'));
    }
    $resource='order_'.$order->get_id();$lock=digages_woodp_acquire_workflow_lock($resource);
    if(!$lock)return new WP_Error('busy',__('This order is being updated. Please retry.','direct-payments-for-woocommerce'));
    try{
        $order->get_data_store()->read($order);
        if($order->get_meta('_woodp_card_verified_reference')!==$reference){
            if($order->has_status(array('cancelled','refunded')))return new WP_Error('state',__('This order can no longer be confirmed automatically.','direct-payments-for-woocommerce'));
            $order->update_meta_data('_woodp_card_verified_reference',$reference);
            if(!$order->is_paid()){
                if(!$order->payment_complete($reference)){$order->delete_meta_data('_woodp_card_verified_reference');$order->save();return new WP_Error('save',__('The payment could not be saved. Please retry.','direct-payments-for-woocommerce'));}
                $order->add_order_note(sprintf(__('Payment verified through %s.','direct-payments-for-woocommerce'),ucfirst($provider)));
            }else $order->save();
        }
        return array('redirect'=>$order->get_checkout_order_received_url(),'confirmation'=>__('Payment confirmed!','direct-payments-for-woocommerce'));
    }finally{digages_woodp_release_workflow_lock($resource,$lock);}
}
function woodp_card_prepare($order){
    $resource='order_'.$order->get_id();$lock=digages_woodp_acquire_workflow_lock($resource);
    if(!$lock)return new WP_Error('busy',__('This order is being updated. Please retry.','direct-payments-for-woocommerce'));
    try{$order->get_data_store()->read($order);return woodp_card_prepare_locked($order);}
    finally{digages_woodp_release_workflow_lock($resource,$lock);}
}
function woodp_card_prepare_locked($order){
    $provider=$order->get_payment_method()==='woodp_stripe'?'stripe':'paystack';
    if($order->is_paid())return new WP_Error('paid',__('This order is already paid.','direct-payments-for-woocommerce'));
    if(!$order->needs_payment())return new WP_Error('order',__('This order cannot accept payment.','direct-payments-for-woocommerce'));
    $mode=$provider==='stripe'?woodp_stripe_get_mode():get_option('woodp_paystack_mode','test');
    $amount=woodp_card_expected_amount($order);$currency=$order->get_currency();
    if($amount<1)return new WP_Error('amount',__('Enter a positive payment amount.','direct-payments-for-woocommerce'));
    $fingerprint=hash('sha256',$order->get_id().'|'.$mode.'|'.$amount.'|'.$currency);
    $return=add_query_arg('woodp_card_return',1,$order->get_checkout_payment_url(true));
    if($provider==='stripe'){
        $credentials=woodp_stripe_get_credentials($mode);
        $params=array('amount'=>$amount,'currency'=>strtolower($currency),'payment_method_types'=>array('card'),'metadata'=>array('woodp_order_id'=>(string)$order->get_id()));
        $intent=woodp_stripe_api_request($mode,'POST','payment_intents',$params,array('Idempotency-Key'=>'woodp-'.$fingerprint));
        if(is_wp_error($intent))return $intent;
        $order->update_meta_data('_woodp_stripe_reference',$intent['id']);
        $result=array('clientSecret'=>$intent['client_secret'],'publishableKey'=>$credentials['publishable_key']);
    }else{
        if(!in_array($currency,array('NGN','GHS','ZAR','KES','USD'),true))return new WP_Error('currency',__('This currency is not supported by Paystack.','direct-payments-for-woocommerce'));
        $cached=$order->get_meta('_woodp_paystack_checkout');
        if(is_array($cached)&&($cached['fingerprint']??'')===$fingerprint){$result=array('authorizationUrl'=>$cached['url']);}
        else{
            $reference='woodp-'.$order->get_id().'-'.wp_generate_password(20,false,false);
            $payment=woodp_paystack_request($mode,'transaction/initialize',array('email'=>$order->get_billing_email(),'amount'=>$amount,'currency'=>$currency,'reference'=>$reference,'callback_url'=>$return,'metadata'=>array('woodp_order_id'=>(string)$order->get_id())));
            if(is_wp_error($payment))return $payment;
            $url=esc_url_raw($payment['authorization_url']??'');
            if(wp_parse_url($url,PHP_URL_SCHEME)!=='https'||wp_parse_url($url,PHP_URL_HOST)!=='checkout.paystack.com')return new WP_Error('url',__('Paystack returned an invalid checkout URL.','direct-payments-for-woocommerce'));
            $order->update_meta_data('_woodp_paystack_reference',$reference);$order->update_meta_data('_woodp_paystack_checkout',array('fingerprint'=>$fingerprint,'url'=>$url));$result=array('authorizationUrl'=>$url);
        }
    }
    $order->update_meta_data('_woodp_card_mode',$mode);$order->save();
    return array_merge($result,array('amount'=>(float)$order->get_total(),'currency'=>$currency,'email'=>$order->get_billing_email(),'name'=>$order->get_formatted_billing_full_name(),'returnUrl'=>$return));
}
foreach(array('woodp_card_prepare','woodp_card_confirm') as $action){add_action('wp_ajax_'.$action,'woodp_card_ajax');add_action('wp_ajax_nopriv_'.$action,'woodp_card_ajax');}
function woodp_card_ajax(){
    check_ajax_referer('woodp_card','nonce');$order=woodp_card_order($_POST['order_id']??0);
    if(($_POST['action']??'')==='woodp_card_prepare')$result=woodp_card_prepare($order);
    else{
        $provider=$order->get_payment_method()==='woodp_stripe'?'stripe':'paystack';$mode=$order->get_meta('_woodp_card_mode')?:'test';$reference=$order->get_meta('_woodp_'.$provider.'_reference');
        $data=$provider==='stripe'?woodp_stripe_api_request($mode,'GET','payment_intents/'.rawurlencode($reference)):woodp_paystack_request($mode,'transaction/verify/'.rawurlencode($reference));
        $result=woodp_card_verify($order,$provider,$data);
    }
    if(is_wp_error($result))wp_send_json_error(array('message'=>$result->get_error_message()),409);
    wp_send_json_success($result);
}
function woodp_handle_stripe_webhook(WP_REST_Request $request){
    $mode=$request['mode']==='live'?'live':'test';$payload=$request->get_body();
    if(!woodp_stripe_verify_signature($payload,$request->get_header('stripe-signature'),get_option(woodp_stripe_webhook_option('secret',$mode),'')))return new WP_Error('signature','Invalid signature',array('status'=>400));
    $event=json_decode($payload,true);$data=$event['data']['object']??array();
    if(($event['type']??'')==='payment_intent.succeeded'){
        $order=wc_get_order(absint($data['metadata']['woodp_order_id']??0));
        if($order&&$order->get_payment_method()==='woodp_stripe'&&$order->get_meta('_woodp_card_mode')===$mode){$result=woodp_card_verify($order,'stripe',$data);if(is_wp_error($result))return new WP_Error('verification',$result->get_error_message(),array('status'=>409));}
    }
    return rest_ensure_response(array('received'=>true));
}
add_action('rest_api_init',function(){register_rest_route('direct-payments-for-woocommerce/v1','/paystack-webhook',array('methods'=>'POST','permission_callback'=>'__return_true','callback'=>'woodp_handle_paystack_webhook'));});
function woodp_handle_paystack_webhook(WP_REST_Request $request){
    $payload=$request->get_body();$signature=$request->get_header('x-paystack-signature');$settings=woodp_card_settings('paystack');$signed_mode='';
    foreach(array('test','live')as$mode){$secret=$settings['secret_'.$mode]??'';if($secret&&$signature&&hash_equals(hash_hmac('sha512',$payload,$secret),$signature)){$signed_mode=$mode;break;}}
    if(!$signed_mode)return new WP_Error('signature','Invalid signature',array('status'=>400));
    $event=json_decode($payload,true);if(($event['event']??'')!=='charge.success')return rest_ensure_response(array('received'=>true));
    $data=$event['data']??array();$metadata=is_string($data['metadata']??null)?json_decode($data['metadata'],true):($data['metadata']??array());
    $order=wc_get_order(absint($metadata['woodp_order_id']??0));
    if($order&&$order->get_payment_method()==='woodp_paystack'&&$order->get_meta('_woodp_card_mode')===$signed_mode){
        $reference=$order->get_meta('_woodp_paystack_reference');
        if(!$reference||!hash_equals($reference,(string)($data['reference']??'')))return new WP_Error('reference','Invalid reference',array('status'=>409));
        $verified=woodp_paystack_request($signed_mode,'transaction/verify/'.rawurlencode($reference));$result=woodp_card_verify($order,'paystack',$verified);
        if(is_wp_error($result))return new WP_Error('verification',$result->get_error_message(),array('status'=>409));
    }
    return rest_ensure_response(array('received'=>true));
}
add_action('woocommerce_cart_calculate_fees',function($cart){
    if(!DIGAGES_DIRECT_PAYMENTS_IS_PRO||!WC()->session)return;
    $chosen=WC()->session->get('chosen_payment_method');if(!in_array($chosen,array('woodp_stripe','woodp_paystack'),true))return;
    $provider=substr($chosen,6);$options=(array)get_option('woodp_'.$provider.'_method_options',array());
    $fees=digages_woodp_record_fee_amounts(array('account'=>$options),$cart->get_cart_contents_total());
    if(array_sum($fees)>0)$cart->add_fee(sprintf(__('%s payment fee','direct-payments-for-woocommerce'),ucfirst($provider)),array_sum($fees),false);
},25);
add_action('plugins_loaded',function(){
    if(!class_exists('WC_Payment_Gateway'))return;
    class WC_Gateway_WOODP_Stripe extends WC_Payment_Gateway {
        public function __construct(){
            $this->id='woodp_stripe';$this->method_title='Stripe · Direct Payments';$this->title='Stripe';$this->description=__('Pay securely by card.','direct-payments-for-woocommerce');$this->has_fields=false;
            $this->enabled=get_option('woodp_stripe_enabled',0)?'yes':'no';$this->supports=array('products');
            add_action('woocommerce_receipt_'.$this->id,array($this,'receipt_page'));
        }
        public function is_available(){return parent::is_available()&&woodp_stripe_is_configured()&&woodp_card_country_allowed('stripe');}
        public function process_payment($order_id){$order=wc_get_order($order_id);return array('result'=>'success','redirect'=>$order->get_checkout_payment_url(true));}
        public function receipt_page($order_id){woodp_card_receipt($order_id,'stripe');}
        public function admin_options(){echo '<p><a class="button" href="'.esc_url(woodp_admin_link('direct-payments-gateways')).'">'.esc_html__('Manage payment methods','direct-payments-for-woocommerce').'</a></p>';}
    }
    class WC_Gateway_WOODP_Paystack extends WC_Gateway_WOODP_Stripe {
        public function __construct(){parent::__construct();remove_action('woocommerce_receipt_woodp_stripe',array($this,'receipt_page'));$this->id='woodp_paystack';$this->method_title='Paystack · Direct Payments';$this->title='Paystack';$this->enabled=get_option('woodp_paystack_enabled',0)?'yes':'no';add_action('woocommerce_receipt_'.$this->id,array($this,'receipt_page'));}
        public function is_available(){ $settings=woodp_card_settings('paystack');$mode=get_option('woodp_paystack_mode','test');return $this->enabled==='yes'&&!empty($settings['public_'.$mode])&&!empty($settings['secret_'.$mode])&&in_array(get_woocommerce_currency(),array('NGN','GHS','ZAR','KES','USD'),true)&&woodp_card_country_allowed('paystack');}
        public function receipt_page($order_id){woodp_card_receipt($order_id,'paystack');}
    }
    add_filter('woocommerce_payment_gateways',function($gateways){$gateways[]='WC_Gateway_WOODP_Stripe';$gateways[]='WC_Gateway_WOODP_Paystack';return $gateways;});
},30);
function woodp_card_receipt($order_id,$provider){
    $order=wc_get_order($order_id);if(!$order)return;
    $key=sanitize_text_field(wp_unslash($_GET['key']??''));
    if(!((get_current_user_id()>0&&(int)$order->get_customer_id()===get_current_user_id())||($key!==''&&hash_equals($order->get_order_key(),$key))))return;
    echo '<button type="button" class="button" data-woodp-card-open>'.esc_html__('Pay now','direct-payments-for-woocommerce').'</button>';
    $url=plugin_dir_url(dirname(__DIR__).'/digages.php');$base=dirname(__DIR__);
    wp_enqueue_script('woodp-card-dialog',$url.'assets/checkout-preview/dialog.js',array('woodp-checkout-view'),digages_woodp_asset_version($base.'/assets/checkout-preview/dialog.js'),true);
    wp_enqueue_script('woodp-stripe-ui',$url.'assets/checkout-preview/stripe.js',array(),digages_woodp_asset_version($base.'/assets/checkout-preview/stripe.js'),true);
    $deps=array('woodp-card-dialog','woodp-stripe-ui');if($provider==='stripe'){wp_enqueue_script('woodp-stripe-js','https://js.stripe.com/v3/',array(),null,true);$deps[]='woodp-stripe-js';}
    wp_enqueue_script('woodp-card-payment',$url.'assets/presentation/card-payment.js',$deps,digages_woodp_asset_version($base.'/assets/presentation/card-payment.js'),true);
    wp_localize_script('woodp-card-payment','woodpCardPayment',array('provider'=>$provider,'orderId'=>$order_id,'orderKey'=>$order->get_order_key(),'ajaxUrl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('woodp_card'),'labels'=>woodp_checkout_labels(),'theme'=>woodp_popup_appearance_variables(),'returned'=>!empty($_GET['woodp_card_return'])));
}
add_action('admin_menu',function(){add_submenu_page(null,'Payment Gateways','Payment Gateways','manage_woocommerce','direct-payments-gateways','woodp_card_settings_page');});
function woodp_card_settings_page(){
    if(!current_user_can('manage_woocommerce'))return;
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
        check_admin_referer('woodp_card_settings');
        $provider=woodp_methods_post_text('provider');
        if(!in_array($provider,array('stripe','paystack'),true))wp_die('Invalid provider.');
        $result=$provider==='stripe'?woodp_store_stripe_settings(woodp_methods_post_text('stripe_mode')==='live'?'live':'test',!empty($_POST['stripe_enabled'])):array('type'=>'success','message'=>__('Payment method saved.','direct-payments-for-woocommerce'));
        $settings=woodp_card_settings('paystack');$valid=true;
        if($provider==='paystack')foreach(array('test','live')as$mode)foreach(array('public'=>'pk','secret'=>'sk')as$key=>$prefix){$value=woodp_methods_post_text($key.'_'.$mode);if($value!==''&&$value!=='******'){if(!preg_match('/^'.$prefix.'_'.$mode.'_[a-zA-Z0-9]+$/D',$value))$valid=false;else $settings[$key.'_'.$mode]=$value;}}
        if($valid&&$provider==='paystack'){update_option('woodp_paystack_settings',$settings,false);update_option('woodp_paystack_enabled',!empty($_POST['paystack_enabled'])?1:0,false);update_option('woodp_paystack_mode',woodp_methods_post_text('paystack_mode')==='live'?'live':'test');}
        if($valid&&$result['type']!=='error')update_option('woodp_'.$provider.'_method_options',array_merge(array('fees'=>digages_woodp_sanitize_fees(),'countries'=>digages_woodp_post_countries(),'checkout_description'=>wp_kses_post(wp_unslash($_POST['checkout_description']??'')),'checkout_logo'=>esc_url_raw(wp_unslash($_POST['checkout_logo']??'')),'logo_name'=>woodp_methods_post_text('logo_name'),'logo_size'=>absint($_POST['logo_size']??0),'logo_placement'=>woodp_methods_post_text('logo_placement')==='checkout'?'checkout':'default'),digages_woodp_submitted_logo_fields()),false);
        echo '<div class="notice notice-'.($valid&&$result['type']!=='error'?'success':'error').'"><p>'.esc_html($valid?$result['message']:__('The Paystack keys do not match their mode.','direct-payments-for-woocommerce')).'</p></div>';
    }
    echo '<div class="wrap"><h1>'.esc_html__('Payment Gateways','direct-payments-for-woocommerce').'</h1>';
    foreach(array('stripe'=>'Stripe','paystack'=>'Paystack')as$provider=>$label)echo '<p><a class="button" href="'.esc_url(woodp_admin_link('direct-payments-gateways',array('provider'=>$provider))).'">'.esc_html($label).'</a></p>';
    echo '</div>';require dirname(__DIR__).'/presentation/gateway-editor.php';
}
add_action('admin_enqueue_scripts',function(){
    if(($_GET['page']??'')!=='direct-payments-gateways')return;
    $url=plugin_dir_url(dirname(__DIR__).'/digages.php');$base=dirname(__DIR__);wp_enqueue_media();
    wp_enqueue_style('woodp-card-editor-base',$url.'onboarding/assets/css/popup.css',array(),digages_woodp_asset_version());
    wp_enqueue_style('woodp-card-editor-host',$url.'assets/presentation/methods.css',array('woodp-card-editor-base'),digages_woodp_asset_version($base.'/assets/presentation/methods.css'));
    wp_enqueue_style('woodp-card-editor',$url.'assets/css/payment-method-dialog.css',array('woodp-card-editor-host'),digages_woodp_asset_version($base.'/assets/css/payment-method-dialog.css'));
    wp_enqueue_style('woodp-card-icons',$url.'assets/css/phosphoricons/regular/style.css',array(),digages_woodp_asset_version());
    wp_enqueue_script('woodp-method-logos',$url.'assets/presentation/method-logos.js',array(),digages_woodp_asset_version($base.'/assets/presentation/method-logos.js'),true);
    wp_enqueue_script('woodp-card-editor',$url.'assets/presentation/gateway-editor.js',array('media-views','woodp-method-logos'),digages_woodp_asset_version($base.'/assets/presentation/gateway-editor.js'),true);
    wp_enqueue_script('woodp-card-logo-library',$url.'assets/presentation/logos.js',array('woodp-card-editor'),digages_woodp_asset_version($base.'/assets/presentation/logos.js'),true);
},1100);
