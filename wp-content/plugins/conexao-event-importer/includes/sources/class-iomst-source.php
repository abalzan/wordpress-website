<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- follows the established source-handler filename convention.
/**
 * Importer handler for IOMST's public Events CPT.
 *
 * @package Conexao_Event_Importer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Public Events CPT source handler for IOMST.
 */
class Conexao_Source_Iomst extends Conexao_Source_Base {

	const REST_BASE = 'https://iomst.ie/wp-json/wp/v2/events';
	const PER_PAGE  = 100;
	const MAX_PAGES = 100;

	/**
	 * Source event labels that have an explicit, reviewed category mapping.
	 *
	 * Scheduling labels (Monthly, Weekly, Multiple Dates) are intentionally
	 * absent: they are not categories and do not create recurrence metadata.
	 *
	 * @var array<string, string>
	 */
	const CATEGORY_MAP = array(
		'agricultural'      => 'Agriculture',
		'car boot'          => 'Market',
		'christmas'         => 'Christmas',
		'christmas festival' => 'Christmas',
		'christmas fair'    => 'Fair',
		'event'             => 'Event',
		'exhibition'        => 'Exhibition',
		'fair'              => 'Fair',
		'festival'          => 'Festival',
		'halloween'         => 'Halloween',
		'market'            => 'Market',
		'show'              => 'Show',
	);

	/**
	 * Northern Ireland county names and aliases; these are exclusion sentinels,
	 * never entries in the Conexão county registry.
	 *
	 * @var string[]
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

	/**
	 * Get the source identifier.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'iomst';
	}

	/**
	 * Fetch and validate the complete public Events CPT listing.
	 *
	 * Records outside the Republic-only geographic scope are logged and held.
	 * A failed or inconsistent REST page marks this walk incomplete, preventing
	 * the importer from treating missing records as removed upstream.
	 *
	 * @return array[]
	 * @throws Conexao_Source_Fetch_Exception When the first REST request fails.
	 */
	public function fetch_events() {
		$base_url = $this->get_rest_base_url();
		$first    = $this->fetch_rest_page( $base_url, 1 );

		if ( ! $this->is_list( $first['body'] ) ) {
			$this->mark_incomplete( 'The first REST response was not a JSON event list.' );
			return array();
		}

		$total       = $this->parse_header_integer( $first['response'], 'x-wp-total' );
		$total_pages = $this->parse_header_integer( $first['response'], 'x-wp-totalpages' );
		if ( false === $total || false === $total_pages ) {
			$this->mark_incomplete( 'The REST response omitted valid pagination totals.' );
			return array();
		}

		if ( 0 === $total ) {
			if ( ! in_array( $total_pages, array( 0, 1 ), true ) || ! empty( $first['body'] ) ) {
				$this->mark_incomplete( 'The empty REST listing had inconsistent pagination metadata.' );
			}
			return array();
		}

		$expected_pages = (int) ceil( $total / self::PER_PAGE );
		if ( $expected_pages > self::MAX_PAGES || $total_pages !== $expected_pages ) {
			$this->mark_incomplete( 'The REST listing exceeded the page bound or reported inconsistent pagination totals.' );
			return array();
		}

		$events             = array();
		$seen_ids           = array();
		$geography_skips    = array();
		$enumerated_records = 0;

		for ( $page = 1; $page <= $total_pages; ++$page ) {
			if ( 1 === $page ) {
				$page_data = $first;
			} else {
				try {
					$page_data = $this->fetch_rest_page( $base_url, $page );
				} catch ( Conexao_Source_Fetch_Exception $exception ) {
					$this->mark_incomplete(
						sprintf( 'REST page %d failed with HTTP status %d.', $page, $exception->get_http_status() )
					);
					break;
				}
			}

			$body = $page_data['body'];
			if ( ! $this->is_list( $body ) ) {
				$this->mark_incomplete( sprintf( 'REST page %d was not a JSON event list.', $page ) );
				break;
			}

			$page_total       = $this->parse_header_integer( $page_data['response'], 'x-wp-total' );
			$page_total_pages = $this->parse_header_integer( $page_data['response'], 'x-wp-totalpages' );
			$expected_count   = min( self::PER_PAGE, $total - ( ( $page - 1 ) * self::PER_PAGE ) );
			if ( $page_total !== $total || $page_total_pages !== $total_pages || count( $body ) !== $expected_count ) {
				$this->mark_incomplete( sprintf( 'REST page %d did not match the initial pagination totals.', $page ) );
				break;
			}

			foreach ( $body as $item ) {
				++$enumerated_records;
				if ( ! is_array( $item ) || ! isset( $item['id'] ) || ! ctype_digit( (string) $item['id'] ) || (int) $item['id'] < 1 ) {
					$this->mark_incomplete( sprintf( 'REST page %d contained an event without a stable positive REST ID.', $page ) );
					continue;
				}

				$source_id = (string) $item['id'];
				if ( isset( $seen_ids[ $source_id ] ) ) {
					$this->mark_incomplete( sprintf( 'REST page %d repeated REST ID %s.', $page, $source_id ) );
					continue;
				}
				$seen_ids[ $source_id ] = true;

				if ( ! isset( $item['status'] ) || 'publish' !== (string) $item['status'] ) {
					$this->mark_incomplete( sprintf( 'REST page %d returned a record outside the public published listing.', $page ) );
					continue;
				}

				$decision = $this->geographic_decision( $item );
				if ( empty( $decision['eligible'] ) ) {
					$reason = (string) $decision['reason'];
					$geography_skips[ $reason ] = isset( $geography_skips[ $reason ] )
						? $geography_skips[ $reason ] + 1
						: 1;
					$this->log_geography_skip( $item, $reason );
					continue;
				}

				$event = $this->to_raw_event( $item, $decision['county'] );
				if ( null !== $event ) {
					$events[] = $event;
				}
			}
		}

		if ( $this->is_fetch_complete() && $enumerated_records !== $total ) {
			$this->mark_incomplete( 'The enumerated record count did not match X-WP-Total.' );
		}

		Conexao_Import_Log::add(
			$this->get_id(),
			$this->is_fetch_complete() ? 'info' : 'warning',
			sprintf(
				'IOMST REST enumeration: %1$d of %2$d records passed geographic checks; %3$d held for geographic review.',
				count( $events ),
				$enumerated_records,
				array_sum( $geography_skips )
			),
			array(
				'pages'           => $total_pages,
				'expected_total'  => $total,
				'enumerated'      => $enumerated_records,
				'geography_skips' => $geography_skips,
				'complete'        => $this->is_fetch_complete() ? '1' : '0',
			)
		);

		return $events;
	}

	/**
	 * Decide whether all source-provided geographic facts establish ROI scope.
	 *
	 * No county is inferred from location text, a town, an address, or postcode.
	 * Multiple locations are accepted only when each listed location explicitly
	 * names an approved Republic county that is also in the source county field.
	 *
	 * @param array $rest_event REST event.
	 * @return array{eligible: bool, county: string, reason: string}
	 */
	public function geographic_decision( $rest_event ) {
		$acf      = isset( $rest_event['acf'] ) && is_array( $rest_event['acf'] ) ? $rest_event['acf'] : array();
		$county   = isset( $acf['county'] ) && is_string( $acf['county'] ) ? trim( $acf['county'] ) : '';
		$location = isset( $acf['location'] ) && is_string( $acf['location'] ) ? $acf['location'] : '';

		if ( $this->is_outside_ireland( $rest_event ) ) {
			return array(
				'eligible' => false,
				'county'   => '',
				'reason'   => 'outside_of_ireland',
			);
		}

		if ( $this->contains_ni_alias( $county ) || $this->contains_ni_alias( $location ) ) {
			return array(
				'eligible' => false,
				'county'   => '',
				'reason'   => 'northern_ireland_location',
			);
		}

		$county_slugs = $this->normalize_county_list( $county );
		if ( empty( $county_slugs ) ) {
			return array(
				'eligible' => false,
				'county'   => '',
				'reason'   => '' === $county
					? 'missing_county'
					: 'ambiguous_or_unrecognized_county',
			);
		}

		$location_parts = $this->split_multiple_locations( $location );
		if ( count( $location_parts ) > 1 ) {
			foreach ( $location_parts as $part ) {
				$part_counties = $this->find_explicit_counties( $part );
				if ( empty( $part_counties ) ) {
					return array(
						'eligible' => false,
						'county'   => '',
						'reason'   => 'ambiguous_multiple_locations',
					);
				}
				foreach ( $part_counties as $part_county ) {
					if ( ! in_array( $part_county, $county_slugs, true ) ) {
						return array(
							'eligible' => false,
							'county'   => '',
							'reason'   => 'mixed_or_conflicting_locations',
						);
					}
				}
			}
		}

		$location_counties = $this->find_explicit_counties( $location );
		foreach ( $location_counties as $location_county ) {
			if ( ! in_array( $location_county, $county_slugs, true ) ) {
				return array(
					'eligible' => false,
					'county'   => '',
					'reason'   => 'conflicting_location_county',
				);
			}
		}

		if ( count( $county_slugs ) > 1 ) {
			return array(
				'eligible' => false,
				'county'   => '',
				'reason'   => 'multiple_republic_counties_not_representable',
			);
		}

		return array(
			'eligible' => true,
			'county'   => reset( $county_slugs ),
			'reason'   => '',
		);
	}

	/**
	 * Normalize one source county value through the shared 26-county registry.
	 *
	 * @param mixed $value Source county value.
	 * @return string Canonical ROI slug, `ni-excluded`, or empty.
	 */
	public function normalize_county_slug( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$county = sanitize_text_field( $value );
		if ( $this->contains_ni_alias( $county ) ) {
			return 'ni-excluded';
		}

		if ( class_exists( 'Conexao_Data_Model_Counties' ) ) {
			return Conexao_Data_Model_Counties::normalize( $county );
		}

		return '';
	}

	/**
	 * Check source county and location fields for an explicit outside-Ireland
	 * classification.
	 *
	 * @param array $rest_event REST event.
	 * @return bool
	 */
	public function is_outside_ireland( $rest_event ) {
		$acf = isset( $rest_event['acf'] ) && is_array( $rest_event['acf'] ) ? $rest_event['acf'] : array();
		foreach ( array( 'county', 'location' ) as $field ) {
			if ( ! isset( $acf[ $field ] ) || ! is_string( $acf[ $field ] ) ) {
				continue;
			}
			$value = strtolower( remove_accents( wp_strip_all_tags( $acf[ $field ] ) ) );
			if ( preg_match( '/\boutside(?:\s+of)?\s+ireland\b/', $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Convert a strictly valid ACF YYYYMMDD date to the shared date-only shape.
	 *
	 * The source dates are calendar dates, not UTC instants; Europe/Dublin is
	 * used only to establish the source's date interpretation, with no offset
	 * conversion applied to the date itself.
	 *
	 * @param mixed $value ACF date value.
	 * @return string Y-m-d or empty when invalid.
	 */
	public function normalize_iomst_date( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{8}$/', $value ) ) {
			return '';
		}
		$year  = (int) substr( $value, 0, 4 );
		$month = (int) substr( $value, 4, 2 );
		$day   = (int) substr( $value, 6, 2 );
		if ( ! checkdate( $month, $day, $year ) ) {
			return '';
		}

		$date = DateTimeImmutable::createFromFormat(
			'!Ymd',
			$value,
			new DateTimeZone( 'Europe/Dublin' )
		);

		return false === $date ? '' : $date->format( 'Y-m-d' );
	}

	/**
	 * Map an explicitly known source event label to a known taxonomy label.
	 *
	 * Recurrence/scheduling labels and unknown labels intentionally map to none.
	 *
	 * @param mixed $type_of_market ACF type label.
	 * @param mixed $type_of_events REST taxonomy labels.
	 * @return string Mapped category label or empty.
	 */
	public function map_category( $type_of_market, $type_of_events ) {
		$candidates = array();
		if ( is_string( $type_of_market ) && '' !== trim( $type_of_market ) ) {
			$candidates[] = $type_of_market;
		}
		if ( is_array( $type_of_events ) ) {
			foreach ( $type_of_events as $candidate ) {
				if ( is_string( $candidate ) && '' !== trim( $candidate ) ) {
					$candidates[] = $candidate;
				}
			}
		}

		foreach ( $candidates as $candidate ) {
			$key = strtolower( trim( sanitize_text_field( $candidate ) ) );
			if ( isset( self::CATEGORY_MAP[ $key ] ) ) {
				return self::CATEGORY_MAP[ $key ];
			}
		}

		return '';
	}

	/**
	 * Fetch one REST page with the shared request budget, reuse, and backoff
	 * helpers while preserving response headers for pagination validation.
	 *
	 * @param string $base_url REST collection URL.
	 * @param int    $page     1-based page number.
	 * @return array{body: array, response: array}
	 * @throws Conexao_Source_Fetch_Exception On transport or HTTP failure.
	 */
	protected function fetch_rest_page( $base_url, $page ) {
		$url = add_query_arg(
			array(
				'per_page' => self::PER_PAGE,
				'page'     => (int) $page,
				'status'   => 'publish',
				'_fields'  => 'id,link,status,title,acf.start_date,acf.end_date,acf.county,acf.location,acf.type_of_market,acf.website,acf.how_to_apply_to_trade,type_of_events',
			),
			$base_url
		);
		$args = array(
			'timeout'    => 30,
			'user-agent' => $this->get_http_user_agent(),
			'headers'    => array(
				'Accept' => 'application/json',
			),
		);

		$attempts = max( 1, (int) apply_filters( 'conexao_event_importer_http_max_retries', self::HTTP_MAX_RETRIES ) );
		$last_code = 0;

		for ( $attempt = 1; $attempt <= $attempts; ++$attempt ) {
			$this->respect_request_delay();
			$response = $this->request_get( $url, $args );
			$this->http_last_request_time = microtime( true );

			if ( is_wp_error( $response ) ) {
				if ( $attempt < $attempts ) {
					$this->http_backoff( $attempt );
					continue;
				}
				throw new Conexao_Source_Fetch_Exception(
					esc_html( 'IOMST REST transport failed: ' . sanitize_text_field( $response->get_error_message() ) ),
					0
				);
			}

			$last_code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 === $last_code ) {
				$decoded = json_decode( wp_remote_retrieve_body( $response ), true );
				return array(
					'body'     => is_array( $decoded ) ? $decoded : null,
					'response' => $response,
				);
			}

			if ( ! self::is_retryable_status( $last_code ) || $attempt >= $attempts ) {
				throw new Conexao_Source_Fetch_Exception(
					esc_html( 'IOMST REST returned HTTP ' . (string) $last_code . '.' ),
					absint( $last_code )
				);
			}

			$retry_after = wp_remote_retrieve_header( $response, 'retry-after' );
			$this->http_backoff(
				$attempt,
				'' !== (string) $retry_after ? self::parse_retry_after( $retry_after ) : null
			);
		}

		throw new Conexao_Source_Fetch_Exception(
			esc_html( 'IOMST REST request exhausted its retry limit.' ),
			absint( $last_code )
		);
	}

	/**
	 * Validate the configured endpoint to prevent source configuration from
	 * redirecting this public-source handler to an unrelated host.
	 *
	 * @return string Valid IOMST collection URL.
	 * @throws Conexao_Source_Fetch_Exception When the configured URL is invalid.
	 */
	protected function get_rest_base_url() {
		$url   = isset( $this->config['url'] ) && is_string( $this->config['url'] )
			? trim( $this->config['url'] )
			: self::REST_BASE;
		$parts = wp_parse_url( $url );

		if (
			! is_array( $parts )
			|| 'https' !== strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' )
			|| 'iomst.ie' !== strtolower( isset( $parts['host'] ) ? $parts['host'] : '' )
			|| '/wp-json/wp/v2/events' !== ( isset( $parts['path'] ) ? $parts['path'] : '' )
		) {
			throw new Conexao_Source_Fetch_Exception( 'The IOMST source URL is not the approved public Events CPT endpoint.', 0 );
		}

		return self::REST_BASE;
	}

	/**
	 * Convert a public REST event to the shared importer's raw-event shape.
	 *
	 * @param array  $item   REST event.
	 * @param string $county Canonical county slug from the explicit ACF field.
	 * @return array|null Raw event, or null when the canonical source URL is invalid.
	 */
	protected function to_raw_event( $item, $county ) {
		$acf = isset( $item['acf'] ) && is_array( $item['acf'] ) ? $item['acf'] : array();
		$url = $this->canonical_event_url( isset( $item['link'] ) ? $item['link'] : '' );
		if ( '' === $url ) {
			$this->log_geography_skip( $item, 'invalid_canonical_source_url' );
			return null;
		}

		$title = isset( $item['title']['rendered'] ) && is_string( $item['title']['rendered'] )
			? html_entity_decode( wp_strip_all_tags( $item['title']['rendered'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' )
			: '';
		$location = isset( $acf['location'] ) && is_string( $acf['location'] )
			? trim( html_entity_decode( wp_strip_all_tags( $acf['location'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) )
			: '';
		$category = $this->map_category(
			isset( $acf['type_of_market'] ) ? $acf['type_of_market'] : '',
			isset( $item['type_of_events'] ) ? $item['type_of_events'] : array()
		);

		if ( '' !== $category && ! term_exists( $category, 'conexao_category' ) ) {
			Conexao_Import_Log::add(
				$this->get_id(),
				'warning',
				sprintf( 'IOMST mapped category term "%s" does not exist; no term will be created.', $category ),
				array( 'event_id' => (string) $item['id'] )
			);
			$category = '';
		}

		return array(
			'source'     => 'iomst',
			'source_id'  => (string) $item['id'],
			'title'      => trim( $title ),
			'url'        => $url,
			'start_date' => $this->normalize_iomst_date( isset( $acf['start_date'] ) ? $acf['start_date'] : '' ),
			'end_date'   => $this->normalize_iomst_date( isset( $acf['end_date'] ) ? $acf['end_date'] : '' ),
			'location'   => $location,
			'county'     => Conexao_Data_Model_Counties::name_for( $county ),
			'category'   => $category,
			'generate_map_url' => false,
			// ACF `website` is unlabeled and the shared event contract has no
			// attendee-ticket field. Trade/application links are never copied.
			// Only the canonical IOMST event URL is stored as source_url.
			'description' => '',
			'image'       => '',
			'price'       => '',
		);
	}

	/**
	 * Normalize one or more explicit source counties against the shared registry.
	 *
	 * @param string $value Raw ACF county value.
	 * @return string[] Canonical ROI county slugs, or empty on ambiguity/exclusion.
	 */
	protected function normalize_county_list( $value ) {
		$value = trim( wp_strip_all_tags( $value ) );
		if ( '' === $value || $this->contains_ni_alias( $value ) || $this->is_outside_ireland( array( 'acf' => array( 'county' => $value ) ) ) ) {
			return array();
		}

		$parts = preg_split( '/\s*(?:,|;|\||\band\b|&|\/|\R)\s*/i', $value );
		if ( ! is_array( $parts ) ) {
			return array();
		}

		$counties = array();
		foreach ( $parts as $part ) {
			$slug = $this->normalize_county_slug( trim( $part ) );
			if ( '' === $slug || 'ni-excluded' === $slug ) {
				return array();
			}
			$counties[] = $slug;
		}

		return array_values( array_unique( $counties ) );
	}

	/**
	 * Find county names carrying an explicit County/Co. marker in location text.
	 *
	 * @param string $location One location component.
	 * @return string[] Explicitly named ROI counties.
	 */
	protected function find_explicit_counties( $location ) {
		$location = strtolower( remove_accents( wp_strip_all_tags( $location ) ) );
		$counties = array();

		if ( ! class_exists( 'Conexao_Data_Model_Counties' ) ) {
			return array();
		}

		foreach ( Conexao_Data_Model_Counties::all() as $slug => $name ) {
			$name = strtolower( remove_accents( $name ) );
			$quoted_name = preg_quote( $name, '/' );
			if (
				preg_match(
					'/(?:^|[^a-z])(?:(?:county|co\.?)\s+' . $quoted_name . '|' . $quoted_name . '\s+county)(?:[^a-z]|$)/',
					$location
				)
			) {
				$counties[] = $slug;
			}
		}

		return array_values( array_unique( $counties ) );
	}

	/**
	 * Split only common explicit separators used to list multiple locations.
	 *
	 * @param string $location Source location field.
	 * @return string[] Non-empty location components.
	 */
	protected function split_multiple_locations( $location ) {
		$parts = preg_split( '/(?:\R|;|\||\s+\band\b\s+|\s*&\s*|\s+\/\s+)/i', wp_strip_all_tags( $location ) );
		if ( ! is_array( $parts ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map( 'trim', $parts ),
				function ( $part ) {
					return '' !== $part;
				}
			)
		);
	}

	/**
	 * Whether a value explicitly names a Northern Ireland county or alias.
	 *
	 * @param string $value Source county or location text.
	 * @return bool
	 */
	protected function contains_ni_alias( $value ) {
		$value = strtolower( remove_accents( wp_strip_all_tags( $value ) ) );
		foreach ( self::NI_ALIASES as $alias ) {
			if ( preg_match( '/(?:^|[^a-z])' . preg_quote( $alias, '/' ) . '(?:[^a-z]|$)/', $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Validate a canonical source URL as an IOMST Events CPT permalink.
	 *
	 * @param mixed $url REST link.
	 * @return string Safe canonical URL or empty.
	 */
	protected function canonical_event_url( $url ) {
		if ( ! is_string( $url ) ) {
			return '';
		}
		$url   = esc_url_raw( $url );
		$parts = wp_parse_url( $url );
		if (
			! is_array( $parts )
			|| 'https' !== strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' )
			|| 'iomst.ie' !== strtolower( isset( $parts['host'] ) ? $parts['host'] : '' )
			|| 0 !== strpos( isset( $parts['path'] ) ? $parts['path'] : '', '/events/' )
		) {
			return '';
		}
		return $url;
	}

	/**
	 * Parse a non-negative integer pagination header.
	 *
	 * @param array  $response HTTP response.
	 * @param string $header   Header name.
	 * @return int|false
	 */
	protected function parse_header_integer( $response, $header ) {
		$value = (string) wp_remote_retrieve_header( $response, $header );
		return preg_match( '/^\d+$/', $value ) ? (int) $value : false;
	}

	/**
	 * Check whether a decoded JSON array is a sequential list.
	 *
	 * @param mixed $value Decoded JSON.
	 * @return bool
	 */
	protected function is_list( $value ) {
		if ( ! is_array( $value ) ) {
			return false;
		}
		foreach ( array_keys( $value ) as $index => $key ) {
			if ( $index !== $key ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Log one held geographic/source record without copying its location data.
	 *
	 * @param array  $item   REST event.
	 * @param string $reason Machine-readable hold reason.
	 * @return void
	 */
	protected function log_geography_skip( $item, $reason ) {
		$title = isset( $item['title']['rendered'] ) && is_string( $item['title']['rendered'] )
			? trim( html_entity_decode( wp_strip_all_tags( $item['title']['rendered'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) )
			: '(untitled event)';
		Conexao_Import_Log::add(
			$this->get_id(),
			'warning',
			sprintf( 'IOMST event held for geographic/source review: %s (%s).', $title, $reason ),
			array(
				'event_id' => isset( $item['id'] ) ? (string) $item['id'] : '',
				'reason'   => sanitize_key( $reason ),
			)
		);
	}

	/**
	 * Mark the walk incomplete and record its specific cause.
	 *
	 * @param string $reason Incomplete enumeration reason.
	 * @return void
	 */
	protected function mark_incomplete( $reason ) {
		$this->mark_fetch_incomplete();
		Conexao_Import_Log::add(
			$this->get_id(),
			'warning',
			'IOMST enumeration incomplete: ' . sanitize_text_field( $reason ),
			array( 'complete' => '0' )
		);
	}
}
