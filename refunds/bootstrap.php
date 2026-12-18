<?php
/**
 * Direct Payments manual refund workflow bootstrap.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DIGAGES_REFUNDS_VERSION', '1.0.1' );
define( 'DIGAGES_REFUNDS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DIGAGES_REFUNDS_URL', plugin_dir_url( __FILE__ ) );

require_once DIGAGES_REFUNDS_DIR . 'data.php';
require_once DIGAGES_REFUNDS_DIR . 'admin.php';
require_once DIGAGES_REFUNDS_DIR . 'customer.php';
require_once DIGAGES_REFUNDS_DIR . 'email.php';

register_activation_hook( dirname( __DIR__ ) . '/digages.php', 'digages_refunds_install' );
add_action( 'admin_init', 'digages_refunds_maybe_install' );
