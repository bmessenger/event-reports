<?php
if( ! defined( 'ABSPATH' ) ) {  exit;  }    // Exit if accessed directly

/* Get the Request Params */
$event_id = $_GET['event_id'];
$event = tribe_get_event( $event_id );
$cuid = get_current_user_id();

/* Only logged in post authors (Organizers of this specific event) can view this page */
if ( !is_user_logged_in() || ( $event->post_author != $cuid ) ) {
	$notice = '<div class="access-notice"><div class="container" style="text-align:center">';
	$notice .= '<p>You do not have access to view this page.</p>';
	$notice .= '<p><a href="' .home_url(). '">Return to Homepage</a></p>';
	$notice .= '</div></div>';
	echo $notice;
	exit;
}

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
?>


<?php
/* Get the tix */
$tickets = Tribe__Tickets__Tickets::get_event_tickets( $event_id );
$orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_orders( $event_id );
	
if ( $tickets && $orders ) :
	
	$valid_orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders );
	
	/* Get the event refunds - array() */
	$event_refunds = Organization_Event_Reports::ps_get_event_refunds( $valid_orders );
	
	/* Valid Order ID's - array() */
	$order_ids = Organization_Event_Reports::ps_get_order_ids( $valid_orders );
	
	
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
		
	else :
		$order_ids = null;
	endif;
	
	
	if ( $order_ids ) :
	
		/* Get the orders for the event */
		$query = new WC_Order_Query( array(
			'limit'				=> 9999,
			'post__in' 			=> $order_ids,
			'orderby' 			=> 'date',
			'order'				=> 'DESC'
		) );
		$event_orders = $query->get_orders();
	
	else :
		
		$event_orders = null;
	
	endif;
	?>
	
	<div class="report-main" data-eid="<?php echo $event_id ?>">
	
		<div class="container">
			<div class="entry-content-wrapper clearfix">
				<div id="staxx-sales-report" class="welcome-panel tribe-report-panel avia_textblock sales-dashboard">
					<?php get_template_part( 'template-parts/reports/sales', 'report-dashboard', array( 'tickets' => $tickets, 'event_id' => $event_id, 'event_refunds' => $event_refunds, 'order_ids' => $order_ids ) ); ?>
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
							<a href="<?php echo home_url() ?>/dashboard/attendees-report/?event_id=<?php echo $event_id; ?>" class="btn">Attendees</a>
							<a class="btn active" disabled>Sales</a>
						</div>
					</div>
	
				</form>
			</div>
	
		</div>
	
		<div class="container-wide">
			<div class="entry-content-wrapper clearfix">
				<div class="sales-report report-list">
					<div class="loader"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>
					
					<?php if ( $event_orders ) : ?>
	
						<form id="event-sales" class="report-form event-sales" method="post">
							<div class="bulk-update">
								<div class="form-input">
									<select name="action" id="bulk-order-action" class="bulk-order-actions" data-eid="<?php echo $event_id; ?>">
										<option value="">Bulk actions</option>
										<option value="processing">Change to processed</option>
										<!-- <option value="on-hold">Change status to on-hold</option> -->
										<!-- <option value="completed">Change status to completed</option> -->
										<!-- <option value="cancelled">Change to cancelled</option> -->
										<?php if ( Organization_Event_Reports::ps_allow_refunds() ) : ?>
											<option value="refunded">Change to refunded</option>
											<!-- <option value="refund-requested">Change to refunded requested</option> -->
											<option value="bulk-refund" class="refund-all">Refund in Bulk</option>
										<?php endif; ?>
										
									</select>
								</div>
								<div class="form-input">
									<input type="button" id="bulk-action-submit" value="Apply" class="bulk-order-submit bulk-submit" />
								</div>
								<div class="bulk-update-notice"></div>
							</div>
							<table class="ticket-sales">
								<thead>
									<tr>
										<th class="no-sort"><input id="check_all" type="checkbox" name="order[]" value="check-all"></th>
										<th class="no-sort">Actions</th>
										<th><a href="#" class="sort status-sort"><span>Status</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort date-sort"><span>Date</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort order-sort"><span>Order</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort name-sort"><span>Purchaser Name</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort email-sort"><span>Email</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort email-phone"><span>Phone</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort ticket-sort"><span>Ticket Purchased</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort coupon-sort"><span>Coupon</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort subtotal-sort"><span>Subtotal</span> <i class="fas fa-sort"></i></a></th>
										<th><a href="#" class="sort fees-sort"><span>Fees</span> <i class="fas fa-sort"></i></a></th>
										<th class="no-sort">Total Paid</th>
									</tr>
								</thead>
								<tbody id="event_orders">
								
									<?php 
									do_action('ps_before_sales_table');
									
									foreach( $event_orders as $order ) :
										
										$order = wc_get_order( $order->get_id() );
										get_template_part( 'template-parts/reports/sales', 'report-content', array( 'order' => $order, 'event_id' => $event_id ) );								
		
									endforeach;
									?>
	
								</tbody>
							</table>
						</form>
					<?php else : ?>
						
						<p>No orders found.</p>
						
					<?php endif; ?>
	
				</div>
			</div>
		</div>
	
		<div id="refund_panel" class="modal refund-modal">
			<?php get_template_part( 'template-parts/reports/refunds', 'modal' ); ?>
		</div>
	
		<script type="text/javascript">
			jQuery(document).ready(function($){
				
				$('.refund-options').magnificPopup({
					type:'inline',
					midClick: true,
					closeBtnInside: false,
					modal: true,
				});
				
				
				$('#bulk-order-action').change( function() {
					if ( $(this).val() == 'refunded' )  {
						$('#bulk-action-submit').magnificPopup({
							items: [
								{
									src: '#refund_panel',
									type:'inline',
									midClick: true,
									closeBtnInside: false,
									modal: true,
								},
							]
						});
					}
				});
				
				$('body').on('click', '.refund-modal-close', function() {
					$('.refund-options').magnificPopup('close');
				});
			});
		</script>
	
	</div>

<?php else : ?>
	
	<div class="container" style="text-align:center;margin: 30px auto">
		<p>No orders have been placed yet for this event.</p>
	</div>
	
<?php endif; ?>
