<?php 
if ( isset( $args['eid'] ) && isset( $args['aid'] ) ) {

	$event_id = $args['eid'];
	$attendee_id = $args['aid'];
	$attendee_name = $args['aname'];
	$notes = get_post_meta( $attendee_id, '_ps_attendee_notes', true ) ?: '';
	?>
	
	<div class="notes-wrap">
		<div class="notes-container">
			<div id="notes_panel" class="modal notes-modal">
				<div id="attendee_notes" class="attendee-notes">
					
					<div id="notes_modal" class="notes-modal-content">
						
						<div class="loader hide"><img src="<?php echo get_stylesheet_directory_uri() ?>/icons/ajax-loading.gif" alt="Ajax Loading GIF" width="100px" height="100px"></div>
						<h5>Notes for <strong><?php echo $attendee_name. ' (' .$attendee_id. ')'; ?></strong></h5>
						<textarea id="notes-area" name="notes" rows="8" cols="50" placeholder="No notes yet, just start typing...."><?php echo $notes; ?></textarea>
						<button type="button" class="button notes-update" data-aid="<?php echo $attendee_id; ?>" data-eid="<?php echo $event_id; ?>" data-nonce="<?php echo wp_create_nonce( 'attendee-notes' ); ?>">Save</button>
						<button type="button" class="button notes-modal-close">Close</button>
						
					</div>
					
				</div>
			</div>
		</div>
	</div>

<?php } ?>