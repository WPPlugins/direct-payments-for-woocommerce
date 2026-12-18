<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data_url = plugins_url( 'fetch.json', __FILE__ );
if ( 'yes' === get_option( 'digages_svg_data_usage' ) ) {
	$data_url = 'https://pub.digages.com/dp-api-activate/digages-plugin-install.php';
}

$response = wp_remote_get( $data_url );
if ( is_wp_error( $response ) ) {
	echo '<p>' . esc_html__( 'Error loading plugins.', 'direct-payments-for-woocommerce' ) . '</p>';
	return;
}

$plugins = json_decode( wp_remote_retrieve_body( $response ), true );
if ( empty( $plugins ) || ! is_array( $plugins ) ) {
	echo '<p>' . esc_html__( 'No plugins found.', 'direct-payments-for-woocommerce' ) . '</p>';
	return;
}
?>
<div id="cpi-plugin-list" class="digages-aplwoo-activate-plugin">
	<?php foreach ( $plugins as $plugin ) :
		$plugin_path         = isset( $plugin['path'] ) ? sanitize_text_field( $plugin['path'] ) : '';
		$wordpress_slug      = dirname( $plugin_path );
		$wordpress_slug      = ( '.' === $wordpress_slug || '' === $wordpress_slug ) ? sanitize_title( $plugin['name'] ) : sanitize_title( $wordpress_slug );
		$wordpress_plugin_url = 'https://wordpress.org/plugins/' . $wordpress_slug . '/';
		$wordpress_review_url = 'https://wordpress.org/support/plugin/' . $wordpress_slug . '/reviews/#new-post';
		$plugin_slug         = sanitize_title( $plugin['name'] );
		$is_installed        = digages_woodp_is_plugin_installed( $plugin_path );
		$is_active           = $is_installed && is_plugin_active( $plugin_path );
	?>
	<div>
		<div class="digages-aplwoo-activate-plugin-item cpi-plugin-card">
			<div class="cpi-container cpi-margin-btm digages-aplwoo-activate-plugin-item-details">
				<div class="cpi-box1"><img src="<?php echo esc_url( $plugin['image'] ); ?>" alt="<?php echo esc_attr( $plugin['name'] ); ?>"></div>
				<div class="digages-aplwoo-activate-plugin-item-details-item">
					<div class="cpi-box2 digages-aplwoo-activate-plugin-item-detailsh1"><?php echo esc_html( $plugin['name'] ); ?></div>
					<div><?php echo esc_html( $plugin['description'] ); ?></div>
				</div>
			</div>
			<div class="cpi-container2 digages-aplwoo-activate-plugin-item-details-btnbg">
				<div><?php esc_html_e( 'Status:', 'direct-payments-for-woocommerce' ); ?> <?php
					if ( $is_active ) {
						echo '<span class="digages-aplwoo-activate-plugin-item-active-txt">' . esc_html__( 'Active', 'direct-payments-for-woocommerce' ) . '</span>';
					} elseif ( $is_installed ) {
						echo '<span class="digages-aplwoo-activate-plugin-item-install-txt">' . esc_html__( 'Installed', 'direct-payments-for-woocommerce' ) . '</span>';
					} else {
						esc_html_e( 'Not installed', 'direct-payments-for-woocommerce' );
					}
				?></div>
				<div class="digages-aplwoo-activate-plugin-item-details-btnbg-item">
					<div class="cpi-plugin-actions">
						<?php if ( $is_active ) : ?>
							<a href="<?php echo esc_url( $wordpress_review_url ); ?>" target="_blank" rel="noopener noreferrer"><button type="button" class="button cpi-deactivate">&#9733; <?php esc_html_e( 'Write a review', 'direct-payments-for-woocommerce' ); ?></button></a>
						<?php elseif ( $is_installed ) : ?>
							<button type="button" class="button cpi-activate woodp-activate button-primary" data-slug="<?php echo esc_attr( $plugin_slug ); ?>" data-path="<?php echo esc_attr( $plugin_path ); ?>"><i class="bi bi-check2"></i>&nbsp; <?php esc_html_e( 'Activate', 'direct-payments-for-woocommerce' ); ?></button>
						<?php else : ?>
							<a class="button cpi-install" href="<?php echo esc_url( $wordpress_plugin_url ); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-download"></i>&nbsp; <?php esc_html_e( 'Install', 'direct-payments-for-woocommerce' ); ?></a>
						<?php endif; ?>
					</div>
					<div><a href="<?php echo esc_url( $plugin['learn_more'] ); ?>" target="_blank" rel="noopener noreferrer"><button type="button" class="button"><?php esc_html_e( 'Learn More', 'direct-payments-for-woocommerce' ); ?></button></a></div>
				</div>
			</div>
		</div>
	</div>
	<?php endforeach; ?>
</div>
