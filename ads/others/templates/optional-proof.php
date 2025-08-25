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
                🎉🎉 v2.2 Update: Country Rules, Multi-Currency, Crypto Auto-Convert and More
            </div>

            <div>
               Good news! You can now set country rules for payment methods, add multi-currency with manual or automatic rates, auto-convert fiat to crypto amounts, and let customers pick their currency in the improved checkout popup. All v2.2 features and next steps are listed in our <a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=c1rdby2" target="_blank">blog announcement</a>
            </div>

            <div class="digages-notice-container-item1-btn">

                <div class="">
                    <a href="<?php echo esc_url(
                        add_query_arg(
                            $action_param,
                            add_query_arg([
                                'page' => 'direct-payments-currencies',
                                '_wpnonce' => $nonce,
                            ], admin_url('admin.php'))
                        )
                    ); ?>">
                        <button type="button" class="btn1">Manage Currencies</button>
                    </a>
                </div>

                <div class="">
                    <a href="<?php echo esc_url(
                        add_query_arg(
                            $action_param,
                            add_query_arg([
                                'page' => 'direct-payments-cryptocurrency',
                                '_wpnonce' => $nonce,
                            ], admin_url('admin.php'))
                        )
                    ); ?>">
                        <button type="button" class="btn2">Crypto Accounts</button>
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
