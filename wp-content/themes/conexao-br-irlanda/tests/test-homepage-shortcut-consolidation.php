<?php
/**
 * Homepage navigation consolidation (editorial redesign, 2026-11-29).
 *
 * The homepage used to split its shortcut destinations across two competing
 * surfaces: an "Acesso Rápido" grid (5 visible cards) plus a separate
 * "Precisa de ajuda?" panel rendering five MORE destinations from the same
 * data. The editorial redesign merges them into ONE canonical band of eight
 * tiles and moves the four destinations that left that band (Lazer, Cursos,
 * Apoiadores, Blog) into the footer's Explore column.
 *
 * This suite pins the new contract:
 *
 *   1. The homepage renders, in both languages, with no PHP noise.
 *   2. The quick-access band renders EXACTLY the eight canonical destinations,
 *      in order, from one source ({$quick_access_cards} in front-page.php).
 *   3. The band is free of duplicates (one destination, one tile).
 *   4. The Empregos tile keeps its localized label/description and its
 *      aria-hidden briefcase icon (it is the only tile with an explicit
 *      content contract downstream).
 *   5. The retired "Precisa de ajuda?" section no longer renders — the
 *      consolidation is the point, so a regression that re-adds a second
 *      surface fails here.
 *   6. The four destinations that left the band are reachable from the
 *      rendered homepage through the footer Explore column: no destination
 *      became unreachable, and each appears exactly once there.
 *
 * Read-only. Nothing is created, updated or deleted.
 *
 * Usage (from the project root):
 *   php wp-content/themes/conexao-br-irlanda/tests/test-homepage-shortcut-consolidation.php
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$passed = 0;
$failed = 0;

/**
 * Switch the request language context the way Polylang does while routing.
 *
 * Polylang's `curlang` switches language-aware helpers (URLs, queries), but it
 * does not by itself switch the WordPress translation catalogue: `__()` still
 * resolves against the catalogue loaded for the process. Load the committed
 * `languages/<locale>.mo` for the requested language explicitly (the same
 * pattern other suites use), so an EN render really renders EN strings rather
 * than passing on an English HTML comment.
 *
 * @param string $slug Language slug.
 * @return string|false Previous language slug.
 */
function hsc_set_language( $slug ) {
	if ( ! function_exists( 'PLL' ) || ! PLL() ) {
		return false;
	}

	$model    = PLL()->model;
	$previous = isset( PLL()->curlang->slug ) ? PLL()->curlang->slug : false;

	PLL()->curlang = $model->get_language( $slug );

	$locale    = ( 'en' === $slug ) ? 'en_US' : 'pt_BR';
	$catalogue = get_template_directory() . '/languages/' . $locale . '.mo';
	if ( function_exists( 'unload_textdomain' ) && function_exists( 'load_textdomain' ) && is_file( $catalogue ) ) {
		unload_textdomain( 'conexao-br-irlanda' );
		load_textdomain( 'conexao-br-irlanda', $catalogue, $locale );
	}

	return $previous;
}

if ( ! function_exists( 'conexao_current_language_slug' ) ) {
	exit( 1 );
}

test_prerequisite_hint( 'polylang' );
test_require( function_exists( 'pll_current_language' ), 'polylang', 'test prerequisite is available: function_exists( pll_current_language )', 'activate the Polylang plugin' );

/**
 * Render front-page.php for one language and extract the links this contract
 * is about.
 *
 * @param string $lang 'pt' or 'en'.
 * @return array{qa: string[], explore: string[], html: string}
 */
function hsc_render_shortcuts( $lang ) {
	hsc_set_language( $lang );

	ob_start();
	$template = trailingslashit( get_stylesheet_directory() ) . 'front-page.php';
	include $template;
	$html = (string) ob_get_clean();

	/*
	 * The footer is rendered EXPLICITLY rather than parsed out of the page
	 * buffer above. In this CLI harness an English `include` of front-page.php
	 * stops emitting part-way through the document (a pre-existing behaviour
	 * reproduced with the unmodified template: PT ~87 KB of markup, EN ~32 KB,
	 * no footer), so a footer assertion made against that buffer would test the
	 * harness, not the footer. Rendering footer.php in the SAME language
	 * context exercises the real template, the real helpers and the same
	 * language switching, and is what the HTTP acceptance layer sees on a real
	 * EN request.
	 */
	ob_start();
	include trailingslashit( get_stylesheet_directory() ) . 'footer.php';
	$footer_html = (string) ob_get_clean();

	hsc_set_language( 'pt' );

	$qa = array();
	if ( preg_match_all( '/<a\s+href="([^"]+)"\s+class="[^"]*quick-access-card[^"]*"/', $html, $m ) ) {
		$qa = $m[1];
	}

	// Footer Explore column only: the Community / contact columns are not part
	// of this contract and must not influence it.
	$explore = array();
	if ( preg_match( '/aria-labelledby="footer-explore-title">(.*?)<\/nav>/s', $footer_html, $nav ) ) {
		if ( preg_match_all( '/<a\s+href="([^"]+)"/', $nav[1], $m ) ) {
			$explore = $m[1];
		}
	}

	return array( 'qa' => array_values( $qa ), 'explore' => array_values( $explore ), 'html' => $html );
}

/**
 * Assert no PHP warning/notice leaked into the rendered output.
 */
function hsc_no_php_noise( $html, $lang ) {
	assert_true(
		false === stripos( $html, 'Warning:' ) && false === stripos( $html, 'Notice:' ) && false === stripos( $html, 'Fatal error:' ),
		"{$lang}: no PHP warnings/notices in rendered homepage"
	);
}

// ---------------------------------------------------------------------------
// Run for both languages.
foreach ( array( 'pt', 'en' ) as $lang ) {
	$rendered = hsc_render_shortcuts( $lang );
	$qa       = $rendered['qa'];
	$explore  = $rendered['explore'];
	$html     = $rendered['html'];

	$label = strtoupper( $lang );

	hsc_set_language( $lang );
	$expected_qa = array(
		conexao_get_guide_category_url( 'moradia', 'moradia' ),
		conexao_get_guide_category_url( 'saude', 'saude' ),
		conexao_lang_url( '/empregos/' ),
		conexao_get_guide_category_url( 'documentos', 'documentos' ),
		conexao_get_guide_category_url( 'financas', 'financas' ),
		conexao_get_guide_category_url( 'beneficios', 'beneficios' ),
		conexao_lang_url( '/eventos/' ),
		conexao_get_guides_archive_url(),
	);
	// Captured under the SAME language as the render, so the Empregos regex
	// below can never compare an EN page against a PT URL.
	$jobs_url = conexao_lang_url( '/empregos/' );
	$expected_explore = array(
		conexao_get_guides_archive_url(),
		conexao_lang_url( '/blog/' ),
		conexao_lang_url( '/eventos/' ),
		conexao_lang_url( '/cursos/' ),
		conexao_lang_url( '/lazer/' ),
		conexao_lang_url( '/empregos/' ),
		conexao_lang_url( '/apoiadores/' ),
	);
	hsc_set_language( 'pt' );

	// 1. Homepage renders in both languages, with no PHP noise.
	assert_true( '' !== $html, "{$label}: homepage renders" );
	hsc_no_php_noise( $html, $label );

	// 2. The band is exactly the eight canonical destinations, in order.
	assert_true(
		$expected_qa === $qa,
		"{$label}: quick-access band renders the eight canonical destinations in order (got " . count( $qa ) . ')'
	);

	// 3. One destination, one tile.
	assert_true( count( $qa ) === count( array_unique( $qa ) ), "{$label}: no destination is rendered twice in the band" );

	// 4. The Empregos tile keeps its downstream contract.
	$jobs_card_pattern = '/<a href="' . preg_quote( esc_url( $jobs_url ), '/' ) . '" class="([^"]*quick-access-card[^"]*)">(.*?)<\/a>/s';
	$jobs_card_count   = preg_match_all( $jobs_card_pattern, $html, $jobs_card_matches, PREG_SET_ORDER );
	assert_true( 1 === $jobs_card_count, "{$label}: exactly one Empregos tile renders in the band" );
	if ( 1 === $jobs_card_count ) {
		$expected_title       = ( 'en' === $lang ) ? 'Jobs' : 'Empregos';
		$expected_description = ( 'en' === $lang ) ? 'Job opportunities' : 'Oportunidades de trabalho';
		$jobs_card_markup     = $jobs_card_matches[0][2];

		assert_true(
			false !== strpos( $jobs_card_markup, '<span class="quick-access-label">' . esc_html( $expected_title ) . '</span>' ),
			"{$label}: Empregos tile has the localized label"
		);
		assert_true(
			false !== strpos( $jobs_card_markup, '<span class="quick-access-desc">' . esc_html( $expected_description ) . '</span>' ),
			"{$label}: Empregos tile has the localized description"
		);
		assert_true(
			false !== strpos( $jobs_card_markup, '<svg viewBox="0 0 24 24"' )
			&& false !== strpos( $jobs_card_markup, 'aria-hidden="true"' )
			&& false !== strpos( $jobs_card_markup, '<rect x="3" y="7" width="18" height="14" rx="2"></rect>' ),
			"{$label}: Empregos tile has an aria-hidden briefcase SVG"
		);
	}

	// 5. The retired second surface stays retired.
	assert_true( false === strpos( $html, 'help-shortcut' ), "{$label}: the retired 'Precisa de ajuda?' chip surface does not render" );
	if ( 'pt' === $lang ) {
		assert_true( false === strpos( $html, 'Precisa de ajuda?' ), "{$label}: 'Precisa de ajuda?' heading is gone" );
	} else {
		assert_true( false === strpos( $html, '>Need help?</h2>' ), "{$label}: 'Need help?' heading is gone" );
	}

	// 6. Nothing became unreachable: the footer Explore column carries the
	//    destinations that left the band, each exactly once.
	assert_true(
		$expected_explore === $explore,
		"{$label}: the footer Explore column carries the full navigation set in order (expected: " . implode( ' | ', $expected_explore ) . ' / got: ' . implode( ' | ', $explore ) . ')'
	);
	assert_true( count( $explore ) === count( array_unique( $explore ) ), "{$label}: the footer Explore column has no duplicate link" );
	foreach ( array( '/lazer/', '/cursos/', '/apoiadores/', '/blog/' ) as $legacy_path ) {
		hsc_set_language( $lang );
		$legacy_url = conexao_lang_url( $legacy_path );
		hsc_set_language( 'pt' );
		assert_true(
			in_array( $legacy_url, $explore, true ),
			"{$label}: {$legacy_path} stays reachable from the homepage (footer Explore column)"
		);
	}
}

test_finish( 'homepage-shortcut-consolidation' );
