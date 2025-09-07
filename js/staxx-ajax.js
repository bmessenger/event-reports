jQuery(function($){

	$(document).ready(function(){


		function refresh_dash_attendees( event_id ) {

			if ( event_id ) {
				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "attendee_dashboard_refresh", eid: event_id },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {
						$('.attendees-dashboard').html(result);
					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						console.warn(result);
					}
				});
			}

		};

		/* Attendees - Checkin / Uncheckin Actions - Refresh the Attendees Dashboard */
		$('a.tickets_checkin, a.tickets_uncheckin').on('click', function() {
			let event_id = $(this).data('event-id');
			$('.loader').css('display', 'flex');
			setTimeout( function() {
				refresh_dash_attendees( event_id );
			}, 2000);

		});

		/* Attendees - Checkin / Uncheckin Actions - Refresh the Attendees Dashboard */
		$('body').on('click', 'a.tickets_checkin, a.tickets_uncheckin', function() {
			let event_id = $(this).data('event-id');
			$('.loader').css('display', 'flex');
			setTimeout( function() {
				refresh_dash_attendees( event_id );
			}, 2000);

		});


		/* Bulk Update - Attendees */
		$('body').on('click', '#bulk_attendee_submit', function(e) {
			e.preventDefault();

			let event_id = $('.report-main').data('eid');
			let bulk_action = $('#bulk_attendee_action').val();
			let attendees = [];

			$('input[name="attendee[]"]:checked').each(function() {
				attendees.push( $(this).val() );
			});

		    if ( (bulk_action =='checkin' || bulk_action =='uncheckin' || bulk_action == 'archive') && attendees.length > 0) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "bulk_attendee", attendees: attendees, bulk_action: bulk_action, eid: event_id },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {

						var html = JSON.parse(result);
						for (var id in html) {
							$(id).html(html[id]);
						}
						refresh_dash_attendees( event_id );
						/* Pre-Sort by Date on the Attendees Page - Why it takes 2 clicks, I have no idea */
						$('table.ticket-sales.attendees thead tr th#date-col').click();
						$('table.ticket-sales.attendees thead tr th#date-col').click();
					},
					complete: function(data) {
						$('.bulk-update-notice').html('<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Attendees Updated</span>');
						//$('.loader').hide();
					},
					error: function(result) {
						$('.bulk-update-notice').html('<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error Updating Attendees</span>');
						console.warn(result);
					}
				});

				if( bulk_action == 'archive' && attendees ) {
					$('#unarchive_attendees').show();
				}

			} else if ( bulk_action == 'transfer' ) {

				attendees = attendees.join("|");
				let _href = $(".thickbox.bulk-transfer").attr("href");
				let thickbox_attendees = "&ticket_ids=" + attendees + "&width=800&height=700&TB_iframe=true";
				$(".thickbox.bulk-transfer").attr("href", _href + thickbox_attendees);
				$(".thickbox.bulk-transfer").click();

			}

		});

		/* Refresh Attendee List and Dashboard after ThickBox Closure */
		$( 'body.page-template-page-attendees-report' ).on( 'thickbox:removed', function() {

			let event_id = $('.report-main').data('eid');

			$.ajax({
				url: wp_ajax.ajax_url,
				type: 'POST',
				data: { action: "attendee_refresh", eid: event_id },
				beforeSend: function() {
					$('.loader').css('display', 'flex');
				},
				success: function(result) {
					$('.ticket-sales tbody').html(result);
					$('select#bulk_attendee_action').prop('selectedIndex', 0);
					$('.bulk-update-notice').html('<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Attendees Updated</span>');
					/* Pre-Sort by Date on the Attendees Page - Why it takes 2 clicks, I have no idea */
					$('table.ticket-sales.attendees thead tr th#date-col').click();
					$('table.ticket-sales.attendees thead tr th#date-col').click();
				},
				complete: function(data) {
					refresh_dash_attendees( event_id );
					$('.loader').hide();
				},
				error: function(result) {
					$('.bulk-update-notice').html('<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error Updating Attendees</span>');
					console.warn(result);
				}
			});


		});

		/* Attendees - Export Columns */
		$('#export_columns, #download_attendees').on('click', function(e) {
			
			let event_id = $(this).data('eid');
			let nonce = $(this).data('nonce');
			let columns = [];
			let attendees = [];
			
			if ( $('table.ticket-sales').length ) {
				
				$('input[name="columns[]"]:checked').each(function() {
					columns.push( $(this).val() ); // Get the selected columns
				});
				
				/* Grab any checked attendees */
				$('input[name="attendee[]"]:checked').each(function() {
					attendees.push( $(this).val() ); // Get the selected Attendees
				});
				
				/* If checked attendees are empty, grab the visible attendees */
				if ( attendees.length === 0 ) {
					$('tr.attendee-row:visible').each(function() {
						attendees.push( $(this).find('input[name="attendee[]"]').val() ); // Get Visible attendees
					});	
				}
				if (!columns.length) {
					alert("You must choose at least on column");
					return;
				}
				
			}
			
			$.ajax({
				url: wp_ajax.ajax_url,
				type: 'POST',
				data: { action: "attendee_export", eid: event_id, columns: columns, attendees: attendees, nonce: nonce },
				beforeSend: function() {
					if ( $('table.ticket-sales').length ) {
						$('.loader').css('display', 'flex');
					}
				},
				success: function(data) {

					if ( data ) {
						//console.log( data );
						var downloadLink = document.createElement("a"); // Create a temporary link - hidden from view
						var fileData = [ data ]; // Set the data for the file and specify the Character Type

						var blobObject = new Blob( fileData, {
							type: "text/csv;charset=utf-8;" // Create a new Blob containing the data (Attendees in JSON)
						});

						//console.log( blobObject );

						var url = URL.createObjectURL(blobObject);
						downloadLink.href = url;
						downloadLink.download = "event-attendees_" + event_id + ".csv";
						document.body.appendChild(downloadLink);
						downloadLink.click();
						document.body.removeChild(downloadLink);
						
						if ( $('table.ticket-sales').length ) {
							
							// Remove the export button's loading state
							$('.loader').hide();

							$('.bulk-update-notice').html('<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Attendees Exported</span>');
							
						}
						
					}
				},
				complete: function(data) {
					if ( $('table.ticket-sales').length ) {
						$('.loader').hide();
					}
				},
				error: function(result) {
					if ( $('table.ticket-sales').length ) {
						$('.bulk-update-notice').html('<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error Exporting Attendees</span>');
					}
					console.warn(result);
				}
			});

		});

		/* Attendees report - "Un-Archive all attendees */
		$('body').on('click', '#unarchive_attendees', function() {

			let event_id = $('.report-main').data('eid');

			$.ajax({
				url: wp_ajax.ajax_url,
				type: 'POST',
				data: { action: "attendee_refresh", eid: event_id, refresh: true },
				beforeSend: function() {
					$('.loader').css('display', 'flex');
				},
				success: function(result) {
					$('#attendee_rows').html(result);
					$('.bulk-update-notice').html('<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Attendees Restored</span>');
				},
				complete: function(data) {
					$('.archived-attendess').remove();
					$('#unarchive_attendees').hide();
					/* Pre-Sort by Date on the Attendees Page - Why it takes 2 clicks, I have no idea */
					$('table.ticket-sales.attendees thead tr th#date-col').click();
					$('table.ticket-sales.attendees thead tr th#date-col').click();
					$('.loader').hide();
				},
				error: function(result) {
					$('.bulk-update-notice').html('<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error Unarchiving Attendees</span>');
					console.warn(result);
				}
			});

		});

		/* Attendees report - "Un-Archive single attendee */
		$('body').on('click', '.row-actions .unarchive-attendee', function() {

			let event_id = $(this).data('eid');
			let attendee_id = $(this).data('aid');

			$.ajax({
				url: wp_ajax.ajax_url,
				type: 'POST',
				data: { action: "unarchive_attendee", eid: event_id, aid: attendee_id },
				beforeSend: function() {
					$('.loader').css('display', 'flex');
				},
				success: function(result) {
					/* Loop through our ob json data and print our the updated html */
					var html = JSON.parse(result);
					for (var id in html) {
						$(id).html(html[id]);
					}
					refresh_dash_attendees( event_id );
					/* Pre-Sort by Date on the Attendees Page - Why it takes 2 clicks, I have no idea */
					$('table.ticket-sales.attendees thead tr th#date-col').click();
					$('table.ticket-sales.attendees thead tr th#date-col').click();

				},
				complete: function(data) {
					$('.bulk-update-notice').html('<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Attendees Updated</span>');
					$('.loader').hide();
				},
				error: function(result) {
					$('.bulk-update-notice').html('<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error Unarchiving Attendees</span>');
					console.warn(result);
				}
			});


		});

		/* Attendees Report - Generate Note Panel */
		$('body').on('click', 'a.attendee-notes', function(e) {

			e.preventDefault();

			let event_id = $(this).data('eid');
			let attendee_id = $(this).data('aid');
			let attendee_name = $(this).data('aname');
			let nonce = $(this).data('nonce');

			if ( event_id && attendee_id ) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "notes_panel", eid: event_id, aid: attendee_id, aname: attendee_name, nonce: nonce },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {
						$('.notes-modal, .notes-background').addClass('active');
						$('#notes').html(result);
					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						console.warn(result);
					}
				})

			}
		});

		/* Attendees Report - Update Notes */
		$('body').on('click', 'button.notes-update', function(e) {

			e.preventDefault();

			let event_id = $(this).data('eid');
			let attendee_id = $(this).data('aid');
			let nonce = $(this).data('nonce');
			let notes = $('#notes-area').val();

			if ( event_id && attendee_id ) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "update_notes", eid: event_id, aid: attendee_id, notes: notes, nonce: nonce },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {

						/* Loop through our ob json data and print our the updated html */
						var html = JSON.parse(result);
						for (var id in html) {
							$(id).html(html[id]);
						}
						/* Pre-Sort by Date on the Attendees Page - Why it takes 2 clicks, I have no idea */
						$('table.ticket-sales.attendees thead tr th#date-col').click();
						$('table.ticket-sales.attendees thead tr th#date-col').click();

					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						console.warn(result);
					}
				})

			}
		});



		/* Sales Report - Bulk Update */
		$('#bulk-action-submit').on('click', function(e) {
			e.preventDefault();

			let event_id = $('.report-main').data('eid');
			let bulk_action = $('#bulk-order-action').val();
			let orders = [];

			$('input[name="order[]"]:checked').each(function() {
				orders.push( $(this).val() );
			});

			/* We handle bulk refunds in a different Ajax request (below) */
			if ( bulk_action && orders.length > 0 && bulk_action != 'bulk-refund') {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "bulk_update", orders: orders, bulk_action: bulk_action, eid: event_id },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {
						$('.ticket-sales tbody').html(result);
						$('.bulk-update-notice').html('<span class="update-success"><i class="fas fa-check" aria-hidden="true"></i> Orders Updated</span>');
						$('.refund-options').magnificPopup({
							type:'inline',
							midClick: true,
							closeBtnInside: false,
							modal: true,
						});
					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						$('.bulk-update-notice').html('<span class="update-error"><i class="fas fa-times" aria-hidden="true"></i> Error Updating Order</span>');
						console.warn(result);
					}
				})

			}
		});

		/* Sales Report - Bulk Refunds */
		$('#bulk-order-action').change( function() {

			if ( $(this).val() == 'bulk-refund' )  {

				let event_id = $('.report-main').data('eid');

				/* Initialize the popup */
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

				/* Open the popup, get the Order Id's, make the AJAX request */
				$('body').on('click', '#bulk-action-submit', function () {

					/* Grab the Order ID's from the selected rows */
					let orders = [];
					$('input[name="order[]"]:checked').each(function() {
						orders.push( $(this).val() );
					});

					orders = $.grep( orders, function( value ) {
						return value != "check-all";
					});

					$.ajax({
						url: wp_ajax.ajax_url,
						type: 'POST',
						data: { action: "refund_options", eid: event_id, oid: orders },
						beforeSend: function() {
							$('.loader').css('display', 'flex');
						},
						success: function(result) {
							$('#refund_panel').html(result);

							/* Re-initialize the popup */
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

							$('.refund-options').magnificPopup({
								type:'inline',
								midClick: true,
								closeBtnInside: false,
								modal: true,
							});

						},
						complete: function(data) {
							$('.loader').hide();
						},
						error: function(result) {
							console.warn(result);
						}
					});

				});



			}

		});

		/* Sales Report - Generate Refund Options ( Step 1: Open Modal ) */
		$('body').on('click', 'a.refund-options', function(e) {

			e.preventDefault();

			let event_id = $(this).data('eid');
			let order_id = $(this).data('oid');

			if ( event_id && order_id ) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "refund_options", eid: event_id, oid: order_id },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {
						$('#refund_panel').html(result);
					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						console.warn(result);
					}
				})

			}
		});

		/* Sales Report - Initiate Refund ( Step 2: Single Refund ) */
		$('body').on('click', '#refund_panel button.do-api-refund', function(e) {
			e.preventDefault();
			let refund_data = {
				restock: $("#restock_refunded_items").is(':checked'),
				refund_amount: parseFloat( $('#modal_refund_amount').val() ),
				refund_full: $('#refunded_full_amount').is(':checked'),
				refund_max: parseFloat( $('.max-refund').find('.woocommerce-Price-amount.amount > bdi').text().replace('$', '') ),
				reason: $('#modal_refund_reason').val(),
				oid: $(this).data('oid'),
				eid: $(this).data('eid'),
				nonce: $(this).data('nonce'),
			};

			//console.log('refund amount requested: ' + refund_data.refund_amount);
			//console.log('refund max: ' + refund_data.refund_max );

			if ( refund_data.refund_amount && ( refund_data.refund_amount <= refund_data.refund_max ) ) {

				refund_data = JSON.stringify( refund_data );

				/* Re-Initialize the Refund modal */
				$('.refund-options').magnificPopup({
					type:'inline',
					midClick: true,
					closeBtnInside: false,
					modal: true,
				});

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "modal_refund_init", args: refund_data },
					beforeSend: function() {
						$('.refund-modal-content button.do-api-refund .ajax-spinner').removeClass('hide');
						$('.refund-modal-content button.do-api-refund').css('color', 'rgb(37, 145, 234)');
					},
					success: function(r) {

						/* Loop through our ob json data and print our the updated html */
						var html = JSON.parse(r);
						for (var id in html) {
							$(id).html(html[id]);
						}

						/* Re-Initialize the Refund modal */
						$('.refund-options').magnificPopup({
							type:'inline',
							midClick: true,
							closeBtnInside: false,
							modal: true,
						});

					},
					complete: function(data) {
						$('.loader').hide();
						$('.refund-modal-content button.do-api-refund .ajax-spinner').addClass('hide');
						$('.refund-modal-content button.do-api-refund').css('color', 'white');
					},
					error: function(result) {
						console.warn(result);
					}
				});
			}

		});

		/* Sales Report - Initiate Refund ( Step 2.5: Bulk Refund ) */
		$('body').on('click', '#refund_panel button.do-bulk-api-refund', function(e) {
			e.preventDefault();
			let refund_data = {
				restock: $("#restock_refunded_items").is(':checked'),
				refund_amount: parseFloat( $('#bulk_refund_amount').val() ),
				refund_full: $("#bulk_full_amount").is(':checked'),
				refund_max: null,
				reason: $('#modal_refund_reason').val(),
				oid: $(this).data('oid'),
				eid: $(this).data('eid'),
				nonce: $(this).data('nonce'),
			};

			refund_data = JSON.stringify( refund_data );

			$.ajax({
				url: wp_ajax.ajax_url,
				type: 'POST',
				data: { action: "modal_refund_init", args: refund_data },
				beforeSend: function() {
					$('.refund-modal-content button.do-bulk-api-refund .ajax-spinner').removeClass('hide');
					$('.refund-modal-content button.do-bulk-api-refund').css('color', 'rgb(37, 145, 234)');
				},
				success: function(r) {

					/* Loop through our ob json data and print our the updated html */
					var html = JSON.parse(r);
					for (var id in html) {
						$(id).html(html[id]);
					}

					/* Re-Initialize the Refund modal */
					$('#bulk-action-submit').magnificPopup({
						items: [
							{
								src: '#refund_panel',
								type:'inline',
								midClick: true, // Allow opening popup on middle mouse click. Always set it to true if you don't provide alternative source in href.
								closeBtnInside: false,
								modal: true,
							},
						]
					});

					/* Re-Initialize the Refund modal */
					$('.refund-options').magnificPopup({
						type:'inline',
						midClick: true,
						closeBtnInside: false,
						modal: true,
					});

				},
				complete: function(data) {
					$('.loader').hide();
					$('.refund-modal-content button.do-bulk-api-refund .ajax-spinner').addClass('hide');
					$('.refund-modal-content button.do-bulk-api-refund').css('color', 'white');
				},
				error: function(result) {
					console.warn(result);
				}
			});

		});

		/* Sales Report - Apply "Credited" status to Order Meta */
		$('body').on('click', 'a#sales_apply_credit', function(e) {

			e.preventDefault();
			let order_id = $(this).data('oid');
			let event_id = $(this).data('eid');

			if ( order_id ) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "sales_apply_credit", oid: order_id, eid: event_id },
					beforeSend: function() {
						$('.refund-modal-content .loader').css('display', 'flex');
						//$('.loader').css('display', 'flex');
						//$('.refund-modal-content button.do-bulk-api-refund').css('color', 'rgb(37, 145, 234)');
					},
					success: function(result) {
						$('#modal_refund_messages').html("Status Updated");
						$('.ticket-sales tbody').html(result);
						/* Re-Initialize the Refund modal */
						$('.refund-options').magnificPopup({
							type:'inline',
							midClick: true,
							closeBtnInside: false,
							modal: true,
						});
					},
					complete: function(data) {
						$('.refund-modal-content .loader').hide();
						//$('.loader').css('display', 'none');
						//$('.refund-modal-content button.do-bulk-api-refund').css('color', 'white');
					},
					error: function(result) {
						console.warn(result);
					}
				})

			}


		});

		/* Sales Report - Send Order details / invoice to customer */
		$('body').on('click', 'a.email-invoice', function(e) {

			e.preventDefault();
			let order_id = $(this).data('oid');

			if ( order_id ) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "ps_email_invoice", oid: order_id },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {
						$('.bulk-update-notice').html(result);
					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						console.warn(result);
					}
				})

			}
		});

		/* Sales Report - Send Order details / invoice to customer */
		$('body').on('click', 'a.resend-tix', function(e) {

			e.preventDefault();
			let order_id = $(this).data('oid');

			if ( order_id ) {

				$.ajax({
					url: wp_ajax.ajax_url,
					type: 'POST',
					data: { action: "ps_resend_tix", oid: order_id },
					beforeSend: function() {
						$('.loader').css('display', 'flex');
					},
					success: function(result) {
						$('.bulk-update-notice').html(result);
					},
					complete: function(data) {
						$('.loader').hide();
					},
					error: function(result) {
						console.warn(result);
					}
				})

			}
		});





	});

});