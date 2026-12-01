<?php
/**
 * Seasonal campaign packages suite — Easter, St Patrick's Day, Valentine's Day /
 * Dia dos Namorados, and Mother's Day / Dia das Mães.
 *
 * These four packages have no event records in the fixture database, so this suite
 * does not ask the ENGINE for a selected event. It builds the event value object and
 * the dispatch plan the dispatcher would have produced and renders the REAL templates
 * through the REAL dispatcher — which is the contract under test: the registry, the
 * tokens, the bilingual copy, the dual-occasion separation, the decorative ambient
 * layer and the ban on borrowed animation cadences.
 *
 * What it does NOT prove: that an editor has created the matching
 * `commemorative_event` records in wp-admin (that is data — see
 * `docs/commemorative-content.md` §4 for the calendar), or that a real browser shows
 * the bands at every viewport (that is the browser/acceptance layer).
 *
 * @package Conexao_BR_Irlanda
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_title( 'Seasonal campaign packages' );

/**
 * Build the resolved event value object the dispatcher would receive.
 *
 * @param string $key          `_ce_event_key`.
 * @param string $presentation Package slug.
 * @param array  $content      Optional heading/subheading/cta overrides.
 * @param int    $year         Occurrence year.
 * @return Conexao_Commemorative_Event
 */
function conexao_seasonal_event( $key, $presentation, array $content = array(), $year = 2027 ) {
	return new Conexao_Commemorative_Event(
		array(
			'event'           => array(
				'id'           => 9100,
				'canonical_id' => 9100,
				'event_key'    => (string) $key,
				'presentation' => (string) $presentation,
				'priority'     => 10,
				'language'     => 'pt',
			),
			'window'          => array(
				'start' => new DateTimeImmutable( '2027-01-01 00:00:00', wp_timezone() ),
				'end'   => new DateTimeImmutable( '2027-12-31 23:59:59', wp_timezone() ),
			),
			'occurrence_year' => (int) $year,
		),
		array_merge(
			array(
				'title'      => 'Fixture',
				'heading'    => '',
				'subheading' => '',
				'cta_label'  => '',
				'cta_url'    => '',
			),
			$content
		)
	);
}

/**
 * Render one placement of one package through the real dispatcher.
 *
 * @param string                      $slug      Package slug.
 * @param string                      $placement Placement id.
 * @param Conexao_Commemorative_Event $event     Resolved event.
 * @return string
 */
function conexao_seasonal_render( $slug, $placement, $event ) {
	$package = conexao_commemorative_package( $slug );

	if ( null === $package || ! isset( $package['placements'][ $placement ] ) ) {
		return '';
	}

	$GLOBALS['conexao_ce_plan'] = array(
		'route_kinds' => array( 'homepage' ),
		'event'       => $event,
		'package'     => $package,
		'placements'  => array( $placement => $package['placements'][ $placement ] ),
		'landing'     => array(),
	);

	ob_start();
	conexao_commemorative_render_placement( $placement );

	return (string) ob_get_clean();
}

/**
 * Render one package's hero in one language.
 *
 * The locale is forced through the documented `conexao_current_locale` filter, so the
 * template's own language branch is what runs.
 *
 * @param string $slug    Package slug.
 * @param string $key     Event key.
 * @param string $locale  Locale to force.
 * @param array  $content Copy overrides.
 * @return string
 */
function conexao_seasonal_hero( $slug, $key, $locale = 'pt_BR', array $content = array() ) {
	$filter = static function () use ( $locale ) {
		return $locale;
	};

	add_filter( 'conexao_current_locale', $filter );
	$markup = conexao_seasonal_render( $slug, 'homepage_hero', conexao_seasonal_event( $key, $slug, $content ) );
	remove_filter( 'conexao_current_locale', $filter );

	return $markup;
}

test_section( 'Every seasonal package ships a complete identity' );

$seasonal = array( 'easter', 'st_patricks_day', 'valentines_day', 'mothers_day' );

foreach ( $seasonal as $slug ) {
	$package = conexao_commemorative_package( $slug );

	assert_true( null !== $package, $slug . ': the package resolves' );
	assert_equals( 'implemented', $package['status'], $slug . ': the status is implemented' );
	assert_equals( 4, count( $package['tokens'] ), $slug . ': the four public tokens exist' );

	foreach ( array( 'primary', 'secondary', 'accent', 'surface' ) as $token ) {
		assert_true(
			1 === preg_match( '/^#[0-9a-f]{6}$/i', (string) $package['tokens'][ $token ] ),
			$slug . ': token ' . $token . ' is a hex colour'
		);
	}

	assert_true( isset( $package['placements']['homepage_hero'] ), $slug . ': the homepage hero placement is declared' );
	assert_true( isset( $package['placements']['site_wide_ambient'] ), $slug . ': the ambient placement is declared' );

	// The seven-field brief must be complete, not merely present.
	assert_true( '' !== (string) $package['motion']['duration_ms'], $slug . ': the brief states a motion duration' );
	assert_true( '' !== (string) $package['voice']['tone'], $slug . ': the brief states a copy tone' );
	assert_true( count( $package['do_not'] ) >= 3, $slug . ': the brief carries at least three prohibitions' );

	foreach ( array( 'hero.php', 'ambient.php', 'motif.php' ) as $file ) {
		assert_true(
			file_exists( dirname( __DIR__ ) . '/template-parts/commemorative/' . $slug . '/' . $file ),
			$slug . ': template-parts/commemorative/' . $slug . '/' . $file . ' exists'
		);
	}

	assert_true(
		file_exists( dirname( __DIR__ ) . '/assets/js/presentations/' . $slug . '/' . $slug . '.js' ),
		$slug . ': the package script exists'
	);
}

test_section( 'The homepage band is real HTML, not an image, and needs no JavaScript' );

$easter_pt = conexao_seasonal_hero( 'easter', 'easter' );

assert_contains( 'ce-easter-hero', $easter_pt, 'Easter renders its own band' );
assert_contains( 'Páscoa, tempo de recomeçar', $easter_pt, 'the Portuguese heading is a real localised string' );
assert_contains( 'Ver a agenda da Páscoa', $easter_pt, 'the Portuguese CTA is a real link label' );
assert_contains( '<h2', $easter_pt, 'the band has a semantic heading' );
assert_contains( 'id="ce-easter-hero-title"', $easter_pt, 'the heading is addressable' );
assert_contains( 'screen-reader-text', $easter_pt, 'the artwork carries a text alternative' );
assert_contains( 'aria-hidden="true"', $easter_pt, 'the decorative SVG is hidden from assistive technology' );
assert_contains( 'focusable="false"', $easter_pt, 'the decorative SVG is unreachable by keyboard' );
assert_not_contains( '<dialog', $easter_pt, 'Easter does not ship a modal dialog' );
assert_not_contains( 'data-dismiss-key', $easter_pt, 'Easter ships no dismissal state to get wrong' );

// The band's own opening tag must carry nothing that hides it or defers it to
// script: no `hidden`, no `data-ce-reveal`. (The shared hero shell still emits a
// `<noscript>` rule that MENTIONS `[data-ce-reveal]` for Halloween's benefit, so
// asserting on the raw string would be a false negative — this asserts the element.)
assert_contains(
	'<div class="ce-easter-hero ce-hero">',
	$easter_pt,
	'the band renders visible, with no hidden attribute and no reveal hook'
);

test_section( 'The two languages never cross' );

$easter_en = conexao_seasonal_hero( 'easter', 'easter', 'en_GB' );

assert_contains( 'Easter, a season of renewal', $easter_en, 'the English heading renders' );
assert_contains( 'See the Easter calendar', $easter_en, 'the English CTA renders' );
assert_not_contains( 'Páscoa, tempo de recomeçar', $easter_en, 'the Portuguese heading never appears in English' );
assert_not_contains( 'Ver a agenda da Páscoa', $easter_en, 'the Portuguese CTA never appears in English' );

$shamrock_en = conexao_seasonal_hero( 'st_patricks_day', 'st_patricks_day', 'en_GB' );

assert_contains( 'Ireland and us', $shamrock_en, 'the English St Patrick heading renders' );
assert_contains( 'See the programme', $shamrock_en, 'the English St Patrick CTA renders' );
assert_not_contains( 'Ver a programação', $shamrock_en, 'the Portuguese CTA never appears in English' );

$shamrock_pt = conexao_seasonal_hero( 'st_patricks_day', 'st_patricks_day' );

assert_contains( 'São Patrício, a Irlanda e nós', $shamrock_pt, 'the Portuguese St Patrick heading renders' );
assert_contains( 'Ver a programação', $shamrock_pt, 'the Portuguese St Patrick CTA renders' );

test_section( 'The event record always wins over the package default' );

$overridden = conexao_seasonal_hero(
	'easter',
	'easter',
	'pt_BR',
	array(
		'heading'    => 'Páscoa 2027 em Dublin',
		'subheading' => 'Uma linha escrita pela editoria para esta edição.',
		'cta_label'  => 'Ver a programação da Páscoa',
		'cta_url'    => 'https://example.test/eventos/pascoa/',
	)
);

assert_contains( 'Páscoa 2027 em Dublin', $overridden, 'the event heading replaces the package default' );
assert_contains( 'Uma linha escrita pela editoria para esta edição.', $overridden, 'the event subheading replaces the default' );
assert_contains( 'Ver a programação da Páscoa', $overridden, 'the event CTA label replaces the default' );
assert_contains( 'https://example.test/eventos/pascoa/', $overridden, 'the event CTA URL is honoured' );
assert_not_contains( 'Páscoa, tempo de recomeçar', $overridden, 'the default heading is not printed as well' );

test_section( 'One package, two occasions: Valentine\'s Day vs Dia dos Namorados' );

$valentines_pt = conexao_seasonal_hero( 'valentines_day', 'valentines_day' );
$namorados_pt  = conexao_seasonal_hero( 'valentines_day', 'dia_dos_namorados' );

assert_contains( 'data-ce-occasion="valentines_day"', $valentines_pt, 'the international occasion is marked' );
assert_contains( 'data-ce-occasion="dia_dos_namorados"', $namorados_pt, 'the Brazilian occasion is marked' );
assert_contains( '14 de fevereiro', $valentines_pt, 'the international band names 14 February' );
assert_contains( '12 de junho', $namorados_pt, 'the Brazilian band names 12 June' );
assert_not_contains( '12 de junho', $valentines_pt, 'the international band never claims the June date' );
assert_not_contains( '14 de fevereiro', $namorados_pt, 'the Brazilian band never claims the February date' );
assert_true( $valentines_pt !== $namorados_pt, 'one package renders two genuinely different occasions' );

// Brazilians in Ireland call 14 February "Valentine's Day" and 12 June "Dia dos
// Namorados". Each band uses the name its own audience uses, and neither translates
// the other's.
assert_contains( 'Valentine', $valentines_pt, 'the Portuguese international band uses the name people actually use' );
assert_contains( 'Santo Antônio', $namorados_pt, 'the Brazilian band carries its own cultural reference' );
assert_contains( 'fio', $namorados_pt, 'the Brazilian band keeps its own text alternative' );

$namorados_en = conexao_seasonal_hero( 'valentines_day', 'dia_dos_namorados', 'en_GB' );

assert_contains( 'Dia dos Namorados', $namorados_en, 'English keeps the Portuguese occasion name instead of translating it' );
assert_not_contains( 'Valentine', $namorados_en, 'the Brazilian occasion never borrows the international name' );

test_section( 'One package, two Sundays: Mothering Sunday vs Dia das Mães' );

$mothering_en = conexao_seasonal_hero( 'mothers_day', 'mothering_sunday', 'en_GB' );
$dia_en       = conexao_seasonal_hero( 'mothers_day', 'dia_das_maes', 'en_GB' );
$mothering_pt = conexao_seasonal_hero( 'mothers_day', 'mothering_sunday' );
$dia_pt       = conexao_seasonal_hero( 'mothers_day', 'dia_das_maes' );

assert_contains( 'fourth Sunday of Lent', $mothering_en, 'the Irish occasion states its own rule' );
assert_contains( 'second Sunday of May', $dia_en, 'the Brazilian occasion states its own rule' );
assert_not_contains( 'second Sunday of May', $mothering_en, 'the Irish occasion never claims the May date' );
assert_not_contains( 'fourth Sunday of Lent', $dia_en, 'the Brazilian occasion never claims the Lent date' );
assert_contains( 'quarto domingo da Quaresma', $mothering_pt, 'the Portuguese Irish band states the Lent rule' );
assert_contains( 'segundo domingo de maio', $dia_pt, 'the Portuguese Brazilian band states the May rule' );
assert_true( $mothering_en !== $dia_en, 'one package renders two genuinely different occasions' );
assert_not_contains( 'Easter', $mothering_en, 'the Irish date is not approximated with an Easter lead-in' );

// Inclusivity is a contract, not a nicety: the copy must not imply that every reader
// is a mother or has one.
assert_contains( 'mother figures', $mothering_en, 'the Irish copy names mother figures, not only mothers' );
assert_contains( 'figuras maternas', $mothering_pt, 'the Portuguese copy names maternal figures, not only mothers' );

test_section( 'The ambient layer is decorative and never interactive' );

foreach ( $seasonal as $slug ) {
	$markup = conexao_seasonal_render( $slug, 'site_wide_ambient', conexao_seasonal_event( $slug, $slug ) );

	assert_contains( 'data-ce-placement="site_wide_ambient"', $markup, $slug . ': the ambient placement renders' );
	assert_contains( 'aria-hidden="true"', $markup, $slug . ': the ambient layer is hidden from assistive technology' );
	assert_contains( 'data-ce-ambient-config', $markup, $slug . ': the shared scheduler receives its configuration' );
	assert_contains( '-ambient-marker', $markup, $slug . ': the package publishes its own marker' );
	assert_not_contains( '<a ', $markup, $slug . ': the ambient layer contains no link' );
	assert_not_contains( '<button', $markup, $slug . ': the ambient layer contains no control' );
	assert_not_contains( 'tabindex="0"', $markup, $slug . ': the ambient layer contains no focusable node' );
}

test_section( 'No package borrows another package\'s approved cadence' );

$table = conexao_commemorative_energy_table();

foreach ( $seasonal as $slug ) {
	$package = conexao_commemorative_package( $slug );
	$options = conexao_commemorative_ambient_options( $package['placements']['site_wide_ambient'] );
	$energy  = $package['energy'];

	assert_equals( $table[ $energy ]['interval_min_ms'], $options['interval_min_ms'], $slug . ': the interval comes from the energy row' );
	assert_equals( $table[ $energy ]['interval_max_ms'], $options['interval_max_ms'], $slug . ': the upper interval also comes from the energy row' );
	assert_equals( $table[ $energy ]['session_cap'], $options['session_cap'], $slug . ': the session cap comes from the energy row' );
	assert_equals( 1, $options['max_simultaneous'], $slug . ': one decoration at a time' );
	assert_true( 20000 !== $options['interval_min_ms'], $slug . ': the approved Halloween navigation cadence is not reused' );
	assert_true( 25000 !== $options['subsequent_interval_min_ms'], $slug . ': the approved Halloween follow-up cadence is not reused' );
}

test_finish( 'seasonal-campaign-packages' );
