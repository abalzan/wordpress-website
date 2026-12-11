<?php
/**
 * Production landing-page seed screen for the Christmas package.
 *
 * Production is WordPress.com: no SSH, no WP-CLI, no database, so the
 * local-only CLI seed (`scripts/seed-commemorative-landing-pages.php`) can
 * never run there. This screen is its production counterpart (standard
 * §0.12): it creates the two opt-in commemorative landing pages — PT
 * `/natal/` and its linked EN `/en/christmas/` translation — each carrying
 * the `page-commemorative-landing.php` template and the
 * `_ce_landing_package = christmas` meta the theme dispatcher requires.
 *
 * The page definitions live HERE, once, so the local CLI script and this
 * screen can never drift apart: the script reads them through
 * `definitions()` when the plugin is active. (The script keeps its own
 * fallback copy for installs where the plugin is inactive, where it fails
 * closed before writing anything.)
 *
 * Safety contract (the six-step content-write contract):
 *   - Preview is a dry run: it reports create / skip / conflict per language
 *     and writes nothing;
 *   - Snapshot streams a JSON download of the current landing-page state
 *     before any write;
 *   - Apply creates ONLY the missing pages. An existing opted-in page is
 *     skipped; an existing page that is NOT an opt-in landing page is a
 *     conflict and apply refuses — it is never silently converted;
 *   - every apply run is recorded (created IDs per language) for audit and
 *     rollback;
 *   - Verify re-reads the pages and reports status / opt-in / Polylang link.
 *
 * Every handler checks `manage_options` AND a dedicated nonce before any
 * work. There is no REST route, no AJAX handler and no `nopriv` twin:
 * `admin_post_` fires only for authenticated users.
 *
 * @package Conexao_Commemorative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tools screen that seeds the Christmas commemorative landing pages.
 */
final class Conexao_Commemorative_Landing_Admin {

	/**
	 * Capability required for every landing-seed action.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Admin page slug (Tools menu).
	 */
	const PAGE_SLUG = 'conexao-commemorative-landing-seed';

	/**
	 * Admin-post action: dry-run preview (writes nothing).
	 */
	const ACTION_PREVIEW = 'conexao_commemorative_landing_preview';

	/**
	 * Admin-post action: JSON snapshot download (writes nothing).
	 */
	const ACTION_SNAPSHOT = 'conexao_commemorative_landing_snapshot';

	/**
	 * Admin-post action: apply the seed (creates missing pages only).
	 */
	const ACTION_APPLY = 'conexao_commemorative_landing_apply';

	/**
	 * Option recording every apply run (audit + rollback source).
	 */
	const RUNS_OPTION = 'conexao_commemorative_landing_runs';

	/**
	 * The page template that opts a page into the landing dispatcher.
	 */
	const TEMPLATE = 'page-commemorative-landing.php';

	/**
	 * The experience package these pages belong to.
	 */
	const PACKAGE = 'christmas';

	/**
	 * The two landing-page definitions, keyed by Polylang language slug.
	 *
	 * The slugs MUST match the theme registry's declared `page_slugs` for
	 * the christmas package (`pt => natal`, `en => christmas`); a page whose
	 * slug does not match renders nothing (fail-closed in the dispatcher).
	 *
	 * @return array<string,array>
	 */
	public static function definitions() {
		return array(
			'pt' => array(
				'title'    => 'Natal',
				'slug'     => 'natal',
				'language' => 'pt',
				'intro'    => '<p>O Natal da comunidade brasileira na Irlanda: a agenda de concertos e feiras, o solstício em Newgrange, os cuidados com o inverno e leituras para as noites longas.</p><p>Tudo aqui aponta para conteúdo já publicado no portal — e esta página continua disponível depois das festas.</p>',
			),
			'en' => array(
				'title'    => 'Christmas',
				'slug'     => 'christmas',
				'language' => 'en',
				'intro'    => '<p>Christmas for the Brazilian community in Ireland: concerts and markets, the solstice at Newgrange, looking after yourself through the winter and reading for the long nights.</p><p>Everything here links to content already published on the portal — and this page stays available after the season ends.</p>',
			),
		);
	}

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
			__( 'Christmas Landing Pages Seed', 'conexao-commemorative' ),
			__( 'Christmas Landing Pages Seed', 'conexao-commemorative' ),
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
			wp_die( esc_html__( 'You do not have permission to seed commemorative landing pages.', 'conexao-commemorative' ), '', array( 'response' => 403 ) );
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
		self::authorise( self::ACTION_PREVIEW, 'conexao_ce_landing_preview_nonce' );

		$plan = self::build_plan();

		wp_safe_redirect(
			add_query_arg(
				array(
					'ce_landing_notice' => 'preview',
					'ce_landing_create' => (string) $plan['counts']['would_create'],
					'ce_landing_skip'   => (string) $plan['counts']['already_present'],
					'ce_landing_conf'   => (string) $plan['counts']['conflicts'],
				),
				self::page_url()
			)
		);
		exit;
	}

	/**
	 * Snapshot handler: streams the current landing-page state as JSON.
	 * Performs zero writes.
	 *
	 * @return void
	 */
	public static function handle_snapshot() {
		self::authorise( self::ACTION_SNAPSHOT, 'conexao_ce_landing_snapshot_nonce' );

		$payload = self::snapshot();

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="conexao-commemorative-landing-snapshot-' . gmdate( 'Ymd-His' ) . '.json"' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- intentional download stream for the operator snapshot.
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Apply handler: creates the missing landing pages only. Refuses when
	 * the plan reports a slug conflict.
	 *
	 * @return void
	 */
	public static function handle_apply() {
		self::authorise( self::ACTION_APPLY, 'conexao_ce_landing_apply_nonce' );

		$plan = self::build_plan();

		if ( $plan['counts']['conflicts'] > 0 ) {
			wp_safe_redirect( add_query_arg( 'ce_landing_notice', 'conflicts', self::page_url() ) );
			exit;
		}

		$result = self::apply();

		$runs   = self::seed_runs();
		$runs[] = array(
			'time'    => current_time( 'mysql' ),
			'user'    => get_current_user_id(),
			'created' => $result['created'],
			'skipped' => $result['skipped'],
			'pages'   => $result['pages'],
		);
		update_option( self::RUNS_OPTION, $runs, false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'ce_landing_notice' => 'applied',
					'ce_landing_create' => (string) count( $result['created'] ),
					'ce_landing_skip'   => (string) count( $result['skipped'] ),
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
	 * Find an existing page by slug in one language (any status).
	 *
	 * @param string $slug     Slug.
	 * @param string $language Polylang language slug.
	 * @return WP_Post|null
	 */
	public static function find_page( $slug, $language ) {
		$pages = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
				'name'             => $slug,
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);

		if ( empty( $pages ) ) {
			return null;
		}

		$page = $pages[0];

		if ( function_exists( 'pll_get_post_language' ) ) {
			$actual = (string) pll_get_post_language( $page->ID );

			if ( '' !== $actual && $actual !== $language ) {
				return null;
			}
		}

		return $page;
	}

	/**
	 * Whether an existing page is already our opt-in landing page.
	 *
	 * @param WP_Post $page Page.
	 * @return bool
	 */
	public static function is_opted_in( WP_Post $page ) {
		$template = (string) get_post_meta( $page->ID, '_wp_page_template', true );
		$package  = (string) get_post_meta( $page->ID, '_ce_landing_package', true );

		return self::TEMPLATE === $template && self::PACKAGE === $package;
	}

	/**
	 * The dry-run plan: one row per language with its action.
	 *
	 * @return array
	 */
	public static function build_plan() {
		$rows   = array();
		$counts = array(
			'would_create'    => 0,
			'already_present' => 0,
			'conflicts'       => 0,
		);

		foreach ( self::definitions() as $language => $definition ) {
			$page   = self::find_page( $definition['slug'], $language );
			$action = 'create';

			if ( null !== $page ) {
				$action = self::is_opted_in( $page ) ? 'skip' : 'conflict';
			}

			if ( 'create' === $action ) {
				$counts['would_create'] += 1;
			} elseif ( 'skip' === $action ) {
				$counts['already_present'] += 1;
			} else {
				$counts['conflicts'] += 1;
			}

			$rows[] = array(
				'language' => $language,
				'slug'     => $definition['slug'],
				'title'    => $definition['title'],
				'action'   => $action,
				'page_id'  => $page ? (int) $page->ID : 0,
				'status'   => $page ? (string) $page->post_status : 'missing',
			);
		}

		return array(
			'rows'   => $rows,
			'counts' => $counts,
		);
	}

	/**
	 * Create the missing landing pages (idempotent; never updates or
	 * deletes an existing page). Refuses — creates nothing — when any
	 * language reports a conflict.
	 *
	 * @return array{created:array<string,int>,skipped:array<string,int>,pages:array}
	 */
	public static function apply() {
		$plan = self::build_plan();

		if ( $plan['counts']['conflicts'] > 0 ) {
			return array(
				'created' => array(),
				'skipped' => array(),
				'pages'   => $plan['rows'],
			);
		}

		$created = array();
		$skipped = array();

		foreach ( $plan['rows'] as $row ) {
			if ( 'skip' === $row['action'] ) {
				$skipped[ $row['language'] ] = $row['page_id'];
				continue;
			}

			$definition = self::definitions()[ $row['language'] ];

			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $definition['title'],
					'post_name'    => $definition['slug'],
					'post_content' => $definition['intro'],
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				continue;
			}

			$page_id = (int) $page_id;

			update_post_meta( $page_id, '_wp_page_template', self::TEMPLATE );
			update_post_meta( $page_id, '_ce_landing_package', self::PACKAGE );

			if ( function_exists( 'pll_set_post_language' ) ) {
				pll_set_post_language( $page_id, $row['language'] );
			}

			$created[ $row['language'] ] = $page_id;
		}

		// Link the pair once both records exist (Polylang owns the relationship).
		$pt_id = isset( $created['pt'] ) ? $created['pt'] : ( isset( $skipped['pt'] ) ? $skipped['pt'] : 0 );
		$en_id = isset( $created['en'] ) ? $created['en'] : ( isset( $skipped['en'] ) ? $skipped['en'] : 0 );

		if ( $pt_id && $en_id && function_exists( 'pll_save_post_translations' ) ) {
			pll_save_post_translations(
				array(
					'pt' => $pt_id,
					'en' => $en_id,
				)
			);
		}

		return array(
			'created' => $created,
			'skipped' => $skipped,
			'pages'   => self::verification_rows(),
		);
	}

	/**
	 * Pre-write snapshot: the current state of both landing pages.
	 *
	 * @return array
	 */
	public static function snapshot() {
		$pages = array();

		foreach ( self::definitions() as $language => $definition ) {
			$page = self::find_page( $definition['slug'], $language );

			$pages[ $language ] = array(
				'slug'    => $definition['slug'],
				'title'   => $definition['title'],
				'id'      => $page ? (int) $page->ID : 0,
				'status'  => $page ? (string) $page->post_status : 'missing',
				'opt_in'  => $page ? self::is_opted_in( $page ) : false,
				'linked'  => false,
				'meta'    => $page ? array(
					'_wp_page_template'   => (string) get_post_meta( $page->ID, '_wp_page_template', true ),
					'_ce_landing_package' => (string) get_post_meta( $page->ID, '_ce_landing_package', true ),
				) : array(),
			);
		}

		if ( isset( $pages['pt']['id'], $pages['en']['id'] ) && $pages['pt']['id'] && $pages['en']['id'] && function_exists( 'pll_get_post_translations' ) ) {
			$translations = pll_get_post_translations( (int) $pages['pt']['id'] );

			$pages['en']['linked'] = isset( $translations['en'] ) && (int) $translations['en'] === (int) $pages['en']['id'];
			$pages['pt']['linked'] = isset( $translations['pt'] ) && (int) $translations['pt'] === (int) $pages['pt']['id'];
		}

		return array(
			'schema'       => 'conexao-commemorative-landing-snapshot',
			'version'      => 1,
			'exported_at'  => current_time( 'mysql' ),
			'site_url'     => home_url( '/' ),
			'package'      => self::PACKAGE,
			'template'     => self::TEMPLATE,
			'pages'        => $pages,
			'seed_runs'    => self::seed_runs(),
		);
	}

	/**
	 * Post-apply verification rows: one per language.
	 *
	 * @return array
	 */
	public static function verification_rows() {
		$rows = array();

		foreach ( self::definitions() as $language => $definition ) {
			$page = self::find_page( $definition['slug'], $language );

			$rows[] = array(
				'language' => $language,
				'slug'     => $definition['slug'],
				'title'    => $definition['title'],
				'present'  => null !== $page,
				'id'       => $page ? (int) $page->ID : 0,
				'status'   => $page ? (string) $page->post_status : 'missing',
				'opt_in'   => $page ? self::is_opted_in( $page ) : false,
				'url'      => $page ? (string) get_permalink( $page ) : '',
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
			wp_die( esc_html__( 'You do not have permission to seed commemorative landing pages.', 'conexao-commemorative' ), '', array( 'response' => 403 ) );
		}

		$plan = self::build_plan();
		$rows = self::verification_rows();
		$runs = self::seed_runs();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Christmas Landing Pages Seed', 'conexao-commemorative' ) . '</h1>';
		echo '<p>' . esc_html__( 'Creates the opt-in Christmas landing pages (PT /natal/ + linked EN /en/christmas/) that are missing. Existing pages are never updated, converted or deleted. Run Preview, download the snapshot, then Apply.', 'conexao-commemorative' ) . '</p>';

		self::render_notice();

		echo '<h2>' . esc_html__( 'Dry-run plan', 'conexao-commemorative' ) . '</h2>';
		self::render_plan_table( $plan );

		echo '<h2>' . esc_html__( 'Current pages', 'conexao-commemorative' ) . '</h2>';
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
		if ( ! isset( $_GET['ce_landing_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['ce_landing_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.

		if ( 'conflicts' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Apply refused: an existing page already uses a landing slug but is not an opt-in commemorative landing page. Resolve it manually first.', 'conexao-commemorative' ) . '</p></div>';
			return;
		}

		$create = isset( $_GET['ce_landing_create'] ) ? absint( wp_unslash( $_GET['ce_landing_create'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.
		$skip   = isset( $_GET['ce_landing_skip'] ) ? absint( wp_unslash( $_GET['ce_landing_skip'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag.

		if ( 'preview' === $notice ) {
			echo '<div class="notice notice-info"><p>';
			/* translators: 1: would-create count, 2: already-present count. */
			echo esc_html( sprintf( __( 'Preview (no writes): would create %1$d, already present %2$d.', 'conexao-commemorative' ), $create, $skip ) );
			echo '</p></div>';
		} elseif ( 'applied' === $notice ) {
			echo '<div class="notice notice-success"><p>';
			/* translators: 1: created count, 2: skipped count. */
			echo esc_html( sprintf( __( 'Applied: created %1$d, skipped %2$d. Download a fresh snapshot and check the pages table below.', 'conexao-commemorative' ), $create, $skip ) );
			echo '</p></div>';
		}
	}

	/**
	 * Render the dry-run plan table.
	 *
	 * @param array $plan Plan from build_plan().
	 * @return void
	 */
	private static function render_plan_table( $plan ) {
		$counts = $plan['counts'];

		echo '<p>';
		printf(
			/* translators: 1: would-create count, 2: already-present count, 3: conflicts count. */
			esc_html__( 'Would create: %1$d · already present: %2$d · conflicts: %3$d.', 'conexao-commemorative' ),
			(int) $counts['would_create'],
			(int) $counts['already_present'],
			(int) $counts['conflicts']
		);
		echo '</p>';

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Language', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Slug', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Title', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Action', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Page ID', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'conexao-commemorative' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $plan['rows'] as $row ) {
			echo '<tr>';
			echo '<td>' . esc_html( strtoupper( $row['language'] ) ) . '</td>';
			echo '<td><code>/' . esc_html( $row['slug'] ) . '/</code></td>';
			echo '<td>' . esc_html( $row['title'] ) . '</td>';
			echo '<td>' . esc_html( $row['action'] ) . '</td>';
			echo '<td>' . esc_html( $row['page_id'] ? (string) $row['page_id'] : '—' ) . '</td>';
			echo '<td>' . esc_html( $row['status'] ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Render the current-pages verification table.
	 *
	 * @param array $rows Rows from verification_rows().
	 * @return void
	 */
	private static function render_verification_table( $rows ) {
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Language', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Slug', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Present', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'ID', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'Opt-in', 'conexao-commemorative' ) . '</th>';
		echo '<th>' . esc_html__( 'URL', 'conexao-commemorative' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			echo '<tr>';
			echo '<td>' . esc_html( strtoupper( $row['language'] ) ) . '</td>';
			echo '<td><code>/' . esc_html( $row['slug'] ) . '/</code></td>';

			if ( empty( $row['present'] ) ) {
				echo '<td>' . esc_html__( 'missing', 'conexao-commemorative' ) . '</td>';
				echo '<td>—</td><td>—</td><td>—</td><td>—</td><td>—</td>';
			} else {
				echo '<td>' . esc_html__( 'yes', 'conexao-commemorative' ) . '</td>';
				echo '<td>' . esc_html( (string) $row['id'] ) . '</td>';
				echo '<td>' . esc_html( $row['status'] ) . '</td>';
				echo '<td>' . esc_html( $row['opt_in'] ? __( 'yes', 'conexao-commemorative' ) : __( 'no', 'conexao-commemorative' ) ) . '</td>';
				echo '<td>' . esc_html( $row['url'] ) . '</td>';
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
				'field'       => 'conexao_ce_landing_preview_nonce',
				'label'       => __( 'Preview (dry run — no writes)', 'conexao-commemorative' ),
				'description' => __( 'Recompute the plan. Writes nothing.', 'conexao-commemorative' ),
			),
			array(
				'action'      => self::ACTION_SNAPSHOT,
				'nonce'       => self::ACTION_SNAPSHOT,
				'field'       => 'conexao_ce_landing_snapshot_nonce',
				'label'       => __( 'Download pre-write snapshot (JSON)', 'conexao-commemorative' ),
				'description' => __( 'Save this file outside the website before applying.', 'conexao-commemorative' ),
			),
			array(
				'action'      => self::ACTION_APPLY,
				'nonce'       => self::ACTION_APPLY,
				'field'       => 'conexao_ce_landing_apply_nonce',
				'label'       => __( 'Apply — create missing landing pages', 'conexao-commemorative' ),
				'description' => __( 'Creates missing PT + EN pages only. Existing pages are never updated, converted or deleted.', 'conexao-commemorative' ),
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
		echo '<th>' . esc_html__( 'Pages (language → ID)', 'conexao-commemorative' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $runs as $run ) {
			$pairs = array();

			foreach ( isset( $run['pages'] ) && is_array( $run['pages'] ) ? $run['pages'] : array() as $page ) {
				if ( ! empty( $page['present'] ) ) {
					$pairs[] = $page['language'] . ' → ' . $page['id'];
				}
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
