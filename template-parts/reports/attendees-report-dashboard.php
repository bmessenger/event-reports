<?php
$event_id = $args['event_id'];
$event = tribe_get_event( $event_id );
$tickets = $args['tickets'];
$event_refunds = $args['event_refunds'];
?>
<div class="loader"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>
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
					if ( $event_type = get_field( 'event_type', $event_id ) ) {
						echo $event_type->name;
					}
					?>
				</li>
				<li class="event-actions">
					<?php if ( psum_current_user_can( 'edit_events' ) && ! Organization_Event_Reports::ps_is_past_event( $event_id ) ) : ?>
					<a href="<?php echo home_url(). '/events-calendar/events/edit/event/' .$event_id?>"  title="Edit Event">Edit Event</a> |
					<?php endif; ?>
					<a href="<?php echo home_url(). '/?post_type=tribe_events&amp;p=' .$event_id ?>" title="View Event">View Event</a>
				</li>
			</ul>
		</div>
		<div class="welcome-panel-column welcome-panel-middle">
			<h3>Registrants by Type</h3>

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
			<h3>Registrants</h3>

			<?php $tix_count = Tribe__Tickets__Tickets::get_ticket_counts( $event_id ); //print_r( $tix_count ); ?>

			<?php if ( isset( $tickets ) ) : $counts = array(); ?>

				<ul id="sales_breakdown_wrapper" class="tribe-event-meta-note">

					<?php
					$attendance_totals = new \Tribe__Tickets__Attendance_Totals( $event_id );
					?>

					<li>
						Tickets Sold: <?php echo $sold['total_tix']; ?>
					</li>
					<li>
						Checked In: <?php echo $attendance_totals->get_total_checked_in(); ?>
					</li>

				</ul>
				<ul id="sales_breakdown_wrapper" class="tribe-event-meta-note">
					<li>
						<strong>Total Refunds: (<?php echo $event_refunds['refunds_qty']; ?>)</strong> $<?php echo number_format( $event_refunds['refunds_processed'], 2 ) ?></li>
					<li>
						<strong>Refunds Requested: (<?php echo $event_refunds['num_requests']; ?>)</strong> $<?php echo number_format( $event_refunds['refunds_requested'], 2 ); ?>
					</li>
				</ul>

			<?php endif; ?>

		</div>
	</div>
</div>
