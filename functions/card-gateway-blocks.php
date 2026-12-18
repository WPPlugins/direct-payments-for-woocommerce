<?php
/** Native WooCommerce Checkout block registration for the two gateway adapters. */
defined('ABSPATH') || exit;
add_action('woocommerce_blocks_loaded',function(){
    if(!class_exists('\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType'))return;
    class WOODP_Card_Blocks_Integration extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
        private $provider;
        public function __construct($provider){$this->provider=$provider;$this->name='woodp_'.$provider;}
        public function initialize(){}
        public function is_active(){
            if(!get_option($this->name.'_enabled',0))return false;
            if($this->provider==='stripe')return woodp_stripe_is_configured();
            $mode=get_option('woodp_paystack_mode','test');$settings=woodp_card_settings('paystack');return !empty($settings['public_'.$mode])&&!empty($settings['secret_'.$mode]);
        }
        public function get_payment_method_script_handles(){
            $file=dirname(__DIR__).'/assets/presentation/card-blocks.js';
            wp_register_script('woodp-card-blocks',plugins_url('../assets/presentation/card-blocks.js',__FILE__),array('wc-blocks-registry','wc-settings','wp-element'),digages_woodp_asset_version($file),true);return array('woodp-card-blocks');
        }
        public function get_payment_method_data(){
            $options=(array)get_option($this->name.'_method_options',array());
            return array('title'=>ucfirst($this->provider),'icon'=>digages_woodp_logo_for_placement($options,'default'),'description'=>__('Continue to secure payment.','direct-payments-for-woocommerce'),'countries'=>$options['countries']??array('all'),'currencies'=>$this->provider==='paystack'?array('NGN','GHS','ZAR','KES','USD'):array(),'supports'=>array('products'));
        }
    }
    add_action('woocommerce_blocks_payment_method_type_registration',function($registry){foreach(array('stripe','paystack')as$provider)$registry->register(new WOODP_Card_Blocks_Integration($provider));});
});
