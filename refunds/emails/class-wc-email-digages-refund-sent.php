<?php
/** Customer notification sent after a manual refund is recorded. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WC_Email_Digages_Refund_Sent extends WC_Email {
	public $refund_record;

	public function __construct() {
		$this->id = 'digages_refund_sent';
		$this->customer_email = true;
		$this->title = __( 'Direct payment refund sent', 'direct-payments-for-woocommerce' );
		$this->description = __( 'Sent after staff records a manually-sent Direct Payments refund.', 'direct-payments-for-woocommerce' );
		$this->heading = __( 'Your refund has been sent', 'direct-payments-for-woocommerce' );
		$this->subject = __( '[{site_title}] Refund sent for order #{order_number}', 'direct-payments-for-woocommerce' );
		add_action( 'digages_refund_sent_notification', array( $this, 'trigger' ), 10, 1 );
		parent::__construct();
	}

	public function trigger( $refund_id ) {
		$this->refund_record = digages_refunds_get( $refund_id );
		$this->object = $this->refund_record ? wc_get_order( $this->refund_record->order_id ) : false;
		if ( ! $this->object ) { return; }
		$this->recipient = $this->object->get_billing_email();
		$this->placeholders['{order_number}'] = $this->object->get_order_number();
		if ( $this->is_enabled() && $this->get_recipient() ) { $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() ); }
	}

	public function get_content_html() {
		$order = $this->object; $refund = $this->refund_record;
		ob_start(); do_action( 'woocommerce_email_header', $this->get_heading(), $this ); ?>
		<?php echo wp_kses_post( digages_direct_payments_email_card( array(
			'eyebrow'      => sprintf( __( 'Refund for order #%s', 'direct-payments-for-woocommerce' ), $order->get_order_number() ),
			'amount'       => wc_price( $refund->amount, array( 'currency' => $refund->currency ) ),
			'title'        => __( 'Refund sent', 'direct-payments-for-woocommerce' ),
			'intro'        => sprintf( __( 'Hello %s, your manual refund has been sent successfully.', 'direct-payments-for-woocommerce' ), $order->get_billing_first_name() ),
			'rows'         => array(
				__( 'Order', 'direct-payments-for-woocommerce' ) => '#' . esc_html( $order->get_order_number() ),
				__( 'Refund reference', 'direct-payments-for-woocommerce' ) => esc_html( $refund->reference ),
				__( 'Status', 'direct-payments-for-woocommerce' ) => esc_html__( 'Refund sent', 'direct-payments-for-woocommerce' ),
			),
			'action_url'   => digages_refunds_customer_url( $refund, ! $order->get_customer_id() ),
			'action_label' => __( 'View refund status', 'direct-payments-for-woocommerce' ),
			'security'     => __( 'For your security, full refund account details are not included in this email.', 'direct-payments-for-woocommerce' ),
			'standalone'   => false,
		) ) ); ?>
		<?php do_action( 'woocommerce_email_footer', $this ); return ob_get_clean();
	}

	public function get_content_plain() {
		return sprintf( __( "Your refund of %1$s %2$s for order #%3$s has been sent. Reference: %4$s\n\nView status: %5$s", 'direct-payments-for-woocommerce' ), $this->refund_record->currency, $this->refund_record->amount, $this->object->get_order_number(), $this->refund_record->reference, digages_refunds_customer_url( $this->refund_record, ! $this->object->get_customer_id() ) );
	}

	public function init_form_fields() {
		$this->form_fields = array( 'enabled' => array( 'title' => __( 'Enable/Disable', 'woocommerce' ), 'type' => 'checkbox', 'label' => __( 'Enable this email notification', 'woocommerce' ), 'default' => 'yes' ), 'subject' => array( 'title' => __( 'Subject', 'woocommerce' ), 'type' => 'text', 'default' => $this->subject, 'placeholder' => $this->subject ), 'heading' => array( 'title' => __( 'Email heading', 'woocommerce' ), 'type' => 'text', 'default' => $this->heading, 'placeholder' => $this->heading ), 'email_type' => array( 'title' => __( 'Email type', 'woocommerce' ), 'type' => 'select', 'default' => 'html', 'class' => 'email_type wc-enhanced-select', 'options' => $this->get_email_type_options() ) );
	}
}
