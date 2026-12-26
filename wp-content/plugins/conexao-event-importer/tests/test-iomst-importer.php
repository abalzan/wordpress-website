<?php
/**
 * IOMST public Events CPT source contract tests.
 *
 * No provider requests are sent; every HTTP response is intercepted locally.
 *
 * @package Conexao_Event_Importer
 */

require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';
require_once WP_PLUGIN_DIR . '/conexao-event-importer/conexao-event-importer.php';

test_require_operator_store_isolation();
test_options_reset_test_store( array( 'import_log' ) );
register_shutdown_function(
	static function () {
		test_options_reset_test_store( array( 'import_log' ) );
	}
);

$GLOBALS['iomst_http_pages']    = array();
$GLOBALS['iomst_http_requests'] = array();
$GLOBALS['iomst_http_active']   = false;
add_filter( 'pre_http_request', 'iomst_http_double', 10, 3 );

/**
 * Intercept IOMST HTTP requests and return the configured fixture page.
 *
 * @param false|array|WP_Error $preempt Existing preempted response.
 * @param array                $args    Request arguments.
 * @param string               $url     Requested URL.
 * @return array|WP_Error
 */
function iomst_http_double( $preempt, $args, $url ) {
	if ( empty( $GLOBALS['iomst_http_active'] ) ) {
		return $preempt;
	}

	$GLOBALS['iomst_http_requests'][] = $url;
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
	$page = isset( $query['page'] ) ? (int) $query['page'] : 0;
	if ( ! isset( $GLOBALS['iomst_http_pages'][ $page ] ) ) {
		return new WP_Error( 'iomst_unmocked_page', 'No fixture response for page ' . $page );
	}

	return $GLOBALS['iomst_http_pages'][ $page ];
}

/**
 * Build a WordPress REST response for one IOMST page.
 *
 * @param array $items       Event records.
 * @param int   $total       X-WP-Total value.
 * @param int   $total_pages X-WP-TotalPages value.
 * @return array
 */
function iomst_rest_response( $items, $total, $total_pages ) {
	return array(
		'response' => array(
			'code'    => 200,
			'message' => 'OK',
		),
		'headers'  => array(
			'x-wp-total'      => (string) $total,
			'x-wp-totalpages' => (string) $total_pages,
		),
		'body'     => wp_json_encode( $items ),
		'cookies'  => array(),
	);
}

/**
 * Build one published IOMST event fixture.
 *
 * @param int    $id       Stable REST ID.
 * @param string $county   Explicit source county.
 * @param string $location Source location field.
 * @return array
 */
function iomst_rest_event( $id, $county = 'Cork', $location = 'Cork City' ) {
	return array(
		'id'     => $id,
		'status' => 'publish',
		'link'   => 'https://iomst.ie/events/test-event-' . $id . '/',
		'title'  => array( 'rendered' => 'Test event ' . $id ),
		'acf'    => array(
			'start_date'            => '20991214',
			'end_date'              => '20991215',
			'county'                => $county,
			'location'              => $location,
			'type_of_market'        => 'Monthly',
			'website'               => 'https://tickets.example.test/event',
			'how_to_apply_to_trade' => 'https://vendors.example.test/apply',
		),
		'type_of_events' => array( 'Weekly' ),
	);
}

$source = new Conexao_Source_Iomst( array() );

test_section( 'Registration and identity' );

$defaults = ( new Conexao_Event_Sources() )->get_defaults();
assert_set( $defaults, 'iomst', 'IOMST source is registered in defaults' );
assert_equals( 'inactive', $defaults['iomst']['status'], 'IOMST is inactive by default' );
assert_equals( 'iomst', $source->get_id(), 'source identity is iomst' );
assert_equals( 26, count( Conexao_Data_Model_Counties::all() ), 'shared county registry contains exactly 26 counties' );

test_section( 'Republic-only geography' );

foreach ( Conexao_Data_Model_Counties::all() as $slug => $name ) {
	assert_equals( $slug, $source->normalize_county_slug( $name ), 'shared registry county is accepted: ' . $name );
}

foreach ( array( 'Antrim', 'Armagh', 'Down', 'Fermanagh', 'Tyrone', 'Derry', 'Londonderry', 'Derry/Londonderry' ) as $county ) {
	assert_equals( 'ni-excluded', $source->normalize_county_slug( $county ), 'Northern Ireland county/alias is excluded: ' . $county );
	$decision = $source->geographic_decision(
		array( 'acf' => array( 'county' => $county, 'location' => '' ) )
	);
	assert_equals( 'northern_ireland_location', $decision['reason'], 'Northern Ireland county is explicitly held: ' . $county );
}

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => '', 'location' => 'Dublin City' ) )
);
assert_equals( 'missing_county', $decision['reason'], 'missing county is not inferred from a town' );

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Outside of Ireland', 'location' => 'Cork' ) )
);
assert_equals( 'outside_of_ireland', $decision['reason'], 'Outside of Ireland classification is excluded' );

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Derry/Londonderry', 'location' => 'Derry' ) )
);
assert_equals( 'northern_ireland_location', $decision['reason'], 'Derry/Londonderry are explicitly treated as the excluded NI county' );

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Cork', 'location' => 'Cork City and Belfast' ) )
);
assert_true( empty( $decision['eligible'] ), 'mixed/ambiguous Republic and Northern Ireland locations are held' );

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Cork', 'location' => 'Cork City and Cobh' ) )
);
assert_equals( 'ambiguous_multiple_locations', $decision['reason'], 'multiple towns without explicit county proof are held' );

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Cork and Kerry', 'location' => 'County Cork and County Kerry' ) )
);
assert_equals(
	'multiple_republic_counties_not_representable',
	$decision['reason'],
	'multiple proven ROI counties are held rather than stored as one county'
);

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Cork', 'location' => 'County Cork and Co. Cork' ) )
);
assert_true( ! empty( $decision['eligible'] ), 'multiple locations explicitly established in the same county remain eligible' );

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Cork and Kerry', 'location' => 'Cork City and County Kerry' ) )
);
assert_equals(
	'ambiguous_multiple_locations',
	$decision['reason'],
	'a town name is not accepted as explicit county evidence for a multi-location record'
);

$decision = $source->geographic_decision(
	array( 'acf' => array( 'county' => 'Cork', 'location' => 'County Kerry' ) )
);
assert_equals( 'conflicting_location_county', $decision['reason'], 'an explicit location county cannot contradict the source county' );

test_section( 'Date and category contracts' );

assert_equals( '2099-12-14', $source->normalize_iomst_date( '20991214' ), 'ACF date becomes a Dublin-local date-only value' );
assert_equals( '', $source->normalize_iomst_date( '20260230' ), 'impossible ACF date is rejected' );
assert_equals( '', $source->normalize_iomst_date( '14/12/2099' ), 'non-authoritative date format is rejected' );
assert_equals( 'Christmas', $source->map_category( 'Christmas', array() ), 'known source category maps explicitly' );
assert_equals( 'Agriculture', $source->map_category( 'Agricultural', array() ), 'agricultural source label maps explicitly' );
assert_equals( '', $source->map_category( 'Monthly', array() ), 'scheduling labels are not mapped as categories' );
assert_equals( '', $source->map_category( 'Unreviewed label', array() ), 'unknown source category is not guessed' );

test_section( 'REST pagination and identity' );

$page_one = array();
for ( $id = 1; $id <= 100; ++$id ) {
	$page_one[] = iomst_rest_event( $id );
}
$page_two = array( iomst_rest_event( 101 ) );
$GLOBALS['iomst_http_pages'] = array(
	1 => iomst_rest_response( $page_one, 101, 2 ),
	2 => iomst_rest_response( $page_two, 101, 2 ),
);
$GLOBALS['iomst_http_requests'] = array();
$GLOBALS['iomst_http_active']   = true;

$events = $source->fetch_events();
$GLOBALS['iomst_http_active'] = false;

assert_equals( 101, count( $events ), 'the source follows all REST pages' );
assert_true( $source->is_fetch_complete(), 'a consistent final page marks enumeration complete' );
assert_equals( '1', $events[0]['source_id'], 'source identity uses the REST post ID string' );
assert_equals( '101', $events[100]['source_id'], 'last page preserves its stable REST ID' );
assert_equals( 'https://iomst.ie/events/test-event-1/', $events[0]['url'], 'canonical source URL is preserved' );
assert_equals( 'Cork', $events[0]['county'], 'county is canonicalized through the shared registry' );
assert_equals( '2099-12-14', $events[0]['start_date'], 'ACF start date is authoritative and date-only' );
assert_equals( false, $events[0]['generate_map_url'], 'the source does not generate map URLs from potentially incomplete locations' );
$normalized_event = ( new Conexao_Event_Normalizer( new Conexao_Event_Location() ) )->normalize( $events[0] );
assert_equals( false, $normalized_event['generate_map_url'], 'the normalizer preserves the source map-generation policy' );
assert_not_set( $events[0], 'ticket_url', 'unlabeled attendee website is not put into a ticket field' );
assert_not_set( $events[0], 'registration_cta', 'trade/application URL is not promoted to attendee registration' );
assert_not_set( $events[0], 'website', 'the unlabeled website field is not imported' );
assert_not_set( $events[0], 'how_to_apply_to_trade', 'the trade application URL is not imported' );
assert_equals( 2, count( $GLOBALS['iomst_http_requests'] ), 'one request is made per enumerated page' );

test_section( 'Incomplete pagination fails closed' );

$page_one = array();
for ( $id = 1; $id <= 100; ++$id ) {
	$page_one[] = iomst_rest_event( 200 + $id );
}
$GLOBALS['iomst_http_pages'] = array(
	1 => iomst_rest_response( $page_one, 101, 2 ),
	2 => new WP_Error( 'iomst_page_failure', 'simulated failure' ),
);
$GLOBALS['iomst_http_requests'] = array();
$GLOBALS['iomst_http_active']   = true;
add_filter( 'conexao_event_importer_http_max_retries', 'iomst_one_http_attempt' );
$incomplete_source = new Conexao_Source_Iomst( array() );
$partial_events    = $incomplete_source->fetch_events();
$GLOBALS['iomst_http_active'] = false;
remove_filter( 'conexao_event_importer_http_max_retries', 'iomst_one_http_attempt' );

assert_equals( 100, count( $partial_events ), 'successfully fetched events remain available after a later page fails' );
assert_true( ! $incomplete_source->is_fetch_complete(), 'a failed page marks the listing incomplete' );
assert_equals( 2, count( $GLOBALS['iomst_http_requests'] ), 'failed continuation page is attempted once' );

test_finish( 'IOMST Importer' );

/**
 * Limit the shared retry loop to one request in the failure fixture.
 *
 * @return int
 */
function iomst_one_http_attempt() {
	return 1;
}
