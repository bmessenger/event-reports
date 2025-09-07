<?php
$event_id = $args['event_id'];
$event = tribe_get_event( $event_id );
$tickets = $args['tickets'];
$event_refunds = $args['event_refunds'];
$args['order_ids'] ? $order_ids = $args['order_ids'] : $order_ids = null;
$coupons_used = array(
	'amount'	=> 0,
	'qty'		=> 0,
);


/**
 * #39436 - sales report totals not correct.
 * We need to included/exclude moved attendees in the totals.
 */

// $total_processed = 0;
// $tix_handler = new Tribe__Tickets__Tickets_Handler();

// foreach( $tickets as $ticket ) :
// 	$counts = $tix_handler->get_ticket_totals( $ticket );
// 	$sold = $counts['sold'] + $counts['pending'];
// 	$total_processed = $total_processed + ( $ticket->regular_price * $sold );
// endforeach;

// $counts = $tix_handler->get_ticket_totals( $ticket );

$ticket_data = \Playnsports_Payouts\Helpers::get_event_ticket_data( $event_id, $order_ids );
if ( isset( $ticket_data['status']['processing'] ) ) {
	$total_processed = array_sum( $ticket_data['status']['processing'] );
}

error_log( print_r( $ticket_data, true ) );

/* More accurate refund summary - this accounts for refunds that have been issued but an admin has not marked the order as 'refunded' */
if ( isset( $ticket_data['total_refunds_admin'] ) ) {
	$total_refunds = $ticket_data['total_refunds_admin'];
}
/** End #39436 - sales report totals not correct. */


if ( $order_ids ) {
	foreach ( $order_ids as $id ) {

		$order = wc_get_order($id);
		$coupons_used['amount'] = $order->get_discount_total() + $coupons_used['amount'];
		$coupons = $order->get_items( 'coupon' );
		if ( $coupons ) {
			foreach ( $coupons as $coupon ) {
				$coupons_used['qty']++;
			}
		}

	}
}

//$price = number_format( $number, 2, '.', ',' );

?>

<div class="welcome-panel-content">
	<div class="welcome-panel-column-container">
		<div class="welcome-panel-column welcome-panel-first">
			<h3>Event Details</h3>
			<ul>
				<li>
					<strong>Event:</strong> <?php echo $event->post_title; ?></li>
				<li>
					<strong>Date:</strong>
					<?php echo tribe_get_start_date( $event_id, false, 'F j, Y' ); ?>
				</li>
				<li class="post-type">
					<strong>Event Type: </strong>
					<?php
					if ( $event_type =  get_field( 'event_type', $event_id ) ) {
						echo $event_type->name;
					}
					?>
				</li>
				<li class="event-actions">
					<?php if ( function_exists( 'psum_current_user_can' ) && psum_current_user_can( 'edit_events' ) && ! Organization_Event_Reports::ps_is_past_event( $event_id ) ) : ?>
						<a href="<?php echo home_url(). '/events-calendar/events/edit/event/' .$event_id ?>"  title="Edit Event">Edit Event</a> |
					<?php endif; ?>
					<a href="<?php echo home_url(). '/?post_type=tribe_events&amp;p=' .$event_id ?>" title="View Event">View Event</a>
				</li>
			</ul>
		</div>
		<div class="welcome-panel-column welcome-panel-middle">
			<h3>Sales by Ticket Type </h3>
			<p style="margin-top:0;"><em>* Does not include discounts</em></p>
			<div class="tribe-event-meta tribe-event-meta-tickets-sold-itemized" style="margin-bottom:10px">

				<?php $sold = Organization_Event_Reports::ps_get_ticket_counts( $event_id ); ?>

				<?php if ( $sold ) : ?>

					<ul>

					<?php foreach ( $sold as $key => $value ) : ?>

						<?php if ( $key == 'total_tix' ) continue;  ?>

						<li>
							<strong style="color:#000;display:block;font-weight:500;line-height:1.2;"><?php echo $key ?>:</strong>
							<label>Sold: <?php echo $value['sold']; ?></label>
						</li>

					<?php endforeach; ?>

					</ul>

				<?php endif; ?>

			</div>
		</div>
		<div class="welcome-panel-column welcome-panel-last alternate">
			<h3>Ticket Sales</h3>
			<ul id="sales_breakdown_wrapper" class="tribe-event-meta-note">
				<li>Total Processed: $<?php echo number_format( $total_processed, 2 ) ?></li>
				<li>Total Refunded: $<?php echo number_format( $event_refunds['refunds_processed'], 2 ) ?></li>
				<li>Total Coupons: <?php echo '(' .$coupons_used['qty']. ') $' . number_format( $coupons_used['amount'], 2, '.', ',' ); ?></li>
				<li>Total Sales: $<?php echo number_format( $total_processed - ( $coupons_used['amount'] + $total_refunds ), 2 ) ?></li>
			</ul>
			<ul id="sales_breakdown_wrapper" class="tribe-event-meta-note">
				<li>
					<strong>Refunds Requested: (<?php echo $event_refunds['refunds_requested_qty']; ?>) $<?php echo number_format( $event_refunds['refunds_requested'], 2 ) ?></strong>
				</li>
			</ul>
		</div>
	</div>
</div>