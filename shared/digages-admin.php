<?php
/** Portable Digages admin tools and promotions. Bundled copies share one runtime. */
defined('ABSPATH') || exit;
if (!class_exists('Digages_Admin_Companion_V1', false)) {
final class Digages_Admin_Companion_V1 {
    private static $hosts = array();
    private static $booted = false;
    public static function register($family, $file) {
        self::$hosts[$family] = $file;
        if (self::$booted) { return; }
        self::$booted = true;
        add_action('admin_notices', array(__CLASS__, 'promotion'), 90);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'promotion_assets'), 100);
        add_action('admin_post_digages_free_tools', array(__CLASS__, 'install_tools'));
        add_action('admin_post_digages_promotion_dismiss', array(__CLASS__, 'dismiss'));
        add_action('digages_admin_offer_refresh_v1', array(__CLASS__, 'refresh_offer'));
        add_action('admin_init', array(__CLASS__, 'schedule'));
    }
    public static function assets() {
        $file = reset(self::$hosts);
        $dir = dirname($file).'/shared/';
        wp_enqueue_style('digages-admin-companion-v1', plugins_url('shared/admin.css', $file), array(), '1.0.0.'.filemtime($dir.'admin.css'));
    }
    /** Use an installed plugin's existing artwork, never a generated promo symbol. */
    public static function host_logo($file) {
        $paths=array('notice/img/logo.svg','assets/img/widgetlogo.svg','includes/admin/assets/img/widgetlogo.svg','assets/images/figwp-logo.png','assets/img/role-manager-logo.png','assets/img/logo.svg','assets/images/logo.svg','includes/img/logo.svg','assets/icon-128x128.svg','assets/icon-128x128.png','assets/icon.svg','assets/icon.png','assets/builder/logo.svg','onboarding/assets/img/svg.svg');
        foreach($paths as $path){if(is_file(dirname($file).'/'.$path)){return plugins_url($path,$file);}}
        return '';
    }
    public static function promotion_host() {
        $hosts=self::$hosts;ksort($hosts);
        $page=sanitize_key(wp_unslash($_GET['page'] ?? ''));
        $family='';
        if(strpos($page,'direct-payment')===0 && strpos($page,'direct-payments-')!==0){$family='direct-payments-wp';}
        elseif(strpos($page,'direct-payments-')===0 || $page==='digages-direct-payments' || (($_GET['section']??'')==='digages_direct_payments')){$family='direct-payments-for-woocommerce';}
        elseif(strpos($page,'dpwp-library')===0 || $page==='dpwpl-builder'){$family='direct-payments-library';}
        elseif(strpos($page,'digages_direct_invoices')===0){$family='digages-direct-invoices';}
        elseif(strpos($page,'digages-aplwoo')===0 || (($_GET['section']??'')==='digages_aplwoo_local_shipping')){$family='auto-pickup-locations-for-woocommerce';}
        elseif(strpos($page,'digages-wallet')===0){$family='digages-customer-wallet';}
        elseif(strpos($page,'digages-wp-website-monitor')===0){$family='digages-website-monitor';}
        elseif(strpos($page,'digages-rm-')===0){$family='digages-role-manager';}
        elseif(strpos($page,'digages-svg-editor')===0){$family='svg-editor';}
        if(!$family){
            // Longest match avoids selecting a parent plugin for one of its add-ons.
            $matches=array_filter(array_keys($hosts),function($key)use($page){return $page && strpos($page,$key)===0;});
            usort($matches,function($a,$b){return strlen($b)-strlen($a);});$family=$matches[0]??'';
        }
        if($family && isset($hosts[$family])){$file=$hosts[$family];return array('family'=>$family,'file'=>$file,'logo'=>self::host_logo($file));}
        // Ordinary admin pages select one branded host consistently across load order.
        foreach(array_unique(array_merge(array('direct-payments-wp','direct-payments-for-woocommerce','digages-direct-invoices'),array_keys($hosts))) as $key){
            if(isset($hosts[$key]) && ($logo=self::host_logo($hosts[$key]))){return array('family'=>$key,'file'=>$hosts[$key],'logo'=>$logo);}
        }
        $key=key($hosts);return array('family'=>$key,'file'=>$hosts[$key]??'','logo'=>'');
    }
    public static function promotion_assets() {
        $file=reset(self::$hosts);$base=dirname($file).'/shared/';$dependencies=array();
        // Reuse the stylesheet already supplying the existing configuration widget.
        if(wp_style_is('digages-notice-css_dp','enqueued')){$dependencies[]='digages-notice-css_dp';}
        else{
            wp_enqueue_style('digages-promo-notice-template',plugins_url('shared/notice-template.css',$file),array(),'1.0.0.'.filemtime($base.'notice-template.css'));
            $dependencies[]='digages-promo-notice-template';
        }
        wp_enqueue_style('digages-promo-widget-template',plugins_url('shared/notice-widget.css',$file),$dependencies,'1.0.0.'.filemtime($base.'notice-widget.css'));
    }
    public static function catalog() {
        return array(
            'direct-payments-for-woocommerce'=>array('Easy WooCommerce Payments','0.0% Transaction Fees. No API keys. 100+ Payment Methods.',true,'digages.php'),
            'direct-payments-wp'=>array('Receive Payments with Forms','Create forms to collect payments directly on your website.',false,'direct-payments.php'),
            'digages-direct-invoices'=>array('Send Invoices and Get Paid','Create invoices, request payments, automate reminders and more.',false,'digages-direct-invoices.php'),
            'digages-customer-wallet'=>array('Offer Wallets and Rewards','Let customers top up wallets and earn loyalty points in WooCommerce.',true,'digages-customer-wallet.php'),
            'digages-engraver'=>array('Offer Personalized Products','Let customers personalise products with text, images, and logos.',true,'digages-engraver.php'),
            'auto-pickup-locations-for-woocommerce'=>array('Smarter Pickup Locations','Let shoppers choose convenient pickup locations at checkout.',true,'auto-pickup-locations-for-woocommerce.php'),
            'digages-restock-alert'=>array('Bring Customers Back','Notify customers when WooCommerce products are back in stock.',true,'digages-restock-alert.php'),
            'digages-role-manager'=>array('Manage User Roles','Control WordPress roles, permissions and admin access.',false,'digages-role-manager.php'),
            'svg-editor'=>array('Edit SVG Images','Upload and change SVG colors from the WordPress Media Library.',false,'svg-editor.php'),
            'digages-website-monitor'=>array('Monitor Your Website',"Keep track of your website’s uptime, performance, cron jobs & availability.",false,'digages-website-monitor.php'),
        );
    }
    public static function eligible_tools($family, $woocommerce = null) {
        if ($woocommerce === null) { $woocommerce = class_exists('WooCommerce'); }
        $family=preg_replace('/-pro$/','',$family);
        $aliases=array('digages-monitor'=>'digages-website-monitor','buma-engraver'=>'digages-engraver','direct-payment-for-woocommerce'=>'direct-payments-for-woocommerce');
        $family=$aliases[$family] ?? $family;
        // Do not recommend WooCommerce-only tools from a general WordPress wizard.
        $catalog = self::catalog();
        $woocommerce = $woocommerce && !empty($catalog[$family][2]);
        return array_filter($catalog, function($tool,$slug) use($family,$woocommerce) {
            return $slug !== preg_replace('/-pro$/','',$family) && (!$tool[2] || $woocommerce);
        }, ARRAY_FILTER_USE_BOTH);
    }
    public static function render_tools($family, $next, $back = '') {
        if (!current_user_can('manage_options') || !isset(self::$hosts[$family])) { return; }
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        $tools = self::eligible_tools($family);
        $error = get_transient('digages_tools_error_'.get_current_user_id());
        if ($error) { delete_transient('digages_tools_error_'.get_current_user_id()); }
        echo '<section class="digages-free-tools"><h1>'.esc_html__('Do more with our free tools','direct-payments-wp').'</h1><p class="digages-tools-lead">'.esc_html__('Discover simple tools to get more out of your WordPress site. No commitment required. You can remove them anytime.','direct-payments-wp').'</p>';
        if ($error) { echo '<p class="digages-tools-error" role="alert">'.esc_html($error).'</p>'; }
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="digages_free_tools"><input type="hidden" name="family" value="'.esc_attr($family).'"><input type="hidden" name="next" value="'.esc_attr($next).'">';
        wp_nonce_field('digages_free_tools_'.$family);
        echo '<div class="digages-tools-grid">';
        foreach ($tools as $slug=>$tool) {
            $active = is_plugin_active($slug.'/'.$tool[3]) || is_plugin_active($slug.'-pro/'.$tool[3]);
            echo '<label class="digages-tool-card"><input type="checkbox" name="tools[]" value="'.esc_attr($slug).'" '.checked(true,true,false).' '.disabled($active || !current_user_can('install_plugins') || !current_user_can('activate_plugins'),true,false).'><span><strong>'.esc_html__($tool[0],'direct-payments-wp').'</strong><small>'.esc_html__($tool[1],'direct-payments-wp').'</small>'.($active?'<small class="digages-tool-installed">'.esc_html__('Already active','direct-payments-wp').'</small>':'').'</span></label>';
        }
        echo '</div><div class="digages-tools-actions">';
        if ($back) { echo '<a href="'.esc_url($back).'">'.esc_html__('Back','direct-payments-wp').'</a>'; }
        echo '<button type="submit" class="digages-tools-continue">'.esc_html__('Install selected tools and continue','direct-payments-wp').'</button><a href="'.esc_url($next).'" data-digages-tools-skip>'.esc_html__('Skip','direct-payments-wp').'</a></div><p class="digages-tools-note">'.esc_html__('Selected tools will be installed and activated from WordPress.org.','direct-payments-wp').'</p></form></section>';
    }
    public static function install_one($slug, $tool) {
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        $plugin = $slug.'/'.$tool[3];
        if (is_plugin_active($plugin) || is_plugin_active($slug.'-pro/'.$tool[3])) { return true; }
        if (!file_exists(WP_PLUGIN_DIR.'/'.$plugin)) {
            require_once ABSPATH.'wp-admin/includes/plugin-install.php';
            require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
            $api = plugins_api('plugin_information', array('slug'=>$slug,'fields'=>array('sections'=>false)));
            if (is_wp_error($api)) { return $api; }
            if (!empty($api->requires) && version_compare(get_bloginfo('version'),$api->requires,'<')) { return new WP_Error('wp_version','This tool requires a newer WordPress version.'); }
            if (!empty($api->requires_php) && version_compare(PHP_VERSION,$api->requires_php,'<')) { return new WP_Error('php_version','This tool requires a newer PHP version.'); }
            $package = $api->download_link ?? '';
            if (wp_parse_url($package,PHP_URL_HOST) !== 'downloads.wordpress.org' || wp_parse_url($package,PHP_URL_SCHEME) !== 'https') { return new WP_Error('package','A trusted WordPress.org download is unavailable.'); }
            $skin = new Automatic_Upgrader_Skin();
            $upgrader = new Plugin_Upgrader($skin);
            $installed = $upgrader->install($package);
            if (is_wp_error($installed)) { return $installed; }
            if (!$installed || !file_exists(WP_PLUGIN_DIR.'/'.$plugin)) { return new WP_Error('install','Installation could not be completed. Check filesystem access and try again.'); }
        }
        // Never activate a plugin whose declared dependencies are unavailable.
        $headers = get_plugin_data(WP_PLUGIN_DIR.'/'.$plugin, false, false);
        foreach (array_filter(array_map('trim',explode(',',$headers['RequiresPlugins'] ?? ''))) as $dependency) {
            $found = false;
            foreach (get_plugins() as $path=>$data) { if (dirname($path)===$dependency && is_plugin_active($path)) { $found=true;break; } }
            if (!$found) { return new WP_Error('dependency','Activate the required plugin first: '.$dependency); }
        }
        // Normal activation hooks create the tool's tables and defaults.
        $result = activate_plugin($plugin,'',false,false);
        if (!is_wp_error($result) && $slug==='direct-payments-for-woocommerce') {
            // Stay in the host wizard instead of redirecting into a second wizard.
            delete_option('digages_plugin_onboarding_redirect');
        }
        if (!is_wp_error($result) && $slug==='auto-pickup-locations-for-woocommerce') { delete_option('digages_aplwoo_plugin_onboarding_redirect'); }
        return is_wp_error($result) ? $result : true;
    }
    public static function install_tools() {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You cannot configure these tools.','direct-payments-wp'),'',array('response'=>403)); }
        $family = sanitize_key(wp_unslash($_POST['family'] ?? ''));
        check_admin_referer('digages_free_tools_'.$family);
        if (!isset(self::$hosts[$family])) { wp_die('Unknown setup wizard.'); }
        $next = wp_validate_redirect(esc_url_raw(wp_unslash($_POST['next'] ?? '')),admin_url());
        if (strpos($next,admin_url())!==0) { $next=admin_url(); }
        $selected = $_POST['tools'] ?? array();
        if (!is_array($selected) || array_filter($selected, function($v){return !is_string($v);})) { wp_die('Invalid tools selection.'); }
        $allowed = self::eligible_tools($family);
        $selected = array_unique(array_map('sanitize_key',wp_unslash($selected)));
        if (array_diff($selected,array_keys($allowed))) { wp_die('This tool is not available for this wizard.'); }
        if ($selected && (!current_user_can('install_plugins') || !current_user_can('activate_plugins'))) { wp_die('You cannot install and activate plugins.','',array('response'=>403)); }
        $errors = array();
        foreach ($selected as $slug) {
            $result = self::install_one($slug,$allowed[$slug]);
            if (is_wp_error($result)) { $errors[]=$allowed[$slug][0].': '.$result->get_error_message(); }
        }
        if ($errors) {
            set_transient('digages_tools_error_'.get_current_user_id(),implode(' ',$errors),300);
            $referer=wp_get_referer();
            wp_safe_redirect($referer && strpos($referer,admin_url())===0 ? $referer : $next);exit;
        }
        wp_safe_redirect($next);exit;
    }
    public static function schedule() {
        if (!current_user_can('manage_options')) { return; }
        self::promotion_ready();
        if (!wp_next_scheduled('digages_admin_offer_refresh_v1')) { wp_schedule_event(time()+60,'hourly','digages_admin_offer_refresh_v1'); }
    }
    /** Pick only the current date range; a dismissal belongs to that range. */
    public static function clean_offer($raw, $today = null) {
        if (!is_array($raw) || empty($raw['id']) || empty($raw['title']) || empty($raw['url'])) { return null; }
        $today = $today ?? wp_date('Y-m-d');
        // Upgrade a cached copy of the old December notice to the dated campaign.
        if ($raw['id']==='digages-december-2026' && empty($raw['stages'])) {
            $raw=json_decode(file_get_contents(__DIR__.'/promotion.json'),true);
        }
        $url=esc_url_raw($raw['url'],array('https'));
        $host=strtolower((string)wp_parse_url($url,PHP_URL_HOST));
        if (!in_array($host,array('digages.com','www.digages.com'),true)) { return null; }
        $start=is_string($raw['starts'] ?? null) ? $raw['starts'] : '';
        $end=is_string($raw['ends'] ?? null) ? $raw['ends'] : '';
        if ($start && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$start) || $start > $today)) { return null; }
        if ($end && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$end) || $end < $today)) { return null; }
        $period='';
        if (!empty($raw['stages'])) {
            $selected=null;
            foreach ((array)$raw['stages'] as $stage) {
                if (is_array($stage) && !empty($stage['starts']) && !empty($stage['ends']) && $stage['starts'] <= $today && $stage['ends'] >= $today) { $selected=$stage; break; }
            }
            if (!$selected) { return null; }
            $period=sanitize_key($selected['key'] ?? $selected['starts']);
            foreach (array('title','description','button','icon') as $key) { $raw[$key]=$selected[$key] ?? ''; }
        }
        $id=sanitize_key($raw['id']);if (!$id) { return null; }
        return array('id'=>$id,'dismiss_id'=>$id.($period ? '-'.$period : ''),'title'=>sanitize_text_field($raw['title']),'description'=>sanitize_text_field($raw['description'] ?? ''),'url'=>$url,'button'=>sanitize_text_field($raw['button'] ?? 'View offer'),'icon'=>sanitize_text_field($raw['icon'] ?? ''),'starts'=>$start,'ends'=>$end);
    }
    /** Give a newly installed/updated site time to finish setup before promoting. */
    public static function promotion_ready() {
        $first=(int)get_option('digages_offer_first_seen_dec2026',0);
        if (!$first) { add_option('digages_offer_first_seen_dec2026',time(),'',false); return false; }
        return time()-$first >= HOUR_IN_SECONDS;
    }
    public static function refresh_offer() {
        $response=wp_remote_get('https://digages.com/wp-json/digages-offer/v1/promotion',array('timeout'=>8,'redirection'=>2,'limit_response_size'=>16384));
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) { return; }
        $raw=json_decode(wp_remote_retrieve_body($response),true);
        $offer=self::clean_offer($raw);
        // Empty responses retire expired/disabled campaigns; errors keep the short-lived last good cache.
        if ($offer || $raw===array() || $raw===null) { set_transient('digages_admin_offer_v1',$offer ? $raw : array(),2*HOUR_IN_SECONDS); }
    }
    public static function claim_day($id) {
        global $wpdb;
        $key='digages_promotion_day_v1';$today=wp_date('Y-m-d');
        $value=get_option($key,array());
        if (($value['day'] ?? '')===$today) { return ($value['id'] ?? '')===$id; }
        $next=array('day'=>$today,'id'=>$id);
        if (!$value && add_option($key,$next,'',false)) { return true; }
        // Compare-and-swap prevents concurrent admin requests from choosing different campaigns.
        $changed=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",maybe_serialize($next),$key,maybe_serialize($value)));
        wp_cache_delete($key,'options');
        return $changed===1 || get_option($key)===$next;
    }
    public static function promotion() {
        static $rendered=false;
        if ($rendered || !current_user_can('manage_options') || wp_doing_ajax() || !self::promotion_ready()) { return; }
        $page=sanitize_key($_GET['page'] ?? '');
        if (strpos($page,'onboarding')!==false || $page==='direct-payment-setup') { return; }
        $cached=get_transient('digages_admin_offer_v1');
        if($cached===false){$cached=json_decode(file_get_contents(__DIR__.'/promotion.json'),true);}
        $offer=self::clean_offer(apply_filters('digages_admin_offer_v1',$cached));
        if (!$offer || get_user_meta(get_current_user_id(),'digages_offer_dismissed_'.$offer['dismiss_id'],true)) { return; }
        if (!self::claim_day($offer['id'])) { return; }
        $rendered=true;
        $dismiss=wp_nonce_url(add_query_arg(array('action'=>'digages_promotion_dismiss','campaign'=>$offer['dismiss_id']),admin_url('admin-post.php')),'digages_offer_dismiss_'.$offer['dismiss_id']);
        $host=self::promotion_host();
        $description=esc_html($offer['description']);
        if ($offer['id']==='digages-december-2026') {
            if (substr($offer['dismiss_id'],-5)==='25-29') { $description=str_replace('$99','<strong>$99</strong>',$description); }
            if (substr($offer['dismiss_id'],-5)==='30-31') { $description=str_replace('24 hours','<strong>24 hours</strong>',$description); }
        }
        echo '<div class="digages-plugin-notice digages-promo-widget notice" data-digages-promotion="'.esc_attr($offer['id']).'" data-digages-promotion-period="'.esc_attr($offer['dismiss_id']).'" data-digages-promotion-host="'.esc_attr($host['family']).'"><div class="digages-notice-container"><div class="digages-notice-container-item1"><div class="digages-notice-container-item1-txt2"><strong>'.($offer['icon'] ? '<span aria-hidden="true">'.esc_html($offer['icon']).'</span> ' : '').esc_html($offer['title']).'</strong></div><div>'.$description.'</div><div class="digages-notice-container-item1-btn"><a class="btn1" href="'.esc_url($offer['url']).'" target="_blank" rel="noopener noreferrer">'.esc_html($offer['button']).'</a></div></div></div><a class="digages-promo-dismiss" href="'.esc_url($dismiss).'" aria-label="'.esc_attr__('Dismiss offer','direct-payments-wp').'">&times;</a></div>';

    }
    public static function dismiss() {
        if (!current_user_can('manage_options')) { wp_die('Unauthorized.','',array('response'=>403)); }
        $id=sanitize_key(wp_unslash($_GET['campaign'] ?? ''));
        check_admin_referer('digages_offer_dismiss_'.$id);
        update_user_meta(get_current_user_id(),'digages_offer_dismissed_'.$id,1);
        wp_safe_redirect(wp_get_referer() ?: admin_url());exit;
    }
}
}
