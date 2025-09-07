<?php

/** Attendees Report - Reusable Functions
 ** Any queries or updates that are run inside of multiple callbacks
***************************************************************/


/* Refresh Attendees Tables, including archived */
function refresh_attendees_table( $event_id ) {

	$html = array();
	$archives = array();
	$attendees = Tribe__Tickets__Tickets::get_event_attendees( $event_id );

	if ( $attendees ) :

		ob_start(); //  Capture all valid attendees
		foreach( $attendees as $attendee ) :

			$is_archived = get_post_meta( $attendee['attendee_id'], '_player_archived', true );

			if ( $is_archived ) :
				array_push( $archives, $attendee);
			else :
				get_template_part( 'template-parts/reports/attendees', 'report-content', array( 'attendee' => $attendee, 'event_id' => $event_id ) );
			endif;

		endforeach;

		$html['#attendee_rows'] = ob_get_clean(); // Assign our valid attendees to an array

		ob_start();  // Capture all of our archived attendees

		if ( $archives ) :

			do_action('ps_before_archived_attendees');

				foreach ( $archives as $archive ) :

					get_template_part( 'template-parts/reports/attendees', 'report-content', array( 'attendee' => $archive, 'event_id' => $event_id ) );

				endforeach;

			do_action('ps_after_archived_attendees');

			$html['#archived_attendees'] = ob_get_clean();

		else :

			$html['#archived_attendees'] = '';

		endif;

		return $html;

	else :

		return $html;

	endif;

}

/* End Reusable ***********************************************/


/** Attendees Report - Update Attendee Status
***************************************************************/
add_action( 'wp_ajax_nopriv_bulk_attendee', 'bulk_attendee_ajax' );
add_action( 'wp_ajax_bulk_attendee', 'bulk_attendee_ajax');

function bulk_attendee_ajax() {

	if ( current_user_can( 'edit_posts' ) && isset( $_POST['attendees'] ) && isset( $_POST['bulk_action'] ) ) :

		$event_id = $_POST['eid'];

		if ( $_POST['bulk_action'] =='checkin' || $_POST['bulk_action'] == 'uncheckin' || $_POST['bulk_action'] =='archive' ) :

			foreach( $_POST['attendees'] as $attendee_id ) {
				$attendee_id = intval( $attendee_id );
				$provider = 'Tribe__Tickets_Plus__Commerce__WooCommerce__Main';
				$provider = Tribe__Tickets__Tickets::get_ticket_provider_instance( $provider );

				if ( $_POST['bulk_action'] =='archive' ) :

					update_post_meta( $attendee_id, '_player_archived', true );

				elseif ( $_POST['bulk_action'] == 'checkin' ) :

					// Pass the control to the child object
					$did_checkin = $provider->checkin( $attendee_id );
					$provider->clear_attendees_cache( $event_id );

				elseif ( $_POST['bulk_action'] == 'uncheckin' ) :

					// Pass the control to the child object
					$did_checkin = $provider->uncheckin( $attendee_id );
					$provider->clear_attendees_cache( $event_id );

				endif;

			}

		endif;

		$html = refresh_attendees_table( $event_id );
		echo wp_json_encode( $html );

	else :

		wp_send_json_error( "Cheatin' huh?" );

	endif;

	wp_die();

}

/** Attendees Report - Refresh Attendees Table
***************************************************************/
add_action( 'wp_ajax_nopriv_attendee_refresh', 'attendee_refresh_ajax' );
add_action( 'wp_ajax_attendee_refresh', 'attendee_refresh_ajax');

function attendee_refresh_ajax() {

	if ( current_user_can( 'edit_posts' ) && isset( $_POST['eid'] ) ) :

		$refresh = $_POST['refresh'] ?: null;
		$event_id = $_POST['eid'];
		$attendees = Tribe__Tickets__Tickets::get_event_attendees( $event_id );

		if ( $attendees ) :

			foreach( $attendees as $attendee ) :

				if ( $refresh ) :

					update_post_meta( $attendee['attendee_id'], '_player_archived', false );

				endif;

				get_template_part( 'template-parts/reports/attendees', 'report-content', array( 'attendee' => $attendee, 'event_id' => $event_id ) );

			endforeach;

		endif;

	endif;

	wp_die();

}

/** Attendees Report - Refresh Welcome Panel
***************************************************************/
add_action( 'wp_ajax_nopriv_attendee_dashboard_refresh', 'attendee_dashboard_refresh_ajax' );
add_action( 'wp_ajax_attendee_dashboard_refresh', 'attendee_dashboard_refresh_ajax');

function attendee_dashboard_refresh_ajax() {

	if ( isset( $_POST['eid'] ) ) :

		$event_id = $_POST['eid'];
		$tickets = Tribe__Tickets__Tickets::get_all_event_tickets( $event_id );
		$orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_orders( $event_id );
		$valid_orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders ); //strips out cancelled orders
		$event_refunds = Organization_Event_Reports::ps_get_event_refunds( $valid_orders ); // get order refunds


		if ( $event_id && $tickets && $event_refunds) :

			get_template_part( 'template-parts/reports/attendees', 'report-dashboard', array( 'event_id' => $event_id, 'tickets' => $tickets, 'event_refunds' => $event_refunds ) );

		endif;

	endif;

	wp_die();

}

/** Attendees Report - Unarchive Single Attendee
***************************************************************/
add_action( 'wp_ajax_nopriv_unarchive_attendee', 'unarchive_attendee_ajax' );
add_action( 'wp_ajax_unarchive_attendee', 'unarchive_attendee_ajax');

function unarchive_attendee_ajax() {

	if ( current_user_can( 'edit_posts' ) && isset( $_POST['eid'] ) && isset( $_POST['aid'] ) ) :

		$attendee_id = $_POST['aid'];
		$event_id = $_POST['eid'];

		update_post_meta( $attendee_id, '_player_archived', false );

		$html = refresh_attendees_table( $event_id );
		echo wp_json_encode( $html );

	endif;

	wp_die();

}


/** Attendees Report - Generate Notes Modal Content
***************************************************************/
add_action( 'wp_ajax_nopriv_notes_panel', 'notes_panel_ajax' );
add_action( 'wp_ajax_notes_panel', 'notes_panel_ajax');

function notes_panel_ajax() {

	if ( ! wp_verify_nonce(  $_POST['nonce'], 'attendee-nonce' ) ) :
		die( __( 'Security check', 'textdomain' ) );
	endif;

	if ( isset( $_POST['eid'] ) && isset( $_POST['aid'] ) ) :

		$event_id = $_POST['eid'];
		$attendee_id = $_POST['aid'];
		$attendee_name = $_POST['aname'];

		get_template_part( 'template-parts/reports/notes', 'modal', array( 'eid' => $event_id, 'aid' => $attendee_id, 'aname' => $attendee_name ) );

	endif;

	wp_die();

}

/** Attendees Report - Update Attendee Notes
***************************************************************/
add_action( 'wp_ajax_nopriv_update_notes', 'update_notes_ajax' );
add_action( 'wp_ajax_update_notes', 'update_notes_ajax');

function update_notes_ajax() {

	if ( ! wp_verify_nonce(  $_POST['nonce'], 'attendee-notes' ) ) :
		die( __( 'Security check', 'textdomain' ) );
	endif;

	if ( isset( $_POST['eid'] ) && isset( $_POST['aid'] ) ) :

		$event_id = $_POST['eid'];
		$attendee_id = $_POST['aid'];
		$notes = $_POST['notes'];

		update_post_meta( $attendee_id, '_ps_attendee_notes', $notes );

		$html = refresh_attendees_table( $event_id );

		ob_start();

		?>
		<div class="loader hide"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>
		<h5>Notes for <strong><?php echo $attendee_id; ?></strong></h5>
		<textarea id="notes-area" name="notes" rows="8" cols="50"><?php echo $notes; ?></textarea>
		<button type="button" class="button notes-update" data-aid="<?php echo $attendee_id; ?>" data-eid="<?php echo $event_id; ?>" data-nonce="<?php echo wp_create_nonce( 'attendee-notes' ); ?>">Save</button>
		<button type="button" class="button notes-modal-close">Close</button>
		<?php

		$html['#notes-modal'] = ob_get_clean();

		echo wp_json_encode( $html );

	endif;

	wp_die();

}


/** Attendees Report - Export Attendees
***************************************************************/
add_action( 'wp_ajax_nopriv_attendee_export', 'attendee_export_ajax' );
add_action( 'wp_ajax_attendee_export', 'attendee_export_ajax');

function generate_attendee_export() {
	
	if ( current_user_can( 'edit_posts' ) && isset( $_POST['eid'] ) ) :

		$event_id = $_POST['eid'];

		/* ROWS (Attendees) */

		/* If they are filtering out Attendees - Get the selected Attendee Id's */
		if ( isset( $_POST['attendees'] ) ) {

			$attendee_ids = $_POST['attendees'];
			$attendees    = array();

			foreach ( $attendee_ids as $attendee_id ) :
				$attendee = tribe_tickets_get_attendees( $attendee_id );
				array_push( $attendees, $attendee[0] );
			endforeach;

		} else {

			/* Else get all of the Attendees for the event */
			$orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_orders( $event_id );
			$valid_orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders ); //strips out cancelled orders
			$event_refunds = Organization_Event_Reports::ps_get_event_refunds( $valid_orders ); // get order refunds
			$order_ids = Organization_Event_Reports::ps_get_order_ids( $valid_orders ); // Valid Order Id's
			$attendees = Organization_Event_Reports::ps_get_event_attendees( $event_id, $order_ids );

		}
		
		if ( isset( $_POST['columns'] ) ) {
			$columns = map_deep( wp_unslash( $_POST['columns'] ), 'sanitize_text_field' );
		} else {
			$columns = [];
			$export_options = Organization_Event_Reports::ps_get_export_options( $event_id );
			foreach( $export_options as $key => $val ) {
				$columns[] = $key;
			}
		}
		
		$labels  = array(
			'status'      => 'Status',
			'order_date'  => 'Date',
			'order_id'    => 'Order',
			'order_name'  => 'Order name',
			'order_email' => 'Order email',
			'order_phone' => 'Order phone',
			'ticket_name' => 'Ticket',
			'check_in'    => 'Check in',
			'waiver'	 => 'Waiver Acknowledge',
		);

		// Build the data for each attendee.
		$raw = array();
		foreach ( $attendees as $attendee ) {
			$order = wc_get_order( $attendee['order_id'] );

			$name  = '';
			$email = '';
			$phone = '';

			if ( $order ) {
				$name  = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
				$email = $order->get_billing_email();
				$phone = $order->get_billing_phone();
			}

			$row = array_combine( $columns, array_fill( 0, count( $columns ), '' ) );

			$row['status']      = $attendee['order_status'] == 'processing' ? 'Processed' : ucwords( str_replace('-', ' ', $attendee['order_status'] ) ); // Needs mapped.
			$row['order_date']  = $attendee['purchase_time'];
			$row['order_id']    = $attendee['order_id'];
			$row['order_name']  = $name;
			$row['order_email'] = $email;
			$row['order_phone'] = $phone;
			$row['ticket_name'] = $attendee['ticket'];
			$row['check in']    = $attendee['check_in'] ? 'Yes' : 'No';
			$row['waiver']		= 'Y';

			foreach ( $attendee['attendee_meta'] as $meta ) {
				$labels[ $meta['slug'] ] = $meta['label'];
				$row[ $meta['slug'] ]    = $meta['value'];
			}

			foreach ( $row as $column => $value ) {
				if ( ! in_array( $column, $columns, true ) ) {
					unset( $row[ $column ] );
				}
			}

			$raw[] = $row;
		}

		// Build headers.
		$headers = array();
		foreach ( $raw as $row ) {
			foreach ( $row as $column => $value ) {
				if ( ! in_array( $column, $headers, true ) && isset( $labels[ $column ] ) ) {
					$headers[ $column ] = $labels[ $column ];
				}
			}
		}

		// Build the actual export.
		$export = array();
		foreach ( $raw as $row ) {
			$data = array();
			foreach ( $headers as $column => $label ) {
				$data[ $column ] = $row[ $column ] ?? '';

				if ( is_array( $data[ $column ] ) ) {
					$data[ $column ] = implode( ',', $data[ $column ] );
				}
			}
			$export[] = $data;
		}

		// Write the CSV.
		$output = fopen( 'php://output', 'w' );

		fputcsv( $output, $headers );

		foreach ( $export as $row ) {
			fputcsv( $output, $row );
		}

		fclose( $output );

	endif;

	wp_die();

}

/* Our hook Callback to start everything off */
function attendee_export_ajax() {
	
	
	
	if ( current_user_can( 'edit_posts' ) && isset( $_POST['nonce'] ) &&  wp_verify_nonce( $_POST['nonce'], 'filtered-export' ) ) {

		generate_attendee_export();

	}  else {
	
		 return null;

	 }


}


/** Sales Report - Update Order Status
***************************************************************/
add_action( 'wp_ajax_nopriv_bulk_update', 'bulk_update_ajax' );
add_action( 'wp_ajax_bulk_update', 'bulk_update_ajax');

function bulk_update_ajax() {

	if ( isset( $_POST['orders'] ) && isset( $_POST['bulk_action'] ) ) :

		foreach( $_POST['orders'] as $order_id ) {

			$order = new WC_Order( $order_id );

			if ( !empty( $order ) ) {
				$old_status = $order->get_status();
				$order->update_status( $_POST['bulk_action'] );
				//$message = 'Order status changed from ' .$old_status. ' to ' .$_POST['bulk_action']. ' by event organizer.';
				//$order->add_order_note( $message );
			}

		}

		$event_id = $_POST['eid'];

		$event_orders = Organization_Event_Reports::ps_get_event_orders( $event_id );

		if ( $event_orders ) :

			foreach( $event_orders as $order ) :

				$order = new WC_Order( $order->get_id());
				get_template_part( 'template-parts/reports/sales', 'report-content', array( 'order' => $order, 'event_id' => $event_id ) );

			endforeach;

		endif;

	endif;

	wp_die();

}

/** Sales Report - Generate Refund Modal Content
***************************************************************/
add_action( 'wp_ajax_nopriv_refund_options', 'refund_options_ajax' );
add_action( 'wp_ajax_refund_options', 'refund_options_ajax');

function refund_options_ajax() {

	if ( isset( $_POST['eid'] ) && isset( $_POST['oid'] ) ) :

		$event_id = $_POST['eid'];
		$order_ids = $_POST['oid'];
		/*
		 * Decided to have 2 separate template files here instead of doing a slew of conditionals in a single template
		 * If it's a bulk refund the order_ids will be an array, otherwise a single string
		 */
		if ( is_array( $order_ids ) ) :
			get_template_part( 'template-parts/reports/refunds', 'modal-bulk', array( 'event_id' => $event_id, 'order_ids' => $order_ids ) );
		else :
			get_template_part( 'template-parts/reports/refunds', 'modal', array( 'event_id' => $event_id, 'order_id' => $order_ids ) );
		endif;

	endif;

	wp_die();

}

/** Sales Report - Initialize Refund
 *
 * This callback is triggered when an Organization issues a refund on the Sales Report
 * page for a given event.  The modal with options for a refund is triggered via the "Actions"
 * Ellipsis on the table row for that order.  As of now, refunds issued through this page will always attempt
 * to refund the payment through the origin Gateway (Justifi or Paypal).
 *
***************************************************************/

/* Single and Bulk Refunds */
add_action( 'wp_ajax_nopriv_modal_refund_init', 'modal_refund_init_ajax' );
add_action( 'wp_ajax_modal_refund_init', 'modal_refund_init_ajax');

function modal_refund_init_ajax() {

	$json_data = $_POST['args'];
	$refund_data = json_decode( html_entity_decode( stripslashes ($json_data ) ) );

	error_log( print_r( $refund_data, true ));

	/* Verify the request was made from within */
	$nonce = $refund_data->nonce;
	if ( ! wp_verify_nonce( $nonce, 'modal-refund' ) ) :
		die( __( 'Security check', 'textdomain' ) );
	endif;

	$event_id = $refund_data->eid;
	$order_ids = $refund_data->oid;
	$order_ids = explode("|", $order_ids);
	$refund_full = $refund_data->refund_full;
	$refund_amount = $refund_data->refund_amount;
	$refund_data->reason ? $reason = sanitize_text_field( $refund_data->reason ) : $reason = 'no reason specified';
	$restock = sanitize_text_field( $refund_data->restock );
	$refund_errors = array();
	$i++;

	foreach( $order_ids as $order_id  ) {

		$order = wc_get_order( $order_id );

		if ( $refund_full ) { // Full refund

			$amount = $order->get_remaining_refund_amount();
			$fees = $order->get_total_fees();
			$refund_total = $amount - $fees;

		}  else {

			$refund_total = $refund_amount;

		}

		/* elseif ( !$refund_full && $refund_amount ) { // Partial Refund

			$refund_total = $refund_amount;

		} */

		if ( $refund_total <= $order->get_subtotal() ) {

			$args = array(
				'amount' => $refund_total,
				'reason' => $reason,
				'order_id' => $order_id,
				'refund_payment' => true, // Attempts Gateway
				'restock_items'  => $restock,
			);

			$refund = wc_create_refund( $args );

			if ( is_wp_error( $refund ) ) { // Set up notices

				$response[$i][] = 'Refund Error';
				$response[$i][] = $order_id;
				$response[$i][] = $refund->get_error_message();

			} else {

				$order->update_status( 'refunded' );
				$response[$i][] = 'Refund Success';
				$response[$i][] = $order_id;

			}

		}

		$i++;
	}


	// Refresh the Refund Form inside of the modal ------------------------------------
	// Even though we're handling single and bulk refunds we can still get away with only refreshing the modal content
	// with the refund-modal-bulk template.  We're passing in a notice which hides all of the fields and displays the response.
	// The single modal template will load when the user triggers another refund from the actions panel

	$html = array();
	ob_start();
	get_template_part( 'template-parts/reports/refunds', 'modal-bulk', array( 'event_id' => $event_id, 'order_ids' => $order_ids, 'notice' => $response ) );
	$html['#refund_modal'] = ob_get_clean();

	// Refresh the Sales table with the updated orders
	$orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_orders( $event_id );
	$valid_orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders );
	$order_idz = Organization_Event_Reports::ps_get_order_ids( $valid_orders );
	$query = new WC_Order_Query( array(
		'limit'				=> 9999,
		'post__in' 			=> $order_idz,
		'orderby' 			=> 'date',
	) );
	$event_orders = $query->get_orders();

	ob_start();
	foreach( $event_orders as $order ) :

		$order = wc_get_order( $order->get_id() );
		get_template_part( 'template-parts/reports/sales', 'report-content', array( 'order' => $order, 'event_id' => $event_id ) );

	endforeach;
	$html['#event_orders'] =  ob_get_clean();

	// Refreshes the Sales Dashboard
	$tickets = Tribe__Tickets__Tickets::get_event_tickets( $event_id );
	$event_refunds = Organization_Event_Reports::ps_get_event_refunds( $valid_orders );
	ob_start();
	get_template_part( 'template-parts/reports/sales', 'report-dashboard', array( 'tickets' => $tickets, 'event_id' => $event_id, 'event_refunds' => $event_refunds, 'order_ids' => $order_idz ) );
	$html['.sales-dashboard'] =  ob_get_clean();

	echo wp_json_encode( $html );

	wp_die();

}

/* Sales Report - Apply "Credited" status to Order Meta
***************************************************************/
add_action( 'wp_ajax_nopriv_sales_apply_credit', 'sales_apply_credit_ajax' );
add_action( 'wp_ajax_sales_apply_credit', 'sales_apply_credit_ajax');

function sales_apply_credit_ajax() {

	if ( isset( $_POST['oid'] ) && isset( $_POST['eid'] ) ) {

		$order_id = $_POST['oid'];
		$event_id = $_POST['eid'];

		update_post_meta( $_POST['oid'], '_ps_credit_applied', true );

		$order = new WC_Order( $order_id );

		if ( !empty( $order ) ) {
			$old_status = $order->get_status();
			$order->update_status( 'processing' );
			//$message = 'Order status changed from ' .$old_status. ' to ' .$_POST['bulk_action']. ' by event organizer.';
			//$order->add_order_note( $message );
		}

		$event_orders = Organization_Event_Reports::ps_get_event_orders( $event_id );

		if ( $event_orders ) :

			foreach( $event_orders as $order ) :

				$order = new WC_Order( $order->get_id());
				get_template_part( 'template-parts/reports/sales', 'report-content', array( 'order' => $order, 'event_id' => $event_id ) );

			endforeach;

		endif;

	}

	wp_die();

}


/** Sales Report - Email Invoice
***************************************************************/
add_action( 'wp_ajax_nopriv_ps_email_invoice', 'ps_email_invoice' );
add_action( 'wp_ajax_ps_email_invoice', 'ps_email_invoice');

function ps_email_invoice() {

	if ( isset( $_POST['oid'] ) ) :

		$response = Organization_Event_Reports::ps_send_order_email( $_POST['oid'] );
		echo $response;

	endif;

	wp_die();

}

/** Sales Report - Resend Tickets
***************************************************************/
add_action( 'wp_ajax_nopriv_ps_resend_tix', 'ps_resend_tix' );
add_action( 'wp_ajax_ps_resend_tix', 'ps_resend_tix');

function ps_resend_tix() {

	if ( isset( $_POST['oid'] ) ) :

		$order = wc_get_order( $_POST['oid'] );

		/* ------ Copy / Paste from event-tickets-plus/src/Tribe/Commerce/WooCommerce/Main.php */

		// Ensure $order_ref is a WC_Order object.
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order );
		}

		// Once we normalize we need it to be a WC_Order.
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$order_id = $order->get_id();
		$order->update_meta_data('_tribe_mail_sent','1');
		$order->save_meta_data();

		// Ensure WC_Emails exists else our attempt to mail out tickets will fail.
		WC_Emails::instance();

		/**
		 * Fires when a ticket order is complete.
		 *
		 * Back-compatibility action hook.
		 *
		 * @since 4.1
		 *
		 * @param int $order_id The order post ID for the ticket.
		 */
		do_action(
			'wootickets-send-tickets-email',
			$order_id
		);

		echo '<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Email sent.</span>';

		/* --------- End Copy / Paste ----------- */

	endif;

	wp_die();

}
