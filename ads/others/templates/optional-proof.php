<?php
if (!defined('ABSPATH')) {
    exit;
}

$nonce = wp_create_nonce('digages_direct_payments_nonce');
$logo = plugins_url('../../../notice/img/logo.svg', __FILE__);
$dismiss = plugins_url('../../../notice/img/dismiss.svg', __FILE__);
$crown = plugins_url('../../../notice/img/crown.svg', __FILE__);

// Common action URL
$action_param = ['digages_optional_proof_action' => 'yes']; 

?>

<div class="digages-plugin-notice notice is-dismissible" style="border-left-color: #533582 !important; padding: 0 !important;">
    <div class="digages-notice-container">

        <div class="digages-notice-container-item1">

            <div class="digages-notice-container-item1-txt">
              💡 v2.4 Update: AI Auto-confirmation + Custom Payment Workflow
            </div> 
            
            <div>
                Automatic payment confirmation with <b>WadSow AI</b> is now available to help reduce manual checks, along with a new Workflow page to configure order statuses and abandoned payments. Read the <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c9iep07" target="_blank">full blog announcement.</a> 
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
                    Enable AI Confirmation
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
                        <button type="button" class="btn2">Configure Workflow</button>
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
                        <div>Not Now</div>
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
