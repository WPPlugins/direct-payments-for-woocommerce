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
?>

<div class="digages-plugin-notice notice is-dismissible" style="border-left-color: #533582 !important; padding: 0 !important;">
    <div class="digages-notice-container">

        <div class="digages-notice-container-item1">

            <div class="digages-notice-container-item1-txt">
              🚀 Direct Payments v2.2.4 is live with Telegram Payment Alerts!
            </div>

            <div>
                Get instant payment alerts via our <a href="https://t.me/DigagesBot" target="_blank">@DigagesBot</a> on Telegram. Easily confirm or cancel payments on the go. See our <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c3eh9p1" target="_blank">step-by-step guide</a> to set it up, and read the <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c3fcgk5" target="_blank">blog announcement</a>. 
            </div>

            <div class="digages-notice-container-item1-btn">

                <div class="">
                    <a href="<?php echo esc_url(
                        add_query_arg(
                            $action_param,
                            add_query_arg([
                                'page' => 'wc-settings&tab=checkout&section=digages_direct_payments',
                                '_wpnonce' => $nonce,
                            ], admin_url('admin.php'))
                        )
                    ); ?>">
                        <button type="button" class="btn1">Settings</button>
                    </a>
                </div>

                <div class="">
                    <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank">
                        <button type="button" class="btn2"><div><img src="<?php echo esc_url($crown); ?>" /></div>
                        <div>Buy PRO to Unlock All</div></button>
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

<?php // phpcs:enable ?> 
