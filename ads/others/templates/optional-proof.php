<?php
if (!defined('ABSPATH')) {
    exit;
}
// phpcs:disable
$nonce = wp_create_nonce('digages_direct_payments_nonce');
$logo = plugins_url('../../../notice/img/logo.svg', __FILE__);
$dismiss = plugins_url('../../../notice/img/dismiss.svg', __FILE__);
$crown = plugins_url('../../../notice/img/crown.svg', __FILE__);

// Common action URL
$action_param = ['digages_optional_proof_action' => 'yes']; 
// phpcs:enable
?>

<div class="digages-plugin-notice notice is-dismissible" style="border-left-color: #533582 !important; padding: 0 !important;">
    <div class="digages-notice-container">

        <div class="digages-notice-container-item1">

            <div class="digages-notice-container-item1-txt">
              <?php esc_html_e( '💡 v2.4 Update: AI Auto-confirmation + Custom Payment Workflow', 'direct-payments-for-woocommerce' ); ?>

            </div> 
            
            <div>
                <?php esc_html_e( 'Automatic payment confirmation with', 'direct-payments-for-woocommerce' ); ?> <b><?php esc_html_e( 'WadSow AI', 'direct-payments-for-woocommerce' ); ?></b> <?php esc_html_e( 'is now available to help reduce manual checks, along with a new Workflow page to configure order statuses and abandoned payments. Read the', 'direct-payments-for-woocommerce' ); ?> <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c9iep07" target="_blank"><?php esc_html_e( 'full blog announcement.', 'direct-payments-for-woocommerce' ); ?></a> 
            </div>
            
            <div class="digages-notice-container-item1-btn">
                
                <div class="">
                    <a href="./admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments" target="_blank">
                    <button class="btn1">
                    <!-- <div> -->
                    <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                    <!-- <img src=" -->
                    <?php //echo esc_url($crown) ?>
                    <!-- " /> -->
                    <?php
                    // phpcs:enable
                    ?>
                    <!-- </div> -->
                    <div>
                    <?php esc_html_e( 'Enable AI Confirmation', 'direct-payments-for-woocommerce' ); ?>

                    </div>
                    </button></a>
                    </div>


                <div class="">
                    
                    <a href="<?php echo esc_url(
                        add_query_arg(
                            $action_param,
                            add_query_arg([
                                'page' => 'direct-payments-workflow',
                                '_wpnonce' => $nonce,
                            ], admin_url('admin.php'))
                        )
                    ); ?>">
                        <button type="button" class="btn2"><?php esc_html_e( 'Configure Workflow', 'direct-payments-for-woocommerce' ); ?></button>
                    </a>
                </div> 


                <div class="digages-notice-container-item1-btn-dismiss">
                        <a href="<?php echo esc_url(
                            add_query_arg(
                                $action_param,
                                add_query_arg(
                                    [
                                        '_wpnonce' => $nonce,
                                    ],
                                    remove_query_arg( 'page' ) // ensures it stays on the same page
                                )
                            )
                        ); ?>">
                        <div><?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?><img src="<?php echo esc_url($dismiss); ?>" /><?php
                    // phpcs:enable
                    ?></div>
                        <div><?php esc_html_e( 'Not Now', 'direct-payments-for-woocommerce' ); ?></div>
                    </a>
                </div>

            </div>
        </div>

        <div class="digages-notice-container-item2">
            <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?><img src="<?php echo esc_url($logo); ?>" /><?php
                    // phpcs:enable
                    ?>
        </div>

    </div>
</div>
