<?php
/**
 * Focused tests for the unified background event cleanup workflow.
 *
 * @package Conexao_Event_Importer
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup-lock.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup-attachment-review.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup-retry-queue.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup-run.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup-admin.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-import-settings.php';

test_require_operator_store_isolation();

if ( ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}

test_options_isolate( array( Conexao_Import_Settings::OPTION_KEY ) );
$settings                  = Conexao_Import_Settings::all();
$settings['cleanup_scope'] = 'imported_only';
Conexao_Import_Settings::update( $settings );

$created_posts       = array();
$created_attachments = array();

/**
 * Create an expired imported event.
 *
 * @param string $title Fixture title.
 * @return int
 */
function cleanup_background_event( $title ) {
	global $created_posts;
	$id = wp_insert_post(
		array(
			'post_type'   => 'event',
			'post_status' => 'publish',
			'post_title'  => '[BACKGROUND CLEANUP TEST] ' . $title,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		test_prerequisite_hint( 'could not create background cleanup event: ' . $id->get_error_message() );
		exit( 1 );
	}
	update_post_meta( $id, '_event_date', '2020-01-01' );
	update_post_meta( $id, '_event_status', 'published' );
	update_post_meta( $id, '_event_imported', '1' );
	$created_posts[] = (int) $id;
	return (int) $id;
}

/**
 * Create a small importer-owned image attachment.
 *
 * @param int $parent_id Parent event.
 * @param string $name Fixture suffix.
 * @return int
 */
function cleanup_background_attachment( $parent_id, $name ) {
	global $created_attachments;
	$upload = wp_upload_bits( 'background-cleanup-' . sanitize_key( $name ) . '.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC' ) );
	if ( ! empty( $upload['error'] ) ) {
		test_prerequisite_hint( 'could not create background cleanup image: ' . $upload['error'] );
		exit( 1 );
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'Background cleanup fixture ' . $name,
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$parent_id,
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		test_prerequisite_hint( 'could not create background cleanup attachment' );
		exit( 1 );
	}
	$metadata = wp_generate_attachment_metadata( $id, $upload['file'] );
	if ( is_array( $metadata ) ) {
		wp_update_attachment_metadata( $id, $metadata );
	}
	update_post_meta( $id, '_event_source_url', 'https://example.test/background-cleanup/' . sanitize_key( $name ) );
	$created_attachments[] = (int) $id;
	return (int) $id;
}

/** Run cleanup batches until the durable state becomes terminal. */
function cleanup_background_finish( $runner, $run_id ) {
	for ( $i = 0; $i < 20; $i++ ) {
		$result = $runner->run_background_batch( $run_id );
		$state  = $runner->read_run_state();
		if ( in_array( $state['status'] ?? '', array( 'completed', 'completed_with_errors', 'failed', 'cancelled' ), true ) ) {
			return $result;
		}
	}
	return $runner->read_run_state();
}

function cleanup_background_teardown( $runner ) {
	global $created_posts, $created_attachments;
	foreach ( $created_attachments as $id ) {
		if ( get_post( $id ) ) {
			wp_delete_attachment( $id, true );
		}
	}
	foreach ( $created_posts as $id ) {
		if ( get_post( $id ) ) {
			wp_delete_post( $id, true );
		}
	}
	$state = $runner->read_run_state();
	if ( ! empty( $state['run_id'] ) ) {
		Conexao_Event_Cleanup_Lock::release( (string) $state['run_id'] );
	}
	wp_clear_scheduled_hook( Conexao_Event_Cleanup_Run::HOOK );
	delete_option( Conexao_Event_Cleanup_Run::run_option() );
	delete_option( Conexao_Event_Cleanup_Attachment_Review::option_name() );
	delete_option( Conexao_Event_Cleanup_Retry_Queue::option_name() );
	wp_cache_flush();
}

$cleanup = new Conexao_Event_Cleanup();
$runner  = new Conexao_Event_Cleanup_Run( null, $cleanup );

assert_equals(
	'conexao_event_cleanup_status',
	Conexao_Event_Cleanup::status_ajax_action(),
	'the public AJAX/nonce identifier remains backward-compatible'
);

test_section( 'Mixed-case fence identity remains exact' );
$fence_id = 'Cleanup_MixedCase_Run';
$lock     = Conexao_Event_Cleanup_Lock::acquire( array( 'run_id' => $fence_id, 'ttl' => 60 ) );
assert_true( $lock['held'], 'mixed-case cleanup lock acquired' );
$raw_lock = $GLOBALS['wpdb']->get_var(
	$GLOBALS['wpdb']->prepare(
		"SELECT option_value FROM {$GLOBALS['wpdb']->options} WHERE option_name = %s",
		Conexao_Event_Cleanup_Lock::OPTION
	)
);
$decoded_lock = Conexao_Event_Cleanup_Lock::decode( $raw_lock );
assert_equals( $fence_id, $decoded_lock['run_id'], 'fence token record preserves the exact run ID' );
Conexao_Event_Cleanup_Lock::release( $fence_id );

test_section( 'Queue returns immediately and prevents duplicate jobs' );
$queued = $runner->queue_background();
assert_equals( 'queued', $queued['status'], 'complete cleanup is queued without processing records' );
assert_true( false !== wp_next_scheduled( Conexao_Event_Cleanup_Run::HOOK, array( $queued['run_id'] ) ), 'one server-side worker event is scheduled' );
$duplicate = $runner->queue_background();
assert_true( ! empty( $duplicate['duplicate'] ), 'second activation is treated as a duplicate' );
assert_equals( $queued['run_id'], $duplicate['run_id'], 'duplicate activation keeps the original run' );
cleanup_background_teardown( $runner );

test_section( 'Missing Cron event is re-armed from persisted run state' );
$queued = $runner->queue_background();
assert_true( false !== wp_next_scheduled( Conexao_Event_Cleanup_Run::HOOK, array( $queued['run_id'] ) ), 'one worker event exists after queueing' );
wp_clear_scheduled_hook( Conexao_Event_Cleanup_Run::HOOK, array( $queued['run_id'] ) );
assert_true( false === wp_next_scheduled( Conexao_Event_Cleanup_Run::HOOK, array( $queued['run_id'] ) ), 'missing worker event is observable in the test' );
assert_equals( 1, $runner->rearm_missing(), 'persisted queued run re-arms exactly one worker event' );
assert_true( false !== wp_next_scheduled( Conexao_Event_Cleanup_Run::HOOK, array( $queued['run_id'] ) ), 're-armed worker event is scheduled' );
assert_equals( 0, $runner->rearm_missing(), 're-arm is idempotent after the event exists' );
cleanup_background_teardown( $runner );

test_section( 'Overdue queued cleanup executes through the due-run recovery path' );
$queued = $runner->queue_background();
$state  = $runner->read_run_state();
$state['next_run_at'] = time() - 1;
$runner->write_run_state( $state );
$due = $runner->run_due( $queued['run_id'] );
assert_true( (bool) ( $due['ok'] ?? false ), 'due cleanup recovery dispatches the existing worker path' );
assert_equals( 'ran', $due['outcome'], 'due cleanup recovery reports actual dispatch' );
$terminal = $runner->read_run_state();
assert_true(
	in_array( $terminal['status'] ?? '', array( 'completed', 'completed_with_errors', 'failed', 'cancelled' ), true ),
	'due cleanup recovery reaches a terminal status when no isolated candidates remain'
);
cleanup_background_teardown( $runner );

test_section( 'Expired same-owner lock is reclaimed with a new fence' );
$recovery_id = 'cleanup_same_owner_recovery';
Conexao_Event_Cleanup_Lock::ensure_row_exists();
Conexao_Event_Cleanup_Lock::release( $recovery_id );
$first = Conexao_Event_Cleanup_Lock::acquire( array( 'run_id' => $recovery_id, 'ttl' => 60 ) );
assert_true( $first['held'], 'same-owner recovery lock is acquired' );
$raw = Conexao_Event_Cleanup_Lock::read_lock();
$decoded = Conexao_Event_Cleanup_Lock::decode( $raw );
$decoded['acquired_at'] = time() - 3600;
$new_raw = wp_json_encode( $decoded );
$GLOBALS['wpdb']->query(
	$GLOBALS['wpdb']->prepare(
		"UPDATE {$GLOBALS['wpdb']->options} SET option_value = %s WHERE option_name = %s",
		$new_raw,
		Conexao_Event_Cleanup_Lock::OPTION
	)
);
wp_cache_delete( Conexao_Event_Cleanup_Lock::OPTION, 'options' );
$reclaimed = Conexao_Event_Cleanup_Lock::acquire( array( 'run_id' => $recovery_id, 'ttl' => 60 ) );
assert_true( $reclaimed['held'], 'expired same-owner lock is reclaimed' );
assert_equals( Conexao_Event_Cleanup_Lock::RECLAIMED, $reclaimed['outcome'], 'same-owner reclaim reports reclaimed_stale' );
assert_true(
	(int) $reclaimed['record']['fence_token'] > (int) $first['record']['fence_token'],
	'stale same-owner reclaim advances the fence token'
);
Conexao_Event_Cleanup_Lock::release( $recovery_id );

test_section( 'Background cleanup deletes exclusive media and preserves shared media' );
$exclusive_event = cleanup_background_event( 'exclusive media' );
$exclusive_image = cleanup_background_attachment( $exclusive_event, 'exclusive' );
update_post_meta( $exclusive_event, Conexao_Event_Cleanup::EVENT_BANNER_META, $exclusive_image );
set_post_thumbnail( $exclusive_event, $exclusive_image );

$shared_event = cleanup_background_event( 'shared media' );
$shared_image = cleanup_background_attachment( $shared_event, 'shared' );
update_post_meta( $shared_event, Conexao_Event_Cleanup::EVENT_BANNER_META, $shared_image );
$other_page = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => '[BACKGROUND CLEANUP TEST] shared consumer',
		'post_content' => '',
	),
	true
);
$created_posts[] = (int) $other_page;
set_post_thumbnail( $other_page, $shared_image );

$job = $runner->queue_background();
assert_true( null !== get_post( $exclusive_event ), 'queue request leaves events untouched' );
cleanup_background_finish( $runner, $job['run_id'] );
$state = $runner->read_run_state();
assert_equals( 'completed', $state['status'], 'background cleanup completes without technical issues' );
assert_equals( null, get_post( $exclusive_event ), 'obsolete event is removed by the worker' );
assert_equals( null, get_post( $exclusive_image ), 'exclusive event image is removed by WordPress APIs' );
assert_equals( null, get_post( $shared_event ), 'shared-media event is removed by the worker' );
assert_true( null !== get_post( $shared_image ), 'media used by another page is preserved' );
assert_true( (int) $state['images_deleted'] >= 1, 'worker reports deleted attachments' );
assert_true( (int) $state['images_preserved'] >= 1, 'worker reports preserved shared attachments' );

$admin_source = file_get_contents( WP_PLUGIN_DIR . '/conexao-event-importer/includes/class-event-cleanup-admin.php' );
assert_contains( 'Run Complete Cleanup', $admin_source, 'admin page exposes the unified action' );
assert_not_contains( 'Mark as reviewed', $admin_source, 'admin page does not expose per-attachment review actions' );
assert_not_contains( 'Retry', $admin_source, 'admin page does not expose per-event retry actions' );
assert_not_contains( 'Dismiss', $admin_source, 'admin page does not expose per-event dismiss actions' );

cleanup_background_teardown( $runner );
echo "Background cleanup regression checks complete.\n";
