<?php 
if ( isset(  $args['order_id'] ) ) {
	
	$order = wc_get_order( $args['order_id'] );
	$event_id = $args['event_id'];
	$order_id = $args['order_id'];
	$payment_gateway = wc_get_payment_gateway_by_order( $order );
	//print_r( $payment_gateway );
	
	isset( $args['notice'] ) ? $notice = $args['notice'] : $notice = '';
	?>
	
	<div id="woocommerce-order-items">
		<div id="refund_modal" class="refund-modal-content wc-order-data-row wc-order-refund-items wc-order-data-row-toggle">
			<div class="loader hide"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>
			
			<?php if ( $order->get_total_refunded() > $order->get_subtotal() ) : $notice = 'Full refund has been issued.'; ?>
			
				<div id="modal_refund_messages"><?php echo $notice; ?></div>
				
			<?php else : ?>
				
				<div id="modal_refund_messages"><?php echo $notice; ?></div>
				
				<table class="wc-order-totals">
					<?php if ( 'yes' === get_option( 'woocommerce_manage_stock' ) ) : ?>
						<tr>
							<td class="label"><label for="restock_refunded_items"><?php esc_html_e( 'Restock refunded items', 'woocommerce' ); ?>:</label></td>
							<td class="total"><input type="checkbox" id="restock_refunded_items" name="restock_refunded_items" <?php checked( apply_filters( 'woocommerce_restock_refunded_items', true ) ); ?> /></td>
						</tr>
					<?php endif; ?>
					<tr>
						<td class="label"><?php esc_html_e( 'Amount already refunded', 'woocommerce' ); ?>:</td>
						<td class="total">-<?php echo wc_price( $order->get_total_refunded(), array( 'currency' => $order->get_currency() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					</tr>
					<tr>
						<td class="label"><?php esc_html_e( 'Total available to refund', 'woocommerce' ); ?>:</td>
						<td class="total max-refund"><?php echo wc_price( $order->get_subtotal() - $order->get_total_refunded(), array( 'currency' => $order->get_currency() ) ); ?></td>
					</tr>
					<tr>
						<td class="label"><label for="refunded_full_amount"><?php esc_html_e( 'Refund full amount ', 'woocommerce' ); ?>( <?php echo wc_price( $order->get_subtotal() - $order->get_total_refunded(), array( 'currency' => $order->get_currency() ) ); ?> ):</label></td>
						<td class="total"><input type="checkbox" id="refunded_full_amount" name="refunded_full_amount" data-subtotal="<?php echo $order->get_subtotal() - $order->get_total_refunded(); ?>" /></td>
					</tr>
					<tr>
						<td class="label">
							<label for="refund_amount">
								<?php echo wc_help_tip( __( 'Refund the line items above. This will show the total amount to be refunded', 'woocommerce' ) ); ?>
								<?php esc_html_e( 'Refund amount', 'woocommerce' ); ?>:
							</label>
						</td>
						<td class="total">
							<input type="text" id="modal_refund_amount" name="refund_amount" class="wc_input_price"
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
				
			<?php endif; ?>
			
			<div class="refund-actions">
				
				<div class="refund-or-credit">
					<?php
					if ( $order->get_total_refunded() < $order->get_subtotal() ) :
						
						$refund_amount = '<span class="wc-order-refund-amount">' . wc_price( 0, array( 'currency' => $order->get_currency() ) ) . '</span>';
						$gateway_name  = false !== $payment_gateway ? ( ! empty( $payment_gateway->method_title ) ? $payment_gateway->method_title : $payment_gateway->get_title() ) : __( 'Payment gateway', 'woocommerce' );
				
						if ( false !== $payment_gateway && $payment_gateway->can_refund_order( $order ) ) {
							/* translators: refund amount, gateway name */
							echo '<button type="button" class="button button-primary do-api-refund" data-oid="' .$order_id. '" data-eid="' .$event_id. '" data-nonce="' .wp_create_nonce( 'modal-refund' ). '">
									<span class="ajax-spinner hide">
										<img src="' .get_stylesheet_directory_uri(). '/icons/ajax-loading.gif" width="30" height="30" alt="loding spinner">
									</span> ' . sprintf( esc_html__( 'Refund&nbsp; %1$s &nbsp;via %2$s', 'woocommerce' ), wp_kses_post( $refund_amount ), esc_html( $gateway_name ) ) . '</button>';
						}
						
					endif;
					?>
					
		
					<a href="<?php echo home_url() ?>/discount-code-coaches/?order-id=<?php echo $order_id; ?>&event-id=<?php echo $event_id; ?>" id="issue_credit" class="button button-primary do-coupon-credit" data-base="<?php echo home_url() ?>/discount-code-coaches/?order-id=<?php echo $order_id; ?>&event-id=<?php echo $event_id; ?>">
						<?php echo sprintf( esc_html__( 'Refund&nbsp; %1$s &nbsp;as Credit', 'woocommerce' ), wp_kses_post( $refund_amount ) ); ?>
					</a>
				</div>
				
				<!-- 
				<div class="credit-options">
					<a type="button" class="button button-primary" href="<?php echo home_url() ?>/discount-code-coaches/" target="_blank">Issue Credit</a>
					<a type="button" id="sales_apply_credit" class="button button-primary" href="#" data-oid="<?php echo $order_id; ?>" data-eid="<?php echo $event_id; ?>">Apply Credit</a>
				</div>
				-->
								
				<button type="button" class="button refund-modal-close"><?php esc_html_e( 'Close', 'woocommerce' ); ?></button>
				<input type="hidden" id="refunded_amount" name="refunded_amount" value="<?php echo esc_attr( $order->get_total_refunded() ); ?>" data-oid="<?php echo $order_id; ?>" />
				<div class="clear"></div>
				
			</div>
				
		</div>
		
	</div>
	
	<script type="text/javascript">
		jQuery(document).ready(function($){
			let coupon_base_url = $('#issue_credit').prop('href');
			console.log( coupon_base_url );
		});
		
	</script>

<?php } ?>