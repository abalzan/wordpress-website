<?php
/**
 * Commemorative experience-package registry suite (r10 §7.4–§7.7, §7.12).
 *
 * Proves the package CONTRACT rather than any single package:
 *   - every package is validated before use, and validation fails closed;
 *   - an implemented package carries the seven §7.12 brief fields;
 *   - the four public design tokens exist, are valid colours, and agree with the
 *     package stylesheet (no drift between registry and CSS);
 *   - two packages are distinguishable at a glance (motif + palette);
 *   - the energy table matches r10 exactly, and a package may narrow it;
 *   - hard bounds (one simultaneous decoration, no inverted range) always hold.
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_title( 'Commemorative experience packages' );

test_section( 'Every registered package validates' );

$packages = conexao_commemorative_packages();

assert_equals(
	count( conexao_commemorative_package_definitions() ),
	count( $packages ),
	'every registered definition validates into the registry'
);

assert_equals( 7, count( $packages ), 'seven packages are registered' );

/**
 * The packages that ship a full placement map, four tokens, art and assets.
 *
 * This list is the contract, and it is deliberately explicit: registering an
 * identity has never been a claim that it is implemented, so a new package must be
 * added here or the count and status assertions below fail.
 */
$implemented_packages = array(
	'halloween',
	'christmas',
	'new_year',
	'st_patricks_day',
	'valentines_day',
	'easter',
	'mothers_day',
);

assert_equals(
	count( $packages ),
	count( $implemented_packages ),
	'every registered package is implemented (no registered identity is left rendering nothing)'
);

foreach ( $packages as $slug => $package ) {
	assert_equals( $slug, $package['slug'], $slug . ': the slug round-trips' );
	assert_true( '' !== $package['label'], $slug . ': a human label exists' );
	assert_true( in_array( $package['status'], array( 'implemented', 'planned' ), true ), $slug . ': the status is implemented or planned' );
	assert_true( in_array( $package['energy'], array( 'calm', 'moderate', 'playful' ), true ), $slug . ': the energy is one of the three levels' );
	assert_true( '' !== $package['motif'], $slug . ': a signature motif is declared' );
}

test_section( 'Implemented packages carry the full §7.12 brief' );

foreach ( $implemented_packages as $slug ) {
	$package = $packages[ $slug ];

	assert_equals( 'implemented', $package['status'], $slug . ': the package declares itself implemented' );
	assert_equals( 4, count( $package['tokens'] ), $slug . ': the four public tokens are present' );

	foreach ( array( 'primary', 'secondary', 'accent', 'surface' ) as $token ) {
		assert_true( isset( $package['tokens'][ $token ] ), $slug . ': token ' . $token . ' is declared' );
		assert_true( 1 === preg_match( '/^#[0-9a-f]{6}$/i', (string) $package['tokens'][ $token ] ), $slug . ': token ' . $token . ' is a hex colour' );
	}

	assert_true( isset( $package['motion']['duration_ms'] ), $slug . ': the motion language states a duration' );
	assert_true( '' !== (string) $package['motion']['easing'], $slug . ': the motion language states an easing' );
	assert_true( '' !== (string) $package['motion']['entry'], $slug . ': the motion language states an entry' );
	assert_true( '' !== (string) $package['motion']['exit'], $slug . ': the motion language states an exit' );

	assert_true( '' !== (string) $package['voice']['tone'], $slug . ': the copy voice states a tone' );
	assert_true( isset( $package['voice']['example_pt']['headline'], $package['voice']['example_en']['headline'] ), $slug . ': PT and EN headline examples exist' );
	assert_true( isset( $package['voice']['example_pt']['cta'], $package['voice']['example_en']['cta'] ), $slug . ': PT and EN CTA examples exist' );

	assert_true( count( $package['do_not'] ) >= 3, $slug . ': the do-not list has at least three entries' );
	assert_true( count( $package['placements'] ) >= 2, $slug . ': the package declares at least two placements' );
}

test_section( 'Registry tokens agree with the package stylesheet' );

foreach ( $implemented_packages as $slug ) {
	$package = $packages[ $slug ];
	$css     = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/presentations/' . $slug . '.css' );

	assert_true( '' !== $css, $slug . ': the package stylesheet exists' );

	foreach ( $package['tokens'] as $token => $value ) {
		assert_contains(
			'--ce-' . $token . ': ' . $value . ';',
			$css,
			$slug . ': the stylesheet mirrors --ce-' . $token . ' from the registry'
		);
	}
}

test_section( 'Every package is distinguishable at a glance' );

// The original pair-wise comparison, kept for the historical regression it encodes.
assert_true( $packages['halloween']['motif'] !== $packages['christmas']['motif'], 'the signature motifs differ' );
assert_true( $packages['halloween']['tokens']['primary'] !== $packages['christmas']['tokens']['primary'], 'the primary colours differ' );
assert_true( $packages['halloween']['tokens']['secondary'] !== $packages['christmas']['tokens']['secondary'], 'the secondary colours differ' );
assert_true( $packages['halloween']['tokens']['accent'] !== $packages['christmas']['tokens']['accent'], 'the accent colours differ' );
assert_true( $packages['halloween']['energy'] !== $packages['christmas']['energy'], 'the energy levels differ' );
assert_true( $packages['halloween']['motion'] !== $packages['christmas']['motion'], 'the motion languages differ' );

/*
 * The general invariant the brief states: "Christmas should not look like Halloween",
 * "St Patrick's Day should not look like New Year", "Brazilian Valentine's Day should
 * not simply be a translated version of international Valentine's Day". Colour and
 * motif are the two things a visitor perceives first, so both must be unique across
 * the WHOLE set — not merely between one hand-picked pair.
 *
 * `new_year` shipped with four tokens byte-identical to `christmas` until this
 * assertion existed; that is the defect it prevents from returning.
 */
$motifs   = array();
$primaries = array();
$surfaces = array();

foreach ( $implemented_packages as $slug ) {
	$motif   = (string) $packages[ $slug ]['motif'];
	$primary = (string) $packages[ $slug ]['tokens']['primary'];
	$surface = (string) $packages[ $slug ]['tokens']['surface'];

	assert_true( ! isset( $motifs[ $motif ] ), $slug . ': the motif "' . $motif . '" is not shared with ' . ( $motifs[ $motif ] ?? 'another package' ) );
	assert_true( ! isset( $primaries[ $primary ] ), $slug . ': the primary colour ' . $primary . ' is unique (also used by ' . ( $primaries[ $primary ] ?? 'no one' ) . ')' );
	assert_true( ! isset( $surfaces[ $surface ] ), $slug . ': the surface colour ' . $surface . ' is unique (also used by ' . ( $surfaces[ $surface ] ?? 'no one' ) . ')' );

	$motifs[ $motif ]     = $slug;
	$primaries[ $primary ] = $slug;
	$surfaces[ $surface ]  = $slug;
}

test_section( 'The energy table matches r10 §7.7 exactly' );

$table = conexao_commemorative_energy_table();

assert_equals( 60000, $table['calm']['interval_min_ms'], 'calm starts at 60 s' );
assert_equals( 120000, $table['calm']['interval_max_ms'], 'calm ends at 120 s' );
assert_equals( 2000, $table['calm']['duration_min_ms'], 'calm lasts 2 s' );
assert_equals( 4000, $table['calm']['duration_max_ms'], 'calm lasts at most 4 s' );
assert_equals( 3, $table['calm']['session_cap'], 'calm caps at 3 decorations' );

assert_equals( 45000, $table['moderate']['interval_min_ms'], 'moderate starts at 45 s' );
assert_equals( 90000, $table['moderate']['interval_max_ms'], 'moderate ends at 90 s' );
assert_equals( 3000, $table['moderate']['duration_min_ms'], 'moderate lasts 3 s' );
assert_equals( 6000, $table['moderate']['duration_max_ms'], 'moderate lasts at most 6 s' );
assert_equals( 5, $table['moderate']['session_cap'], 'moderate caps at 5 decorations' );

assert_equals( 30000, $table['playful']['interval_min_ms'], 'playful starts at 30 s' );
assert_equals( 60000, $table['playful']['interval_max_ms'], 'playful ends at 60 s' );
assert_equals( 3000, $table['playful']['duration_min_ms'], 'playful lasts 3 s' );
assert_equals( 5000, $table['playful']['duration_max_ms'], 'playful lasts at most 5 s' );
assert_equals( 7, $table['playful']['session_cap'], 'playful caps at 7 decorations' );

foreach ( $table as $energy => $row ) {
	assert_equals( 1, $row['max_simultaneous'], $energy . ': only one decoration may run at a time' );
}



test_section( 'Ambient options: approved cadence override and energy defaults' );

$halloween_ambient = conexao_commemorative_ambient_options( $packages['halloween']['placements']['site_wide_ambient'] );

assert_equals( 'playful', $halloween_ambient['energy'], 'Halloween keeps the playful energy row' );
assert_equals( 20000, $halloween_ambient['interval_min_ms'], 'the first mobile surprise waits at least 20 s' );
assert_equals( 30000, $halloween_ambient['interval_max_ms'], 'the first mobile surprise waits no more than 30 s' );
assert_equals( 25000, $halloween_ambient['subsequent_interval_min_ms'], 'later surprises wait at least 25 s' );
assert_equals( 35000, $halloween_ambient['subsequent_interval_max_ms'], 'later surprises wait no more than 35 s' );
assert_equals( 900, $halloween_ambient['duration_min_ms'], 'the bat effect lasts 0.9 s' );
assert_equals( 3000, $halloween_ambient['duration_max_ms'], 'the witch effect lasts 3 s' );
assert_equals( 1, $halloween_ambient['max_simultaneous'], 'only one Halloween decoration at a time' );
assert_equals( 7, $halloween_ambient['session_cap'], 'the playful session cap is 7 decorations' );

$christmas_ambient = conexao_commemorative_ambient_options( $packages['christmas']['placements']['site_wide_ambient'] );

assert_equals( 'calm', $christmas_ambient['energy'], 'Christmas uses the calm energy row' );
assert_equals( 60000, $christmas_ambient['interval_min_ms'], 'a Christmas star appears every 60 s at the earliest' );
assert_equals( 120000, $christmas_ambient['interval_max_ms'], 'a Christmas star appears every 120 s at the latest' );
assert_equals( 2000, $christmas_ambient['duration_min_ms'], 'Christmas decorations last 2–4 s' );
assert_equals( 4000, $christmas_ambient['duration_max_ms'], 'Christmas decorations last 2–4 s' );
assert_equals( 3, $christmas_ambient['session_cap'], 'the calm session cap is 3 decorations' );

// Halloween's cadence must never be silently applied to another package.
assert_true(
	$christmas_ambient['interval_min_ms'] !== $halloween_ambient['interval_min_ms'],
	'the approved Halloween cadence does not leak into the generic energy defaults'
);

test_section( 'Hard bounds always hold, whatever a package declares' );

$hostile = conexao_commemorative_ambient_options(
	array(
		'energy'  => 'playful',
		'options' => array(
			'interval_min_ms'  => 90000,
			'interval_max_ms'  => 10000,
			'duration_min_ms'  => 9000,
			'duration_max_ms'  => 100,
			'max_simultaneous' => 12,
			'session_cap'      => 0,
		),
	)
);

assert_true( $hostile['interval_max_ms'] >= $hostile['interval_min_ms'], 'an inverted interval range is repaired' );
assert_true( $hostile['duration_max_ms'] >= $hostile['duration_min_ms'], 'an inverted duration range is repaired' );
assert_equals( 1, $hostile['max_simultaneous'], 'a package can never ask for concurrent decorations' );
assert_equals( 1, $hostile['session_cap'], 'a zero cap is raised to one rather than disabling the barrier' );

$unknown_energy = conexao_commemorative_ambient_options( array( 'energy' => 'chaotic' ) );

assert_equals( 'calm', $unknown_energy['energy'], 'an unknown energy level falls back to calm' );
assert_equals( 60000, $unknown_energy['interval_min_ms'], 'the calm default applies to an unknown energy level' );

test_section( 'Validation fails closed' );

assert_equals( null, conexao_commemorative_validate_package( 'ghost', 'not-an-array' ), 'a non-array definition is rejected' );
assert_equals( null, conexao_commemorative_validate_package( '', array() ), 'an empty slug is rejected' );
assert_equals( null, conexao_commemorative_package( 'nope' ), 'an unknown package resolves to null' );

$base = array(
	'label'      => 'Fixture',
	'design'     => array(
		'motif'  => 'dot',
		'energy' => 'calm',
		'tokens' => array( 'primary' => 'not-a-colour' ),
	),
	'placements' => array(
		'homepage_hero'          => array(
			'template' => 'template-parts/commemorative/homepage-hero',
			'content'  => 'template-parts/commemorative/halloween/hero',
		),
		'not_a_known_placement'  => array(
			'template' => 'template-parts/commemorative/homepage-hero',
			'content'  => 'template-parts/commemorative/halloween/hero',
		),
		'site_wide_ambient'      => array(
			'template' => 'template-parts/commemorative/does-not-exist',
			'content'  => 'template-parts/commemorative/halloween/ambient',
		),
		'landing_page'           => array(
			'template' => 'template-parts/commemorative/landing-page',
			'content'  => 'template-parts/commemorative/does-not-exist',
		),
	),
);

$validated = conexao_commemorative_validate_package( 'fixture', $base );

assert_true( null !== $validated, 'a partially valid package still validates' );
assert_equals( array( 'homepage_hero' ), array_keys( $validated['placements'] ), 'unknown placements, missing templates and missing content templates are dropped' );
assert_equals( array(), $validated['tokens'], 'an invalid token value is dropped rather than emitted' );

$with_missing_asset               = $base;
$with_missing_asset['placements'] = array(
	'homepage_hero' => array(
		'template' => 'template-parts/commemorative/homepage-hero',
		'content'  => 'template-parts/commemorative/halloween/hero',
		'styles'   => array( 'assets/css/presentations/does-not-exist.css', 'assets/css/presentations/christmas.css' ),
		'scripts'  => array( 'assets/js/presentations/does-not-exist.js' ),
	),
);

$validated = conexao_commemorative_validate_package( 'fixture', $with_missing_asset );

assert_equals(
	array( 'assets/css/presentations/christmas.css' ),
	$validated['placements']['homepage_hero']['styles'],
	'a missing stylesheet is dropped, an existing one is kept'
);
assert_equals( array(), $validated['placements']['homepage_hero']['scripts'], 'a missing script is dropped' );

test_section( 'A flow band must stay positioned so the hero cannot paint over it' );

/*
 * The framework lifts `homepage_hero` with `position: absolute; z-index: 20`.
 * A package that puts its band IN THE FLOW overrides that positioning — and must
 * override it to `relative`, never `static`: `z-index` does not apply to a static
 * box, so a static band is painted UNDER the homepage hero's own
 * `position: absolute; z-index: 0` photograph. The band stayed in the DOM,
 * invisible on screen, and the signed administrator preview looked broken (banner,
 * no experience). The defect shipped in all five flow-band packages.
 *
 * `christmas` is deliberately absent: its homepage hero renders nothing inline (a
 * CLOSED <dialog> plus a fallback card that every wired state hides), so it needs
 * no stacking of its own.
 */
$flow_band_packages = array( 'st_patricks_day', 'valentines_day', 'easter', 'mothers_day' );

foreach ( $flow_band_packages as $slug ) {
	$css    = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/presentations/' . $slug . '.css' );
	$needle = 'body.ce-active.ce-package-' . $slug . '.ce-placement-homepage-hero .ce-placement--homepage_hero {';
	$start  = strpos( $css, $needle );

	assert_true( false !== $start, $slug . ': the package declares its own homepage-band override' );

	$block = false !== $start ? substr( $css, (int) $start, 240 ) : '';

	assert_contains( 'position: relative;', $block, $slug . ': the flow band keeps the framework stacking (relative, not static)' );
	assert_not_contains( 'position: static;', $block, $slug . ': a static band would ignore z-index and hide behind the hero photograph' );
}

test_section( 'The New Year welcome dialog ships the whole state machine' );

$ce_ny_css = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/presentations/new_year.css' );

assert_true( '' !== $ce_ny_css, 'the New Year stylesheet exists' );

foreach ( array( 'pending', 'open', 'dismissed', 'preview' ) as $state ) {
	assert_contains(
		':root[data-ce-welcome-state="' . $state . '"] .ce-new-year-welcome[data-ce-welcome] .ce-new-year-welcome__fallback',
		$ce_ny_css,
		'the fallback card is hidden in the "' . $state . '" state'
	);
}

assert_contains(
	':root[data-ce-welcome-state="pending"] .ce-new-year-welcome[data-ce-welcome] .ce-new-year-welcome__dialog',
	$ce_ny_css,
	'the parse-time guard can hide the dialog before first paint'
);
assert_contains(
	'.ce-new-year-welcome__dialog:not([open]):not(.is-welcome-open)',
	$ce_ny_css,
	'a closed dialog is never painted (fail-closed backstop)'
);
assert_contains(
	'.ce-new-year-welcome__dialog.is-welcome-open::backdrop',
	$ce_ny_css,
	'the modal owns a real backdrop, so it is a modal and not an inline card'
);
assert_contains(
	'--ce-new-year-welcome-obstruction-top',
	$ce_ny_css,
	'the card is pinned below the admin bar / preview notice / sticky header'
);
assert_contains(
	'.ce-new-year-welcome__close[hidden]',
	$ce_ny_css,
	'the close control is only reachable while the card is open'
);

/*
 * The landing composition reuses the `.ce-new-year-hero*` element classes, so its
 * dark declarations MUST be scoped to `.ce-landing`. Unscoped, they restyled the
 * welcome card with the landing treatment and left its heading near-white on a
 * light card.
 */
assert_contains( '.ce-landing .ce-new-year-hero__title', $ce_ny_css, 'the landing title style is scoped to the landing page' );
assert_contains( '.ce-landing .ce-new-year-hero__body', $ce_ny_css, 'the landing body style is scoped to the landing page' );
assert_equals( 1, substr_count( $ce_ny_css, "\n.ce-new-year-hero__title {" ), 'exactly one unscoped band rule styles the shared title class' );

$ce_ny_hero = (string) file_get_contents( dirname( __DIR__ ) . '/template-parts/commemorative/new_year/hero.php' );

assert_contains( 'data-ce-welcome-dialog', $ce_ny_hero, 'the welcome markup carries the dialog hook the controller looks for' );
assert_contains( 'data-ce-welcome-close', $ce_ny_hero, 'the welcome markup carries the close hook' );
assert_not_contains( 'data-ce-welcome-band', $ce_ny_hero, 'the New Year welcome has no post-dismissal band' );
assert_not_contains( 'ce-new-year-welcome__band', $ce_ny_css, 'the New Year stylesheet has no post-dismissal band rules' );
assert_equals( 0, preg_match( '/<dialog[^>]*\sopen[\s=>]/i', $ce_ny_hero ), 'the dialog ships CLOSED (never a server-rendered open attribute)' );

test_section( 'The seasonal packages present their hero as the SHARED welcome dialog' );

/*
 * `valentines_day`, `st_patricks_day`, `easter` and `mothers_day` used to render a
 * plain band in the normal flow, so the signed administrator preview showed a large
 * card under the homepage hero instead of a popup — the reported defect. They now
 * declare `options.welcome` on the `homepage_hero` placement, which makes the SHARED
 * shell render the same single content template inside a CLOSED <dialog> and lets the
 * SHARED controller promote it with `showModal()`.
 *
 * The contract is asserted here from its source of truth: the registry, the shell, the
 * shared stylesheet and the package scripts. The rendered markup is asserted in
 * `test-commemorative-admin-preview.php` and the interaction at runtime in
 * `tests/node/homepage-welcome.test.js`.
 */
$ce_welcome_packages = array(
	'valentines_day'  => 'ce-heart-hero',
	'st_patricks_day' => 'ce-shamrock-hero',
	'easter'          => 'ce-easter-hero',
	'mothers_day'     => 'ce-cradle-hero',
);

$ce_shell = (string) file_get_contents( dirname( __DIR__ ) . '/template-parts/commemorative/homepage-hero.php' );

assert_contains( 'options\'][\'welcome\']', $ce_shell, 'the shared shell reads the per-placement welcome declaration' );
assert_contains( 'data-ce-welcome-dialog', $ce_shell, 'the shell owns the dialog hook the controller looks for' );
assert_contains( 'data-ce-welcome-close', $ce_shell, 'the shell owns the close hook' );
assert_contains( 'data-ce-welcome-fallback', $ce_shell, 'the shell owns the fallback card' );
assert_contains( 'data-ce-welcome-preview', $ce_shell, 'the shell marks the signed preview' );
assert_contains( 'data-ce-welcome-state', $ce_shell, 'the shell ships the parse-time capability guard' );
assert_equals( 0, preg_match( '/<dialog[^>]*\sopen[\s=>]/i', $ce_shell ), 'the shared dialog ships CLOSED (never a server-rendered open attribute)' );
assert_equals( 1, (int) preg_match_all( '/<dialog\s/', $ce_shell ), 'exactly ONE dialog per placement: no second copy of the celebration' );
assert_equals( 2, substr_count( $ce_shell, 'get_template_part( $ce_content' ), 'the content template has one call site per branch — band and dialog — never two inside one' );

$ce_shared_css = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/commemorative.css' );

foreach ( array( 'pending', 'open', 'dismissed', 'preview' ) as $ce_state ) {
	assert_contains(
		':root[data-ce-welcome-state="' . $ce_state . '"] .ce-welcome__fallback',
		$ce_shared_css,
		'the shared fallback card is hidden in the "' . $ce_state . '" state'
	);
}

assert_contains( ':root[data-ce-welcome-state="pending"] .ce-welcome__dialog', $ce_shared_css, 'the guard can hide the dialog before first paint' );
assert_contains( '.ce-welcome__dialog:not([open]):not(.is-welcome-open)', $ce_shared_css, 'a closed dialog is never painted (fail-closed backstop)' );
assert_contains( '.ce-welcome__dialog.is-welcome-open::backdrop', $ce_shared_css, 'the card owns a real backdrop, so it is a modal and not an inline card' );
assert_contains( '.ce-welcome__dialog[data-ce-welcome-preview].is-welcome-open::backdrop', $ce_shared_css, 'the signed preview keeps its notice readable through a lighter tint' );
assert_contains( '--ce-welcome-obstruction-top', $ce_shared_css, 'the card is pinned below the admin bar / preview notice / sticky header' );
assert_contains( '.ce-welcome__close[hidden]', $ce_shared_css, 'the close control is reachable only while the card is open' );
assert_contains( 'min-width: 44px', $ce_shared_css, 'the close control meets the 44 px touch target' );
assert_contains( 'html.ce-welcome-locked', $ce_shared_css, 'the page behind the modal cannot scroll' );
assert_contains( 'prefers-reduced-motion: reduce', $ce_shared_css, 'the shared chrome ships a reduced-motion path' );

foreach ( $ce_welcome_packages as $ce_slug => $ce_marker ) {
	$ce_package = conexao_commemorative_package( $ce_slug );

	assert_true( null !== $ce_package, $ce_slug . ': the package is registered' );

	$ce_welcome = isset( $ce_package['placements']['homepage_hero']['options']['welcome'] )
		? $ce_package['placements']['homepage_hero']['options']['welcome']
		: null;

	assert_true( is_array( $ce_welcome ), $ce_slug . ': the homepage hero opts into the shared welcome dialog' );
	assert_equals( $ce_marker . '-title', isset( $ce_welcome['labelledby'] ) ? $ce_welcome['labelledby'] : '', $ce_slug . ': the dialog is named by its own heading' );
	assert_equals( $ce_marker . '-copy', isset( $ce_welcome['describedby'] ) ? $ce_welcome['describedby'] : '', $ce_slug . ': the dialog is described by its own paragraph' );

	$ce_hero = (string) file_get_contents( dirname( __DIR__ ) . '/template-parts/commemorative/' . $ce_slug . '/hero.php' );

	assert_contains( 'id="' . $ce_marker . '-title"', $ce_hero, $ce_slug . ': the labelledby target exists in its content template' );
	assert_contains( 'id="' . $ce_marker . '-copy"', $ce_hero, $ce_slug . ': the describedby target exists in its content template' );
	assert_contains( 'class="' . $ce_marker . ' ce-hero"', $ce_hero, $ce_slug . ': the celebration keeps its own hero component' );

	$ce_package_css = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/presentations/' . $ce_slug . '.css' );

	assert_contains( '--ce-welcome-radius', $ce_package_css, $ce_slug . ': the card keeps the celebration corner radius' );
	assert_contains( '--ce-welcome-backdrop', $ce_package_css, $ce_slug . ': the veil belongs to the celebration' );
	assert_contains( '--ce-welcome-surface', $ce_package_css, $ce_slug . ': the fallback card keeps the celebration surface' );
	assert_not_contains( '.ce-welcome__dialog', $ce_package_css, $ce_slug . ': the modal chrome is not re-implemented per package' );

	$ce_script = (string) file_get_contents( dirname( __DIR__ ) . '/assets/js/presentations/' . $ce_slug . '/' . $ce_slug . '.js' );

	assert_contains( 'bootWelcomeDialogs', $ce_script, $ce_slug . ': the package claims the SHARED welcome controller' );
	assert_not_contains( 'showModal', $ce_script, $ce_slug . ': the package ships no second modal implementation' );
}

/*
 * The two packages that already owned their welcome (christmas, new_year) must stay
 * out of this component: they keep their own controller, their own selectors and
 * their own stylesheet, and no change here may claim their roots.
 */
foreach ( array( 'christmas', 'new_year' ) as $ce_own_controller ) {
	$ce_package = conexao_commemorative_package( $ce_own_controller );

	assert_true(
		! isset( $ce_package['placements']['homepage_hero']['options']['welcome'] ),
		$ce_own_controller . ': keeps its own welcome implementation (no shared-component opt-in)'
	);
}

test_finish( 'commemorative-packages' );


