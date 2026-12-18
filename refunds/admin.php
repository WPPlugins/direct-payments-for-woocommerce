<?php
/**
 * Refund admin dashboard and right-side drawer.
 *
 * @package Direct_Payments_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Refunds screen without adding a WordPress admin submenu item. */
function digages_refunds_admin_menu() {
	add_submenu_page(
		'',
		__( 'Direct Payment Refunds', 'direct-payments-for-woocommerce' ),
		__( 'Refunds', 'direct-payments-for-woocommerce' ),
		'digages_view_refunds',
		'direct-payments-refunds',
		'digages_refunds_render_admin_page'
	);
}
add_action( 'admin_menu', 'digages_refunds_admin_menu', 25 );

/** Enqueue the isolated refund dashboard assets. */
function digages_refunds_admin_assets( $hook ) {
	if ( 'admin_page_direct-payments-refunds' !== $hook ) {
		return;
	}
	$css = DIGAGES_REFUNDS_DIR . '../assets/css/refunds-admin.css';
	$js  = DIGAGES_REFUNDS_DIR . '../assets/js/refunds-admin.js';
	$header_css = dirname( __DIR__ ) . '/assets/css/digages-direct-payments.css';
	$upload_css = dirname( __DIR__ ) . '/assets/css/file-upload.css';
	$upload_js  = dirname( __DIR__ ) . '/assets/js/file-upload.js';
	wp_enqueue_style( 'digages-refunds-admin-header', plugins_url( 'assets/css/digages-direct-payments.css', dirname( __DIR__ ) . '/digages.php' ), array(), digages_woodp_asset_version( $header_css ) );
	wp_enqueue_style( 'digages-file-upload', plugins_url( 'assets/css/file-upload.css', dirname( __DIR__ ) . '/digages.php' ), array(), digages_woodp_asset_version( $upload_css ) );
	wp_enqueue_style( 'digages-refunds-admin', plugins_url( 'assets/css/refunds-admin.css', dirname( __DIR__ ) . '/digages.php' ), array( 'digages-refunds-admin-header', 'digages-file-upload' ), digages_woodp_asset_version( $css ) );
	wp_enqueue_script( 'digages-file-upload', plugins_url( 'assets/js/file-upload.js', dirname( __DIR__ ) . '/digages.php' ), array(), digages_woodp_asset_version( $upload_js ), true );
	wp_enqueue_script( 'digages-refunds-admin', plugins_url( 'assets/js/refunds-admin.js', dirname( __DIR__ ) . '/digages.php' ), array( 'jquery', 'digages-file-upload' ), digages_woodp_asset_version( $js ), true );
	wp_localize_script(
		'digages-refunds-admin',
		'digagesRefundsAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'digages_refunds_admin' ),
			'i18n' => array(
				'error' => __( 'The refund action could not be completed.', 'direct-payments-for-woocommerce' ),
				'confirmSent' => __( 'Confirm that the money has already been sent. This will create the WooCommerce refund record.', 'direct-payments-for-woocommerce' ),
				'revealDetails' => __( 'Reveal details', 'direct-payments-for-woocommerce' ),
				'hideDetails' => __( 'Hide details', 'direct-payments-for-woocommerce' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'digages_refunds_admin_assets' );

/**
 * Get dashboard records with filters and pagination.
 *
 * @return array
 */
function digages_refunds_admin_records() {
	global $wpdb;
	$status   = isset( $_GET['refund_status'] ) ? sanitize_key( wp_unslash( $_GET['refund_status'] ) ) : '';
	$search   = isset( $_GET['refund_search'] ) ? sanitize_text_field( wp_unslash( $_GET['refund_search'] ) ) : '';
	$page     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$per_page = 20;
	$where    = array( '1=1' );
	$args     = array();
	if ( $status ) {
		$where[] = 'status = %s';
		$args[]  = $status;
	}
	if ( $search ) {
		$needle  = '%' . $wpdb->esc_like( ltrim( $search, '#RF-rf ' ) ) . '%';
		$where[] = '(CAST(id AS CHAR) LIKE %s OR CAST(order_id AS CHAR) LIKE %s OR reference LIKE %s)';
		$args[]  = $needle;
		$args[]  = $needle;
		$args[]  = '%' . $wpdb->esc_like( $search ) . '%';
	}
	$where_sql = implode( ' AND ', $where );
	$count_sql = 'SELECT COUNT(*) FROM ' . digages_refunds_table() . ' WHERE ' . $where_sql;
	$total     = $args ? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) : (int) $wpdb->get_var( $count_sql );
	$sql       = 'SELECT * FROM ' . digages_refunds_table() . ' WHERE ' . $where_sql . ' ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d';
	$query_args = array_merge( $args, array( $per_page, ( $page - 1 ) * $per_page ) );
	$records    = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ) );
	return array( 'records' => $records, 'total' => $total, 'page' => $page, 'pages' => max( 1, (int) ceil( $total / $per_page ) ) );
}

/** Return dashboard summary values. */
function digages_refunds_admin_summary() {
	global $wpdb;
	$table = digages_refunds_table();
	$rows  = $wpdb->get_results( "SELECT status, currency, COUNT(*) AS count, COALESCE(SUM(amount),0) AS amount FROM {$table} GROUP BY status, currency" );
	$data  = array( 'requested' => 0, 'under_review' => 0, 'approved' => 0, 'outstanding' => array() );
	foreach ( $rows as $row ) {
		if ( isset( $data[ $row->status ] ) ) {
			$data[ $row->status ] += (int) $row->count;
		}
		if ( in_array( $row->status, array( 'requested', 'under_review', 'approved', 'processing', 'failed' ), true ) ) {
			if ( ! isset( $data['outstanding'][ $row->currency ] ) ) { $data['outstanding'][ $row->currency ] = 0; }
			$data['outstanding'][ $row->currency ] += (float) $row->amount;
		}
	}
	return $data;
}

/** Render the Refunds dashboard. */
function digages_refunds_render_admin_page() {
	if ( ! digages_refunds_user_can( 'digages_view_refunds' ) ) {
		wp_die( esc_html__( 'You are not allowed to view refunds.', 'direct-payments-for-woocommerce' ) );
	}
	$data     = digages_refunds_admin_records();
	$summary  = digages_refunds_admin_summary();
	$status   = isset( $_GET['refund_status'] ) ? sanitize_key( wp_unslash( $_GET['refund_status'] ) ) : '';
	$search   = isset( $_GET['refund_search'] ) ? sanitize_text_field( wp_unslash( $_GET['refund_search'] ) ) : '';
	$outstanding_parts = array();
	foreach ( $summary['outstanding'] as $currency => $amount ) { $outstanding_parts[] = wc_price( $amount, array( 'currency' => $currency ) ); }
	$outstanding_html = $outstanding_parts ? implode( ' + ', $outstanding_parts ) : wc_price( 0, array( 'currency' => get_woocommerce_currency() ) );
	$digages_page_title = __( 'Refunds', 'direct-payments-for-woocommerce' );
	include_once dirname( __DIR__ ) . '/directpayment/header.php';
	?>
	<div class="wrap digages-refunds-page">
		<div class="digages-refunds-titlebar">
			<div><h1><?php esc_html_e( 'Manual refund workflow', 'direct-payments-for-woocommerce' ); ?></h1><p><?php esc_html_e( 'Review, approve, and record manually-sent customer refunds.', 'direct-payments-for-woocommerce' ); ?></p></div>
			<?php if ( digages_refunds_user_can( 'digages_create_refunds' ) ) : ?><button type="button" class="button button-primary digages-refund-open" data-refund-id="new"><span aria-hidden="true">＋</span><?php esc_html_e( 'New refund', 'direct-payments-for-woocommerce' ); ?></button><?php endif; ?>
		</div>

		<div class="digages-refund-cards">
			<div class="digages-refund-card"><span class="digages-refund-card__icon is-review">◷</span><span><?php esc_html_e( 'Awaiting review', 'direct-payments-for-woocommerce' ); ?><strong><?php echo esc_html( $summary['requested'] ); ?></strong></span></div>
			<div class="digages-refund-card"><span class="digages-refund-card__icon is-approval">♙</span><span><?php esc_html_e( 'Under review', 'direct-payments-for-woocommerce' ); ?><strong><?php echo esc_html( $summary['under_review'] ); ?></strong></span></div>
			<div class="digages-refund-card"><span class="digages-refund-card__icon is-approved">✓</span><span><?php esc_html_e( 'Approved, not sent', 'direct-payments-for-woocommerce' ); ?><strong><?php echo esc_html( $summary['approved'] ); ?></strong></span></div>
			<div class="digages-refund-card"><span class="digages-refund-card__icon is-amount">$</span><span><?php esc_html_e( 'Outstanding amount', 'direct-payments-for-woocommerce' ); ?><strong><?php echo wp_kses_post( $outstanding_html ); ?></strong></span></div>
		</div>

		<form method="get" class="digages-refund-filters">
			<input type="hidden" name="page" value="direct-payments-refunds">
			<label class="screen-reader-text" for="digages-refund-search"><?php esc_html_e( 'Search refunds', 'direct-payments-for-woocommerce' ); ?></label>
			<div class="digages-refund-search"><span>⌕</span><input id="digages-refund-search" name="refund_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search refund, order, or reference…', 'direct-payments-for-woocommerce' ); ?>"></div>
			<label><span><?php esc_html_e( 'Status', 'direct-payments-for-woocommerce' ); ?></span><select name="refund_status"><option value=""><?php esc_html_e( 'All statuses', 'direct-payments-for-woocommerce' ); ?></option><?php foreach ( array( 'requested', 'under_review', 'approved', 'processing', 'sent', 'failed', 'rejected', 'cancelled' ) as $slug ) : ?><option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $status, $slug ); ?>><?php echo esc_html( digages_refunds_status_label( $slug ) ); ?></option><?php endforeach; ?></select></label>
			<button class="button" type="submit"><?php esc_html_e( 'Filter', 'direct-payments-for-woocommerce' ); ?></button>
		</form>

		<div class="digages-refund-table-wrap">
			<table class="digages-refund-table">
				<thead><tr><th><?php esc_html_e( 'Refund', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Customer', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Order', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Amount', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Status', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Requested', 'direct-payments-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Assignee', 'direct-payments-for-woocommerce' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'direct-payments-for-woocommerce' ); ?></span></th></tr></thead>
				<tbody>
				<?php if ( ! $data['records'] ) : ?>
					<tr><td colspan="8" class="digages-refund-empty"><strong><?php esc_html_e( 'No refunds found', 'direct-payments-for-woocommerce' ); ?></strong><span><?php esc_html_e( 'New refund requests will appear here.', 'direct-payments-for-woocommerce' ); ?></span></td></tr>
				<?php else : foreach ( $data['records'] as $refund ) : $order = wc_get_order( $refund->order_id ); $assignee = $refund->assignee_id ? get_userdata( $refund->assignee_id ) : false; ?>
					<tr class="digages-refund-open" tabindex="0" role="button" data-refund-id="<?php echo esc_attr( $refund->id ); ?>">
						<td><strong>RF-<?php echo esc_html( sprintf( '%04d', $refund->id ) ); ?></strong></td>
						<td><?php echo esc_html( $order ? $order->get_formatted_billing_full_name() : __( 'Unknown customer', 'direct-payments-for-woocommerce' ) ); ?></td>
						<td><a href="<?php echo esc_url( $order ? $order->get_edit_order_url() : '#' ); ?>" onclick="event.stopPropagation()">#<?php echo esc_html( $order ? $order->get_order_number() : $refund->order_id ); ?></a></td>
						<td><?php echo wp_kses_post( wc_price( $refund->amount, array( 'currency' => $refund->currency ) ) ); ?></td>
						<td><span class="digages-refund-status is-<?php echo esc_attr( $refund->status ); ?>"><?php echo esc_html( digages_refunds_status_label( $refund->status ) ); ?></span></td>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $refund->created_at ) ) ); ?></td>
						<td><?php echo esc_html( $assignee ? $assignee->display_name : '—' ); ?></td>
						<td><button type="button" class="digages-refund-row-action" aria-label="<?php esc_attr_e( 'Open refund details', 'direct-payments-for-woocommerce' ); ?>">⋮</button></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>

		<div class="digages-refund-pagination"><span><?php echo esc_html( sprintf( __( '%1$d refund(s)', 'direct-payments-for-woocommerce' ), $data['total'] ) ); ?></span><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $data['page'], 'total' => $data['pages'], 'prev_text' => '‹', 'next_text' => '›' ) ) ); ?></div>
	</div>
	<div id="digages-refund-overlay" class="digages-refund-overlay" hidden></div>
	<aside id="digages-refund-drawer" class="digages-refund-drawer" aria-hidden="true" aria-labelledby="digages-refund-drawer-title"><div class="digages-refund-drawer__loading"><span class="spinner is-active"></span><p><?php esc_html_e( 'Loading refund…', 'direct-payments-for-woocommerce' ); ?></p></div></aside>
	<?php
}

/** Render a field from decrypted destination data. */
function digages_refunds_destination_row( $label, $value, $sensitive = false ) {
	if ( '' === trim( (string) $value ) ) { return; }
	$display_value = $sensitive ? digages_refunds_mask_value( $value ) : $value;
	?><div class="digages-refund-kv"><span><?php echo esc_html( $label ); ?></span><strong<?php if ( $sensitive ) : ?> data-raw="<?php echo esc_attr( $value ); ?>" data-masked="<?php echo esc_attr( $display_value ); ?>"<?php endif; ?>><?php echo esc_html( $display_value ); ?></strong></div><?php
}

/**
 * Render the complete refund workflow, including stages that have not happened yet.
 *
 * @param object $refund Refund record.
 * @param array  $events Audit events.
 */
function digages_refunds_render_admin_timeline( $refund, $events ) {
	$stages = array(
		'requested'    => array(
			'label'   => __( 'Requested', 'direct-payments-for-woocommerce' ),
			'pending' => __( 'Waiting for a refund request.', 'direct-payments-for-woocommerce' ),
		),
		'under_review' => array(
			'label'   => __( 'Under review', 'direct-payments-for-woocommerce' ),
			'pending' => __( 'Staff review has not started.', 'direct-payments-for-woocommerce' ),
		),
		'approved'     => array(
			'label'   => __( 'Approved', 'direct-payments-for-woocommerce' ),
			'pending' => __( 'Approval is still required.', 'direct-payments-for-woocommerce' ),
		),
		'sent'         => array(
			'label'   => __( 'Refund sent', 'direct-payments-for-woocommerce' ),
			'pending' => __( 'The refund has not been marked as sent.', 'direct-payments-for-woocommerce' ),
		),
	);
	$stage_events = array();
	foreach ( $events as $event ) {
		if ( isset( $stages[ $event->event_type ] ) ) {
			$stage_events[ $event->event_type ] = $event;
		}
	}
	$status_progress = array(
		'requested'    => 0,
		'under_review' => 1,
		'approved'     => 2,
		'processing'   => 2,
		'failed'       => 2,
		'sent'         => 3,
		'rejected'     => isset( $stage_events['under_review'] ) ? 1 : 0,
		'cancelled'    => isset( $stage_events['approved'] ) ? 2 : ( isset( $stage_events['under_review'] ) ? 1 : 0 ),
	);
	$completed_through = isset( $status_progress[ $refund->status ] ) ? $status_progress[ $refund->status ] : 0;
	?>
	<ol class="digages-refund-timeline">
		<?php foreach ( $stages as $slug => $stage ) : $index = array_search( $slug, array_keys( $stages ), true ); $event = isset( $stage_events[ $slug ] ) ? $stage_events[ $slug ] : false; $is_complete = $index <= $completed_through; $is_current = ! $is_complete && $index === $completed_through + 1; $actor = $event && $event->actor_id ? get_userdata( $event->actor_id ) : false; ?>
			<li class="<?php echo $is_complete ? 'is-complete' : ( $is_current ? 'is-current' : 'is-remaining' ); ?>">
				<span aria-hidden="true"><?php echo $is_complete ? '&#10003;' : esc_html( $index + 1 ); ?></span>
				<div>
					<strong><?php echo esc_html( $stage['label'] ); ?></strong>
					<p><?php echo esc_html( $event ? $event->message : $stage['pending'] ); ?></p>
					<small><?php if ( $event ) : echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $event->created_at ) ) ); echo $actor ? esc_html( ' · ' . $actor->display_name ) : ''; elseif ( $is_current ) : esc_html_e( 'Next step', 'direct-payments-for-woocommerce' ); else : esc_html_e( 'Remaining', 'direct-payments-for-woocommerce' ); endif; ?></small>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php
}

/** Render drawer HTML for AJAX. */
function digages_refunds_render_drawer( $refund = null ) {
	if ( ! $refund ) {
		?>
		<div class="digages-refund-drawer__head"><div><p><?php esc_html_e( 'Direct Payments', 'direct-payments-for-woocommerce' ); ?></p><h2 id="digages-refund-drawer-title"><?php esc_html_e( 'New refund', 'direct-payments-for-woocommerce' ); ?></h2></div><button type="button" class="digages-refund-close" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>">×</button></div>
		<form class="digages-refund-drawer__body digages-refund-action-form" data-action="create" enctype="multipart/form-data">
			<div class="digages-refund-section"><h3><?php esc_html_e( 'Refund details', 'direct-payments-for-woocommerce' ); ?></h3><label><?php esc_html_e( 'Direct Payments order ID', 'direct-payments-for-woocommerce' ); ?><input type="number" name="order_id" min="1" required></label><label><?php esc_html_e( 'Refund amount', 'direct-payments-for-woocommerce' ); ?><input type="number" name="amount" min="0.01" step="0.01" required></label><label><?php esc_html_e( 'Reason', 'direct-payments-for-woocommerce' ); ?><textarea name="reason" rows="3" required></textarea></label></div>
			<?php digages_refunds_render_destination_fields(); ?>
			<div class="digages-refund-drawer__foot"><button type="button" class="button digages-refund-close"><?php esc_html_e( 'Cancel', 'direct-payments-for-woocommerce' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Create refund', 'direct-payments-for-woocommerce' ); ?></button></div>
		</form>
		<?php return;
	}
	$order       = wc_get_order( $refund->order_id );
	$destination = digages_refunds_decrypt( $refund->destination_data );
	$events      = digages_refunds_get_events( $refund->id );
	$staff_notes = array_values( array_filter( $events, function ( $event ) { return 'note' === $event->event_type; } ) );
	$staff_notes = array_reverse( $staff_notes );
	$proof_url   = $refund->proof_attachment_id ? wp_get_attachment_url( $refund->proof_attachment_id ) : '';
	?>
	<div class="digages-refund-drawer__head"><div><p><?php esc_html_e( 'Direct Payments refund', 'direct-payments-for-woocommerce' ); ?></p><div class="digages-refund-titleline"><h2 id="digages-refund-drawer-title">RF-<?php echo esc_html( sprintf( '%04d', $refund->id ) ); ?></h2><span class="digages-refund-status is-<?php echo esc_attr( $refund->status ); ?>"><?php echo esc_html( digages_refunds_status_label( $refund->status ) ); ?></span></div><p><?php if ( $order ) : ?><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a> · <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?><?php endif; ?></p></div><button type="button" class="digages-refund-close" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>">×</button></div>
	<div class="digages-refund-drawer__body">
		<div class="digages-refund-amount"><span><?php echo esc_html( 'full' === $refund->refund_type ? __( 'Full refund', 'direct-payments-for-woocommerce' ) : __( 'Partial refund', 'direct-payments-for-woocommerce' ) ); ?></span><strong><?php echo wp_kses_post( wc_price( $refund->amount, array( 'currency' => $refund->currency ) ) ); ?></strong><?php if ( $order ) : ?><small><?php echo esc_html( sprintf( __( 'Order total: %s', 'direct-payments-for-woocommerce' ), wp_strip_all_tags( $order->get_formatted_order_total() ) ) ); ?></small><?php endif; ?></div>
		<div class="digages-refund-section"><h3><?php esc_html_e( 'Refund destination', 'direct-payments-for-woocommerce' ); ?></h3><div class="digages-refund-destination-icon">▣</div><?php digages_refunds_destination_row( __( 'Method', 'direct-payments-for-woocommerce' ), $refund->destination_method ); digages_refunds_destination_row( __( 'Account holder', 'direct-payments-for-woocommerce' ), isset( $destination['account_name'] ) ? $destination['account_name'] : '' ); digages_refunds_destination_row( __( 'Bank or provider', 'direct-payments-for-woocommerce' ), isset( $destination['provider'] ) ? $destination['provider'] : '' ); digages_refunds_destination_row( __( 'Account', 'direct-payments-for-woocommerce' ), isset( $destination['account'] ) ? $destination['account'] : '', true ); ?><button type="button" class="button-link digages-refund-reveal"><?php esc_html_e( 'Reveal details', 'direct-payments-for-woocommerce' ); ?></button></div>
		<div class="digages-refund-section"><h3><?php esc_html_e( 'Status timeline', 'direct-payments-for-woocommerce' ); ?></h3><?php digages_refunds_render_admin_timeline( $refund, $events ); ?></div>
		<div class="digages-refund-section"><h3><?php esc_html_e( 'Staff notes', 'direct-payments-for-woocommerce' ); ?></h3><div class="digages-refund-note-list"><?php if ( $staff_notes ) : foreach ( $staff_notes as $staff_note ) : $note_actor = $staff_note->actor_id ? get_userdata( $staff_note->actor_id ) : false; ?><article><div><strong><?php echo esc_html( $note_actor ? $note_actor->display_name : __( 'Staff', 'direct-payments-for-woocommerce' ) ); ?></strong><time><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $staff_note->created_at ) ) ); ?></time></div><p><?php echo nl2br( esc_html( $staff_note->message ) ); ?></p></article><?php endforeach; else : ?><p class="digages-refund-note-empty"><?php esc_html_e( 'No staff notes yet.', 'direct-payments-for-woocommerce' ); ?></p><?php endif; ?></div><form class="digages-refund-action-form digages-refund-note-form" data-action="add_note"><input type="hidden" name="refund_id" value="<?php echo esc_attr( $refund->id ); ?>"><textarea name="note" rows="3" placeholder="<?php esc_attr_e( 'Add a private note for staff…', 'direct-payments-for-woocommerce' ); ?>" required></textarea><button class="button" type="submit"><?php esc_html_e( 'Add note', 'direct-payments-for-woocommerce' ); ?></button></form></div>
		<?php if ( in_array( $refund->status, array( 'approved', 'processing', 'failed' ), true ) && digages_refunds_user_can( 'digages_send_refunds' ) ) : ?><div class="digages-refund-section"><h3><?php esc_html_e( 'Send confirmation', 'direct-payments-for-woocommerce' ); ?></h3><form class="digages-refund-action-form" data-action="mark_sent" enctype="multipart/form-data"><input type="hidden" name="refund_id" value="<?php echo esc_attr( $refund->id ); ?>"><div class="digages-refund-field-label"><?php esc_html_e( 'Refund proof', 'direct-payments-for-woocommerce' ); ?></div><?php digages_render_file_upload( array( 'id' => 'digages-refund-proof-' . $refund->id, 'name' => 'refund_proof', 'required' => true, 'max_bytes' => 10 * MB_IN_BYTES, 'max_label' => __( 'Max size: 10MB', 'direct-payments-for-woocommerce' ) ) ); ?><label><?php esc_html_e( 'Refund reference number', 'direct-payments-for-woocommerce' ); ?><input type="text" name="reference" maxlength="190" required></label><button class="button button-primary digages-refund-mark-sent" type="submit"><?php esc_html_e( 'Mark refund sent', 'direct-payments-for-woocommerce' ); ?></button></form></div><?php elseif ( 'sent' === $refund->status ) : ?><div class="digages-refund-section"><h3><?php esc_html_e( 'Refund confirmation', 'direct-payments-for-woocommerce' ); ?></h3><div class="digages-refund-kv"><span><?php esc_html_e( 'Reference', 'direct-payments-for-woocommerce' ); ?></span><strong><?php echo esc_html( $refund->reference ); ?></strong></div><?php if ( $proof_url ) : ?><a class="button" href="<?php echo esc_url( $proof_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View refund proof', 'direct-payments-for-woocommerce' ); ?></a><?php endif; ?></div><?php endif; ?>
	</div>
	<div class="digages-refund-drawer__foot">
		<?php if ( in_array( $refund->status, array( 'requested', 'under_review' ), true ) && digages_refunds_user_can( 'digages_manage_refunds' ) ) : ?><button type="button" class="button digages-refund-quick-action is-reject" data-action="reject" data-refund-id="<?php echo esc_attr( $refund->id ); ?>"><?php esc_html_e( 'Reject', 'direct-payments-for-woocommerce' ); ?></button><?php endif; ?>
		<?php if ( 'requested' === $refund->status && digages_refunds_user_can( 'digages_manage_refunds' ) ) : ?><button type="button" class="button digages-refund-quick-action" data-action="start_review" data-refund-id="<?php echo esc_attr( $refund->id ); ?>"><?php esc_html_e( 'Start review', 'direct-payments-for-woocommerce' ); ?></button><?php endif; ?>
		<?php if ( in_array( $refund->status, array( 'requested', 'under_review' ), true ) && digages_refunds_user_can( 'digages_approve_refunds' ) ) : ?><button type="button" class="button button-primary digages-refund-quick-action" data-action="approve" data-refund-id="<?php echo esc_attr( $refund->id ); ?>"><?php esc_html_e( 'Approve refund', 'direct-payments-for-woocommerce' ); ?></button><?php endif; ?>
	</div>
	<?php
}

/** Shared destination fields. */
function digages_refunds_render_destination_fields( $data = array(), $method = 'bank_transfer' ) {
	?><div class="digages-refund-section"><h3><?php esc_html_e( 'Customer refund account', 'direct-payments-for-woocommerce' ); ?></h3><label><?php esc_html_e( 'Destination method', 'direct-payments-for-woocommerce' ); ?><select name="destination_method"><option value="bank_transfer" <?php selected( $method, 'bank_transfer' ); ?>><?php esc_html_e( 'Bank transfer', 'direct-payments-for-woocommerce' ); ?></option><option value="mobile_money" <?php selected( $method, 'mobile_money' ); ?>><?php esc_html_e( 'Mobile money', 'direct-payments-for-woocommerce' ); ?></option><option value="wallet" <?php selected( $method, 'wallet' ); ?>><?php esc_html_e( 'Digital wallet', 'direct-payments-for-woocommerce' ); ?></option><option value="cryptocurrency" <?php selected( $method, 'cryptocurrency' ); ?>><?php esc_html_e( 'Cryptocurrency', 'direct-payments-for-woocommerce' ); ?></option></select></label><label><?php esc_html_e( 'Account holder', 'direct-payments-for-woocommerce' ); ?><input type="text" name="account_name" value="<?php echo esc_attr( isset( $data['account_name'] ) ? $data['account_name'] : '' ); ?>" required></label><label><?php esc_html_e( 'Bank or provider', 'direct-payments-for-woocommerce' ); ?><input type="text" name="provider" value="<?php echo esc_attr( isset( $data['provider'] ) ? $data['provider'] : '' ); ?>" required></label><label><?php esc_html_e( 'Account number, handle, or address', 'direct-payments-for-woocommerce' ); ?><input type="text" name="account" value="<?php echo esc_attr( isset( $data['account'] ) ? $data['account'] : '' ); ?>" autocomplete="off" required></label></div><?php
}

/** AJAX: load drawer. */
function digages_refunds_ajax_drawer() {
	check_ajax_referer( 'digages_refunds_admin', 'nonce' );
	if ( ! digages_refunds_user_can( 'digages_view_refunds' ) ) { wp_send_json_error( __( 'Unauthorized.', 'direct-payments-for-woocommerce' ), 403 ); }
	$id = isset( $_GET['refund_id'] ) ? sanitize_text_field( wp_unslash( $_GET['refund_id'] ) ) : '';
	$refund = 'new' === $id ? null : digages_refunds_get( absint( $id ) );
	if ( 'new' !== $id && ! $refund ) { wp_send_json_error( __( 'Refund not found.', 'direct-payments-for-woocommerce' ), 404 ); }
	ob_start(); digages_refunds_render_drawer( $refund ); $html = ob_get_clean();
	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_digages_refund_drawer', 'digages_refunds_ajax_drawer' );

/** AJAX: perform a workflow action. */
function digages_refunds_ajax_action() {
	check_ajax_referer( 'digages_refunds_admin', 'nonce' );
	$action = isset( $_POST['refund_action'] ) ? sanitize_key( wp_unslash( $_POST['refund_action'] ) ) : '';
	$id     = isset( $_POST['refund_id'] ) ? absint( $_POST['refund_id'] ) : 0;
	$result = true;

	if ( 'create' === $action ) {
		if ( ! digages_refunds_user_can( 'digages_create_refunds' ) ) { wp_send_json_error( __( 'Unauthorized.', 'direct-payments-for-woocommerce' ), 403 ); }
		$result = digages_refunds_create( array( 'order_id' => isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0, 'amount' => isset( $_POST['amount'] ) ? wc_clean( wp_unslash( $_POST['amount'] ) ) : 0, 'reason' => isset( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '', 'destination_method' => isset( $_POST['destination_method'] ) ? sanitize_text_field( wp_unslash( $_POST['destination_method'] ) ) : '', 'destination' => array( 'account_name' => isset( $_POST['account_name'] ) ? wp_unslash( $_POST['account_name'] ) : '', 'provider' => isset( $_POST['provider'] ) ? wp_unslash( $_POST['provider'] ) : '', 'account' => isset( $_POST['account'] ) ? wp_unslash( $_POST['account'] ) : '' ) ) );
		if ( ! is_wp_error( $result ) ) { $id = $result; }
	} elseif ( 'add_note' === $action ) {
		if ( ! digages_refunds_user_can( 'digages_manage_refunds' ) ) { wp_send_json_error( __( 'Unauthorized.', 'direct-payments-for-woocommerce' ), 403 ); }
		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( ! $note ) { $result = new WP_Error( 'empty_note', __( 'Enter a staff note.', 'direct-payments-for-woocommerce' ) ); } else { digages_refunds_add_event( $id, 'note', $note, 'staff' ); }
	} elseif ( in_array( $action, array( 'start_review', 'approve', 'reject' ), true ) ) {
		$cap = 'approve' === $action ? 'digages_approve_refunds' : 'digages_manage_refunds';
		if ( ! digages_refunds_user_can( $cap ) ) { wp_send_json_error( __( 'Unauthorized.', 'direct-payments-for-woocommerce' ), 403 ); }
		$map = array( 'start_review' => 'under_review', 'approve' => 'approved', 'reject' => 'rejected' );
		$result = digages_refunds_set_status( $id, $map[ $action ] );
	} elseif ( 'mark_sent' === $action ) {
		if ( ! digages_refunds_user_can( 'digages_send_refunds' ) ) { wp_send_json_error( __( 'Unauthorized.', 'direct-payments-for-woocommerce' ), 403 ); }
		$proof = digages_refunds_upload_proof( 'refund_proof', $id );
		$result = is_wp_error( $proof ) ? $proof : digages_refunds_mark_sent( $id, isset( $_POST['reference'] ) ? wp_unslash( $_POST['reference'] ) : '', $proof );
	} else {
		$result = new WP_Error( 'unknown_action', __( 'Unknown refund action.', 'direct-payments-for-woocommerce' ) );
	}

	if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 ); }
	wp_send_json_success( array( 'refundId' => $id, 'message' => __( 'Refund updated successfully.', 'direct-payments-for-woocommerce' ) ) );
}
add_action( 'wp_ajax_digages_refund_action', 'digages_refunds_ajax_action' );
