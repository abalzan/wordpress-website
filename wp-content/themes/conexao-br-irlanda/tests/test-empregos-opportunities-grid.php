<?php
/**
 * Jobs landing (`/empregos/`) — unified opportunities grid column contract.
 *
 * ## The defect this suite locks down
 *
 * `/empregos/` is a STATIC page (`page-empregos.php`), not a CPT archive, so it
 * never receives the `.events-page` / `.courses-page` / `.leisure-page` scope
 * classes `archive.php` adds. Its directory grid still reuses the shared
 * `.events-grid` wrapper — and `editorial.css`, which loads AFTER `main.css`
 * (`inc/assets.php`: `conexao-editorial` depends on `conexao-dark-mode`, which
 * depends on `conexao-main`), re-declares `.events-grid` as
 * `repeat(2, minmax(0, 1fr))` and collapses it to a single column at 1024px.
 * With no page-scoped rule of its own the Jobs directory therefore rendered
 * TWO columns on desktop and ONE across the whole tablet range, while the live
 * reference shows three.
 *
 * ## What this suite proves (and must keep proving)
 *
 *  1. the template parts still render their grids inside their own section
 *     scopes — `.empregos-opportunities` (the directory) and
 *     `.empregos-job-resources` ("Onde procurar emprego") — with the shared
 *     `events-grid` classes and the infinite-scroll hook untouched;
 *  2. `main.css` declares BOTH column contracts scoped to those sections —
 *     3-up desktop, 2-up at the documented 1199px tablet threshold, 1-up at
 *     the documented 768px mobile threshold, every track `minmax(0, 1fr)` so a
 *     long unbroken agency name can never force horizontal scroll;
 *  3. the rules are layout-only: no `!important`, no fixed widths, no colour,
 *     background, border, radius, font, padding or shadow declarations;
 *  4. the change is SCOPED: the shared `.events-grid` declarations in
 *     `main.css` and `editorial.css` are unchanged (so /eventos/, /guias/,
 *     /blog/ and /lazer/ keep their grids), the homepage's compact preview
 *     (`.jobs-home-grid`) is untouched, and neither /empregos/ grid picks up
 *     the other's scope;
 *  5. the equal-height / bottom-anchored-CTA pattern and the card-design rules
 *     the directory depends on are still declared.
 *
 * Source-level only: no content is created, no query is run, nothing is
 * written. Usage:
 *   ./scripts/run-tests.sh --php --only conexao-br-irlanda
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_title( '/empregos/ opportunities grid column contract' );

/**
 * Return the declaration block of the FIRST rule matching an exact selector.
 *
 * @param string $css      Stylesheet source.
 * @param string $selector Exact selector text, e.g. '.events-grid'.
 * @return string Declarations between the braces ('' when the rule is absent).
 */
function eog_rule_body( $css, $selector ) {
	if ( preg_match( '/' . preg_quote( $selector, '/' ) . '\s*\{([^}]*)\}/', (string) $css, $matches ) ) {
		return $matches[1];
	}
	return '';
}

$eog_theme  = get_template_directory();
$eog_part   = (string) file_get_contents( $eog_theme . '/template-parts/employment-opportunities.php' );
$eog_page   = (string) file_get_contents( $eog_theme . '/page-empregos.php' );
$eog_main   = (string) file_get_contents( $eog_theme . '/assets/css/main.css' );
$eog_editor = (string) file_get_contents( $eog_theme . '/assets/css/editorial.css' );
$eog_scoped = '.empregos-opportunities .events-grid';
$eog_body   = eog_rule_body( $eog_main, $eog_scoped );

// ---------------------------------------------------------------------------
test_section( 'The template keeps ONE grid inside the Jobs directory scope' );

assert_contains(
	'<section class="empregos-opportunities" aria-labelledby="empregos-opportunities-title">',
	$eog_part,
	'the directory section still renders under its own .empregos-opportunities scope'
);
assert_contains(
	'<div class="events-grid empregos-opportunities-grid" data-infinite-scroll>',
	$eog_part,
	'the cards still render in the shared events-grid wrapper, scoped and paginated by infinite scroll'
);
assert_equals(
	1,
	substr_count( $eog_part, 'empregos-opportunities-grid' ),
	'exactly one grid carries the Jobs directory scope class'
);

$eog_section_pos = strpos( $eog_part, 'class="empregos-opportunities"' );
$eog_grid_pos    = strpos( $eog_part, 'empregos-opportunities-grid' );
assert_true(
	false !== $eog_section_pos && false !== $eog_grid_pos && $eog_section_pos < $eog_grid_pos,
	'the grid is nested INSIDE the scoped section, so the column rule cannot leak to another card group'
);
assert_equals(
	1,
	substr_count( $eog_page, "get_template_part( 'template-parts/employment-opportunities' )" ),
	'the Jobs landing still renders the directory exactly once'
);

// ---------------------------------------------------------------------------
test_section( 'Desktop: three equal columns, scoped, no !important' );

assert_true(
	'' !== $eog_body,
	'main.css declares a column contract scoped to the Jobs directory'
);
assert_contains( 'display: grid;', $eog_body, 'the wrapper is a CSS grid' );
assert_true(
	1 === preg_match( '/grid-template-columns:\s*repeat\(3,\s*minmax\(0,\s*1fr\)\);/', $eog_body ),
	'three equal columns with minmax(0, 1fr) tracks (a long name can never widen a column)'
);
assert_true(
	1 === preg_match( '/gap:\s*clamp\(/', $eog_body ),
	'the gap scales with the viewport instead of a hard-coded width'
);
assert_contains( 'align-items: stretch;', $eog_body, 'cards still stretch to a common row height' );


// ---------------------------------------------------------------------------
test_section( 'Tablet and mobile collapse at the documented thresholds' );

assert_true(
	1 === preg_match(
		'/@media \(max-width: 1199px\)\s*\{\s*' . preg_quote( $eog_scoped, '/' ) . '\s*\{[^}]*grid-template-columns:\s*repeat\(2,\s*minmax\(0,\s*1fr\)\);/s',
		$eog_main
	),
	'two columns at the documented 1199px tablet threshold'
);
assert_true(
	1 === preg_match(
		'/@media \(max-width: 768px\)\s*\{\s*' . preg_quote( $eog_scoped, '/' ) . '\s*\{[^}]*grid-template-columns:\s*minmax\(0,\s*1fr\);/s',
		$eog_main
	),
	'a single column at the documented 768px mobile threshold'
);
// Count RULE OPENINGS only (a comment above the rule names the selector too).
$eog_scoped_rules = preg_match_all(
	'/' . preg_quote( $eog_scoped, '/' ) . '\s*\{/',
	$eog_main
);
assert_equals(
	3,
	$eog_scoped_rules,
	'exactly three scoped declarations exist (desktop + two breakpoints) — no other grid was re-scoped'
);

// ---------------------------------------------------------------------------
test_section( 'Layout only: the card design is untouched' );

assert_not_contains( '!important', $eog_body, 'the contract needs no !important' );
foreach ( array( 'background', 'color', 'border', 'radius', 'font', 'padding', 'shadow', 'width:' ) as $eog_property ) {
	assert_not_contains(
		$eog_property,
		$eog_body,
		'the grid rule declares no "' . $eog_property . '" — it is a layout correction, not a restyle'
	);
}

$eog_type_pill = eog_rule_body( $eog_main, '.opportunity-card-type' );
assert_contains( 'background:', $eog_type_pill, 'the non-colour type label keeps its background' );
assert_contains( 'color:', $eog_type_pill, 'the non-colour type label keeps its text colour' );

$eog_perm_flag = eog_rule_body( $eog_main, '.agency-card-flag--perm' );
assert_contains( 'background:', $eog_perm_flag, 'the "Permanente" pill keeps its background' );
assert_contains( 'color:', $eog_perm_flag, 'the "Permanente" pill keeps its text colour' );

assert_contains(
	'min-height: 44px;',
	eog_rule_body( $eog_main, '.agency-card-phone a' ),
	'the phone link keeps its 44px touch target'
);
assert_contains(
	'margin-bottom: 14px;',
	eog_rule_body( $eog_main, '.agency-card-details' ),
	'the detail block keeps its spacing'
);
assert_contains(
	'flex-direction: column;',
	eog_rule_body( $eog_main, '.empregos-opportunities .event-card' ),
	'the card is still a flex column'
);
assert_contains(
	'margin-top: auto;',
	eog_rule_body( $eog_main, '.empregos-opportunities .event-card-cta' ),
	'the CTA is still anchored to the bottom of the card'
);

// ---------------------------------------------------------------------------
test_section( 'The "Onde procurar emprego" band carries the same contract' );

$eog_band_scope = '.empregos-job-resources .events-grid';
$eog_band_part  = (string) file_get_contents( $eog_theme . '/template-parts/job-resources.php' );
$eog_band_body  = eog_rule_body( $eog_main, $eog_band_scope );

assert_contains(
	'<section class="empregos-job-resources" aria-labelledby="empregos-job-resources-title">',
	$eog_band_part,
	'the band still renders under its own .empregos-job-resources section scope'
);
assert_contains(
	'<div class="events-grid empregos-job-resources-grid">',
	$eog_band_part,
	'the band keeps the shared events-grid wrapper'
);
assert_true(
	'' !== $eog_band_body,
	'main.css declares a column contract scoped to the band'
);
assert_contains( 'display: grid;', $eog_band_body, 'the band wrapper is a CSS grid' );
assert_true(
	1 === preg_match( '/grid-template-columns:\s*repeat\(3,\s*minmax\(0,\s*1fr\)\);/', $eog_band_body ),
	'the three resources sit three-up on desktop, minmax(0, 1fr) tracks'
);
assert_true(
	1 === preg_match( '/gap:\s*clamp\(/', $eog_band_body ),
	'the band uses the same responsive gap as the directory below'
);
assert_contains( 'align-items: stretch;', $eog_band_body, 'band cards stretch to a common row height' );
assert_true(
	1 === preg_match(
		'/@media \(max-width: 1199px\)\s*\{\s*' . preg_quote( $eog_band_scope, '/' ) . '\s*\{[^}]*grid-template-columns:\s*repeat\(2,\s*minmax\(0,\s*1fr\)\);/s',
		$eog_main
	),
	'two columns at the documented 1199px tablet threshold'
);
assert_true(
	1 === preg_match(
		'/@media \(max-width: 768px\)\s*\{\s*' . preg_quote( $eog_band_scope, '/' ) . '\s*\{[^}]*grid-template-columns:\s*minmax\(0,\s*1fr\);/s',
		$eog_main
	),
	'a single column at the documented 768px mobile threshold'
);
assert_equals(
	3,
	preg_match_all( '/' . preg_quote( $eog_band_scope, '/' ) . '\s*\{/', $eog_main ),
	'exactly three scoped band declarations exist (desktop + two breakpoints)'
);
assert_not_contains( '!important', $eog_band_body, 'the band contract needs no !important' );
foreach ( array( 'background', 'color', 'border', 'radius', 'font', 'padding', 'shadow', 'width:' ) as $eog_band_property ) {
	assert_not_contains(
		$eog_band_property,
		$eog_band_body,
		'the band grid rule declares no "' . $eog_band_property . '" — layout only'
	);
}
assert_contains(
	'margin-top: auto;',
	eog_rule_body( $eog_main, '.empregos-job-resources .event-card-cta' ),
	'the band CTA is still anchored to the bottom of the card'
);

// ---------------------------------------------------------------------------
test_section( 'Scoped: the shared grids and the homepage preview are unchanged' );

assert_contains(
	'grid-template-columns: repeat(3, 1fr);',
	eog_rule_body( $eog_main, '.events-grid' ),
	'the historical shared .events-grid rule in main.css is untouched'
);

assert_contains(
	'grid-template-columns: repeat(2, minmax(0, 1fr));',
	eog_rule_body( $eog_editor, '.events-grid' ),
	'editorial.css still owns the shared two-column archive grid (Cursos/Eventos/Blog/Guias/Lazer)'
);

$eog_job_resources = $eog_band_part;
assert_not_contains(
	'empregos-opportunities',
	$eog_job_resources,
	'the "Onde procurar emprego" band never enters the directory scope'
);
assert_not_contains(
	'empregos-job-resources',
	$eog_part,
	'the directory never enters the band scope — the two contracts stay independent'
);

// The homepage renders its OWN compact preview of the same data in a different
// container (`.jobs-home-grid`), so neither /empregos/ contract reaches it.
$eog_preview = (string) file_get_contents( $eog_theme . '/template-parts/job-resources-preview.php' );
assert_contains( 'events-grid jobs-home-grid', $eog_preview, 'the homepage preview keeps its own grid classes' );
assert_not_contains( 'empregos-job-resources-grid', $eog_preview, 'the homepage preview is not the /empregos/ band' );
assert_contains(
	'display: flex;',
	eog_rule_body( $eog_main, '.jobs-home-grid .event-card' ),
	'the homepage preview card rules are still declared and untouched'
);

test_finish( 'empregos-opportunities-grid' );
