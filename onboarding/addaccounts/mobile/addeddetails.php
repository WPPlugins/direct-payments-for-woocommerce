<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
?>
<?php if (!empty($saved_mobile_accounts)): ?>
            <?php foreach ($saved_mobile_accounts as $index => $account): ?>

<div class="digages-onboard-addacnt-details">
    <div class="digages-onboard-addacnt-details-left">
    <?php echo esc_html($account['mobile_name']); ?> &nbsp;|&nbsp; <?php echo esc_html($account['phone_number']); ?> &nbsp;|&nbsp; <?php echo esc_html($account['account_name']); ?>
    </div>
    <div class="digages-onboard-addacnt-details-right">
        
    <?php include(plugin_dir_path(__FILE__) . 'menu.php'); 
    // phpcs:enable
    ?>
    </div>

</div>



<?php endforeach; ?>
        <?php else: ?> 
            <div class="digages-onboard-addacnt-accnttxt"><?php esc_html_e( 'Start by adding a mobile money account below', 'direct-payments-for-woocommerce' ); ?></div>
            
        <?php endif; ?> 
            
        <?php 
        // phpcs:disable 
        $aakey = get_option('digages_wdpp_activation_key');
        if($mobilelimits > 0 && !$aakey)
        {
            echo ( '<button type="button" class="digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger"  data-target="paywall">' . esc_html__( '+ Add account', 'direct-payments-for-woocommerce' ) . '</button>' );
        }
        else
        {
            echo ( '<button type="button" class="digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger"  data-target="qmobilea">' . esc_html__( '+ Add account', 'direct-payments-for-woocommerce' ) . '</button>' );
        }
        // phpcs:enable
?>   