<?php
/**
 * New Year five-chapter landing and homepage band contract.
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_title( 'New Year signature experience' );

/**
 * Render a theme template part with supplied args.
 *
 * @param string $template Theme-relative template path.
 * @param array  $args Template args.
 * @return string
 */
function conexao_new_year_test_render( $template, array $args ) {
	ob_start();
	get_template_part( $template, null, $args );

	return (string) ob_get_clean();
}

function conexao_new_year_test_english_locale() {
	return 'en_US';
}

function conexao_new_year_test_portuguese_locale() {
	return 'pt_BR';
}

$ce_package = conexao_commemorative_package( 'new_year' );

test_require( null !== $ce_package, 'the theme is active', 'the New Year package is registered' );

$ce_landing = conexao_new_year_test_render(
	'template-parts/commemorative/new_year/landing',
	array( 'ce' => array( 'package' => $ce_package ) )
);

test_section( 'Five complete chapters render without an active-event object' );

foreach ( array( 'ch1', 'ch2', 'ch3', 'ch4', 'ch5' ) as $ce_chapter ) {
	assert_contains( 'id="ce-new-year-' . $ce_chapter . '-title"', $ce_landing, $ce_chapter . ' heading is present' );
}
assert_contains( 'data-ce-shared-light', $ce_landing, 'the Shared Light ships in the landing markup' );
assert_contains( 'data-ce-shared-light-button', $ce_landing, 'the interaction button is server-rendered' );
assert_contains( 'hidden', $ce_landing, 'the interaction button starts hidden until JavaScript upgrades it' );
assert_contains( 'Que o próximo capítulo seja escrito juntos.', $ce_landing, 'the PT static message is available without JavaScript' );
assert_contains( 'new_year-postcard-1120.webp', $ce_landing, 'the approved postcard artwork is used' );

preg_match_all( '/\bid="([^"]+)"/', $ce_landing, $ce_ids );
assert_equals( count( $ce_ids[1] ), count( array_unique( $ce_ids[1] ) ), 'landing markup contains no duplicate IDs' );

add_filter( 'conexao_current_locale', 'conexao_new_year_test_english_locale' );
$ce_landing_en = conexao_new_year_test_render(
	'template-parts/commemorative/new_year/landing',
	array( 'ce' => array( 'package' => $ce_package ) )
);
remove_filter( 'conexao_current_locale', 'conexao_new_year_test_english_locale' );

assert_contains( 'One night, two cities', $ce_landing_en, 'the English chapter copy renders' );
assert_contains( 'May the next chapter be written together.', $ce_landing_en, 'the English static fallback message renders' );
assert_not_contains( 'Capítulo 1', $ce_landing_en, 'Portuguese chapter copy does not leak into English' );

test_section( 'Homepage welcome is localized and has no post-dismissal band' );

$ce_event = (object) array(
	'heading'    => '',
	'subheading' => '',
	'cta_url'    => home_url( '/eventos/' ),
	'cta_label'  => 'Event override',
);
add_filter( 'conexao_current_locale', 'conexao_new_year_test_portuguese_locale' );
$ce_hero = conexao_new_year_test_render(
	'template-parts/commemorative/new_year/hero',
	array( 'ce' => array( 'event' => $ce_event ) )
);
remove_filter( 'conexao_current_locale', 'conexao_new_year_test_portuguese_locale' );

assert_not_contains( 'data-ce-welcome-band', $ce_hero, 'the post-dismissal homepage band is not rendered' );
assert_not_contains( 'ce-new-year-welcome__band', $ce_hero, 'no compact band markup remains in the welcome' );
assert_equals( 1, substr_count( $ce_hero, '<dialog' ), 'the welcome does not add a second popup' );
assert_contains( 'Dois países, um novo começo', $ce_hero, 'the PT welcome heading is exact' );
assert_contains( 'new_year-hero-1200.webp', $ce_hero, 'the welcome uses the approved hero artwork' );
assert_contains( 'href="' . esc_url( $ce_event->cta_url ) . '"', $ce_hero, 'the welcome keeps the event-specific CTA destination' );
$ce_css = (string) file_get_contents( get_template_directory() . '/assets/css/presentations/new_year.css' );
assert_not_contains( '.ce-new-year-welcome__band', $ce_css, 'the removed band has no stylesheet rules' );
assert_not_contains( ':root[data-ce-welcome-state="dismissed"] .ce-new-year-welcome[data-ce-welcome] .ce-new-year-welcome__band', $ce_css, 'the dismissed state does not reveal a band' );

add_filter( 'conexao_current_locale', 'conexao_new_year_test_english_locale' );
$ce_hero_en = conexao_new_year_test_render(
	'template-parts/commemorative/new_year/hero',
	array( 'ce' => array( 'event' => $ce_event ) )
);
remove_filter( 'conexao_current_locale', 'conexao_new_year_test_english_locale' );
assert_contains( 'Two countries, one new beginning', $ce_hero_en, 'the English welcome heading is exact' );
assert_not_contains( 'data-ce-welcome-band', $ce_hero_en, 'the English welcome has no post-dismissal band' );

conexao_commemorative_flush_plan();
test_finish( 'commemorative-new-year-journey' );
