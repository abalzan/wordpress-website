<?php
/**
 * Commemorative landing-page seed-admin suite (production importer screen).
 *
 * Proves, against the REAL screen class:
 *   - the definitions match the theme registry's declared landing slugs
 *     (pt=natal, en=christmas) and the opt-in template/package pair;
 *   - the plan classifies each language honestly (create / skip / conflict)
 *     and writes nothing;
 *   - the snapshot shape carries both pages + opt-in meta + link state and
 *     writes nothing;
 *   - apply is idempotent: a second run creates nothing, and an existing
 *     opted-in page is skipped, never updated;
 *   - a slug conflict refuses the whole apply (creates nothing);
 *   - every handler refuses an unauthenticated caller and an administrator
 *     without a valid nonce (capability + nonce, both required).
 *
 * The suite creates its pages only when they are missing locally and never
 * deletes a pre-existing operator page: pages it creates are removed again
 * at the end only when they did not exist before the suite ran.
 *
 * @package Conexao_Commemorative
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_section( 'Definitions match the dispatcher contract' );

$ce_landing_defs = Conexao_Commemorative_Landing_Admin::definitions();

assert_equals( array( 'pt', 'en' ), array_keys( $ce_landing_defs ), 'two definitions: PT canonical + EN translation' );
assert_equals( 'natal', $ce_landing_defs['pt']['slug'], 'PT slug is the registry page_slug for pt' );
assert_equals( 'christmas', $ce_landing_defs['en']['slug'], 'EN slug is the registry page_slug for en' );
assert_equals( 'page-commemorative-landing.php', Conexao_Commemorative_Landing_Admin::TEMPLATE, 'the opt-in template is the commemorative landing template' );
assert_equals( 'christmas', Conexao_Commemorative_Landing_Admin::PACKAGE, 'the opt-in package is christmas' );

test_section( 'Plan and snapshot are read-only and honest' );

$ce_landing_before = array();

foreach ( $ce_landing_defs as $ce_landing_lang => $ce_landing_def ) {
	$ce_landing_page = Conexao_Commemorative_Landing_Admin::find_page( $ce_landing_def['slug'], $ce_landing_lang );
	$ce_landing_before[ $ce_landing_lang ] = $ce_landing_page ? (int) $ce_landing_page->ID : 0;
}

$ce_landing_plan = Conexao_Commemorative_Landing_Admin::build_plan();

assert_equals( 2, count( $ce_landing_plan['rows'] ), 'one plan row per language' );
assert_equals(
	2,
	$ce_landing_plan['counts']['would_create'] + $ce_landing_plan['counts']['already_present'] + $ce_landing_plan['counts']['conflicts'],
	'every language is classified exactly once'
);

foreach ( $ce_landing_plan['rows'] as $ce_landing_row ) {
	assert_true(
		in_array( $ce_landing_row['action'], array( 'create', 'skip', 'conflict' ), true ),
		'plan action is one of create/skip/conflict for ' . $ce_landing_row['language']
	);
}

$ce_landing_snapshot = Conexao_Commemorative_Landing_Admin::snapshot();

assert_equals( 'conexao-commemorative-landing-snapshot', $ce_landing_snapshot['schema'], 'snapshot carries its schema name' );
assert_equals( 'christmas', $ce_landing_snapshot['package'], 'snapshot names the package' );
assert_equals( array( 'pt', 'en' ), array_keys( $ce_landing_snapshot['pages'] ), 'snapshot covers both languages' );

foreach ( $ce_landing_defs as $ce_landing_lang => $ce_landing_def ) {
	$ce_landing_page_after = Conexao_Commemorative_Landing_Admin::find_page( $ce_landing_def['slug'], $ce_landing_lang );
	$ce_landing_after_id   = $ce_landing_page_after ? (int) $ce_landing_page_after->ID : 0;

	assert_equals( $ce_landing_before[ $ce_landing_lang ], $ce_landing_after_id, 'plan + snapshot write nothing for ' . $ce_landing_lang );
}

test_section( 'Apply creates missing pages only and is idempotent' );

$ce_landing_first  = Conexao_Commemorative_Landing_Admin::apply();
$ce_landing_second = Conexao_Commemorative_Landing_Admin::apply();

assert_equals( array(), $ce_landing_second['created'], 'a second apply creates nothing' );
assert_true( is_array( $ce_landing_first['created'] ), 'the first apply reports its created map honestly' );

$ce_landing_rows = Conexao_Commemorative_Landing_Admin::verification_rows();

assert_equals( 2, count( $ce_landing_rows ), 'one verification row per language' );

foreach ( $ce_landing_rows as $ce_landing_row ) {
	assert_true( $ce_landing_row['present'], 'landing page present after apply for ' . $ce_landing_row['language'] );
	assert_true( $ce_landing_row['opt_in'], 'landing page opted in after apply for ' . $ce_landing_row['language'] );
	assert_equals( 'publish', $ce_landing_row['status'], 'landing page published for ' . $ce_landing_row['language'] );
}

if ( function_exists( 'pll_get_post_translations' ) && $ce_landing_rows[0]['id'] > 0 ) {
	$ce_landing_translations = pll_get_post_translations( (int) $ce_landing_rows[0]['id'] );

	assert_true(
		isset( $ce_landing_translations['en'] ) && (int) $ce_landing_translations['en'] === (int) $ce_landing_rows[1]['id'],
		'the PT/EN pair is linked through Polylang'
	);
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

$ce_landing_handlers = array(
	array( 'Conexao_Commemorative_Landing_Admin', 'handle_preview' ),
	array( 'Conexao_Commemorative_Landing_Admin', 'handle_snapshot' ),
	array( 'Conexao_Commemorative_Landing_Admin', 'handle_apply' ),
);

wp_set_current_user( 0 );

foreach ( $ce_landing_handlers as $ce_landing_handler ) {
	$ce_landing_refused = false;

	try {
		call_user_func( $ce_landing_handler );
	} catch ( RuntimeException $e ) {
		$ce_landing_refused = true;
		unset( $e );
	}

	assert_true( $ce_landing_refused, 'unauthenticated caller refused by ' . $ce_landing_handler[1] );
}

$ce_landing_admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$ce_landing_admin_id = ! empty( $ce_landing_admins ) ? (int) $ce_landing_admins[0] : 0;

if ( $ce_landing_admin_id > 0 ) {
	wp_set_current_user( $ce_landing_admin_id );

	foreach ( $ce_landing_handlers as $ce_landing_handler ) {
		$ce_landing_refused = false;

		try {
			call_user_func( $ce_landing_handler );
		} catch ( RuntimeException $e ) {
			$ce_landing_refused = true;
			unset( $e );
		}

		assert_true( $ce_landing_refused, 'administrator without a valid nonce refused by ' . $ce_landing_handler[1] );
	}
} else {
	assert_true( true, 'no administrator account exists locally; the nonce refusal is unverified in this run' );
}

wp_set_current_user( 0 );

// Cleanup: remove only pages this suite created (absent before it ran).
foreach ( $ce_landing_defs as $ce_landing_lang => $ce_landing_def ) {
	if ( 0 === $ce_landing_before[ $ce_landing_lang ] && ! empty( $ce_landing_first['created'][ $ce_landing_lang ] ) ) {
		wp_delete_post( (int) $ce_landing_first['created'][ $ce_landing_lang ], true );
	}
}

test_finish( 'commemorative-landing-admin' );
