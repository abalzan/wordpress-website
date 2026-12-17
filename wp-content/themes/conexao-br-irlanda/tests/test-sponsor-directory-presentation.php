<?php
/**
 * Sponsor directory presentation contract.
 *
 * Proves that the reusable showcase stays presentation over the existing
 * sponsor model: all published data uses the archive ordering, the component
 * is placed once below the six target headers, and /apoiadores/ does not get a
 * second showcase.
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

function sponsor_directory_cleanup_fixture() {
	global $fixture_id;
	if ( $fixture_id && function_exists( 'wp_delete_post' ) ) {
		wp_delete_post( $fixture_id, true );
	}
}
register_shutdown_function( 'sponsor_directory_cleanup_fixture' );

test_title( 'Sponsor directory — shared placement and complete presentation' );
test_prerequisite_hint( 'bootstrap-ci-fixtures' );

test_require(
	post_type_exists( 'sponsor' ),
	'bootstrap-ci-fixtures',
	'the sponsor post type is registered'
);
test_require(
	function_exists( 'conexao_get_directory_sponsors' ),
	'theme',
	'the existing ordered sponsor directory helper is loaded'
);

$archive_source = (string) file_get_contents( $theme_dir . '/archive.php' );
$home_source    = (string) file_get_contents( $theme_dir . '/home.php' );
$jobs_source    = (string) file_get_contents( $theme_dir . '/page-empregos.php' );
$part_source    = (string) file_get_contents( $theme_dir . '/template-parts/sponsor-featured-directory.php' );
$main_css       = (string) file_get_contents( $theme_dir . '/assets/css/main.css' );

assert_true(
	false !== strpos( $archive_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" ),
	'the shared archive template includes the directory showcase for target archives'
);
assert_true(
	1 === substr_count( $archive_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" ),
	'the shared archive template has one showcase call site, not a duplicate copy'
);
assert_true(
	false === strpos( $archive_source, '<?php if ( $is_sponsor_archive ) :' )
		&& false !== strpos( $home_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" )
		&& false !== strpos( $jobs_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" ),
	'the showcase is not rendered on /apoiadores/ and is wired to Blog and Empregos'
);
assert_true(
	false !== strpos( $part_source, 'conexao_get_directory_sponsors()' )
		&& false === strpos( $part_source, 'conexao_get_featured_sponsors()' )
		&& false === strpos( $part_source, 'sponsors-carousel' )
		&& false === strpos( $part_source, 'Reconhecimento à comunidade' )
		&& false === strpos( $part_source, 'Parceiros em destaque' )
		&& false === strpos( $part_source, 'Juntos, fortalecemos nossa comunidade.' ),
	'the directory showcase uses the complete helper without introducing another carousel or heading copy'
);
assert_true(
	strpos( $archive_source, "get_template_part( 'template-parts/archive', 'header'" )
		< strpos( $archive_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" )
		&& strpos( $archive_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" )
		< strpos( $archive_source, 'get_template_part( \'template-parts/\' . $archive_filters, \'filters\' )' ),
	'the archive source orders header, showcase, then existing filters'
);
assert_true(
	strpos( $home_source, "get_template_part( 'template-parts/archive', 'header'" )
		< strpos( $home_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" )
		&& strpos( $jobs_source, '</header>' )
		< strpos( $jobs_source, "get_template_part( 'template-parts/sponsor-featured-directory' );" ),
	'Blog and Empregos place the showcase after their page header'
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
		'post_title'   => '[DIRECTORY PRESENTATION TEST] Complete Partner',
		'post_content' => 'A temporary published sponsor without the featured flag.',
	),
	true
);

test_require( ! is_wp_error( $fixture_id ) && $fixture_id, 'bootstrap-ci-fixtures', 'a temporary sponsor fixture can be created' );

if ( ! is_wp_error( $fixture_id ) && $fixture_id ) {
	$fixture_id = (int) $fixture_id;
	if ( function_exists( 'pll_set_post_language' ) ) {
		pll_set_post_language( $fixture_id, 'pt' );
	}

	$directory = conexao_get_directory_sponsors();
	$fixture   = array_values(
		array_filter(
			$directory,
			static function ( $sponsor ) {
				return false !== strpos( (string) $sponsor['title'], '[DIRECTORY PRESENTATION TEST]' )
					&& empty( $sponsor['is_featured'] );
			}
		)
	);
	assert_true( 1 === count( $fixture ), 'the complete helper returns an unfeatured published sponsor exactly once' );

	ob_start();
	include $theme_dir . '/template-parts/sponsor-featured-directory.php';
	$markup = (string) ob_get_clean();
	assert_true( false !== strpos( $markup, 'sponsor-featured-directory' ), 'the directory showcase renders its accessible section' );
	assert_true( false !== strpos( $markup, '[DIRECTORY PRESENTATION TEST] Complete Partner' ), 'the showcase renders an unfeatured published sponsor title' );
	assert_true( substr_count( $markup, 'sponsor-featured-directory-card' ) === count( $directory ), 'the showcase renders one compact card per published helper result' );
	assert_true( false === strpos( $markup, 'data-sponsors-carousel' ), 'the directory showcase does not depend on JavaScript carousel markup' );
}

test_finish();
