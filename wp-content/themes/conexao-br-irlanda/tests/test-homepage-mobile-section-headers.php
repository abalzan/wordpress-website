<?php
/**
 * Homepage mobile section header regression contract.
 *
 * Pins the homepage-only markup and mobile cascade correction for the Blog,
 * Oportunidades and Eventos headers. Desktop events markup retains one heading
 * and its existing after-list CTA; the mobile events heading row is CSS
 * placement only (tests/test-homepage-mobile-events-heading-row.php).
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$front_page  = (string) file_get_contents( dirname( __DIR__ ) . '/front-page.php' );
$editorial   = (string) file_get_contents( dirname( __DIR__ ) . '/assets/css/editorial.css' );
$mobile_block = '';

assert_true(
	2 === substr_count( $front_page, 'class="section-header section-header--home-editorial"' ),
	'Blog and Oportunidades use the dedicated homepage header class'
);

assert_true(
	1 === preg_match(
		'/<div class="editorial-head editorial-head--events">\s*<span class="section-eyebrow editorial-events-eyebrow">.*?Eventos.*?<\/span>\s*<h2 class="section-title">.*?Próximos eventos.*?<\/h2>\s*<\/div>/s',
		$front_page
	),
	'Eventos eyebrow precedes the single Próximos eventos heading'
);

$events_list_position = strpos( $front_page, 'class="editorial-events">' );
$events_list_end      = false === $events_list_position ? false : strpos( $front_page, '</ul>', $events_list_position );
$events_cta_position  = strpos( $front_page, 'class="editorial-more"' );

assert_true(
	1 === substr_count( $front_page, 'class="editorial-more"' )
	&& false !== $events_list_end
	&& false !== $events_cta_position
	&& $events_list_end < $events_cta_position,
	'The existing events CTA remains after the events list without duplication'
);

if ( preg_match( '/\/\* Homepage mobile section headers.*?\*\/\s*@media \(max-width: 768px\) \{(.*?)^\}/ms', $editorial, $matches ) ) {
	$mobile_block = $matches[1];
}

assert_true(
	'' !== $mobile_block
		&& false !== strpos( $mobile_block, '.section-header--home-editorial' )
		&& false !== strpos( $mobile_block, 'align-items: flex-start;' )
		&& false !== strpos( $mobile_block, 'justify-content: flex-start;' )
		&& false !== strpos( $mobile_block, 'text-align: left;' )
		&& false !== strpos( $mobile_block, '.editorial-head--events' ),
	'Mobile-only editorial rules left-align the scoped homepage headers'
);

assert_true(
	1 === preg_match( '/\.editorial-events-eyebrow\s*\{\s*display: none;\s*\}/', $editorial )
	&& false !== strpos( $mobile_block, '.editorial-events-eyebrow' )
	&& 1 === preg_match( '/\.editorial-events-eyebrow\s*\{\s*display: block;\s*\}/', $mobile_block ),
	'Events eyebrow remains hidden on desktop and visible on mobile'
);

test_finish( 'homepage-mobile-section-headers' );
