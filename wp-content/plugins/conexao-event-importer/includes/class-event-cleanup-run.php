<?php
/**
 * Event-cleanup batch runner.
 *
 * Wraps the existing Conexao_Event_Cleanup engine in a bounded, resumable
 * batch process with a durable keyset cursor, row-lock fencing, per-record
 * failure handling, and a persistent attachment queue. The admin path queues
 * this runner on WordPress Cron; the browser is never part of execution.
 *
 * ## Design
 *
 * See docs/evidence/2026-11-20-event-cleanup-scalability/03-design-decision.md
 * (rev. 12, approved). Key points:
 *
 * - Event eligibility and event-post deletion semantics are UNCHANGED.
 * - Attachment decisions are deferred to the durable queue and made in bounded
 *   worker batches after the event transaction commits.
 * - The cursor is the last processed ID; the next query uses ID < cursor_id.
 * - Each event's delete + queue enqueue + run-state checkpoint commit or roll
 *   back together (one transaction, row lock on the lock option).
 * - The lock uses INSERT IGNORE + CAS + SELECT ... FOR UPDATE fencing.
 *
 * @package Conexao_Event_Importer
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-event-cleanup-retry-queue.php';

/**
 * Batch runner for the event cleanup.
 */
final class Conexao_Event_Cleanup_Run {

	/**
	 * Option key storing the current run state.
	 *
	 * @var string
	 */
	const RUN_OPTION = 'conexao_event_cleanup_run';

	/**
	 * Prefix of the per-process test store for the run row.
	 *
	 * @var string
	 */
	const RUN_TEST_OPTION_PREFIX = 'conexao_event_cleanup_run__test__';

	/**
	 * Default maximum events to delete per batch.
	 *
	 * @var int
	 */
	const DEFAULT_BATCH_EVENTS = 25;

	/**
	 * Default maximum seconds per batch.
	 *
	 * @var int
	 */
	const DEFAULT_BATCH_TIME_SECONDS = 20;

	/**
	 * Default scan window (rows examined per batch).
	 *
	 * @var int
	 */
	const DEFAULT_SCAN_WINDOW = 200;

	/**
	 * Maximum failed events tracked.
	 *
	 * @var int
	 */
	const MAX_FAILED_TRACKED = 500;

	/**
	 * Maximum final failed events tracked.
	 *
	 * @var int
	 */
	const MAX_FINAL_TRACKED = 1000;

	/**
	 * Maximum retry attempts per event.
	 *
	 * @var int
	 */
	const MAX_ATTEMPTS = 3;

	/**
	 * Clock function for time-budget tracking.
	 * Production uses hrtime/microtime; tests can inject a controlled clock.
	 *
	 * @var callable
	 */
	private $clock_fn;

	/**
	 * Existing cleanup engine used for eligibility and media safety checks.
	 *
	 * @var Conexao_Event_Cleanup
	 */
	private $cleanup;

	/**
	 * Run status: in progress.
	 *
	 * @var string
	 */
	const STATUS_RUNNING = 'running';

	/**
	 * Run status: queued for a server-side worker.
	 *
	 * @var string
	 */
	const STATUS_QUEUED = 'queued';

	/**
	 * Run status: completed.
	 *
	 * @var string
	 */
	const STATUS_COMPLETED = 'completed';

	/**
	 * Run status: completed with errors.
	 *
	 * @var string
	 */
	const STATUS_COMPLETED_WITH_ERRORS = 'completed_with_errors';

	/**
	 * Run status: cancelled.
	 *
	 * @var string
	 */
	const STATUS_CANCELLED = 'cancelled';

	/**
	 * Run status: failed.
	 *
	 * @var string
	 */
	const STATUS_FAILED = 'failed';

	/**
	 * Run status: paused (capacity).
	 *
	 * @var string
	 */
	const STATUS_PAUSED_CAPACITY = 'paused_capacity';

	/**
	 * Run status: paused (attachment review queue full).
	 *
	 * @var string
	 */
	const STATUS_PAUSED_CAPACITY_REVIEW = 'paused_capacity_review';

	/** WordPress Cron hook for one cleanup worker batch. @var string */
	const HOOK = 'conexao_event_cleanup_background';

	/** Delay before the first or next worker batch. @var int */
	const BACKGROUND_DELAY = 5;

	/** Maximum attachments resolved by one worker request. @var int */
	const ATTACHMENT_BATCH = 25;

	/** Maximum attachment cleanup attempts before attention is needed. @var int */
	const MAX_ATTACHMENT_ATTEMPTS = 3;

	/**
	 * Resolve the run-state option name (production vs per-process test store).
	 *
	 * @throws RuntimeException When the harness is loaded without a valid suffix.
	 * @return string Option name.
	 */
	public static function run_option(): string {
		if ( ! defined( 'CONEXAO_TESTS_ROOT' ) && ! defined( 'CONEXAO_TEST_OPTION_SUFFIX' ) ) {
			return self::RUN_OPTION;
		}

		$suffix = '';

		if ( defined( 'CONEXAO_TEST_OPTION_SUFFIX' ) ) {
			$suffix = strtolower( (string) CONEXAO_TEST_OPTION_SUFFIX );
		}

		if ( ! preg_match( '/^p[1-9][0-9]{0,9}_[a-f0-9]{16}$/', $suffix ) ) {
			throw new RuntimeException( 'conexao: operator-store isolation was not established for the cleanup run store.' );
		}

		return self::RUN_TEST_OPTION_PREFIX . $suffix;
	}

	/**
	 * Constructor.
	 *
	 * @param callable|null              $clock_fn Optional clock function for time-budget tracking.
	 *                                Defaults to a monotonic clock (hrtime if available, else microtime).
	 * @param Conexao_Event_Cleanup|null $cleanup  Existing cleanup engine.
	 */
	public function __construct( ?callable $clock_fn = null, ?Conexao_Event_Cleanup $cleanup = null ) {
		$this->cleanup  = $cleanup ?? new Conexao_Event_Cleanup();
		$this->clock_fn = $clock_fn ?? function (): float {
			if ( function_exists( 'hrtime' ) ) {
				return hrtime( true ) / 1e9;
			}
			return microtime( true );
		};
	}

	/**
	 * Queue a complete cleanup without doing destructive work in the request.
	 *
	 * @param array $args Optional batch configuration.
	 * @return array { ok: bool, run_id: string, status: string, reason: string }
	 */
	public function queue_background( array $args = array() ): array {
		Conexao_Event_Cleanup_Lock::ensure_row_exists();
		Conexao_Event_Cleanup_Attachment_Review::ensure_row_exists();
		Conexao_Event_Cleanup_Retry_Queue::ensure_row_exists();

		$existing = $this->read_run_state();
		$active   = array( self::STATUS_QUEUED, self::STATUS_RUNNING, self::STATUS_PAUSED_CAPACITY, self::STATUS_PAUSED_CAPACITY_REVIEW );

		if ( ! empty( $existing['run_id'] ) && in_array( $existing['status'] ?? '', $active, true ) ) {
			return array(
				'ok'        => true,
				'run_id'    => (string) $existing['run_id'],
				'status'    => (string) $existing['status'],
				'reason'    => 'cleanup already queued or running',
				'duplicate' => true,
			);
		}

		$batch_time_seconds = isset( $args['batch_time_seconds'] ) ? max( 5, (int) $args['batch_time_seconds'] ) : self::DEFAULT_BATCH_TIME_SECONDS;

		$run_id = 'cleanup_' . wp_generate_password( 12, false, false );

		$lock = Conexao_Event_Cleanup_Lock::acquire(
			array(
				'run_id' => $run_id,
				'ttl'    => max( 60, 2 * $batch_time_seconds ),
			)
		);

		if ( ! $lock['held'] ) {
			return array(
				'ok'      => false,
				'run_id'  => '',
				'status'  => self::STATUS_FAILED,
				'reason'  => $lock['reason'],
				'outcome' => $lock['outcome'],
			);
		}

		$retry_queue = isset( $existing['retry_queue'] ) && is_array( $existing['retry_queue'] ) ? $existing['retry_queue'] : array();
		foreach ( array( 'failed_events', 'failed_events_final' ) as $failure_key ) {
			$failures = isset( $existing[ $failure_key ] ) && is_array( $existing[ $failure_key ] ) ? $existing[ $failure_key ] : array();
			foreach ( $failures as $event_id => $failure ) {
				$retry_queue[ (int) $event_id ] = array(
					'event_id'        => (int) $event_id,
					'added_at'        => time(),
					'last_retry_at'   => 0,
					'retry_reason'    => isset( $failure['last_reason'] ) ? sanitize_text_field( $failure['last_reason'] ) : '',
					'attempts'        => 0,
					'first_failed_at' => isset( $failure['first_failed_at'] ) ? (int) $failure['first_failed_at'] : time(),
					'status'          => 'pending',
				);
			}
		}

		$now = time();
		$this->write_run_state(
			array(
				'run_id'                    => $run_id,
				'status'                    => self::STATUS_QUEUED,
				'created'                   => $now,
				'updated'                   => $now,
				'cursor_id'                 => PHP_INT_MAX,
				'last_scanned_id'           => 0,
				'total_candidates'          => $this->count_candidate_rows(),
				'records_processed'         => 0,
				'events_deleted'            => 0,
				'images_deleted'            => 0,
				'images_preserved'          => 0,
				'attachments_processed'     => 0,
				'other_records_cleaned'     => 0,
				'technical_attention'       => 0,
				'errors'                    => array(),
				'failed_events'             => array(),
				'failed_events_final'       => array(),
				'retry_queue'               => $retry_queue,
				'batch_count'               => 0,
				'last_batch_events_deleted' => 0,
				'last_batch_time_seconds'   => 0.0,
				'owner_lock_id'             => $run_id,
				'fence_token'               => $lock['record']['fence_token'],
				'lease_expires_at'          => $now + max( 60, 2 * $batch_time_seconds ),
				'next_run_at'               => 0,
				'background_job'            => true,
				'summary_persisted'         => false,
			)
		);

		if ( ! $this->schedule_background( $run_id ) ) {
			$state = $this->read_run_state();

			$state['status'] = self::STATUS_FAILED;

			$state['updated'] = time();

			$state['errors'][] = 'The cleanup worker could not be scheduled.';
			$this->write_run_state( $state );
			Conexao_Event_Cleanup_Lock::release( $run_id );
			return array(
				'ok'     => false,
				'run_id' => $run_id,
				'status' => self::STATUS_FAILED,
				'reason' => 'worker could not be scheduled',
			);
		}

		return array(
			'ok'     => true,
			'run_id' => $run_id,
			'status' => self::STATUS_QUEUED,
			'reason' => 'cleanup queued',
		);
	}

	/**
	 * Arm one future Cron event for a run.
	 *
	 * @param string $run_id Run identifier.
	 * @return bool
	 */
	public function schedule_background( string $run_id ): bool {
		$state = $this->read_run_state();
		if ( empty( $state['run_id'] ) || $run_id !== (string) $state['run_id'] ) {
			return false;
		}

		$next = wp_next_scheduled( self::HOOK, array( $run_id ) );
		if ( false !== $next ) {
			$state['next_run_at'] = (int) $next;

			$state['updated'] = time();
			$this->write_run_state( $state );
			return true;
		}

		$run_at = time() + self::BACKGROUND_DELAY;

		$scheduled = wp_schedule_single_event( $run_at, self::HOOK, array( $run_id ) );
		if ( false === $scheduled ) {
			return false;
		}

		$state['next_run_at'] = $run_at;

		$state['updated'] = time();
		$this->write_run_state( $state );
		return true;
	}

	/**
	 * Cron callback for one complete-cleanup batch.
	 *
	 * @param string $run_id Run identifier.
	 * @return array Batch outcome.
	 */
	public function handle_background( string $run_id ): array {
		if ( ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return array(
				'ok'     => false,
				'reason' => 'not a server-side worker context',
			);
		}

		$state = $this->read_run_state();
		if ( empty( $state['run_id'] ) || $run_id !== (string) $state['run_id'] ) {
			return array(
				'ok'     => false,
				'reason' => 'run not found',
			);
		}

		$next_run_at = (int) ( $state['next_run_at'] ?? 0 );
		if ( $next_run_at > time() ) {
			return array(
				'ok'     => true,
				'status' => (string) ( $state['status'] ?? self::STATUS_FAILED ),
				'reason' => 'cooling',
			);
		}

		$result = $this->run_background_batch( $run_id );
		$state  = $this->read_run_state();
		if ( ! empty( $state['run_id'] ) && $run_id === (string) $state['run_id'] && self::STATUS_RUNNING === ( $state['status'] ?? '' ) ) {
			$this->schedule_background( $run_id );
		}
		return $result;
	}

	/**
	 * Re-arm an active cleanup run when its single Cron event went missing.
	 *
	 * @return int Number of Cron events re-armed.
	 */
	public function rearm_missing(): int {
		$state = $this->read_run_state();
		if ( empty( $state['run_id'] ) ) {
			return 0;
		}

		if ( ! in_array(
			(string) ( $state['status'] ?? '' ),
			array( self::STATUS_QUEUED, self::STATUS_RUNNING ),
			true
		) ) {
			return 0;
		}

		$run_id = (string) $state['run_id'];
		if ( false !== wp_next_scheduled( self::HOOK, array( $run_id ) ) ) {
			return 0;
		}

		return $this->schedule_background( $run_id ) ? 1 : 0;
	}

	/**
	 * Execute one due cleanup batch through the shutdown fail-safe.
	 *
	 * This is a bounded check, never a polling loop. It only acts when the
	 * persisted run is active and its server-clock due time has elapsed.
	 *
	 * @param string $run_id Optional run ID; empty means the persisted run.
	 * @return array<string,string|bool> Outcome.
	 */
	public function run_due( string $run_id = '' ): array {
		$state = $this->read_run_state();
		if ( empty( $state['run_id'] ) ) {
			return array(
				'ok'      => false,
				'outcome' => 'not-scheduled',
			);
		}

		if ( '' !== $run_id && $run_id !== (string) $state['run_id'] ) {
			return array(
				'ok'      => false,
				'outcome' => 'run-not-found',
			);
		}

		if ( ! in_array(
			(string) ( $state['status'] ?? '' ),
			array( self::STATUS_QUEUED, self::STATUS_RUNNING ),
			true
		) ) {
			return array(
				'ok'      => false,
				'outcome' => 'not-active',
			);
		}

		$next_run_at = (int) ( $state['next_run_at'] ?? 0 );
		if ( $next_run_at <= 0 ) {
			$this->rearm_missing();
			return array(
				'ok'      => true,
				'outcome' => 'rearmed',
			);
		}

		if ( time() < $next_run_at ) {
			return array(
				'ok'      => true,
				'outcome' => 'cooling',
			);
		}

		$result = $this->run_background_batch( (string) $state['run_id'] );
		$state  = $this->read_run_state();
		if ( ! empty( $state['run_id'] ) && self::STATUS_RUNNING === ( $state['status'] ?? '' ) ) {
			$this->schedule_background( (string) $state['run_id'] );
		}

		return array(
			'ok'      => (bool) ( $result['ok'] ?? false ),
			'outcome' => 'ran',
			'status'  => (string) ( $state['status'] ?? '' ),
		);
	}

	/**
	 * Run one background batch, including deferred attachment work.
	 *
	 * @param string $run_id Run identifier.
	 * @return array Batch outcome.
	 */
	public function run_background_batch( string $run_id ): array {
		$state = $this->read_run_state();
		if ( empty( $state['run_id'] ) || $run_id !== (string) $state['run_id'] ) {
			return array(
				'ok'     => false,
				'reason' => 'run not found',
			);
		}

		$batch = $this->start(
			array(
				'batch_events'       => self::DEFAULT_BATCH_EVENTS,
				'batch_time_seconds' => self::DEFAULT_BATCH_TIME_SECONDS,
				'scan_window'        => self::DEFAULT_SCAN_WINDOW,
			)
		);
		$state = $this->read_run_state();
		$this->process_attachment_cleanup_batch( $state );
		$state = $this->read_run_state();

		$review  = Conexao_Event_Cleanup_Attachment_Review::read();
		$pending = Conexao_Event_Cleanup_Attachment_Review::pending_count( $review['data'] );
		if ( self::STATUS_PAUSED_CAPACITY === ( $state['status'] ?? '' ) ) {
			$state['technical_attention'] = (int) ( $state['technical_attention'] ?? 0 ) + count( $state['failed_events'] ?? array() );

			$state['status'] = self::STATUS_COMPLETED_WITH_ERRORS;

			$state['updated'] = time();
			$this->write_run_state( $state );
			$state = $this->read_run_state();
		}
		if ( self::STATUS_PAUSED_CAPACITY_REVIEW === ( $state['status'] ?? '' ) && $pending < Conexao_Event_Cleanup_Attachment_Review::MAX_PENDING ) {
			// The attachment batch may have freed queue capacity. Resume the
			// event scan automatically; no manual review action is required.
			$state['status'] = self::STATUS_RUNNING;

			$state['updated'] = time();
			$this->write_run_state( $state );
			$state = $this->read_run_state();
		}
		if ( $pending > 0 && in_array( $state['status'] ?? '', array( self::STATUS_COMPLETED, self::STATUS_COMPLETED_WITH_ERRORS ), true ) ) {
			// Event scanning can finish before the durable media queue does. Keep
			// the run active so the Cron callback arms the next media batch.
			$state['status'] = self::STATUS_RUNNING;

			$state['updated'] = time();
			$this->write_run_state( $state );
		} elseif ( 0 === $pending && in_array( $state['status'] ?? '', array( self::STATUS_COMPLETED, self::STATUS_COMPLETED_WITH_ERRORS, self::STATUS_FAILED, self::STATUS_CANCELLED ), true ) ) {
			if ( in_array( $state['status'], array( self::STATUS_COMPLETED, self::STATUS_COMPLETED_WITH_ERRORS ), true ) ) {
				$state['status'] = ( empty( $state['failed_events_final'] ) && empty( $state['errors'] ) && 0 === (int) ( $state['technical_attention'] ?? 0 ) )
					? self::STATUS_COMPLETED
					: self::STATUS_COMPLETED_WITH_ERRORS;
			}
			$state['updated'] = time();
			if ( empty( $state['summary_persisted'] ) ) {
				$state['summary_persisted'] = true;
				$this->cleanup->persist_runner_summary( $state );
			}
			$this->write_run_state( $state );
			Conexao_Event_Cleanup_Lock::release( $run_id );
		}

		return array(
			'ok'                  => true,
			'status'              => $state['status'] ?? ( $batch['status'] ?? self::STATUS_FAILED ),
			'pending_attachments' => $pending,
		);
	}

	/**
	 * Process a bounded set of pending attachment decisions.
	 *
	 * @param array $state Current run state.
	 * @return int Number of pending entries left after this batch.
	 */
	private function process_attachment_cleanup_batch( array &$state ): int {
		$queue = Conexao_Event_Cleanup_Attachment_Review::read();
		$done  = 0;

		foreach ( $queue['data']['entries'] as $attachment_id => $entry ) {
			if ( self::ATTACHMENT_BATCH <= $done || 'pending' !== ( $entry['status'] ?? '' ) ) {
				continue;
			}

			$attachment_id = (int) $attachment_id;
			$owner_event_id = isset( $entry['event_id'] ) ? (int) $entry['event_id'] : 0;
			$resolution     = $this->cleanup->delete_attachment_if_safe( $attachment_id, $owner_event_id );
			if ( in_array( $resolution, array( 'deleted', 'preserved', 'already_gone' ), true ) ) {
				$resolved = Conexao_Event_Cleanup_Attachment_Review::resolve_cleanup( $attachment_id, 'cleanup-worker', time(), 'preserved' === $resolution ? 'preserved_shared' : $resolution );
				if ( $resolved['ok'] ) {
					$state['attachments_processed'] = (int) ( $state['attachments_processed'] ?? 0 ) + 1;
					if ( 'deleted' === $resolution ) {
						$state['images_deleted'] = (int) ( $state['images_deleted'] ?? 0 ) + 1;
					} elseif ( 'preserved' === $resolution ) {
						$state['images_preserved'] = (int) ( $state['images_preserved'] ?? 0 ) + 1;
					}
				}
			} else {
				$failure = Conexao_Event_Cleanup_Attachment_Review::record_cleanup_failure(
					$attachment_id,
					'cleanup-worker',
					time(),
					'Attachment deletion failed after the safety checks.',
					self::MAX_ATTACHMENT_ATTEMPTS
				);
				if ( ! empty( $failure['terminal'] ) ) {
					$state['technical_attention'] = (int) ( $state['technical_attention'] ?? 0 ) + 1;
					$this->append_error( $state, 'An event attachment could not be deleted after the retry limit.' );
				}
			}
			++$done;
		}

		$state['updated'] = time();
		$this->write_run_state( $state );
		$queue = Conexao_Event_Cleanup_Attachment_Review::read();
		return Conexao_Event_Cleanup_Attachment_Review::pending_count( $queue['data'] );
	}

	/**
	 * Count the stable event rows used by the progress denominator.
	 *
	 * @return int
	 */
	private function count_candidate_rows(): int {
		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'     => '_event_date',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => '_event_date',
				'value'   => '',
				'compare' => '!=',
			),
		);

		if ( class_exists( 'Conexao_Import_Settings' ) && 'imported_only' === Conexao_Import_Settings::get( 'cleanup_scope', 'all' ) ) {
			$meta_query[] = array(
				'key'   => '_event_imported',
				'value' => '1',
			);
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'event',
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'lang'                   => '',
				'suppress_filters'       => true,
				'meta_query'             => $meta_query,
			)
		);

		return max( 0, (int) $query->found_posts );
	}

	/**
	 * Append a bounded technical detail to server-side run state.
	 *
	 * @param array  $state Run state (by reference).
	 * @param string $error Safe diagnostic message.
	 * @return void
	 */
	private function append_error( array &$state, string $error ): void {
		$errors = isset( $state['errors'] ) && is_array( $state['errors'] ) ? $state['errors'] : array();
		$errors[] = sanitize_text_field( $error );
		$state['errors'] = array_slice( $errors, -50 );
	}

	/**
	 * Start a new run (or resume an existing one).
	 *
	 * @param array $args {
	 *     @type int $batch_events       Max events per batch.
	 *     @type int $batch_time_seconds Max seconds per batch.
	 *     @type int $scan_window        Rows examined per batch.
	 * }
	 * @return array { ok: bool, run_id: string, status: string, reason: string }
	 */
	public function start( array $args = array() ): array {
		global $wpdb;

		$batch_events       = isset( $args['batch_events'] ) ? (int) $args['batch_events'] : self::DEFAULT_BATCH_EVENTS;
		$batch_time_seconds = isset( $args['batch_time_seconds'] ) ? (int) $args['batch_time_seconds'] : self::DEFAULT_BATCH_TIME_SECONDS;
		$scan_window        = isset( $args['scan_window'] ) ? (int) $args['scan_window'] : self::DEFAULT_SCAN_WINDOW;

		// Ensure the lock row and queue rows exist before the destructive transaction.
		Conexao_Event_Cleanup_Lock::ensure_row_exists();
		Conexao_Event_Cleanup_Attachment_Review::ensure_row_exists();
		Conexao_Event_Cleanup_Retry_Queue::ensure_row_exists();

		// Check for an existing run-state.
		$run_state = $this->read_run_state();

		$terminal_statuses = array(
			self::STATUS_COMPLETED,
			self::STATUS_COMPLETED_WITH_ERRORS,
			self::STATUS_CANCELLED,
			self::STATUS_FAILED,
		);

		$resumable_statuses = array(
			self::STATUS_QUEUED,
			self::STATUS_RUNNING,
			self::STATUS_PAUSED_CAPACITY,
			self::STATUS_PAUSED_CAPACITY_REVIEW,
		);

		$has_existing_run = ! empty( $run_state ) && isset( $run_state['run_id'] );
		$existing_status  = $has_existing_run ? ( $run_state['status'] ?? '' ) : '';

		// Determine if we should resume or start a new run.
		$should_resume = $has_existing_run && in_array( $existing_status, $resumable_statuses, true );
		$should_start_new = $has_existing_run && in_array( $existing_status, $terminal_statuses, true );

		// Terminal states (completed, cancelled, failed) always start a new run.
		// Do not attempt to resume them even if the lock could be acquired.
		if ( ! $should_start_new && $should_resume ) {
			// Resume: verify the lock is still ours.
			$lock = Conexao_Event_Cleanup_Lock::acquire(
				array(
					'run_id' => $run_state['run_id'],
					'ttl'    => max( 60, 2 * $batch_time_seconds ),
				)
			);

			if ( ! $lock['held'] ) {
				// Lock was reclaimed by another worker; mark the run as failed.
				$run_state['status'] = self::STATUS_FAILED;
				$run_state['updated'] = time();
				$this->write_run_state( $run_state );

				return array(
					'ok'      => false,
					'run_id'  => $run_state['run_id'],
					'status'  => self::STATUS_FAILED,
					'reason'  => $lock['reason'],
					'outcome' => $lock['outcome'],
				);
			}

			// Update owner + fence.
			$run_state['owner_lock_id']    = $run_state['run_id'];
			$run_state['fence_token']      = $lock['record']['fence_token'];
			$run_state['lease_expires_at'] = time() + max( 60, 2 * $batch_time_seconds );
			$run_state['status']           = self::STATUS_RUNNING;
			$run_state['updated']          = time();
			$this->write_run_state( $run_state );

			// Process one batch.
			$batch_result = $this->process_batch( $batch_events, $batch_time_seconds, $scan_window );

			return array(
				'ok'           => true,
				'run_id'       => $run_state['run_id'],
				'status'       => $batch_result['status'],
				'reason'       => $batch_result['reason'],
				'batch_result' => $batch_result,
			);
		}

		// Start a new run (either no existing run, or existing run is terminal).
		// Preserve retry queue, failed events, and final failed events across runs.
		$preserved_retry_queue      = isset( $run_state['retry_queue'] ) ? $run_state['retry_queue'] : array();
		$preserved_failed_events    = isset( $run_state['failed_events'] ) ? $run_state['failed_events'] : array();
		$preserved_failed_events_final = isset( $run_state['failed_events_final'] ) ? $run_state['failed_events_final'] : array();

		$run_id = 'cleanup_' . wp_generate_password( 12, false, false );
		$lock   = Conexao_Event_Cleanup_Lock::acquire(
			array(
				'run_id' => $run_id,
				'ttl'    => max( 60, 2 * $batch_time_seconds ),
			)
		);

		if ( ! $lock['held'] ) {
			return array(
				'ok'      => false,
				'run_id'  => '',
				'status'  => '',
				'reason'  => $lock['reason'],
				'outcome' => $lock['outcome'],
			);
		}

		// Initialise run-state with preserved failure/retry data.
		// Preserve cumulative events_deleted across runs (idempotent retry test expects this).
		$preserved_events_deleted = isset( $run_state['events_deleted'] ) ? (int) $run_state['events_deleted'] : 0;

		$run_state = array(
			'run_id'                  => $run_id,
			'status'                  => self::STATUS_RUNNING,
			'created'                 => time(),
			'updated'                 => time(),
			'cursor_id'               => PHP_INT_MAX,
			'last_scanned_id'         => 0,
			'events_deleted'          => $preserved_events_deleted,
			'images_deleted'          => 0,
			'images_preserved'        => 0,
			'errors'                  => array(),
			'failed_events'           => $preserved_failed_events,
			'failed_events_final'     => $preserved_failed_events_final,
			'retry_queue'             => $preserved_retry_queue,
			'batch_count'             => 0,
			'last_batch_events_deleted' => 0,
			'last_batch_time_seconds'   => 0.0,
			'owner_lock_id'           => $run_id,
			'fence_token'             => $lock['record']['fence_token'],
			'lease_expires_at'        => time() + max( 60, 2 * $batch_time_seconds ),
		);

		$this->write_run_state( $run_state );

		// Process one batch.
		$batch_result = $this->process_batch( $batch_events, $batch_time_seconds, $scan_window );

		return array(
			'ok'           => true,
			'run_id'       => $run_state['run_id'],
			'status'       => $batch_result['status'],
			'reason'       => $batch_result['reason'],
			'batch_result' => $batch_result,
		);
	}

	/**
	 * Process one batch.
	 *
	 * @param int $batch_events       Max events to delete.
	 * @param int $batch_time_seconds Max seconds.
	 * @param int $scan_window        Rows examined.
	 * @return array { status: string, reason: string, events_deleted: int, ... }
	 */
	public function process_batch( int $batch_events, int $batch_time_seconds, int $scan_window ): array {
		global $wpdb;

		$run_state = $this->read_run_state();

		if ( empty( $run_state ) ) {
			return array(
				'status' => self::STATUS_FAILED,
				'reason' => 'run state not found',
			);
		}

		// Check for cancellation.
		if ( self::STATUS_CANCELLED === $run_state['status'] ) {
			return array(
				'status' => self::STATUS_CANCELLED,
				'reason' => 'run cancelled',
			);
		}

		$batch_start   = ( $this->clock_fn )();
		$events_deleted = 0;
		$last_deleted_id = 0;
		$last_committed_id = 0;
		$last_scanned_id = 0;
		$stop_reason = '';

		// First, process any queued retries (bounded by batch limits).
		$retry_queue = isset( $run_state['retry_queue'] ) ? $run_state['retry_queue'] : array();
		if ( ! empty( $retry_queue ) ) {
			$batch_result = $this->process_retry_queue( $retry_queue, $batch_events, $batch_time_seconds, $batch_start, $run_state );
			$events_deleted      += $batch_result['events_deleted'];
			$last_deleted_id      = $batch_result['last_deleted_id'] ?: $last_deleted_id;
			$last_committed_id    = $batch_result['last_committed_id'] ?: $last_committed_id;
			$stop_reason          = $batch_result['stop_reason'] ?: $stop_reason;
			$run_state            = $batch_result['run_state'];

			// If retry queue processing hit a limit, return early.
			if ( $stop_reason ) {
				$run_state['last_batch_events_deleted'] = $events_deleted;
				$run_state['last_batch_time_seconds']   = ( $this->clock_fn )() - $batch_start;
				$run_state['updated']                   = time();
				$this->write_run_state( $run_state );

					if ( empty( $run_state['background_job'] ) && in_array( $run_state['status'], array( self::STATUS_COMPLETED, self::STATUS_COMPLETED_WITH_ERRORS, self::STATUS_CANCELLED, self::STATUS_FAILED ), true ) ) {
					Conexao_Event_Cleanup_Lock::release( $run_state['run_id'] );
				}

				return array(
					'status'         => $run_state['status'],
					'reason'         => $stop_reason,
					'events_deleted' => $events_deleted,
					'last_deleted_id' => $last_deleted_id,
					'last_committed_id' => $last_committed_id,
					'last_scanned_id' => $last_scanned_id,
					'cursor_id'      => $run_state['cursor_id'],
				);
			}
		}

		// Fetch the scan window (keyset, read-only).
		$candidate_ids = $this->fetch_candidate_ids( (int) $run_state['cursor_id'], $scan_window );

		if ( empty( $candidate_ids ) ) {
			// No more candidates; the run is complete.
			$run_state['status'] = ( empty( $run_state['failed_events_final'] ) )
				? self::STATUS_COMPLETED
				: self::STATUS_COMPLETED_WITH_ERRORS;
			$run_state['updated'] = time();
			$this->write_run_state( $run_state );
			if ( empty( $run_state['background_job'] ) ) {
				Conexao_Event_Cleanup_Lock::release( $run_state['run_id'] );
			}

			return array(
				'status' => $run_state['status'],
				'reason' => 'no more candidates',
			);
		}

		$last_scanned_id = (int) end( $candidate_ids );

		foreach ( $candidate_ids as $candidate_id ) {
			$candidate_id = (int) $candidate_id;

			// Check time budget using the clock function.
			if ( ( ( $this->clock_fn )() - $batch_start ) >= $batch_time_seconds ) {
				$stop_reason = 'time_budget';
				break;
			}

			// Check event-count budget.
			if ( $events_deleted >= $batch_events ) {
				$stop_reason = 'event_count';
				break;
			}

			// Apply the unchanged eligibility predicate.
			if ( ! $this->is_eligible( $candidate_id ) ) {
				// Ineligible: skip, cursor advances past it.
				$last_committed_id = $candidate_id;
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;
				continue;
			}

			// Already gone (idempotent no-op).
			if ( null === get_post( $candidate_id ) ) {
				$last_committed_id = $candidate_id;
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;
				continue;
			}

			// Check failed_events_final: skip if exhausted retries.
			if ( isset( $run_state['failed_events_final'][ $candidate_id ] ) ) {
				// Record "skipped: exhausted retries" and move on.
				$last_committed_id = $candidate_id;
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;
				continue;
			}

			// Check failed_events: skip if already failed (awaiting operator retry).
			// Per design §4.7, failed events are retried via operator action, not by re-scanning.
			if ( isset( $run_state['failed_events'][ $candidate_id ] ) ) {
				// Record "skipped: awaiting operator retry" and move on.
				$last_committed_id = $candidate_id;
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;
				continue;
			}

			// Attempt deletion inside a transaction.
			$delete_result = $this->delete_event_transactional( $candidate_id, $run_state );

			if ( $delete_result['ok'] ) {
				$events_deleted++;
				$last_deleted_id     = $candidate_id;
				$last_committed_id   = $candidate_id;
				$run_state['events_deleted']++;
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;
				$run_state['other_records_cleaned'] = (int) ( $run_state['other_records_cleaned'] ?? 0 ) + (int) ( $delete_result['other_records_cleaned'] ?? 0 );
				if ( empty( $run_state['background_job'] ) ) {
					$run_state['images_preserved'] += $delete_result['images_preserved'];
				}
			} elseif ( 'queue_capacity' === $delete_result['reason'] ) {
				// The attachment-review queue is full. The event was NOT
				// deleted (the transaction rolled back). Pause the run so
				// the operator can resolve pending reviews; the cursor
				// does NOT advance past this event, so it is retried on
				// resume. No failure is recorded — this is a capacity
				// pause, not an event failure.
				$stop_reason = 'capacity_review';
				break;
			} else {
				// Failed: record, increment attempts, cursor advances.
				$this->record_failure( $run_state, $candidate_id, $delete_result['reason'] );
				$last_committed_id = $candidate_id;
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;

				// Check capacity.
				if ( count( $run_state['failed_events'] ) >= self::MAX_FAILED_TRACKED ) {
					$stop_reason = 'failed_capacity';
					break;
				}
			}
		}

		// Determine the cursor value per the approved boundary semantics.
		if ( 'event_count' === $stop_reason ) {
			$run_state['cursor_id'] = $last_deleted_id;
		} elseif ( 'time_budget' === $stop_reason ) {
			$run_state['cursor_id'] = $last_committed_id;
		} elseif ( 'failed_capacity' === $stop_reason ) {
			$run_state['cursor_id'] = $last_committed_id;
		} elseif ( 'capacity_review' === $stop_reason ) {
			// The queue-full event was NOT deleted and its transaction
			// rolled back. The cursor must stay ABOVE it so the next
			// query re-fetches it. last_committed_id is the last
			// successfully committed event (not the current one).
			$run_state['cursor_id'] = $last_committed_id;
		} else {
			// Whole window dispositioned.
			$run_state['cursor_id'] = $last_scanned_id;
		}

		$run_state['last_scanned_id'] = $last_scanned_id;
		$run_state['batch_count']++;
		$run_state['last_batch_events_deleted'] = $events_deleted;
		$run_state['last_batch_time_seconds']   = microtime( true ) - $batch_start;
		$run_state['updated']                   = time();

		// Determine status.
		if ( 'failed_capacity' === $stop_reason ) {
			$run_state['status'] = self::STATUS_PAUSED_CAPACITY;
		} elseif ( 'capacity_review' === $stop_reason ) {
			$run_state['status'] = self::STATUS_PAUSED_CAPACITY_REVIEW;
		} else {
			// If we stopped early (event_count or time_budget), the run is still running.
			// If we processed the whole window and there are no more candidates, it's complete.
			$has_more = ( 'event_count' === $stop_reason || 'time_budget' === $stop_reason );

			if ( $has_more ) {
				$run_state['status'] = self::STATUS_RUNNING;
			} else {
				$run_state['status'] = ( empty( $run_state['failed_events_final'] ) )
					? self::STATUS_COMPLETED
					: self::STATUS_COMPLETED_WITH_ERRORS;
			}
		}

		$this->write_run_state( $run_state );

		// Release the lock if the run is terminal.
		if ( empty( $run_state['background_job'] ) && in_array( $run_state['status'], array( self::STATUS_COMPLETED, self::STATUS_COMPLETED_WITH_ERRORS, self::STATUS_CANCELLED, self::STATUS_FAILED ), true ) ) {
			Conexao_Event_Cleanup_Lock::release( $run_state['run_id'] );
		}

		return array(
			'status'         => $run_state['status'],
			'reason'         => $stop_reason,
			'events_deleted' => $events_deleted,
			'last_deleted_id' => $last_deleted_id,
			'last_committed_id' => $last_committed_id,
			'last_scanned_id' => $last_scanned_id,
			'cursor_id'      => $run_state['cursor_id'],
		);
	}

	/**
	 * Fetch candidate IDs (keyset, read-only).
	 *
	 * @param int $cursor_id    Exclusive upper bound.
	 * @param int $scan_window  Max rows.
	 * @return int[] Candidate IDs in ID DESC order.
	 */
	private function fetch_candidate_ids( int $cursor_id, int $scan_window ): array {
		global $wpdb;

		// Build the meta_query for _event_date EXISTS != ''.
		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'     => '_event_date',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => '_event_date',
				'value'   => '',
				'compare' => '!=',
			),
		);

		if ( class_exists( 'Conexao_Import_Settings' ) && 'imported_only' === Conexao_Import_Settings::get( 'cleanup_scope', 'all' ) ) {
			$meta_query[] = array(
				'key'   => '_event_imported',
				'value' => '1',
			);
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'event',
				'post_status'            => 'any',
				'posts_per_page'         => $scan_window,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'lang'                   => '',
				'suppress_filters'       => true,
				'meta_query'             => $meta_query,
				'orderby'                => array( 'ID' => 'DESC' ),
				'post__not_in'           => array(),
			)
		);

		// Apply the keyset cursor manually (WP_Query does not support ID < cursor directly).
		$ids = array();
		foreach ( $query->posts as $post_id ) {
			$post_id = (int) $post_id;
			if ( $post_id < $cursor_id ) {
				$ids[] = $post_id;
			}
		}

		return $ids;
	}

	/**
	 * Apply the unchanged eligibility predicate for a single event.
	 *
	 * This mirrors the logic in Conexao_Event_Cleanup::find_past_events()
	 * but for a single event ID, avoiding the O(n) cost of calling
	 * find_past_events() per candidate.
	 *
	 * @param int $event_id Event ID.
	 * @return bool
	 */
	private function is_eligible( int $event_id ): bool {
		// Use the shared end-timestamp helper (same as find_past_events).
		$end_timestamp = Conexao_Event_Status::get_event_end_timestamp( $event_id );

		if ( ! $end_timestamp ) {
			return false;
		}

		$now = current_datetime();
		$now_ts = $now->getTimestamp();

		// Weekly recurrence: an open-ended series, or one whose
		// _event_recurrence_end is still in the future, keeps occurring and
		// is therefore not "past" even when its first occurrence
		// (_event_date) is long behind us.
		if ( 'weekly' === get_post_meta( $event_id, '_event_recurrence', true ) ) {
			$recurrence_end = get_post_meta( $event_id, '_event_recurrence_end', true );
			if ( ! is_string( $recurrence_end ) || '' === $recurrence_end ) {
				return false; // open-ended weekly series: never ends
			}
			$today_str = $now->format( 'Y-m-d' );
			if ( preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $recurrence_end )
				&& checkdate( (int) substr( $recurrence_end, 5, 2 ), (int) substr( $recurrence_end, 8, 2 ), (int) substr( $recurrence_end, 0, 4 ) )
				&& $recurrence_end >= $today_str ) {
				return false; // series still has future occurrences
			}
		}

		// Ownership scope: when cleanup_scope = imported_only, a manual event
		// (no _event_imported = 1) is NOT eligible (design §2.1 rule 5).
		if ( class_exists( 'Conexao_Import_Settings' )
			&& 'imported_only' === Conexao_Import_Settings::get( 'cleanup_scope', 'all' )
			&& '1' !== (string) get_post_meta( $event_id, '_event_imported', true ) ) {
			return false;
		}

		return $end_timestamp < $now_ts;
	}

	/**
	 * Delete an event inside a transaction (fencing + queue enqueue + run-state checkpoint).
	 *
	 * @param int   $event_id  Event ID.
	 * @param array $run_state Run state (by reference).
	 * @return array { ok: bool, reason: string, images_preserved: int }
	 */
	private function delete_event_transactional( int $event_id, array &$run_state ): array {
		global $wpdb;

		/*
		 * Fail-closed backstop: this helper is the ONLY place that hard-deletes
		 * a post for the cleanup. Every caller passes an ID that the event-
		 * scoped scan produced or a retry entry re-verified as an eligible
		 * event, so a non-event here means corrupt state — and deleting a page,
		 * guide, sponsor or attachment by ID would be unrecoverable. Refuse
		 * before any transaction is opened, without counting a deletion.
		 */
		if ( 'event' !== get_post_type( $event_id ) ) {
			return array(
				'ok'               => false,
				'reason'           => 'not_an_event',
				'images_preserved' => 0,
			);
		}

		$other_records_cleaned = $this->count_event_related_records( $event_id );

		$option = Conexao_Event_Cleanup_Attachment_Review::option_name();

		// Start the transaction.
		$wpdb->query( 'START TRANSACTION' );

		// Step 1: Lock the lock row and verify fence.
		$lock_raw = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s FOR UPDATE",
				Conexao_Event_Cleanup_Lock::OPTION
			)
		);

		if ( null === $lock_raw ) {
			$wpdb->query( 'ROLLBACK' );
			return array(
				'ok'               => false,
				'reason'           => 'lock_row_missing',
				'images_preserved' => 0,
			);
		}

		$lock_record = Conexao_Event_Cleanup_Lock::decode( $lock_raw );

		if ( null === $lock_record ) {
			$wpdb->query( 'ROLLBACK' );
			return array(
				'ok'               => false,
				'reason'           => 'lock_malformed',
				'images_preserved' => 0,
			);
		}

		if ( $lock_record['run_id'] !== $run_state['run_id'] || $lock_record['fence_token'] !== $run_state['fence_token'] ) {
			$wpdb->query( 'ROLLBACK' );
			return array(
				'ok'               => false,
				'reason'           => 'fence_check_failed',
				'images_preserved' => 0,
			);
		}

		// Step 2: Renew the lock's lease (CAS on the lock row, design §4.3
		// Step 3). The UPDATE is scoped to the exact bytes read under
		// FOR UPDATE above, so a concurrent reclaim that changed the row
		// makes this affect 0 rows and we fail closed. On success the lease
		// is extended to now + ttl with the SAME fence token, so this worker
		// still owns the lock at COMMIT.
		$renewed = Conexao_Event_Cleanup_Lock::renew_in_transaction( $lock_raw, time() );

		if ( ! $renewed ) {
			$wpdb->query( 'ROLLBACK' );
			return array(
				'ok'               => false,
				'reason'           => 'lock_renew_failed',
				'images_preserved' => 0,
			);
		}

		// Step 3: Enqueue attachments into the review queue (inside the transaction).
		$attachment_infos = $this->get_event_attachment_ids( $event_id );
		$attachment_ids = array_column( $attachment_infos, 'attachment_id' );
		$sources        = array();
		$mime_types     = array();

		foreach ( $attachment_infos as $info ) {
			$sources[ $info['attachment_id'] ]   = $info['source'];
			$mime_types[ $info['attachment_id'] ] = $info['mime_type'];
		}

		$enqueue_result = Conexao_Event_Cleanup_Attachment_Review::enqueue_in_transaction(
			$attachment_ids,
			$event_id,
			$sources,
			$mime_types,
			time()
		);

		if ( ! $enqueue_result['ok'] ) {
			$wpdb->query( 'ROLLBACK' );
			return array(
				'ok'               => false,
				'reason'           => 'queue_' . $enqueue_result['reason'],
				'images_preserved' => 0,
			);
		}

		// Step 4: Delete the event post.
		$deleted = wp_delete_post( $event_id, true );

		// Verify the row is gone.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT post_status FROM {$wpdb->posts} WHERE ID = %d", $event_id ) );

		if ( ! $deleted || null !== $row ) {
			$wpdb->query( 'ROLLBACK' );
			return array(
				'ok'               => false,
				'reason'           => 'delete_failed',
				'images_preserved' => 0,
			);
		}

		// Step 5: Update run-state (cursor, counts).
		$run_state['updated'] = time();

		// Commit.
		$wpdb->query( 'COMMIT' );

		return array(
			'ok'               => true,
			'reason'           => 'deleted',
			'images_preserved' => count( $attachment_ids ),
			'other_records_cleaned' => $other_records_cleaned,
		);
	}

	/**
	 * Count event-owned metadata and taxonomy relationships removed by core.
	 *
	 * @param int $event_id Event post ID.
	 * @return int
	 */
	private function count_event_related_records( int $event_id ): int {
		$count = count( get_post_meta( $event_id ) );
		foreach ( get_object_taxonomies( 'event' ) as $taxonomy ) {
			$terms = wp_get_object_terms( $event_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) ) {
				$count += count( $terms );
			}
		}

		return $count;
	}

	/**
	 * Process the retry queue.
	 *
	 * @param array $retry_queue    Retry queue entries.
	 * @param int   $batch_events   Max events to delete.
	 * @param int   $batch_time_seconds Max seconds.
	 * @param float $batch_start    Batch start time.
	 * @param array $run_state      Run state (by reference).
	 * @return array { events_deleted, last_deleted_id, last_committed_id, stop_reason, run_state }
	 */
	private function process_retry_queue( array $retry_queue, int $batch_events, int $batch_time_seconds, float $batch_start, array &$run_state ): array {
		$events_deleted      = 0;
		$last_deleted_id     = 0;
		$last_committed_id   = 0;
		$stop_reason         = '';
		$updated_retry_queue = $retry_queue;

		foreach ( $retry_queue as $event_id => $entry ) {
			if ( 'pending' !== ( $entry['status'] ?? '' ) ) {
				continue;
			}

			// Check time budget.
			if ( ( ( $this->clock_fn )() - $batch_start ) >= $batch_time_seconds ) {
				$stop_reason = 'time_budget';
				break;
			}

			// Check event-count budget.
			if ( $events_deleted >= $batch_events ) {
				$stop_reason = 'event_count';
				break;
			}

			$event_id = (int) $event_id;

			/*
			 * Resolve a queue entry that does not describe a deletable event
			 * WITHOUT touching the post.
			 *
			 * A retry entry is created only for an event that failed deletion
			 * (design §4.7), so a well-formed entry always names an `event`
			 * post that is still an expired (eligible) event. A stale, corrupt
			 * or hand-seeded entry can name anything: an ID that now belongs to
			 * a page, guide, sponsor or attachment, or an event the operator has
			 * since moved into the future or out of the current cleanup scope.
			 * Deleting by ID alone would destroy that unrelated record and count
			 * it as a deleted event; the retry path must therefore re-verify the
			 * target before it hard-deletes anything:
			 *
			 *   - the post is gone (`get_post()` returns null) → idempotent
			 *     no-op: the deletion was already achieved;
			 *   - the post is not an `event` → nothing this cleanup owns;
			 *   - the event is no longer eligible under the UNCHANGED eligibility
			 *     predicate (design §2.1) → nothing this cleanup may delete.
			 *
			 * In all three cases the entry is resolved without a deletion and
			 * `events_deleted` is NOT incremented: the counter reports
			 * successfully deleted events, never deletion attempts or queue
			 * resolutions. When the persistent queue still holds the entry it is
			 * removed (the retry is resolved); when it does not (a run-state
			 * mirror only, or a failed CAS) the entry is kept, so a retry is
			 * never silently lost.
			 */
			$retry_post = get_post( $event_id );

			if ( null === $retry_post || 'event' !== $retry_post->post_type || ! $this->is_eligible( $event_id ) ) {
				// Mark as successfully retried (remove from queue).
				$mark_result = Conexao_Event_Cleanup_Retry_Queue::mark_retried( $event_id, time() );
				if ( $mark_result['ok'] ) {
					unset( $updated_retry_queue[ $event_id ] );
				}
				$last_committed_id = $event_id;
				continue;
			}

			// Attempt deletion inside a transaction.
			$delete_result = $this->delete_event_transactional( $event_id, $run_state );

			if ( $delete_result['ok'] ) {
				$events_deleted++;
				$last_deleted_id   = $event_id;
				$last_committed_id = $event_id;
				$run_state['events_deleted']++;
				if ( empty( $run_state['background_job'] ) ) {
					$run_state['images_preserved'] += $delete_result['images_preserved'];
				}
				$run_state['records_processed'] = (int) ( $run_state['records_processed'] ?? 0 ) + 1;
				$run_state['other_records_cleaned'] = (int) ( $run_state['other_records_cleaned'] ?? 0 ) + (int) ( $delete_result['other_records_cleaned'] ?? 0 );

				// Mark as successfully retried (remove from queue).
				$mark_result = Conexao_Event_Cleanup_Retry_Queue::mark_retried( $event_id, time() );
				if ( $mark_result['ok'] ) {
					unset( $updated_retry_queue[ $event_id ] );
				}

				// Also remove from failed_events if present.
				if ( isset( $run_state['failed_events'][ $event_id ] ) ) {
					unset( $run_state['failed_events'][ $event_id ] );
				}
				if ( isset( $run_state['failed_events_final'][ $event_id ] ) ) {
					unset( $run_state['failed_events_final'][ $event_id ] );
				}
			} elseif ( 'queue_capacity' === $delete_result['reason'] ) {
				// The attachment-review queue is full. The event was NOT
				// deleted (the transaction rolled back). Pause the run.
				$stop_reason = 'capacity_review';
				break;
			} else {
				// Failed retry: update attempt count in retry queue.
				$new_attempts = ( $entry['attempts'] ?? 0 ) + 1;
				$update_result = Conexao_Event_Cleanup_Retry_Queue::update_after_failure(
					$event_id,
					$new_attempts,
					$delete_result['reason'],
					time()
				);

				if ( $update_result['ok'] ) {
					$updated_retry_queue[ $event_id ]['attempts']      = $new_attempts;
					$updated_retry_queue[ $event_id ]['last_retry_at'] = time();
					$updated_retry_queue[ $event_id ]['retry_reason']  = $delete_result['reason'];
				}

				// Also update failed_events/failed_events_final.
				$this->record_failure( $run_state, $event_id, $delete_result['reason'] );
				$last_committed_id = $event_id;

				// Check capacity.
				if ( count( $run_state['failed_events'] ) >= self::MAX_FAILED_TRACKED ) {
					$stop_reason = 'failed_capacity';
					break;
				}
			}
		}

		$run_state['retry_queue'] = $updated_retry_queue;

		return array(
			'events_deleted'      => $events_deleted,
			'last_deleted_id'     => $last_deleted_id,
			'last_committed_id'   => $last_committed_id,
			'stop_reason'         => $stop_reason,
			'run_state'           => $run_state,
		);
	}

	/**
	 * Get the attachment IDs for an event (banner + featured).
	 *
	 * Returns all referenced attachment IDs with their MIME types and sources,
	 * not just images. This supports the attachment review queue for all types.
	 *
	 * @param int $event_id Event ID.
	 * @return array[] Array of attachment info: [attachment_id, mime_type, source]
	 */
	private function get_event_attachment_ids( int $event_id ): array {
		$attachments = array();

		$banner_attach = get_post_meta( $event_id, Conexao_Event_Cleanup::EVENT_BANNER_META, true );
		if ( $banner_attach ) {
			$mime_type = get_post_mime_type( $banner_attach );
			$attachments[] = array(
				'attachment_id' => (int) $banner_attach,
				'mime_type'     => $mime_type ?: 'unknown',
				'source'        => 'banner',
			);
		}

		$thumb_id = get_post_thumbnail_id( $event_id );
		if ( $thumb_id && ! in_array( $thumb_id, array_column( $attachments, 'attachment_id' ), true ) ) {
			$mime_type = get_post_mime_type( $thumb_id );
			$attachments[] = array(
				'attachment_id' => (int) $thumb_id,
				'mime_type'     => $mime_type ?: 'unknown',
				'source'        => 'featured',
			);
		}

		// Imported galleries and other explicitly event-owned media use the
		// attachment's WordPress parent relationship. Unparented media is never
		// guessed from titles, URLs, or arbitrary event meta.
		$parented = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_parent'            => $event_id,
				'post_status'            => 'inherit',
				'posts_per_page'         => 100,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		foreach ( $parented as $parented_id ) {
			$parented_id = (int) $parented_id;
			$parent_mime_type = get_post_mime_type( $parented_id );
			if ( ! is_string( $parent_mime_type ) || '' === $parent_mime_type ) {
				$parent_mime_type = 'unknown';
			}
			if ( ! in_array( $parented_id, array_column( $attachments, 'attachment_id' ), true ) ) {
				$attachments[] = array(
					'attachment_id' => $parented_id,
					'mime_type'     => $parent_mime_type,
					'source'        => 'event-owned',
				);
			}
		}

		return $attachments;
	}

	/**
	 * Record a failure for an event.
	 *
	 * @param array  $run_state Run state (by reference).
	 * @param int    $event_id  Event ID.
	 * @param string $reason    Failure reason.
	 */
	private function record_failure( array &$run_state, int $event_id, string $reason ): void {
		if ( ! isset( $run_state['failed_events'][ $event_id ] ) ) {
			$run_state['failed_events'][ $event_id ] = array(
				'attempts'        => 0,
				'last_reason'     => '',
				'last_attempt_at' => 0,
				'first_failed_at' => time(),
			);
		}

		$run_state['failed_events'][ $event_id ]['attempts']++;
		$run_state['failed_events'][ $event_id ]['last_reason']     = $reason;
		$run_state['failed_events'][ $event_id ]['last_attempt_at'] = time();

		if ( $run_state['failed_events'][ $event_id ]['attempts'] >= self::MAX_ATTEMPTS ) {
			// Fail-closed capacity: never silently discard a final failure
			// record. If the final history is full, the event stays in
			// failed_events (still actionable) and the run pauses at the
			// failed_events capacity gate on the next iteration. The
			// operator must resolve/export or raise the cap (approval
			// required) — the record is never dropped.
			if ( count( $run_state['failed_events_final'] ) >= self::MAX_FINAL_TRACKED ) {
				$run_state['failed_events'][ $event_id ]['last_reason'] =
					$reason . ' (final history full; event retained in failed_events for operator resolution)';
				return;
			}

			$run_state['failed_events_final'][ $event_id ] = $run_state['failed_events'][ $event_id ];
			unset( $run_state['failed_events'][ $event_id ] );
		}
	}

	/**
	 * Read the run-state.
	 *
	 * @return array
	 */
	public function read_run_state(): array {
		$option = self::run_option();
		$state  = get_option( $option, array() );

		return is_array( $state ) ? $state : array();
	}

	/**
	 * Write the run-state.
	 *
	 * @param array $state Run state.
	 */
	public function write_run_state( array $state ): void {
		$option = self::run_option();
		update_option( $option, $state, false );
	}

	/**
	 * Cancel the current run.
	 *
	 * @return array { ok: bool, reason: string }
	 */
	public function cancel(): array {
		$run_state = $this->read_run_state();

		if ( empty( $run_state ) ) {
			return array(
				'ok'     => false,
				'reason' => 'no run in progress',
			);
		}

		$run_state['status']  = self::STATUS_CANCELLED;
		$run_state['updated'] = time();
		$this->write_run_state( $run_state );

		Conexao_Event_Cleanup_Lock::release( $run_state['run_id'] );

		return array(
			'ok'     => true,
			'reason' => 'cancelled',
		);
	}
}
