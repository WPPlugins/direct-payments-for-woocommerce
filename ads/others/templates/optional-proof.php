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
              📊 Direct Payments v2.3.3 is live with Analytics + Test Payments!
            </div> 
            
            <div>
                Admins can now see total earnings and incoming payments, plus mark test payments to keep analytics accurate. Read the <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c5p4u39" target="_blank">blog announcement</a>. 
            </div>

            <div class="digages-notice-container-item1-btn">

                <div class="">
                    
                    <a href="<?php echo esc_url(
                        add_query_arg(
                            $action_param,
                            add_query_arg([
                                'page' => 'digages-direct-payments',
                                '_wpnonce' => $nonce,
                            ], admin_url('admin.php'))
                        )
                    ); ?>">
                        <button type="button" class="btn1">Dashboard</button>
                    </a>
                </div> 

                
                <div class="">
                    <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank">
                    <button class="btn2">
                    <div>
                    <?php
                    // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                    ?> 
                    <img src="<?php echo esc_url($crown) ?>" />
                    <?php
                    // phpcs:enable
                    ?>
                    </div>
                    <div>
                    Buy PRO
                    </div>
                    </button></a>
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
                        <div>Dismiss</div>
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
