<?php
/**
 * Event cleanup engine.
 *
 * Manually deletes past events and their exclusively-owned images. The cleanup
 * is conservative: it only deletes media that was imported by the event
 * importer (identified by the _event_source_url attachment meta) and that is
 * no longer used by any other event, page, post, or WordPress content.
 *
 * Cleanup is queued from the admin and executed by the bounded WP-Cron worker;
 * the legacy synchronous entry point remains available to existing tooling.
 *
 * @package Conexao_Event_Importer
 */

defined( 'ABSPATH' ) || exit;

class Conexao_Event_Cleanup {

	/**
	 * Option key storing the last cleanup run summary.
	 *
	 * @var string
	 */
	const STATUS_OPTION = 'conexao_event_cleanup_status';

	/**
	 * Option key storing the cleanup run history.
	 *
	 * @var string
	 */
	const HISTORY_OPTION = 'conexao_event_cleanup_history';

	/**
	 * Prefix of the per-process test store for the status row.
	 *
	 * Only used when the shared test harness is loaded (`CONEXAO_TESTS_ROOT`)
	 * and has established a per-process suffix. Never equal to `STATUS_OPTION`.
	 *
	 * @var string
	 */
	const STATUS_TEST_OPTION_PREFIX = 'conexao_event_cleanup_status__test__';

	/**
	 * Stable legacy AJAX action and nonce identifier for cleanup status.
	 *
	 * This intentionally remains the production status key for compatibility;
	 * test isolation applies only to option reads and writes.
	 *
	 * @return string
	 */
	public static function status_ajax_action(): string {
		return self::STATUS_OPTION;
	}

	/**
	 * Prefix of the per-process test store for the history row.
	 *
	 * @var string
	 */
	const HISTORY_TEST_OPTION_PREFIX = 'conexao_event_cleanup_history__test__';

	/**
	 * Resolve the option name the cleanup status is read from and written to.
	 *
	 * Production (no test harness loaded) resolves `STATUS_OPTION` exactly as
	 * before; a test process resolves its own per-process row. A harness marker
	 * without a valid suffix THROWS rather than falling back to the operator's
	 * row.
	 *
	 * @throws RuntimeException When the harness is loaded without a valid suffix.
	 * @return string Option name.
	 */
	public static function status_option() {
		if ( ! defined( 'CONEXAO_TESTS_ROOT' ) && ! defined( 'CONEXAO_TEST_OPTION_SUFFIX' ) ) {
			return self::STATUS_OPTION;
		}

		$suffix = self::test_option_suffix();

		if ( '' === $suffix ) {
			throw new RuntimeException( 'conexao: operator-store isolation was not established for the cleanup status store.' );
		}

		return self::STATUS_TEST_OPTION_PREFIX . $suffix;
	}

	/**
	 * Resolve the option name the cleanup history is read from and written to.
	 *
	 * @throws RuntimeException When the harness is loaded without a valid suffix.
	 * @return string Option name.
	 */
	public static function history_option() {
		if ( ! defined( 'CONEXAO_TESTS_ROOT' ) && ! defined( 'CONEXAO_TEST_OPTION_SUFFIX' ) ) {
			return self::HISTORY_OPTION;
		}

		$suffix = self::test_option_suffix();

		if ( '' === $suffix ) {
			throw new RuntimeException( 'conexao: operator-store isolation was not established for the cleanup history store.' );
		}

		return self::HISTORY_TEST_OPTION_PREFIX . $suffix;
	}

	/**
	 * Validated per-process test suffix, or '' when absent/malformed.
	 *
	 * @return string
	 */
	protected static function test_option_suffix() {
		if ( ! defined( 'CONEXAO_TEST_OPTION_SUFFIX' ) ) {
			return '';
		}

		$suffix = strtolower( (string) CONEXAO_TEST_OPTION_SUFFIX );

		return preg_match( '/^p[1-9][0-9]{0,9}_[a-f0-9]{16}$/', $suffix ) ? $suffix : '';
	}

	/**
	 * Meta key on attachments recording the original external source URL.
	 *
	 * This is the reliable relationship identifier used to determine which
	 * media was created by the event importer.
	 *
	 * @var string
	 */
	const ATTACHMENT_SOURCE_META = '_event_source_url';

	/**
	 * Meta key on events storing the banner attachment ID.
	 *
	 * @var string
	 */
	const EVENT_BANNER_META = '_event_banner_attachment_id';

	/**
	 * Maximum number of events to process per run (safety limit).
	 *
	 * @var int
	 */
	const MAX_EVENTS_PER_RUN = 200;

	/**
	 * Run the cleanup now (manual trigger only).
	 *
	 * Finds all past events (end date/time already passed), deletes them,
	 * and removes their exclusively-owned images.
	 *
	 * @return array Cleanup result summary.
	 */
	public function run_cleanup() {
		$result = array(
			'time'             => current_time( 'mysql' ),
			'events_found'     => 0,
			'events_deleted'   => 0,
			'images_evaluated' => 0,
			'images_deleted'   => 0,
			'images_preserved' => 0,
			'errors'           => array(),
		);

		// Find past events.
		$past_event_ids = $this->find_past_events();
		$result['events_found'] = count( $past_event_ids );

		// Process each past event.
		foreach ( $past_event_ids as $event_id ) {
			try {
				$this->delete_event_with_media( $event_id, $result );
			} catch ( Exception $e ) {
				$result['errors'][] = sprintf(
					/* translators: %1$d: Event ID, %2$s: Error message. */
					__( 'Event #%1$d: %2$s', 'conexao-event-importer' ),
					$event_id,
					$e->getMessage()
				);
			}
		}

		// Invalidate event archive caches so public views reflect the cleaned dataset.
		if ( class_exists( 'Conexao_Event_Query' ) ) {
			Conexao_Event_Query::flush_cache();
		}

		// Persist the status and history.
		$this->save_status( $result );
		$this->save_history( $result );

		// Log the run.
		if ( class_exists( 'Conexao_Import_Log' ) ) {
			Conexao_Import_Log::add(
				'cleanup',
				empty( $result['errors'] ) ? 'info' : 'warning',
				sprintf(
					/* translators: %1$d: Events found, %2$d: Events deleted, %3$d: Images deleted, %4$d: Images preserved. */
					__( 'Cleanup run: %1$d events found, %2$d deleted, %3$d images deleted, %4$d preserved.', 'conexao-event-importer' ),
					$result['events_found'],
					$result['events_deleted'],
					$result['images_deleted'],
					$result['images_preserved']
				)
			);
		}

		return $result;
	}

	/**
	 * Find all events whose end date/time has already passed.
	 *
	 * Uses the shared end-timestamp helper from Conexao_Event_Status so the
	 * expiry check and the cleanup always agree on "has this event ended?".
	 *
	 * The candidate set is read in paginated batches and the expiry check is
	 * applied in PHP to every batch, so eligible events are never skipped
	 * merely because they fall beyond a single SQL LIMIT. The complete stable
	 * candidate list is collected before any deletion happens, so deleting
	 * records cannot cause offsets to skip remaining candidates.
	 *
	 * When the cleanup_scope setting is 'imported_only', manually created
	 * events (no _event_imported meta) are protected from deletion.
	 *
	 * @return int[] Event post IDs.
	 */
	protected function find_past_events() {
		$now = current_datetime();
		$today_str = $now->format( 'Y-m-d' );
		$now_ts = $now->getTimestamp();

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

		// Optional scope restriction: only delete importer-created events.
		if ( class_exists( 'Conexao_Import_Settings' ) && 'imported_only' === Conexao_Import_Settings::get( 'cleanup_scope', 'all' ) ) {
			$meta_query[] = array(
				'key'   => '_event_imported',
				'value' => '1',
			);
		}

		$past_ids = array();
		$offset = 0;

		// Paginate through every event that carries an event date. The SQL
		// query intentionally does not filter by date -- the shared
		// get_event_end_timestamp() helper (end date/time, end-of-day
		// fallback, weekly recurrence window) is the single source of truth
		// for "has this event ended?" and it is applied here, in PHP, to
		// every batch so no eligible event is skipped.
		do {
			$query = new WP_Query(
				array(
					'post_type'              => 'event',
					'post_status'            => 'any',
					'posts_per_page'         => self::MAX_EVENTS_PER_RUN,
					'offset'                 => $offset,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					// Polylang narrows EVERY frontend (non-admin, non-CLI) WP_Query
					// to the current request locale by default. Cleanup must purge
					// eligible events in BOTH languages (pt + en), so explicitly
					// disable Polylang's language filter for this maintenance query
					// via `lang => ''`.
					'lang'                   => '',
					// The event runtime's public `_event_status` gate (pre_get_posts)
					// narrows every non-admin, non-CLI event query to
					// `_event_status = published` OR no status. Cleanup must operate
					// on the TRUE set of eligible events regardless of editorial
					// status, so this maintenance query opts out of the frontend
					// visibility gate via `suppress_filters`.
					'suppress_filters'       => true,
					'meta_query'             => $meta_query,
					// Stable, deterministic, UNIQUE ordering so paginated reads never skip
					// or revisit a candidate while the set is collected read-only. `ID` is
					// unique, so `offset` + `posts_per_page` cannot skip or duplicate rows
					// even when many events share the same `post_date`.
					'orderby'                => array( 'ID' => 'DESC' ),
				)
			);

			$batch = $query->posts;
			if ( empty( $batch ) ) {
				break;
			}

			// Prime the postmeta cache for this batch so get_post_meta() calls
			// inside get_event_end_timestamp() are served from memory, not one
			// SQL query per meta key per event.
			update_meta_cache( 'post', array_map( 'intval', $batch ) );

			foreach ( $batch as $post_id ) {
				$end_timestamp = Conexao_Event_Status::get_event_end_timestamp( $post_id );

				// Events with no end date are not cleaned up by the time-based
				// rule. They may still be cleaned up if an explicit end date
				// exists; otherwise, skip (manual review territory).
				if ( ! $end_timestamp ) {
					continue;
				}

				// Weekly recurrence: an open-ended series, or one whose
				// _event_recurrence_end is still in the future, keeps occurring and
				// is therefore not "past" even when its first occurrence
				// (_event_date) is long behind us. Only a series whose recurrence
				// window has closed is eligible for cleanup.
				if ( 'weekly' === get_post_meta( $post_id, '_event_recurrence', true ) ) {
					$recurrence_end = get_post_meta( $post_id, '_event_recurrence_end', true );
					if ( ! is_string( $recurrence_end ) || '' === $recurrence_end ) {
						continue; // open-ended weekly series: never ends
					}
					if ( preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $recurrence_end )
						&& checkdate( (int) substr( $recurrence_end, 5, 2 ), (int) substr( $recurrence_end, 8, 2 ), (int) substr( $recurrence_end, 0, 4 ) )
						&& $recurrence_end >= $today_str ) {
						continue; // series still has future occurrences
					}
				}

				if ( $end_timestamp < $now_ts ) {
					$past_ids[] = (int) $post_id;
				}
			}

			$batch_count = count( $batch );
			$offset += $batch_count;
		} while ( $batch_count === self::MAX_EVENTS_PER_RUN );

		return $past_ids;
	}

	/**
	 * Delete a single event and its exclusively-owned images.
	 *
	 * @param int   $event_id Event post ID.
	 * @param array $result   Result array (passed by reference for counters).
	 */
	protected function delete_event_with_media( $event_id, &$result ) {
		// Idempotency: if the post is already gone (purged by an earlier run or
		// manually deleted), there is nothing to do. Returning early here keeps
		// a repeated cleanup a clean no-op instead of throwing.
		if ( null === get_post( $event_id ) ) {
			return;
		}

		// Collect the attachment IDs referenced by this event before deletion.
		$attachment_ids = array();

		$banner_attach = get_post_meta( $event_id, self::EVENT_BANNER_META, true );
		if ( $banner_attach && wp_attachment_is_image( $banner_attach ) ) {
			$attachment_ids[] = (int) $banner_attach;
		}

		$thumb_id = get_post_thumbnail_id( $event_id );
		if ( $thumb_id && wp_attachment_is_image( $thumb_id ) && ! in_array( $thumb_id, $attachment_ids, true ) ) {
			$attachment_ids[] = (int) $thumb_id;
		}

		/*
		 * Hard-delete the event post. `wp_delete_post( $id, false )` only
		 * routes to the Trash for `post`/`page` (core post.php); every other
		 * post type — including `event` — is deleted IMMEDIATELY regardless
		 * of the `$force_delete` flag. Passing `true` explicitly makes this
		 * intent unambiguous, and does not change the actual behaviour on any
		 * WordPress version: events are purged, not trashed, exactly as the
		 * admin screen's copy ("Events … are deleted") and the CLI
		 * documentation already promise.
		 */
		$deleted = wp_delete_post( $event_id, true );

		/*
		 * A truthy return from wp_delete_post() is NOT sufficient proof the
		 * row is gone: it returns the post object (carrying the PRE-deletion
		 * post_status) even when a filter short-circuits the actual row
		 * deletion. Verify against the database directly (bypassing the post
		 * object cache, which can be stale mid-request during bulk deletes)
		 * so a silently-failed delete is never counted as success.
		 */
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT post_status FROM {$wpdb->posts} WHERE ID = %d", $event_id ) );
		if ( ! $deleted || null !== $row ) {
			throw new Exception(
				__( 'Could not delete the event post (the database row is still present after the delete attempt).', 'conexao-event-importer' )
			);
		}

		$result['events_deleted']++;

		// Clean up exclusively-owned images.
		foreach ( $attachment_ids as $attachment_id ) {
			$result['images_evaluated']++;
			if ( $this->is_exclusively_owned( $attachment_id, (int) $event_id ) ) {
				wp_delete_attachment( $attachment_id, true );
				$result['images_deleted']++;
			} else {
				$result['images_preserved']++;
			}
		}
	}

	/**
	 * Determine whether an attachment is safe to delete.
	 *
	 * An attachment is exclusively owned when ALL of the following are true:
	 * 1. It was imported by the event importer (_event_source_url meta exists).
	 * 2. It is not the featured image of any other post.
	 * 3. It is not referenced by any other event's banner meta.
	 * 4. It is not referenced in any post/page content.
	 * 5. It is not referenced by any other post meta.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @param int $owner_event_id Event that has just been removed, when known.
	 * @return bool
	 */
	protected function is_exclusively_owned( $attachment_id, $owner_event_id = 0 ) {
		// 1. Must have been created by the event importer.
		$source_url = get_post_meta( $attachment_id, self::ATTACHMENT_SOURCE_META, true );
		if ( empty( $source_url ) ) {
			return false;
		}

		// 2. Must not be the featured image of any other post.
		if ( $this->is_featured_image_elsewhere( $attachment_id, $owner_event_id ) ) {
			return false;
		}

		// 3. Must not be referenced by any other event's banner meta.
		if ( $this->is_event_banner_elsewhere( $attachment_id, $owner_event_id ) ) {
			return false;
		}

		// 4. Must not be referenced in any post/page content.
		if ( $this->is_referenced_in_content( $attachment_id ) ) {
			return false;
		}

		// 5. Must not be referenced by any other post meta.
		if ( $this->is_referenced_in_meta( $attachment_id ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Resolve one queued attachment without ever deleting an uncertain file.
	 *
	 * The event/relation provenance is recorded in the durable queue before the
	 * event is deleted. This method applies the same ownership checks again at
	 * deletion time, so a later edit or reuse of the attachment can only result
	 * in preservation.
	 *
	 * @param int $attachment_id  Attachment ID.
	 * @param int $owner_event_id Event that owned the attachment, when known.
	 * @return string One of deleted, preserved, already_gone, or failed.
	 */
	public function delete_attachment_if_safe( $attachment_id, $owner_event_id = 0 ) {
		$attachment_id = (int) $attachment_id;
		$attachment     = get_post( $attachment_id );

		if ( ! $attachment ) {
			return 'already_gone';
		}

		if ( 'attachment' !== $attachment->post_type || ! get_post_meta( $attachment_id, self::ATTACHMENT_SOURCE_META, true ) ) {
			return 'preserved';
		}

		if ( ! $this->is_exclusively_owned( $attachment_id, $owner_event_id ) ) {
			return 'preserved';
		}

		$deleted = wp_delete_attachment( $attachment_id, true );

		if ( ! $deleted || null !== get_post( $attachment_id ) ) {
			return 'failed';
		}

		return 'deleted';
	}

	/**
	 * Check whether an attachment is the featured image of any other post.
	 *
	 * @param int $attachment_id  Attachment ID.
	 * @param int $owner_event_id Event that owned the attachment, when known.
	 * @return bool
	 */
	protected function is_featured_image_elsewhere( $attachment_id, $owner_event_id = 0 ) {
		global $wpdb;

		if ( $owner_event_id > 0 ) {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND post_id != %d AND meta_key = '_thumbnail_id' AND meta_value = %d",
					$attachment_id,
					$owner_event_id,
					$attachment_id
				)
			);
		} else {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND meta_key = '_thumbnail_id' AND meta_value = %d",
					$attachment_id,
					$attachment_id
				)
			);
		}

		return $count > 0;
	}

	/**
	 * Check whether an attachment is referenced by any other event's banner meta.
	 *
	 * @param int $attachment_id  Attachment ID.
	 * @param int $owner_event_id Event that owned the attachment, when known.
	 * @return bool
	 */
	protected function is_event_banner_elsewhere( $attachment_id, $owner_event_id = 0 ) {
		global $wpdb;

		if ( $owner_event_id > 0 ) {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND post_id != %d AND meta_key = %s AND meta_value = %d",
					$attachment_id,
					$owner_event_id,
					self::EVENT_BANNER_META,
					$attachment_id
				)
			);
		} else {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND meta_key = %s AND meta_value = %d",
					$attachment_id,
					self::EVENT_BANNER_META,
					$attachment_id
				)
			);
		}

		return $count > 0;
	}

	/**
	 * Check whether an attachment is referenced in any post/page content.
	 *
	 * Searches post_content for the attachment's URL. This catches images
	 * embedded in posts, pages, or other content types.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	protected function is_referenced_in_content( $attachment_id ) {
		global $wpdb;

		$attachment_url = wp_get_attachment_url( $attachment_id );
		if ( ! $attachment_url ) {
			return false;
		}

		// Also check the file path (for relative references).
		$file = get_attached_file( $attachment_id );
		$file_path = $file ? wp_normalize_path( $file ) : '';

		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type != 'attachment' AND post_status IN ('publish', 'draft', 'pending', 'private', 'future') AND post_content LIKE %s",
				'%' . $wpdb->esc_like( $attachment_url ) . '%'
			)
		);

		if ( $count > 0 ) {
			return true;
		}

		// Check for the file path reference as well.
		if ( $file_path ) {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type != 'attachment' AND post_status IN ('publish', 'draft', 'pending', 'private', 'future') AND post_content LIKE %s",
					'%' . $wpdb->esc_like( $file_path ) . '%'
				)
			);

			if ( $count > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether an attachment is referenced by any other post meta.
	 *
	 * Searches all postmeta for the attachment ID or its URL. This catches
	 * custom fields, page builders, and other plugins that store image
	 * references in meta.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	protected function is_referenced_in_meta( $attachment_id ) {
		global $wpdb;

		$attachment_url = wp_get_attachment_url( $attachment_id );
		$file           = get_attached_file( $attachment_id );
		$file_path      = $file ? wp_normalize_path( $file ) : '';

		// Check for the attachment ID in any meta value (excluding our own
		// source URL meta, the event banner meta, and the attachment's own
		// postmeta which contains _wp_attachment_metadata).
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND meta_key NOT IN (%s, %s) AND meta_value = %s",
				$attachment_id,
				self::ATTACHMENT_SOURCE_META,
				self::EVENT_BANNER_META,
				(string) $attachment_id
			)
		);

		if ( $count > 0 ) {
			return true;
		}

		// Serialized repeaters and page-builder fields commonly contain an
		// attachment ID alongside other values. A broad match is deliberately
		// conservative: a possible reference preserves the attachment rather
		// than risking a false negative.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND meta_key NOT IN (%s, %s) AND meta_value LIKE %s",
				$attachment_id,
				self::ATTACHMENT_SOURCE_META,
				self::EVENT_BANNER_META,
				'%' . $wpdb->esc_like( (string) $attachment_id ) . '%'
			)
		);

		if ( $count > 0 ) {
			return true;
		}

		// Check for the attachment URL in any meta value.
		if ( $attachment_url ) {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND meta_key NOT IN (%s, %s) AND meta_value LIKE %s",
					$attachment_id,
					self::ATTACHMENT_SOURCE_META,
					self::EVENT_BANNER_META,
					'%' . $wpdb->esc_like( $attachment_url ) . '%'
				)
			);

			if ( $count > 0 ) {
				return true;
			}
		}

		// Check for the file path in any meta value.
		if ( $file_path ) {
			$count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id != %d AND meta_key NOT IN (%s, %s) AND meta_value LIKE %s",
					$attachment_id,
					self::ATTACHMENT_SOURCE_META,
					self::EVENT_BANNER_META,
					'%' . $wpdb->esc_like( $file_path ) . '%'
				)
			);

			if ( $count > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Save the cleanup status for the admin interface.
	 *
	 * @param array $result Cleanup result.
	 */
	protected function save_status( $result ) {
		update_option( self::status_option(), $result, false );
	}

	/**
	 * Persist the aggregate result produced by the background runner.
	 *
	 * @param array $state Durable runner state.
	 * @return void
	 */
	public function persist_runner_summary( array $state ) {
		$result = array(
			'time'                  => current_time( 'mysql' ),
			'events_found'          => (int) ( $state['total_candidates'] ?? 0 ),
			'events_deleted'        => (int) ( $state['events_deleted'] ?? 0 ),
			'images_evaluated'      => (int) ( $state['attachments_processed'] ?? 0 ),
			'images_deleted'        => (int) ( $state['images_deleted'] ?? 0 ),
			'images_preserved'      => (int) ( $state['images_preserved'] ?? 0 ),
			'other_records_cleaned' => (int) ( $state['other_records_cleaned'] ?? 0 ),
			'errors'                => isset( $state['errors'] ) && is_array( $state['errors'] ) ? $state['errors'] : array(),
		);

		$this->save_status( $result );
		$this->save_history( $result );

		if ( class_exists( 'Conexao_Import_Log' ) ) {
			Conexao_Import_Log::add(
				'cleanup',
				empty( $result['errors'] ) ? 'info' : 'warning',
				sprintf(
					/* translators: %1$d: Events deleted, %2$d: Images deleted, %3$d: Images preserved. */
					__( 'Complete cleanup finished: %1$d events deleted, %2$d attachments deleted, %3$d preserved.', 'conexao-event-importer' ),
					$result['events_deleted'],
					$result['images_deleted'],
					$result['images_preserved']
				)
			);
		}
	}

	/**
	 * Get the last cleanup status.
	 *
	 * @return array
	 */
	public function get_status() {
		$status = get_option( self::status_option(), array() );
		return is_array( $status ) ? $status : array();
	}

	/**
	 * Save a cleanup run to the history log.
	 *
	 * @param array $result Cleanup result.
	 */
	protected function save_history( $result ) {
		$history = $this->get_history();

		// Store only non-sensitive summary data.
		$entry = array(
			'time'                  => $result['time'],
			'events_found'          => $result['events_found'],
			'events_deleted'        => $result['events_deleted'],
			'images_evaluated'      => $result['images_evaluated'],
			'images_deleted'        => $result['images_deleted'],
			'images_preserved'      => $result['images_preserved'],
			'other_records_cleaned' => isset( $result['other_records_cleaned'] ) ? $result['other_records_cleaned'] : 0,
			'error_count'           => count( $result['errors'] ),
		);

		array_unshift( $history, $entry );
		// Keep the last 50 runs.
		$history = array_slice( $history, 0, 50 );

		update_option( self::history_option(), $history, false );
	}

	/**
	 * Get the cleanup run history (newest first).
	 *
	 * @return array
	 */
	public function get_history() {
		$history = get_option( self::history_option(), array() );
		return is_array( $history ) ? $history : array();
	}
}
