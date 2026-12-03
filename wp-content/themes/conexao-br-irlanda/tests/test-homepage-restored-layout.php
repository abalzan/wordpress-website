<?php
/**
 * Homepage restored-layout contract (2026-12-01).
 *
 * The homepage was restored to the presentation the live site runs, after the
 * editorial redesign had moved that one route onto `editorial.css`. This suite
 * pins the restoration itself, so a later change cannot silently put the
 * homepage back on the editorial layer or lose a restored band:
 *
 *   1. Route scoping: `inc/assets.php` loads `home.css` for `is_front_page()`
 *      and `editorial.css` for every other route — exactly one each, and never
 *      both.
 *   2. `home.css` carries the restored blocks (hero · Featured Apoiadores
 *      composition, the mobile section hierarchy, and the footer/theme-control
 *      parity the shared footer needs).
 *   3. Section order matches the live reference: Hero → Acesso Rápido →
 *      Últimas Publicações → Precisa de ajuda? → Últimas novidades →
 *      Próximos Eventos → Onde procurar emprego → Quote.
 *   4. The redesign-only bands (`section--editorial`, `section--sponsors`) are
 *      gone, and so is the retired newsletter band: no call site, no part file
 *      and no homepage CSS (removed 2026-12-02).
 *   5. The dynamic data paths the restoration had to preserve are untouched:
 *      featured Apoiadores, featured publications, most-read, latest blog,
 *      upcoming events and the job resources.
 *
 * Read-only: it reads theme files and creates, updates and deletes nothing.
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$theme_dir  = dirname( __DIR__ );
$front_page = (string) file_get_contents( $theme_dir . '/front-page.php' );
$home_css   = (string) file_get_contents( $theme_dir . '/assets/css/home.css' );
$assets_php = (string) file_get_contents( $theme_dir . '/inc/assets.php' );

// --- 1. One visual layer per route. ----------------------------------------

assert_true(
	1 === substr_count( $assets_php, "wp_enqueue_style( 'conexao-home'" )
	&& 1 === substr_count( $assets_php, "wp_enqueue_style( 'conexao-editorial'" ),
	'inc/assets.php enqueues exactly one homepage layer and one editorial layer'
);

assert_true(
	1 === preg_match(
		'/if \( is_front_page\(\) \) \{\s*wp_enqueue_style\( \'conexao-home\',.*?\} else \{\s*wp_enqueue_style\( \'conexao-editorial\',/s',
		$assets_php
	),
	'the homepage layer is route-scoped by is_front_page() and editorial covers the rest'
);

assert_true(
	false === strpos( $assets_php, "'conexao-home', CONEXAO_THEME_URI . '/assets/css/home.css', array(), " ),
	'the homepage layer depends on dark-mode.css so its dark rules land last'
);

// --- 2. home.css carries the restored presentation. ------------------------

foreach ( array(
	'.hero-content--with-sponsors {' => 'the two-column hero composition',
	'.hero-sponsors {'            => 'the Featured Apoiadores panel',
	'.footer-theme {'             => 'the footer theme control',
) as $selector => $label ) {
	assert_true(
		false !== strpos( $home_css, $selector ),
		"home.css restores {$label}",
		'selector: ' . $selector
	);
}

assert_true(
	false !== strpos( $home_css, '@media (max-width: 768px)' )
	&& false !== strpos( $home_css, '.front-page .site-main .quote-section {' ),
	'home.css restores the mobile section hierarchy'
);

// --- 3. Section order matches the live reference. --------------------------

$anchors = array(
	'hero'        => '<section class="hero-section"',
	'quick'       => '<section class="quick-access-section"',
	'featured'    => '<section class="section section--featured"',
	'help'        => '<section class="help-section"',
	'latest'      => 'section--latest-news"',
	'events'      => '<section class="section section--events"',
	'jobs'        => 'section--jobs"',
	'quote'       => "get_template_part( 'template-parts/quote-section' )",
);

$positions = array();
foreach ( $anchors as $key => $needle ) {
	$positions[ $key ] = strpos( $front_page, $needle );
	assert_true( false !== $positions[ $key ], "the homepage renders the {$key} band", 'needle: ' . $needle );
}

$previous = -1;
foreach ( $positions as $key => $position ) {
	assert_true(
		false !== $position && $position > $previous,
		"{$key} follows the previous band in the restored order"
	);
	$previous = false === $position ? $previous : $position;
}

// --- 4. Redesign-only bands and the retired newsletter band are gone. ------

assert_true(
	false === strpos( $front_page, 'section--editorial' )
	&& false === strpos( $front_page, 'section--sponsors' ),
	'the redesign-only editorial and sponsor bands are gone'
);

assert_true(
	1 === substr_count( $front_page, "get_template_part( 'template-parts/quote-section' )" ),
	'the quote section is rendered exactly once, closing the homepage'
);

// The retired newsletter band (removed 2026-12-02): no call site, no part file
// and no homepage CSS. An assertion, not prose: a future re-introduction has to
// update this contract on purpose instead of drifting back in.
assert_true(
	false === strpos( $front_page, 'newsletter-section' )
	&& ! is_file( $theme_dir . '/template-parts/newsletter-section.php' )
	&& false === strpos( $home_css, 'newsletter' ),
	'the retired newsletter band leaves no markup, no part file and no homepage CSS',
	'call site: ' . substr_count( $front_page, 'newsletter-section' )
		. ', part file: ' . ( is_file( $theme_dir . '/template-parts/newsletter-section.php' ) ? 'present' : 'absent' )
		. ', home.css mentions: ' . substr_count( $home_css, 'newsletter' )
);

// --- 5. Dynamic data paths are untouched. ---------------------------------

foreach ( array(
	"post_type'           => array( 'guide', 'post' )" => 'featured publications',
	'conexao_popular_posts( 5 )'                      => 'most-read ranking',
	'conexao_latest_blog_posts( 3 )'                  => 'latest blog posts',
	'conexao_event_upcoming_ids()'                    => 'upcoming events',
	"get_template_part( 'template-parts/job-resources', 'preview' )" => 'job resources',
	"get_template_part( 'template-parts/featured-sponsors' )"        => 'featured Apoiadores',
) as $needle => $label ) {
	assert_true(
		false !== strpos( $front_page, $needle ),
		"the homepage still resolves {$label} dynamically",
		'needle: ' . $needle
	);
}

assert_true(
	false !== strpos( $front_page, '<span>Irlanda</span>' )
	&& false !== strpos( $front_page, "esc_html_e( 'Portal da Comunidade Brasileira', 'conexao-br-irlanda' )" ),
	'the hero keeps the reference copy (tagline with the accent span and the community badge)'
);

test_finish( 'homepage-restored-layout' );
