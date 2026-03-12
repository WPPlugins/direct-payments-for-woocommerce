<?php


if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
 
$statuses = digages_woodp_get_order_statuses();
settings_errors( 'digages_woodp_messages' );


// Get the plugin settings
    $settings = get_option('woocommerce_digages_direct_payments_settings');

    if (!$settings) {
        return;
    }

    // Unserialize settings
    $settings = maybe_unserialize($settings);

    // Check if auto_cancel_pending is enabled
    if (isset($settings['auto_cancel_pending']) && is_numeric($settings['auto_cancel_pending'])) {
        $auto_cancel_days = (int) $settings['auto_cancel_pending'];

    }

?>
 
<div class="wrap">

    <div class="digages-woodp-messages-bg-title">Workflow</div>
    <div style="margin-bottom: 24px; margin-top: -18px;">
        Configure how Direct Payments updates WooCommerce order statuses at each stage of the payment process.
    </div>

    <form method="post">
        <?php wp_nonce_field( 'digages_woodp_save_settings', 'digages_woodp_nonce' ); ?>
    
        <div class="digages-woodp-messages-bg">


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b>Before Payment</b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <select name="before_payment" class="digages-woodp-messages-bg-item-select" disabled>
                            <?php foreach ( $statuses as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"
                                    <?php selected( digages_woodp_get_option( 'before_payment', 'wc-checkout-draft' ), $key ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>  
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        Order status when customer opens the Direct Payments popup. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-woodp-messages-a">Upgrade to PRO</a> to change.
                    </div>
                </div> 
            </div> 


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b>Payment Sent</b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <select class="digages-woodp-messages-bg-item-select" name="payment_sent" disabled>
                            <?php foreach ( $statuses as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"
                                    <?php selected( digages_woodp_get_option( 'payment_sent', 'wc-on-hold' ), $key ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        Order status when the customer clicks the “I’ve sent the money” button. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-woodp-messages-a">Upgrade to PRO</a> to change.
                    </div>
                </div> 
            </div>  


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b>Payment Confirmed</b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <select class="digages-woodp-messages-bg-item-select" name="payment_confirmed" disabled>
                            <?php foreach ( $statuses as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"
                                    <?php selected( digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ), $key ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        Order status when admin verify and confirm the payment. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-woodp-messages-a">Upgrade to PRO</a> to change.
                    </div>
                </div> 
            </div> 


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b>Payment Cancelled</b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <select class="digages-woodp-messages-bg-item-select" name="payment_cancelled" disabled>
                            <?php foreach ( $statuses as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"
                                    <?php selected( digages_woodp_get_option( 'payment_cancelled', 'wc-cancelled' ), $key ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        Order status when admin cancels the payment. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-woodp-messages-a">Upgrade to PRO</a> to change.
                    </div>
                </div> 
            </div> 


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b>Abandoned Payment</b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <div class="digages-woodp-messages-multiform">
                            <input type="number" min="1" name="abandoned_time_value" value="<?php echo esc_attr( digages_woodp_get_option( 'abandoned_time_value', '' ) ); ?>" placeholder="N/A" disabled />
                            <select name="abandoned_time_unit">
                                <?php digages_woodp_time_units(
                                    digages_woodp_get_option( 'abandoned_time_unit', 'hours' )
                                ); ?>
                            </select>
                        </div>
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-woodp-messages-a">Upgrade to PRO</a> to set how long to wait before payment is marked as abandoned. Leave empty to disable
                    </div>
                </div> 
            </div> 


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b> </b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <select class="digages-woodp-messages-bg-item-select" name="abandoned_status" disabled >
                            <?php foreach ( $statuses as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"
                                    <?php selected( digages_woodp_get_option( 'abandoned_status', 'wc-abandoned' ), $key ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        Order status when payment is not sent within the configured time limit. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" class="digages-woodp-messages-a">Upgrade to PRO</a> to change.
                    </div>
                </div> 
            </div>  


            <div class="digages-woodp-messages-bg-item"> 
                <div class="digages-woodp-messages-bg-item-left"><b>Orders Cleanup</b></div>
                <div class="digages-woodp-messages-bg-item-right"> 
                    <div class="digages-woodp-messages-bg-item-selectbg">
                        <div class="digages-woodp-messages-multiform">
                            <input type="number" min="1" name="cleanup_time_value"
                                value="<?php
                                if (!empty($auto_cancel_days) && $auto_cancel_days > 0 && digages_woodp_get_option('cleanup_time_value', '') === '') {
                                    echo esc_attr( $auto_cancel_days );
                                } else { 
                                echo esc_attr( digages_woodp_get_option( 'cleanup_time_value', '' ) ); 
                                }
                                ?>" />
                            <select name="cleanup_time_unit">
                                <?php digages_woodp_time_units(
                                    digages_woodp_get_option( 'cleanup_time_unit', 'days' )
                                ); ?>
                            </select>
                        </div>
                    </div>
                    <div class="digages-woodp-messages-bg-item-left-label">
                        Set time to cancel unpaid orders. Leave empty to disable 
                    </div>
                </div> 
            </div>  

            <?php submit_button( 'Save Changes' ); ?>
        </form>
    </div>
    <?php

