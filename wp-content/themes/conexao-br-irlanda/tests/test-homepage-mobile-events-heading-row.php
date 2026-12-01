<?php
/**
 * Homepage mobile events heading-row contract.
 *
 * The mobile homepage puts "Ver todos os eventos" in the same row as the
 * "Próximos eventos" heading (heading left, link right, vertically centred),
 * exactly like the desktop composition — but with a compact 12px link and a
 * 44px target, and a 5vw/18–24px heading so the row fits a 320–768px viewport.
 * The change is CSS-only: the anchor keeps its DOM position after the agenda,
 * so no duplicate link exists and the same anchor serves desktop, tablet and
 * mobile.
 *
 * This suite pins that split so a future edit cannot:
 *
 *   1. duplicate the CTA, or move it in the markup;
 *   2. drop the language-aware URL, the label or the decorative arrow;
 *   3. delete the mobile heading-row block, or leak it outside ≤768px;
 *   4. drop the compact link treatment (12px, 44px target, nowrap, underline);
 *   5. reintroduce the agenda's old trailing bottom margin under the CTA row;
 *   6. regress the desktop block or the base tablet presentation.
 *
 * Read-only: it reads two theme files and creates, updates and deletes nothing.
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$theme_dir  = dirname( __DIR__ );
$front_page = (string) file_get_contents( $theme_dir . '/front-page.php' );
$editorial  = (string) file_get_contents( $theme_dir . '/assets/css/editorial.css' );

$mobile_block = '';
if ( preg_match(
	'/\/\* --- Homepage mobile events heading row\..*?@media \(max-width: 768px\) \{(.*?)^\}/ms',
	$editorial,
	$matches
) ) {
	$mobile_block = $matches[1];
}

// --- 1. The markup keeps exactly one CTA, after the agenda list. ------------

assert_true(
	'' !== $front_page,
	'front-page.php is readable for the homepage markup contract'
);

assert_true(
	1 === substr_count( $front_page, 'class="editorial-more"' ),
	'exactly one "Ver todos os eventos" CTA is rendered (no mobile duplicate)',
	'occurrences: ' . substr_count( $front_page, 'class="editorial-more"' )
);

$events_list_position = strpos( $front_page, 'class="editorial-events">' );
$events_list_end      = false === $events_list_position ? false : strpos( $front_page, '</ul>', $events_list_position );
$events_cta_position  = strpos( $front_page, 'class="editorial-more"' );

assert_true(
	false !== $events_list_end && false !== $events_cta_position && $events_list_end < $events_cta_position,
	'the CTA still follows the agenda list in the DOM (the mobile row is CSS placement only)'
);

assert_true(
	false !== strpos( $front_page, "conexao_lang_url( '/eventos/' )" ),
	'the CTA keeps the language-aware /eventos/ destination'
);

assert_true(
	1 === preg_match( '/class="editorial-more">.*?aria-hidden="true"/s', $front_page ),
	'the decorative arrow keeps its aria-hidden attribute'
);

assert_true(
	1 === preg_match(
		'/<div class="editorial-head editorial-head--events">\s*<span class="section-eyebrow editorial-events-eyebrow">.*?Eventos.*?<\/span>\s*<h2 class="section-title">.*?Próximos eventos.*?<\/h2>\s*<\/div>/s',
		$front_page
	),
	'the eyebrow still precedes the single Próximos eventos heading'
);

// --- 2. The mobile block exists once and is mobile-only. --------------------

assert_true(
	'' !== $mobile_block,
	'a "Homepage mobile events heading row" block scoped to max-width: 768px exists'
);

assert_true(
	1 === preg_match_all( '/@media \(max-width: 768px\) \{\s*\.home \.section--editorial \.editorial-col--events,/', $editorial ),
	'the mobile events heading row is declared exactly once'
);

assert_true(
	'' !== $mobile_block
		&& false === strpos( $mobile_block, '@media (min-width' )
		&& false === strpos( $mobile_block, '!important' ),
	'the mobile block contains no desktop media query and no !important'
);

assert_true(
	'' !== $mobile_block && 1 !== preg_match( '/^\s*\.editorial/m', $mobile_block ),
	'every rule in the mobile block is scoped to .home/.front-page (no internal-page leak)'
);

assert_true(
	false !== strpos( $editorial, 'Homepage mobile section headers' )
		&& strpos( $editorial, 'Homepage mobile section headers' ) < strpos( $editorial, 'Homepage mobile events heading row' ),
	'the heading row is declared after the mobile section-header correction, so it wins the cascade'
);

// --- 3. The row, the compact CTA and the spacing. --------------------------

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, 'display: grid;' )
		&& false !== strpos( $mobile_block, 'grid-template-columns: minmax(0, 1fr) auto;' )
		&& false !== strpos( $mobile_block, 'align-items: center;' )
		&& false !== strpos( $mobile_block, 'column-gap: clamp(8px, 2.5vw, 16px);' )
		&& false !== strpos( $mobile_block, 'row-gap: clamp(20px, 5vw, 26px);' ),
	'the events column is a one-row heading/CTA grid with flexible spacing and a controlled row gap'
);

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, 'grid-column: 1;' )
		&& false !== strpos( $mobile_block, 'grid-row: 1;' )
		&& false !== strpos( $mobile_block, 'min-width: 0;' )
		&& false !== strpos( $mobile_block, 'margin-bottom: 0;' ),
	'the heading occupies the first cell and may shrink without clipping'
);

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, 'font-size: clamp(1.125rem, 5vw, 1.5rem);' ),
	'the mobile events heading uses the 18–24px scale that lets the row fit 360px up'
);

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, 'grid-column: 2;' )
		&& false !== strpos( $mobile_block, 'justify-self: end;' )
		&& false !== strpos( $mobile_block, 'min-height: 44px;' )
		&& false !== strpos( $mobile_block, 'font-size: 0.75rem;' )
		&& false !== strpos( $mobile_block, 'white-space: nowrap;' ),
	'the CTA sits flush right with the compact 12px label, one-line text and a 44px tap target'
);

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, 'border-bottom: 1px solid transparent;' )
		&& false !== strpos( $mobile_block, 'border-bottom-color: currentColor;' ),
	'the CTA keeps the transparent rule that becomes the hover/focus underline'
);

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, 'grid-column: 1 / -1;' )
		&& false !== strpos( $mobile_block, 'grid-row: 2;' )
		&& false !== strpos( $mobile_block, 'margin: 0;' ),
	'the agenda and empty state span the row below and drop the old trailing CTA margin'
);

assert_true(
	'' !== $mobile_block && false !== strpos( $mobile_block, 'gap: 12px;' ),
	'the mobile agenda keeps one consistent 12px card-to-card gap'
);

// --- 4. Desktop and tablet presentation are untouched. ---------------------

assert_true(
	1 === preg_match( '/\.editorial-more \{\s*display: inline-flex;\s*align-items: center;\s*gap: 6px;.*?font-size: 0\.875rem;/s', $editorial ),
	'the base CTA keeps its 14px size, which is still the tablet presentation'
);

assert_true(
	1 === preg_match( '/\.editorial-events \{\s*display: grid;\s*gap: 10px;\s*margin: 0 0 18px;/s', $editorial ),
	'the base agenda keeps its tablet gap and bottom margin (the mobile block overrides both)'
);

assert_true(
	1 === substr_count( $editorial, '@media (min-width: 1200px)' ),
	'the desktop editorial composition is still declared exactly once'
);

assert_true(
	1 === preg_match(
		'/\/\* --- Desktop editorial composition.*?\.section--editorial \.editorial-col--events > \.editorial-more \{(.*?)\}/s',
		$editorial,
		$desktop_cta
	)
	&& false !== strpos( $desktop_cta[1], 'min-height: 32px;' )
	&& false !== strpos( $desktop_cta[1], 'font-size: 0.8125rem;' ),
	'the desktop CTA keeps its 13px label and 32px target (no mobile rule leaked upward)'
);

assert_true(
	false !== strpos( $editorial, 'grid-template-columns: minmax(0, 1.08fr) minmax(0, 0.88fr) minmax(0, 1.04fr);' ),
	'the desktop column proportions are unchanged'
);

test_finish( 'homepage-mobile-events-heading-row' );
