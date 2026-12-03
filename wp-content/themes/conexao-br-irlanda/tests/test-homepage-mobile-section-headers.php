<?php
/**
 * Homepage section-header contract (restored layout, 2026-12-01).
 *
 * The restored homepage renders its four editorial bands (Últimas Publicações,
 * Últimas novidades, Próximos Eventos, Onde procurar emprego) with the SHARED
 * `.section-header` component: eyebrow → title → optional subtitle on the left,
 * one "see all" link on the right. The editorial redesign had replaced this
 * with a homepage-only header class and its own mobile cascade; the
 * restoration puts the shared component back, so this suite pins that:
 *
 *   1. All four bands use `.section-header` / `.section-header-left` with
 *      exactly one `.section-title` and one `.section-link` each.
 *   2. No editorial-only homepage header class survives in the template.
 *   3. The mobile cascade that stacks and left-aligns those headers is the
 *      shared main.css rule (≤768px), not a homepage-specific override.
 *   4. The compact events panel keeps its mobile-only title scale and hides
 *      its descriptive subtitle (the panel stays scannable on phones).
 *
 * Read-only: it reads two theme files and creates, updates and deletes nothing.
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$theme_dir  = dirname( __DIR__ );
$front_page = (string) file_get_contents( $theme_dir . '/front-page.php' );
$main_css   = (string) file_get_contents( $theme_dir . '/assets/css/main.css' );

assert_true( '' !== $front_page, 'front-page.php is readable for the header contract' );
assert_true( '' !== $main_css, 'main.css is readable for the header cascade contract' );

// --- 1. One shared header structure per band. ------------------------------

assert_true(
	4 === substr_count( $front_page, 'class="section-header"' ),
	'the four homepage bands render the shared section-header',
	'occurrences: ' . substr_count( $front_page, 'class="section-header"' )
);

assert_true(
	4 === substr_count( $front_page, 'class="section-header-left"' ),
	'each section-header wraps its copy in section-header-left'
);

assert_true(
	4 === substr_count( $front_page, 'class="section-title"' )
	&& 4 === substr_count( $front_page, 'class="section-eyebrow"' )
	&& 4 === substr_count( $front_page, 'class="section-link"' ),
	'each band keeps one eyebrow, one title and one "see all" link',
	'titles: ' . substr_count( $front_page, 'class="section-title"' )
);

// --- 2. No editorial-only header class survives. ---------------------------

assert_true(
	false === strpos( $front_page, 'section-header--home-editorial' )
	&& false === strpos( $front_page, 'editorial-head' ),
	'the template carries no editorial-only homepage header class'
);

// --- 3. The shared mobile cascade owns the stacking. -----------------------

assert_true(
	1 === preg_match(
		'/\.section-header \{\s*flex-direction: column;\s*align-items: flex-start;\s*gap: 12px;\s*margin-bottom: 24px;\s*\}/s',
		$main_css
	),
	'the shared mobile rule stacks and left-aligns every section header'
);

// --- 4. The events panel stays compact on phones. --------------------------

assert_true(
	1 === preg_match( '/\.section--events \.section-title \{\s*font-size: 1\.25rem;\s*\}/s', $main_css ),
	'the mobile events panel keeps its compact title scale'
);

assert_true(
	1 === preg_match( '/\.section--events \.section-subtitle \{\s*display: none;\s*\}/s', $main_css ),
	'the mobile events panel hides its descriptive subtitle'
);

test_finish( 'homepage-mobile-section-headers' );
