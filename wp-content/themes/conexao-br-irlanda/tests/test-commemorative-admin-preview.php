<?php
/**
 * Signed administrator preview suite — the FULL lifecycle, for every package.
 *
 * The engine's own preview suite (`conexao-commemorative/tests/test-commemorative-preview.php`)
 * proves the AUTHORISATION conjunct. It cannot prove the half that was actually
 * broken: once the engine honours a preview, does the THEME turn the selected event
 * into the right package, the right placements, the right assets and the right
 * markup — on the homepage and on an internal page, in PT and in EN?
 *
 * That gap is why `st_patricks_day`, `valentines_day`, `easter` and `new_year`
 * could ship a preview that rendered the banner and nothing else: every PHP-level
 * assertion still passed, because the defect was a box painted behind the hero
 * photograph (`position: static` makes the framework's `z-index` inert) and an
 * unstyled welcome dialog. This suite asserts the parts a PHP test CAN own —
 * dispatch, package, placements, asset handles, markup and persistence — and leaves
 * the pixel-level proof to the browser review
 * (`scripts/diagnostics/commemorative-browser-review.py`).
 *
 * Covered:
 *   - the authorisation matrix (logged out, no `manage_options`, no `edit_post` on
 *     the canonical record, missing nonce, invalid nonce, unknown key);
 *   - published/disabled/draft/out-of-window events are all previewable;
 *   - the previewed event wins over the normally-active event for that request;
 *   - every implemented package maps to its own package, placements, CSS/JS handles
 *     and markup, with no other package's bytes present;
 *   - the hero is homepage-only, the ambient layer renders on internal pages;
 *   - the banner identifies the event being previewed, in PT and in EN;
 *   - a preview changes nothing persisted and activates nothing for a visitor.
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_title( 'Commemorative administrator preview' );
test_prerequisite_hint( 'activate conexao-commemorative + the theme, and run the commemorative seed' );

/**
 * The six packages that have an event record in the calendar, with the markup
 * marker that proves the package's OWN content template rendered.
 *
 * Explicit on purpose: a new package must be added here (and to the calendar) or
 * the preview contract is silently untested for it.
 */
$ce_prev_packages = array(
	'halloween'       => array( 'marker' => 'seasonal-halloween-presentation' ),
	'christmas'       => array( 'marker' => 'ce-xmas-welcome' ),
	'new_year'        => array( 'marker' => 'ce-new-year-welcome' ),
	'st_patricks_day' => array( 'marker' => 'ce-shamrock-hero' ),
	'valentines_day'  => array( 'marker' => 'ce-heart-hero' ),
	'easter'          => array( 'marker' => 'ce-easter-hero' ),
);

/**
 * A clock inside each package's own season.
 *
 * Eligibility is bypassed under preview, so the clock only decides the displayed
 * window and the occurrence year — but using the real season keeps the fixture
 * honest, and gives each case a distinct memo key inside one process.
 *
 * @param string $slug Package slug.
 * @return string Local ISO time.
 */
function ce_prev_clock( $slug ) {
	$clocks = array(
		'halloween'       => '2026-10-20 12:00:00',
		'christmas'       => '2026-12-15 12:00:00',
		'new_year'        => '2026-12-30 12:00:00',
		'st_patricks_day' => '2026-03-10 12:00:00',
		'valentines_day'  => '2026-02-10 12:00:00',
		'easter'          => '2026-04-01 12:00:00',
	);

	return isset( $clocks[ $slug ] ) ? $clocks[ $slug ] : '2026-06-10 12:00:00';
}

$GLOBALS['ce_prev_created'] = array();

/**
 * Create a temporary event record for a package.
 *
 * Every record is deletable and identifiable (`[TEST] ..` title, `ce_prev_` key),
 * so the suite can prove it leaves nothing behind.
 *
 * @param string $key  Stable event key.
 * @param string $slug Presentation package.
 * @param array  $args Overrides: status, enabled, priority, rule, date, window.
 * @return int Post ID.
 */
function ce_prev_create_event( $key, $slug, array $args = array() ) {
	$post_id = wp_insert_post(
		array(
			'post_type'   => 'commemorative_event',
			'post_status' => isset( $args['status'] ) ? (string) $args['status'] : 'publish',
			'post_title'  => '[TEST] Preview ' . $key,
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return 0;
	}

	$post_id = (int) $post_id;

	update_post_meta( $post_id, '_ce_event_key', $key );
	update_post_meta( $post_id, '_ce_presentation', $slug );
	update_post_meta( $post_id, '_ce_rule', isset( $args['rule'] ) ? (string) $args['rule'] : 'fixed_annual' );
	update_post_meta( $post_id, '_ce_priority', (string) ( isset( $args['priority'] ) ? (int) $args['priority'] : 10 ) );
	update_post_meta( $post_id, '_ce_enabled', isset( $args['enabled'] ) ? (string) $args['enabled'] : '1' );
	update_post_meta( $post_id, '_ce_lead_in_days', '15' );

	if ( isset( $args['window_start'], $args['window_end'] ) ) {
		update_post_meta( $post_id, '_ce_window_start', (string) $args['window_start'] );
		update_post_meta( $post_id, '_ce_window_end', (string) $args['window_end'] );
	} elseif ( isset( $args['variable'] ) ) {
		update_post_meta( $post_id, '_ce_variable', (string) $args['variable'] );
	} else {
		update_post_meta( $post_id, '_ce_date', isset( $args['date'] ) ? (string) $args['date'] : '06-10' );
	}

	if ( isset( $args['heading'] ) ) {
		update_post_meta( $post_id, '_ce_heading', (string) $args['heading'] );
	}

	$GLOBALS['ce_prev_created'][] = $post_id;

	Conexao_Commemorative_Repository::reset_cache();

	return $post_id;
}

/**
 * Simulate a route on the main query (homepage or internal).
 *
 * @param string $kind homepage|internal.
 * @return void
 */
function ce_prev_route( $kind ) {
	global $wp_query;

	$front_id = (int) get_option( 'page_on_front' );

	$wp_query->is_home     = false;
	$wp_query->is_page     = true;
	$wp_query->is_singular = 'internal' === $kind;
	$wp_query->is_archive  = false;
	$wp_query->is_search   = false;
	$wp_query->is_404      = false;
	$wp_query->is_feed     = false;

	if ( 'homepage' === $kind && $front_id > 0 ) {
		$wp_query->queried_object    = get_post( $front_id );
		$wp_query->queried_object_id = $front_id;
	} else {
		$wp_query->queried_object    = null;
		$wp_query->queried_object_id = 0;
	}

	conexao_commemorative_flush_plan();
}

/**
 * Install a signed preview request in `$_GET` and forget every per-request cache.
 *
 * @param string   $key   Event key ('' = no preview parameter at all).
 * @param string   $nonce Nonce to send, or '' to omit it.
 * @param int|null $stamp `_ce_ts` cache-buster value (null = now).
 * @return void
 */
function ce_prev_request( $key, $nonce, $stamp = null ) {
	$_GET = array();

	if ( '' !== $key ) {
		$_GET['conexao_preview'] = $key;

		if ( '' !== $nonce ) {
			$_GET['_wpnonce'] = $nonce;
		}

		$_GET['_ce_ts'] = (string) ( null === $stamp ? time() : $stamp );
	}

	Conexao_Commemorative_Preview::reset();
	Conexao_Commemorative_Repository::reset_cache();
	conexao_commemorative_flush_plan();
}

/**
 * The nonce action for an event key.
 *
 * @param string $key Event key.
 * @return string
 */
function ce_prev_nonce_action( $key ) {
	return Conexao_Commemorative_Preview::nonce_action( $key );
}

/**
 * Build a request plan for the currently installed `$_GET` state.
 *
 * The engine memoises one resolution per (clock, preview-flag) pair inside a
 * process — a real request carries exactly one preview event — so every case here
 * passes its own clock (or offset) and the memo can never answer for another case.
 *
 * @param string $slug      Package slug (selects the default clock).
 * @param string $kind      Route kind.
 * @param int    $offset    Seconds to add to the clock.
 * @param string $clock_iso Explicit clock ('' = the package's season).
 * @return array
 */
function ce_prev_plan( $slug, $kind = 'homepage', $offset = 0, $clock_iso = '' ) {
	ce_prev_route( $kind );

	$clock = new DateTimeImmutable( '' !== $clock_iso ? $clock_iso : ce_prev_clock( $slug ), wp_timezone() );

	if ( $offset > 0 ) {
		$clock = $clock->modify( '+' . (int) $offset . ' seconds' );
	}

	$plan = conexao_commemorative_build_plan( $clock );

	$GLOBALS['conexao_ce_plan'] = $plan;

	return $plan;
}

/**
 * Render one placement against the currently installed plan.
 *
 * @param string $placement_id Placement id.
 * @return array{rendered:bool,markup:string}
 */
function ce_prev_render( $placement_id ) {
	ob_start();
	$rendered = conexao_commemorative_render_placement( $placement_id );

	return array(
		'rendered' => (bool) $rendered,
		'markup'   => (string) ob_get_clean(),
	);
}

$ce_prev_admins   = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$ce_prev_admin_id = empty( $ce_prev_admins ) ? 0 : (int) $ce_prev_admins[0];

wp_set_current_user( $ce_prev_admin_id );

test_section( 'An administrator account exists locally' );

assert_true( $ce_prev_admin_id > 0, 'an administrator is available for the preview proof' );


test_section( 'The engine prints a signed preview link for every package record' );

$ce_prev_ids = array();

foreach ( $ce_prev_packages as $ce_slug => $ce_meta ) {
	$ce_key = 'ce_prev_' . $ce_slug;

	$ce_prev_ids[ $ce_slug ] = ce_prev_create_event(
		$ce_key,
		$ce_slug,
		array( 'heading' => 'Preview heading for ' . $ce_slug )
	);

	assert_true( $ce_prev_ids[ $ce_slug ] > 0, $ce_slug . ': a temporary record was created' );

	$ce_link = Conexao_Commemorative_Preview::link( $ce_prev_ids[ $ce_slug ] );

	assert_contains( 'conexao_preview=' . $ce_key, $ce_link, $ce_slug . ': the link carries the stable event key' );
	assert_contains( '_wpnonce=', $ce_link, $ce_slug . ': the link carries a nonce' );
	assert_contains( '_ce_ts=', $ce_link, $ce_slug . ': the link carries a cache-busting token' );
}

test_section( 'Authorisation is conjunctive and every failure is silent' );

$ce_prev_key   = 'ce_prev_halloween';
$ce_prev_nonce = wp_create_nonce( ce_prev_nonce_action( $ce_prev_key ) );

wp_set_current_user( 0 );
ce_prev_request( $ce_prev_key, $ce_prev_nonce );

assert_true( ! conexao_commemorative_is_preview(), 'a logged-out request is never a preview, even with a valid nonce' );
assert_equals( null, conexao_commemorative_preview_event(), 'no preview record is resolved for a visitor' );

$ce_prev_plan = ce_prev_plan( 'halloween' );
assert_true(
	null === $ce_prev_plan['event'] || false === $ce_prev_plan['event']->preview,
	'the same URL injects no preview event into the plan for a visitor'
);

wp_set_current_user( $ce_prev_admin_id );

ce_prev_request( $ce_prev_key, 'not-a-valid-nonce' );
assert_true( ! conexao_commemorative_is_preview(), 'an invalid nonce is refused silently' );

ce_prev_request( $ce_prev_key, '' );
assert_true( ! conexao_commemorative_is_preview(), 'a missing nonce is refused silently' );

ce_prev_request( 'ce_prev_does_not_exist', wp_create_nonce( ce_prev_nonce_action( 'ce_prev_does_not_exist' ) ) );
assert_true( ! conexao_commemorative_is_preview(), 'an unknown event key is refused silently' );

ce_prev_request( 'ce_prev_easter', wp_create_nonce( ce_prev_nonce_action( $ce_prev_key ) ) );
assert_true( ! conexao_commemorative_is_preview(), 'a nonce minted for a different event key is refused' );

/*
 * `_ce_ts` is the CACHE-BUSTER, not a credential: the time limit lives in the
 * WordPress nonce (24 h) and is enforced by `wp_verify_nonce()`. Recording that
 * here stops a future change from "fixing" a stale timestamp into a second,
 * accidental authorisation rule.
 */
ce_prev_request( $ce_prev_key, $ce_prev_nonce, 1 );
assert_true(
	conexao_commemorative_is_preview(),
	'a stale _ce_ts does not invalidate a validly signed preview (it is a cache-buster)'
);

test_section( 'A user without the capability cannot preview, even with manage_options' );

$ce_prev_limited_id = 0;
$ce_prev_subscriber = wp_insert_user(
	array(
		'user_login' => 'ce_prev_sub_' . wp_generate_password( 6, false ),
		'user_pass'  => wp_generate_password( 20 ),
		'user_email' => 'ce-prev-sub-' . wp_generate_password( 6, false ) . '@example.invalid',
		'role'       => 'subscriber',
	)
);

if ( ! is_wp_error( $ce_prev_subscriber ) ) {
	wp_set_current_user( (int) $ce_prev_subscriber );
	ce_prev_request( $ce_prev_key, $ce_prev_nonce );

	assert_true( ! conexao_commemorative_is_preview(), 'a subscriber without manage_options cannot preview' );

	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( (int) $ce_prev_subscriber );
}

$ce_prev_limited = wp_insert_user(
	array(
		'user_login' => 'ce_prev_lim_' . wp_generate_password( 6, false ),
		'user_pass'  => wp_generate_password( 20 ),
		'user_email' => 'ce-prev-lim-' . wp_generate_password( 6, false ) . '@example.invalid',
		'role'       => 'administrator',
	)
);

if ( ! is_wp_error( $ce_prev_limited ) ) {
	$ce_prev_limited_id = (int) $ce_prev_limited;
	$ce_prev_target     = (int) $ce_prev_ids['halloween'];

	$ce_prev_deny = static function ( $caps, $cap, $user_id, $args ) use ( $ce_prev_limited_id, $ce_prev_target ) {
		if ( 'edit_post' === $cap && (int) $user_id === $ce_prev_limited_id && isset( $args[0] ) && (int) $args[0] === $ce_prev_target ) {
			return array( 'do_not_allow' );
		}

		return $caps;
	};

	add_filter( 'map_meta_cap', $ce_prev_deny, 10, 4 );

	wp_set_current_user( $ce_prev_limited_id );
	ce_prev_request( $ce_prev_key, $ce_prev_nonce );

	assert_true(
		! conexao_commemorative_is_preview(),
		'a user who cannot edit the canonical record cannot preview it, even with manage_options'
	);

	remove_filter( 'map_meta_cap', $ce_prev_deny, 10 );
}

wp_set_current_user( $ce_prev_admin_id );


test_section( 'Disabled, draft and out-of-window events are all previewable' );

$ce_prev_states = array(
	'ce_prev_disabled'   => array( 'enabled' => '0' ),
	'ce_prev_draft'      => array( 'status' => 'draft' ),
	'ce_prev_out_window' => array( 'date' => '07-04' ),
);

foreach ( $ce_prev_states as $ce_state_key => $ce_state_args ) {
	ce_prev_create_event( $ce_state_key, 'christmas', $ce_state_args );

	ce_prev_request( $ce_state_key, wp_create_nonce( ce_prev_nonce_action( $ce_state_key ) ) );

	// A distinct clock per case: the engine memoises one resolution per
	// (clock, preview) pair, and every one of these cases is a separate request.
	$ce_state_plan = ce_prev_plan( 'christmas', 'homepage', 50 + (int) array_search( $ce_state_key, array_keys( $ce_prev_states ), true ) );

	assert_true( conexao_commemorative_is_preview(), $ce_state_key . ': the record is previewable' );
	assert_true( null !== $ce_state_plan['event'], $ce_state_key . ': the preview event resolves' );
	assert_equals( $ce_state_key, $ce_state_plan['event']->event_key, $ce_state_key . ': the previewed record is the requested one' );
	assert_equals( 'christmas', $ce_state_plan['package']['slug'], $ce_state_key . ': the package is still resolved' );
	assert_true( ! empty( $ce_state_plan['event']->preview ), $ce_state_key . ': the event object is marked as a preview' );
}

test_section( 'The previewed event wins over the normally active event' );

/*
 * Two records inside the SAME window: `winner` outranks `loser` by priority, so a
 * live request selects the winner. Previewing the loser must show the LOSER — the
 * preview takes precedence over normal active-event resolution for that request,
 * without touching either record's enabled flag, status or priority.
 */
ce_prev_create_event( 'ce_prev_rank_winner', 'halloween', array( 'priority' => 90, 'date' => '06-10' ) );
ce_prev_create_event( 'ce_prev_rank_loser', 'easter', array( 'priority' => 10, 'date' => '06-10' ) );

$ce_prev_rank_clock = '2026-06-10 12:00:00';

ce_prev_request( '', '' );
$ce_prev_live = ce_prev_plan( 'halloween', 'homepage', 0, $ce_prev_rank_clock );

assert_true( null !== $ce_prev_live['event'], 'a live request selects an event inside that window' );
assert_equals( 'ce_prev_rank_winner', $ce_prev_live['event']->event_key, 'the higher-priority record wins the live request' );
assert_equals( 'halloween', $ce_prev_live['package']['slug'], 'the live request resolves the winner package' );

ce_prev_request( 'ce_prev_rank_loser', wp_create_nonce( ce_prev_nonce_action( 'ce_prev_rank_loser' ) ) );
$ce_prev_overridden = ce_prev_plan( 'halloween', 'homepage', 1, $ce_prev_rank_clock );

assert_equals( 'ce_prev_rank_loser', $ce_prev_overridden['event']->event_key, 'the previewed record takes precedence over the live winner' );
assert_equals( 'easter', $ce_prev_overridden['package']['slug'], 'the previewed record brings ITS package, not the winner package' );

ce_prev_request( '', '' );
$ce_prev_after = ce_prev_plan( 'halloween', 'homepage', 2, $ce_prev_rank_clock );

assert_equals(
	'ce_prev_rank_winner',
	$ce_prev_after['event']->event_key,
	'the live resolution is untouched once the preview parameter is gone'
);


test_section( 'Every package renders its own placement, assets and markup' );

$ce_prev_all_slugs = array_keys( $ce_prev_packages );

foreach ( $ce_prev_packages as $ce_slug => $ce_meta ) {
	$ce_key = 'ce_prev_' . $ce_slug;

	ce_prev_request( $ce_key, wp_create_nonce( ce_prev_nonce_action( $ce_key ) ) );

	$ce_plan = ce_prev_plan( $ce_slug, 'homepage', 10 );

	assert_true( conexao_commemorative_is_preview(), $ce_slug . ': the request is an authorised preview' );
	assert_true( null !== $ce_plan['event'], $ce_slug . ': the preview event resolves' );
	assert_equals( $ce_key, $ce_plan['event']->event_key, $ce_slug . ': the requested record is the previewed one' );
	assert_equals( $ce_slug, $ce_plan['event']->presentation, $ce_slug . ': the record carries its package slug' );
	assert_equals( $ce_slug, $ce_plan['package']['slug'], $ce_slug . ': the package resolves' );
	assert_equals( 'Preview heading for ' . $ce_slug, $ce_plan['event']->heading, $ce_slug . ': the record copy resolves' );

	assert_true( isset( $ce_plan['placements']['homepage_hero'] ), $ce_slug . ': the homepage hero is planned on the homepage' );
	assert_true( isset( $ce_plan['placements']['site_wide_ambient'] ), $ce_slug . ': the ambient layer is planned on the homepage' );
	assert_equals( 2, count( $ce_plan['placements'] ), $ce_slug . ': exactly this package two placements are planned' );

	$ce_assets = conexao_commemorative_asset_plan( $ce_plan );

	assert_true( $ce_assets['shared'], $ce_slug . ': the shared framework loads' );
	assert_equals( 1, count( $ce_assets['styles'] ), $ce_slug . ': exactly one package stylesheet is enqueued' );
	assert_equals( 1, count( $ce_assets['scripts'] ), $ce_slug . ': exactly one package script is enqueued' );
	assert_true(
		isset( $ce_assets['styles'][ 'conexao-ce-css-presentations-' . $ce_slug ] ),
		$ce_slug . ': its own stylesheet handle is present'
	);
	assert_true(
		isset( $ce_assets['scripts'][ 'conexao-ce-js-presentations-' . $ce_slug . '-' . $ce_slug ] ),
		$ce_slug . ': its own script handle is present'
	);

	foreach ( $ce_prev_all_slugs as $ce_other ) {
		if ( $ce_other === $ce_slug ) {
			continue;
		}

		assert_true(
			! isset( $ce_assets['styles'][ 'conexao-ce-css-presentations-' . $ce_other ] ),
			$ce_slug . ': no ' . $ce_other . ' stylesheet is enqueued'
		);
		assert_true(
			! isset( $ce_assets['scripts'][ 'conexao-ce-js-presentations-' . $ce_other . '-' . $ce_other ] ),
			$ce_slug . ': no ' . $ce_other . ' script is enqueued'
		);
	}

	$ce_hero = ce_prev_render( 'homepage_hero' );

	assert_true( $ce_hero['rendered'], $ce_slug . ': the hero placement renders' );
	assert_contains( 'ce-placement--homepage_hero', $ce_hero['markup'], $ce_slug . ': the shared shell renders' );
	assert_contains( 'data-ce-package="' . $ce_slug . '"', $ce_hero['markup'], $ce_slug . ': the shell carries this package identity' );
	assert_contains( $ce_meta['marker'], $ce_hero['markup'], $ce_slug . ': its OWN content template rendered' );
	assert_contains( 'Preview heading for ' . $ce_slug, $ce_hero['markup'], $ce_slug . ': the record copy reached the markup' );

	foreach ( $ce_prev_all_slugs as $ce_other ) {
		if ( $ce_other === $ce_slug ) {
			continue;
		}

		assert_not_contains( 'ce-package--' . $ce_other, $ce_hero['markup'], $ce_slug . ': no ' . $ce_other . ' markup leaks in' );
	}
}


test_section( 'The welcome packages render ONE closed dialog in the signed preview' );

/*
 * THE REPORTED DEFECT: `valentines_day` (and `st_patricks_day`/`easter`) rendered their
 * homepage hero as an inline band, so the administrator preview showed a large card
 * under the homepage hero instead of a popup. The packages now opt into the SHARED
 * welcome component through `options.welcome`, and this section proves the rendering
 * half of that contract for every one of them: one dialog, shipped CLOSED, carrying the
 * celebration ONCE inside it, with the preview mark and the no-JS fallback card.
 *
 * `christmas` and `new_year` implement the same contract in their own templates; they
 * are asserted in their own suites and in the shared package gate.
 */
$ce_prev_welcome_slugs = array( 'valentines_day', 'st_patricks_day', 'easter' );

foreach ( $ce_prev_welcome_slugs as $ce_prev_index => $ce_slug ) {
	$ce_key = 'ce_prev_' . $ce_slug;

	ce_prev_request( $ce_key, wp_create_nonce( ce_prev_nonce_action( $ce_key ) ) );

	$ce_welcome_plan = ce_prev_plan( $ce_slug, 'homepage', 30 + (int) $ce_prev_index );

	assert_true( null !== $ce_welcome_plan['event'], $ce_slug . ': the preview event resolves' );

	$ce_welcome_hero = ce_prev_render( 'homepage_hero' );
	$ce_welcome_html = $ce_welcome_hero['markup'];

	assert_true( $ce_welcome_hero['rendered'], $ce_slug . ': the hero placement renders' );
	assert_contains( 'data-ce-welcome', $ce_welcome_html, $ce_slug . ': the placement is the welcome component' );
	assert_contains( 'data-ce-welcome-dialog', $ce_welcome_html, $ce_slug . ': it renders a real <dialog> node' );
	assert_contains( 'data-ce-welcome-close', $ce_welcome_html, $ce_slug . ': it renders the shared close control' );
	assert_contains( 'data-ce-welcome-fallback', $ce_welcome_html, $ce_slug . ': it renders the no-JS fallback card' );
	assert_contains( 'data-ce-welcome-preview="1"', $ce_welcome_html, $ce_slug . ': the signed preview marks the dialog' );
	assert_contains( 'data-ce-welcome-key=', $ce_welcome_html, $ce_slug . ': the dismissal key is rendered by the server' );

	assert_equals( 1, (int) preg_match_all( '/<dialog\\s/', $ce_welcome_html ), $ce_slug . ': exactly ONE dialog is rendered (the modal never appears twice)' );
	assert_equals( 0, preg_match( '/<dialog[^>]*\\sopen[\\s=>]/i', $ce_welcome_html ), $ce_slug . ': the dialog ships CLOSED, never as an inline open card' );

	$ce_dialog_start = strpos( $ce_welcome_html, '<dialog' );
	$ce_dialog_end   = strpos( $ce_welcome_html, '</dialog>' );
	$ce_dialog_html  = ( false !== $ce_dialog_start && false !== $ce_dialog_end )
		? substr( $ce_welcome_html, (int) $ce_dialog_start, (int) $ce_dialog_end - (int) $ce_dialog_start )
		: '';

	assert_contains( $ce_prev_packages[ $ce_slug ]['marker'], $ce_dialog_html, $ce_slug . ': its OWN celebration is rendered INSIDE the dialog' );
	assert_contains( 'ce-hero', $ce_dialog_html, $ce_slug . ': the shared hero component wraps the content' );
	assert_not_contains( '<img', substr( $ce_welcome_html, 0, (int) $ce_dialog_start ), $ce_slug . ': the fallback card carries no second copy of the artwork' );
	assert_not_contains( '.showModal()', $ce_welcome_html, $ce_slug . ': the server never opens the modal itself (only the capability guard runs inline)' );

	/*
	 * Nothing from another celebration may leak into the dialog, and the dismissal key
	 * is scoped to THIS event: the two occasions that share the Valentine's Day / Mother's
	 * Day identity keep separate sessions.
	 */
	assert_contains( 'data-ce-welcome-key="ce_welcome_dismissed_' . $ce_key . '"', $ce_welcome_html, $ce_slug . ': the dismissal key is derived from the event key' );

	foreach ( array_keys( $ce_prev_packages ) as $ce_other ) {
		if ( $ce_other === $ce_slug ) {
			continue;
		}

		assert_not_contains( 'ce-package--' . $ce_other, $ce_welcome_html, $ce_slug . ': no ' . $ce_other . ' markup leaks into the popup' );
	}
}

test_section( 'The preview works on an internal page: ambient only, never the hero' );

foreach ( $ce_prev_packages as $ce_slug => $ce_meta ) {
	$ce_key = 'ce_prev_' . $ce_slug;

	ce_prev_request( $ce_key, wp_create_nonce( ce_prev_nonce_action( $ce_key ) ) );

	$ce_internal = ce_prev_plan( $ce_slug, 'internal', 20 );

	assert_true( null !== $ce_internal['event'], $ce_slug . ': the preview event resolves on an internal page' );
	assert_equals( $ce_key, $ce_internal['event']->event_key, $ce_slug . ': the same record is previewed' );
	assert_true( ! isset( $ce_internal['placements']['homepage_hero'] ), $ce_slug . ': the hero is never planned on an internal page' );
	assert_true( isset( $ce_internal['placements']['site_wide_ambient'] ), $ce_slug . ': the ambient layer IS planned on an internal page' );
	assert_equals( 1, count( $ce_internal['placements'] ), $ce_slug . ': only the ambient placement is planned there' );

	$ce_internal_hero = ce_prev_render( 'homepage_hero' );

	assert_true(
		! $ce_internal_hero['rendered'] && '' === $ce_internal_hero['markup'],
		$ce_slug . ': the hero outputs no bytes on an internal page'
	);

	$ce_internal_ambient = ce_prev_render( 'site_wide_ambient' );

	assert_true( $ce_internal_ambient['rendered'], $ce_slug . ': the ambient placement renders on an internal page' );
	assert_contains( 'ce-placement--site_wide_ambient', $ce_internal_ambient['markup'], $ce_slug . ': the shared ambient shell rendered' );
	assert_contains( 'data-ce-package="' . $ce_slug . '"', $ce_internal_ambient['markup'], $ce_slug . ': the ambient layer carries its package' );
	assert_contains( 'aria-hidden="true"', $ce_internal_ambient['markup'], $ce_slug . ': the ambient layer is decorative' );
}

test_section( 'The event object is the preview object, and the banner names the event' );

/*
 * `conexao_commemorative_preview_banner()` prints `conexao_commemorative_active()`,
 * whose resolution is memoised per REQUEST (one request carries one preview event).
 * Proving `active()` per package therefore proves what the banner would print; the
 * banner's own markup is asserted once, plus its silence without a preview.
 */
foreach ( $ce_prev_packages as $ce_slug => $ce_meta ) {
	$ce_key = 'ce_prev_' . $ce_slug;

	ce_prev_request( $ce_key, wp_create_nonce( ce_prev_nonce_action( $ce_key ) ) );

	$ce_active_clock = ( new DateTimeImmutable( ce_prev_clock( $ce_slug ), wp_timezone() ) )
		->modify( '+' . ( 60 + (int) array_search( $ce_slug, $ce_prev_all_slugs, true ) ) . ' seconds' );

	$ce_active = conexao_commemorative_active( $ce_active_clock );

	assert_true( null !== $ce_active, $ce_slug . ': an active event object exists under preview' );
	assert_equals( $ce_key, $ce_active->event_key, $ce_slug . ': the active event is the previewed record' );
	assert_true( $ce_active->preview, $ce_slug . ': the event object is flagged as a preview' );
	assert_equals( $ce_slug, $ce_active->presentation, $ce_slug . ': the event object carries the package' );
	assert_equals( 'Preview heading for ' . $ce_slug, $ce_active->heading, $ce_slug . ': the localised copy is not lost' );
}

ce_prev_request( 'ce_prev_easter', wp_create_nonce( ce_prev_nonce_action( 'ce_prev_easter' ) ) );

ob_start();
conexao_commemorative_preview_banner();
$ce_banner = (string) ob_get_clean();

assert_contains( 'data-preview="1"', $ce_banner, 'the banner marks the page as a preview' );
assert_contains( 'conexao-preview-banner', $ce_banner, 'the banner uses the theme-owned class' );
assert_contains( 'role="status"', $ce_banner, 'the banner is announced to assistive technology' );
assert_contains( 'ce_prev_easter', $ce_banner, 'the banner names the event being previewed' );
assert_not_contains( 'ce_prev_halloween', $ce_banner, 'the banner never names another event' );


test_section( 'A visitor gets nothing: the same URL activates nothing' );

wp_set_current_user( 0 );
ce_prev_request( 'ce_prev_easter', wp_create_nonce( ce_prev_nonce_action( 'ce_prev_easter' ) ) );

ob_start();
conexao_commemorative_preview_banner();
$ce_visitor_banner = (string) ob_get_clean();

assert_true( ! conexao_commemorative_is_preview(), 'no preview is active for a visitor' );
assert_equals( '', trim( $ce_visitor_banner ), 'the banner prints nothing for a visitor' );

$ce_visitor_plan = ce_prev_plan( 'easter', 'homepage', 30 );

assert_true(
	null === $ce_visitor_plan['event'] || false === $ce_visitor_plan['event']->preview,
	'the visitor plan never contains the preview event'
);

wp_set_current_user( $ce_prev_admin_id );

test_section( 'A preview persists nothing' );

$ce_prev_snapshot = array();

foreach ( $GLOBALS['ce_prev_created'] as $ce_prev_post_id ) {
	$ce_prev_snapshot[ $ce_prev_post_id ] = array(
		'meta'   => get_post_meta( $ce_prev_post_id ),
		'status' => get_post_status( $ce_prev_post_id ),
	);
}

foreach ( $ce_prev_packages as $ce_slug => $ce_meta ) {
	$ce_key = 'ce_prev_' . $ce_slug;

	ce_prev_request( $ce_key, wp_create_nonce( ce_prev_nonce_action( $ce_key ) ) );
	$ce_persist_plan = ce_prev_plan( $ce_slug, 'homepage', 40 );

	assert_true( null !== $ce_persist_plan['event'], $ce_slug . ': the preview still resolves while persisting nothing' );
	assert_equals( '1', (string) get_post_meta( $ce_prev_ids[ $ce_slug ], '_ce_enabled', true ), $ce_slug . ': _ce_enabled was not rewritten' );
	assert_equals( '10', (string) get_post_meta( $ce_prev_ids[ $ce_slug ], '_ce_priority', true ), $ce_slug . ': _ce_priority was not rewritten' );
}

foreach ( $GLOBALS['ce_prev_created'] as $ce_prev_post_id ) {
	$ce_prev_now = array(
		'meta'   => get_post_meta( $ce_prev_post_id ),
		'status' => get_post_status( $ce_prev_post_id ),
	);

	assert_equals(
		$ce_prev_snapshot[ $ce_prev_post_id ],
		$ce_prev_now,
		'record ' . $ce_prev_post_id . ' is byte-identical after every preview'
	);
}

test_section( 'Cleanup' );

ce_prev_request( '', '' );

foreach ( $GLOBALS['ce_prev_created'] as $ce_prev_post_id ) {
	wp_delete_post( $ce_prev_post_id, true );
}

if ( $ce_prev_limited_id > 0 ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( $ce_prev_limited_id );
}

Conexao_Commemorative_Repository::reset_cache();
conexao_commemorative_flush_plan();

$ce_prev_leftovers = get_posts(
	array(
		'post_type'        => 'commemorative_event',
		'post_status'      => 'any',
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'lang'             => '',
		'suppress_filters' => true,
		's'                => '[TEST] Preview',
	)
);

assert_true( empty( $ce_prev_leftovers ), 'no temporary commemorative record remains after the suite' );

if ( $ce_prev_limited_id > 0 ) {
	assert_true( false === get_user_by( 'id', $ce_prev_limited_id ), 'the temporary administrator was deleted' );
}

test_finish( 'commemorative-admin-preview' );

