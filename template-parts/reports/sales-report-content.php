<?php
$order = $args['order'];
$eid = $args['event_id'];
$tix = '';

foreach ( $order->get_items() as $item_id => $item ) :
	$tix .= ' ' .sanitize_title( $item->get_name() );
	//print_r( $item );
	//$meta = wc_get_order_item_meta( $item_id, '_tribe_wooticket_attendee_optout' );
	//error_log( print_r( $meta, true ) );

endforeach;

if ( $order->get_status() === 'refund-requested' ) :
	$request_meta = get_post_meta( $order->get_ID(), 'smart_refunder_two_step_refund_params' );
	$reason = $request_meta && $request_meta[0]['reason'] ? $request_meta[0]['reason'] : null;
endif;

if ( $order->get_status() === 'refunded' ) :
	$refundable = $order->get_remaining_refund_amount() - $order->get_total_fees();
	$reason     = null;
endif;

/* Get the attendees for the order */
$tribe = tribe( 'tickets-plus.commerce.woo' );

// STAGING SITE
// $attendees = $tribe->get_attendees_by_order_id( $order->get_ID() );

// CURRENTLY ON LIVE SITE
$attendees = Tribe__Tickets__Tickets::get_event_attendees( $eid );

//$attendees = Tribe__Tickets__Tickets::get_event_attendees( $event_id );
$order_attendees = array();
$i = 0;
foreach ( $attendees as $attendee ) {
	if ( $attendee['order_id'] === $order->get_ID() || $attendee['order_id'] === $order->get_parent_id() ) {
		foreach ( $attendee['attendee_meta'] as $meta ) {
			$a = 0;
			foreach ( $meta as $key => $value ) {
				if ( 'First Name' === $meta['label'] ) {
					$order_attendees[ $i ][ $a ] = $meta['value'] . ' ';
				}
				if ( 'Last Name' === $meta['label'] ) {
					$order_attendees[ $i ][ $a ] .= $meta['value'];
				}
				++$a;
			}
		}
		++$i;
	}
}

?>
<tr class="row-sort attendee-row">
	<td class="order-meta order-update">
		<span class="mobile-label">Select:</span>
		<input type="checkbox" name="order[]" value="<?php echo $order->get_id() ?>" class="order-select">
	</td>
	<td class="order-meta order-actions ticket column-ticket has-row-actions column-primary">
		<span class="mobile-label">Actions:</span>
		<div class="ps-field-settings-toggle">
			<i class="far fa-ellipsis-v" aria-hidden="true"></i>
			<div class="ps-field-settings">
				<?php echo Organization_Event_Reports::ps_sales_report_actions( $order, $eid ); ?>
			</div>
		</div>
	</td>
	<td class="order-meta order-status <?php echo sanitize_title( $order->get_status() ) ?>">
		<span class="mobile-label">Status:</span>
		<span class="<?php echo  $order->get_status() == 'refund-requested' ? "tooltip" : ""; ?>">
			<?php

			echo wc_get_order_status_name( $order->get_status() );

			if ( get_post_meta( $order->get_id(), '_ps_credit_applied', true ) == true ) {
				echo '<span class="credit-status">Credited</span>';
			}
			echo isset( $reason ) ? '<span>Reason:<br>' .$reason. '</span>' : '';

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
		<?php echo date('F jS, Y', strtotime( $order->get_date_created() ) ) ?>
	</td>
	<td class="order-meta order-id <?php echo 'order-' .$order->get_id() ?>">
		<span class="mobile-label">Order ID:</span>
		<?php echo $order->get_id(); ?>
	</td>
	<td class="order-meta order-customer">
		<span class="mobile-label">Name:</span>
		<?php echo $order->get_billing_last_name(). ', ' .$order->get_billing_first_name(); ?>
		<?php
		if ( $order_attendees ) {
			echo '<label>Attendees:</label>';
			echo '<ul class="attendee-list">';
			foreach ( $order_attendees as $attendee_name ) {
				$attendee_name = array_unique( $attendee_name );
				foreach( $attendee_name as $attendee ) {
					echo '<li>' .$attendee. '</li>';
				}
			}
			echo '</ul>';
		}
		?>
	</td>
	<td class="order-meta order-email">
		<span class="mobile-label">Email:</span>
		<a href="mailto:<?php echo $order->get_billing_email(); ?>"><?php echo $order->get_billing_email(); ?></a>
	</td>
	<td class="order-meta order-email">
		<span class="mobile-label">Phone:</span>
		<a href="tel:+1<?php echo $order->get_billing_phone(); ?>"><?php echo $order->get_billing_phone(); ?></a>
	</td>
	<td class="order-meta order-ticket-type <?php echo $tix ?>">
		<span class="mobile-label">Ticket:</span>
		<?php foreach ( $order->get_items() as $item_id => $item ) : ?>
			<div class="item"><span><?php echo $item->get_name(); ?></span> <span>(<?php echo $item->get_quantity() ?>)</div>
		<?php endforeach; ?>
	</td>
	<td class="order-meta order-coupons">
		<span class="mobile-label">Coupon:</span>
		<?php
		$coupon_codes = array();
		$item_coupons = $order->get_items( 'coupon' );
		if ( $item_coupons ) {
			foreach ( $item_coupons as $item ) {
				$coupon = new WC_Coupon( $item->get_code() );

				echo '<span class="coupon-code">' .preg_replace( '/__[0-9]+__/', '', $coupon->get_code() );

				$coupon_credit = (int) get_post_meta( $coupon->get_id(), 'coupon_credit', true );
				if (  $coupon_credit === 1 ) {
					echo '<span class="credit-status">Coupon Credit</span>';
				}

				echo '</span> ';
			}
		}
		?>
	</td>
	<td class="order-meta order-subtotal">
		<span class="mobile-label">Subtotal:</span>
		<?php echo $order->get_subtotal_to_display() ?>
	</td>
	<td class="order-meta order-fees">
		<span class="mobile-label">Fees:</span>
		$<?php echo $order->get_total_fees() ?>
	</td>
	<td class="order-meta order-total">
		<span class="mobile-label">Total Paid:</span>
		$<?php echo $order->get_total() - $order->get_total_refunded() ?>
	</td>
</tr>