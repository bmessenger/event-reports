<?php
/**
 * Filter the report views for Organizations
 *
 * @link http://codex.wordpress.org/Function_Reference/register_post_type
 * @package staxx
 */

/**
 * Helpers and Filters for the Sales and Attendee Reports
 */

class Organization_Event_Reports {


    public function __construct() {

        add_action( 'ps_before_archived_attendees', array( $this, 'archived_html_before' ), 10, 2 );
        add_action( 'ps_after_archived_attendees', array( $this, 'archived_html_after' ), 10, 2 );
        add_action( 'ps_before_sales_table', array( $this, 'sales_table_before' ), 10, 2 );

    }

    public function sales_table_before() {

        if ( isset( $_GET['order-id'] ) && isset( $_GET['credit-status'] ) ) {

            $oid = $_GET['order-id'];
            $status = $_GET['credit-status'];


            if ( $status == 'success' ) {
                update_post_meta( $oid, '_ps_credit_applied', true );
            }

        }

    }

    public function archived_html_before() {

        $before = '<div class="archived-attendess">
        <h4>Archived Attendees</h4>
        <form class="report-form event-sales archived-sales" method="post">
            <table class="ticket-sales wp-list-table attendees">
                <thead>
                    <tr>
                        <th class="no-sort">Actions</th>
                        <th class="no-sort">Status</th>
                        <th class="no-sort">Date</th>
                        <th class="no-sort">Order</th>
                        <th class="no-sort">Ticket Purchased</th>
                        <th class="no-sort">Name</th>
                        <th class="no-sort">Email</th>
                        <th class="no-sort">Phone #</th>
                        <th class="no-sort">Details</th>
                        <th class="no-sort">Check In</th>
                    </tr>
                </thead>
                <tbody id="archived_attendee_rows">';

        echo $before;

    }

    public function archived_html_after() {

        $after = '</tbody>
            </table>
        </form>
        <input type="button" id="unarchive_attendees" value="Unarchive / View all Attendees" class="export_columns-button" data-nonce="' .wp_create_nonce( 'unarchive-attendees' ). '">
        </div>';

        echo $after;

    }


    public static function ps_get_event_orders( $event_id ) {

        $orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_orders( $event_id );
        $valid_orders = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders );
        $order_ids = Organization_Event_Reports::ps_get_order_ids( $valid_orders );
        $query = new WC_Order_Query( array(
            'limit'				=> 9999,
            'post__in' 			=> $order_ids,
            'orderby' 			=> 'date',
        ) );
        $event_orders = $query->get_orders();

        return $event_orders;
    }

    /* Return true if is past event */
    public static function ps_is_past_event( $event_id ) {

        $past = null;

        if ( $event_id ) :

            $event_date = get_post_meta( $event_id, '_EventStartDate', true );
            $today = current_time('Y-m-d');
            $event_date < $today ? $past = true : $past = false;

            return $past;

        else :

            return null;

        endif;

    }

    public static function ps_get_event_refunds( $valid_orders ) {

        $event_refunds = array();
        $refunds_requested_qty = 0;
        $number_of_requests = 0;
        $refund_count = 0;
        $fully_refunded_count = 0;
        $refunds_processed = 0;
        $refunds_requested = 0;

        if ( $valid_orders ) :

            foreach ( $valid_orders as $key => $val ) :

                $order = wc_get_order( $key );

               if ( $order->get_status() == 'refund-requested' ) :

                   $refunds_requested = $order->get_subtotal() + $refunds_requested;
                   $refunds_requested_qty++;
                   $number_of_requests++;

               elseif ( $order->get_status() == 'refunded' ) :

                   $refunds = $order->get_refunds();

                   foreach( $refunds as $refund ){

                       $refunds_processed = $refund->get_amount() + $refunds_processed;
                       if ( $order->get_subtotal() == $refund->get_amount() ) {
                           $fully_refunded_count++;
                       }
                       $event_refunds['items'] = $refund->get_items();
                       $event_refunds['refund_amount'] = $refund->get_amount();
                       $event_refunds['refunded_by_api'] =  $refund->get_refunded_payment();
                       //$refunds_qty = $order->get_total_qty_refunded() + $refunds_qty;
                       $refund_count++;
                   }

               endif;

            endforeach;



        endif;

        $event_refunds['full_refunds_qty'] = $fully_refunded_count;
        $event_refunds['refunds_requested'] = $refunds_requested;
        $event_refunds['refunds_processed'] = $refunds_processed;
        $event_refunds['refunds_requested_qty'] = $refunds_requested_qty;
        $event_refunds['refunds_qty'] = $refund_count;
        $event_refunds['num_requests'] = $number_of_requests;

        return $event_refunds;
    }

    public static function ps_allow_transfers( $event_id = 0 ) {

        if ( self::ps_is_past_event( $event_id ) == true ) :
            $allow_transfers = false;
        else :
            $cuid = get_current_user_id();
            $org_id = \Staxx\Helpers::get_organization_profile_id( $cuid );
            $allow_transfers = get_field('allow_transfers', $org_id);
        endif;

        return $allow_transfers;

    }

    public static function ps_allow_refunds() {

        $cuid = get_current_user_id();
        $org_id = \Staxx\Helpers::get_organization_profile_id( $cuid );
        $allow_refunds = get_field('allow_refunds', $org_id);

        return $allow_refunds;

    }

    public static function ps_get_order_ids( $valid_orders ) {

        $order_ids = array();

        if ( $valid_orders ) :

            foreach ( $valid_orders as $key => $val ) :
                $order_ids[] = $key;
            endforeach;

        endif;

        return $order_ids;
    }

	/**
	 * Get all attendees for an event. If order_ids are already known, skip the
	 * processing to figure out the order IDs.
	 *
	 * @param integer $event_id  Event ID.
	 * @param array   $order_ids Optional order IDs.
	 */
	public static function ps_get_event_attendees( $event_id, $order_ids = array() ) {
		global $wpdb;

		if ( empty( $order_ids ) ) {
			$valid_orders  = Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::get_valid_order_items_for_event( $event_id, $orders ); // Strips out cancelled orders.
			$event_refunds = self::ps_get_event_refunds( $valid_orders ); // get order refunds.
			$order_ids     = self::ps_get_order_ids( $valid_orders ); // Valid Order Id's.
		}

		$attendee_ids = array();
		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			// If an attendee has been moved or refunded, the order will have a parent
			// ID. Check the parent ID too.
			$meta_values = array( $order_id );
			if ( $order->parent_id ) {
				$meta_values[] = $order->parent_id;
			}

			// Placeholders for $wpdb->prepare()
			// @see https://stackoverflow.com/questions/50734884/.
			$placeholders = implode( ',', array_fill( 0, count( $meta_values ), '%s' ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			$post_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} p
					JOIN {$wpdb->postmeta} p1 ON p.ID = p1.post_id AND p1.meta_key = '_tribe_wooticket_order'
					WHERE p1.meta_value IN({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders
					$meta_values,
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery

			$attendee_ids = array_merge( $attendee_ids, $post_ids );
		}

		$attendee_ids = array_unique( $attendee_ids );
		$attendees    = array();
		$woo          = tribe( 'tickets-plus.commerce.woo' );

		foreach ( $attendee_ids as $attendee_id ) {
			$attendee = $woo->get_attendees_by_id( $attendee_id, 'tribe_wooticket' );

			// get_attendees_by_id() returns an array. I don't know why there would
			// be multiple attendees for a single attendee_id, though...
			foreach ( $attendee as $a ) {
				$attendees[] = $a;
			}
		}

		return $attendees;
	}

    public static function ps_attendee_report_actions( $attendee, $event_id, $order_id ) {

        $output = '';
        $order = wc_get_order( $order_id );
        $list_table = new \Tribe__Tickets__Attendees_Table();
        $attendees = tribe( 'tickets.attendees' );
        $is_archived = get_post_meta( $attendee['attendee_id'], '_player_archived', true );
        $meta_group = $attendee['attendee_meta'];
        $fname = '';
        $lname = '';
        $name = '';
        $allow_transfers = self::ps_allow_transfers(  $event_id );

        foreach( $meta_group as $meta ) {

            if ( $meta['label'] == 'First Name' ) {
                $fname = $meta['value'];
            }

            if ( $meta['label'] == 'Last Name' ) {
                $lname = $meta['value'];
            }

        }
        $name = $fname. ' ' .$lname;

        if ( ! $attendees->user_can_manage_attendees( 0, $event_id ) ) {
            return $output;
        }

        $default_row_actions = $list_table->add_default_row_actions( array(), $attendee );
        $row_actions = (array) apply_filters( 'event_tickets_attendees_table_row_actions', $default_row_actions, $attendee );

        if ( !$is_archived ) {

            $move_type_url = add_query_arg(
                [
                    //'dialog'         => Tribe__Tickets__Main::instance()->move_ticket_types()->dialog_name(),
                    //'ticket_type_id' => $ticket->ID,
                    'check'          => wp_create_nonce( 'move_tickets' ),
                    'TB_iframe'      => 'true',
                ]
            );

            if ( !isset(  $row_actions[0] ) ) {
                $row_actions[0] = '';
            }

            // For bulk moving separate "ticket_ids" by a pipe "|"
            if ( $allow_transfers ) :
                $row_actions[0] .= '
                <span class="">
                    <a href="' .home_url(). '/wp-admin/edit.php?post_type=tribe_events&page=tickets-attendees&event_id=' .$event_id. '&dialog=move_tickets&check=' .wp_create_nonce( 'move_tickets' ). '&ticket_ids=' .$attendee['attendee_id']. '&width=800&height=700&TB_iframe=true" class="thickbox">' . esc_html_x( 'Transfer', 'row action', 'event-tickets' ) . '</a>
                </span>';
            endif;

            $row_actions['email_invoice'] = '<span class="action-email-invoice"><a href="#email_invoice" class="email-invoice" data-oid="' .$order->get_id(). '">Send order details to customer</a></span>';
            $row_actions['resend_tix'] = '<span class="action-resend-tix"><a href="#resend_tix" class="resend-tix" data-oid="' .$order->get_id(). '">Resend tickets email</a></span>';
            $row_actions['notes'] = '<span class="action-notes"><a href="#notes_panel" class="attendee-notes" data-eid="' .$event_id. '" data-aid="' .$attendee['attendee_id']. '" data-aname="' .$name. '" data-nonce="' .wp_create_nonce( 'attendee-nonce' ). '">Notes</a></span>';

            // Make sure that `Delete` is the last item.
            if ( isset( $row_actions['delete-attendee'] ) ) {
                $delete_action = $row_actions['delete-attendee'];
                unset( $row_actions['delete-attendee'] );
            }

        } else {
            unset( $row_actions[0] );
            unset( $row_actions['delete-attendee'] );
            $row_actions['unarchive'] = '<span class="action-unarchive"><a href="#unarchive" class="unarchive-attendee" data-aid="' .$attendee['attendee_id']. '"  data-eid="' .$event_id. '">Unarchive</a></span>';
        }


        $row_actions = join( '', $row_actions );

        $output .= empty( $row_actions ) ? '' : '<div class="row-actions">' . $row_actions . '</div>';

        return $output;

    }

    public static function ps_sales_report_actions( $order, $event_id ) {

        $output = '';
        $row_actions = array();

        //if ( $order->get_status() == 'refund-requested' || ( $order->get_status() == 'refunded' && $order->get_total_refunded() < $order->get_subtotal() ) ) {
            if ( self::ps_allow_refunds() ) :
                $row_actions['refund'] = '<span class="action-refund"><a href="#refund_panel" class="refund-options" data-eid="' .$event_id. '" data-oid="' .$order->get_id(). '">Issue Refund or Credit</a></span>';
            endif;
            $row_actions['email_invoice'] = '<span class="action-email-invoice"><a href="#email_invoice" class="email-invoice" data-oid="' .$order->get_id(). '">Send order details to customer</a></span>';
            $row_actions['resend_tix'] = '<span class="action-resend-tix"><a href="#resend_tix" class="resend-tix" data-oid="' .$order->get_id(). '">Resend tickets email</a></span>';
        //}

        if ( empty( $row_actions ) ) :
            $row_actions['empty'] = '<span><a disabled>No actions available</a></span>';
        endif;

        $row_actions = join( '', $row_actions );

        $output = '<div class="row-actions">' . $row_actions . '</div>';

        //error_log( print_r( $row_actions, true ));

        return $output;


    }

    public static function ps_send_order_email( $order_id ) {

        if ( $order_id ) {

            $order = wc_get_order( $order_id );
            $mailer = WC()->mailer(); // Get the email class instance
            $mails = $mailer->get_emails(); // Define the email to send

            // Ensure we have the 'WC_Email_Customer_Invoice' email class
            if ( !empty($mails['WC_Email_Customer_Invoice'] ) ) {

                $email = $mails['WC_Email_Customer_Invoice'];
                $send = $email->trigger( $order_id );
                error_log( print_r( $order_id, true ) );
                return '<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Email sent.</span>';



            } else {

                return '<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error sending email.</span>';
                error_log( print_r( 'WC_Email_Customer_Invoice not found', true ) );

            }
        } else {

            return '<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error sending email.</span>';
            error_log( print_r( 'Order ID not found', true ) );

        }

    }

    public static function ps_get_ticket_counts( $event_id ) {

        // Similar but we return an array of ticket titles and count totals
        // /wp-content/themes/staxx/tribe-events/community/columns/staxx-registrations-registered.php

        $tickets     = \Tribe__Tickets__Tickets::get_event_tickets( $event_id );
        // $event_sales = \Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::event_sales( $event_id );
        // $discounts   = \Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Table::event_discounts( $event_id );

        $tickets_sold  = array();
        $total_sold    = 0;
        $total_pending = 0;

        /**
         * Setup the ticket breakdown
         *
         * @var Tribe__Tickets__Status__Manager $status_manager
         */
        $status_manager = tribe( 'tickets.status' );

        $order_overview      = $status_manager->get_providers_status_classes( 'woo' );
        $complete_statuses   = (array) $status_manager->get_statuses_by_action( 'count_completed', 'woo' );
        $incomplete_statuses = (array) $status_manager->get_statuses_by_action( 'count_incomplete', 'woo' );
        // $completed_status    = $order_overview->get_completed_status_class();

        if ( isset( $order_overview->statuses['wc-refunded'] ) ) {
            $wc_refunded                = clone $order_overview->statuses['wc-refunded'];
            $wc_refunded->name          = 'Refund Requested';
            $wc_refunded->provider_name = 'wc-refund-requested';

            $order_overview->status_names['wc-refund-requested'] = 'Refund Requested';
            $order_overview->statuses['wc-refund-requested']     = $wc_refunded;
        }

        /**
         * Update ticket item counts by order status
         *
         * @var Tribe__Tickets__Ticket_Object $ticket
         */
        foreach ( $tickets as $ticket ) {
            // Only Display if a WooCommerce Ticket otherwise kick out.
            if ( 'Tribe__Tickets_Plus__Commerce__WooCommerce__Main' != $ticket->provider_class ) {
                continue;
            }

            if ( empty( $tickets_sold[ $ticket->name ] ) ) {
                $tickets_sold[ $ticket->name ] = [
                    'ticket'     => $ticket,
                    'has_stock'  => ! $ticket->stock(),
                    'sku'        => get_post_meta( $ticket->ID, '_sku', true ),
                    'sold'       => 0,
                    'pending'    => 0,
                    'completed'  => 0,
                    'refunded'   => 0,
                    'incomplete' => 0,
                ];
            }

            // update ticket item counts by order status.
            $tickets_sold[ $ticket->name ]['product_sales'] = \Tribe__Tickets_Plus__Commerce__WooCommerce__Orders__Report::get_total_sales_per_productby_status( $ticket->ID );

            foreach ( $tickets_sold[ $ticket->name ]['product_sales'] as $status => $product ) {
                if ( empty( $product ) ) {
                    continue;
                }

                if ( $status && isset( $product[0] ) && is_object( $product[0] ) ) {
                    if ( in_array( $status, $complete_statuses, true ) ) {
                        $tickets_sold[ $ticket->name ]['completed'] += $product[0]->_qty;
                    }

                    if ( in_array( $status, $incomplete_statuses, true ) ) {
                        $tickets_sold[ $ticket->name ]['incomplete'] += $product[0]->_qty;
                    }

                    if ( ! isset( $order_overview->statuses[ $status ] ) ) {
                        continue;
                    }

                    /** @var Tribe__Tickets__Status__Abstract $status_class */
                    $status_class = $order_overview->statuses[ $status ];
                    $status_class->add_qty( $product[0]->_qty );
                    $status_class->add_line_total( $product[0]->_line_total );
                    $order_overview->add_qty( $product[0]->_qty );
                    $order_overview->add_line_total( $product[0]->_line_total );
                }
            }
        }

        $sold_totals = array(
            'total_tix' => 0,
        );
        $sold = 0;
        $name = '';

        foreach ( $tickets_sold as $ticket_sold ) {
            isset( $ticket_sold['ticket']->name ) ? $name = $ticket_sold['ticket']->name : $name = 'undefined';
            if ( !isset( $sold_totals[$name] ) ) {
               $sold_totals[ $name ] = array(
                   'sold'   => 0,
               );
            }
            $sold_totals[ $name ]['sold'] += ( $ticket_sold['completed'] + $ticket_sold['incomplete'] );
            $sold_totals['total_tix'] += $ticket_sold['completed'] + $ticket_sold['incomplete'];
        }

        return $sold_totals;

    }
    
    public static function ps_get_export_options( $event_id ) {
        
        if ( $event_id ) {
            
            $tickets = Tribe__Tickets__Tickets::get_all_event_tickets( $event_id );
                
            $export_options = array(
                'status'      => 'Status',
                'order_date'  => 'Date',
                'order_id'    => 'Order',
                'order_name'  => 'Order Name',
                'order_email' => 'Order Email',
                'order_phone' => 'Order Phone',
                'ticket_name' => 'Ticket',
                'check_in'    => 'Check In',
            );
            
            foreach ( $tickets as $ticket ) {
                list( $default, $custom ) = ps_checkout_get_ticket_fields( $ticket->ID );
            
                $merged = array_merge( (array) $default, (array) $custom );
                foreach ( $merged as $field ) {
                    if ( 'on' !== $field['enabled'] || 'ps-field-TKZeW2UjS5e' === $field['slug'] ) {
                        continue;
                    }
            
                    $export_options[ $field['slug'] ] = $field['label'];
                }
            }
            
            return $export_options;
        
        }
        
    }
    
}

new \Organization_Event_Reports();