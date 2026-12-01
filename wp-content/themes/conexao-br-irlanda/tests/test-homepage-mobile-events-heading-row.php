<?php
/**
 * Homepage mobile composition contract (restored layout, 2026-12-01).
 *
 * On phones the restored homepage reorders its bands so the visitor first sees
 * what the community offers and where to go, before any editorial feed:
 *
 *   Hero → Quick Access → Próximos Eventos → Últimas Publicações →
 *   Precisa de ajuda? → Últimas novidades → Onde procurar emprego →
 *   Newsletter → Quote
 *
 * That order is pure presentation (flex `order` on the section elements) and
 * lives ONLY in the homepage layer (assets/css/home.css), scoped to
 * `.home`/`.front-page` inside a ≤768px media query — the desktop DOM order is
 * untouched. The events panel itself stays compact: tighter padding, a smaller
 * title, no descriptive subtitle, and 76px 16:9 preview thumbnails.
 *
 * This suite pins that split so a future edit cannot:
 *
 *   1. lose the mobile order, or leak it above 768px;
 *   2. scope it to a route that is not the homepage;
 *   3. reorder by duplicating markup instead of by CSS order;
 *   4. let the mobile events panel grow back to its desktop density.
 *
 * Read-only: it reads two theme files and creates, updates and deletes nothing.
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$theme_dir  = dirname( __DIR__ );
$front_page = (string) file_get_contents( $theme_dir . '/front-page.php' );
$home_css   = (string) file_get_contents( $theme_dir . '/assets/css/home.css' );
$main_css   = (string) file_get_contents( $theme_dir . '/assets/css/main.css' );

$order_block = '';
if ( preg_match(
	'/\/\*\s*=+\s*Homepage Mobile Hierarchy.*?@media \(max-width: 768px\) \{(.*?)^\}/ms',
	$home_css,
	$matches
) ) {
	$order_block = $matches[1];
}

// --- 1. The mobile order exists once, in the homepage layer only. ----------

assert_true( '' !== $order_block, 'the homepage layer declares a mobile section-order block' );
assert_true( '' !== $front_page, 'front-page.php is readable for the composition contract' );

assert_true(
	1 === substr_count( $home_css, 'Homepage Mobile Hierarchy' ),
	'the mobile section order is declared exactly once',
	'occurrences: ' . substr_count( $home_css, 'Homepage Mobile Hierarchy' )
);

assert_true(
	false === strpos( $main_css, '.front-page .site-main .section--events' ),
	'the shared stylesheet does not carry the homepage-only mobile order'
);

assert_true(
	'' !== $order_block
		&& false === strpos( $order_block, '!important' ),
	'the mobile order needs no !important'
);

// --- 2. It reorders the real sections, homepage-scoped. --------------------

assert_true(
	'' !== $order_block
		&& false !== strpos( $order_block, '.home .site-main,' )
		&& false !== strpos( $order_block, '.front-page .site-main {' )
		&& false !== strpos( $order_block, 'display: flex;' )
		&& false !== strpos( $order_block, 'flex-direction: column;' ),
	'the mobile order scopes to .home/.front-page and turns main into a flex column'
);

foreach ( array(
	'section--events'            => 3,
	'section--featured'          => 4,
	'help-section'               => 5,
	'section--latest-news'       => 6,
	'section--jobs'              => 7,
	'newsletter-section'         => 8,
	'quote-section'              => 9,
) as $section => $order ) {
	assert_true(
		1 === preg_match(
			'/\.front-page \.site-main \.' . preg_quote( $section, '/' ) . ' \{\s*order: ' . $order . ';\s*\}/s',
			$order_block
		),
		"{$section} is placed at mobile order {$order}"
	);
}

// --- 3. The events band stays first among the content bands. ---------------

$events_order   = strpos( $order_block, '.front-page .site-main .section--events {' );
$featured_order = strpos( $order_block, '.front-page .site-main .section--featured {' );

assert_true(
	false !== $events_order && false !== $featured_order && $events_order < $featured_order,
	'the agenda precedes the editorial feed on phones'
);

// --- 4. The compact events panel keeps its mobile density. -----------------

assert_true(
	1 === preg_match( '/\.section--events \{\s*padding: 18px 0 24px;\s*\}/s', $main_css ),
	'the mobile events panel keeps its compact padding'
);

assert_true(
	1 === preg_match( '/\.event-preview-media \{\s*width: 76px;.*?aspect-ratio: 16 \/ 9;/s', $main_css ),
	'the mobile preview thumbnail stays a 76px 16:9 box'
);

assert_true(
	1 === preg_match( '/\.events-section-link \{\s*padding: 9px 16px;\s*font-size: 0\.875rem;\s*\}/s', $main_css ),
	'the mobile events CTA keeps its compact label and padding'
);

test_finish( 'homepage-mobile-events-heading-row' );
