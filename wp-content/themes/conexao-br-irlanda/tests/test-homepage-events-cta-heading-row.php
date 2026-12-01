<?php
/**
 * Homepage events CTA heading-row + desktop editorial spacing contract.
 *
 * The desktop homepage puts "Ver todos os eventos" in the same row as the
 * "Próximos eventos" heading (heading left, link right) and rebalances the
 * three editorial columns. Both are CSS-only: the WordPress markup, the anchor
 * and the anchor's position in the DOM are untouched, which is what keeps the
 * tablet column rendering the link after the agenda list (the mobile column
 * lifts the same anchor into the heading row through
 * tests/test-homepage-mobile-events-heading-row.php).
 *
 * This suite pins that split so a future edit cannot:
 *
 *   1. duplicate the CTA, or move it in the markup (which would silently move
 *      it above the cards on tablet);
 *   2. drop the language-aware URL or the decorative arrow attributes;
 *   3. delete or un-scope the desktop composition rules, so the desktop
 *      heading row silently disappears;
 *   4. leak desktop grid/gap/heading rules below 1200px, where the editorial
 *      grid is a different (two-column or one-column) composition;
 *   5. change the shared base grid, whose gap and proportions still define the
 *      tablet layout.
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

$desktop_block = '';
if ( preg_match( '/\/\* --- Desktop editorial composition.*?@media \(min-width: 1200px\) \{(.*?)^\}/ms', $editorial, $matches ) ) {
	$desktop_block = $matches[1];
}

// --- 1. The markup keeps exactly one CTA, after the agenda list. ------------

assert_true(
	'' !== $front_page,
	'front-page.php is readable for the homepage markup contract'
);

assert_true(
	1 === substr_count( $front_page, 'class="editorial-more"' ),
	'exactly one "Ver todos os eventos" CTA is rendered (no desktop duplicate)',
	'occurrences: ' . substr_count( $front_page, 'class="editorial-more"' )
);

$events_list_position = strpos( $front_page, 'class="editorial-events">' );
$events_list_end      = false === $events_list_position ? false : strpos( $front_page, '</ul>', $events_list_position );
$events_cta_position  = strpos( $front_page, 'class="editorial-more"' );

assert_true(
	false !== $events_list_end && false !== $events_cta_position && $events_list_end < $events_cta_position,
	'the CTA still follows the agenda list in the DOM, so tablet keeps it under the cards and mobile lifts it by CSS only'
);

assert_true(
	false !== strpos( $front_page, "conexao_lang_url( '/eventos/' )" ),
	'the CTA keeps the language-aware /eventos/ destination'
);

assert_true(
	1 === preg_match( '/class="editorial-more">.*?aria-hidden="true"/s', $front_page ),
	'the decorative arrow keeps its aria-hidden attribute'
);

// --- 2. The desktop block exists and is desktop-only. ----------------------

assert_true(
	'' !== $desktop_block,
	'a "Desktop editorial composition" block scoped to min-width: 1200px exists'
);

assert_true(
	1 === substr_count( $editorial, '@media (min-width: 1200px)' ),
	'the desktop editorial composition is declared exactly once'
);

assert_true(
	'' !== $desktop_block
		&& false === strpos( $desktop_block, 'max-width' )
		&& false === strpos( $desktop_block, '!important' ),
	'the desktop block contains no max-width rules and no !important'
);

// --- 3. The desktop block owns the grid, the gap and the heading row. ------

assert_true(
	'' !== $desktop_block
		&& false !== strpos( $desktop_block, '.section--editorial .editorial-grid {' )
		&& false !== strpos( $desktop_block, 'minmax(0, 1.08fr) minmax(0, 0.88fr) minmax(0, 1.04fr)' )
		&& false !== strpos( $desktop_block, 'column-gap: clamp(24px, 2.2vw, 36px);' ),
	'the desktop columns are rebalanced and share one clamp-bounded column gap'
);

assert_true(
	'' !== $desktop_block
		&& false !== strpos( $desktop_block, '.section--editorial .editorial-col--events {' )
		&& false !== strpos( $desktop_block, 'grid-template-columns: minmax(0, 1fr) auto;' )
		&& false !== strpos( $desktop_block, 'align-items: baseline;' )
		&& false !== strpos( $desktop_block, 'row-gap: clamp(16px, 1.6vw, 22px);' ),
	'the events column is a heading row (1fr) + CTA (auto) grid with the shared heading-to-content offset'
);

assert_true(
	'' !== $desktop_block
		&& false !== strpos( $desktop_block, '.section--editorial .editorial-col--events > .editorial-head--events {' )
		&& false !== strpos( $desktop_block, 'grid-column: 1;' )
		&& false !== strpos( $desktop_block, 'margin-bottom: 0;' ),
	'the Próximos eventos heading occupies the first cell with its margin folded into the row gap'
);

assert_true(
	'' !== $desktop_block
		&& false !== strpos( $desktop_block, '.section--editorial .editorial-col--events > .editorial-more {' )
		&& false !== strpos( $desktop_block, 'grid-column: 2;' )
		&& false !== strpos( $desktop_block, 'min-height: 32px;' )
		&& false !== strpos( $desktop_block, 'font-size: 0.8125rem;' )
		&& false !== strpos( $desktop_block, 'border-bottom: 1px solid transparent;' ),
	'the CTA sits in the second cell with the "Ver todos" size, target height and hover underline'
);

assert_true(
	'' !== $desktop_block
		&& false !== strpos( $desktop_block, '.section--editorial .editorial-col--events > .editorial-events,' )
		&& false !== strpos( $desktop_block, 'grid-column: 1 / -1;' ),
	'the agenda list spans both heading cells in the second row'
);

// --- 4. The base rules that define tablet/mobile stay as they were. --------

assert_true(
	false !== strpos( $editorial, 'grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.95fr) minmax(0, 0.9fr);' )
		&& false !== strpos( $editorial, 'gap: clamp(24px, 3vw, 52px);' ),
	'the shared base .editorial-grid proportions and gap are unchanged (tablet layout untouched)'
);

assert_true(
	1 === preg_match( '/\.editorial-head \{\s*display: flex;\s*align-items: baseline;\s*justify-content: space-between;\s*gap: 12px;\s*margin-bottom: clamp\(16px, 1\.6vw, 22px\);\s*\}/', $editorial ),
	'the shared heading block (Em destaque and Mais recentes) keeps its margin and alignment'
);

assert_true(
	1 === preg_match( '/\.editorial-more \{\s*display: inline-flex;\s*align-items: center;\s*gap: 6px;.*?font-size: 0\.875rem;/s', $editorial ),
	'the base CTA keeps its 14px size, which is still the tablet/mobile presentation'
);

test_finish( 'homepage-events-cta-heading-row' );
