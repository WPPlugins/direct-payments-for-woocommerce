<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// Add WooCommerce Payment Gateway
function digages_add_direct_payment_gateway($methods) {
    $methods[] = 'Digages_Gateway_Direct_Pay';

    // Register every separately displayed payment record as a real WooCommerce
    // gateway. Checkout rules plugins build their method lists from this
    // registry (not from woocommerce_available_payment_gateways), and the Store
    // API also validates the submitted payment_method against this collection.
    if (
        class_exists( 'Digages_Gateway_Direct_Pay' )
        && function_exists( 'digages_woodp_get_checkout_records' )
    ) {
        foreach ( digages_woodp_get_checkout_records( 'separate' ) as $record ) {
            $methods[] = new Digages_Gateway_Direct_Pay( $record );
        }
    }

    return $methods;
}
 
add_filter('woocommerce_payment_gateways', 'digages_add_direct_payment_gateway');

// Init WooCommerce payment gateway
function digages_direct_payments_gateway_init() {
    if (!class_exists('WC_Payment_Gateway')) return;

    class Digages_Gateway_Direct_Pay extends WC_Payment_Gateway {

        private $payment_record = null;

        public function __construct( $record = null ) {
            
            $this->id = 'digages_direct_payments';
            $this->method_title = 'Direct Payments for Woocommerce';
            $this->method_description = 'Configure the core settings for Direct Payments for WooCommerce.';
            $this->has_fields = false;
            $this->supports   = array(
                'products',
                'subscriptions',
                'subscription_cancellation',
                'subscription_suspension',
                'subscription_reactivation',
                'subscription_amount_changes',
                'subscription_date_changes',
                'subscription_payment_method_change',
                'subscription_payment_method_change_admin',
                'multiple_subscriptions'
            );

            // Initialize form fields and settings
            $this->init_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title');
            $this->description = $this->get_option('description');

            // Save settings
            // Add the action to process options 
            if ( is_array( $record ) && ! empty( $record['gateway_id'] ) ) {
                $this->id                 = sanitize_key( $record['gateway_id'] );
                $this->title              = function_exists( 'digages_woodp_checkout_title' ) ? digages_woodp_checkout_title( $record ) : $this->title;
                $this->description        = isset( $record['account']['checkout_description'] ) ? $record['account']['checkout_description'] : '';
                $this->icon               = digages_woodp_logo_for_placement($record['account'],'default');
                $this->method_title       = $this->title;
                $this->method_description = $this->description;
                $this->payment_record     = $record;
                $this->settings['title']       = $this->title;
                $this->settings['description'] = $this->description;
                // Child settings edit only fields owned by this payment record.
                $this->form_fields = array_intersect_key( $this->form_fields, array_flip( array( 'title', 'description' ) ) );
                add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
            } else {
                add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            }
        }

        // Define the settings form fields
        /** Give the checkout payment-method row a stable navigation target. */
        public function generate_multiselect_html( $key, $data ) {
            $html = parent::generate_multiselect_html( $key, $data );
            if ( 'active_payment_methods' === $key ) {
                $html = preg_replace( '/<tr\b/', '<tr id="woodp-checkout-payment-methods"', $html, 1 );
            }
            return $html;
        }

        public function init_form_fields() { 
            $is_pro = defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) && DIGAGES_DIRECT_PAYMENTS_IS_PRO;
            $payment_method_options = function_exists( 'digages_woodp_get_payment_method_choices' )
                ? digages_woodp_get_payment_method_choices()
                : array();

            $this->form_fields = array(
                'enabled' => array(
                    'title' => __( 'Enable/Disable', 'direct-payments-for-woocommerce' ),
                    'type' => 'checkbox',
                    'label' => __( 'Enable Direct Payments for Woocommerce', 'direct-payments-for-woocommerce' ),
                    'default' => 'no'
                ),
                'title' => array(
                    'title' => __( 'Title', 'direct-payments-for-woocommerce' ),
                    'type' => 'text',
                    'description' => __( 'This controls the title for the payment method that the customer sees during checkout.', 'direct-payments-for-woocommerce' ),
                    'default' => 'Direct Payments',
                    'desc_tip' => true
                ),
                'description' => array(
                    'title' => __( 'Description', 'direct-payments-for-woocommerce' ),
                    'type' => 'textarea',
                    'description' => __( 'Payment method description that the customer will see during checkout.', 'direct-payments-for-woocommerce' ),
                    'default' => 'Pay instantly with bank transfers, mobile money, and peer-to-peer apps.',
                    'desc_tip' => true
                ),
                'active_payment_methods' => array(
                    'title'       => __( 'Checkout Payment Methods', 'direct-payments-for-woocommerce' ),
                    'type'        => 'multiselect',
                    'description' => empty( $payment_method_options )
                        ? 'Add a payment record on the Payment Methods tab before selecting an active method.'
                        : ( $is_pro
                            ? 'Choose which payment methods customers can use during checkout.'
                            : ( 'Choose which payment methods customers can use during checkout. <br/><div class="container-fluid text-start digages_settings_notice_topspace upgrbgtum digages_settings_notice"><div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1"><div class="colt upgrbgtumtxt">' . esc_html__( 'Only', 'direct-payments-for-woocommerce' ) . ' <b>' . esc_html__( 'one (1)', 'direct-payments-for-woocommerce' ) . '</b> ' . esc_html__( 'payment method is available at checkout on the Free version.', 'direct-payments-for-woocommerce' ) . ' <b>' . esc_html__( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ) . '</b> ' . esc_html__( 'to use multiple payment methods and unlock all features.', 'direct-payments-for-woocommerce' ) . '</div><div class="colt"><a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer"><button type="button" class="trddbtn">' . esc_html__( 'Upgrade to Pro', 'direct-payments-for-woocommerce' ) . '</button></a></div></div></div>' ) ),
                    'options'     => $payment_method_options,
                    'default'     => ( function () use ( $is_pro ) {
                        $active = function_exists( 'digages_woodp_get_active_record_ids' ) ? digages_woodp_get_active_record_ids() : array();
                        return $active;
                    } )(),
					'class'       => 'digages_general_form_select digages-active-payment-methods-select',
                    'custom_attributes' => array_merge(array('data-payment-methods'=>'','aria-label'=>__('Checkout Payment Methods','direct-payments-for-woocommerce')), $is_pro ? array() : array('data-free-payment-methods'=>'')),
                ),
                'accept_recurring_payments' => array(
                    'title'       => __( 'Recurring Payments', 'direct-payments-for-woocommerce' ),
                    'type'        => 'checkbox',
                    'label'       => __( 'Accept Recurring Payments', 'direct-payments-for-woocommerce' ),
                    'description' => ( $is_pro ? 'Accept recurring payments with ' : 'Accept recurring payments with ' ) . ( '<a href="https://woocommerce.com/products/woocommerce-subscriptions/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WooCommerce Subscription', 'direct-payments-for-woocommerce' ) . '</a> products. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer" class="digages-payments-pro-color">' . esc_html__( '(PRO)', 'direct-payments-for-woocommerce' ) . '</a>' ),
                    'default'     => 'no',
                    'disabled'    => ! $is_pro,
                ),
                'enable_ai_auto_confirmation' => array(
                    'title' => __( '<div class="digages-woodp-general-ai"><div>AI Auto-confirmation</div></div>', 'direct-payments-for-woocommerce' ),
                    'type' => 'checkbox',
                    'label' => __( 'Enable AI-Powered Payment Confirmation', 'direct-payments-for-woocommerce' ),
                    'description' => __( 'Automatically verify incoming payments and confirm orders using <b>WadSow AI</b>, reducing manual checks and speeding up fulfillment. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer" class="digages-payments-pro-color">(PRO)</a>', 'direct-payments-for-woocommerce' ),
                        'default' => 'no', 
                        'disabled' => true,
                ), 
                'enable_email_notifications' => array(
                    'title' => __( 'Email alerts', 'direct-payments-for-woocommerce' ),
                    'type' => 'checkbox',
                    'label' => __( 'Enable email notifications', 'direct-payments-for-woocommerce' ),
                    'description' => 'Get alerts to ' . get_option('admin_email') . ' for every payment received.',
                    'default' => 'yes',
                ),
                'enable_payment_confirmations' => array(
                        'type' => 'checkbox',
                        'label' => __( 'Enable payment confirmations via email', 'direct-payments-for-woocommerce' ),
                        'description' => __( 'Allow admin to approve or cancel payments via email securely. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer" class="digages-payments-pro-color">(PRO)</a>', 'direct-payments-for-woocommerce' ),
                        'default' => 'no', 
                        'disabled' => true,
                    ), 
                
                'enable_email_notifications_id' => $is_pro ? array( 
                        'title' => '',
                        'type' => 'text',
                        'label' => __( 'Collect payment proof from customers', 'direct-payments-for-woocommerce' ),
                        'description' => 'Email addresses to receive payment notifications, separated by commas. Default is admin email: ' . esc_html(sanitize_email(get_option('admin_email'))) . '',
                        'default' => esc_html(sanitize_email(get_option('admin_email'))), 
                    ) : array(
                        'title' => '', 
                        'type' => 'text',
                        'label' => __( 'Collect payment proof from customers', 'direct-payments-for-woocommerce' ),
                        'description' => 'Email addresses to receive payment notifications, separated by commas. Default is admin email: ' . esc_html(sanitize_email(get_option('admin_email'))) . ( ' <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer" class="digages-payments-pro-color">' . esc_html__( '(PRO)', 'direct-payments-for-woocommerce' ) . '</a>' ),
                        'default' => esc_html(sanitize_email(get_option('admin_email'))), 
                        'disabled' => true,
                        'class' => ''
                    ),   

                'enable_telegram' => array(
                        'title' => __( 'Telegram alerts', 'direct-payments-for-woocommerce' ),
                        'type' => 'checkbox',
                        'label' => __( 'Enable payment notifications via Telegram', 'direct-payments-for-woocommerce' ),
                        'description' => __( 'Get alerts to telegram for every payment received.', 'direct-payments-for-woocommerce' ),
                        'default' => 'no' 
                    ),
                'enable_telegram_proof' => array( 
                        'type' => 'checkbox',
                        'label' => __( 'Enable payment confirmations via Telegram', 'direct-payments-for-woocommerce' ),
                        'description' => __( 'Allow admin to approve or cancel payments via Telegram securely. <a href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer" class="digages-payments-pro-color">(PRO)</a>', 'direct-payments-for-woocommerce' ),
                        'default' => 'no', 
                        'disabled' => true, 
                    ),
                'telegram_chatid' => array( 
                        'title' => __( 'Telegram Chat ID', 'direct-payments-for-woocommerce' ),
                        'type' => 'text', 
                        'description' => __( 'To get your Chat ID, send /start to <a href="https://t.me/DigagesBot" target="_blank">@DigagesBot</a> on Telegram', 'direct-payments-for-woocommerce' ),
                        'default' => '',  
                    ),
                
            ); 
            
        }

        /** Render only the checkout description with the WordPress editor. */
        public function generate_textarea_html( $key, $data ) {
            if ( 'description' !== $key ) {
                return parent::generate_textarea_html( $key, $data );
            }
            $field_key = $this->get_field_key( $key );
            $data = wp_parse_args( $data, array( 'title' => '', 'desc_tip' => false, 'description' => '' ) );
            ob_start();
            ?>
            <tr valign="top">
                <th scope="row" class="titledesc"><label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( $data['title'] ); ?> <?php echo $this->get_tooltip_html( $data ); ?></label></th>
                <td class="forminp"><div class="digages-payment-description-editor">
                    <?php digages_woodp_description_editor( $this->get_option( $key ), $field_key, $field_key ); ?>
                    <?php echo $this->get_description_html( $data ); ?>
                </div></td>
            </tr>
            <?php
            return ob_get_clean();
        }

        /** Save child gateway descriptions to the existing payment record. */
        protected function process_payment_record_options() {
            // WooCommerce verifies its settings nonce before invoking this save action.
            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                return false;
            }
            $config = digages_woodp_payment_type_config();
            $type   = $this->payment_record['type'];
            $index  = $this->payment_record['index'];
            if ( ! isset( $config[ $type ] ) ) {
                return false;
            }
            $accounts = get_option( $config[ $type ]['option'], array() );
            if ( ! is_array( $accounts ) || ! isset( $accounts[ $index ] ) || ! is_array( $accounts[ $index ] ) ) {
                return false;
            }
            $post_data = $this->get_post_data();
            foreach ( array( 'title' => 'checkout_title', 'description' => 'checkout_description' ) as $key => $record_key ) {
                if ( isset( $post_data[ $this->get_field_key( $key ) ] ) ) {
                    $value = $this->get_field_value( $key, $this->form_fields[ $key ], $post_data );
                    if ( 'title' === $key ) {
                        $value = sanitize_text_field( $value );
                    }
                    $accounts[ $index ][ $record_key ] = $value;
                    $this->settings[ $key ] = $value;
                    $this->{$key} = $value;
                }
            }
            $this->payment_record['account'] = $accounts[ $index ];
            return update_option( $config[ $type ]['option'], $accounts );
        }

        public function process_admin_options() {
            if ( $this->payment_record ) {
                return $this->process_payment_record_options();
            }
   
            $field = 'woocommerce_' . $this->id . '_active_payment_methods';
            if ( isset( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies its settings nonce.
                $selected = (array) wp_unslash( $_POST[ $field ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $selected = array_values( array_filter( array_map( 'sanitize_text_field', $selected ) ) );
                if ( ! defined( 'DIGAGES_DIRECT_PAYMENTS_IS_PRO' ) || ! DIGAGES_DIRECT_PAYMENTS_IS_PRO ) {
                    $selected = array_slice( $selected, 0, 1 );
                }
                $_POST[ $field ] = $selected; // phpcs:ignore WordPress.Security.NonceVerification.Missing
            }

            $saved = parent::process_admin_options();
            if ( $saved && function_exists( 'digages_woodp_sync_legacy_method_flags' ) ) {
                digages_woodp_sync_legacy_method_flags();
            }
            return $saved;

        }

                          

        // Email with confirm and cancel options
        public function digages_send_payment_confirmation_email($order_id) {
            $order = wc_get_order($order_id);
            
            $user_email = $order->get_billing_email();
            $full_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
            $admin_email = get_option('admin_email');
            $subject = 'Confirm or Cancel Direct Payment Order: #' . $order_id;
            $headers = array('Content-Type: text/html; charset=UTF-8');

            // Create action links for Confirm and Cancel
            $confirm_url = add_query_arg(
                array(
                    'action' => 'confirm_order',
                    'order_id' => $order_id,
                    'nonce' => wp_create_nonce('confirm_order_' . $order_id),
                ),
                site_url('/order-action')  // Custom endpoint
            );

            $cancel_url = add_query_arg(
                array(
                    'action' => 'cancel_order',
                    'order_id' => $order_id,
                    'nonce' => wp_create_nonce('cancel_order_' . $order_id),
                ),
                site_url('/order-action')  // Custom endpoint
            );
            
        }

        // Simple email notification
        public function send_simple_admin_notification($order_id) {
            $order = wc_get_order($order_id);
            $record = $order && function_exists( 'digages_woodp_selected_order_record' ) ? digages_woodp_selected_order_record( $order ) : null;

            if (
                $record
                && 'thankyou' === ( isset( $record['account']['payment_flow'] ) ? $record['account']['payment_flow'] : 'popup' )
                && function_exists( 'digages_direct_payments_send_admin_payment_notification' )
            ) {
                return digages_direct_payments_send_admin_payment_notification( $order );
            }

            return false;
        }

        public function process_payment($order_id) {
            $order_id = absint( $order_id );
            $order    = wc_get_order( $order_id );

            if ( ! $order instanceof WC_Order ) {
                if ( function_exists( 'wc_get_logger' ) ) {
                    wc_get_logger()->error(
                        'Direct Payments could not process payment because the WooCommerce order was not found.',
                        array(
                            'source'   => 'direct-payments-for-woocommerce',
                            'order_id' => $order_id,
                        )
                    );
                }
                wc_add_notice( __( 'We could not start this direct payment because the order was not found. Please refresh checkout and try again.', 'direct-payments-for-woocommerce' ), 'error' );
                return array( 'result' => 'failure' );
            }

            $order->update_status('pending', 'Awaiting direct payment');
            wc_maybe_reduce_stock_levels($order_id);

            if ( function_exists( 'digages_woodp_mark_order_first_payment_sent' ) ) {
                digages_woodp_mark_order_first_payment_sent(
                    $order,
                    __( 'Customer placed the order and the direct payment was marked as sent.', 'direct-payments-for-woocommerce' )
                );
            }

            // Check if email notifications are enabled
            $enable_email_notifications = $this->get_option('enable_email_notifications');
            $enable_payment_confirmations = $this->get_option('enable_payment_confirmations');

            if ($enable_email_notifications === 'yes') {
                $this->send_simple_admin_notification($order_id);
            }

            if ($enable_payment_confirmations === 'yes') {
                $this->digages_send_payment_confirmation_email($order_id);
            }

            return array(
                'result' => 'success',
                'redirect' => $this->get_return_url($order),
                'order_id' => $order_id,
                'order_key' => $order->get_order_key(),
            );
        }
    }
}

add_action('plugins_loaded', 'digages_direct_payments_gateway_init');

        
    // this function prevents users from choosing more than one payment method
    function digages_enqueue_payment_method_script() {
        // Only enqueue on the settings page
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['page']) && $_GET['page'] === 'wc-settings') {
            wp_enqueue_script(
                'digages-payment-method-handler',
                plugins_url('../assets/js/settings-payment-method-handler.js', __FILE__),
                array('jquery'),
                digages_woodp_asset_version( dirname( __DIR__ ) . '/assets/js/settings-payment-method-handler.js' ),
                true
            );
        }
    }
    add_action('admin_enqueue_scripts', 'digages_enqueue_payment_method_script');
    add_action('admin_footer',function(){if(($_GET['page']??'')==='wc-settings' && !DIGAGES_DIRECT_PAYMENTS_IS_PRO)echo '<script>document.body.dataset.woodpFree="1";</script>';},1);  

        ?>
