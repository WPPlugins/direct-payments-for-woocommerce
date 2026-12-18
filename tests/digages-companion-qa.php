<?php
if (!defined('HOUR_IN_SECONDS')) define('HOUR_IN_SECONDS', 3600);
if (!function_exists('plugins_url')) { function plugins_url($path = '', $plugin = '') { return 'https://example.test/wp-content/plugins/' . basename(dirname($plugin)) . '/' . ltrim($path, '/'); } }

/** Isolated regression fixtures: no live database, authentication, installations or network. */
if (PHP_SAPI !== 'cli') { exit; }
$root=dirname(__DIR__,2);
$tmp=sys_get_temp_dir().DIRECTORY_SEPARATOR.'digages-qa-'.bin2hex(random_bytes(6));
mkdir($tmp.'/wp-admin/includes',0700,true);
file_put_contents($tmp.'/wp-admin/includes/plugin.php','<?php // Test stub.');
define('ABSPATH',$tmp.'/');
define('JSON_FIXTURE',true);
$GLOBALS['opts']=array();$GLOBALS['hooks']=array();$GLOBALS['day']='2026-12-09';$GLOBALS['offer']=array();
function add_action($hook,$callback,$priority=10){$GLOBALS['hooks'][$hook][]=$callback;}
function add_filter($hook,$callback,$priority=10,$args=1){}
function sanitize_hex_color($x){return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i',$x)?$x:null;}
function is_wp_error($x){return $x instanceof WP_Error;}
class WP_Error {}
function selected($value,$comparison=true,$echo=true){$result=$value==$comparison?'selected="selected"':'';if($echo)echo $result;return $result;}
function digages_payment_evidence_settings(){return array('screenshots'=>true,'reference'=>true);}
function digages_direct_payments_page_content(){echo '<nav><a href="?page=direct-payments-messages">Messages</a></nav>';}
function current_user_can($cap){return true;}
function is_plugin_active($plugin){return false;}
function get_current_user_id(){return 1;}
function get_transient($key){return $key==='digages_admin_offer_v1'?$GLOBALS['offer']:false;}
function delete_transient($key){}
function wp_doing_ajax(){return false;}
function wp_date($format){return $GLOBALS['day'];}
function get_option($key,$default=false){return $GLOBALS['opts'][$key]??$default;}
function add_option($key,$value,$deprecated='',$autoload=false){if(array_key_exists($key,$GLOBALS['opts']))return false;$GLOBALS['opts'][$key]=$value;return true;}
function wp_cache_delete($key,$group){}
function maybe_serialize($value){return serialize($value);}
function get_user_meta($id,$key,$single){return false;}
function apply_filters($name,$value){return $value;}
function sanitize_key($x){return preg_replace('/[^a-z0-9_-]/','',strtolower((string)$x));}
function sanitize_text_field($x){return trim(strip_tags($x));}
function wp_unslash($x){return $x;}
function esc_html($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
function esc_attr($x){return esc_html($x);}
function __($x,$domain=''){return $x;}
function esc_html__($x,$domain=''){return esc_html($x);}
function esc_attr__($x,$domain=''){return esc_attr($x);}
function esc_html_e($x,$domain=''){echo esc_html($x);}
function esc_attr_e($x,$domain=''){echo esc_attr($x);}
function esc_url($x){return esc_attr($x);}
function esc_url_raw($x,$protocols=array()){return filter_var($x,FILTER_VALIDATE_URL)?$x:'';}
function wp_parse_url($x,$component=-1){return parse_url($x,$component);}
function admin_url($path=''){return 'http://localhost/smetest/wp-admin/'.$path;}
function wp_nonce_field($action){echo '<input type="hidden" name="_wpnonce" value="fixture">';}
function wp_nonce_url($url,$action){return $url.'&_wpnonce=fixture';}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function checked($value,$comparison=true,$echo=true){$result=$value==$comparison?'checked="checked"':'';if($echo)echo $result;return $result;}
function disabled($value,$comparison=true,$echo=true){$result=$value==$comparison?'disabled="disabled"':'';if($echo)echo $result;return $result;}
function wp_json_encode($x,$flags=0){return json_encode($x,$flags);}
function digages_dpwp_countries(){return array('NG'=>'Nigeria','US'=>'United States','GB'=>'United Kingdom');}
function woodp_library_methods_logo_catalog(){return array_map(function($x){return array('id'=>$x[0],'name'=>$x[1],'countries'=>$x[2],'url'=>'data:image/svg+xml,%3Csvg%20xmlns=%22http://www.w3.org/2000/svg%22%20width=%2240%22%20height=%2220%22%3E%3C/svg%3E');},array(array('ng','Nigeria Bank',array('NG')),array('us','USA Bank',array('US')),array('gb','UK Bank',array('GB')),array('world','World Bank',array())));}
function dpwp_logo($name){return '<span>'.esc_html($name).'</span>';}
function dpwp_stripe_get_mode(){return 'test';}
function dpwp_stripe_is_configured(){return true;}
function dpwp_paystack_credentials(){return array('mode'=>'live');}
function dpwp_paystack_configured(){return false;}
class FixtureDB {
 public $options='options'; private $params;
 function prepare($query,...$args){$this->params=$args;return $query;}
 function query($query){list($next,$key,$before)=$this->params;if(serialize(get_option($key))!==$before)return 0;$GLOBALS['opts'][$key]=unserialize($next);return 1;}
}
$wpdb=new FixtureDB();
class WooCommerce {}
function expect($value,$label){if(!$value)throw new RuntimeException($label);fwrite(STDERR,"PASS ".$label.PHP_EOL);}
try {
 require $root.'/direct-payments-for-woocommerce/shared/digages-admin.php';
 foreach(array('direct-payments-for-woocommerce','direct-payments-wp','digages-direct-invoices','svg-editor','digages-monitor') as $family){Digages_Admin_Companion_V1::register($family,$root.'/'.$family.'/fixture.php');}
 expect(count($GLOBALS['hooks']['admin_notices'])===1,'One promotion hook after five plugin registrations');
 $catalog=Digages_Admin_Companion_V1::catalog();
 expect(count($catalog)===10,'All ten published tools in catalog');
 foreach($catalog as $slug=>$tool){$eligible=Digages_Admin_Companion_V1::eligible_tools($slug,true);expect(!isset($eligible[$slug]),'Self excluded: '.$slug);}
 expect(count(Digages_Admin_Companion_V1::eligible_tools('direct-payments-for-woocommerce',true))===9,'WooCommerce host: nine other tools');
 expect(count(Digages_Admin_Companion_V1::eligible_tools('direct-payments-wp',true))===4,'General WP host: four other non-WooCommerce tools');
 foreach(array('direct-payments-wp','direct-payments-for-woocommerce','digages-monitor','svg-editor') as $family){foreach(Digages_Admin_Companion_V1::eligible_tools($family,false) as $tool){expect(!$tool[2],'WooCommerce absent: no dependency in '.$family);}}
 expect(!isset(Digages_Admin_Companion_V1::eligible_tools('direct-payment-for-woocommerce',true)['direct-payments-for-woocommerce']),'Legacy Woo slug excluded');
 expect(!isset(Digages_Admin_Companion_V1::eligible_tools('digages-monitor',true)['digages-website-monitor']),'Monitor alias excluded');
 $offer=array('id'=>'qa-a','title'=>'Fixture offer','description'=>'Synthetic campaign','url'=>'https://digages.com/','button'=>'View offer');
 $GLOBALS['offer']=$offer;
 $GLOBALS['opts']['digages_offer_first_seen_dec2026']=time()-HOUR_IN_SECONDS-1;
 ob_start();Digages_Admin_Companion_V1::promotion();Digages_Admin_Companion_V1::promotion();$promo=ob_get_clean();
 expect(substr_count($promo,'data-digages-promotion=')===1,'Only one banner renders on a page');
 expect(Digages_Admin_Companion_V1::claim_day('qa-a'),'Same offer retained on the same day');
 expect(!Digages_Admin_Companion_V1::claim_day('qa-b'),'Different offer suppressed on the same day');
 $GLOBALS['day']='2026-12-10';expect(Digages_Admin_Companion_V1::claim_day('qa-b'),'Next day permits a new campaign');
 ob_start();Digages_Admin_Companion_V1::render_tools('direct-payments-for-woocommerce',admin_url('admin.php?page=finish'));$woo=ob_get_clean();
 ob_start();Digages_Admin_Companion_V1::render_tools('direct-payments-wp',admin_url('admin.php?page=finish'));$dpwp=ob_get_clean();
 ob_start();Digages_Admin_Companion_V1::render_tools('svg-editor',admin_url('upload.php?page=digages-svg-editor'));$svg=ob_get_clean();
 $countries=digages_dpwp_countries();ob_start();require $root.'/direct-payments-for-woocommerce/presentation/logo-library.php';$logo=ob_get_clean();
 $records=array();$config=array();ob_start();require $root.'/direct-payments-wp/admin/settings/payment-method-list.php';$gateways=ob_get_clean();
 define('DIGAGES_DIRECT_PAYMENTS_IS_PRO',true);
 require $root.'/direct-payments-for-woocommerce-pro/functions/popup-customize.php';
 $_GET=array('_wpnonce'=>'fixture');
 ob_start();woodp_render_popup_customize();$customize=ob_get_clean();
 expect(strpos($customize,'data-popup-preferences')!==false&&strpos($customize,'data-popup-appearance')!==false,'Customize page renders preferences and appearance');
 echo json_encode(array('customize'=>$customize,'woo'=>$woo,'dpwp'=>$dpwp,'svg'=>$svg,'promo'=>$promo,'logo'=>$logo,'gateways'=>$gateways),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
} finally {unlink($tmp.'/wp-admin/includes/plugin.php');rmdir($tmp.'/wp-admin/includes');rmdir($tmp.'/wp-admin');rmdir($tmp);}
