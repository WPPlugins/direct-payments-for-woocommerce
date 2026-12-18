<?php
/**
 * Shared file-upload presentation used by the Payment Center and refunds.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a progressively enhanced file upload control.
 *
 * @param array $args Upload field arguments.
 */
function digages_render_file_upload( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'id'           => wp_unique_id( 'digages-file-' ),
			'name'         => 'digages_file',
			'accept'       => 'image/jpeg,image/png,image/webp,application/pdf',
			'required'     => false,
			'max_bytes'    => 5 * MB_IN_BYTES,
			'choose_label' => __( 'Choose file', 'direct-payments-for-woocommerce' ),
			'max_label'    => __( 'Max size: 5MB', 'direct-payments-for-woocommerce' ),
		)
	);
	?>
	<div class="digages-file-upload" data-digages-file-upload data-max-bytes="<?php echo esc_attr( absint( $args['max_bytes'] ) ); ?>">
		<div class="digages-file-upload__file" data-file-selected hidden>
			<span class="digages-file-upload__preview" aria-hidden="true"><img data-file-preview alt="" hidden><span data-file-fallback>FILE</span></span>
			<span class="digages-file-upload__details">
				<strong data-file-name></strong>
				<span class="digages-file-upload__progress" data-file-progress hidden><i data-file-progress-bar></i></span>
				<small data-file-size></small>
			</span>
			<button type="button" class="digages-file-upload__remove" data-file-remove aria-label="<?php esc_attr_e( 'Remove selected file', 'direct-payments-for-woocommerce' ); ?>">
				<svg class="digages-file-upload__cancel-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
				<svg class="digages-file-upload__trash-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v6m4-6v6"></path></svg>
			</button>
		</div>
		<label class="digages-file-upload__chooser" for="<?php echo esc_attr( $args['id'] ); ?>">
			<input id="<?php echo esc_attr( $args['id'] ); ?>" type="file" name="<?php echo esc_attr( $args['name'] ); ?>" accept="<?php echo esc_attr( $args['accept'] ); ?>" <?php echo $args['required'] ? 'required' : ''; ?>>
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 17V4m0 0L7 9m5-5 5 5M5 20h14"></path></svg>
			<strong><?php echo esc_html( $args['choose_label'] ); ?></strong>
			<span><?php echo esc_html( $args['max_label'] ); ?></span>
		</label>
		<p class="digages-file-upload__error" data-file-error role="alert" hidden></p>
	</div>
	<?php
}
