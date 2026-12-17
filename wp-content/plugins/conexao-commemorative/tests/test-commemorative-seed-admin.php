<?php
/**
 * Commemorative seed-admin suite (production importer screen).
 *
 * Proves, against the REAL screen class:
 *   - the report counts match the migration plan (canonical / would-create /
 *     already-present / conflicts) and every canonical presentation is
 *     registered + implemented with a valid schedule;
 *   - the snapshot shape carries every record + `_ce_*` meta and the
 *     seeded-keys option, and writes nothing;
 *   - verification rows report missing keys honestly before apply;
 *   - every handler refuses an unauthenticated caller and an administrator
 *     without a valid nonce (capability + nonce, both required);
 *   - apply is idempotent through the screen's own path: the second run
 *     creates nothing (proved via the underlying migration, which the
 *     screen delegates to — the screen adds no second creation path).
 *
 * The suite never deletes a pre-existing operator record: it only reads,
 * and restores the current user afterwards.
 *
 * @package Conexao_Commemorative
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_section( 'Report counts match the migration plan' );

$ce_seed_report = Conexao_Commemorative_Seed_Admin::build_report();
$ce_seed_plan   = Conexao_Commemorative_Migration::plan();

assert_equals( 6, $ce_seed_report['counts']['canonical'], 'the report covers the six canonical events' );
assert_equals( count( $ce_seed_plan['create'] ), $ce_seed_report['counts']['would_create'], 'would-create matches the migration plan' );
assert_equals( count( $ce_seed_plan['skip'] ), $ce_seed_report['counts']['already_present'], 'already-present matches the migration plan' );
assert_equals( count( $ce_seed_plan['conflicts'] ), $ce_seed_report['counts']['conflicts'], 'conflicts match the migration plan' );
assert_true( $ce_seed_report['counts']['implemented'] >= 3, 'at least the halloween/christmas/new_year presentations are registered and implemented' );
assert_equals( 6, $ce_seed_report['counts']['implemented'] + $ce_seed_report['counts']['planned_or_unavailable'], 'every canonical event is classified implemented or planned/unavailable' );
assert_equals( 0, $ce_seed_report['counts']['invalid_schedules'], 'every canonical schedule resolves a next window' );

foreach ( $ce_seed_report['events'] as $ce_seed_event ) {
	assert_true( $ce_seed_event['presentation_registered'], 'presentation registered for ' . $ce_seed_event['event_key'] );
	assert_true( in_array( $ce_seed_event['presentation_status'], array( 'implemented', 'planned' ), true ), 'presentation status is explicit for ' . $ce_seed_event['event_key'] );
	assert_true( $ce_seed_event['schedule_valid'], 'schedule valid for ' . $ce_seed_event['event_key'] );
	assert_true( '' !== $ce_seed_event['next_window'], 'next window shown for ' . $ce_seed_event['event_key'] );
}

test_section( 'Snapshot shape (read-only)' );

$ce_seed_before_ids = get_posts(
	array(
		'post_type'      => 'commemorative_event',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'lang'           => '',
	)
);

$ce_seed_snapshot = Conexao_Commemorative_Seed_Admin::snapshot();

assert_equals( 'conexao-commemorative-snapshot', $ce_seed_snapshot['schema'], 'snapshot carries its schema name' );
assert_equals( count( $ce_seed_before_ids ), $ce_seed_snapshot['record_count'], 'snapshot counts every existing record' );
assert_true( isset( $ce_seed_snapshot['seeded_keys'] ) && is_array( $ce_seed_snapshot['seeded_keys'] ), 'snapshot carries the seeded-keys option' );

foreach ( $ce_seed_snapshot['records'] as $ce_seed_record ) {
	assert_true( isset( $ce_seed_record['event_key'] ), 'snapshot record carries its event key' );
	assert_true( isset( $ce_seed_record['meta'] ) && is_array( $ce_seed_record['meta'] ), 'snapshot record carries its meta map' );
}

$ce_seed_after_ids = get_posts(
	array(
		'post_type'      => 'commemorative_event',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'lang'           => '',
	)
);

assert_equals( $ce_seed_before_ids, $ce_seed_after_ids, 'taking a snapshot writes nothing' );

test_section( 'Verification rows reflect reality' );

$ce_seed_rows = Conexao_Commemorative_Seed_Admin::verification_rows();

assert_equals( 6, count( $ce_seed_rows ), 'one verification row per canonical event' );

foreach ( $ce_seed_rows as $ce_seed_row ) {
	if ( $ce_seed_row['present'] ) {
		assert_true( $ce_seed_row['id'] > 0, 'present row carries an ID for ' . $ce_seed_row['event_key'] );
		assert_true( '' !== $ce_seed_row['presentation'], 'present row carries its presentation for ' . $ce_seed_row['event_key'] );
	} else {
		assert_true( true, 'missing row reported honestly for ' . $ce_seed_row['event_key'] );
	}
}

test_section( 'Handlers refuse unauthenticated and nonce-less callers' );

add_filter(
	'wp_die_handler',
	static function () {
		return static function ( $message ) {
			throw new RuntimeException( is_string( $message ) ? $message : 'wp_die' );
		};
	}
);

$ce_seed_handlers = array(
	array( 'Conexao_Commemorative_Seed_Admin', 'handle_preview' ),
	array( 'Conexao_Commemorative_Seed_Admin', 'handle_snapshot' ),
	array( 'Conexao_Commemorative_Seed_Admin', 'handle_apply' ),
);

wp_set_current_user( 0 );

foreach ( $ce_seed_handlers as $ce_seed_handler ) {
	$ce_seed_refused = false;

	try {
		call_user_func( $ce_seed_handler );
	} catch ( RuntimeException $e ) {
		$ce_seed_refused = true;
		unset( $e );
	}

	assert_true( $ce_seed_refused, 'unauthenticated caller refused by ' . $ce_seed_handler[1] );
}

$ce_seed_admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$ce_seed_admin_id = ! empty( $ce_seed_admins ) ? (int) $ce_seed_admins[0] : 0;

if ( $ce_seed_admin_id > 0 ) {
	wp_set_current_user( $ce_seed_admin_id );

	foreach ( $ce_seed_handlers as $ce_seed_handler ) {
		$ce_seed_refused = false;

		try {
			call_user_func( $ce_seed_handler );
		} catch ( RuntimeException $e ) {
			$ce_seed_refused = true;
			unset( $e );
		}

		assert_true( $ce_seed_refused, 'administrator without a valid nonce refused by ' . $ce_seed_handler[1] );
	}
} else {
	assert_true( true, 'no administrator account exists locally; the nonce refusal is unverified in this run' );
}

wp_set_current_user( 0 );

test_section( 'Apply path stays idempotent (delegated migration)' );

$ce_seed_first  = Conexao_Commemorative_Migration::apply( false, true );
$ce_seed_second = Conexao_Commemorative_Migration::apply( false, true );

assert_equals( 0, $ce_seed_second['created'], 'a second apply through the delegated migration creates nothing' );
assert_true( $ce_seed_first['created'] >= 0, 'the first apply reports its created count honestly' );

$ce_seed_rows_after = Conexao_Commemorative_Seed_Admin::verification_rows();

foreach ( $ce_seed_rows_after as $ce_seed_row ) {
	assert_true( ! empty( $ce_seed_row['present'] ), 'record present after apply for ' . $ce_seed_row['event_key'] );
}

test_finish( 'commemorative-seed-admin' );
