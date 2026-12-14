<?php
/**
 * Sponsor directory presentation contract.
 *
 * Proves that the enhanced directory is still presentation over the existing
 * sponsor model: featured data comes from the existing helper, the compact
 * showcase is rendered without a second carousel, and archive cards preserve
 * the canonical image and editorial fields.
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$theme_dir = get_template_directory();
$theme_functions = $theme_dir . '/functions.php';
if ( file_exists( $theme_functions ) ) {
	require_once $theme_functions;
}
$fixture_id = 0;

function sponsor_directory_flush_featured_cache() {
	if ( function_exists( 'conexao_flush_language_cache' ) ) {
		conexao_flush_language_cache( 'conexao_home_sponsors' );
	}
	delete_transient( 'conexao_home_sponsors' );
	delete_transient( 'conexao_home_sponsors_pt' );
	delete_transient( 'conexao_home_sponsors_en' );
}

function sponsor_directory_cleanup_fixture() {
	global $fixture_id;
	if ( $fixture_id && function_exists( 'wp_delete_post' ) ) {
		wp_delete_post( $fixture_id, true );
	}
	sponsor_directory_flush_featured_cache();
}
register_shutdown_function( 'sponsor_directory_cleanup_fixture' );

test_title( 'Sponsor directory — featured presentation' );
test_prerequisite_hint( 'bootstrap-ci-fixtures' );

test_require(
	post_type_exists( 'sponsor' ),
	'bootstrap-ci-fixtures',
	'the sponsor post type is registered'
);
test_require(
	function_exists( 'conexao_get_featured_sponsors' ),
	'theme',
	'the existing featured sponsor helper is loaded'
);

$archive_source = (string) file_get_contents( $theme_dir . '/archive.php' );
$part_source    = (string) file_get_contents( $theme_dir . '/template-parts/sponsor-featured-directory.php' );
$main_css       = (string) file_get_contents( $theme_dir . '/assets/css/main.css' );

assert_true(
	false !== strpos( $archive_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" ),
	'the sponsor archive includes the directory featured showcase'
);
assert_true(
	1 === substr_count( $archive_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" ),
	'the sponsor archive renders one featured showcase, not a second copy'
);
assert_true(
	false !== strpos( $part_source, 'conexao_get_featured_sponsors()' )
		&& false === strpos( $part_source, 'sponsors-carousel' ),
	'the directory showcase uses the existing helper without introducing another carousel engine'
);
assert_true(
	false !== strpos( $archive_source, "'_sponsor_featured'" )
		&& false !== strpos( $archive_source, 'conexao_sponsor_carousel_image' )
		&& false !== strpos( $archive_source, 'conexao_county' ),
	'archive cards use the existing featured flag, canonical responsive image helper and county taxonomy'
);
assert_true(
	false !== strpos( $main_css, '.sponsor-featured-directory' )
		&& false !== strpos( $main_css, 'object-fit: contain' )
		&& false !== strpos( $main_css, '@media (prefers-reduced-motion: reduce)' ),
	'directory presentation has a contained artwork frame and reduced-motion contract'
);

$fixture_id = wp_insert_post(
	array(
		'post_type'    => 'sponsor',
		'post_status'  => 'publish',
		'post_title'   => '[DIRECTORY PRESENTATION TEST] Featured Partner',
		'post_content' => 'A temporary featured sponsor for the directory presentation contract.',
	),
	true
);

test_require( ! is_wp_error( $fixture_id ) && $fixture_id, 'bootstrap-ci-fixtures', 'a temporary sponsor fixture can be created' );

if ( ! is_wp_error( $fixture_id ) && $fixture_id ) {
	$fixture_id = (int) $fixture_id;
	update_post_meta( $fixture_id, '_sponsor_featured', '1' );
	if ( function_exists( 'pll_set_post_language' ) ) {
		pll_set_post_language( $fixture_id, 'pt' );
	}
	sponsor_directory_flush_featured_cache();

	$featured = conexao_get_featured_sponsors();
	$fixture  = array_values(
		array_filter(
			$featured,
			static function ( $sponsor ) {
				return false !== strpos( (string) $sponsor['title'], '[DIRECTORY PRESENTATION TEST]' );
			}
		)
	);
	assert_true( 1 === count( $fixture ), 'the existing featured helper returns the flagged fixture exactly once' );

	ob_start();
	include $theme_dir . '/template-parts/sponsor-featured-directory.php';
	$markup = (string) ob_get_clean();
	assert_true( false !== strpos( $markup, 'sponsor-featured-directory' ), 'the directory showcase renders its accessible section' );
	assert_true( false !== strpos( $markup, '[DIRECTORY PRESENTATION TEST] Featured Partner' ), 'the showcase renders the helper-provided sponsor title' );
	assert_true( substr_count( $markup, 'sponsor-featured-directory-card' ) === count( $featured ), 'the showcase renders one compact card per helper result' );
	assert_true( false === strpos( $markup, 'data-sponsors-carousel' ), 'the directory showcase does not depend on JavaScript carousel markup' );
}

test_finish();
