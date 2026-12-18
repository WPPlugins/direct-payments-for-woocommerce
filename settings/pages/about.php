<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$logoimg  = plugins_url( '../../assets/img/logo1.svg', __FILE__ );
$setup_url = add_query_arg( 'page', 'digages-woodp-onboarding', admin_url( 'admin.php' ) );
$guides    = array(
	array( 'label' => __( 'How to Confirm or Cancel Direct Payments on WooCommerce', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzu49' ),
	array( 'label' => __( 'How to Fix Website Compatibility Issues', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzm95' ),
	array( 'label' => __( 'Upgrading to Direct Payments for WooCommerce PRO', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzv11' ),
	array( 'label' => __( 'Direct Payments for WooCommerce: Free vs PRO', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=chdztm8' ),
	array( 'label' => __( 'How to Use Multiple Currencies in Direct Payments for WooCommerce', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=c1yvjp2' ),
	array( 'label' => __( 'How to Integrate Different Payment Methods', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzqz2' ),
	array( 'label' => __( 'How to Set Up Telegram Notifications for Instant Payment Alerts', 'direct-payments-for-woocommerce' ), 'url' => 'https://digages.com/?fluentcrm=1&route=smart_url&slug=c3eh9p1' ),
);

if ( ! function_exists( 'digages_woodp_is_plugin_installed' ) ) {
	function digages_woodp_is_plugin_installed( $plugin_path ) {
		if ( empty( $plugin_path ) ) {
			return false;
		}
		return array_key_exists( $plugin_path, get_plugins() );
	}
}
?>

<div class="wrap">
<section class="ddi-help-center">
	<div class="ddi-help-center-main">
		<div class="ddi-help-product">
			<div class="ddi-help-logo"><img src="<?php echo esc_url( $logoimg ); ?>" alt=""></div>
			<div>
				<h2><?php esc_html_e( 'Direct Payments for WooCommerce', 'direct-payments-for-woocommerce' ); ?></h2>
				<p><?php esc_html_e( 'Accept direct payments through bank transfers, mobile money, cryptocurrency, and popular peer-to-peer platforms. Upgrade to PRO to unlock all payment methods and more features.', 'direct-payments-for-woocommerce' ); ?></p>
				<div class="ddi-help-actions">
					<a class="ddi-help-btn is-primary" href="https://digages.com/direct-payments-for-woocommerce/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a>
					<a class="ddi-help-btn" href="<?php echo esc_url( $setup_url ); ?>"><i class="ph ph-gear"></i> <?php esc_html_e( 'Run Setup Wizard', 'direct-payments-for-woocommerce' ); ?></a>
					<a class="ddi-help-btn" href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chef3u9" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'About Digages', 'direct-payments-for-woocommerce' ); ?></a>
				</div>
			</div>
		</div>

		<div class="ddi-help-links">
			<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=cheb2o4" target="_blank" rel="noopener noreferrer"><i class="ph-fill ph-star"></i> <?php esc_html_e( 'Write a Review', 'direct-payments-for-woocommerce' ); ?></a>
			<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzyo2" target="_blank" rel="noopener noreferrer"><i class="ph-fill ph-lightbulb"></i> <?php esc_html_e( 'Suggest a Feature', 'direct-payments-for-woocommerce' ); ?></a>
			<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzyj8" target="_blank" rel="noopener noreferrer"><i class="ph-fill ph-bug"></i> <?php esc_html_e( 'Report a Bug', 'direct-payments-for-woocommerce' ); ?></a>
			<a href="https://digages.com/?fluentcrm=1&route=smart_url&slug=chdzxb1" target="_blank" rel="noopener noreferrer"><i class="ph-fill ph-question"></i> <?php esc_html_e( 'Create a Support Ticket', 'direct-payments-for-woocommerce' ); ?> <strong><?php esc_html_e( '(PRO only)', 'direct-payments-for-woocommerce' ); ?></strong></a>
		</div>
	</div>

	<div class="ddi-help-guides">
		<h3><?php esc_html_e( 'Popular Guides', 'direct-payments-for-woocommerce' ); ?></h3>
		<div class="ddi-help-guide-grid">
			<?php foreach ( $guides as $guide ) : ?>
				<a href="<?php echo esc_url( $guide['url'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="ph-fill ph-file-text"></i> <?php echo esc_html( $guide['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php include plugin_dir_path( __FILE__ ) . 'fetch.php'; ?>
</div>
