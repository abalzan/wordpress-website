<?php
/**
 * Production seed screen for the canonical commemorative events.
 *
 * Production is WordPress.com: no SSH, no WP-CLI, no database, and the
 * `commemorative_event` CPT is deliberately REST-closed (§3.7), so the
 * local-only CLI seed (`scripts/seed-commemorative-events.php`) can never
 * run there. This screen is its production counterpart (standard §0.12):
 * it wraps the EXISTING migration — `Conexao_Commemorative_Migration::plan()`
 * and `::apply()` — without copying it, and adds only what production
 * operation requires:
 *
 *   - a read-only Preview (dry run) showing create / skip / conflicts,
 *     per-event presentation readiness and schedule validity;
 *   - a pre-write JSON snapshot download of every existing record + meta;
 *   - an Apply that creates missing records only (the migration itself is
 *     idempotent and never updates or deletes an existing record), records
 *     the created IDs for audit/rollback, and re-arms the cache boundary;
 *   - a Verify view re-planning after apply and simulating the resolver at
 *     fixed future dates (read-only; the site clock is never touched).
 *
 * Every handler checks `manage_options` AND a dedicated nonce before any
 * work. There is no REST route, no AJAX handler and no `nopriv` twin:
 * `admin_post_` fires only for authenticated users.
 *
 * @package Conexao_Commemorative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tools screen that seeds the canonical commemorative events in production.
 */
final class Conexao_Commemorative_Seed_Admin {

	/**
	 * Capability required for every seed action.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Admin page slug (Tools menu).
	 */
	const PAGE_SLUG = 'conexao-commemorative-seed';

	/**
	 * Admin-post action: dry-run preview (writes nothing).
	 */
	const ACTION_PREVIEW = 'conexao_commemorative_seed_preview';

	/**
	 * Admin-post action: JSON snapshot download (writes nothing).
	 */
	const ACTION_SNAPSHOT = 'conexao_commemorative_seed_snapshot';

	/**
	 * Admin-post action: apply the migration (creates missing records only).
	 */
	const ACTION_APPLY = 'conexao_commemorative_seed_apply';

	/**
	 * Option recording every apply run (audit + rollback source).
	 */
	const RUNS_OPTION = 'conexao_commemorative_seed_runs';

	/**
	 * Register hooks. Registration performs no writes.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_' . self::ACTION_PREVIEW, array( __CLASS__, 'handle_preview' ) );
		add_action( 'admin_post_' . self::ACTION_SNAPSHOT, array( __CLASS__, 'handle_snapshot' ) );
		add_action( 'admin_post_' . self::ACTION_APPLY, array( __CLASS__, 'handle_apply' ) );
	}

	/**
	 * Add the Tools page.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_management_page(
			__( 'Commemorative Events Seed', 'conexao-commemorative' ),
			__( 'Commemorative Events Seed', 'conexao-commemorative' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * The page URL the handlers redirect back to.
	 *
	 * @return string
	 */
	private static function page_url() {
		return admin_url( 'tools.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Authorise a handler request: capability first, then nonce.
	 *
	 * @param string $nonce_action Nonce action for this handler.
	 * @param string $nonce_field  POST field carrying the nonce.
	 * @return void
	 */
	private static function authorise( $nonce_action, $nonce_field ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to seed commemorative events.', 'conexao-commemorative' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( $nonce_action, $nonce_field );
	}

	/**
	 * Dry-run preview handler: redirects to the page with the plan summary.
	 * Performs zero writes.
	 *
	 * @return void
	 */
	public static function handle_preview() {
		self::authorise( self::ACTION_PREVIEW, 'conexao_ce_seed_preview_nonce' );

		$plan = self::build_report();

		wp_safe_redirect(
			add_query_arg(
				array(
					'ce_seed_notice' => 'preview',
					'ce_seed_create' => (string) $plan['counts']['would_create'],
					'ce_seed_skip'   => (string) $plan['counts']['already_present'],
					'ce_seed_conf'   => (string) $plan['counts']['conflicts'],
				),
				self::page_url()
			)
		);
		exit;
	}

	/**
	 * Snapshot handler: streams every existing commemorative record + meta
	 * as a JSON download. Performs zero writes.
	 *
	 * @return void
	 */
	public static function handle_snapshot() {
		self::authorise( self::ACTION_SNAPSHOT, 'conexao_ce_seed_snapshot_nonce' );

		$payload = self::snapshot();

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="conexao-commemorative-snapshot-' . gmdate( 'Ymd-His' ) . '.json"' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- intentional download stream for the operator snapshot.
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Apply handler: creates missing canonical records only, via the
	 * existing migration. Refuses when the plan reports conflicts.
	 *
	 * @return void
	 */
	public static function handle_apply() {
		self::authorise( self::ACTION_APPLY, 'conexao_ce_seed_apply_nonce' );

		$before = self::existing_ids_by_key();
		$plan   = Conexao_Commemorative_Migration::plan();

		if ( ! empty( $plan['conflicts'] ) ) {
			wp_safe_redirect( add_query_arg( 'ce_seed_notice', 'conflicts', self::page_url() ) );
			exit;
		}

		$result = Conexao_Commemorative_Migration::apply( false, true );

		$after   = self::existing_ids_by_key();
		$created = array();

		foreach ( $after as $key => $ids ) {
			foreach ( $ids as $id ) {
				if ( ! in_array( $id, isset( $before[ $key ] ) ? $before[ $key ] : array(), true ) ) {
					$created[] = array(
						'event_key' => $key,
						'post_id'   => $id,
					);
				}
			}
		}

		$runs   = self::seed_runs();
		$runs[] = array(
			'time'         => current_time( 'mysql' ),
			'user'         => get_current_user_id(),
			'created'      => (int) $result['created'],
			'skipped'      => (int) $result['skipped'],
			'translations' => (int) $result['translations'],
			'records'      => $created,
		);
		update_option( self::RUNS_OPTION, $runs, false );

		// Migration::apply() already resets + re-arms; make the purge explicit
		// so the audit trail names this run as the reason.
		Conexao_Commemorative_Repository::reset_cache();
		Conexao_Commemorative_Cache::invalidate( 'seed_apply', array( 'created' => (int) $result['created'] ) );
		Conexao_Commemorative_Cache::arm();

		wp_safe_redirect(
			add_query_arg(
				array(
					'ce_seed_notice' => 'applied',
					'ce_seed_create' => (string) $result['created'],
					'ce_seed_skip'   => (string) $result['skipped'],
				),
				self::page_url()
			)
		);
		exit;
	}

	/**
	 * Every apply run recorded by this screen.
	 *
	 * @return array
	 */
	public static function seed_runs() {
		$runs = get_option( self::RUNS_OPTION, array() );

		return is_array( $runs ) ? $runs : array();
	}

	/**
	 * Existing record IDs grouped by `_ce_event_key` (all languages).
	 *
	 * @return array<string,int[]>
	 */
	private static function existing_ids_by_key() {
		$by_key = array();

		foreach ( Conexao_Commemorative_Repository::all( array( 'post_status' => 'any' ) ) as $event ) {
			if ( '' !== $event['event_key'] ) {
				$by_key[ $event['event_key'] ][] = (int) $event['id'];
			}
		}

		return $by_key;
	}

	/**
	 * The full dry-run report: plan buckets + readiness + schedule validity.
	 *
	 * @return array
	 */
	public static function build_report() {
		$plan       = Conexao_Commemorative_Migration::plan();
		$packages   = conexao_commemorative_presentations();
		$registered = Conexao_Data_Model_Commemorative::registered_presentation_slugs();
		$events     = array();

		foreach ( Conexao_Commemorative_Migration::definitions() as $key => $definition ) {
			$probe = array(
				'event_key'    => $key,
				'title_pt'     => $definition['title_pt'],
				'title_en'     => $definition['title_en'],
				'presentation' => $definition['presentation'],
				'rule'         => $definition['rule'],
				'lead_in_days' => (int) $definition['lead'],
				'date'         => isset( $definition['date'] ) ? $definition['date'] : '',
				'variable'     => isset( $definition['variable'] ) ? $definition['variable'] : '',
				'window_start' => isset( $definition['window_start'] ) ? $definition['window_start'] : '',
				'window_end'   => isset( $definition['window_end'] ) ? $definition['window_end'] : '',
			);

			$normalised = array(
				'id'              => 0,
				'event_key'       => $key,
				'title'           => $definition['title_pt'],
				'status'          => 'publish',
				'enabled'         => true,
				'priority'        => 10,
				'presentation'    => $definition['presentation'],
				'rule'            => $definition['rule'],
				'date'            => $probe['date'],
				'variable'        => $probe['variable'],
				'one_off_date'    => '',
				'window_start'    => $probe['window_start'],
				'window_end'      => $probe['window_end'],
				'lead_in_days'    => (int) $definition['lead'],
				'year_precedence' => array(),
				'description'     => $definition['note'],
				'canonical_id'    => 0,
				'language'        => '',
			);

			$next = Conexao_Commemorative_Schedule::next_window( $normalised );

			$probe['presentation_registered'] = in_array( $definition['presentation'], $registered, true );
			$probe['presentation_status']     = isset( $packages[ $definition['presentation'] ]['status'] )
				? (string) $packages[ $definition['presentation'] ]['status']
				: 'unregistered';
			$probe['schedule_valid']          = null !== $next;
			$probe['next_window']             = $next
				? $next['start']->format( 'Y-m-d' ) . ' → ' . $next['end']->format( 'Y-m-d' )
				: '';

			$events[] = $probe;
		}

		$skip_reasons = array();

		foreach ( $plan['skip'] as $skip ) {
			$skip_reasons[ $skip['key'] ] = $skip['reason'];
		}

		return array(
			'counts'       => array(
				'canonical'              => count( $events ),
				'already_present'        => count( $plan['skip'] ),
				'would_create'           => count( $plan['create'] ),
				'conflicts'              => count( $plan['conflicts'] ),
				'implemented'            => count(
					array_filter(
						$events,
						static function ( $event ) {
							return 'implemented' === $event['presentation_status'] && $event['presentation_registered'];
						}
					)
				),
				'planned_or_unavailable' => count(
					array_filter(
						$events,
						static function ( $event ) {
							return ! ( 'implemented' === $event['presentation_status'] && $event['presentation_registered'] );
						}
					)
				),
				'invalid_schedules'      => count(
					array_filter(
						$events,
						static function ( $event ) {
							return ! $event['schedule_valid'];
						}
					)
				),
			),
			'plan'         => $plan,
			'skip_reasons' => $skip_reasons,
			'events'       => $events,
		);
	}

	/**
	 * Pre-write snapshot: every existing record with all `_ce_*` meta.
	 *
	 * @return array
	 */
	public static function snapshot() {
		$records = array();

		$posts = get_posts(
			array(
				'post_type'        => Conexao_Data_Model_Commemorative::POST_TYPE,
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'lang'             => '',
				'suppress_filters' => true,
			)
		);

		foreach ( $posts as $post ) {
			$meta = array();

			foreach ( get_post_meta( $post->ID ) as $meta_key => $values ) {
				if ( 0 === strpos( $meta_key, '_ce_' ) ) {
					$meta[ $meta_key ] = $values;
				}
			}

			$records[] = array(
				'id'        => (int) $post->ID,
				'title'     => (string) $post->post_title,
				'slug'      => (string) $post->post_name,
				'status'    => (string) $post->post_status,
				'language'  => Conexao_Data_Model_Commemorative::language_of( $post->ID ),
				'event_key' => (string) get_post_meta( $post->ID, '_ce_event_key', true ),
				'meta'      => $meta,
			);
		}

		return array(
			'schema'       => 'conexao-commemorative-snapshot',
			'version'      => 1,
			'exported_at'  => current_time( 'mysql' ),
			'site_url'     => home_url( '/' ),
			'record_count' => count( $records ),
			'seeded_keys'  => Conexao_Commemorative_Migration::seeded_keys(),
			'records'      => $records,
		);
	}

	/**
	 * Post-apply verification rows: one per canonical record present.
	 *
	 * @return array
	 */
	public static function verification_rows() {
		$rows = array();

		foreach ( Conexao_Commemorative_Migration::definitions() as $key => $definition ) {
			$event = Conexao_Commemorative_Repository::find_by_event_key( $key );

			if ( ! $event ) {
				$rows[] = array(
					'event_key' => $key,
					'present'   => false,
				);
				continue;
			}

			$overview = conexao_commemorative_admin_overview( (int) $event['id'] );

			$rows[] = array(
				'event_key'    => $key,
				'present'      => true,
				'id'           => (int) $event['id'],
				'title'        => (string) $event['title'],
				'status'       => (string) $event['status'],
				'enabled'      => ! empty( $event['enabled'] ),
				'presentation' => (string) $event['presentation'],
				'rule'         => (string) $event['rule'],
				'window_label' => $overview ? (string) $overview['window_label'] : '',
				'reason'       => $overview ? (string) $overview['reason'] : '',
				'eligible_now' => $overview ? ! empty( $overview['eligible'] ) : false,
			);
		}

		return $rows;
	}

	/**
	 * Render the Tools screen (read-only apart from the three POST forms).
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to seed commemorative events.', 'conexao-commemorative' ), '', array( 'response' => 403 ) );
		}

		$report = self::build_report();
		$rows   = self::verification_rows();
		$runs   = self::seed_runs();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Commemorative Events Seed', 'conexao-commemorative' ) . '</h1>';
		echo '<p>' . esc_html__( 'Creates the six canonical commemorative-event records (PT + linked EN) that are missing. Existing records are never updated or deleted. Run Preview, download the snapshot, then Apply.', 'conexao-commemorative' ) . '</p>';

		self::render_notice();

		echo '<h2>' . esc_html__( 'Dry-run plan', 'conexao-commemorative' ) . '</h2>';
		self::render_plan_table( $report );

		echo '<h2>' . esc_html__( 'Current records', 'conexao-commemorative' ) . '</h2>';
		self::render_verification_table( $rows );

		echo '<h2>' . esc_html__( 'Actions', 'conexao-commemorative' ) . '</h2>';
		self::render_forms();

		if ( ! empty( $runs ) ) {
			echo '<h2>' . esc_html__( 'Apply history (rollback source)', 'conexao-commemorative' ) . '</h2>';
			self::render_runs_table( $runs );
		}

		echo '</div>';
	}

	/**
	 * Render the post-action notice from redirect query args.
	 *
	 * @return void
	 */
	private static function render_notice() {
		if ( ! isset( $_GET['ce_seed_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['ce_seed_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.

		if ( 'conflicts' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Apply refused: the plan reports conflicts. Resolve them in the event list first.', 'conexao-commemorative' ) . '</p></div>';
			return;
		}

		$create = isset( $_GET['ce_seed_create'] ) ? absint( wp_unslash( $_GET['ce_seed_create'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.
		$skip   = isset( $_GET['ce_seed_skip'] ) ? absint( wp_unslash( $_GET['ce_seed_skip'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.

		if ( 'preview' === $notice ) {
			echo '<div class="notice notice-info"><p>';
			/* translators: 1: would-create count, 2: already-present count. */
			echo esc_html( sprintf( __( 'Preview (no writes): would create %1$d, already present %2$d.', 'conexao-commemorative' ), $create, $skip ) );
			echo '</p></div>';
		} elseif ( 'applied' === $notice ) {
			echo '<div class="notice notice-success"><p>';
			/* translators: 1: created count, 2: skipped count. */
			echo esc_html( sprintf( __( 'Applied: created %1$d, skipped %2$d. Download a fresh snapshot and check the records table below.', 'conexao-commemorative' ), $create, $skip ) );
			echo '</p></div>';
		}
	}

	/**
	 * Render the dry-run plan table.
	 *
	 * @param array $report Report from build_report().
	 * @return void
	 */
	private static function render_plan_table( $report ) {
		$counts = $report['counts'];

		echo '<p>';
		printf(
			/* translators: 1: canonical count, 2: would-create count, 3: already-present count, 4: conflicts count. */
			esc_html__( 'Canonical: %1$d · would create: %2$d · already present: %3$d · conflicts: %4$d · implemented presentations: %5$d · planned/unavailable: %6$d · invalid schedules: %7$d.', 'conexao-commemorative' ),
			(int) $counts['canonical'],
			(int) $counts['would_create'],
			(int) $counts['already_present'],
			(int) $counts['conflicts'],
			(int) $counts['implemented'],
			(int) $counts['planned_or_unavailable'],
			(int) $counts['invalid_schedules']
		);
		echo '</p>';

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Event key', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Title (PT / EN)', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Presentation', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Rule', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Next window', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Action', 'conexao-commemorative' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $report['events'] as $event ) {
			$action = isset( $report['skip_reasons'][ $event['event_key'] ] )
				? $report['skip_reasons'][ $event['event_key'] ]
				: 'create';

			echo '<tr>';
			echo '<td><code>' . esc_html( $event['event_key'] ) . '</code></td>';
			echo '<td>' . esc_html( $event['title_pt'] . ' / ' . $event['title_en'] ) . '</td>';
			echo '<td>' . esc_html( $event['presentation'] . ' (' . $event['presentation_status'] . ')' ) . '</td>';
			echo '<td>' . esc_html( $event['rule'] ) . '</td>';
			echo '<td>' . esc_html( '' !== $event['next_window'] ? $event['next_window'] : '—' ) . '</td>';
			echo '<td>' . esc_html( $action ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Render the current-records verification table.
	 *
	 * @param array $rows Rows from verification_rows().
	 * @return void
	 */
	private static function render_verification_table( $rows ) {
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Event key', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Present', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'ID', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Title', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Presentation', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Rule', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Next window', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Reason', 'conexao-commemorative' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			echo '<tr>';
			echo '<td><code>' . esc_html( $row['event_key'] ) . '</code></td>';

			if ( empty( $row['present'] ) ) {
				echo '<td>' . esc_html__( 'missing', 'conexao-commemorative' ) . '</td>';
				echo '<td>—</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td>';
			} else {
				echo '<td>' . esc_html__( 'yes', 'conexao-commemorative' ) . '</td>';
				echo '<td>' . esc_html( (string) $row['id'] ) . '</td>';
				echo '<td>' . esc_html( $row['title'] ) . '</td>';
				echo '<td>' . esc_html( $row['presentation'] ) . '</td>';
				echo '<td>' . esc_html( $row['rule'] ) . '</td>';
				echo '<td>' . esc_html( $row['window_label'] ) . '</td>';
				echo '<td>' . esc_html( $row['reason'] ) . '</td>';
			}

			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Render the Preview / Snapshot / Apply forms.
	 *
	 * @return void
	 */
	private static function render_forms() {
		$forms = array(
			array(
				'action'      => self::ACTION_PREVIEW,
				'nonce'       => self::ACTION_PREVIEW,
				'field'       => 'conexao_ce_seed_preview_nonce',
				'label'       => __( 'Preview (dry run — no writes)', 'conexao-commemorative' ),
				'description' => __( 'Recompute the plan. Writes nothing.', 'conexao-commemorative' ),
			),
			array(
				'action'      => self::ACTION_SNAPSHOT,
				'nonce'       => self::ACTION_SNAPSHOT,
				'field'       => 'conexao_ce_seed_snapshot_nonce',
				'label'       => __( 'Download pre-write snapshot (JSON)', 'conexao-commemorative' ),
				'description' => __( 'Save this file outside the website before applying.', 'conexao-commemorative' ),
			),
			array(
				'action'      => self::ACTION_APPLY,
				'nonce'       => self::ACTION_APPLY,
				'field'       => 'conexao_ce_seed_apply_nonce',
				'label'       => __( 'Apply — create missing records', 'conexao-commemorative' ),
				'description' => __( 'Creates missing PT + EN records only. Existing records are never updated or deleted.', 'conexao-commemorative' ),
			),
		);

		foreach ( $forms as $form ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-bottom:1em;">';
			echo '<input type="hidden" name="action" value="' . esc_attr( $form['action'] ) . '" />';
			wp_nonce_field( $form['nonce'], $form['field'] );
			echo '<p><button type="submit" class="button">' . esc_html( $form['label'] ) . '</button> ';
			echo '<span class="description">' . esc_html( $form['description'] ) . '</span></p>';
			echo '</form>';
		}
	}

	/**
	 * Render the recorded apply runs.
	 *
	 * @param array $runs Runs from seed_runs().
	 * @return void
	 */
	private static function render_runs_table( $runs ) {
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Time', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Created', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Skipped', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Records (key → ID)', 'conexao-commemorative' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $runs as $run ) {
			$pairs = array();

			foreach ( isset( $run['records'] ) && is_array( $run['records'] ) ? $run['records'] : array() as $record ) {
				$pairs[] = $record['event_key'] . ' → ' . $record['post_id'];
			}

			echo '<tr>';
			echo '<td>' . esc_html( isset( $run['time'] ) ? (string) $run['time'] : '' ) . '</td>';
			echo '<td>' . esc_html( isset( $run['created'] ) ? (string) $run['created'] : '' ) . '</td>';
			echo '<td>' . esc_html( isset( $run['skipped'] ) ? (string) $run['skipped'] : '' ) . '</td>';
			echo '<td>' . esc_html( implode( ', ', $pairs ) ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}
}
