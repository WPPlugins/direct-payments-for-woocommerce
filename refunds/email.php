<?php
/** WooCommerce refund sent email registration. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function digages_refunds_register_email( $emails ) {
	if ( ! class_exists( 'WC_Email_Digages_Refund_Sent' ) ) { require_once DIGAGES_REFUNDS_DIR . 'emails/class-wc-email-digages-refund-sent.php'; }
	$emails['WC_Email_Digages_Refund_Sent'] = new WC_Email_Digages_Refund_Sent();
	return $emails;
}
add_filter( 'woocommerce_email_classes', 'digages_refunds_register_email' );

