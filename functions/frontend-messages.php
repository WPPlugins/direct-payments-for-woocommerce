<?php
/** Customer-facing copy shared by PHP rendering, AJAX validation and JavaScript. */
defined('ABSPATH') || exit;
function woodp_frontend_message_definitions() {
    static $definitions;
    if($definitions===null){$definitions=json_decode(file_get_contents(dirname(__DIR__).'/assets/json/frontend-messages.json'),true)?:array();}
    return $definitions;
}
function woodp_frontend_message_overrides() {
    static $previous=null,$map=array();
    $saved=(array)get_option('woodp_frontend_messages',array());
    if($previous===$saved){return $map;}$previous=$saved;$map=array();
    foreach(woodp_frontend_message_definitions() as$id=>$field){if(isset($saved[$id])&&is_string($saved[$id])&&$saved[$id]!==''){$map[$field['text']]=$saved[$id];}}
    return $map;
}
function woodp_save_frontend_messages($input) {
    if(!is_array($input)){return new WP_Error('messages','Invalid frontend messages.');}
    $definitions=woodp_frontend_message_definitions();$clean=array();
    foreach($input as$id=>$value){
        if(!isset($definitions[$id])){continue;}
        if(!is_string($value)){return new WP_Error('message','Enter text for each message.');}
        $value=sanitize_textarea_field($value);
        if($value===''||$value===$definitions[$id]['text']){continue;}
        $pattern='/%(?:\d+\$)?[-+0-9.]*[bcdeEfFgGosuxX]/';
        preg_match_all($pattern,$definitions[$id]['text'],$required);preg_match_all($pattern,$value,$provided);
        sort($required[0]);sort($provided[0]);
        if($required[0]!==$provided[0]||($required[0]&&strpos(preg_replace('/%%|%(?:\d+\$)?[-+0-9.]*[bcdeEfFgGosuxX]/','',$value),'%')!==false)){
            return new WP_Error('message_placeholders',sprintf(__('Keep the placeholders in this message: %s','direct-payments-for-woocommerce'),$definitions[$id]['text']));
        }
        $clean[$id]=$value;
    }
    update_option('woodp_frontend_messages',$clean,false);return true;
}
function woodp_frontend_copy_request() {return !wp_doing_cron() && (!is_admin() || wp_doing_ajax());}
add_filter('gettext',function($translated,$text,$domain){
    if($domain!=='direct-payments-for-woocommerce'||!woodp_frontend_copy_request()){return $translated;}
    $map=woodp_frontend_message_overrides();return $map[$text] ?? $translated;
},20,3);
add_filter('gettext_with_context',function($translated,$text,$context,$domain){
    if($domain!=='direct-payments-for-woocommerce'||!woodp_frontend_copy_request()){return $translated;}
    $map=woodp_frontend_message_overrides();return $map[$text] ?? $translated;
},20,4);
add_action('wp_enqueue_scripts',function(){
    $map=woodp_frontend_message_overrides();if(!$map){return;}
    wp_enqueue_script('woodp-frontend-messages',plugins_url('../assets/presentation/frontend-messages.js',__FILE__),array('wp-i18n','wp-hooks'),digages_woodp_asset_version(dirname(__DIR__).'/assets/presentation/frontend-messages.js'),true);
    wp_add_inline_script('woodp-frontend-messages','window.woodpFrontendMessages='.wp_json_encode($map,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
},5);
function woodp_render_frontend_messages_section($embedded=false) {
    echo '<section class="woodp-frontend-messages"><h2>'.esc_html__('Other frontend messages','direct-payments-for-woocommerce').'</h2><p>'.esc_html__('Customize the labels, instructions and alerts customers see in the payment popup and their payment pages. Leave a field empty to use its default message. Keep placeholders such as %s unchanged.','direct-payments-for-woocommerce').'</p>';
    if(isset($_GET['frontend_messages_saved'])){$error=get_transient('woodp_frontend_messages_error_'.get_current_user_id());delete_transient('woodp_frontend_messages_error_'.get_current_user_id());echo '<p class="woodp-messages-save-status" role="status">'.esc_html($error?:__('Messages saved.','direct-payments-for-woocommerce')).'</p>';}
    echo '<label class="woodp-message-search-label">'.esc_html__('Search messages','direct-payments-for-woocommerce').'<input type="search" data-woodp-message-search></label>';if(!$embedded){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="woodp_frontend_messages_save">';wp_nonce_field('woodp_frontend_messages_save');}
    $saved=(array)get_option('woodp_frontend_messages',array());$groups=array();foreach(woodp_frontend_message_definitions() as$id=>$field){$groups[$field['group']][$id]=$field;}
    foreach($groups as$group=>$fields){echo '<details class="woodp-message-group"><summary>'.esc_html__($group,'direct-payments-for-woocommerce').'</summary>';foreach($fields as$id=>$field){echo '<div class="woodp-message-field"><label for="woodp-message-'.esc_attr($id).'">'.esc_html($field['text']).'</label><textarea id="woodp-message-'.esc_attr($id).'" name="messages['.esc_attr($id).']" rows="2" placeholder="'.esc_attr($field['text']).'">'.esc_textarea($saved[$id]??'').'</textarea></div>';}echo '</details>';}
    if(!$embedded){echo '<button type="submit" class="button button-primary">'.esc_html__('Save changes','direct-payments-for-woocommerce').'</button></form>';}echo '</section>';
}
add_action('admin_post_woodp_frontend_messages_save',function(){
    if(!current_user_can('manage_woocommerce')){wp_die('Unauthorized.','',array('response'=>403));}
    check_admin_referer('woodp_frontend_messages_save');$result=woodp_save_frontend_messages(wp_unslash($_POST['messages']??array()));
    if(is_wp_error($result)){set_transient('woodp_frontend_messages_error_'.get_current_user_id(),$result->get_error_message(),120);}
    wp_safe_redirect(wp_nonce_url(admin_url('admin.php?page=direct-payments-messages&frontend_messages_saved=1'),'digages_direct_payments_nonce'));exit;
});
add_action('admin_enqueue_scripts',function(){if(($_GET['page']??'')!=='direct-payments-messages'){return;}wp_dequeue_script('digages-auto-all-select-js');wp_dequeue_script('digages-woodp-script-admincurrencies');foreach(array('css','js')as$type){$file=dirname(__DIR__).'/assets/presentation/frontend-messages.'.$type;$url=plugins_url('../assets/presentation/frontend-messages.'.$type,__FILE__);if($type==='css'){wp_enqueue_style('woodp-frontend-message-editor',$url,array(),digages_woodp_asset_version($file));}else{wp_enqueue_script('woodp-frontend-message-editor',$url,array(),digages_woodp_asset_version($file),true);}}},1200);
