<?php
if (!defined('ABSPATH')) { exit; }
$templates = woodp_library_manual_methods();
foreach(array('stripe'=>'Stripe','paystack'=>'Paystack') as $provider=>$label){$templates[]=array('id'=>$provider,'name'=>$label,'type'=>'automatic','countries'=>array(),'region'=>'Global','logo_url'=>plugins_url('../assets/img/payment-logos/'.($provider==='paystack'?'paystack-icon':$provider).'.svg',__FILE__));}
$featured = array('stripe','zelle','gcash','opay','usdt','paystack','mtn-momo','mtn','airtel-money','mpesa','cashapp','cash-app','venmo','wise');
usort($templates, static function($a,$b) use($featured) {
    $a_rank = array_search($a['id'],$featured,true);
    $b_rank = array_search($b['id'],$featured,true);
    return ($a_rank === false ? 100 : $a_rank) <=> ($b_rank === false ? 100 : $b_rank);
});
$labels = array('bank'=>'Bank Accounts','mobile'=>'Mobile Money','p2p'=>'Peer-to-Peer Platforms','crypto'=>'Crypto','automatic'=>'Gateways');
$badges = array('bank'=>'Bank Account','mobile'=>'Mobile Money','p2p'=>'Peer-to-Peer','crypto'=>'Crypto','automatic'=>'Gateway');
$icons = array('bank'=>'bank','mobile'=>'device-mobile','p2p'=>'users-three','crypto'=>'graph','automatic'=>'credit-card');
$counts = array_fill_keys(array_keys($labels), 0);
foreach ($templates as $template) { $counts[$template['type']]++; }
$imports = array();
$countries = WC()->countries->get_countries();
?>
<div id="woodp-method-chooser" class="dpwp-method-chooser">
    <div class="dpwp-method-chooser-layout">
        <nav class="dpwp-method-categories" aria-label="<?php esc_attr_e('Payment method categories','direct-payments-for-woocommerce'); ?>">
            <button type="button" data-woodp-method-filter="all" data-method-category="all" aria-pressed="true"><span><?php esc_html_e('All','direct-payments-for-woocommerce'); ?></span><small><?php echo count($templates); ?></small></button>
            <?php foreach ($labels as $type=>$label): ?>
            <button type="button" data-woodp-method-filter="<?php echo esc_attr($type); ?>" data-method-category="<?php echo esc_attr($type); ?>" aria-pressed="false"><span><?php echo esc_html__($label,'direct-payments-for-woocommerce'); ?></span><small><?php echo (int) $counts[$type]; ?></small></button>
            <?php endforeach; ?>
        </nav>
        <div class="dpwp-method-template-content">
            <section data-method-catalog>
                <button type="button" class="dpwp-chooser-back" data-woodp-search-back data-method-clear hidden><i class="ph ph-arrow-left" aria-hidden="true"></i><?php esc_html_e('Back','direct-payments-for-woocommerce'); ?></button>
                <div class="dpwp-method-chooser-heading">
                    <h3><?php esc_html_e('Choose a payment method','direct-payments-for-woocommerce'); ?></h3>
                    <p id="woodp-chooser-message" data-default="<?php esc_attr_e('Select a payment method from the options below. Then enter your account information in the next step.','direct-payments-for-woocommerce'); ?>"><?php esc_html_e('Select a payment method from the options below. Then enter your account information in the next step.','direct-payments-for-woocommerce'); ?></p>
                </div>
                <div class="dpwp-chooser-filters">
                    <select multiple data-woodp-method-country data-method-country aria-label="<?php esc_attr_e('Filter payment methods by country','direct-payments-for-woocommerce'); ?>">
                        <option value="" selected><?php esc_html_e('All Countries','direct-payments-for-woocommerce'); ?></option>
                        <?php foreach($countries as $code=>$name): ?><option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option><?php endforeach; ?>
                    </select>
                    <div class="dpwp-chooser-search"><i class="ph ph-magnifying-glass" aria-hidden="true"></i><input type="search" id="dpwp-method-search" data-woodp-method-search placeholder="<?php esc_attr_e('Search payment methods or countries','direct-payments-for-woocommerce'); ?>" aria-label="<?php esc_attr_e('Search payment methods or countries','direct-payments-for-woocommerce'); ?>"><button type="button" data-woodp-search-clear data-method-search-clear aria-label="<?php esc_attr_e('Clear search','direct-payments-for-woocommerce'); ?>" hidden><i class="ph ph-x-circle" aria-hidden="true"></i></button></div>
                    <button type="button" class="button button-primary" data-woodp-search-submit data-method-search-submit hidden><?php esc_html_e('Search','direct-payments-for-woocommerce'); ?></button>
                </div>
                <p class="dpwp-chooser-results woodp-ui-search-results" hidden><span><?php esc_html_e('Showing payment methods matching','direct-payments-for-woocommerce'); ?> <strong data-woodp-query data-method-query></strong></span><span><?php esc_html_e("Not what you're looking for?",'direct-payments-for-woocommerce'); ?> <button type="button" data-woodp-custom-toggle data-method-custom aria-expanded="false"><?php esc_html_e('Add custom','direct-payments-for-woocommerce'); ?> <i class="ph ph-caret-down" aria-hidden="true"></i></button></span></p>
                <div class="dpwp-method-template-empty woodp-chooser-empty" hidden><span class="dpwp-method-sleep" aria-hidden="true">Z <small>z</small></span><h4><?php esc_html_e('No payment methods found','direct-payments-for-woocommerce'); ?></h4><p><?php esc_html_e("We couldn't find a matching payment method. Add your own by choosing an option below",'direct-payments-for-woocommerce'); ?></p></div>
                <div class="dpwp-chooser-card-grid"><div class="dpwp-method-blank-grid woodp-custom-types">
                    <?php foreach(array('bank'=>'Bank Account','mobile'=>'Mobile Money','p2p'=>'P2P Platform','crypto'=>'Crypto') as $type=>$label): ?>
                    <button type="button" class="woodp-choose-type" data-type="<?php echo esc_attr($type); ?>"><span class="dpwp-quick-icon"><i class="ph ph-<?php echo esc_attr($icons[$type]); ?>" aria-hidden="true"></i></span><strong><?php echo esc_html__($label,'direct-payments-for-woocommerce'); ?></strong><small data-custom-label hidden><?php esc_html_e('Custom','direct-payments-for-woocommerce'); ?></small></button>
                    <?php endforeach; ?>
                </div>
                <div class="dpwp-method-template-grid woodp-preset-grid">
                    <?php foreach($templates as $template):
                        $type=$template['type']; $name=$template['name'];
                        $logo=!empty($template['logo_url']) ? '<img class="dpwp-payment-logo" src="'.esc_url($template['logo_url']).'" alt="">' : '';
                    ?>
                    <button type="button" class="dpwp-method-template woodp-popular-method<?php echo $type==='automatic'?' woodp-choose-type':''; ?>" data-template-type="<?php echo esc_attr($type); ?>" data-method-type="<?php echo esc_attr($type); ?>" data-method-countries="<?php echo esc_attr(implode(' ',$template['countries'] ?? array())); ?>" data-method-region="<?php echo esc_attr($template['region']); ?>" data-method-name="<?php echo esc_attr($name); ?>" <?php if($type==='automatic'): ?>data-type="<?php echo esc_attr($template['id']); ?>"<?php else: ?>data-method-preset="<?php echo esc_attr(wp_json_encode($template)); ?>"<?php endif; ?>>
                        <?php echo $logo ?: '<i class="ph ph-'.esc_attr($icons[$type]).'" aria-hidden="true"></i>'; ?>
                        <strong><?php echo esc_html($name); ?></strong><small class="dpwp-method-type-badge"><?php echo esc_html__($badges[$type],'direct-payments-for-woocommerce'); ?></small>
                    </button>
                    <?php endforeach; ?>
                </div>
                </div><footer class="dpwp-chooser-pagination">
                    <span data-woodp-method-count data-method-range role="status"></span>
                    <label><select data-woodp-method-size data-method-page-size data-no-enhance aria-label="<?php esc_attr_e('Payment methods per page','direct-payments-for-woocommerce'); ?>"><option>12</option><option selected>16</option><option>24</option><option>48</option></select><?php esc_html_e('per page','direct-payments-for-woocommerce'); ?></label>
                    <button type="button" class="button" data-method-page="-1" data-woodp-method-prev aria-label="<?php esc_attr_e('Previous payment methods','direct-payments-for-woocommerce'); ?>"><i class="ph ph-caret-left" aria-hidden="true"></i></button>
                    <button type="button" class="button" data-method-page="1" data-woodp-method-next aria-label="<?php esc_attr_e('Next payment methods','direct-payments-for-woocommerce'); ?>"><i class="ph ph-caret-right" aria-hidden="true"></i></button>
                </footer>
            </section>
        </div>
    </div>
</div>
