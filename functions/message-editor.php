<?php
/** Checkout description editors and safe formatting for merchant-authored messages. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Connect Visual description edits to WooCommerce's settings change detection. */
function digages_woodp_enqueue_description_editor_changes() {
	$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'wc-settings' !== $page || 'checkout' !== $tab || ( 'digages_direct_payments' !== $section && 0 !== strpos( $section, 'digages_direct_payments__' ) ) ) {
		return;
	}
	$file = dirname( __DIR__ ) . '/assets/js/description-editor.js';
	wp_enqueue_script( 'digages-description-editor', plugin_dir_url( __FILE__ ) . '../assets/js/description-editor.js', array( 'jquery', 'editor' ), digages_woodp_asset_version( $file ), true );
}
add_action( 'admin_enqueue_scripts', 'digages_woodp_enqueue_description_editor_changes' );

function digages_woodp_description_editor( $content, $editor_id, $textarea_name ) {
	wp_editor(
		wp_kses_post( $content ),
		$editor_id,
		array(
			'textarea_name' => $textarea_name,
			'textarea_rows' => 6,
			'editor_height' => 160,
			'media_buttons' => false,
			'tinymce'       => true,
			'quicktags'     => true,
		)
	);
}

function digages_woodp_format_message( $content ) {
	return wp_kses_post( wpautop( $content ) );
}
