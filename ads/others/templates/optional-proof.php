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
              🔥 Direct Payments v2.3 is live with QR Code Payments!
            </div> 
            
            <div>
                Customers can now scan and pay instantly at checkout. See our <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c3wv839" target="_blank">step-by-step guide</a> to add QR codes to your payment accounts, and read the full <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c3wv8v7" target="_blank">blog announcement</a>.  
            </div>

            <div class="digages-notice-container-item1-btn">

                <div class="">
                    <a href="<?php echo esc_url(
                        add_query_arg(
                            $action_param,
                            add_query_arg([
                                'page' => 'direct-payments-bank-transfer',
                                '_wpnonce' => $nonce,
                            ], admin_url('admin.php'))
                        )
                    ); ?>">
                        <button type="button" class="btn1">Settings</button>
                    </a>
                </div> 

                <div class="digages-notice-container-item1-btn-dismiss">
                    <a href="<?php echo esc_url(
                        add_query_arg('digages_optional_proof_action', 'yes', admin_url())
                    ); ?>">
                        <div><img src="<?php echo esc_url($dismiss); ?>" /></div>
                        <div>Dismiss</div>
                    </a>
                </div>

            </div>
        </div>

        <div class="digages-notice-container-item2">
            <img src="<?php echo esc_url($logo); ?>" />
        </div>

    </div>
</div>
