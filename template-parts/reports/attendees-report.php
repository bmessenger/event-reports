<?php
if( ! defined( 'ABSPATH' ) ) {  exit;  }    // Exit if accessed directly

$event_id = $_GET['event_id'];
$event = tribe_get_event( $event_id );
$cuid = get_current_user_id();
$waiver = get_field( 'event_waiver_type', $event_id ) ? get_field( 'event_waiver_type', $event_id ) : null;

/* Only logged in post authors (Organizers of this specific event) can view this page */
if ( !is_user_logged_in() || ( $event->post_author != $cuid ) ) {
	$notice = '<div class="access-notice"><div class="container" style="text-align:center">';
	$notice .= '<p>You do not have access to view this page.</p>';
	$notice .= '<p><a href="' .home_url(). '">Return to Homepage</a></p>';
	$notice .= '</div></div>';
	echo $notice;
	exit;
}

/* Thickbox */
// wp_dequeue_script( 'avia-popup-js' );
wp_dequeue_style( 'avia-popup-css' );
add_thickbox();
?>

<script type="text/javascript">
	jQuery(document).on('click', '.thickbox', function(e) {
		e.preventDefault();
	});
</script>

<?php
global $avia_config, $post_loop_count, $woocommerce;
$post_loop_count = 1;
$post_class = 'post-entry-' . avia_get_the_id();

// check if we have posts to display:
if( have_posts() ) :
	while( have_posts()) : the_post();
?>
		<article class='post-entry post-entry-type-page <?php echo $post_class; ?>' <?php avia_markup_helper( array( 'context' => 'entry' ) ); ?>>
			<div class="entry-content-wrapper clearfix">
				<?php
				//display the actual post content
				echo '<div class="entry-content" '.avia_markup_helper( array( 'context' => 'entry_content','echo' => false ) ) . '>';
				the_content( __( 'Read more', 'avia_framework' ) . '<span class="more-link-arrow"></span>' );
				echo '</div>';

				do_action( 'ava_after_content', get_the_ID(), 'page' );
				?>
			</div>
		</article><!--end post-entry-->

<?php
		$post_loop_count++;
	endwhile;
endif;


/* Piggyback off of events tickets plus to get the all of the orders for the event */
//event-tickets-plus/src/Tribe/Commerce/WooCommerce/Orders/Table.php

$tickets = Tribe__Tickets__Tickets::get_all_event_tickets( $event_id );
$orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_orders( $event_id );

if ( $tickets && $orders ) :


	$valid_orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders ); //strips out cancelled orders
	$event_refunds = Organization_Event_Reports::ps_get_event_refunds( $valid_orders ); // get order refunds
	$order_ids = Organization_Event_Reports::ps_get_order_ids( $valid_orders ); // Valid Order Id's

	/* Order Statuses */
	if ( isset( $order_ids ) ) :
		$order_statuses = array();
		foreach ($order_ids as $order_id) {
			$order = wc_get_order($order_id);
			if ($order) {
				$order_statuses[$order->get_status()] = wc_get_order_status_name($order->get_status());
				//$order_statuses[$order->get_status()] = ucwords( str_replace( '-', ' ', $order->get_status() ) );
			}
		}
	endif;

	/* Get the orders for the event */
	$query = new WC_Order_Query(
		array(
			'limit'    => 9999,
			'post__in' => $order_ids,
			'orderby'  => 'date',
			'order'    => 'DESC',
		)
	);
	$event_orders = $query->get_orders();

	add_filter( 'tribe_tickets_attendees_expire', '__return_false' );

	// $attendees = Tribe__Tickets__Tickets::get_event_attendees( $event_id );
	$attendees = Organization_Event_Reports::ps_get_event_attendees( $event_id, $order_ids );

	// Get custom fields for the user for the export
	$export_options = Organization_Event_Reports::ps_get_export_options( $event_id );
	$waiver ? $export_options['waiver'] = 'Waiver Acknowledge' : '';

?>

<div class="report-main" data-eid="<?php echo $event_id ?>">

	<div class="container">
		<div class="entry-content-wrapper clearfix">
			<div id="staxx-sales-report" class="welcome-panel tribe-report-panel avia_textblock attendees-dashboard">
				<?php get_template_part( 'template-parts/reports/attendees', 'report-dashboard', array( 'tickets' => $tickets, 'event_id' => $event_id, 'event_refunds' => $event_refunds ) ); ?>
			</div>
		</div>
	</div>

	<div class="container-wide">
		<div class="filter-bar">
			<form id="report-filters" action="/">
				<div class="form-input">
					<input type="text" name="order-search" class="table-search" placeholder="Order #, Name, Email...">
				</div>
				<div class="form-input">
					<select name="order-status" class="form-filter order-status">
						<option disabled selected value="">Order Status</option>
						<option value="all">All</option>
						<?php
						foreach ( $order_statuses as $key => $status ) :
							echo '<option value="' . esc_attr($key) . '">' . esc_html($status) . '</option>';
						endforeach;
						?>
					</select>
				</div>
				<div class="form-input">
					<select name="ticket-type" class="form-filter ticket-type">
						<option disabled selected value="">Ticket Type</option>
						<option value="all">All</option>
						<?php
						foreach ( $tickets as $ticket ) :
							echo '<option value="' . sanitize_title( $ticket->name ). '">' . esc_html( $ticket->name ) . '</option>';
						endforeach;
						?>
					</select>
				</div>
				<div class="form-input">
					<input type="text" placeholder="Start Date" class="form-filter order-date range-start" onfocus="(this.type='date')" onblur="(this.type='text')">
				</div>
				<div class="form-input">
					<input type="text" placeholder="End Date" class="form-filter order-date range-end" onfocus="(this.type='date')" onblur="(this.type='text')">
				</div>
				<div class="form-input">
					<input type="button" value="Reset Filters" class="reset-filters">
				</div>
				<div class="form-input ms-auto">
					<div class="btn-group">
						<a  class="btn active" disabled>Attendees</a>
						<a href="<?php echo home_url() ?>/dashboard/sales-report/?event_id=<?php echo $event_id; ?>" class="btn">Sales</a>
					</div>
				</div>

			</form>
		</div>

	</div>

	<div class="container-wide">
		<div class="entry-content-wrapper clearfix">
			<div class="attendees-report report-list">
				<div class="loader"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>

				<?php if ( $attendees ) : ?>
					
					<?php
					$org_id = \Staxx\Helpers::get_organization_profile_id( $cuid );
					$allow_transfers = get_field('allow_transfers', $org_id);
					?>
					
					<form id="event-attendees" class="report-form event-sales" method="post">

						<div class="bulk-update">
							<div class="form-input">
								<select name="action" id="bulk_attendee_action" class="bulk-attendee-actions bulk-select" data-nonce="<?php echo wp_create_nonce( 'archive-selected' ); ?>">
									<option value="-1">Bulk actions</option>
									<!-- <option value="delete">Delete</option> -->
									<option value="checkin">Check In</option>
									<option value="uncheckin">Undo Check In</option>
									<?php if ( Organization_Event_Reports::ps_allow_transfers( $event_id ) ) : ?>
										<option value="transfer">Transfer</option>
									<?php endif; ?>
									<!-- <option value="export">Export Selected</option> -->
									<option value="archive">Archive Selected</option>
								</select>
							</div>
							<div class="form-input">
								<input type="button" id="bulk_attendee_submit" value="Apply" class="bulk-attendee-submit bulk-submit" />
							</div>
							<div class="bulk-update-notice"></div>
							<?php
							// $export_url = new Tribe__Tickets__Attendees();
							// $url = $export_url->get_export_url();
							// $url = str_replace('/dashboard/attendees-report/?', '&', $url);
							//$nonce =  wp_create_nonce( 'attendees_csv_nonce' );
							?>
							<div class="action-links">
								<a href="#" id="export_options" class="attendee-export-all">Export</a>
								<button name="print" onclick="window.print()" value="Print">Print</button>
								<?php
								/*
								<a href="<?php echo home_url(). '/wp-admin/edit.php?post_type=tribe_events&page=tickets-attendees&event_id=' .$event_id.$url ?>" class="attendee-export-all">Export All</a>
								*/
								?>
								<a href="<?php echo home_url(). '/wp-admin/admin.php?page=tickets-attendees&action=email&event_id=' .$event_id. '&TB_iframe=1&width=410&height=300&post_type=tribe_events'; ?>">Email</a>
							</div>
						</div>

						<table class="export-columns">
							<tr style="background-color: #FFF;" class="option-row">
								<td colspan="11">
									<span class="close-options"><i class="fas fa-times"></i></span>
									<h5 style="font-weight:700">Select columns to include in the export:</h5>
									<p>Use the checkboxes to select the columns you wish to export.  All columns are selected by default.</p>
								</td>
							</tr>
							<tr class="attendee-export-options option-row">
								<td>
									<h5 class="order-meta order-update placeholder"><strong>Columns Select:</strong> </h5>
									<div class="export-selections">
										<?php foreach ( $export_options as $option_slug => $option_label ) : ?>
										<div class="order-meta order-meta-<?php echo esc_attr( $option_slug ); ?>">
											<label>
												<input type="checkbox" name="columns[]" value="<?php echo esc_attr( $option_slug ); ?>" class="column-select" checked>
												<span><?php echo esc_html( $option_label ); ?></span>
											</label>
										</div>
										<?php endforeach; ?>
									</div>
									<div class="order-meta order-checkedin">
										<input type="button" id="export_columns" value="Export" class="export_columns-button" data-nonce="<?php echo wp_create_nonce( 'filtered-export' ); ?>" data-eid="<?php echo $event_id ?>">
										<a href="#" id="columns-toggle" class="uncheck"><span>Uncheck</span> all</a>
									</div>
								</td>
							</tr>
						</table>

						<table class="ticket-sales wp-list-table attendees">
							<thead>
								<tr>
									<th class="no-sort"><input id="check_all" type="checkbox" name="attendee[]" value="check-all"></th>
									<th class="no-sort">Actions</th>
									<th><a href="#" class="sort status-sort"><span>Status</span> <i class="fas fa-sort"></i></a></th>
									<th id="date-col" class="sort-desc"><a href="#" class="sort date-sort"><span>Date</span> <i class="fas fa-sort"></i></a></th>
									<th><a href="#" class="sort order-sort"><span>Order</span> <i class="fas fa-sort"></i></a></th>
									<th><a href="#" class="sort ticket-sort"><span>Ticket Purchased</span> <i class="fas fa-sort"></i></a></th>
									<th><a href="#" class="sort name-sort"><span>Name</span> <i class="fas fa-sort"></i></a></th>
									<th><a href="#" class="sort email-sort"><span>Email</span> <i class="fas fa-sort"></i></a></th>
									<th><a href="#" class="sort coupon-sort"><span>Phone #</span> <i class="fas fa-sort"></i></a></th>
									<?php if ( $waiver == 'text' ) : ?>
										<th class="no-sort">Waiver Acknowledge</th>
									<?php endif; ?>
									<th class="no-sort">Details</th>
									<th class="no-sort">Check In</th>
								</tr>
							</thead>
							<tbody id="attendee_rows">

							<?php

							$archives = array();

							foreach( $attendees as $attendee ) :

								$is_archived = get_post_meta( $attendee['attendee_id'], '_player_archived', true );

								if ( $is_archived ) :
									array_push( $archives, $attendee);
								else :
									get_template_part( 'template-parts/reports/attendees', 'report-content', array( 'attendee' => $attendee, 'event_id' => $event_id, 'waiver' => $waiver ) );
								endif;

							endforeach;
							?>

							</tbody>
						</table>
					</form>

					<div id="archived_attendees">

						<?php  if ( !empty( $archives ) ) : ?>

							<?php do_action('ps_before_archived_attendees'); ?>

								<?php
								foreach ( $archives as $archive ) :

									get_template_part( 'template-parts/reports/attendees', 'report-content', array( 'attendee' => $archive, 'event_id' => $event_id, 'waiver' => $waiver ) );

								endforeach;
								?>

							<?php do_action('ps_after_archived_attendees'); ?>

						<?php endif; ?>

					</div>



				<?php endif; ?>

			</div>
		</div>
	</div>

	<a href="<?php echo home_url(). '/wp-admin/edit.php?post_type=tribe_events&page=tickets-attendees&event_id=' .$event_id. '&dialog=move_tickets&check=' .wp_create_nonce( 'move_tickets' ); ?>" class="thickbox bulk-transfer">Bulk Transfer</a>

	<div class="notes-background"></div>
		<div id="notes">
		<?php get_template_part( 'template-parts/reports/notes', 'modal' ); ?>
	</div>

</div>

<?php else : ?>
	<div class="container" style="text-align:center;margin: 30px auto">
		<p>No orders have been placed yet for this event.</p>
	</div>
<?php endif; ?>