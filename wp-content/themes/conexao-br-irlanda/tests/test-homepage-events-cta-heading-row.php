<?php
/**
 * Homepage events header + single-CTA contract (restored layout, 2026-12-01).
 *
 * The restored "Próximos Eventos" band uses the shared section header
 * (eyebrow "Agenda" → one "Próximos Eventos" heading → descriptive subtitle,
 * with a "Ver todos" section link on the right) and ends with ONE
 * "Ver todos os eventos" call to action below the agenda list.
 *
 * This suite pins that split so a future edit cannot:
 *
 *   1. duplicate the CTA, or move it in the markup (above the cards);
 *   2. drop the language-aware URL or the decorative arrow attributes;
 *   3. reintroduce a second "Próximos Eventos" heading;
 *   4. replace the shared header with a homepage-only editorial header;
 *   5. lose the pill styling that makes the CTA read as an action.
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

// --- 1. The markup keeps exactly one CTA, after the agenda list. ------------

assert_true(
	'' !== $front_page,
	'front-page.php is readable for the homepage markup contract'
);

assert_true(
	1 === substr_count( $front_page, 'class="events-section-footer"' )
	&& 1 === substr_count( $front_page, 'class="events-section-link"' ),
	'exactly one "Ver todos os eventos" CTA is rendered (no duplicate)',
	'occurrences: ' . substr_count( $front_page, 'class="events-section-link"' )
);

$events_list_position = strpos( $front_page, 'class="events-grid events-grid--preview"' );
$events_list_end      = false === $events_list_position ? false : strpos( $front_page, 'events-section-footer', $events_list_position );
$events_cta_position  = strpos( $front_page, 'class="events-section-footer"' );

assert_true(
	false !== $events_list_end && false !== $events_cta_position && $events_list_position < $events_cta_position,
	'the CTA follows the agenda list in the DOM'
);

assert_true(
	false !== strpos( $front_page, "conexao_lang_url( '/eventos/' )" ),
	'the CTA keeps the language-aware /eventos/ destination'
);

assert_true(
	1 === preg_match( '/class="events-section-link">.*?aria-hidden="true"/s', $front_page ),
	'the decorative arrow keeps its aria-hidden attribute'
);

// --- 2. One heading, preceded by the Agenda eyebrow. -----------------------

assert_true(
	1 === substr_count( $front_page, "esc_html_e( 'Próximos Eventos', 'conexao-br-irlanda' )" ),
	'exactly one "Próximos Eventos" heading is rendered'
);

assert_true(
	1 === preg_match(
		'/<div class="section-header">\s*<div class="section-header-left">\s*<span class="section-eyebrow">.*?Agenda.*?<\/span>\s*<h2 class="section-title">\s*<\?php esc_html_e\( \'Próximos Eventos\'.*?<\/h2>/s',
		$front_page
	),
	'the Agenda eyebrow precedes the single Próximos Eventos heading'
);

assert_true(
	false !== strpos( $front_page, 'class="section-subtitle"' )
	&& false !== strpos( $front_page, 'class="section-link"' ),
	'the events band keeps its subtitle and its "Ver todos" section link'
);

assert_true(
	false === strpos( $front_page, 'editorial-more' )
	&& false === strpos( $front_page, 'editorial-head' ),
	'no editorial-only events markup survives in the template'
);

// --- 3. The CTA keeps its action styling. ---------------------------------

assert_true(
	1 === preg_match(
		'/\.events-section-footer \{\s*margin-top: 24px;\s*text-align: center;\s*\}/s',
		$main_css
	),
	'the CTA row stays centred below the agenda'
);

assert_true(
	1 === preg_match(
		'/\.events-section-link \{.*?border: 1px solid var\(--conexao-primary\);\s*border-radius: var\(--conexao-radius-full\);/s',
		$main_css
	),
	'the CTA keeps its bordered pill treatment'
);

$cta_rules = '';
if ( preg_match( '/\.events-section-footer \{.*?\}/s', $main_css, $matches ) ) {
	$cta_rules .= $matches[0];
}
if ( preg_match( '/\.events-section-link \{.*?\}/s', $main_css, $matches ) ) {
	$cta_rules .= $matches[0];
}

assert_true(
	'' !== $cta_rules && false === strpos( $cta_rules, '!important' ),
	'the CTA rules place the link without !important'
);

test_finish( 'homepage-events-cta-heading-row' );
