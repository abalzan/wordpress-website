<?php
defined( 'ABSPATH' ) || exit;

class Conexao_Source_Iomst extends Conexao_Source_Base {

	const REST_BASE         = 'https://iomst.ie/wp-json/wp/v2/events';
	const PER_PAGE          = 100;
	const MAX_DETAIL_PAGES  = 0;
	const CRAWL_DELAY       = 0;

	const ROI_COUNTIES = array();

	const NI_ALIASES = array();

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
		return array(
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
	}

}
