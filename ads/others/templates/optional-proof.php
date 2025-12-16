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
              🧪 v2.3.6 is live with improved Test Orders + <span style="color:#1BA27A;">Biggest Deal of the Year</span>
            </div> 
            
            <div>
                Direct Payments for WooCommerce v2.3.6 brings improved test orders for a cleaner workflow. <br/>
                🔥 Black Friday: Get <span style="color:#1BA27A;"><b>60% OFF</b></span> Lifetime Access today. Pay once and <b>unlock PRO forever.</b>  
            </div>
            
            <div class="digages-notice-container-item1-btn">
                
                <div class="">
                    <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c71ivr3" target="_blank">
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
                    Claim Discount Now
                    </div>
                    </button></a>
                    </div>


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
                        <button type="button" class="btn2">Dashboard</button>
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
