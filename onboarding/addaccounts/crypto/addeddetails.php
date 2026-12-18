<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// phpcs:disable 
?>
<?php if (!empty($saved_crypto_accounts)): ?>
            <?php foreach ($saved_crypto_accounts as $index => $account): ?>

                <div class="digages-onboard-addacnt-details">
                    <div class="digages-onboard-addacnt-details-left">
                    <?php echo esc_html($account['crypto_name']); ?> &nbsp;|&nbsp; <?php echo esc_html($account['account_name']); ?> &nbsp;|&nbsp; <?php echo esc_html($account['phone_number']); ?>
                    </div>
                    <div class="digages-onboard-addacnt-details-right">
                        
                    <?php 
                    // phpcs:enable
                    include(plugin_dir_path(__FILE__) . 'menu.php'); 
                    ?>
                    </div>

                </div>
 
                
    <?php endforeach; ?>
        <?php else: ?>

            <!--  -->
            <div class="digages-onboard-addacnt-accnttxt"><?php esc_html_e( 'Start by adding a crypto wallet address below', 'direct-payments-for-woocommerce' ); ?></div>
        <?php endif; ?>

        
            
        <?php 
        // phpcs:disable 
        $aakey = get_option('digages_wdpp_activation_key');
        if($cryptolimits > 0 && !$aakey)
        {
            echo ( '<button type="button" class="digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger"  data-target="paywall">' . esc_html__( '+ Add account', 'direct-payments-for-woocommerce' ) . '</button>' );
        }
        else
        {
            echo ( '<button type="button" class="digages-onboard-addacnt-add-btn digages-onboard-addacnt-popup-trigger"  data-target="crypto">' . esc_html__( '+ Add account', 'direct-payments-for-woocommerce' ) . '</button>' );
        }
        // phpcs:enable
?>   

      
            

