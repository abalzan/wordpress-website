<?php
defined( 'ABSPATH' ) || exit;

class Conexao_Source_Iomst extends Conexao_Source_Base {

	const REST_BASE         = 'https://iomst.ie/wp-json/wp/v2/events';
	const PER_PAGE          = 100;
	const MAX_DETAIL_PAGES  = 0;
	const CRAWL_DELAY       = 0;

	/**
	 * Northern Ireland names are exclusion aliases, not repository counties.
	 */
	const NI_ALIASES = array(
		'antrim',
		'armagh',
		'down',
		'fermanagh',
		'tyrone',
		'derry',
		'londonderry',
	);

	const NI_LOCATION_MARKERS = array(
		'belfast',
		'lisburn',
		'newry',
		'bangor',
		'enniskillen',
		'ballymena',
		'craigavon',
	);

	public function get_id() {
		return 'iomst';
	}

	public function fetch_events() {
		return array();
	}

	protected function fetch_rest_page( $base_url, $page ) {
		return array( 'body' => array(), 'headers' => array() );
	}

	protected function normalize_event( $rest_event ) {
		$normalized = array(
			'source' => 'iomst',
			'source_id' => '',
			'title' => '',
			'url' => '',
			'start_date' => '',
			'end_date' => '',
			'start_time' => '',
			'end_time' => '',
			'location' => '',
			'county' => '',
			'category' => '',
			'registration_cta' => '',
			'source_url' => '',
			'_event_source' => 'iomst',
			'_event_source_id' => '',
			'_enrichment' => array(),
		);

		$acf = isset( $rest_event['acf'] ) && is_array( $rest_event['acf'] ) ? $rest_event['acf'] : array();
		$county = $this->normalize_county_slug( $acf['county'] ?? '' );
		$location = isset( $acf['location'] ) ? wp_strip_all_tags( (string) $acf['location'] ) : '';

		if ( '' === $county || 'ni-excluded' === $county || $this->is_outside_ireland( $rest_event ) ) {
			return $normalized;
		}
		if ( $this->has_mixed_or_northern_location( $location ) ) {
			return $normalized;
		}

		$title = isset( $rest_event['title']['rendered'] ) ? wp_strip_all_tags( (string) $rest_event['title']['rendered'] ) : '';
		$start_date = isset( $acf['start_date'] ) ? (string) $acf['start_date'] : '';
		$end_date = isset( $acf['end_date'] ) ? (string) $acf['end_date'] : '';
		if ( '' === $title || ! $this->validate_yyyymdd( $start_date ) ) {
			return $normalized;
		}

		$source_id = isset( $rest_event['id'] ) ? (string) $rest_event['id'] : '';
		$url = isset( $rest_event['link'] ) ? esc_url_raw( (string) $rest_event['link'] ) : '';
		$category = $this->map_category(
			isset( $acf['type_of_market'] ) ? (string) $acf['type_of_market'] : '',
			isset( $rest_event['type_of_events'] ) && is_array( $rest_event['type_of_events'] ) ? $rest_event['type_of_events'] : array()
		);
		$website = isset( $acf['website'] ) ? esc_url_raw( (string) $acf['website'] ) : '';
		$registration_cta = $this->classify_iomst_link( $website, array() );

		$normalized['source_id'] = $source_id;
		$normalized['title'] = $title;
		$normalized['url'] = $url;
		$normalized['start_date'] = $start_date;
		$normalized['end_date'] = $this->validate_yyyymdd( $end_date ) ? $end_date : '';
		$normalized['location'] = $location;
		$normalized['county'] = $county;
		$normalized['category'] = $category;
		$normalized['registration_cta'] = $registration_cta;
		$normalized['source_url'] = $url;
		$normalized['_event_source_id'] = $source_id;

		return $normalized;
	}

	/**
	 * Resolve an IOMST county only against the Republic of Ireland registry.
	 *
	 * Northern Ireland names are returned as a sentry so callers can exclude
	 * them explicitly. Unverified, missing, and ambiguous values remain empty.
	 *
	 * @param mixed $value Source county value.
	 * @return string Canonical ROI slug, ni-excluded, or empty.
	 */
	public function normalize_county_slug( $value ) {
		$text = is_string( $value ) ? sanitize_text_field( $value ) : '';
		$lower = strtolower( trim( remove_accents( $text ) ) );
		$lower = (string) preg_replace( '/^(?:county|co\.?)\s+/i', '', $lower );
		if ( '' === $lower ) {
			return '';
		}
		if ( in_array( $lower, self::NI_ALIASES, true ) ) {
			return 'ni-excluded';
		}
		if ( class_exists( 'Conexao_Counties' ) ) {
			return Conexao_Counties::normalize( $value );
		}
		return '';
	}

	/**
	 * Validate an authoritative source date in YYYYMMDD form.
	 *
	 * @param string $value Source date.
	 * @return bool
	 */
	public function validate_yyyymdd( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{8}$/', $value ) ) {
			return false;
		}
		$year = (int) substr( $value, 0, 4 );
		$month = (int) substr( $value, 4, 2 );
		$day = (int) substr( $value, 6, 2 );
		return checkdate( $month, $day, $year );
	}

	/**
	 * Europe/Dublin timestamp for the source eligibility boundary.
	 *
	 * @return int
	 */
	public function get_europe_dublin_now() {
		$timezone = new DateTimeZone( 'Europe/Dublin' );
		$now = new DateTime( 'now', $timezone );
		return $now->getTimestamp();
	}

	public function yyyymdd_to_timestamp( $value ) {
		if ( ! $this->validate_yyyymdd( $value ) ) {
			return false;
		}
		$date = DateTime::createFromFormat( '!Ymd', $value, new DateTimeZone( 'Europe/Dublin' ) );
		return false === $date ? false : $date->getTimestamp();
	}

	public function map_category( $type_of_market, $type_of_events ) {
		$map = array(
			'Christmas' => 'Christmas',
			'Fair' => 'Fair',
			'Agricultural' => 'Agriculture',
			'Festival' => 'Festival',
			'Weekly' => 'Weekly',
		);
		$value = is_string( $type_of_market ) ? trim( $type_of_market ) : '';
		if ( isset( $map[ $value ] ) ) {
			return $map[ $value ];
		}
		if ( is_array( $type_of_events ) ) {
			foreach ( $type_of_events as $candidate ) {
				$candidate = is_string( $candidate ) ? trim( $candidate ) : '';
				if ( isset( $map[ $candidate ] ) ) {
					return $map[ $candidate ];
				}
			}
		}
		return '';
	}

	public function classify_iomst_link( $link, $labels ) {
		unset( $labels );
		if ( ! is_string( $link ) ) {
			return '';
		}
		$lower = strtolower( trim( $link ) );
		foreach ( array( 'apply to trade', 'become a trader', 'exhibitor portal', 'vendor application', 'sponsorship' ) as $excluded ) {
			if ( false !== strpos( $lower, $excluded ) ) {
				return '';
			}
		}
		return '' !== $lower ? esc_url_raw( $link ) : '';
	}

	public function is_outside_ireland( $rest_event ) {
		$values = array();
		if ( isset( $rest_event['acf']['location'] ) ) {
			$values[] = (string) $rest_event['acf']['location'];
		}
		if ( isset( $rest_event['acf']['county'] ) ) {
			$values[] = (string) $rest_event['acf']['county'];
		}
		foreach ( $values as $value ) {
			$lower = strtolower( wp_strip_all_tags( $value ) );
			if ( false !== strpos( $lower, 'outside of ireland' ) || false !== strpos( $lower, 'outside ireland' ) ) {
				return true;
			}
		}
		return false;
	}

	private function has_mixed_or_northern_location( $location ) {
		$lower = strtolower( remove_accents( wp_strip_all_tags( $location ) ) );
		$markers = array_merge( self::NI_ALIASES, self::NI_LOCATION_MARKERS );
		foreach ( $markers as $alias ) {
			if ( preg_match( '/(?:^|[^a-z])' . preg_quote( $alias, '/' ) . '(?:[^a-z]|$)/i', $lower ) ) {
				return true;
			}
		}
		return false;
	}

}
