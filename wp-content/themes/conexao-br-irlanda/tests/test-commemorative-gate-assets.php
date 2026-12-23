<?php
/**
 * PERMANENT GATE (a) — no commemorative asset without a displayed event.
 *
 * Invariant (r10 §7.9, §9.5a): when no commemorative placement is displayed, no
 * commemorative CSS, JS, image or font handle may be enqueued. With no active
 * event the site returns to its pre-commemorative weight.
 *
 * ## The injected negative proof
 *
 * A gate that only ever observes "zero assets" cannot distinguish a correct
 * implementation from one that never enqueues anything at all. So the gate:
 *
 *   1. checks the REAL no-event plan and the REAL enqueue path (expect 0 assets);
 *   2. INJECTS a plan that DOES render a placement and checks that the SAME check
 *      now reports assets (expect > 0);
 *   3. fails if the injected condition was NOT detected — that is the mutation
 *      proof that the gate can actually see the forbidden condition.
 *
 * Read-only: it enqueues and then dequeues in-process; nothing is written.
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';
require_once CONEXAO_TESTS_ROOT . '/lib/permanent-gates.php';

conexao_gate_open(
	'commemorative_no_asset_without_event',
	'No commemorative CSS/JS handle is enqueued (or planned) when no commemorative placement is displayed.',
	array( 'theme-active', 'conexao-commemorative plugin active' )
);

/**
 * Count the commemorative asset handles described by one plan.
 *
 * @param array $plan Dispatch plan.
 * @return array{styles:string[],scripts:string[],shared:bool}
 */
function conexao_gate_assets_of( array $plan ) {
	$assets = conexao_commemorative_asset_plan( $plan );

	return array(
		'styles'  => array_keys( $assets['styles'] ),
		'scripts' => array_keys( $assets['scripts'] ),
		'shared'  => (bool) $assets['shared'],
	);
}

/**
 * Collect every registered commemorative asset handle, including shared assets.
 *
 * @return array{styles:string[],scripts:string[]}
 */
function conexao_gate_all_asset_handles() {
	$handles = array(
		'styles'  => array( 'conexao-commemorative' ),
		'scripts' => array( 'conexao-commemorative' ),
	);

	foreach ( conexao_commemorative_packages() as $package ) {
		foreach ( $package['placements'] as $placement ) {
			foreach ( array( 'styles', 'scripts' ) as $type ) {
				foreach ( $placement[ $type ] as $path ) {
					$handles[ $type ][] = conexao_commemorative_asset_handle( $path );
				}
			}
		}
	}

	foreach ( $handles as $type => $values ) {
		$handles[ $type ] = array_values( array_unique( $values ) );
	}

	return $handles;
}

/**
 * Return the commemorative handles currently enqueued.
 *
 * @param array{styles:string[],scripts:string[]} $handles Registered handles.
 * @return array{styles:string[],scripts:string[]}
 */
function conexao_gate_enqueued_handles( array $handles ) {
	$enqueued = array(
		'styles'  => array(),
		'scripts' => array(),
	);

	foreach ( $handles['styles'] as $handle ) {
		if ( wp_style_is( $handle, 'enqueued' ) ) {
			$enqueued['styles'][] = $handle;
		}
	}

	foreach ( $handles['scripts'] as $handle ) {
		if ( wp_script_is( $handle, 'enqueued' ) ) {
			$enqueued['scripts'][] = $handle;
		}
	}

	return $enqueued;
}

/**
 * Remove every commemorative handle from the current request.
 *
 * @param array{styles:string[],scripts:string[]} $handles Registered handles.
 * @return void
 */
function conexao_gate_dequeue_handles( array $handles ) {
	foreach ( $handles['styles'] as $handle ) {
		wp_dequeue_style( $handle );
	}

	foreach ( $handles['scripts'] as $handle ) {
		wp_dequeue_script( $handle );
	}
}

/**
 * Set the main query to the homepage.
 *
 * @return void
 */
function conexao_gate_simulate_homepage_route() {
	global $wp_query;

	$front_id = (int) get_option( 'page_on_front' );

	$wp_query->is_home     = 0 === $front_id;
	$wp_query->is_page     = $front_id > 0;
	$wp_query->is_singular = false;
	$wp_query->is_archive  = false;
	$wp_query->is_search   = false;
	$wp_query->is_404      = false;
	$wp_query->is_feed     = false;

	if ( $front_id > 0 ) {
		$wp_query->queried_object    = get_post( $front_id );
		$wp_query->queried_object_id = $front_id;
	} else {
		$wp_query->queried_object    = null;
		$wp_query->queried_object_id = 0;
	}

	conexao_commemorative_flush_plan();
}

/**
 * Set the main query to an unrelated 404 route.
 *
 * @return void
 */
function conexao_gate_simulate_unrelated_route() {
	global $wp_query;

	$wp_query->is_home     = false;
	$wp_query->is_page     = false;
	$wp_query->is_singular = false;
	$wp_query->is_archive  = false;
	$wp_query->is_search   = false;
	$wp_query->is_404      = true;
	$wp_query->is_feed     = false;
	$wp_query->queried_object    = null;
	$wp_query->queried_object_id = 0;

	conexao_commemorative_flush_plan();
}

/**
 * Put the main query on an internal page so route-dependent placements resolve.
 *
 * @return void
 */
function conexao_gate_simulate_internal_route() {
	global $wp_query;

	$wp_query->is_home     = false;
	$wp_query->is_page     = true;
	$wp_query->is_singular = true;
	$wp_query->is_archive  = false;
	$wp_query->is_search   = false;
	$wp_query->is_404      = false;
	$wp_query->is_feed     = false;

	conexao_commemorative_flush_plan();
}

conexao_gate_simulate_internal_route();

$all_handles   = conexao_gate_all_asset_handles();
$no_event_plan = conexao_commemorative_build_plan( new DateTimeImmutable( '2026-11-06 12:00:00', wp_timezone() ) );
$no_event      = conexao_gate_assets_of( $no_event_plan );

test_section( 'Real request: an internal page with no active event' );

assert_equals( null, $no_event_plan['event'], 'the deterministic no-event clock selects no active event' );
assert_equals( array(), $no_event_plan['placements'], 'the no-event request plans no commemorative placements' );

conexao_gate_violation(
	'asset:planned_without_event:styles',
	count( $no_event['styles'] ),
	'the no-event plan schedules no commemorative stylesheet',
	array( 'handles' => $no_event['styles'] )
);

conexao_gate_violation(
	'asset:planned_without_event:scripts',
	count( $no_event['scripts'] ),
	'the no-event plan schedules no commemorative script',
	array( 'handles' => $no_event['scripts'] )
);

conexao_gate_violation(
	'asset:planned_without_event:shared',
	$no_event['shared'] ? 1 : 0,
	'the no-event plan does not load the shared framework'
);

// The real enqueue path, with the real (no-event) request plan.
$GLOBALS['conexao_ce_plan'] = $no_event_plan;
conexao_commemorative_enqueue_assets();

$leaked_handles = conexao_gate_enqueued_handles( $all_handles );
$leaked         = array_merge(
	array_map(
		static function ( $handle ) {
			return 'style:' . $handle;
		},
		$leaked_handles['styles']
	),
	array_map(
		static function ( $handle ) {
			return 'script:' . $handle;
		},
		$leaked_handles['scripts']
	)
);

conexao_gate_dequeue_handles( $all_handles );

conexao_gate_violation(
	'asset:enqueued_without_event',
	count( $leaked ),
	'no commemorative handle is enqueued on a request with no active event',
	array( 'handles' => $leaked )
);

test_section( 'Active Halloween event: homepage and ambient assets load exactly' );

$halloween_clock = new DateTimeImmutable( '2026-10-20 12:00:00', wp_timezone() );

conexao_gate_simulate_internal_route();
$internal_plan = conexao_commemorative_build_plan( $halloween_clock );
$internal_assets = conexao_commemorative_asset_plan( $internal_plan );

assert_equals(
	'halloween',
	isset( $internal_plan['package']['slug'] ) ? $internal_plan['package']['slug'] : null,
	'the active Halloween package resolves on an internal route'
);
assert_true( isset( $internal_plan['placements']['site_wide_ambient'] ), 'the ambient placement is planned on an internal route' );
assert_true( ! isset( $internal_plan['placements']['homepage_hero'] ), 'the homepage hero is not planned on an internal route' );

$expected_halloween_styles  = array( 'conexao-ce-css-presentations-halloween' );
$expected_halloween_scripts = array( 'conexao-ce-js-presentations-halloween-halloween' );

assert_equals( $expected_halloween_styles, array_keys( $internal_assets['styles'] ), 'the internal route plans only the Halloween stylesheet' );
assert_equals( $expected_halloween_scripts, array_keys( $internal_assets['scripts'] ), 'the internal route plans only the Halloween script' );

$injected_detected = ! empty( $internal_plan['package'] )
	&& count( $internal_assets['styles'] ) > 0
	&& count( $internal_assets['scripts'] ) > 0
	&& ! empty( $internal_assets['shared'] );

conexao_gate_violation(
	'gate:injected_negative_not_detected',
	$injected_detected ? 0 : 1,
	'the gate detects the injected active Halloween placement and its assets',
	array( 'assets' => $internal_assets, 'package' => isset( $internal_plan['package']['slug'] ) ? $internal_plan['package']['slug'] : null )
);

$GLOBALS['conexao_ce_plan'] = $internal_plan;
conexao_commemorative_enqueue_assets();
$active_internal = conexao_gate_enqueued_handles( $all_handles );
$expected_internal = array(
	'styles'  => array_merge( array( 'conexao-commemorative' ), array_keys( $internal_assets['styles'] ) ),
	'scripts' => array_merge( array( 'conexao-commemorative' ), array_keys( $internal_assets['scripts'] ) ),
);

foreach ( array( 'styles', 'scripts' ) as $type ) {
	sort( $active_internal[ $type ] );
	sort( $expected_internal[ $type ] );
	assert_equals( $expected_internal[ $type ], $active_internal[ $type ], 'the internal route enqueues only its active package ' . $type );
}

conexao_gate_dequeue_handles( $all_handles );

conexao_gate_simulate_homepage_route();
$homepage_plan   = conexao_commemorative_build_plan( $halloween_clock );
$homepage_assets = conexao_commemorative_asset_plan( $homepage_plan );

assert_equals(
	'halloween',
	isset( $homepage_plan['package']['slug'] ) ? $homepage_plan['package']['slug'] : null,
	'the active Halloween package resolves on the homepage'
);
assert_true( isset( $homepage_plan['placements']['homepage_hero'] ), 'the homepage hero is planned' );
assert_true( isset( $homepage_plan['placements']['site_wide_ambient'] ), 'the ambient placement is planned on the homepage' );
assert_true( isset( $homepage_assets['placements']['homepage_hero'] ), 'the homepage hero contributes its required assets' );
assert_true( isset( $homepage_assets['placements']['site_wide_ambient'] ), 'the ambient placement contributes its required assets' );
assert_equals( $expected_halloween_styles, array_keys( $homepage_assets['styles'] ), 'the homepage plans only the Halloween stylesheet' );
assert_equals( $expected_halloween_scripts, array_keys( $homepage_assets['scripts'] ), 'the homepage plans only the Halloween script' );

$GLOBALS['conexao_ce_plan'] = $homepage_plan;
conexao_commemorative_enqueue_assets();
$active_homepage = conexao_gate_enqueued_handles( $all_handles );
$expected_homepage = array(
	'styles'  => array_merge( array( 'conexao-commemorative' ), array_keys( $homepage_assets['styles'] ) ),
	'scripts' => array_merge( array( 'conexao-commemorative' ), array_keys( $homepage_assets['scripts'] ) ),
);

foreach ( array( 'styles', 'scripts' ) as $type ) {
	sort( $active_homepage[ $type ] );
	sort( $expected_homepage[ $type ] );
	assert_equals( $expected_homepage[ $type ], $active_homepage[ $type ], 'the homepage enqueues only assets required by its active placements: ' . $type );
}

conexao_gate_dequeue_handles( $all_handles );

test_section( 'An unrelated route with an active event loads no commemorative assets' );

conexao_gate_simulate_unrelated_route();
$unrelated_plan   = conexao_commemorative_build_plan( $halloween_clock );
$unrelated_assets = conexao_commemorative_asset_plan( $unrelated_plan );

assert_equals( array(), $unrelated_plan['placements'], 'an unrelated route plans no event placements' );
assert_equals( array(), $unrelated_assets['styles'], 'an unrelated route plans no package styles' );
assert_equals( array(), $unrelated_assets['scripts'], 'an unrelated route plans no package scripts' );
assert_true( ! $unrelated_assets['shared'], 'an unrelated route does not plan shared assets' );

$GLOBALS['conexao_ce_plan'] = $unrelated_plan;
conexao_commemorative_enqueue_assets();
$active_unrelated = conexao_gate_enqueued_handles( $all_handles );
assert_equals( array(), $active_unrelated['styles'], 'an unrelated route enqueues no commemorative styles' );
assert_equals( array(), $active_unrelated['scripts'], 'an unrelated route enqueues no commemorative scripts' );

// Restore the request-time plan.
conexao_commemorative_flush_plan();

conexao_gate_close();
