<?php
/**
 * Core event importer engine.
 *
 * Orchestrates fetching, normalizing, deduplicating, and storing events
 * from configured sources into the central WordPress event database.
 *
 * Error handling: each event is processed inside its own try/catch so a
 * single failing event never aborts the remaining events in the source.
 * Global failures (API unreachable, malformed source data, etc.) are
 * reported as fatal errors while per-event failures are reported with
 * the event title and a human-readable reason.
 *
 * @package Conexao_Event_Importer
 */

defined( 'ABSPATH' ) || exit;

class Conexao_Event_Importer_Engine {

	/**
	 * Bounded page size for the absence-reconciliation candidate enumeration.
	 *
	 * Stage 2 / P10. Reconciliation is keyset-paginated instead of asking for
	 * one arbitrary slice: 200 IDs per page is cheap, keeps the request count
	 * proportional, and never becomes a single unbounded query.
	 */
	const RECONCILIATION_PAGE_SIZE = 200;

	/**
	 * Absence-based status changes applied per batch after enumeration.
	 *
	 * Enumeration and mutation are separate phases; this bounds the mutation
	 * work per batch without affecting the completeness of the candidate set.
	 */
	const RECONCILIATION_BATCH_SIZE = 50;

	/** @var Conexao_Event_Sources */
	protected $sources;

	/** @var Conexao_Event_Location */
	protected $location;

	/** @var Conexao_Event_Normalizer */
	protected $normalizer;

	/** @var Conexao_Event_Deduplicator */
	protected $deduplicator;

	/** @var Conexao_Event_Image_Handler */
	protected $image_handler;

	/** @var string Stable parent run-group ID for the logical operation. */
	protected $current_run_id = '';

	/** @var string Unique child ID for the currently executing source attempt. */
	protected $current_source_run_id = '';

	/**
	 * Constructor.
	 *
	 * @param Conexao_Event_Sources  $sources  Sources manager.
	 * @param Conexao_Event_Location $location Location normalizer.
	 */
	public function __construct( Conexao_Event_Sources $sources, Conexao_Event_Location $location ) {
		$this->sources       = $sources;
		$this->location      = $location;
		$this->normalizer    = new Conexao_Event_Normalizer( $location );
		$this->deduplicator  = new Conexao_Event_Deduplicator();
		$this->image_handler = new Conexao_Event_Image_Handler();

		// Hook the "run source" filter used by the admin UI.
		add_filter( 'conexao_event_importer_run_source', array( $this, 'run_source' ), 10, 1 );

		// Hook the "run all" filter used by the admin dashboard.
		add_filter( 'conexao_event_importer_run_all', array( $this, 'run_all' ), 10, 1 );

		// Expose the current import run ID for structured log correlation.
		add_filter( 'conexao_event_importer_current_run_id', array( $this, 'get_current_run_id' ) );
		add_filter( 'conexao_event_importer_current_source_run_id', array( $this, 'get_current_source_run_id' ) );
	}

	/**
	 * Get the current import run ID.
	 *
	 * @return string
	 */
	public function get_current_run_id() {
		return $this->current_run_id;
	}

	/**
	 * Get the unique child source-run ID for structured history.
	 *
	 * @return string
	 */
	public function get_current_source_run_id() {
		return $this->current_source_run_id;
	}

	/**
	 * Open a fresh per-run HTTP scope.
	 *
	 * Both G4 mechanisms are scoped to a single run and neither is persistent:
	 *
	 * - `Conexao_Request_Reuse::begin_run()` empties the in-memory response
	 *   store, so a response fetched during a previous run can never satisfy
	 *   this one (no option, transient, table or file is ever written);
	 * - `Conexao_Request_Budget::begin_run()` zeroes the outbound request
	 *   counter and re-arms the ceiling.
	 *
	 * Called once for a logical run, and again for each child only for the
	 * request budget/reuse scope. Eventbrite pacing is intentionally reset only
	 * at the logical parent boundary.
	 *
	 * @param bool $new_logical_run Whether to reset the shared Eventbrite state.
	 *
	 * @return void
	 */
	protected function begin_run_scope( $new_logical_run = true ) {
		Conexao_Request_Reuse::begin_run();
		Conexao_Request_Budget::begin_run();

		// G5: the Eventbrite rate-limit state is run-scoped, exactly like the
		// request budget and the reuse store. A new run therefore always starts
		// able to try Eventbrite again, while sources later in THIS run honour
		// the cooldown already paid for by an earlier one.
		if ( $new_logical_run ) {
			Conexao_Eventbrite_Pacing::begin_run();
		}
	}

	/**
	 * Emit the per-run request accounting summary.
	 *
	 * One summary entry per run, never one entry per cache hit, so the operator
	 * log stays readable while still making a hit (no outbound request)
	 * distinguishable from a miss (an outbound request).
	 *
	 * @param string $source_id Source slug.
	 * @return void
	 */
	protected function log_request_scope_summary( $source_id ) {
		$reuse  = Conexao_Request_Reuse::get_stats();
		$budget = Conexao_Request_Budget::get_stats();

		if ( 0 === (int) $reuse['hits'] && 0 === (int) $reuse['misses']
			&& 0 === (int) $budget['used'] && 0 === (int) $budget['blocked'] ) {
			return;
		}

		Conexao_Import_Log::add(
			$source_id,
			'info',
			sprintf(
				/* translators: 1: reused response count, 2: outbound request count, 3: requests used of the ceiling, 4: the ceiling, 5: requests blocked by the ceiling */
				__( 'Request accounting: %1$d reused responses served with no outbound request; %2$d outbound requests sent, %3$d of the %4$d request budget used, %5$d requests blocked by the ceiling.', 'conexao-event-importer' ),
				(int) $reuse['hits'],
				(int) $budget['used'],
				(int) $budget['used'],
				(int) $budget['limit'],
				(int) $budget['blocked']
			),
			array( 'run_id' => $this->current_run_id )
		);
	}

	/**
	 * Run a full import across all active sources.
	 *
	 * Log entries generated during the run are buffered and persisted with a
	 * single bounded write when the run finishes (write-amplification fix).
	 * The finally block guarantees buffered entries survive early returns
	 * and unexpected exceptions.
	 *
	 * Returns a combined result array with per-source stats, event outcomes,
	 * and any fatal errors. Individual source failures do not stop other sources.
	 *
	 * @param array $args Optional arguments:
	 *   - dry_run   (bool)  Fetch/normalize/classify without writing anything.
	 *   - source_ids (array) Restrict the run to these source slugs.
	 * @return array Combined result array.
	 */
	public function run_all( $args = array() ) {
		Conexao_Import_Log::begin_run();
		try {
			return $this->run_all_unbuffered( $args );
		} finally {
			Conexao_Import_Log::end_run();
		}
	}

	/**
	 * Run a full import across all active sources (logging already scoped).
	 *
	 * @param array $args Optional arguments (see run_all()).
	 * @return array Combined result array.
	 */
	protected function run_all_unbuffered( $args = array() ) {
		$args    = wp_parse_args(
			is_array( $args ) ? $args : array(),
			array(
				'dry_run'    => false,
				'source_ids' => array(),
			)
		);
		$dry_run = ! empty( $args['dry_run'] );

		// Start a fresh run ID for the combined run.
		$this->current_run_id        = 'all-' . (string) microtime( true );
		$this->current_source_run_id = '';
		$this->begin_run_scope( true );

		$combined = array(
			'found'                => 0,
			'created'              => 0,
			'updated'              => 0,
			'unchanged'            => 0,
			'duplicates'           => 0,
			'skipped'              => 0,
			'skipped_past'         => 0,
			'skipped_invalid_date' => 0,
			'failed'               => 0,
			'errors'               => 0,
			'new'                  => 0,
			'fatal_errors'         => array(),
			'event_results'        => array(),
			'status'               => 'success',
			'sources'              => array(),
			'dry_run'              => $dry_run,
			'parent_run_group_id'  => $this->current_run_id,
			'failed_sources'       => array(),
			'total_failed_source_count' => 0,
			'event_skipped_count'  => 0,
			'source_skipped_count' => 0,
			'aggregate_error_count' => 0,
		);

		$active_sources = $this->sources->get_active();

		// Optionally restrict to a subset of sources.
		if ( ! empty( $args['source_ids'] ) && is_array( $args['source_ids'] ) ) {
			$allowed        = array_map( 'strval', $args['source_ids'] );
			$active_sources = array_filter(
				$active_sources,
				function ( $source ) use ( $allowed ) {
					return isset( $source['id'] ) && in_array( $source['id'], $allowed, true );
				}
			);
		}

		// Guard against no active sources.
		if ( empty( $active_sources ) ) {
			$combined['status']         = 'warning';
			$combined['fatal_errors'][] = array(
				'message'   => __( 'No active event sources are configured. Enable at least one source to import events.', 'conexao-event-importer' ),
				'technical' => '',
			);
			return $combined;
		}

		Conexao_Import_History::record_parent(
			$this->current_run_id,
			$combined,
			'running',
			__( 'Run All is running.', 'conexao-event-importer' ),
			array( 'planned_source_count' => count( $active_sources ) )
		);

		foreach ( $active_sources as $source ) {
			$result = $this->run_source(
				$source['id'],
				$dry_run,
				array( 'parent_run_group_id' => $this->current_run_id )
			);

			// Aggregate counters.
			$combined['found']                 += isset( $result['found'] ) ? (int) $result['found'] : 0;
			$combined['created']               += isset( $result['created'] ) ? (int) $result['created'] : 0;
			$combined['new']                   += isset( $result['new'] ) ? (int) $result['new'] : 0;
			$combined['updated']               += isset( $result['updated'] ) ? (int) $result['updated'] : 0;
			$combined['unchanged']             += isset( $result['unchanged'] ) ? (int) $result['unchanged'] : 0;
			$combined['duplicates']            += isset( $result['duplicates'] ) ? (int) $result['duplicates'] : 0;
			$combined['skipped']               += isset( $result['skipped'] ) ? (int) $result['skipped'] : 0;
			$combined['skipped_past']           += isset( $result['skipped_past'] ) ? (int) $result['skipped_past'] : 0;
			$combined['skipped_invalid_date']  += isset( $result['skipped_invalid_date'] ) ? (int) $result['skipped_invalid_date'] : 0;
			$combined['failed']                += isset( $result['failed'] ) ? (int) $result['failed'] : 0;
			$combined['errors']                += isset( $result['errors'] ) ? (int) $result['errors'] : 0;
			$combined['aggregate_error_count'] += isset( $result['errors'] ) ? (int) $result['errors'] : 0;
			$combined['event_skipped_count']   += isset( $result['skipped'] ) ? (int) $result['skipped'] : 0;
			if ( ! empty( $result['source_skipped'] ) ) {
				++$combined['source_skipped_count'];
			}
			if ( 'failed' === (string) ( isset( $result['status'] ) ? $result['status'] : '' ) ) {
				$combined['failed_sources'][] = (string) $source['id'];
			}

			// Merge fatal errors.
			if ( ! empty( $result['fatal_errors'] ) && is_array( $result['fatal_errors'] ) ) {
				$combined['fatal_errors'] = array_merge( $combined['fatal_errors'], $result['fatal_errors'] );
			}

			// Merge event results.
			if ( ! empty( $result['event_results'] ) && is_array( $result['event_results'] ) ) {
				$combined['event_results'] = array_merge( $combined['event_results'], $result['event_results'] );
			}

			// Merge per-source stats.
			$combined['sources'][ $source['id'] ] = $result;

			// Aggregate the dry-run address audit counters.
			if ( ! empty( $result['address_audit'] ) && is_array( $result['address_audit'] ) ) {
				if ( empty( $combined['address_audit'] ) ) {
					$combined['address_audit'] = array_fill_keys( array_keys( $result['address_audit'] ), 0 );
				}
				foreach ( $result['address_audit'] as $audit_key => $audit_count ) {
					$combined['address_audit'][ $audit_key ] = ( isset( $combined['address_audit'][ $audit_key ] ) ? $combined['address_audit'][ $audit_key ] : 0 ) + (int) $audit_count;
				}
			}
		}

		$combined['total_failed_source_count'] = count( $combined['failed_sources'] );
		$combined['status']                   = $this->aggregate_parent_status( $combined['sources'] );

		// Mark past events as expired only for a real import.
		if ( ! $dry_run ) {
			Conexao_Event_Status::mark_expired_events();
		}

		Conexao_Import_History::record_parent(
			$this->current_run_id,
			$combined,
			$combined['status'],
			$this->build_parent_summary_message( $combined ),
			array(
				'planned_source_count' => count( $active_sources ),
				'child_run_ids'        => array_map(
					function ( $child ) {
						return isset( $child['source_run_id'] ) ? $child['source_run_id'] : '';
					},
					$combined['sources']
				),
				'fatal_errors'         => $combined['fatal_errors'],
				'failed_events'        => self::extract_failed_events( $combined['event_results'] ),
				'failed_sources'       => $combined['failed_sources'],
				'source_skipped_count' => $combined['source_skipped_count'],
				'event_skipped_count'  => $combined['event_skipped_count'],
				'aggregate_error_count' => $combined['aggregate_error_count'],
			)
		);

		return $combined;
	}

	/**
	 * Resolve the parent status using the documented terminal precedence.
	 *
	 * @param array $children Child source results keyed by source ID.
	 * @return string
	 */
	protected function aggregate_parent_status( $children ) {
		$has_failed  = false;
		$has_rate    = false;
		$has_partial = false;
		$has_warning = false;

		foreach ( (array) $children as $child ) {
			$status      = isset( $child['status'] ) ? (string) $child['status'] : '';
			$has_failed  = $has_failed || 'failed' === $status;
			$has_rate    = $has_rate || 'rate_limited' === $status;
			$has_partial = $has_partial || 'partial' === $status;
			$has_warning = $has_warning || ( in_array( $status, array( 'warning', 'success' ), true ) && ( 'warning' === $status || ! empty( $child['fatal_errors'] ) ) );
		}

		if ( $has_failed ) {
			return 'failed';
		}
		if ( $has_rate || Conexao_Eventbrite_Pacing::is_rate_limited() ) {
			return 'rate_limited';
		}
		if ( $has_partial ) {
			return 'partial';
		}
		if ( $has_warning ) {
			return 'completed_with_errors';
		}

		return 'completed';
	}

	/**
	 * Build the compact parent message shown in admin history.
	 *
	 * @param array $combined Combined result.
	 * @return string
	 */
	protected function build_parent_summary_message( $combined ) {
		return sprintf(
			/* translators: 1: source count, 2: created, 3: updated, 4: unchanged, 5: event skipped, 6: failed events, 7: failed sources, 8: source skipped */
			__( 'Run All: %1$d source(s), %2$d created, %3$d updated, %4$d unchanged, %5$d event(s) skipped, %6$d event error(s), %7$d failed source(s), %8$d source(s) skipped/deferred.', 'conexao-event-importer' ),
			count( $combined['sources'] ),
			(int) $combined['created'],
			(int) $combined['updated'],
			(int) $combined['unchanged'],
			(int) $combined['event_skipped_count'],
			(int) $combined['aggregate_error_count'],
			(int) $combined['total_failed_source_count'],
			(int) $combined['source_skipped_count']
		);
	}

	/**
	 * Run an import for a single source.
	 *
	 * Returns a stats array that includes both the legacy keys
	 * (found, new, updated, unchanged, duplicates, errors)
	 * and the new keys (created, skipped, failed, status, fatal_errors,
	 * event_results).
	 *
	 * Per-event failures are isolated: one event failing does not stop the
	 * remaining events. Global failures (unreachable API, invalid source data)
	 * stop the source and report a fatal error.
	 *
	 * Log entries are buffered for the duration of the run and persisted once
	 * when it finishes. When invoked from run_all() the calls nest and only
	 * the outermost scope persists.
	 *
	 * @param string $source_id Source slug.
	 * @param bool   $dry_run   When true, fetch/normalize/classify without
	 *                          writing anything to the database.
	 * @param array  $context   Internal parent/continuation correlation context.
	 * @return array Stats for this source.
	 */
	public function run_source( $source_id, $dry_run = false, $context = array() ) {
		Conexao_Import_Log::begin_run();
		$is_child = ! empty( $context['parent_run_group_id'] );
		if ( ! $is_child ) {
			$this->current_run_id = ! empty( $context['parent_run_group_id'] )
				? (string) $context['parent_run_group_id']
				: 'source-' . wp_generate_uuid4();
		} else {
			$this->current_run_id = (string) $context['parent_run_group_id'];
		}
		$this->current_source_run_id = 'source-' . wp_generate_uuid4();

		// Per-source execution lock: prevent duplicate concurrent imports for
		// the same source (a manual "Import Now", a scheduled continuation, or
		// two overlapping runs must not hammer the same upstream at once).
		// Taken atomically via add_option(); released in the finally block
		// below. Dry runs fetch and classify without import writes, so they take
		// no lock.
		$lock_acquired = false;
		if ( ! $dry_run && class_exists( 'Conexao_Import_Continuation' ) ) {
			if ( Conexao_Import_Continuation::is_locked_by_this_process( $source_id ) ) {
				// Re-entrant: an outer caller (a continuation worker) already
				// owns the lock. Do not acquire or release it here — that is
				// the outer caller's responsibility.
				$lock_acquired = false;
			} elseif ( Conexao_Import_Continuation::acquire_lock( $source_id ) ) {
				$lock_acquired = true;
			} else {
				Conexao_Import_Log::add(
					$source_id,
					'warning',
					__( 'Another import for this source is already running; this run was skipped to avoid duplicate requests.', 'conexao-event-importer' ),
					array( 'run_id' => $this->current_run_id )
				);
				return array(
					'found'              => 0,
					'new'              => 0,
					'created'          => 0,
					'updated'          => 0,
					'unchanged'        => 0,
					'duplicates'       => 0,
					'skipped'          => 0,
					'errors'           => 0,
					'failed'           => 0,
					'status'           => 'rate_limited',
					'source_skipped'   => true,
					// Machine-readable cause displayed by Import History.
					'source_skip_reason' => 'concurrent_import_in_progress',
					'fatal_errors'     => array(),
					'complete'         => true,
					'event_results'    => array(),
					'run_id'           => $this->current_run_id,
					'parent_run_group_id' => $this->current_run_id,
					'source_run_id'    => $this->current_source_run_id,
				);
			}
		}

		// Each source enumeration gets a fresh response-reuse
		// store and a fresh outbound request budget. run_all() delegates to
		// this method per source, so a combined run gives every source its own
		// bounded budget rather than letting one source consume the whole run's
		// capacity.
		$this->begin_run_scope( ! $is_child );

		$stats = null;

		try {
			$stats = $this->run_source_unbuffered( $source_id, $dry_run );
			$stats['run_id']               = $this->current_run_id;
			$stats['parent_run_group_id'] = $this->current_run_id;
			$stats['source_run_id']       = $this->current_source_run_id;
			$stats['rate_limit_state']    = Conexao_Eventbrite_Pacing::get_run_state();

			return $stats;
		} finally {
			// Release the per-source execution lock if this run owns it, so a
			// later run (manual or continuation) can proceed immediately.
			if ( $lock_acquired && class_exists( 'Conexao_Import_Continuation' ) ) {
				Conexao_Import_Continuation::release_lock( $source_id );
			}

			/*
			 * G18 — the continuation is reconciled for every REAL run, and
			 * never for a dry run (a classification pass must not create or
			 * clear scheduling state).
			 *
			 * This runs in the finally block so it also covers every early
			 * return above — a source that failed before enumeration, a source
			 * skipped by the cooldown, a handler that threw — because a run
			 * that produced no complete enumeration is exactly the case that
			 * has to leave a continuation behind.
			 *
			 * It runs BEFORE the log is flushed so its own entries land in the
			 * same run scope, and it is idempotent, so the extra call made by
			 * the continuation worker after this method returns changes
			 * nothing.
			 */
			if ( ! $dry_run ) {
				/*
				 * Stage 3 (P12): the correlation context is built from the
				 * engine, not from `$stats`. `$stats` is null on every early
				 * return — a cooldown skip, a fetch failure, a handler that
				 * threw — and those are exactly the runs that leave a
				 * continuation behind. Passing the IDs unconditionally is what
				 * makes the scheduled continuation resolvable to the child run
				 * that produced it instead of to nothing at all.
				 */
				$continuation_context = array(
					'run_id'              => $this->current_run_id,
					'source_run_id'       => $this->current_source_run_id,
					'parent_run_group_id' => $this->current_run_id,
				);

				if ( is_array( $stats ) ) {
					$continuation_context = array_merge( $stats, $continuation_context );
				}

				Conexao_Import_Continuation::reconcile( $source_id, $continuation_context );
			}
			if ( $is_child && ! $dry_run ) {
				Conexao_Import_History::refresh_parent( $this->current_run_id );
			}

			$this->log_request_scope_summary( $source_id );
			Conexao_Import_Log::end_run();
		}
	}

	/**
	 * Run an import for a single source (logging already scoped).
	 *
	 * @param string $source_id Source slug.
	 * @param bool   $dry_run   When true, fetch/normalize/classify without writing.
	 * @return array Stats for this source.
	 */
	protected function run_source_unbuffered( $source_id, $dry_run = false ) {
		$source = $this->sources->get( $source_id );
		if ( ! $source ) {
			return array(
				'found'         => 0,
				'new'           => 0,
				'created'       => 0,
				'updated'       => 0,
				'unchanged'     => 0,
				'duplicates'    => 0,
				'skipped'       => 0,
				'errors'        => 0,
				'failed'        => 0,
				'status'        => 'failed',
				'fatal_errors'  => array(
					array(
						'message'   => __( 'Event source not found.', 'conexao-event-importer' ),
						'technical' => '',
					),
				),
				'event_results' => array(),
			);
		}

		if ( 'active' !== $source['status'] ) {
			return array(
				'found'         => 0,
				'new'           => 0,
				'created'       => 0,
				'updated'       => 0,
				'unchanged'     => 0,
				'duplicates'    => 0,
				'skipped'       => 0,
				'errors'        => 0,
				'failed'        => 0,
				'status'        => 'warning',
				'fatal_errors'  => array(),
				'event_results' => array(),
			);
		}

		/*
		 * G9 — source-level cooldown.
		 *
		 * A source that recently answered 429 / WAF / 5xx is not retried inside
		 * its cooldown window. This closes the operator retry loop: pressing
		 * "Run" again immediately would otherwise re-send requests the upstream
		 * is already refusing, making the limiting worse and yielding nothing.
		 *
		 * Truthfulness is the load-bearing part. A skipped source is UNKNOWN, not
		 * empty and not complete, so this:
		 *   - returns a failed status with an explicit, actionable reason;
		 *   - records the run as INCOMPLETE, so `mark_missing_events()` can
		 *     never run for a source that was never actually asked;
		 *   - sends zero requests (the whole point).
		 *
		 * It does not disable the source and does not retry on its own: when
		 * the window elapses the source becomes eligible again and the operator
		 * decides.
		 */
		if ( class_exists( 'Conexao_Source_Cooldown' ) && Conexao_Source_Cooldown::is_cooling_down( $source_id ) ) {
			$remaining = Conexao_Source_Cooldown::get_seconds_remaining( $source_id );
			$state     = Conexao_Source_Cooldown::get_state( $source_id );

			$message = sprintf(
				/* translators: 1: source name, 2: seconds remaining, 3: reason code */
				__( 'Not attempted: %1$s is in cooldown after a %3$s response. No request was sent. Try again in about %2$d seconds, or clear the cooldown if you believe this is wrong.', 'conexao-event-importer' ),
				$source['name'],
				(int) $remaining,
				'' !== $state['last_reason'] ? $state['last_reason'] : 'transient'
			);

			Conexao_Import_Log::add(
				$source_id,
				'warning',
				$message,
				array(
					'reason'           => 'cooldown',
					'reason_code'      => 'cooldown',
					'cooldown_seconds' => (int) $remaining,
					'next_eligible'    => $state['next_eligible'],
					'run_id'           => $this->current_run_id,
				)
			);

			$result = new Conexao_Import_Result( $source_id, $source['name'] );
			$result->add_fatal_error( $message );
			$result->add_incomplete_enumeration( $message );
			$this->update_source_stats_after_run( $source_id, $result );

			Conexao_Import_History::record(
				$source_id,
				$result->get_stats(),
				$result->get_status(),
				$message,
				array(
					'run_id'       => $this->current_run_id,
					'fatal_errors' => $result->get_fatal_errors(),
					// Never complete: the source was not asked at all.
					'complete'     => false,
					'checkpoint'   => self::checkpoint_state_for( $source_id ),
					'cooldown'     => $state,
				)
			);

			$stats             = $result->get_stats();
			$stats['cooldown'] = $state;

			return $stats;
		}

		$result = new Conexao_Import_Result( $source_id, $source['name'] );

		// Log the start of the run for lifecycle tracking.
		Conexao_Import_Log::add(
			$source_id,
			'info',
			sprintf(
				/* translators: %s: source name */
				__( 'Import started for %s.', 'conexao-event-importer' ),
				$source['name']
			),
			array( 'run_id' => $this->current_run_id )
		);

		$handler = $this->get_source_handler( $source );
		if ( ! $handler ) {
			$message = __( 'No import handler is registered for this event source.', 'conexao-event-importer' );
			Conexao_Import_Log::add( $source_id, 'error', $message, array( 'run_id' => $this->current_run_id ) );
			$result->add_fatal_error( $message );
			$result->add_incomplete_enumeration( $message );
			$this->update_source_stats_after_run( $source_id, $result );
			Conexao_Import_History::record(
				$source_id,
				$result->get_stats(),
				$result->get_status(),
				$message,
				array(
					'run_id'        => $this->current_run_id,
					'fatal_errors'  => $result->get_fatal_errors(),
					'failed_events' => $result->get_failed_events(),
					// A source that failed before enumeration is by definition
					// NOT a complete listing; never record it as one.
					'complete'      => $result->is_enumeration_incomplete() ? false : true,
				'checkpoint'    => self::checkpoint_state_for( $source_id ),
				)
			);
			return $result->get_stats();
		}

		try {
			$raw_events = $handler->fetch_events();
		} catch ( Conexao_Source_Fetch_Exception $e ) {
			// Structured transport/HTTP failure — a clean fatal error, not an
			// ambiguous "no events" result.
			$message = sprintf(
				/* translators: %s: source name */
				__( 'Failed to fetch events from %1$s. HTTP status: %2$d.', 'conexao-event-importer' ),
				$source['name'],
				$e->get_http_status()
			);
			Conexao_Import_Log::add(
				$source_id,
				'error',
				$message,
				array(
					'run_id'      => $this->current_run_id,
					'http_status' => $e->get_http_status(),
				)
			);
			$is_rate_limited   = 429 === (int) $e->get_http_status()
				|| ( 'eventbrite' === (string) ( isset( $source['type'] ) ? $source['type'] : '' ) && Conexao_Eventbrite_Pacing::is_rate_limited() );
			$is_source_skipped = $is_rate_limited && 0 === strpos( (string) $e->getMessage(), 'Not attempted:' );
			if ( $is_rate_limited ) {
				$result->mark_rate_limited( $message, $is_source_skipped );
			} else {
				$result->add_fatal_error( $message, $e->getMessage() );
				$result->add_incomplete_enumeration( $message );
			}
			// G9: a throttled or unreachable upstream earns a bounded, source-level
			// cooldown so the next run does not immediately re-send doomed requests.
			$this->record_throttle_cooldown( $source_id, $e->get_http_status() );
			$this->update_source_stats_after_run( $source_id, $result );
			Conexao_Import_History::record(
				$source_id,
				$result->get_stats(),
				$result->get_status(),
				$message,
				array(
					'run_id'        => $this->current_run_id,
					'fatal_errors'  => $result->get_fatal_errors(),
					'failed_events' => $result->get_failed_events(),
					// A source that failed before enumeration is by definition
					// NOT a complete listing; never record it as one.
					'complete'      => $result->is_enumeration_incomplete() ? false : true,
					'checkpoint'    => self::checkpoint_state_for( $source_id ),
				)
			);
			return $result->get_stats();
		} catch ( Exception $e ) {
			$message = sprintf(
				/* translators: %s: source name */
				__( 'Failed to fetch events from %s. The source may be temporarily unavailable.', 'conexao-event-importer' ),
				$source['name']
			);
			Conexao_Import_Log::add(
				$source_id,
				'error',
				$message,
				array(
					'run_id' => $this->current_run_id,
				)
			);
			$result->add_fatal_error( $message, $e->getMessage() );
			$result->add_incomplete_enumeration( $message );
			$this->update_source_stats_after_run( $source_id, $result );
			Conexao_Import_History::record(
				$source_id,
				$result->get_stats(),
				$result->get_status(),
				$message,
				array(
					'run_id'        => $this->current_run_id,
					'fatal_errors'  => $result->get_fatal_errors(),
					'failed_events' => $result->get_failed_events(),
					// A source that failed before enumeration is by definition
					// NOT a complete listing; never record it as one.
					'complete'      => $result->is_enumeration_incomplete() ? false : true,
					'checkpoint'    => self::checkpoint_state_for( $source_id ),
				)
			);
			return $result->get_stats();
		}

		if ( ! is_array( $raw_events ) ) {
			$message = sprintf(
				/* translators: %s: source name */
				__( 'The %s source returned an invalid response. No events were imported.', 'conexao-event-importer' ),
				$source['name']
			);
			Conexao_Import_Log::add( $source_id, 'error', $message, array( 'run_id' => $this->current_run_id ) );
			$result->add_fatal_error( $message );
			$result->add_incomplete_enumeration( $message );
			$this->update_source_stats_after_run( $source_id, $result );
			Conexao_Import_History::record(
				$source_id,
				$result->get_stats(),
				$result->get_status(),
				$message,
				array(
					'run_id'        => $this->current_run_id,
					'fatal_errors'  => $result->get_fatal_errors(),
					'failed_events' => $result->get_failed_events(),
					// A source that failed before enumeration is by definition
					// NOT a complete listing; never record it as one.
					'complete'      => $result->is_enumeration_incomplete() ? false : true,
					'checkpoint'    => self::checkpoint_state_for( $source_id ),
				)
			);
			return $result->get_stats();
		}

		$result->set_found( count( $raw_events ) );

		if ( $dry_run ) {
			return $this->dry_run_source( $source_id, $source, $raw_events, $handler );
		}

		foreach ( $raw_events as $raw ) {
			// Canonical source identity: the handler's declared source key
			// wins when present (e.g. Mondello Park documents
			// `_event_source = mondellopark` while its source config ID is
			// mondello_park). Every other handler declares a value identical
			// to its config ID, so behavior is unchanged for them.
			$raw['source'] = isset( $raw['source'] ) && '' !== trim( (string) $raw['source'] )
				? trim( (string) $raw['source'] )
				: $source_id;

			$event_title = isset( $raw['title'] ) ? trim( (string) $raw['title'] ) : '';
			$event_id    = isset( $raw['source_id'] ) ? trim( (string) $raw['source_id'] ) : '';

			// Per-event error isolation: one failing event must not abort the rest.
			try {
				$normalized = $this->normalizer->normalize( $raw );

				// Past-event filter: never create or update events whose
				// relevant date/time has already passed. Runs before
				// deduplication/upsert so expired source events never touch
				// WordPress. Previously imported posts are left untouched —
				// the separate cleanup process remains responsible for them.
				$date_check = Conexao_Event_Date_Filter::evaluate( $normalized );

				if ( Conexao_Event_Date_Filter::INVALID === $date_check['status'] ) {
					$reason = __( 'Skipped: the event date could not be evaluated (missing, malformed, or unparseable date).', 'conexao-event-importer' );
					$result->add_skipped_invalid_date( $normalized['title'], $reason );
					Conexao_Import_Log::add(
						$source_id,
						'warning',
						sprintf(
							/* translators: %s: event title */
							__( 'Event skipped (invalid date): %s', 'conexao-event-importer' ),
							$normalized['title']
						),
						array(
							'run_id'      => $this->current_run_id,
							'event_id'    => $event_id,
							'event_title' => $normalized['title'],
						)
					);
					continue;
				}

				if ( Conexao_Event_Date_Filter::PAST === $date_check['status'] ) {
					$reason = sprintf(
						/* translators: %s: event end date/time */
						__( 'Skipped: the event has already ended (%s).', 'conexao-event-importer' ),
						$date_check['cutoff_label']
					);
					$result->add_skipped_past( $normalized['title'], $reason );
					Conexao_Import_Log::add(
						$source_id,
						'info',
						sprintf(
							/* translators: 1: event title, 2: event end date/time */
							__( 'Event skipped (past): %1$s — ended %2$s.', 'conexao-event-importer' ),
							$normalized['title'],
							$date_check['cutoff_label']
						),
						array(
							'run_id'      => $this->current_run_id,
							'event_id'    => $event_id,
							'event_title' => $normalized['title'],
						)
					);
					continue;
				}

				// Validation gate: events missing required data are safely
				// skipped — they are never created as posts and existing
				// posts are left untouched.
				if ( ! empty( $normalized['validation_errors'] ) ) {
					$title  = $normalized['title'] ? $normalized['title'] : __( '(untitled event)', 'conexao-event-importer' );
					$reason = sprintf(
						/* translators: %s: list of missing/invalid required fields */
						__( 'Skipped: missing required data (%s).', 'conexao-event-importer' ),
						implode( '; ', $normalized['validation_errors'] )
					);
					$result->add_skipped( $title, $reason );
					Conexao_Import_Log::add(
						$source_id,
						'warning',
						sprintf(
							/* translators: 1: event title, 2: validation problems */
							__( 'Event skipped (incomplete): %1$s — %2$s.', 'conexao-event-importer' ),
							$title,
							implode( '; ', $normalized['validation_errors'] )
						),
						array(
							'run_id'      => $this->current_run_id,
							'event_id'    => $event_id,
							'event_title' => $title,
						)
					);
					continue;
				}

				// Check for an existing event first to avoid creating
				// duplicates on repeated imports.
				$existing_id = $this->deduplicator->find( $normalized );

				$upsert = $this->upsert_event( $normalized, $existing_id );

				switch ( $upsert['action'] ) {
					case 'created':
						$result->add_created( $normalized['title'], $upsert['post_id'] );
						Conexao_Import_Log::add(
							$source_id,
							'info',
							sprintf(
								/* translators: %s: event title */
								__( 'Event created: %s', 'conexao-event-importer' ),
								$normalized['title']
							),
							array(
								'run_id'      => $this->current_run_id,
								'event_id'    => $event_id,
								'event_title' => $normalized['title'],
								'post_id'     => isset( $upsert['post_id'] ) ? (int) $upsert['post_id'] : 0,
							)
						);
						break;
					case 'updated':
						$result->add_updated( $normalized['title'], $upsert['post_id'] );
						Conexao_Import_Log::add(
							$source_id,
							'info',
							sprintf(
								/* translators: %s: event title */
								__( 'Event updated: %s', 'conexao-event-importer' ),
								$normalized['title']
							),
							array(
								'run_id'      => $this->current_run_id,
								'event_id'    => $event_id,
								'event_title' => $normalized['title'],
								'post_id'     => isset( $upsert['post_id'] ) ? (int) $upsert['post_id'] : 0,
							)
						);
						break;
					case 'unchanged':
						$result->add_unchanged( $normalized['title'], $upsert['post_id'] );
						break;
					case 'duplicate':
						$result->add_duplicate( $normalized['title'], $upsert['post_id'] );
						break;
					case 'skipped':
						$result->add_skipped( $normalized['title'], isset( $upsert['reason'] ) ? $upsert['reason'] : '' );
						Conexao_Import_Log::add(
							$source_id,
							'warning',
							sprintf(
								/* translators: 1: event title, 2: skip reason */
								__( 'Event skipped: %1$s. %2$s', 'conexao-event-importer' ),
								$normalized['title'],
								isset( $upsert['reason'] ) ? $upsert['reason'] : ''
							),
							array(
								'run_id'      => $this->current_run_id,
								'event_id'    => $event_id,
								'event_title' => $normalized['title'],
							)
						);
						break;
					case 'error':
					default:
						$reason = isset( $upsert['error'] ) ? $upsert['error'] : __( 'The event could not be saved to WordPress.', 'conexao-event-importer' );
						$result->add_failed( $normalized['title'], $reason );
						Conexao_Import_Log::add(
							$source_id,
							'error',
							sprintf(
								/* translators: 1: event title, 2: error message */
								__( 'Failed to import event: %1$s. %2$s', 'conexao-event-importer' ),
								$normalized['title'],
								$reason
							),
							array(
								'run_id'      => $this->current_run_id,
								'event_id'    => $event_id,
								'event_title' => $normalized['title'],
							)
						);
						break;
				}
			} catch ( Exception $e ) {
				// Unexpected per-event failure. Log it, count it, continue.
				$title = $event_title ? $event_title : __( '(unknown event)', 'conexao-event-importer' );
				$result->add_failed(
					$title,
					__( 'An unexpected error interrupted this event.', 'conexao-event-importer' ),
					$e->getMessage()
				);
				Conexao_Import_Log::add(
					$source_id,
					'error',
					sprintf(
						/* translators: 1: event title, 2: error message */
						__( 'Unexpected error importing "%1$s": %2$s', 'conexao-event-importer' ),
						$title,
						$e->getMessage()
					),
					array(
						'run_id'      => $this->current_run_id,
						'event_id'    => $event_id,
						'event_title' => $title,
					)
				);
			}
		}

		// Mark events from this source that disappeared as "Source Not Found".
		//
		// ONLY when the source enumeration was COMPLETE. Absence from a
		// truncated or partial walk is not evidence that an event disappeared
		// upstream: flipping it to source_not_found hides a live event from
		// every public query. This guard is what protects the 5 real Cavan
		// events the diagnosis proved were hidden this way (Stage G2).
		$fetch_complete = $this->is_handler_fetch_complete( $handler );

		/*
		 * G10 — a checkpoint NEVER authorises absence-based reconciliation.
		 *
		 * Resuming a bounded walk is complete-but-subset: the enumeration ran to
		 * its final page, yet the already-confirmed prefix was not re-requested,
		 * so it is absent from `$raw_events`. `mark_missing_events()` infers
		 * disappearance from exactly that absence, so it would hide every event
		 * in the skipped prefix. This second gate closes that path independently
		 * of completeness, which is what makes "checkpoint != deletion
		 * authority" a structural guarantee rather than a convention.
		 */
		$reconciliation_safe = $this->is_handler_reconciliation_safe( $handler );

		// Resolved before the branch so the operator-facing reason can be
		// attached without re-testing the same negated condition.
		$resumed_subset = $fetch_complete && ! $reconciliation_safe;

		if ( $fetch_complete && $reconciliation_safe ) {
			$this->mark_missing_events( $source_id, $raw_events, $handler );
		} else {
			$this->mark_fetch_incomplete_in_result( $result, $source_id );

			if ( $resumed_subset ) {
				/*
				 * Stage 3 (P12) status distinction: this walk DID reach its
				 * final page — the enumeration is complete, only the already
				 * confirmed pages were not re-requested. That is a non-fatal
				 * caveat on a finished walk, so it stays `warning` and must not
				 * be recorded as an incomplete enumeration.
				 */
				$result->add_warning(
					sprintf(
						/* translators: %s: source name */
						__( '%s was enumerated to its final page but resumed from a stored checkpoint, so the already-confirmed pages were not re-requested. Events from those pages were left untouched (not marked source_not_found).', 'conexao-event-importer' ),
						$source['name']
					)
				);

				Conexao_Import_Log::add(
					$source_id,
					'warning',
					sprintf(
						/* translators: %s: source name */
						__( '%s resumed from its enumeration checkpoint. Absence-based reconciliation was skipped because the events already imported from the confirmed pages are not in this run\'s result set.', 'conexao-event-importer' ),
						$source['name']
					),
					array(
						'reason'      => 'checkpoint_resume',
						'reason_code' => 'checkpoint_resume',
						'run_id'      => $this->current_run_id,
					)
				);
			}
		}

		// Update the source's last-import metadata.
		$this->update_source_stats_after_run( $source_id, $result );

		// G9: this source answered us, so any cooldown on it is over. Clearing
		// here is what makes recovery observable instead of requiring an
		// operator to guess whether a manual reset is needed.
		if ( class_exists( 'Conexao_Source_Cooldown' ) && $this->can_clear_cooldown( $handler ) ) {
			Conexao_Source_Cooldown::record_recovered( $source_id );
		}

		// Build a human-readable summary message.
		$message = $this->build_summary_message( $result );

		// Record the history entry with failure details.
		Conexao_Import_History::record(
			$source_id,
			$result->get_stats(),
			$result->get_status(),
			$message,
			array(
				'run_id'        => $this->current_run_id,
				'fatal_errors'  => $result->get_fatal_errors(),
				'failed_events' => $result->get_failed_events(),
				'complete'      => $result->is_enumeration_incomplete() ? false : true,
					'checkpoint'    => self::checkpoint_state_for( $source_id ),
				// G9 §29: cooldown state travels with every entry so Import
				// History stays the single operational surface.
				'cooldown'      => class_exists( 'Conexao_Source_Cooldown' )
					? Conexao_Source_Cooldown::get_state( $source_id )
					: array(),
			)
		);

		// Log the run summary (info level, one line, not huge).
		$counts = $result->get_counts();
		Conexao_Import_Log::add(
			$source_id,
			'info',
			sprintf(
				/* translators: 1: source name, 2: created count, 3: updated count, 4: total skipped, 5: skipped as past, 6: skipped with invalid date, 7: failed count */
				__( 'Import of %1$s completed: %2$d created, %3$d updated, %4$d skipped (%5$d past, %6$d invalid date), %7$d failed.', 'conexao-event-importer' ),
				$source['name'],
				(int) $counts['created'],
				(int) $counts['updated'],
				(int) $counts['skipped'],
				(int) $counts['skipped_past'],
				(int) $counts['skipped_invalid_date'],
				(int) $counts['failed']
			),
			array( 'run_id' => $this->current_run_id )
		);

		return $result->get_stats();
	}

	/**
	 * Classify a fetched batch of raw events without writing anything.
	 *
	 * Used by --dry-run: fetches and normalizes exactly like a real run,
	 * then reports what WOULD happen (create / update / skip) based on the
	 * validation rules and the deduplicator — no posts, meta or images are
	 * touched.
	 *
	 * @param string $source_id  Source slug.
	 * @param array  $source     Source config.
	 * @param array  $raw_events Raw events from the handler.
	 * @param object $handler    Source handler that produced the events.
	 * @return array Stats for this source.
	 */
	protected function dry_run_source( $source_id, $source, $raw_events, $handler = null ) {
		$result = new Conexao_Import_Result( $source_id, $source['name'] );
		$result->set_found( count( $raw_events ) );

		// Address audit counters (dry-run only, nothing is written).
		$address_audit = array(
			'found'             => 0,
			'unchanged'         => 0,
			'changed'           => 0,
			'no_source_address' => 0,
			'no_address'        => 0,
			'ambiguous'         => 0,
			'skipped'           => 0,
		);

		foreach ( $raw_events as $raw ) {
			// Canonical source identity — same rule as the real import path
			// (handler-declared key wins; config ID as fallback).
			$raw['source'] = isset( $raw['source'] ) && '' !== trim( (string) $raw['source'] )
				? trim( (string) $raw['source'] )
				: $source_id;

			try {
				$normalized = $this->normalizer->normalize( $raw );

				// Past-event filter (dry-run): report past/invalid-date events
				// as skipped without touching anything.
				$date_check = Conexao_Event_Date_Filter::evaluate( $normalized );

				if ( Conexao_Event_Date_Filter::INVALID === $date_check['status'] ) {
					++$address_audit['skipped'];
					$result->add_skipped_invalid_date(
						$normalized['title'],
						__( 'Would skip: the event date could not be evaluated (missing, malformed, or unparseable date).', 'conexao-event-importer' )
					);
					continue;
				}

				if ( Conexao_Event_Date_Filter::PAST === $date_check['status'] ) {
					++$address_audit['skipped'];
					$result->add_skipped_past(
						$normalized['title'],
						sprintf(
							/* translators: %s: event end date/time */
							__( 'Would skip: the event has already ended (%s).', 'conexao-event-importer' ),
							$date_check['cutoff_label']
						)
					);
					continue;
				}

				if ( ! empty( $normalized['validation_errors'] ) ) {
					++$address_audit['skipped'];
					$title = $normalized['title'] ? $normalized['title'] : __( '(untitled event)', 'conexao-event-importer' );
					$result->add_skipped(
						$title,
						sprintf(
							/* translators: %s: list of missing/invalid required fields */
							__( 'Would skip: missing required data (%s).', 'conexao-event-importer' ),
							implode( '; ', $normalized['validation_errors'] )
						)
					);
					continue;
				}

				$existing_id = $this->deduplicator->find( $normalized );

				// Address audit: classify the address outcome for this event
				// against the stored value. Read-only — no meta is touched.
				$this->audit_address( $address_audit, $normalized, $existing_id );

				if ( $existing_id ) {
					// Cannot know "unchanged" without reading all stored fields;
					// report as would-update for transparency.
					$result->add_updated( $normalized['title'] . ' (would update)', $existing_id );
				} else {
					$result->add_created( $normalized['title'] . ' (would create)', 0 );
				}
			} catch ( Exception $e ) {
				$result->add_failed(
					isset( $raw['title'] ) ? (string) $raw['title'] : '',
					__( 'An unexpected error interrupted this event.', 'conexao-event-importer' ),
					$e->getMessage()
				);
			}
		}

		$stats                  = $result->get_stats();
		$stats['dry_run']       = true;
		$stats['source_name']   = isset( $source['name'] ) ? $source['name'] : $source_id;
		$stats['address_audit'] = $address_audit;
		// A dry run must report the same completeness truth as a real run, so
		// an operator can see from a dry run alone that the listing was only
		// partially enumerated.
		$stats['complete'] = $this->is_handler_fetch_complete( $handler );

		Conexao_Import_Log::add(
			$source_id,
			'info',
			sprintf(
				/* translators: 1: source name, 2: found count, 3: would-create count, 4: would-update count, 5: would-skip count */
				__( 'Dry-run of %1$s completed: %2$d found, %3$d would be created, %4$d would be updated, %5$d would be skipped (past, invalid date, or incomplete data). Nothing was written.', 'conexao-event-importer' ),
				isset( $source['name'] ) ? $source['name'] : $source_id,
				count( $raw_events ),
				(int) $stats['created'],
				(int) $stats['updated'],
				(int) $stats['skipped']
			),
			array( 'run_id' => $this->current_run_id )
		);

		return $stats;
	}

	/**
	 * Classify the address outcome of one dry-run event into the audit
	 * counters. Read-only: existing post meta is compared, never modified.
	 *
	 * Categories:
	 *  - found:             source supplies a usable address (new or updated).
	 *  - unchanged:         source address matches the stored address.
	 *  - changed:           source address differs from the stored address.
	 *  - no_source_address: source supplies none; a stored address would be
	 *                       preserved (e.g. a manually corrected address).
	 *  - no_address:        neither the source nor the stored event has one.
	 *  - ambiguous:         the source supplied a value that failed
	 *                       validation (malformed/non-address) — rejected.
	 *  - skipped:           event skipped (past, invalid date, incomplete).
	 *
	 * @param array $address_audit Audit counters (by reference).
	 * @param array $normalized    Normalized event data.
	 * @param int   $existing_id   Existing post ID (0 when it would be created).
	 */
	protected function audit_address( &$address_audit, $normalized, $existing_id ) {
		$status   = isset( $normalized['address_status'] ) ? $normalized['address_status'] : 'missing';
		$stored   = $existing_id ? (string) get_post_meta( $existing_id, '_event_address', true ) : '';
		$incoming = isset( $normalized['address'] ) ? (string) $normalized['address'] : '';

		if ( 'rejected' === $status ) {
			++$address_audit['ambiguous'];
			return;
		}

		if ( 'missing' === $status || '' === $incoming ) {
			if ( '' !== $stored ) {
				++$address_audit['no_source_address'];
			} else {
				++$address_audit['no_address'];
			}
			return;
		}

		// 'found' status with a usable incoming address.
		if ( $existing_id ) {
			if ( '' === $stored ) {
				++$address_audit['found'];
			} elseif ( $stored === $incoming ) {
				++$address_audit['unchanged'];
			} else {
				++$address_audit['changed'];
			}
		} else {
			++$address_audit['found'];
		}
	}

	/**
	 * Update the source's last-import metadata after a run.
	 *
	 * Also feeds the per-source health tracker (consecutive failures,
	 * auto-disable) used by the automation layer.
	 *
	 * @param string                $source_id Source slug.
	 * @param Conexao_Import_Result $result    Import result.
	 */
	protected function update_source_stats_after_run( $source_id, Conexao_Import_Result $result ) {
		$status = $result->get_status();

		/*
		 * Stage 3 (P12) — the registry status must not claim success for a run
		 * that did not succeed. Before Stage 3 everything except `failed` was
		 * written as `success`, so a rate-limited source and a time-budget
		 * truncated source both read as a clean success on the Event Sources
		 * screen.
		 *
		 * The map is explicit and every value is a status word the engine
		 * already uses. `error` keeps its pre-Stage-3 meaning for `failed`, and
		 * the existing readers (`'error' === $last_import_status`) keep working
		 * unchanged for it.
		 */
		$status_map = array(
			'success'      => 'success',
			'warning'      => 'warning',
			'partial'      => 'partial',
			'rate_limited' => 'rate_limited',
			'failed'       => 'error',
		);

		$legacy_status = isset( $status_map[ $status ] ) ? $status_map[ $status ] : 'success';

		$stats = array(
			'last_import'        => current_time( 'mysql' ),
			'last_import_status' => $legacy_status,
			'events_imported'    => $result->get_counts()['created'],
			'last_error'         => '',
		);

		// Set the last_error message on failures.
		if ( 'failed' === $status ) {
			$fatal = $result->get_fatal_errors();
			if ( ! empty( $fatal ) ) {
				$stats['last_error'] = $fatal[0]['message'];
			} elseif ( $result->get_counts()['failed'] > 0 ) {
				$stats['last_error'] = sprintf(
					/* translators: %d: number of failed events */
					__( '%d event(s) failed to import.', 'conexao-event-importer' ),
					$result->get_counts()['failed']
				);
			}
		} elseif ( 'partial' === $status ) {
			// `partial` replaced the two branches Stage 3 removed: an incomplete
			// enumeration and per-event failures now share one status, so the
			// message names whichever applies rather than assuming.
			if ( $result->is_enumeration_incomplete() ) {
				$stats['last_error'] = $this->incomplete_reason_text( $result );
			} else {
				$stats['last_error'] = sprintf(
					/* translators: %d: number of failed events */
					__( '%d event(s) failed but the rest were imported.', 'conexao-event-importer' ),
					$result->get_counts()['failed']
				);
			}
		} elseif ( 'rate_limited' === $status ) {
			$stats['last_error'] = $result->get_incomplete_enumeration_note();
			if ( '' === trim( (string) $stats['last_error'] ) ) {
				$stats['last_error'] = __( 'Rate limited by the provider; the source was not fully enumerated.', 'conexao-event-importer' );
			}
		} elseif ( 'warning' === $status ) {
			$stats['last_error'] = '';
		}

		$this->sources->update_import_stats( $source_id, $stats );

		// Feed the health tracker: record the outcome for admin visibility.
		// Sources are never auto-disabled — an administrator decides.
		if ( class_exists( 'Conexao_Source_Health' ) ) {
			if ( 'failed' === $status ) {
				$reason = ! empty( $stats['last_error'] ) ? $stats['last_error'] : __( 'Unknown import failure.', 'conexao-event-importer' );
				Conexao_Source_Health::record_failure( $source_id, $reason );
			} elseif ( 'success' === $status || 'warning' === $status ) {
				Conexao_Source_Health::record_success( $source_id );
			} else {
				/*
				 * Stage 3 (P12): an incomplete or rate-limited run is neither a
				 * success (it would reset the failure streak and stamp
				 * `last_success`, claiming work that did not happen) nor a
				 * failure (it increments a failure count the provider, not the
				 * source, caused). It is recorded as incomplete.
				 */
				Conexao_Source_Health::record_incomplete(
					$source_id,
					(string) $status,
					! empty( $stats['last_error'] ) ? (string) $stats['last_error'] : ''
				);
			}
		}
	}

	/**
	 * Operator-facing text for an incomplete enumeration's actual cause.
	 *
	 * @param Conexao_Import_Result $result Run result.
	 * @return string
	 */
	protected function incomplete_reason_text( Conexao_Import_Result $result ) {
		$note   = trim( (string) $result->get_incomplete_enumeration_note() );
		$reason = (string) $result->get_incomplete_enumeration_reason();

		if ( '' === $reason ) {
			return $note;
		}

		$labels = array(
			'time_budget'        => __( 'time budget exhausted', 'conexao-event-importer' ),
			'page_cap'           => __( 'page cap reached', 'conexao-event-importer' ),
			'budget_exhausted'   => __( 'request budget exhausted', 'conexao-event-importer' ),
			'rate_limited'       => __( 'rate-limit cooldown', 'conexao-event-importer' ),
			'rate_limited_deferred' => __( 'rate-limit cooldown deferred (Retry-After)', 'conexao-event-importer' ),
			'fetch_failed'       => __( 'upstream fetch failure', 'conexao-event-importer' ),
			'parse_failed'       => __( 'parsing failure', 'conexao-event-importer' ),
			'incomplete_enumeration' => __( 'enumeration incomplete', 'conexao-event-importer' ),
		);

		$label = isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;

		return '' !== $note ? $label . ' — ' . $note : $label;
	}

	/**
	 * Build a human-readable summary message for an import result.
	 *
	 * @param Conexao_Import_Result $result Import result.
	 * @return string
	 */
	protected function build_summary_message( Conexao_Import_Result $result ) {
		$counts = $result->get_counts();

		if ( 'failed' === $result->get_status() ) {
			$fatal = $result->get_fatal_errors();
			if ( ! empty( $fatal ) ) {
				return $fatal[0]['message'];
			}
			return __( 'Import failed. See details below.', 'conexao-event-importer' );
		}

		$parts   = array();
		$parts[] = sprintf(
			/* translators: %d: number of events found */
			__( '%d events found', 'conexao-event-importer' ),
			$counts['found']
		);
		if ( $counts['created'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of events created */
				__( '%d created', 'conexao-event-importer' ),
				$counts['created']
			);
		}
		if ( $counts['updated'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of events updated */
				__( '%d updated', 'conexao-event-importer' ),
				$counts['updated']
			);
		}
		if ( $counts['unchanged'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of unchanged events */
				__( '%d unchanged', 'conexao-event-importer' ),
				$counts['unchanged']
			);
		}
		if ( $counts['skipped'] > 0 ) {
			$skipped_past    = isset( $counts['skipped_past'] ) ? (int) $counts['skipped_past'] : 0;
			$skipped_invalid = isset( $counts['skipped_invalid_date'] ) ? (int) $counts['skipped_invalid_date'] : 0;

			if ( $skipped_past > 0 || $skipped_invalid > 0 ) {
				$parts[] = sprintf(
					/* translators: 1: total skipped, 2: skipped because already ended, 3: skipped with invalid dates */
					__( '%1$d skipped (%2$d past, %3$d invalid date)', 'conexao-event-importer' ),
					$counts['skipped'],
					$skipped_past,
					$skipped_invalid
				);
			} else {
				$parts[] = sprintf(
					/* translators: %d: number of skipped events */
					__( '%d skipped', 'conexao-event-importer' ),
					$counts['skipped']
				);
			}
		}
		if ( $counts['failed'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of failed events */
				__( '%d failed', 'conexao-event-importer' ),
				$counts['failed']
			);
		}

		return implode( ', ', $parts );
	}

	/**
	 * Public wrapper around extract_failed_events() for other components
	 * (scheduler finalize, CLI) that need the same bounded extraction.
	 *
	 * @param array $event_results Event result list.
	 * @return array
	 */
	public static function extract_failed_events_public( $event_results ) {
		return self::extract_failed_events( $event_results );
	}

	/**
	 * Extract failed events from a list of event results.
	 *
	 * @param array $event_results Event result list.
	 * @return array
	 */
	protected static function extract_failed_events( $event_results ) {
		$failed = array();
		foreach ( $event_results as $event ) {
			if ( isset( $event['outcome'] ) && 'failed' === $event['outcome'] ) {
				$failed[] = $event;
			}
		}
		return array_slice( $failed, 0, 100 );
	}

	/**
	 * Get the source handler instance for a source config.
	 *
	 * @param array $source Source config.
	 * @return Conexao_Source_Base|null
	 */
	protected function get_source_handler( $source ) {
		// Check source type first for type-based routing.
		$source_type = isset( $source['type'] ) ? $source['type'] : '';

		// iCalendar/Webcal sources use the generic iCalendar handler.
		if ( 'icalendar' === $source_type ) {
			return new Conexao_Source_ICalendar( $source );
		}

		// Eventbrite sources use the Eventbrite handler.
		if ( 'eventbrite' === $source_type ) {
			return new Conexao_Source_Eventbrite( $source );
		}

		// Heritage Week county sources use the Heritage Week handler.
		if ( 'heritage_week' === $source_type ) {
			return new Conexao_Source_Heritage_Week( $source );
		}

		// Fall back to source ID-based routing for legacy/website sources.
		// Normalize the source ID for matching (convert hyphens to underscores).
		$normalized_id = str_replace( '-', '_', $source['id'] );

		switch ( $normalized_id ) {
			case 'laois_tourism':
				// If Laois Tourism is configured as iCalendar type, use that handler.
				if ( 'icalendar' === $source_type ) {
					return new Conexao_Source_ICalendar( $source );
				}
				return new Conexao_Source_Laois_Tourism( $source );
			case 'heritage_week':
			case 'national_heritage_week':
				return new Conexao_Source_Heritage_Week( $source );
			case 'ivvcc':
				return new Conexao_Source_Ivvcc( $source );
			case 'motorsport_ireland':
				return new Conexao_Source_Motorsport_Ireland( $source );
			case 'mondello_park':
				return new Conexao_Source_Mondello_Park( $source );
			case 'iomst':
				return new Conexao_Source_Iomst( $source );
			case 'eventbrite':
				return new Conexao_Source_Eventbrite( $source );
			default:
				// Allow third-party handlers to be registered.
				return apply_filters( 'conexao_event_importer_get_handler', null, $source );
		}
	}

	/**
	 * Apply per-field partial-enrichment preservation to an update (Stage 2 / P5).
	 *
	 * A handler that enriches from a detail page declares, per field, whether
	 * the value was retrieved (`populated`), is genuinely empty (`empty`),
	 * could not be retrieved (`unavailable`) or was never attempted
	 * (`not_evaluated`). For the last two the stored value WINS: the incoming
	 * value is replaced by what is already stored, so a failed detail request
	 * can never erase a good description, venue, address, location, organiser
	 * or banner image.
	 *
	 * Preservation is FIELD-LEVEL: a partial enrichment that failed to fetch
	 * the description but retrieved the venue preserves the description and
	 * writes the venue in the same run.
	 *
	 * Handlers that declare nothing keep the historical behaviour exactly: an
	 * absent field is treated as legacy/unspecified and written as before.
	 * This is why Eventbrite and the listing-only sources are unaffected.
	 *
	 * @param array $normalized Normalized event data.
	 * @param int   $post_id    Existing post ID.
	 * @return array Normalized data with preserved fields restored.
	 */
	protected function apply_enrichment_preservation( $normalized, $post_id ) {
		if ( empty( $normalized['enrichment'] ) || ! is_array( $normalized['enrichment'] )
			|| ! class_exists( 'Conexao_Event_Enrichment_State' ) ) {
			return $normalized;
		}

		$states = $normalized['enrichment'];

		// normalized field => [ normalized key to write, stored source ].
		$map = array(
			'description' => array( 'description', 'content' ),
			'venue'       => array( 'venue', '_event_venue' ),
			'address'     => array( 'address', '_event_address' ),
			'location'    => array( 'event_location', '_event_location' ),
			'organizer'   => array( 'organizer', '_event_organizer' ),
			'banner'      => array( 'banner', '_event_banner' ),
		);

		$preserved = array();

		// `_event_location` is DERIVED from venue/town/county. It is only
		// preserved when the venue is preserved too; otherwise a corrected
		// venue would be paired with a stale location label.
		$venue_preserved = Conexao_Event_Enrichment_State::should_preserve( $states, 'venue' );

		foreach ( $map as $field => $target ) {
			if ( ! Conexao_Event_Enrichment_State::should_preserve( $states, $field ) ) {
				continue;
			}

			if ( 'location' === $field && ! $venue_preserved ) {
				continue;
			}

			$stored = 'content' === $target[1]
				? (string) get_post_field( 'post_content', $post_id )
				: (string) get_post_meta( $post_id, $target[1], true );

			$normalized[ $target[0] ] = $stored;

			if ( 'location' === $field ) {
				// _event_location is written from the event_location field.
				$normalized['event_location'] = $stored;
			}

			if ( 'address' === $field ) {
				// A preserved address is not "missing"; keep the audit honest.
				$normalized['address_status'] = '' !== $stored ? 'found' : 'missing';
			}

			$preserved[] = $field;
		}

		if ( empty( $preserved ) ) {
			return $normalized;
		}

		$normalized['_preserved_fields'] = $preserved;

		Conexao_Import_Log::add(
			isset( $normalized['source'] ) ? (string) $normalized['source'] : '',
			'info',
			sprintf(
				/* translators: 1: event title, 2: comma-separated field names */
				__( 'Partial enrichment for "%1$s": could not retrieve %2$s, so the stored value(s) were preserved.', 'conexao-event-importer' ),
				isset( $normalized['title'] ) ? (string) $normalized['title'] : '',
				implode( ', ', $preserved )
			),
			array(
				'run_id'           => $this->current_run_id,
				'post_id'          => (int) $post_id,
				'event_title'      => isset( $normalized['title'] ) ? (string) $normalized['title'] : '',
				'preserved_fields' => $preserved,
			)
		);

		return $normalized;
	}

	/**
	 * Create or update an event in the database.
	 *
	 * @param array $normalized   Normalized event data.
	 * @param int   $existing_id  Existing post ID (0 for new).
	 * @return array{action:string, post_id:int, error?:string, reason?:string}
	 */
	protected function upsert_event( $normalized, $existing_id = 0 ) {
		$now = current_time( 'mysql' );

		/*
		 * Stage 2 language guard.
		 *
		 * Deduplication is identity-based (source + source_id → URL →
		 * content), and a Polylang translation carries the same identity meta.
		 * If the matched record belongs to another language it is a
		 * translation, not the import target: writing here would overwrite
		 * translated content with source-language content and would turn that
		 * record into a competing import target for the same production
		 * identity. Skip instead — the translation and the Portuguese master
		 * both stay untouched, and the run reports why.
		 */
		if ( $existing_id && class_exists( 'Conexao_Event_Importer_Language_Guard' )
			&& ! Conexao_Event_Importer_Language_Guard::is_import_target( (int) $existing_id ) ) {
			Conexao_Import_Log::add(
				$normalized['source'],
				'warning',
				sprintf(
					/* translators: %s: event title */
					__( 'Event skipped (language conflict): %s was matched to a translated record. The importer only writes to records in the import language.', 'conexao-event-importer' ),
					$normalized['title']
				),
				array(
					'run_id'      => $this->current_run_id,
					'event_title' => $normalized['title'],
					'post_id'     => (int) $existing_id,
				)
			);

			return array(
				'action'  => 'skipped',
				'post_id' => (int) $existing_id,
				'reason'  => __( 'Matched a translated record: the importer never writes to another language.', 'conexao-event-importer' ),
			);
		}

		if ( $existing_id ) {
			$post_id = $existing_id;

			/*
			 * Stage 2 / P5 — field-level partial-enrichment preservation.
			 *
			 * Runs BEFORE change detection and BEFORE any write, so a field a
			 * failed detail fetch could not supply is compared and written
			 * with its stored value instead of with an empty incoming value.
			 * For sources that declare no enrichment state this is a no-op.
			 */
			$normalized = $this->apply_enrichment_preservation( $normalized, $post_id );

			// Check if the event data has actually changed.
			// IMPORTANT: read the raw stored post_title (get_post_field)
			// instead of get_the_title(), which applies the the_title
			// filter chain (wptexturize converts " - " to the en-dash
			// entity and convert_chars encodes "&"). Comparing the
			// texturized form against the raw source title made every
			// event whose title contains " - " or "&" classify as
			// "updated" on every import run (perpetual update churn),
			// found during the Stage C2 idempotency re-run.
			$existing_title   = (string) get_post_field( 'post_title', $post_id );
			$existing_content = (string) get_post_field( 'post_content', $post_id );
			$existing_date    = get_post_meta( $post_id, '_event_date', true );
			$existing_time    = get_post_meta( $post_id, '_event_start_time', true );
			$existing_url     = get_post_meta( $post_id, '_event_url', true );
			$existing_venue   = get_post_meta( $post_id, '_event_venue', true );
			$existing_org     = get_post_meta( $post_id, '_event_organizer', true );
			$existing_banner  = get_post_meta( $post_id, '_event_banner', true );

			/*
			 * Stage 2 / P5 — description participation in change detection.
			 *
			 * The stored description has never participated in change
			 * detection, so a corrected or cleared description at the source
			 * was silently ignored unless another field also changed. That is
			 * exactly the case P5 must handle: a SUCCESSFUL enrichment that
			 * corrects (or genuinely clears) the description has to reach the
			 * record.
			 *
			 * It participates only for handlers that DECLARE a description
			 * enrichment state. Eventbrite and every listing-only source
			 * declare nothing, so their change detection is untouched.
			 */
			$description_declared = isset( $normalized['enrichment']['description'] );
			$description_matches  = ! $description_declared || $existing_content === (string) $normalized['description'];

			/*
			 * Recurrence participates in change detection.
			 *
			 * Without this, an event imported BEFORE the series adapter existed
			 * compares as "unchanged" forever and would never receive its
			 * recurrence meta — the fix would only ever apply to newly created
			 * events. Comparing the stored rule against the incoming rule makes
			 * the first post-fix run write the rule (an "updated" action) and
			 * every later run compare equal (an "unchanged" action), which is
			 * what keeps re-import idempotent.
			 */
			$existing_recurrence = $this->stored_recurrence_signature( $post_id );
			$incoming_recurrence = $this->recurrence_signature( $normalized );

			// Address change detection with preservation: compare the stored
			// address against the value that would be stored (incoming
			// source address, or the existing address when the source
			// supplies none). See Conexao_Event_Address::resolve_stored().
			$existing_address = (string) get_post_meta( $post_id, '_event_address', true );
			$resolved_address = Conexao_Event_Address::resolve_stored( $normalized['address'], $existing_address );

			// Check if the banner attachment exists (may be missing for events
			// imported before the image download feature was added).
			$existing_banner_attach = get_post_meta( $post_id, Conexao_Event_Image_Handler::ATTACHMENT_META_KEY, true );
			$has_attachment         = $existing_banner_attach && wp_attachment_is_image( $existing_banner_attach );

			// Title comparison normalizes HTML entities on both sides:
			// Eventbrite's discovery payload alternates between serving
			// entity-encoded ("&amp;", "&#8211;") and plain ("&", "–")
			// title variants between fetches for the same event. Without
			// normalization each variant flip legitimately re-updated
			// the event on every run. Both variants render identically,
			// so they are the same value for change detection.
			$is_unchanged = (
				html_entity_decode( $existing_title, ENT_QUOTES | ENT_HTML5 ) === html_entity_decode( $normalized['title'], ENT_QUOTES | ENT_HTML5 ) &&
				$existing_date === $normalized['start_date'] &&
				$existing_time === $normalized['start_time'] &&
				$existing_url === $normalized['source_url'] &&
				$existing_venue === $normalized['venue'] &&
				$existing_org === $normalized['organizer'] &&
				$existing_banner === $normalized['banner'] &&
				$existing_address === $resolved_address &&
				$existing_recurrence === $incoming_recurrence &&
				$description_matches
			);

			if ( $is_unchanged ) {
				// Even if data is unchanged, download the image if we don't have an attachment yet.
				if ( ! empty( $normalized['banner'] ) && ! $has_attachment ) {
					$this->handle_event_image( $post_id, $normalized );
				}

				// Backfill the deterministic map URL for events imported
				// before address support existed. Never overwrites an
				// existing non-empty value, so this write happens at most
				// once per event (idempotent re-imports write nothing).
				$this->maybe_backfill_map_url( $post_id, $normalized );

				/*
				 * STAGE 7.x — reconcile taxonomies on the fast path too.
				 *
				 * The county/category hints live on the SOURCE config, not in
				 * the event payload's change-detection fields, so a source
				 * whose hint was repaired (or newly configured) after its
				 * events were first imported produces an "unchanged" event
				 * that still has no `conexao_county` term — and this early
				 * return below would skip save_event_taxonomies() forever.
				 * That is exactly how the Laois Tourism events ended up with
				 * no county: invisible to /eventos?county=laois even though
				 * the source declares Laois.
				 *
				 * save_event_taxonomies() is itself idempotent — it assigns
				 * only the terms the normalized data actually carries — so
				 * calling it here cannot create a term that the update path
				 * would not have created, and it repairs the assignment for
				 * every future run.
				 */
				$this->save_event_taxonomies( $post_id, $normalized );

				/*
				 * Reconcile recurrence on the fast path too, for the same reason
				 * taxonomies are reconciled here: the "unchanged" early return
				 * below would otherwise skip save_event_meta() and leave an event
				 * whose rule was removed or corrected at the source still carrying
				 * its old rule. Writing an identical rule is a no-op, so re-imports
				 * stay idempotent.
				 */
				$this->save_event_recurrence_meta( $post_id, $normalized );

				// Update last checked timestamp only.
				update_post_meta( $post_id, '_event_last_checked', current_time( 'mysql' ) );

				// Reappearing-event lifecycle: a source_not_found event that
				// reappears in the source feed with unchanged data must still
				// be restored to published. The create/update path below
				// restores every upserted event (Conexao_Event_Status::PUBLISHED
				// after save_event_meta); the "unchanged" fast path returns
				// before that line, so it must restore the status itself.
				// Scoped to source_not_found only — draft / rejected / expired
				// editorial/expiry states are never auto-restored here.
				if ( Conexao_Event_Status::SOURCE_NOT_FOUND === Conexao_Event_Status::get_status( $post_id ) ) {
					Conexao_Event_Status::set_status( $post_id, Conexao_Event_Status::PUBLISHED );
				}

				return array(
					'action'  => 'unchanged',
					'post_id' => $post_id,
				);
			}

			$action = 'updated';

			$updated = wp_update_post(
				array(
					'ID'           => $post_id,
					'post_title'   => $normalized['title'],
					'post_content' => $normalized['description'],
					'post_excerpt' => wp_trim_words( $normalized['description'], 30, '...' ),
					'post_status'  => 'publish',
				)
			);

			if ( is_wp_error( $updated ) ) {
				Conexao_Import_Log::add(
					$normalized['source'],
					'error',
					'Falha ao atualizar evento: ' . $updated->get_error_message(),
					array(
						'title'  => $normalized['title'],
						'run_id' => $this->current_run_id,
					)
				);
				return array(
					'action'  => 'error',
					'post_id' => 0,
					'error'   => $updated->get_error_message(),
				);
			}
		} else {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'event',
					'post_title'   => $normalized['title'],
					'post_content' => $normalized['description'],
					'post_excerpt' => wp_trim_words( $normalized['description'], 30, '...' ),
					'post_status'  => 'publish',
				)
			);

			if ( is_wp_error( $post_id ) ) {
				Conexao_Import_Log::add(
					$normalized['source'],
					'error',
					'Falha ao criar evento: ' . $post_id->get_error_message(),
					array(
						'title'  => $normalized['title'],
						'run_id' => $this->current_run_id,
					)
				);
				return array(
					'action'  => 'error',
					'post_id' => 0,
					'error'   => $post_id->get_error_message(),
				);
			}

			$action = 'created';
		}

		// Save all event meta.
		$this->save_event_meta( $post_id, $normalized );

		// Download banner image into WordPress Media Library and set as featured image.
		// Failures here do NOT fail the event import — the external URL is kept as a fallback.
		$this->handle_event_image( $post_id, $normalized );

		// Save taxonomies (county, town, category). Failures should not fail the event.
		try {
			$this->save_event_taxonomies( $post_id, $normalized );
		} catch ( Exception $e ) {
			Conexao_Import_Log::add(
				$normalized['source'],
				'warning',
				sprintf(
					/* translators: 1: event title, 2: error message */
					__( 'The event "%1$s" was imported but taxonomy assignment failed: %2$s', 'conexao-event-importer' ),
					$normalized['title'],
					$e->getMessage()
				),
				array(
					'run_id'      => $this->current_run_id,
					'event_title' => $normalized['title'],
				)
			);
		}

		// Imported events are ready to use immediately — there is no review
		// step. This also returns previously "Source Not Found" events to
		// published when they reappear in the source feed.
		Conexao_Event_Status::set_status( $post_id, Conexao_Event_Status::PUBLISHED );

		return array(
			'action'  => $action,
			'post_id' => $post_id,
		);
	}

	/**
	 * Comparable signature of the recurrence rule a source supplied.
	 *
	 * Only the fields the event data model actually stores take part, so a
	 * purely diagnostic difference (e.g. a recomputed `occurrences` list) can
	 * never cause spurious "updated" results on every import run.
	 *
	 * @param array $normalized Normalized event data.
	 * @return string Canonical signature; '' when the event is not recurring.
	 */
	protected function recurrence_signature( array $normalized ) {
		$rule = isset( $normalized['recurrence'] ) && is_array( $normalized['recurrence'] )
			? $normalized['recurrence']
			: array();

		if ( ! isset( $rule['type'] ) || 'weekly' !== $rule['type'] ) {
			return '';
		}

		$days = isset( $rule['days'] ) && is_array( $rule['days'] ) ? array_map( 'intval', $rule['days'] ) : array();
		sort( $days );

		$start = isset( $rule['start'] ) ? trim( (string) $rule['start'] ) : '';
		$end   = isset( $rule['end'] ) ? trim( (string) $rule['end'] ) : '';

		// Mirrors the validation in save_event_recurrence_meta(): a rule that
		// would be rejected on write must also read as "no rule" here, or an
		// invalid rule would make every run report a change.
		if ( empty( $days ) || ! self::is_calendar_date( $start ) ) {
			return '';
		}
		if ( '' !== $end && ( ! self::is_calendar_date( $end ) || $end < $start ) ) {
			return '';
		}

		return 'weekly|' . implode( ',', $days ) . '|' . $start . '|' . $end;
	}

	/**
	 * Comparable signature of the recurrence rule currently stored on a post.
	 *
	 * Built from the persisted meta (not from the runtime evaluator's parsed
	 * form) so it compares like-for-like with recurrence_signature().
	 *
	 * @param int $post_id Post ID.
	 * @return string Canonical signature; '' when no valid rule is stored.
	 */
	protected function stored_recurrence_signature( $post_id ) {
		$type = trim( (string) get_post_meta( $post_id, '_event_recurrence', true ) );

		if ( 'weekly' !== $type ) {
			return '';
		}

		$days_raw = trim( (string) get_post_meta( $post_id, '_event_recurrence_days', true ) );
		if ( '' === $days_raw ) {
			return '';
		}

		$days = array();
		foreach ( preg_split( '/\s*,\s*/', $days_raw ) as $token ) {
			if ( preg_match( '/^[1-7]$/', $token ) ) {
				$days[] = (int) $token;
			}
		}

		$start = trim( (string) get_post_meta( $post_id, '_event_recurrence_start', true ) );
		$end   = trim( (string) get_post_meta( $post_id, '_event_recurrence_end', true ) );

		if ( empty( $days ) || ! self::is_calendar_date( $start ) ) {
			return '';
		}
		if ( '' !== $end && ( ! self::is_calendar_date( $end ) || $end < $start ) ) {
			return '';
		}

		sort( $days );

		return 'weekly|' . implode( ',', $days ) . '|' . $start . '|' . $end;
	}

	/**
	 * Persist (or clear) the event's recurrence rule.
	 *
	 * Writes exactly the four meta keys the existing recurrence model
	 * understands — `_event_recurrence`, `_event_recurrence_days`,
	 * `_event_recurrence_start`, `_event_recurrence_end` — using the SAME
	 * shape Conexao_Admin_UX::save_event_recurrence() writes by hand, so a
	 * maintainer-edited rule and an imported rule are indistinguishable to the
	 * runtime evaluator.
	 *
	 * Design decisions:
	 *  - Only `weekly` is written, because it is the only frequency the data
	 *    model can express. Anything else is treated as no rule (group deleted)
	 *    rather than stored in a shape nothing would evaluate.
	 *  - An invalid rule (no weekdays, or an end before the start) deletes the
	 *    group instead of persisting metadata nothing can evaluate. The
	 *    importer therefore degrades to the plain DTSTART/DTEND reading rather
	 *    than corrupting the date layer.
	 *  - The window start defaults to the event's own start date, which keeps
	 *    the rule valid even when the source omitted an explicit start.
	 *  - Deleting first and writing second makes a repeated import of identical
	 *    data produce identical stored values (no stale rows survive).
	 *
	 * @param int   $post_id    Post ID.
	 * @param array $normalized Normalized event data (`recurrence` key).
	 * @return void
	 */
	protected function save_event_recurrence_meta( $post_id, $normalized ) {
		$keys = array(
			'_event_recurrence',
			'_event_recurrence_days',
			'_event_recurrence_start',
			'_event_recurrence_end',
		);

		$rule = isset( $normalized['recurrence'] ) && is_array( $normalized['recurrence'] )
			? $normalized['recurrence']
			: array();

		$type = isset( $rule['type'] ) ? (string) $rule['type'] : '';
		if ( 'weekly' !== $type ) {
			foreach ( $keys as $key ) {
				delete_post_meta( $post_id, $key );
			}
			return;
		}

		$days = isset( $rule['days'] ) && is_array( $rule['days'] ) ? array_map( 'intval', $rule['days'] ) : array();
		$days = array_values( array_unique( array_filter( $days ) ) );
		sort( $days );

		$start = isset( $rule['start'] ) ? trim( (string) $rule['start'] ) : '';
		$end   = isset( $rule['end'] ) ? trim( (string) $rule['end'] ) : '';

		if ( empty( $days ) || ! self::is_calendar_date( $start ) || ( '' !== $end && ! self::is_calendar_date( $end ) ) ) {
			foreach ( $keys as $key ) {
				delete_post_meta( $post_id, $key );
			}
			return;
		}

		if ( '' !== $end && $end < $start ) {
			foreach ( $keys as $key ) {
				delete_post_meta( $post_id, $key );
			}
			return;
		}

		foreach ( $keys as $key ) {
			delete_post_meta( $post_id, $key );
		}

		update_post_meta( $post_id, '_event_recurrence', 'weekly' );
		update_post_meta( $post_id, '_event_recurrence_days', implode( ',', $days ) );
		update_post_meta( $post_id, '_event_recurrence_start', $start );

		if ( '' !== $end ) {
			update_post_meta( $post_id, '_event_recurrence_end', $end );
		}
	}

	/**
	 * Whether a value is a real Y-m-d calendar date.
	 *
	 * @param string $value Value to check.
	 * @return bool
	 */
	protected static function is_calendar_date( $value ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $value, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Handle event banner image: download into Media Library and set as featured image.
	 *
	 * Downloads the external banner URL into the WordPress Media Library using
	 * media_sideload_image, then sets it as both the _event_banner_attachment_id
	 * meta and the post thumbnail (featured image).
	 *
	 * If the image was already downloaded (same URL), it reuses the existing
	 * attachment. If the download fails, the event keeps its external URL as
	 * a fallback in _event_banner.
	 *
	 * @param int   $post_id    Post ID.
	 * @param array $normalized Normalized event data.
	 */
	protected function handle_event_image( $post_id, $normalized ) {
		$banner_url = isset( $normalized['banner'] ) ? $normalized['banner'] : '';

		if ( empty( $banner_url ) ) {
			return;
		}

		// Check if we already have an attachment for this event.
		$existing_attachment = get_post_meta( $post_id, Conexao_Event_Image_Handler::ATTACHMENT_META_KEY, true );
		if ( $existing_attachment && wp_attachment_is_image( $existing_attachment ) ) {
			$source_url = get_post_meta( $existing_attachment, '_event_source_url', true );
			if ( $source_url === $banner_url ) {
				// Same image already downloaded, nothing to do.
				return;
			}
		}

		// Download the image into the Media Library.
		$title         = isset( $normalized['title'] ) ? $normalized['title'] : '';
		$attachment_id = $this->image_handler->sideload_image( $banner_url, $post_id, $title );

		if ( $attachment_id ) {
			// Set as both banner attachment and featured image.
			$this->image_handler->set_banner_attachment( $post_id, $attachment_id );
		} else {
			// Download failed; the external URL remains in _event_banner as fallback.
			Conexao_Import_Log::add(
				$normalized['source'],
				'warning',
				sprintf(
					/* translators: 1: event title */
					__( 'The image for "%1$s" could not be downloaded. The external Eventbrite image URL will be used instead.', 'conexao-event-importer' ),
					$normalized['title']
				),
				array(
					'run_id'      => $this->current_run_id,
					'event_title' => $normalized['title'],
					'url'         => $banner_url,
				)
			);
		}
	}

	/**
	 * Save all event meta fields.
	 *
	 * @param int   $post_id    Post ID.
	 * @param array $normalized Normalized event data.
	 */
	protected function save_event_meta( $post_id, $normalized ) {
		// Address preservation (see Conexao_Event_Address::resolve_stored()):
		// when the source supplies an address it wins; when it supplies none,
		// an existing stored address (manually corrected or previously
		// imported) is preserved instead of being wiped.
		$existing_address = (string) get_post_meta( $post_id, '_event_address', true );
		$stored_address   = Conexao_Event_Address::resolve_stored( $normalized['address'], $existing_address );

		// Map URL: a value the importer did not derive itself (e.g. set
		// manually) is always preserved. When the stored map URL is empty, a
		// deterministic one is derived from the strongest available location
		// data (address → venue + location → location), unless the source opts
		// out. When the stored map
		// URL is exactly the one previously derived from the previous stored
		// address/location, it is refreshed so an address change never leaves
		// a stale map link behind.
		$existing_map_url = (string) get_post_meta( $post_id, '_event_map_url', true );
		$map_url          = $existing_map_url;
		$generate_map_url = ! array_key_exists( 'generate_map_url', $normalized ) || ! empty( $normalized['generate_map_url'] );

		if ( '' === $map_url && $generate_map_url ) {
			$map_url = Conexao_Event_Address::map_url(
				Conexao_Event_Address::map_query( $stored_address, $normalized['venue'], $normalized['event_location'] )
			);
		} elseif ( '' !== $existing_address && $generate_map_url ) {
			$previous_derived = Conexao_Event_Address::map_url(
				Conexao_Event_Address::map_query(
					$existing_address,
					(string) get_post_meta( $post_id, '_event_venue', true ),
					(string) get_post_meta( $post_id, '_event_location', true )
				)
			);
			if ( '' !== $previous_derived && $existing_map_url === $previous_derived ) {
				$refreshed = Conexao_Event_Address::map_url(
					Conexao_Event_Address::map_query( $stored_address, $normalized['venue'], $normalized['event_location'] )
				);
				if ( '' !== $refreshed ) {
					$map_url = $refreshed;
				}
			}
		}

		$meta = array(
			'_event_date'         => $normalized['start_date'],
			'_event_time'         => $normalized['event_time'],
			'_event_start_time'   => $normalized['start_time'],
			'_event_end_date'     => $normalized['end_date'],
			'_event_end_time'     => $normalized['end_time'],
			'_event_location'     => $normalized['event_location'],
			'_event_venue'        => $normalized['venue'],
			'_event_address'      => $stored_address,
			'_event_map_url'      => $map_url,
			'_event_url'          => $normalized['source_url'],
			'_event_source_url'   => $normalized['source_url'],
			'_event_banner'       => $normalized['banner'],
			'_event_source'       => $normalized['source'],
			'_event_source_id'    => $normalized['source_id'],
			'_event_organizer'    => $normalized['organizer'],
			'_event_price'        => $normalized['price'],
			'_event_imported'     => '1',
			'_event_import_date'  => current_time( 'mysql' ),
			'_event_last_checked' => current_time( 'mysql' ),
		);

		/*
		 * Stage 4 — date-only write contract.
		 *
		 * `_event_date` and `_event_end_date` are contractually date-only
		 * `Y-m-d`. The normalizer can only emit that shape, so this guard is a
		 * no-op for every engine write; it exists so a future writer or a
		 * hand-built payload can never silently persist a datetime-shaped
		 * value. A datetime-shaped value is deterministically reduced to its
		 * leading `Y-m-d` segment; a malformed value is left for the
		 * normalizer's own validation to reject upstream (never persisted as a
		 * datetime). This is a write-path guard, not a read-time migration.
		 */
		foreach ( array( '_event_date', '_event_end_date' ) as $date_key ) {
			$meta[ $date_key ] = Conexao_Event_Date_Contract::date_only( $meta[ $date_key ] );
		}

		foreach ( $meta as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		/*
		 * Recurrence.
		 *
		 * The canonical event stays ONE post; the series is described by the
		 * four `_event_recurrence*` meta keys that Conexao_Event_Recurrence
		 * (event runtime) already evaluates and that Conexao_Event_Query
		 * already uses to build the archive's ordered ID list. No occurrence
		 * posts are created and no second evaluator exists.
		 *
		 * Writing the rule is idempotent: the same source data always yields
		 * the same four values. An event whose source no longer declares a
		 * series has the whole group DELETED, so a withdrawn or corrected
		 * series can never leave an orphan rule behind.
		 */
		$this->save_event_recurrence_meta( $post_id, $normalized );

		// Stage 3.2 — source-language metadata. Written only when the source
		// supplied a valid explicit classification (pt|en|other); an absent or
		// invalid value leaves the meta unset, which the export reports as
		// "unknown". Identity semantics are unchanged: this meta is editorial
		// pipeline data, never part of dedup matching.
		if ( class_exists( 'Conexao_Event_Source_Language' ) && ! empty( $normalized['source_language'] ) ) {
			$source_language = Conexao_Event_Source_Language::sanitize( $normalized['source_language'] );
			if ( '' !== $source_language ) {
				update_post_meta( $post_id, Conexao_Event_Source_Language::META_KEY, $source_language );
			}
		}

		// Optional source-scoped reference list (e.g. Mondello Park
		// secondary Ticketsolve show IDs). Written only when the source
		// forwarded the key; never written for other sources. Reference
		// metadata only — never a URL field.
		if ( ! empty( $normalized['_ticket_show_ids'] ) && is_array( $normalized['_ticket_show_ids'] ) ) {
			update_post_meta(
				$post_id,
				'_ticket_show_ids',
				array_values( array_map( 'strval', $normalized['_ticket_show_ids'] ) )
			);
		}
	}

	/**
	 * Backfill the deterministic map URL for an event that does not have one.
	 *
	 * Used in the "unchanged" fast path so events imported before address
	 * support get a map URL on the next import run. Never overwrites an
	 * existing non-empty value; writes nothing when the value already exists
	 * or no location data is available.
	 *
	 * @param int   $post_id    Post ID.
	 * @param array $normalized Normalized event data.
	 */
	protected function maybe_backfill_map_url( $post_id, $normalized ) {
		if ( array_key_exists( 'generate_map_url', $normalized ) && empty( $normalized['generate_map_url'] ) ) {
			return;
		}

		$existing = (string) get_post_meta( $post_id, '_event_map_url', true );

		if ( '' !== $existing ) {
			return;
		}

		$map_url = Conexao_Event_Address::map_url(
			Conexao_Event_Address::map_query( (string) get_post_meta( $post_id, '_event_address', true ), $normalized['venue'], $normalized['event_location'] )
		);

		if ( '' !== $map_url ) {
			update_post_meta( $post_id, '_event_map_url', $map_url );
		}
	}

	/**
	 * Save taxonomies for an event.
	 *
	 * @param int   $post_id    Post ID.
	 * @param array $normalized Normalized event data.
	 */
	protected function save_event_taxonomies( $post_id, $normalized ) {
		// County.
		if ( ! empty( $normalized['county'] ) ) {
			$county_id = $this->location->ensure_county( $normalized['county'] );
			if ( $county_id ) {
				wp_set_object_terms( $post_id, array( $county_id ), 'conexao_county' );
			}
		}

		// Town.
		if ( ! empty( $normalized['town'] ) ) {
			$town_id = $this->location->ensure_town( $normalized['town'] );
			if ( $town_id ) {
				wp_set_object_terms( $post_id, array( $town_id ), 'conexao_town' );
			}
		}

		// Category.
		if ( ! empty( $normalized['category'] ) ) {
			$category = $this->normalizer->clean_category( $normalized['category'] );
			if ( $category ) {
				$term = term_exists( $category, 'conexao_category' );
				if ( ! $term ) {
					$new_term = wp_insert_term( $category, 'conexao_category' );
					if ( ! is_wp_error( $new_term ) ) {
						$term = $new_term;
					}
				}
				if ( $term && ! is_wp_error( $term ) ) {
					$term_id = is_array( $term ) ? $term['term_id'] : $term;
					wp_set_object_terms( $post_id, array( (int) $term_id ), 'conexao_category' );
				}
			}
		}
	}

	/**
	 * The stored enumeration checkpoint state for a source, if available.
	 *
	 * G10 §27. Returns progress state for the Import History row. It is
	 * deliberately read AFTER the run so it reflects what the run actually
	 * confirmed.
	 *
	 * A source with no checkpoint (every non-Eventbrite source) yields an empty
	 * array, which Import History simply omits — no second dashboard, and no
	 * behaviour change for any existing source.
	 *
	 * @param string $source_id Source slug.
	 * @return array
	 */
	protected static function checkpoint_state_for( $source_id ) {
		if ( ! class_exists( 'Conexao_Source_Enumeration_Checkpoint' ) ) {
			return array();
		}

		return Conexao_Source_Enumeration_Checkpoint::get_state( $source_id );
	}

	/**
	 * Whether a source handler completed a full enumeration.
	 *
	 * Handlers that predate the completeness contract (or that enumerate a
	 * single feed with no pagination) do not implement is_fetch_complete() and
	 * are treated as complete, so their behaviour is unchanged.
	 *
	 * @param object|null $handler Source handler instance.
	 * @return bool
	 */
	protected function is_handler_fetch_complete( $handler ) {
		if ( ! is_object( $handler ) || ! method_exists( $handler, 'is_fetch_complete' ) ) {
			return true;
		}
		return (bool) $handler->is_fetch_complete();
	}

	/**
	 * Whether a handler's returned event set may be reconciled for absence.
	 *
	 * G10. This is a SECOND, independent safety gate in front of
	 * `mark_missing_events()`, and it exists because a resumed enumeration is
	 * complete-but-subset.
	 *
	 * A handler that resumed from a persisted checkpoint deliberately skipped
	 * the already-confirmed prefix to save requests. The events in that prefix
	 * are already in WordPress, but they are NOT in this run's result set — and
	 * `mark_missing_events()` works precisely by absence. Applied to a resumed
	 * run it would flip every event in the skipped prefix to source_not_found
	 * and hide live events from the public site.
	 *
	 * Handlers that predate the concept do not implement the method and are
	 * treated as safe, so their behaviour is unchanged.
	 *
	 * @param object|null $handler Source handler instance.
	 * @return bool
	 */
	protected function is_handler_reconciliation_safe( $handler ) {
		if ( ! is_object( $handler ) || ! method_exists( $handler, 'is_reconciliation_safe' ) ) {
			return true;
		}
		return (bool) $handler->is_reconciliation_safe();
	}

	/**
	 * Whether a completed fetch is evidence that a throttle has cleared.
	 *
	 * G9. Only a real, non-empty HTTP 200 response proves the upstream is
	 * answering again. A handler that produced nothing — or that walked pages
	 * only as far as the request budget allowed — has NOT proven recovery, so
	 * its cooldown must survive. Clearing it there would let a still-throttled
	 * source re-enter the next run immediately and re-trip the limit, which is
	 * exactly the retry loop cooldown exists to break.
	 *
	 * @param object|null $handler Source handler that produced the events.
	 * @return bool True when the cooldown may be cleared.
	 */
	protected function can_clear_cooldown( $handler ) {
		if ( ! class_exists( 'Conexao_Source_Cooldown' ) ) {
			return false;
		}

		$has_events = method_exists( $handler, 'has_fetched_events' )
			? (bool) $handler->has_fetched_events()
			: false;

		if ( ! $has_events ) {
			return false;
		}

		// A source that walked only part of its listing has not proven it is
		// healthy, even if it did return some pages.
		if ( method_exists( $handler, 'is_fetch_complete' ) && ! $handler->is_fetch_complete() ) {
			return false;
		}

		return true;
	}

	/**
	 * Classify a fetch failure and record a cooldown when it was a throttle.
	 *
	 * G9. Only *throttling* earns a cooldown. A 404, a 403 that is not a WAF
	 * challenge, or a malformed body is a broken source, and putting it to
	 * sleep would only delay an operator's legitimate fix — so those are
	 * deliberately left to `Conexao_Source_Health`, which is informational.
	 *
	 * Status 0 means the request never completed (DNS/TLS/timeout), which IS
	 * treated as a network throttle: re-sending instantly cannot help.
	 *
	 * @param string $source_id   Source slug.
	 * @param int    $http_status HTTP status, or 0 for a transport failure.
	 * @return string The classified reason ('' when no cooldown was recorded).
	 */
	protected function record_throttle_cooldown( $source_id, $http_status ) {
		if ( ! class_exists( 'Conexao_Source_Cooldown' ) ) {
			return '';
		}

		$status = (int) $http_status;
		$reason = '';

		if ( 429 === $status ) {
			$reason = 'rate_limited';
		} elseif ( 405 === $status ) {
			// G1-G5 established 405 as this provider's WAF refusal code.
			$reason = 'waf';
		} elseif ( $status >= 500 ) {
			$reason = 'server_error';
		} elseif ( 0 === $status ) {
			$reason = 'network';
		}

		if ( '' === $reason ) {
			return '';
		}

		Conexao_Source_Cooldown::record_throttled( $source_id, $reason );

		return $reason;
	}

	/**
	 * Record an incomplete source enumeration on the run result.
	 *
	 * A partial walk still contributes every event it DID fetch — those are
	 * imported normally. What it must never do is claim the source was fully
	 * enumerated. This records the distinction so Import History shows a
	 * warning (not a false "success") and names the reason.
	 *
	 * @param Conexao_Import_Result $result    Run result (modified in place).
	 * @param string                $source_id Source slug.
	 * @return void
	 */
	protected function mark_fetch_incomplete_in_result( $result, $source_id ) {
		$message = __(
			'The source listing was only partially enumerated. Events absent from this walk were left untouched (not marked source_not_found); the next run will pick up the remainder.',
			'conexao-event-importer'
		);

		/*
		 * Stage 3 (P12): carry the actual stop condition through to the result.
		 * The checkpoint already records it (`time_budget`, `page_cap`,
		 * `budget_exhausted`, `rate_limited`, `fetch_failed`, ...); repeating it
		 * here is what lets Import History and the Event Sources screen explain
		 * WHY the walk stopped instead of only that it did.
		 */
		$checkpoint = self::checkpoint_state_for( $source_id );
		$reason     = isset( $checkpoint['last_failure'] ) ? (string) $checkpoint['last_failure'] : '';

		$result->add_incomplete_enumeration( $message, '' !== $reason ? $reason : 'incomplete_enumeration' );

		Conexao_Import_Log::add(
			$source_id,
			'warning',
			$message,
			array(
				'run_id'      => $this->current_run_id,
				'source_run_id' => $this->current_source_run_id,
				'parent_run_group_id' => $this->current_run_id,
				'reason_code' => '' !== $reason ? $reason : 'incomplete_enumeration',
			)
		);
	}

	/**
	 * Mark events from a source that are no longer present as "Source Not Found".
	 *
	 * ## Stage 2 / P10 — paginated, gate-first reconciliation
	 *
	 * The previous implementation evaluated at most 300 posts per source, so a
	 * source with more events (Dublin, Cork) was only ever partially
	 * reconciled: events beyond the first 300 were never checked for absence.
	 *
	 * This implementation is deliberately ordered:
	 *
	 *  1. The two P4 gates are evaluated FIRST (again — the call site already
	 *     evaluated them). An incomplete enumeration or a resumed subset
	 *     therefore performs ZERO candidate queries and ZERO mutations. The
	 *     second evaluation is defence in depth: it makes "gates before any
	 *     reconciliation query" a structural property of this method rather
	 *     than a property of its caller.
	 *  2. Candidate enumeration is READ-ONLY and keyset-paginated by the unique
	 *     post ID (`ID > last_id`, `ORDER BY ID ASC`, bounded page size). Every
	 *     page must succeed; a failed, malformed or non-advancing page aborts
	 *     the whole pass with no mutation at all.
	 *  3. Only after the COMPLETE candidate set is in memory are absence-based
	 *     status changes applied, in bounded batches, with each candidate
	 *     revalidated as still source-owned and still eligible immediately
	 *     before its status is written.
	 *
	 * The candidate set is a list of integer post IDs only (no post objects),
	 * so its memory cost is bounded by the number of source-owned events.
	 *
	 * Reconciliation is idempotent: an event already `source_not_found` is
	 * excluded from the candidate query, so re-running in the same state
	 * produces the same statuses and no new writes.
	 *
	 * Identity rules are untouched (P11): an event is still matched to the run
	 * by `_event_url`, exactly as before.
	 *
	 * @param string      $source_id  Source slug.
	 * @param array       $raw_events Raw events fetched this run.
	 * @param object|null $handler    Handler that produced the enumeration.
	 * @return int Number of events marked source_not_found.
	 */
	protected function mark_missing_events( $source_id, $raw_events, $handler = null ) {
		/*
		 * P4 gate — re-evaluated here so no caller can reach the candidate
		 * queries (or a mutation) with an incomplete or resumed enumeration.
		 * `null` means "the caller already evaluated the gates".
		 */
		if ( null !== $handler
			&& ( ! $this->is_handler_fetch_complete( $handler ) || ! $this->is_handler_reconciliation_safe( $handler ) ) ) {
			Conexao_Import_Log::add(
				$source_id,
				'warning',
				__( 'Absence-based reconciliation refused before any candidate query: the source enumeration is incomplete or resumed from a checkpoint. No event was marked source_not_found.', 'conexao-event-importer' ),
				array( 'run_id' => $this->current_run_id )
			);

			return 0;
		}

		// Canonical source identity — the raw events carry the handler's
		// declared source key (see run_source); fall back to the config ID.
		$canonical_source = '';
		foreach ( $raw_events as $raw ) {
			if ( isset( $raw['source'] ) && '' !== trim( (string) $raw['source'] ) ) {
				$canonical_source = trim( (string) $raw['source'] );
				break;
			}
		}
		if ( '' === $canonical_source ) {
			$canonical_source = $source_id;
		}

		$current_urls = array();
		foreach ( $raw_events as $raw ) {
			if ( ! empty( $raw['url'] ) ) {
				$current_urls[ (string) $raw['url'] ] = true;
			}
		}

		if ( empty( $current_urls ) ) {
			return 0;
		}

		// Phase 1 — enumerate the COMPLETE candidate set. Read-only.
		$candidates = $this->enumerate_source_owned_event_ids( $canonical_source );

		if ( null === $candidates ) {
			Conexao_Import_Log::add(
				$source_id,
				'warning',
				__( 'Absence-based reconciliation was aborted: the candidate list could not be enumerated completely. No event was marked source_not_found.', 'conexao-event-importer' ),
				array(
					'reason'      => 'candidate_enumeration_failed',
					'reason_code' => 'candidate_enumeration_failed',
					'run_id'      => $this->current_run_id,
				)
			);

			return 0;
		}

		// Phase 2 — apply absence in bounded batches, revalidating each candidate.
		$marked = 0;

		foreach ( array_chunk( $candidates, self::RECONCILIATION_BATCH_SIZE ) as $batch ) {
			foreach ( $batch as $candidate_id ) {
				$post_id = (int) $candidate_id;

				// Revalidate immediately before the write: still an event, still
				// owned by this source, still eligible (not rejected, not already
				// source_not_found). A concurrent change skips the candidate.
				if ( ! $this->is_reconciliation_candidate_eligible( $post_id, $canonical_source ) ) {
					continue;
				}

				$stored_url = (string) get_post_meta( $post_id, '_event_url', true );

				if ( '' !== $stored_url && ! isset( $current_urls[ $stored_url ] ) ) {
					// Event disappeared from the source. Hide it, don't delete.
					Conexao_Event_Status::set_status( $post_id, Conexao_Event_Status::SOURCE_NOT_FOUND );
					++$marked;
				}
			}
		}

		return $marked;
	}

	/**
	 * Enumerate every source-owned candidate post ID for one reconciliation pass.
	 *
	 * Keyset pagination on the unique post ID: `ID > $last_id`, `ORDER BY ID
	 * ASC`, bounded `LIMIT`. The cursor advances only from the last ID actually
	 * returned, so page boundaries cannot skip or duplicate a candidate — even
	 * when every other column (URL, dates, titles) collides.
	 *
	 * The filter set is the same set the previous `WP_Query` used:
	 *  - `post_type = 'event'`;
	 *  - the post statuses `WP_Query` defaults to in this request context
	 *    (`publish`, plus `private` for a reader allowed to read private posts);
	 *  - `_event_source` equals the canonical source (an INNER meta join, like
	 *    the old `meta_query` entry);
	 *  - `_event_status` present and NOT IN (rejected, source_not_found) — an
	 *    INNER meta join, which is what `NOT IN` produced before, so events
	 *    without a status meta row stay out of reconciliation exactly as they did.
	 *
	 * @param string $canonical_source Canonical `_event_source` value.
	 * @return int[]|null Candidate IDs in ascending order, or null on failure.
	 */
	protected function enumerate_source_owned_event_ids( $canonical_source ) {
		global $wpdb;

		$excluded_statuses = array(
			Conexao_Event_Status::REJECTED,
			Conexao_Event_Status::SOURCE_NOT_FOUND,
		);

		// WP_Query's default post-status scope for this request context. The
		// list is always passed as two placeholders; a reader without private
		// access simply passes `publish` twice.
		$post_statuses = array( 'publish', 'publish' );
		if ( is_user_logged_in() && current_user_can( 'read_private_posts' ) ) {
			$post_statuses[1] = 'private';
		}

		$page_size = self::RECONCILIATION_PAGE_SIZE;
		$last_id   = 0;
		$ids       = array();

		while ( true ) {
			$sql = $wpdb->prepare(
				"SELECT p.ID
				 FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} src
				         ON src.post_id = p.ID AND src.meta_key = '_event_source' AND src.meta_value = %s
				 INNER JOIN {$wpdb->postmeta} st
				         ON st.post_id = p.ID AND st.meta_key = '_event_status'
				 WHERE p.post_type = 'event'
				   AND p.ID > %d
				   AND p.post_status IN (%s, %s)
				   AND st.meta_value NOT IN (%s, %s)
				 ORDER BY p.ID ASC
				 LIMIT %d",
				$canonical_source,
				$last_id,
				$post_statuses[0],
				$post_statuses[1],
				$excluded_statuses[0],
				$excluded_statuses[1],
				$page_size
			);

			if ( ! is_string( $sql ) || '' === $sql ) {
				return null;
			}

			$wpdb->last_error = '';

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $sql is the output of $wpdb->prepare() on the line above and carries no unescaped input.
			$rows = $wpdb->get_col( $sql );

			// @phpstan-ignore-next-line notIdentical.alwaysFalse -- wpdb::$last_error is declared as a string but is populated at runtime when a query fails.
			if ( '' !== (string) $wpdb->last_error || ! is_array( $rows ) ) {
				return null;
			}

			if ( empty( $rows ) ) {
				break;
			}

			$page = array();

			foreach ( $rows as $row ) {
				$id = (int) $row;

				// A page must be strictly ascending and must advance the cursor;
				// anything else is a malformed page, so the pass aborts with zero
				// mutations rather than reconciling a partial candidate set.
				if ( $id <= 0 || $id <= $last_id ) {
					return null;
				}

				$page[] = $id;
			}

			foreach ( $page as $id ) {
				$ids[]   = $id;
				$last_id = $id;
			}

			if ( count( $page ) < $page_size ) {
				break;
			}
		}

		return $ids;
	}

	/**
	 * Whether a candidate may still receive an absence-based status change.
	 *
	 * Re-read immediately before the write so a concurrent edit (source
	 * changed, event deleted, status changed) cancels the mutation instead of
	 * being overwritten by a stale candidate list.
	 *
	 * @param int    $post_id          Candidate post ID.
	 * @param string $canonical_source Canonical `_event_source` value.
	 * @return bool
	 */
	protected function is_reconciliation_candidate_eligible( $post_id, $canonical_source ) {
		if ( $post_id <= 0 || 'event' !== get_post_type( $post_id ) ) {
			return false;
		}

		$stored_source = (string) get_post_meta( $post_id, '_event_source', true );

		if ( $stored_source !== (string) $canonical_source ) {
			return false;
		}

		$status = Conexao_Event_Status::get_status( $post_id );

		if ( in_array( $status, array( Conexao_Event_Status::REJECTED, Conexao_Event_Status::SOURCE_NOT_FOUND ), true ) ) {
			return false;
		}

		/*
		 * Stage 2 / P5+P10 — never mutate a translated record.
		 *
		 * A Polylang translation is a separate post carrying a copy of the
		 * same identity meta, so it can appear in the candidate set. The
		 * importer's own language guard already refuses to WRITE to a
		 * translation; reconciliation applies the same guard before changing a
		 * STATUS, so an English translation can never be flipped to
		 * source_not_found by a Portuguese import run.
		 *
		 * The guard is a no-op when Polylang is inactive or the record has no
		 * language, so single-language installs are unaffected.
		 */
		if ( class_exists( 'Conexao_Event_Importer_Language_Guard' )
			&& ! Conexao_Event_Importer_Language_Guard::is_import_target( $post_id ) ) {
			return false;
		}

		return true;
	}
}

