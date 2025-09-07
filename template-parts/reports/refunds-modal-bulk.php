<?php 
isset( $args['notice'] ) ? $notices = $args['notice'] : $notices = null;
	
if ( isset( $args['order_ids'] ) ) :
	
	$orders = $args['order_ids'];
	$count = count( $orders );
	$bulk_total = 0;
	$status = true;
	$refund_limit = false;
	$gateway = true;
	$order_ids = array();
	
	foreach ( $orders as $order_id ) :
		$order_ids[] = $order_id; 
		$order = wc_get_order( $order_id );
		$bulk_total = ( $order->get_subtotal() - $order->get_total_refunded() ) + $bulk_total;
		$payment_gateway = wc_get_payment_gateway_by_order( $order );
		$gateway_name = false !== $payment_gateway ? ( ! empty( $payment_gateway->method_title ) ? $payment_gateway->method_title : $payment_gateway->get_title() ) : __( 'Payment gateway', 'woocommerce' );
		
		if ( false == $payment_gateway && !$payment_gateway->can_refund_order( $order ) ) {
			$gateway = false;
			break;
		}
		/* if ( $order->get_status() != 'refund-requested' && $order->get_status() != 'refunded' ) {
			$status = false;
			break;
		} */
		if ( $order->get_total_refunded() >= $order->get_subtotal() ) {
			$refund_limit = true;
			break;
		}
		
	endforeach;
	
	$event_id = $args['event_id'];

endif;
?>
	
<div id="woocommerce-order-items">
	<div id="refund_modal" class="refund-modal-content wc-order-data-row wc-order-refund-items wc-order-data-row-toggle bulk-refund">
		<div class="loader"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>
			
			<?php if ( $notices ) :  ?>
				
				<div class="notices">
					<ul>
						<?php foreach( $notices as $notice ) : ?>
							
							<li>Order <?php echo $notice[1]; ?> - <?php echo $notice[0]; ?> <?php echo isset( $notice[2] ) ? $notice[2] : ''; ?></li>
						
						<?php endforeach; ?>
					</ul>
				</div>
				
			<?php elseif ( isset( $args['order_ids'] ) ) : ?>
				
				<div class="modal-intro">
					<div id="modal_refund_messages">
	
						<?php if ( $status == false ) : ?>
							<span><em>You have 1 or more items selected that do not quality for a refund.  Please close this window and review your selections.  In order to refund an order the status needs to be set to "Refund Requested".</em></span>
						<?php endif; ?>
						<?php if ( $refund_limit ) : ?>
							<span><em>You have 1 or more items selected that has already reached it's max refunded amount.  Please close this window and review your selections.</em></span>
						<?php endif; ?>

					</div>
					
					<div class="refund-summary">
						<p>You have selected <strong><?php echo $count; ?></strong> orders to refund.  Any options set here will apply to <strong>ALL ORDERS</strong> you have selected.</p>
						<p>Once you've started the refund process please allow up to 60 seconds for it to complete.</p>
					</div>
				</div>
				
				<table class="wc-order-totals">
					<?php if ( 'yes' === get_option( 'woocommerce_manage_stock' ) ) : ?>
						<tr>
							<td class="label"><label for="restock_refunded_items"><?php esc_html_e( 'Restock refunded items', 'woocommerce' ); ?>:</label></td>
							<td class="total"><input type="checkbox" id="restock_refunded_items" name="restock_refunded_items" <?php checked( apply_filters( 'woocommerce_restock_refunded_items', true ) ); ?> /></td>
						</tr>
					<?php endif; ?>
					<tr>
						<td class="label"><label><?php esc_html_e( 'Max refund amount (total)', 'woocommerce' ); ?>:</label></td>
						<td class="total max-refund"><?php echo wc_price( $bulk_total, array( 'currency' => '$' ) ); ?> (does not include fees)</td>
					</tr>
					<tr>
						<td class="label"><label for="refunded_full_amount"><?php esc_html_e( 'Refund full amount for each order', 'woocommerce' ); ?>:</label></td>
						<td class="total"><input type="checkbox" id="bulk_full_amount" name="refunded_full_amount" data-subtotal="<?php echo $bulk_total; ?>" data-count="<?php echo $count; ?>"/></td>
					</tr>
					<tr>
						<td class="label"><label for="refund_amount"><?php esc_html_e( 'Refund amount for each order ', 'woocommerce' ); ?>:</label></td>
						<td class="total">
							<input type="text" id="bulk_refund_amount" name="refund_amount" class="wc_input_price" 
							<?php
							if ( wc_tax_enabled() ) {
								// If taxes are enabled, using this refund amount can cause issues due to taxes not being refunded also.
								// The refunds should be added to the line items, not the order as a whole.
								echo 'readonly';
							}
							?>
							/>
							<div class="clear"></div>
						</td>
					</tr>
					<tr>
						<td class="label">
							<label for="refund_reason">
								<?php echo wc_help_tip( __( 'Note: the refund reason will be visible by the customer.', 'woocommerce' ) ); ?>
								<?php esc_html_e( 'Reason for refund (optional):', 'woocommerce' ); ?>
							</label>
						</td>
						<td class="total">
							<input type="text" id="modal_refund_reason" name="refund_reason" />
							<div class="clear"></div>
						</td>
					</tr>
				</table>
				<div class="clear"></div>
			
			<?php else : ?>
				
				<div class="error"><p>The data used to generate this modal is missing.</p></div>
				
			<?php endif; ?>

		
		<div class="refund-actions">
			
			<?php
			if ( !$notices ) :
				if ( $refund_limit == false &&  $status == true && $gateway = true ) :
					
					$refund_amount = wc_price( 0 );
					/* translators: refund amount, gateway name */
					echo '<button type="button" class="button button-primary do-bulk-api-refund" data-oid="' .implode('|', $order_ids) . '" data-eid="' .$event_id. '" data-nonce="' .wp_create_nonce( 'modal-refund' ). '">
							<span class="ajax-spinner hide">
								<img src="' .get_stylesheet_directory_uri(). '/icons/ajax-loading.gif" width="30" height="30" alt="loding spinner">
							</span><span class="button-display">' . sprintf( esc_html__( 'Refund %1$s orders totalling&nbsp; %2$s', 'woocommerce' ), wp_kses_post( $count ), $refund_amount ) . '</span></button>';
				
				else :
					
					echo '<div class="warning-pill">Please review your selections.</div>';
					
				endif; 
			endif;
			?>
			
			<button type="button" class="button refund-modal-close"><?php esc_html_e( 'Close', 'woocommerce' ); ?></button>
			<input type="hidden" id="refunded_amount" name="refunded_amount" value="<?php //echo esc_attr( $order->get_total_refunded() ); ?>" />
			<div class="clear"></div>
			
		</div>
			
	</div>
	
</div>