<?php
/**
 * Contract suite — ONE shared header on every route.
 *
 * The header is shared chrome: `header.php` is the only markup source and every
 * template reaches it through `get_header()`, so `.main-header` must look and
 * behave identically on the homepage, on every archive, on every single and on
 * every static page.
 *
 * The defect this suite pins (found 2026-12-02): the markup was already shared,
 * but `inc/assets.php` loads exactly one ROUTE-SCOPED presentation layer LAST —
 * `home.css` on the front page, `editorial.css` on every other route — and
 * `editorial.css` re-declared the shared header. Because it loaded last, the
 * header on every non-front-page route had a different row height (76/64/60px vs
 * the homepage's 80px), a different container width (1240px vs 1200px, moving
 * the logo 20px), a different logo box (12/5 vs 3/2 → 115px vs 72px wide), a
 * different navigation type scale (15px vs 14px) and spacing, a pill search, and
 * a different mobile control order (hamburger last instead of first).
 *
 * The fix deleted the header restyle from the route layer instead of adding
 * per-page overrides, and made `header-nav.css` the single owner. This suite
 * fails if:
 *
 *   1. a route/page layer grows a header rule again (the actual regression),
 *   2. a second header markup source appears (a second `<header id="masthead">`,
 *      a template that stops calling `get_header()`, a duplicated drawer),
 *   3. the header row stops reading the route-independent container width,
 *   4. the no-JS dark logo fallback drifts back into a route-scoped file,
 *   5. the theme control returns to the header, or
 *   6. a header action (search, CTA, language switcher) is duplicated/dropped.
 *
 * Read-only: creates nothing, mutates nothing, contacts nothing.
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

/**
 * Read a theme source file once.
 *
 * @param string $rel Path relative to the theme root.
 * @return string
 */
function conexao_header_shared_source( $rel ) {
	static $cache = array();
	if ( ! isset( $cache[ $rel ] ) ) {
		$path           = dirname( __DIR__ ) . '/' . $rel;
		$cache[ $rel ] = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
	}
	return $cache[ $rel ];
}

/**
 * Strip CSS comments, so prose about the header is never mistaken for a rule.
 *
 * @param string $css Stylesheet source.
 * @return string
 */
function conexao_header_shared_strip_comments( $css ) {
	return (string) preg_replace( '#/\*.*?\*/#s', '', $css );
}

/**
 * The header class tokens no route-scoped or page-specific layer may declare.
 *
 * @return string[]
 */
function conexao_header_shared_tokens() {
	return array(
		'.main-header',
		'.site-header',
		'.primary-navigation',
		'.primary-menu',
		'.header-actions',
		'.header-search',
		'.header-cta',
		'.mobile-menu-toggle',
		'.mobile-menu',
		'.site-logo',
		'.language-switcher',
		'.nav-link',
	);
}

/**
 * Tokens found in a stylesheet (comments removed).
 *
 * @param string $rel Path relative to the theme root.
 * @return string[]
 */
function conexao_header_shared_found_tokens( $rel ) {
	$css   = conexao_header_shared_strip_comments( conexao_header_shared_source( $rel ) );
	$found = array();
	foreach ( conexao_header_shared_tokens() as $token ) {
		if ( false !== strpos( $css, $token ) ) {
			$found[] = $token;
		}
	}
	return $found;
}

test_title( 'Shared header — one implementation, one owner, on every route' );

// ---------------------------------------------------------------------------
// 1. Route-scoped layers own NO header rule (the regression this pins).
// ---------------------------------------------------------------------------
$route_layers = array(
	'assets/css/editorial.css' => 'the editorial layer (every route except the front page)',
	'assets/css/home.css'      => 'the restored homepage layer (front page)',
	'assets/css/leisure.css'   => 'the Lazer layer',
	'assets/css/sponsor.css'   => 'the Parceiro layer',
);

foreach ( $route_layers as $rel => $label ) {
	$source = conexao_header_shared_source( $rel );
	assert_true( '' !== $source, $label . ' is readable (' . $rel . ')' );

	$found = conexao_header_shared_found_tokens( $rel );
	assert_true(
		array() === $found,
		$label . ' declares no shared-header selector (found: ' . ( $found ? implode( ', ', $found ) : 'none' ) . ')'
	);
}

// The editorial layer may still own the CONTENT container (that is its job);
// what it may not own is the header. Pin the boundary explicitly, so a future
// "helpful" header rule cannot hide behind the container exception.
$editorial_css = conexao_header_shared_strip_comments( conexao_header_shared_source( 'assets/css/editorial.css' ) );
assert_true(
	false !== strpos( $editorial_css, '.site-container {' ),
	'editorial.css still owns its wider content container (.site-container)'
);
assert_true(
	false === strpos( $editorial_css, '.main-header .site-container' ),
	'editorial.css does not re-declare the header row container'
);

// ---------------------------------------------------------------------------
// 2. One markup source, and every page template reaches it.
// ---------------------------------------------------------------------------
$header_php = conexao_header_shared_source( 'header.php' );
assert_true( '' !== $header_php, 'header.php is readable' );

$theme_root      = dirname( __DIR__ );
$markup_owners   = array();
$template_files  = glob( $theme_root . '/*.php' );
$template_files  = array_merge( $template_files, glob( $theme_root . '/template-parts/*.php' ) );
$template_files  = array_merge( $template_files, glob( $theme_root . '/inc/*.php' ) );
$template_files  = array_merge( $template_files, glob( $theme_root . '/inc/*/*.php' ) );

foreach ( $template_files as $file ) {
	$contents = (string) file_get_contents( $file );
	if ( false !== strpos( $contents, 'class="main-header"' ) || false !== strpos( $contents, 'id="mobile-menu"' ) ) {
		$markup_owners[] = str_replace( $theme_root . '/', '', $file );
	}
}
assert_true(
	array( 'header.php' ) === $markup_owners,
	'exactly one file renders the header row and the drawer (header.php): ' . implode( ', ', $markup_owners )
);

$page_templates = array(
	'front-page.php',
	'home.php',
	'archive.php',
	'index.php',
	'page.php',
	'single.php',
	'search.php',
	'404.php',
	'single-leisure.php',
	'single-sponsor.php',
	'page-landing.php',
	'page-empregos.php',
	'page-commemorative-landing.php',
);
$without_header = array();
foreach ( $page_templates as $template ) {
	$contents = conexao_header_shared_source( $template );
	if ( '' === $contents || false === strpos( $contents, 'get_header(' ) ) {
		$without_header[] = $template;
	}
}
assert_true(
	array() === $without_header,
	'every page template renders the shared header through get_header() (missing: ' . ( $without_header ? implode( ', ', $without_header ) : 'none' ) . ')'
);

// ---------------------------------------------------------------------------
// 3. The header row keeps the route-independent container geometry.
// ---------------------------------------------------------------------------
$main_css       = conexao_header_shared_source( 'assets/css/main.css' );
$header_nav_css = conexao_header_shared_strip_comments( conexao_header_shared_source( 'assets/css/header-nav.css' ) );

assert_true(
	1 === substr_count( $main_css, '--conexao-container-base:' ),
	'main.css declares --conexao-container-base exactly once (the single source of the 1200px value)'
);
assert_true(
	false !== strpos( $main_css, '--conexao-container-base: 1200px;' ),
	'--conexao-container-base is the 1200px canonical container width'
);
assert_true(
	false !== strpos( $main_css, '--conexao-container: var(--conexao-container-base);' ),
	'--conexao-container is derived from the base token, so the literal exists once'
);
assert_true(
	1 === substr_count( $header_nav_css, 'var(--conexao-container-base' ),
	'header-nav.css pins the header row to --conexao-container-base'
);
assert_true(
	false !== strpos( $header_nav_css, "width: min(var(--conexao-container-base, 1200px), calc(100% - 48px));" ),
	'the desktop header row uses the canonical 1200px container with the 48px gutter'
);
assert_true(
	1 === substr_count( $header_nav_css, 'width: min(100%, calc(100% - 32px));' ),
	'the mobile header row uses the canonical 32px gutter'
);

// ---------------------------------------------------------------------------
// 4. The no-JS dark logo fallback lives with the shared header.
// ---------------------------------------------------------------------------
assert_true(
	false !== strpos( $header_nav_css, ':root:not([data-theme]) .site-header .site-logo-img--dark' ),
	'header-nav.css carries the no-JS dark logo fallback for every route'
);
assert_true(
	false !== strpos( $header_nav_css, '@media (prefers-color-scheme: dark)' ),
	'the fallback is scoped to the OS preference'
);

// ---------------------------------------------------------------------------
// 5. The theme control stays in the footer — never in the header.
// ---------------------------------------------------------------------------
$footer_php = conexao_header_shared_source( 'footer.php' );
assert_true(
	false === strpos( $header_php, 'class="theme-toggle"' ),
	'header.php renders no theme toggle'
);
assert_true(
	1 === substr_count( $footer_php, 'class="theme-toggle"' ),
	'footer.php renders exactly one theme toggle'
);

// ---------------------------------------------------------------------------
// 6. Every header action still exists exactly once (no duplicates, no drops).
// ---------------------------------------------------------------------------
$actions = array(
	'class="header-search"'            => 'the desktop search',
	'class="search-field"'             => 'the search field',
	'class="header-cta"'               => 'the full-text "Anuncie Aqui" CTA',
	'class="header-cta-compact"'       => 'the compact mobile "Anuncie Aqui" CTA',
	'class="mobile-menu-cta"'          => 'the drawer "Anuncie Aqui" CTA',
	'class="mobile-menu-search-field"' => 'the drawer search field',
	'class="mobile-menu-toggle"'       => 'the hamburger toggle',
);
foreach ( $actions as $needle => $label ) {
	assert_true(
		1 === substr_count( $header_php, $needle ),
		'header.php renders ' . $label . ' exactly once'
	);
}

// `name="s"` is the WordPress search parameter: one per search form, and there
// are exactly two forms (the inline header search and the drawer search).
assert_true(
	2 === substr_count( $header_php, 'name="s"' ),
	'both search forms post the WordPress search parameter s'
);
assert_true(
	1 === substr_count( $header_php, "'primary-menu'" ),
	'the primary menu id is declared once (the drawer reuses the same menu location)'
);

// Both language-switcher instances (desktop + compact mobile) come from the one
// shared renderer, and the CTA destination stays the language-aware /anuncie/.
assert_true(
	2 === substr_count( $header_php, 'conexao_language_switcher( array(' ),
	'header.php renders the language switcher twice (desktop + mobile context) through the shared renderer'
);
assert_true(
	false !== strpos( $header_php, "array( 'context' => 'desktop' )" ) && false !== strpos( $header_php, "array( 'context' => 'mobile' )" ),
	'both language-switcher contexts are requested'
);
assert_true(
	3 === substr_count( $header_php, "conexao_lang_url( '/anuncie/' )" ),
	'all three "Anuncie Aqui" instances use the language-aware destination'
);

// ---------------------------------------------------------------------------
// 7. The header is loaded on every route (never route-guarded).
// ---------------------------------------------------------------------------
$assets_php = conexao_header_shared_source( 'inc/assets.php' );
assert_true(
	1 === substr_count( $assets_php, "wp_enqueue_style( 'conexao-header-nav'" ),
	'inc/assets.php enqueues header-nav.css exactly once'
);

// ---------------------------------------------------------------------------
// 8. The header still follows the theme, in both modes.
// ---------------------------------------------------------------------------
$dark_mode_css = conexao_header_shared_strip_comments( conexao_header_shared_source( 'assets/css/dark-mode.css' ) );
assert_true(
	false !== strpos( $dark_mode_css, '[data-theme="dark"] .site-header' ),
	'dark-mode.css still themes the shared header (the header follows the theme, not a route)'
);
assert_true(
	false !== strpos( $dark_mode_css, '[data-theme="dark"] .site-header .site-logo-img--dark' ),
	'dark-mode.css still swaps the header logo asset'
);

test_finish( 'header-shared-consistency' );

