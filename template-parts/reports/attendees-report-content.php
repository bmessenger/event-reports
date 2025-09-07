<?php
$attendee = $args['attendee'];
$order = wc_get_order( $attendee['order_id'] );
$eid = $args['event_id'];
$checked_in = $attendee['check_in'] ? 'tickets_checked' : '';
$waiver =  $args['waiver'];
$details = array();
$meta_group = $attendee['attendee_meta'];
$reason = '';

foreach( $meta_group as $meta ) :
	$details[ str_replace(' ', '_', $meta['label']) ] = $meta['value'];
endforeach;

if ( $order->get_status() === 'refund-requested' ) :
	$request_meta = get_post_meta( $order->get_ID(), 'smart_refunder_two_step_refund_params' );
	$request_meta[0]['reason'] ? $reason = $request_meta[0]['reason'] : $reason = '';
endif;

if ( $order->get_status() === 'refunded' ) :
	$refundable = $order->get_remaining_refund_amount() - $order->get_total_fees();
endif;

$is_archived = get_post_meta( $attendee['attendee_id'], '_player_archived', true );

?>
<tr class="attendee-row row-<?php echo $attendee['attendee_id']. ' ' .$checked_in; ?> <?php echo $is_archived == true ? 'archived ' : ''; ?>row-sort">
	
	<?php if ( !$is_archived ) : ?>
		<td class="order-meta order-update" data-playerID="<?php echo $details['Player_ID']; ?>">
			<span class="mobile-label">Select:</span>
			<input type="checkbox" name="attendee[]" value="<?php echo $attendee['attendee_id']; ?>" class="order-select">
		</td>
	<?php endif; ?>
	
	<td class="order-meta order-actions ticket column-ticket has-row-actions column-primary">
		<span class="mobile-label">Actions:</span>
		<div class="ps-field-settings-toggle">
			<i class="far fa-ellipsis-v" aria-hidden="true"></i>
			<div class="ps-field-settings">
				<?php echo Organization_Event_Reports::ps_attendee_report_actions( $attendee, $eid, $order ); ?>
			</div>
		</div>
	</td>
	<td class="order-meta order-status <?php echo sanitize_title( $order->get_status() ); ?>">
		<span class="mobile-label">Status:</span>
		<span class="<?php echo $reason ? "tooltip" : ""; ?>">
			<?php 
			echo wc_get_order_status_name( $order->get_status() );
			if ( get_post_meta( $order->get_id(), '_ps_credit_applied', true ) == true ) {
				echo '<span class="credit-status">Credited</span>';
			}
			echo $reason ? '<span>Reason:<br>' .$reason. '</span>' : '';
	
			if ( $order->get_status() === 'refunded' ) {
				if ( $refundable > 0 && $refundable < $order->get_subtotal() ) {
					echo '<span class="refund-type partial-refund">Partial</span>';
				} else if ( $refundable == 0 ) {
					echo '<span class="refund-type full-refund">Full</span>';
				}
			}
			?>
		</span>
	</td>
	<td class="order-meta order-date <?php echo date('Y-m-d', strtotime( $order->get_date_created() ) ) ?>" data-date="<?php echo date('Y-m-d', strtotime( $order->get_date_created() ) ) ?>">
		<span class="mobile-label">Date:</span>
		<?php echo date('F jS, Y', strtotime( $attendee['purchase_time']) ) ?>
	</td>
	<td class="order-meta order-id <?php echo 'order-' .$attendee['order_id'] ?>">
		<span class="mobile-label">Order ID:</span>
		<?php echo $attendee['order_id'] ?>
	</td>
	<td class="order-meta order-ticket-type <?php echo sanitize_title( $attendee['ticket'] ) ?>">
		<span class="mobile-label">Ticket:</span>
		<?php echo $attendee['ticket'] ?>
	</td>
	<td class="order-meta order-customer" data-sort="<?php echo sanitize_title( $details['Last_Name'] ) ?>">
		<span class="mobile-label">Name:</span>
		<?php 
		if ( !empty( get_post_meta( $attendee['attendee_id'], '_ps_attendee_notes', true ) ) ) {
			echo '<a class="info" href="#notes-panel"><i class="fa fa-info-circle" aria-hidden="true"></i></a>';
		}
		echo $details['Last_Name']. ', ' .$details['First_Name'];
		?>
	</td>
	<td class="order-meta order-email">
		<span class="mobile-label">Email:</span>
		<a href="mailto:<?php echo $attendee['holder_email']; ?>"><?php echo $attendee['holder_email'] ?></a>
	</td>
	<td class="order-meta order-phone">
		<span class="mobile-label">Phone:</span>
		<a href="tel:+1<?php echo $order->get_billing_phone(); ?>"><?php echo $order->get_billing_phone(); ?></a>
	</td>
	<?php if ( $waiver == 'text' ) : ?>
		<td class="order-meta waiver">
			<span class="mobile-label">Waiver Acknowledge:</span>
			Y
		</td>
	<?php endif; ?>
	<td class="order-meta order-details">
		<a href="#" class="meta-expand">View Details</a>
	</td>
	<td class="order-meta order-checkin has-row-actions">
		<div class="row-actions">
			<?php if ( !$is_archived ) : ?>
				<span class="inline">
					<a href="#" class="tickets_checkin" data-attendee-id="<?php echo $attendee['attendee_id'] ?>" data-event-id="<?php echo $eid ?>" data-provider="Tribe__Tickets_Plus__Commerce__WooCommerce__Main">Check In</a>
					<a href="#" class="tickets_uncheckin" data-attendee-id="<?php echo $attendee['attendee_id'] ?>" data-event-id="<?php echo $eid ?>" data-provider="Tribe__Tickets_Plus__Commerce__WooCommerce__Main">Undo Check In</a>
				</span>
			<?php endif; ?>
		</div>
	</td>
</tr>
<tr class="meta-row row-<?php echo $attendee['attendee_id'] ?>">
	<td colspan="1"></td>
	<td colspan="5">
		<?php 
		$i = 1;
		$count = count( $details ); // Get the count of the array
		$half_count = ceil( $count / 2 ); // Divide by 2 and round down
		
		foreach( $details as $label => $value ) : 
			
			if ( $half_count == $i ) :
				echo '</td><td colspan="5">';
			endif;
			//print_r( $label );
			$label == 'Player_ID' ? $label = 'Profile ID' : $label = $label;
			echo '<p><strong>' .str_replace( '_', ' ', $label ). ':</strong> ' .$value. '</p>';
			$i++;
		endforeach;
		?>
	</td>
</tr>	
		