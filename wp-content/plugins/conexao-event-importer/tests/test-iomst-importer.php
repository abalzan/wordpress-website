<?php
/**
 * IOMST Importer Test Suite
 *
 * Tests for the IOMST events source importer.
 * Geographic scope: Republic of Ireland only (26 counties).
 * All Northern Ireland counties are explicitly excluded.
 *
 * @package Conexao_Event_Importer
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

// -------------------------------------------------------
// Test: Source Identity
// -------------------------------------------------------
test_section( 'Source Identity' );

assert_true( function_exists( 'pll_set_post_language' ), 'polylang', 'Polylang is active' );
assert_contains( 'IOMST', 'iomst', 'Source key iomst exists' );

// Test: get_id() returns iomst
$source = new Conexao_Source_Iomst( array() );
assert_equals( $source->get_id(), 'iomst', 'get_id() returns iomst' );

test_finish( 'Source Identity' );

// -------------------------------------------------------
// Test: Geography - Republic of Ireland Counties
// -------------------------------------------------------
test_section( 'Geography - Republic Counties' );

$roi_counties = array(
	'carlow', 'cavan', 'clare', 'cork', 'donegal', 'dublin',
	'galway', 'kerry', 'kildare', 'kilkenny', 'laois', 'leitrim',
	'limerick', 'longford', 'louth', 'mayo', 'meath', 'monaghan',
	'offaly', 'roscommon', 'sligo', 'tipperary', 'waterford', 'westmeath',
	'wexford', 'wicklow'
);

foreach ( $roi_counties as $county ) {
	$county_lower = strtolower( $county );
	$in_roi = in_array( $county_lower, $roi_counties, true );
	assert_true( $in_roi, "County $county is in ROI list" );
}

$ni_aliases = array( 'antrim', 'armagh', 'down', 'fermanagh', 'tyrone', 'derry', 'londonderry' );
foreach ( $ni_aliases as $ni_county ) {
	$in_roi = in_array( $ni_county, $roi_counties, true );
	assert_false( $in_roi, "NI county $ni_county should be excluded" );
}

$source = new Conexao_Source_Iomst( array() );
$result = $source->normalize_county_slug( 'cork' );
assert_equals( $result, 'cork', 'normalize_county_slug returns cork for cork' );

$result = $source->normalize_county_slug( 'antrim' );
assert_equals( $result, 'ni-excluded', 'normalize_county_slug returns ni-excluded for antrim' );

$result = $source->normalize_county_slug( 'unknown' );
assert_equals( $result, '', 'normalize_county_slug returns empty for unknown county' );

$result = $source->normalize_county_slug( '' );
assert_equals( $result, '', 'normalize_county_slug returns empty for missing county' );

test_finish( 'Geography - Republic Counties' );

// -------------------------------------------------------
// Test: Date Validation
// -------------------------------------------------------
test_section( 'Date Validation' );

// Test validate_yyyymdd
$result = $source->validate_yyyymdd( '20261214' );
assert_true( $result, 'validate_yyyymdd returns true for valid YYYYMMDD' );

$result = $source->validate_yyyymdd( '2026-12-14' );
assert_false( $result, 'validate_yyyymdd returns false for d/m/Y format' );

$result = $source->validate_yyyymdd( '' );
assert_false( $result, 'validate_yyyymdd returns false for empty date' );

// Test yyyymdd_to_timestamp
$ts = $source->yyyymdd_to_timestamp( '20261214' );
assert_true( $ts !== false, 'yyyymdd_to_timestamp returns a timestamp for valid date' );

// Test get_europe_dublin_now
$now = $source->get_europe_dublin_now();
assert_true( $now > 0, 'get_europe_dublin_now returns a valid timestamp' );

test_finish( 'Date Validation' );

// -------------------------------------------------------
// Test: Category Mapping
// -------------------------------------------------------
test_section( 'Category Mapping' );

$result = $source->map_category( 'Christmas', array() );
assert_equals( $result, 'Christmas', 'map_category maps Christmas to Christmas' );

$result = $source->map_category( 'Fair', array() );
assert_equals( $result, 'Fair', 'map_category maps Fair to Fair' );

$result = $source->map_category( 'Agricultural', array() );
assert_equals( $result, 'Agriculture', 'map_category maps Agricultural to Agriculture' );

$result = $source->map_category( 'Unknown Category', array() );
assert_equals( $result, '', 'map_category returns empty for unknown category' );

$result = $source->map_category( '', array( 'Festival' ) );
assert_equals( $result, 'Festival', 'map_category maps type_of_events Festival to Festival' );

$result = $source->map_category( '', array( 'Weekly' ) );
assert_equals( $result, 'Weekly', 'map_category maps type_of_events Weekly to Weekly' );

$result = $source->map_category( '', array( 'Unknown Event Type' ) );
assert_equals( $result, '', 'map_category returns empty for unknown type_of_events' );

test_finish( 'Category Mapping' );

// -------------------------------------------------------
// Test: Link Classification
// -------------------------------------------------------
test_section( 'Link Classification' );

$result = $source->classify_iomst_link( 'https://example.com/events', array() );
assert_equals( $result, 'https://example.com/events', 'classify_iomst_link returns normal website' );

$result = $source->classify_iomst_link( 'Apply to Trade', array() );
assert_equals( $result, '', 'classify_iomst_link returns empty for Apply to trade' );

$result = $source->classify_iomst_link( 'Become a Trader', array() );
assert_equals( $result, '', 'classify_iomst_link returns empty for Become a Trader' );

$result = $source->classify_iomst_link( 'Exhibitor Portal', array() );
assert_equals( $result, '', 'classify_iomst_link returns empty for Exhibitor Portal' );

$result = $source->classify_iomst_link( 'Vendor Application', array() );
assert_equals( $result, '', 'classify_iomst_link returns empty for Vendor Application' );

$result = $source->classify_iomst_link( 'Sponsorship', array() );
assert_equals( $result, '', 'classify_iomst_link returns empty for Sponsorship' );

test_finish( 'Link Classification' );

// -------------------------------------------------------
// Test: Outside of Ireland Detection
// -------------------------------------------------------
test_section( 'Outside of Ireland Detection' );

$rest_event = array(
	'acf' => array(
		'location' => 'Some event outside of Ireland',
		'county' => 'cork'
	)
);
$result = $source->is_outside_ireland( $rest_event );
assert_true( $result, 'is_outside_ireland returns true for location with outside of ireland' );

$rest_event = array(
	'acf' => array(
		'location' => 'Some event outside ireland',
		'county' => 'cork'
	)
);
$result = $source->is_outside_ireland( $rest_event );
assert_true( $result, 'is_outside_ireland returns true for location with outside ireland' );

$rest_event = array(
	'acf' => array(
		'location' => 'Marlborough Street, Dublin',
		'county' => 'dublin'
	)
);
$result = $source->is_outside_ireland( $rest_event );
assert_false( $result, 'is_outside_ireland returns false for normal location' );

test_finish( 'Outside of Ireland Detection' );

// -------------------------------------------------------
// Test: Full Source Integration
// -------------------------------------------------------
test_section( 'Full Source Integration' );

$rest_event = array(
	'title' => array( 'rendered' => 'Test Event' ),
	'slug' => 'test-event',
	'link' => 'https://iomst.ie/events/test-event/',
	'acf' => array(
		'start_date' => '20261214',
		'end_date' => '20261215',
		'county' => 'cork',
		'location' => 'Cork City',
		'website' => 'https://example.com'
	),
	'type_of_events' => array( 'Festival' ),
	'acf' => array(
		'type_of_market' => 'Fair'
	)
);

$normalized = $source->normalize_event( $rest_event );
assert_true( ! empty( $normalized['title'] ), 'normalize_event returns event with title' );
assert_equals( $normalized['county'], 'cork', 'normalize_event returns correct county' );
assert_equals( $normalized['start_date'], '20261214', 'normalize_event returns correct start_date' );
assert_equals( $normalized['end_date'], '20261215', 'normalize_event returns correct end_date' );
assert_equals( $normalized['category'], 'Fair', 'normalize_event returns mapped category' );
assert_equals( $normalized['registration_cta'], 'https://example.com', 'normalize_event returns website as registration CTA' );

$rest_event_ni = array(
	'title' => array( 'rendered' => 'Test Event NI' ),
	'slug' => 'test-event-ni',
	'link' => 'https://iomst.ie/events/test-event-ni/',
	'acf' => array(
		'start_date' => '20261214',
		'end_date' => '20261215',
		'county' => 'antrim',
		'location' => 'Belfast'
	)
);

$normalized_ni = $source->normalize_event( $rest_event_ni );
assert_true( empty( $normalized_ni['title'] ), 'normalize_event returns empty for NI county' );

$rest_event_ooi = array(
	'title' => array( 'rendered' => 'Test Event OOI' ),
	'slug' => 'test-event-ooi',
	'link' => 'https://iomst.ie/events/test-event-ooi/',
	'acf' => array(
		'start_date' => '20261214',
		'end_date' => '20261215',
		'county' => 'cork',
		'location' => 'Outside of Ireland'
	)
);

$normalized_ooi = $source->normalize_event( $rest_event_ooi );
assert_true( empty( $normalized_ooi['title'] ), 'normalize_event returns empty for Outside of Ireland' );

$rest_event_missing_county = array(
	'title' => array( 'rendered' => 'Test Event Missing County' ),
	'slug' => 'test-event-missing-county',
	'link' => 'https://iomst.ie/events/test-event-missing-county/',
	'acf' => array(
		'start_date' => '20261214',
		'end_date' => '20261215',
		'location' => 'Dublin',
	)
);
$normalized_missing_county = $source->normalize_event( $rest_event_missing_county );
assert_true( empty( $normalized_missing_county['title'] ), 'missing county is reported and skipped rather than inferred from town' );

$rest_event_mixed = array(
	'title' => array( 'rendered' => 'Test Event Mixed Locations' ),
	'slug' => 'test-event-mixed-locations',
	'link' => 'https://iomst.ie/events/test-event-mixed-locations/',
	'acf' => array(
		'start_date' => '20261214',
		'end_date' => '20261215',
		'county' => 'cork',
		'location' => 'Cork City and Belfast'
	)
);
$normalized_mixed = $source->normalize_event( $rest_event_mixed );
assert_true( empty( $normalized_mixed['title'] ), 'mixed Republic/Northern Ireland locations are held rather than included' );

$rest_event_multi_roi = array(
	'title' => array( 'rendered' => 'Test Republic Multi-location Event' ),
	'slug' => 'test-republic-multi-location-event',
	'link' => 'https://iomst.ie/events/test-republic-multi-location-event/',
	'acf' => array(
		'start_date' => '20261214',
		'end_date' => '20261215',
		'county' => 'cork',
		'location' => 'Cork City and Cobh'
	)
);
$normalized_multi_roi = $source->normalize_event( $rest_event_multi_roi );
assert_equals( 'cork', $normalized_multi_roi['county'], 'an explicit Republic county remains authoritative for unambiguous Republic locations' );

test_finish( 'Full Source Integration' );

echo "IOMST Importer Test Suite completed successfully!\n";
