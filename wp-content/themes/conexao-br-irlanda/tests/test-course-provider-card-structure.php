<?php
/**
 * Course-provider card structure (Cursos archive).
 *
 * Permanent gate for the card anatomy introduced with the /cursos/ card
 * refinement, and for the defect that made it necessary:
 *
 *  - the card heading closes with a real `>` (`</h2>`/`</h3>`). One missing
 *    `>` made the browser parse `</h2 <p class="provider-card-excerpt">` as a
 *    single malformed end tag: the description paragraph never entered the DOM
 *    (the text became a bare node after the heading) and the orphaned `</p>`
 *    added an empty paragraph — and its margin — to every card;
 *  - the description is ONE non-empty `<p class="provider-card-excerpt">`, with
 *    the trimmed text intact and no HTML stripped or invented;
 *  - a provider with no description renders NO description paragraph at all
 *    (never an empty one);
 *  - `.provider-card-footer` wraps the location row AND the CTA, so the two
 *    share the card's bottom row;
 *  - the whole-card link, its `target="_blank" rel="noopener noreferrer"`, the
 *    category, the title and the location are unchanged and never duplicated;
 *  - the CSS contract that makes the cards align (scoped grid, pinned footer,
 *    clamped description, fixed logo plate) is present in main.css.
 *
 * Creates one temporary `course_provider` and deletes it in a shutdown
 * handler; no other content is touched.
 *
 * Usage:
 *   ./scripts/run-tests.sh --only conexao-br-irlanda
 *   docker compose exec wordpress php /var/www/html/wp-content/themes/conexao-br-irlanda/tests/test-course-provider-card-structure.php
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

$theme_functions = get_template_directory() . '/functions.php';
if ( file_exists( $theme_functions ) && ! function_exists( 'conexao_provider_card_excerpt' ) ) {
	require_once $theme_functions;
}

$passed = 0;
$failed = 0;

/**
 * Render the real provider-card template part for a post and return the HTML.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function ccs_render_card( $post_id ) {
	global $post;
	$previous = $post;

	$post = get_post( $post_id );
	setup_postdata( $post );

	ob_start();
	require get_template_directory() . '/template-parts/provider-card.php';
	$html = ob_get_clean();

	wp_reset_postdata();
	$post = $previous;

	return (string) $html;
}

// --- Fixture -----------------------------------------------------------------

test_section( 'Fixture' );

$ccs_description = 'Descrição temporária do provedor de cursos usada apenas para verificar a estrutura do cartão, com palavras suficientes para acionar o corte de vinte palavras na apresentação.';

$temp_id = wp_insert_post(
	array(
		'post_type'    => 'course_provider',
		'post_status'  => 'publish',
		'post_title'   => 'ZZ Teste Estrutura Provedor de Cursos',
		'post_name'    => 'zz-teste-estrutura-provedor-de-cursos',
		'post_excerpt' => $ccs_description,
		'post_content' => '',
	),
	true
);

if ( is_wp_error( $temp_id ) || ! $temp_id ) {
	assert_fail( 'the temporary course_provider fixture could be created' );
	test_finish( 'course-provider-card-structure' );
}

update_post_meta( $temp_id, '_provider_url', 'https://example.org/' );
update_post_meta( $temp_id, '_provider_category', 'Cursos Online' );
update_post_meta( $temp_id, '_provider_location', 'Irlanda' );

// Never leak the temporary record, even if an assertion path aborts.
register_shutdown_function(
	static function () use ( $temp_id ) {
		if ( get_post( $temp_id ) ) {
			wp_delete_post( $temp_id, true );
		}
	}
);

$card = ccs_render_card( $temp_id );

assert_true( '' !== trim( $card ), 'the provider card renders' );

// --- The heading must be a closed element -------------------------------------

test_section( 'Heading is well-formed' );

assert_true(
	1 === preg_match( '/<h([2-6]) class="provider-card-title">[^<]+<\/h\1>/', $card ),
	'the card title is a closed <hN class="provider-card-title">…</hN> element'
);

assert_true(
	1 !== preg_match( '/<\/h[2-6]\s*</', $card ),
	'no heading end tag is followed by another tag without its ">" (the defect that ate the description paragraph)'
);

// --- The description is one real, non-empty paragraph -------------------------

test_section( 'Description paragraph' );

/**
 * Parse the rendered card into a DOM the way a browser does.
 *
 * @param string $html Rendered card HTML.
 * @return DOMDocument|null Null when ext-dom is unavailable.
 */
function ccs_dom( $html ) {
	if ( ! class_exists( 'DOMDocument' ) ) {
		return null;
	}

	$previous = libxml_use_internal_errors( true );
	$doc      = new DOMDocument();
	$doc->loadHTML( '<?xml encoding="utf-8" ?><body>' . $html . '</body>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	return $doc;
}

/**
 * Every <p> in the card, as array( 'class' => string, 'text' => string ).
 *
 * @param DOMDocument $doc Parsed card.
 * @return array<int, array<string, string>>
 */
function ccs_paragraphs( DOMDocument $doc ) {
	$paragraphs = array();

	foreach ( $doc->getElementsByTagName( 'p' ) as $p ) {
		$paragraphs[] = array(
			'class' => $p->getAttribute( 'class' ),
			'text'  => trim( $p->textContent ),
		);
	}

	return $paragraphs;
}

assert_true(
	1 === substr_count( $card, '<p class="provider-card-excerpt">' ),
	'exactly one description <p class="provider-card-excerpt"> is rendered'
);

assert_true(
	1 === substr_count( $card, '</p>' ),
	'the card renders exactly one closing paragraph tag (no orphan </p>)'
);

assert_true(
	1 !== preg_match( '/<p[^>]*>\s*<\/p>/', $card ),
	'the card renders no empty paragraph'
);

/*
 * The DOM assertions are the ones that actually catch the defect: an unclosed
 * `</h2` is still present as a STRING in the raw HTML, so string checks alone
 * cannot see that the browser discarded the description paragraph. Parsing the
 * card as HTML reproduces exactly what the browser builds.
 */
$ccs_doc = ccs_dom( $card );

assert_true( null !== $ccs_doc, 'ext-dom is available to parse the card the way a browser does' );

if ( null !== $ccs_doc ) {
	$ccs_paragraphs = ccs_paragraphs( $ccs_doc );

	$ccs_excerpts = array();
	$ccs_empty    = 0;
	foreach ( $ccs_paragraphs as $ccs_paragraph ) {
		if ( 'provider-card-excerpt' === $ccs_paragraph['class'] ) {
			$ccs_excerpts[] = $ccs_paragraph;
		}
		if ( '' === $ccs_paragraph['text'] ) {
			$ccs_empty++;
		}
	}

	assert_true(
		1 === count( $ccs_excerpts ),
		'the parsed DOM contains exactly one description paragraph'
	);

	assert_true(
		isset( $ccs_excerpts[0] ) && '' !== $ccs_excerpts[0]['text'],
		'the description paragraph is non-empty in the parsed DOM'
	);

	assert_true(
		0 === $ccs_empty,
		'the parsed DOM contains no empty paragraph'
	);

	$ccs_heading_text = '';
	foreach ( $ccs_doc->getElementsByTagName( '*' ) as $ccs_element ) {
		if ( preg_match( '/^h[1-6]$/', $ccs_element->tagName ) && 'provider-card-title' === $ccs_element->getAttribute( 'class' ) ) {
			$ccs_heading_text = trim( $ccs_element->textContent );
		}
	}

	assert_true(
		'ZZ Teste Estrutura Provedor de Cursos' === $ccs_heading_text,
		'the heading contains the provider title and nothing else (the description is never swallowed by it)'
	);
}

$ccs_expected = html_entity_decode(
	esc_html( trim( wp_trim_words( conexao_provider_card_excerpt( $temp_id ), 20, '...' ) ) ),
	ENT_QUOTES,
	'UTF-8'
);

assert_true(
	1 === preg_match( '/<p class="provider-card-excerpt">(.*?)<\/p>/s', $card, $excerpt_match ),
	'the description paragraph carries the description text'
);

if ( isset( $excerpt_match[1] ) ) {
	assert_true(
		html_entity_decode( $excerpt_match[1], ENT_QUOTES, 'UTF-8' ) === $ccs_expected,
		'the description keeps the existing 20-word trim pipeline byte-for-byte'
	);
}

// --- Footer: location + CTA share the card's bottom row -----------------------

test_section( 'Card footer' );

$ccs_footer_open = strpos( $card, '<div class="provider-card-footer">' );

assert_true( false !== $ccs_footer_open, 'the card renders a .provider-card-footer wrapper' );

if ( false !== $ccs_footer_open ) {
	$ccs_footer_html = substr( $card, $ccs_footer_open );

	assert_true(
		false !== strpos( $ccs_footer_html, 'provider-card-meta' ),
		'the location row lives inside the card footer'
	);

	assert_true(
		false !== strpos( $ccs_footer_html, '<span class="provider-card-cta">' ),
		'the CTA lives inside the card footer'
	);

	assert_true(
		strpos( $ccs_footer_html, 'provider-card-meta' ) < strpos( $ccs_footer_html, 'provider-card-cta' ),
		'inside the footer the location row precedes the CTA'
	);
}

// --- Unchanged behaviour ------------------------------------------------------

test_section( 'Unchanged link, content and structure' );

assert_true(
	1 === substr_count( $card, '<a ' ),
	'the card is still exactly one link (no nested or duplicate interactive elements)'
);

assert_contains( 'href="https://example.org/"', $card, 'the external provider URL is preserved' );
assert_contains( 'target="_blank" rel="noopener noreferrer"', $card, 'the target/rel security attributes are preserved' );
assert_contains( 'ZZ Teste Estrutura Provedor de Cursos', $card, 'the provider title is preserved verbatim' );
assert_contains( 'provider-card-category">Cursos Online', $card, 'the provider category is preserved verbatim' );
assert_contains( 'Irlanda', $card, 'the provider location is preserved verbatim' );
assert_contains( 'provider-card-logo', $card, 'the logo area is preserved' );
assert_contains( 'provider-card-body', $card, 'the card body is preserved' );

// --- A provider without a description renders no paragraph -------------------

test_section( 'Empty description renders no paragraph' );

wp_update_post(
	array(
		'ID'           => $temp_id,
		'post_excerpt' => '',
		'post_content' => '',
	)
);

$ccs_empty_card = ccs_render_card( $temp_id );

assert_not_contains(
	'provider-card-excerpt',
	$ccs_empty_card,
	'a provider with no description renders no .provider-card-excerpt'
);

assert_true(
	1 !== preg_match( '/<p[^>]*>\s*<\/p>/', $ccs_empty_card ),
	'a provider with no description renders no empty paragraph'
);

$ccs_empty_doc = ccs_dom( $ccs_empty_card );

if ( null !== $ccs_empty_doc ) {
	assert_true(
		0 === $ccs_empty_doc->getElementsByTagName( 'p' )->length,
		'a provider with no description renders no paragraph element in the parsed DOM'
	);
}

// --- CSS contract -------------------------------------------------------------

test_section( 'CSS contract (the layout that keeps the cards aligned)' );

$ccs_main_css = (string) file_get_contents( get_template_directory() . '/assets/css/main.css' );

assert_true(
	1 === preg_match( '/\.courses-page \.events-grid\s*\{[^}]*grid-template-columns:\s*repeat\(3,\s*minmax\(0,\s*1fr\)\)/s', $ccs_main_css ),
	'the Cursos grid is scoped to .courses-page and is three-up on desktop'
);

assert_true(
	1 === preg_match( '/\.provider-card-footer\s*\{[^}]*margin-top:\s*auto;/s', $ccs_main_css ),
	'the card footer is pinned to the bottom with margin-top:auto'
);

assert_true(
	1 === preg_match( '/\.provider-card-excerpt\s*\{[^}]*display:\s*-webkit-box;/s', $ccs_main_css )
	&& 1 === preg_match( '/\.provider-card-excerpt\s*\{[^}]*line-clamp:\s*3;/s', $ccs_main_css ),
	'the description is clamped to three lines'
);

assert_true(
	1 === preg_match( '/\.provider-card-logo\s*\{[^}]*height:\s*150px;/s', $ccs_main_css )
	&& 1 === preg_match( '/\.provider-card-logo-img\s*\{[^}]*object-fit:\s*contain;/s', $ccs_main_css ),
	'the logo plate has one fixed height and the logo is contained, never cropped'
);

assert_true(
	1 === preg_match( '/\.provider-card-title\s*\{[^}]*min-height:\s*2\.6em;/s', $ccs_main_css ),
	'the title reserves a consistent two-line area'
);

test_finish( 'course-provider-card-structure' );
