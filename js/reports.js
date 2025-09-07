/* Event Sales and Attendee Report filtering */
jQuery(document).ready(function($){

	function isNumber(n) {
	  return !isNaN(parseFloat(n)) && isFinite(n);
	}

	/* Simple Keyword jQuery Search that filters out table rows - Sales and Attendee Reports */
	$(".table-search").on("keyup", function() {
		var value = $(this).val().toLowerCase();
		$(".ticket-sales tbody tr").not('tr.option-row').filter( function() {
			$(this).not( $(".ticket-sales tbody tr.meta-row") ).toggle( $(this).text().toLowerCase().indexOf(value) > -1 );
		});
	});

	/* Filter by Ticket */
	$(document).on("change", ".form-filter.ticket-type", function(e) {

		var value = $(this).children("option:selected").val();

		if ( value == 'all' ) {
			$(".ticket-sales tbody tr").not( $(".ticket-sales tbody tr.meta-row") ).each( function() {
				$(this).show();
			});
		} else {
			$(".ticket-sales tbody tr").each( function() {
				$(this).toggle( $(this).find('.order-ticket-type').hasClass(value) );
			});
		}

		$('select.form-filter').not( $(this) ).each( function() {
			$(this).prop('selectedIndex', 0);
		});
	});

	/* Filter by Status */
	$(document).on("change", ".form-filter.order-status", function(e) {

		var value = $(this).children("option:selected").val();

		if ( value == 'all' ) {
			$(".ticket-sales tbody tr").not( $(".ticket-sales tbody tr.meta-row") ).each( function() {
				$(this).show();
			});
		} else {
			$(".ticket-sales tbody tr").each( function() {
				$(this).toggle( $(this).find('.order-status').hasClass(value) );
			});
		}

		$('select.form-filter').not( $(this) ).each( function() {
			$(this).prop('selectedIndex', 0);
		});
	});

	/* Filter by Date */

	let start_date = '';

	function date_range( start_date, end_date ) {

		if ( start_date && end_date ) {
			$(".report-form tbody tr").not('tr.option-row').each( function() {
				let order_date = $(this).find('.order-date').data('date');
				order_date >= start_date && order_date <= end_date ? $(this).show() : $(this).hide();
			});
			$(".form-filter.range-end, .form-filter.range-start").css({
				"outline-color" : "transparent",
				"border-color" : "transparent"
			});
			$('.bulk-update-notice').html('');
		} else if ( start_date && end_date == '' ) {
			$(".form-filter.range-end").css({
				"outline-color" : "red",
				"border-color" : "red"
			});
			$('.bulk-update-notice').html('<span style="color:red;font-weight:bold;">Select an end date</span>');
		} else if ( start_date == '' && end_date ) {
			$(".form-filter.range-start").css({
				"outline-color" : "red",
				"border-color" : "red"
			});
			$('.bulk-update-notice').html('<span style="color:red;font-weight:bold;">Select a start date range.</span>');
		}

	}

	$(document).on("change", ".form-filter.range-start", function(e) {
		let start_date = $(this).val();  // Start Date
		let end_date = $(".form-filter.range-end").val(); // End Date
		date_range( start_date, end_date );
	});

	$(document).on("change", ".form-filter.range-end", function(e) {
		let end_date = $(this).val(); // End Date
		let start_date = $(".form-filter.range-start").val();  // Start Date
		date_range( start_date, end_date );
	});





	$('select.form-filter').not( $(this) ).each( function() {
		$(this).prop('selectedIndex', 0);
	});

	/* Reset the filters */
	$('input.reset-filters').on('click', function() {
		$('.ticket-sales tbody tr.attendee-row').show();
		$('select.form-filter').each( function() {
			$(this).prop('selectedIndex', 0);
		});
		$('.order-date').val('');
		$(".form-filter.range-end, .form-filter.range-start").css({
			"outline-color" : "transparent",
			"border-color" : "transparent"
		});
		$('.bulk-update-notice').html('');
	});

	/* Bulk Select */
	$('#check_all').click(function () {
		if ( this.checked ) {
			$(".order-select").prop("checked", true);
		} else {
			$(".order-select").prop("checked", false);
		}
	});

	/* Match the Check All with the other Checkboxes */
	$(".order-select").click(function(){
		var numberOfCheckboxes = $(".order-select").length;
		var numberOfCheckboxesChecked = $('.order-select:checked').length;
		if(numberOfCheckboxes == numberOfCheckboxesChecked) {
			$("#check_all").prop("checked", true);
			console.log( "true: " + numberOfCheckboxesChecked  );
		} else {
			$("#check_all").prop("checked", false);
			console.log( "false: " + numberOfCheckboxesChecked  );
		}
	});

	/* Sort the Tables
	https://github.com/orangeable/jquery-table-sort/blob/master/js/main.js */

	function TableComparer(index) {
		return function (a, b) {


			let val_a = TableCellValue(a, index).replace(/\$\,/g, "");
			let val_b = TableCellValue(b, index).replace(/\$\,/g, "");
			let result = val_a.toString().localeCompare(val_b);

			if ( isNumber(val_a) &&  isNumber(val_b)) {
				result = val_a - val_b;
			}

			if (isDate(val_a) && isDate(val_b)) {
				let date_a = new Date(val_a);
				let date_b = new Date(val_b);
				result = date_a - date_b;

			}

			return result;
		}
	}

	// get table cell value:
	function TableCellValue(row, index) {

		/* If the td being sorted is the "Date" column, use the formatted data-date attribute to sort instead of the cell value */
		if ( $(row).children("td").eq(index).hasClass('order-date') ) {
			return $(row).children("td").eq(index).data('date');
		} else {
			return $(row).children("td").eq(index).text();
		}
	}

	function isDate(val) {
		let d = new Date(val);

		return !isNaN(d.valueOf());
	}

	// sort table data:
	$(document).on("click", "table.ticket-sales thead tr th:not(.no-sort)", function(e) {
		e.preventDefault();
		let table = $(this).parents("table");
		let rows  = $(this).parents("table").find("tbody tr.row-sort").toArray().sort( TableComparer( $(this).index() ) );
		let dir   = ($(this).hasClass("sort-asc")) ? "desc" : "asc";
		let match = '';

		if (dir == "desc") {
			rows = rows.reverse();
		}

		for (let i = 0; i < rows.length; i++) {
			table.append(rows[i]);
		}

		table.find("thead tr th").removeClass("sort-asc").removeClass("sort-desc");
		$(this).removeClass("sort-asc").removeClass("sort-desc") .addClass("sort-" + dir);


		 $('.meta-row').each( function() {
			 var class_names = $(this).attr("class").toString().split(' ');
			$.each( class_names, function(i, className ) {
				if ( className.indexOf("row-") >= 0) {
					match = className;
				}
			});
			$('.meta-row.' + match).insertAfter( $('.attendee-row.' + match) );
		 });

	});

	/* View Details */
	$('body').on('click', '.meta-expand', function(e) {
		e.preventDefault();
		if ( $(this).parents('tr').hasClass('expanded') ) {
			/* Close the things */
			$(this).text('View Details');
			$(this).parents('tr').next('tr.meta-row').fadeOut('fast');
			$(this).parents('tr').removeClass('expanded');
			$(this).parents('tr').next('tr.meta-row').removeClass('expanded');
		} else {
			/* Update all other rows */
			$('tr.meta-row').not( $(this).parents('tr').next('tr.meta-row') ).removeClass('expanded');
			$('tr.attendee-row').not( $(this).parents('tr') ).removeClass('expanded');
			$('.meta-expand').not( $(this) ).text('View Details');

			/* Open the things */
			$(this).text('View Details');
			$(this).parents('tr').addClass('expanded');
			$(this).parents('tr').next('tr.meta-row').addClass('expanded');
			$('tr.meta-row').not( $(this).parents('tr').next('tr.meta-row') ).fadeOut('fast');
			$(this).parents('tr').next('tr.meta-row').fadeIn('fast');
			$(this).text('Close Details');
		}
	});

	/* Attendees Report - Filtered Export
	* We're just generating a url and hitting it.
	* Since the "Export" link has already been generated on the page
	* we grab the href and append the player id's checked by the user.
	*
	* @item attendees = array of playerID's
	*
	* Instead of the actual attendee_id we're actually using the
	* player_id instead.  The attendee_id is not included anywhere
	* in the default report export.
	*/

	$('#bulk_attendee_submit').on('click', function(e) {

			e.preventDefault();
			let bulk_action = $('#bulk_attendee_action').val();

			let attendees = [];
			$('input[name="attendee[]"]:checked').each(function() {
				attendees.push( $(this).parent().data('playerid') );
			});

			if ( bulk_action == 'export') {

				let url = $('.attendee-export-all').attr('href');

				if ( attendees.length != 0 ) {

					/* Convert the player id's to a string and append to the url as a query param */
					attendees = attendees.join("|");
					url = url + '&attendee_ids=' + attendees;
					window.location = url;

					/* Reset Selections - Kill the Temporary link */
					$('#bulk_attendee_action').val('-1');
					$(".order-select").prop("checked", false);

				} else {
					alert('Please make sure you have at least one attendee selected.');
				}
			} else if ( bulk_action == 'archive' ) {

				console.log('bang');
				$('input[name="attendee[]"]:checked').each(function() {

					$(this).parent().parent().addClass('archived');

				});

			}
	});

	$('body').on('click', '#export_options', function(e) {
		e.preventDefault();
		$(this).toggleClass('active');
		$('.export-columns').slideToggle();
	});
	$('body').on('click', '.close-options', function(e) {
		e.preventDefault();
		$('#export_options').toggleClass('active');
		$('.export-columns').slideToggle();
	});

	$(document).on("click", "#columns-toggle", function (e) {
		e.preventDefault();

		if ($(this).hasClass("check")) {
			$(".export-selections .column-select").prop("checked", true);
			$(this).find("span").text("Uncheck")
		} else {
			$(".export-selections .column-select").prop("checked", false);
			$(this).find("span").text("Check")
		}
		$(this).toggleClass("uncheck check");
	});

	/* Attendees Report - Notes Modal */
	$('body').on('click', '.notes-modal-close', function() {
		$('#notes').html('');
		$('.notes-background').removeClass('active');
	});



	/* Sales Report - Single Refund amount Input */
	$('body').on('keyup', '#modal_refund_amount', function() {

		let value = parseFloat( $(this).val() );
		let max_value = parseFloat( $('.max-refund').find('.woocommerce-Price-amount.amount > bdi').text().replace('$', '') );
		let coupon_base_url = $('#issue_credit').data('base');

		if (  isNumber(value) ) {
			if ( value > max_value ) {
				alert('Refund amount exceeds order amount');
				$(this).val('');
				$('.do-api-refund').find('.woocommerce-Price-amount.amount').text('$' + 0);
				$('.do-coupon-credit').find('.woocommerce-Price-amount.amount').text('$' + 0);
			} else if (value == null) {
				//$('.do-api-refund').find('.woocommerce-Price-amount.amount').text('$' + 0);
			} else {
				$('.do-api-refund').find('.woocommerce-Price-amount.amount').addClass('currencyMask');
				$('.do-api-refund').find('.woocommerce-Price-amount.amount').text('$' + value);
				$('.do-coupon-credit').find('.woocommerce-Price-amount.amount').addClass('currencyMask');
				$('.do-coupon-credit').find('.woocommerce-Price-amount.amount').text('$' + value);

			}
		} else if( $(this).val().length <= 0 ){
			$('.do-api-refund').find('.woocommerce-Price-amount.amount').text('$' + 0);
			$('.do-coupon-credit').find('.woocommerce-Price-amount.amount').text('$' + 0);
		}
		let credit_param = '';
		credit_param = '&credit-amount=' + value;
		$('.do-coupon-credit').attr('href', coupon_base_url + credit_param );
	});

	$('body').on('change', 'input#refunded_full_amount', function() {
		if ( $(this).is(':checked') ) {
			let subtotal = $(this).data('subtotal');
			console.log( subtotal );
			$('#modal_refund_amount').not( $('.bulk-refund #modal_refund_amount') ).val( subtotal );
			$('.do-api-refund').find('.woocommerce-Price-amount.amount').text('$' + parseFloat(subtotal));
			$('.do-coupon-credit').find('.woocommerce-Price-amount.amount').text('$' + parseFloat(subtotal));
		} else {
			$('#modal_refund_amount').val('');
			$('.do-api-refund').find('.woocommerce-Price-amount.amount').text('$' + 0);
			$('.do-coupon-credit').find('.woocommerce-Price-amount.amount').text('$' + 0);
		}
	});



	/* Sales Report - Bulk Refund amount Input */
	$('body').on('change', 'input#bulk_full_amount', function() {
		if ( $(this).is(':checked') ) {
			let subtotal = $(this).data('subtotal');
			let count = $(this).data('count');
			$('.do-bulk-api-refund').find('.button-display').text('Refund ' + count + ' orders totalling $' + parseFloat(subtotal));
			$('#bulk_refund_amount').val('');
		} else {
			$('.do-bulk-api-refund').find('.button-display').text('Refund $' + 0);
		}
	});

	/* Sales Report - Bulk Refund amount Input */
	$('body').on('keyup', '#bulk_refund_amount', function() {

		let value = parseFloat( $(this).val() );
		if ( isNumber(value) ) {
			$('.do-bulk-api-refund').find('.button-display').text('Refund $' + value + ' for each order');
			$('#bulk_full_amount').prop('checked', false);
		} else if( $(this).val().length <= 0 ){
			$('.do-bulk-api-refund').find('.button-display').text('Refund $' + 0);
			//$(this).val('');
		}
	});

	$('.tooltip').hover( function() {
		$(this).find('span').toggleClass('show');
	});

	/* Pre-Sort by Date on the Attendees Page - Why it takes 2 clicks, I have no idea */
	$('table.ticket-sales.attendees thead tr th#date-col').click();
	$('table.ticket-sales.attendees thead tr th#date-col').click();

	/* Open the Notes panel on info click */
	$('body').on('click', '.order-customer a.info', function(event) {
		event.preventDefault();
		$(this).parent('td').parent('tr').find('.order-actions a.attendee-notes').click();
	});

});

/* Sort the attendees table by date on load */
