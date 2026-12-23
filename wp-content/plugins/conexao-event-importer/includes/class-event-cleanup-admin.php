<?php
/**
 * Event cleanup admin interface.
 *
 * @package Conexao_Event_Importer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Unified event cleanup administration screen.
 */
class Conexao_Event_Cleanup_Admin {

	/**
	 * Cleanup engine.
	 *
	 * @var Conexao_Event_Cleanup
	 */
	protected $cleanup;

	/**
	 * Background batch runner.
	 *
	 * @var Conexao_Event_Cleanup_Run
	 */
	protected $runner;

	/**
	 * Constructor.
	 *
	 * @param Conexao_Event_Cleanup     $cleanup Cleanup engine.
	 * @param Conexao_Event_Cleanup_Run $runner  Batch runner.
	 */
	public function __construct( Conexao_Event_Cleanup $cleanup, Conexao_Event_Cleanup_Run $runner ) {
		$this->cleanup = $cleanup;
		$this->runner  = $runner;

		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_post_conexao_run_cleanup', array( $this, 'handle_run_cleanup' ) );
		add_action( 'wp_ajax_' . Conexao_Event_Cleanup::status_ajax_action(), array( $this, 'handle_status_ajax' ) );
	}

	/** Register the Cleanup submenu page. */
	public function register_admin_menu() {
		add_submenu_page( 'conexao-event-import', __( 'Event Cleanup', 'conexao-event-importer' ), __( 'Cleanup', 'conexao-event-importer' ), 'manage_options', 'conexao-event-cleanup', array( $this, 'render_cleanup_page' ) );
	}

	/** Queue a complete cleanup run. */
	public function handle_run_cleanup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to run the event cleanup.', 'conexao-event-importer' ) );
		}

		check_admin_referer( 'conexao_run_complete_cleanup', 'conexao_cleanup_nonce' );
		$result = $this->runner->queue_background();

		// A protected operator visit may repair a missing Cron timer for an active job.
		if ( ! empty( $result['duplicate'] ) && ! empty( $result['run_id'] ) ) {
			$this->runner->schedule_background( (string) $result['run_id'] );
		}

		$redirect = admin_url( 'admin.php?page=conexao-event-cleanup' );
		$args     = array(
			'conexao_cleanup_status' => isset( $result['status'] ) ? $result['status'] : 'failed',
			'conexao_cleanup_reason' => isset( $result['reason'] ) ? $result['reason'] : 'unknown',
		);

		wp_safe_redirect( add_query_arg( $args, $redirect ) );
		exit;
	}

	/** Return aggregate status to the privileged admin page. */
	public function handle_status_ajax() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to view cleanup status.', 'conexao-event-importer' ) ), 403 );
		}

		check_ajax_referer( Conexao_Event_Cleanup::status_ajax_action(), 'nonce' );
		wp_send_json_success( $this->status_payload() );
	}

	/** Render the single-action Cleanup page. */
	public function render_cleanup_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view event cleanup.', 'conexao-event-importer' ) );
		}

		$payload = $this->status_payload();
		$active  = ! empty( $payload['active'] );
		$notice  = isset( $_GET['conexao_cleanup_status'] ) ? sanitize_key( wp_unslash( $_GET['conexao_cleanup_status'] ) ) : '';
		?>
		<div class="wrap conexao-event-cleanup" data-conexao-cleanup="1" data-conexao-cleanup-active="<?php echo $active ? '1' : '0'; ?>">
			<h1><?php esc_html_e( 'Event Cleanup', 'conexao-event-importer' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Complete Cleanup removes obsolete event records and processes their explicitly event-owned media in the background. Shared or uncertain attachments are preserved automatically.', 'conexao-event-importer' ); ?></p>

			<?php if ( '' !== $notice ) : ?>
				<div class="notice <?php echo in_array( $notice, array( 'failed', 'completed_with_errors', 'paused_capacity', 'paused_capacity_review' ), true ) ? 'notice-warning' : 'notice-info'; ?> is-dismissible">
					<p><?php /* translators: %s: cleanup status label. */ echo esc_html( sprintf( __( 'Cleanup status: %s.', 'conexao-event-importer' ), $this->status_label( $notice ) ) ); ?></p>
				</div>
			<?php endif; ?>

			<div class="conexao-cleanup-card conexao-cleanup-card--action">
				<h2><?php esc_html_e( 'Complete cleanup', 'conexao-event-importer' ); ?></h2>
				<p><?php esc_html_e( 'The operation is resumable and continues on the server after you leave this page. It deletes only expired or obsolete events covered by the existing cleanup rules.', 'conexao-event-importer' ); ?></p>
				<?php if ( ! $active ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('<?php echo esc_js( __( 'Run complete cleanup? This operation will remove obsolete event records and associated media that are no longer used elsewhere.', 'conexao-event-importer' ) ); ?>');">
						<input type="hidden" name="action" value="conexao_run_cleanup">
						<?php wp_nonce_field( 'conexao_run_complete_cleanup', 'conexao_cleanup_nonce' ); ?>
						<?php submit_button( __( 'Run Complete Cleanup', 'conexao-event-importer' ), 'primary', 'submit', false ); ?>
					</form>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'A cleanup is already running. A second job cannot be started.', 'conexao-event-importer' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="conexao-cleanup-card conexao-cleanup-card--status" aria-live="polite" data-conexao-cleanup-status>
				<div class="conexao-cleanup-status-head">
					<div>
						<h2 data-conexao-cleanup-title><?php echo esc_html( $active ? __( 'Cleanup in progress', 'conexao-event-importer' ) : $this->status_label( $payload['status'] ) ); ?></h2>
						<p data-conexao-cleanup-message><?php echo esc_html( $active ? __( 'Processing obsolete events and associated media.', 'conexao-event-importer' ) : $payload['message'] ); ?></p>
					</div>
					<span class="conexao-cleanup-badge conexao-cleanup-badge--<?php echo esc_attr( sanitize_html_class( $payload['status'] ) ); ?>" data-conexao-cleanup-badge><?php echo esc_html( $this->status_label( $payload['status'] ) ); ?></span>
				</div>

				<div class="conexao-cleanup-progress" data-conexao-cleanup-progress-wrap <?php echo $active ? '' : 'hidden'; ?>>
					<div class="conexao-cleanup-progress-bar" role="progressbar" aria-label="<?php esc_attr_e( 'Cleanup progress', 'conexao-event-importer' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $payload['progress'] ); ?>" data-conexao-cleanup-progress-bar style="width: <?php echo esc_attr( (string) $payload['progress'] ); ?>%"></div>
				</div>

				<div class="conexao-cleanup-stats" data-conexao-cleanup-stats>
					<?php $this->render_stat( __( 'Events cleaned', 'conexao-event-importer' ), $payload['events_cleaned'], 'events' ); ?>
					<?php $this->render_stat( __( 'Attachments deleted', 'conexao-event-importer' ), $payload['attachments_deleted'], 'attachments' ); ?>
					<?php $this->render_stat( __( 'Shared attachments preserved', 'conexao-event-importer' ), $payload['attachments_preserved'], 'preserved' ); ?>
					<?php $this->render_stat( __( 'Other records cleaned', 'conexao-event-importer' ), $payload['other_records_cleaned'], 'other' ); ?>
					<?php $this->render_stat( __( 'Items needing attention', 'conexao-event-importer' ), $payload['technical_attention'], 'attention' ); ?>
				</div>
			</div>

			<p class="description conexao-cleanup-safety-note"><?php esc_html_e( 'Media is deleted through WordPress only after importer ownership and all known content, metadata, featured-image, and event-reference checks pass. Technical details remain in the server-side cleanup log.', 'conexao-event-importer' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render one summary number.
	 *
	 * @param string $label Display label.
	 * @param int    $value Summary value.
	 * @param string $key   Data attribute key.
	 */
	private function render_stat( string $label, int $value, string $key ) {
		?>
		<div class="conexao-cleanup-stat">
			<span class="conexao-cleanup-stat-label"><?php echo esc_html( $label ); ?></span>
			<strong data-conexao-cleanup-stat="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( (string) $value ); ?></strong>
		</div>
		<?php
	}

	/**
	 * Build the safe status shape exposed to the admin browser.
	 *
	 * @return array Safe aggregate payload.
	 */
	private function status_payload(): array {
		$state  = $this->runner->read_run_state();
		$status = isset( $state['status'] ) ? (string) $state['status'] : '';
		$active = in_array( $status, array( Conexao_Event_Cleanup_Run::STATUS_QUEUED, Conexao_Event_Cleanup_Run::STATUS_RUNNING ), true );
		$total  = (int) ( $state['total_candidates'] ?? 0 );
		$done   = (int) ( $state['records_processed'] ?? 0 );

		return array(
			'status'                => $status ? $status : 'ready',
			'status_label'          => $this->status_label( $status ),
			'message'               => $active ? __( 'Processing obsolete events and associated media.', 'conexao-event-importer' ) : __( 'No cleanup is currently running.', 'conexao-event-importer' ),
			'active'                => $active,
			'progress'              => $total > 0 ? min( 100, (int) floor( ( $done / $total ) * 100 ) ) : ( $active ? 0 : 100 ),
			'events_cleaned'        => (int) ( $state['events_deleted'] ?? 0 ),
			'attachments_deleted'   => (int) ( $state['images_deleted'] ?? 0 ),
			'attachments_preserved' => (int) ( $state['images_preserved'] ?? 0 ),
			'other_records_cleaned' => (int) ( $state['other_records_cleaned'] ?? 0 ),
			'technical_attention'   => (int) ( $state['technical_attention'] ?? 0 ) + count( $state['failed_events_final'] ?? array() ),
		);
	}

	/**
	 * Map internal statuses to the operator vocabulary.
	 *
	 * @param string $status Internal status.
	 * @return string Operator-facing label.
	 */
	private function status_label( string $status ): string {
		$labels = array(
			'queued'                 => __( 'Queued', 'conexao-event-importer' ),
			'running'                => __( 'Running', 'conexao-event-importer' ),
			'completed'              => __( 'Completed', 'conexao-event-importer' ),
			'completed_with_errors'  => __( 'Completed with issues', 'conexao-event-importer' ),
			'paused_capacity'        => __( 'Completed with issues', 'conexao-event-importer' ),
			'paused_capacity_review' => __( 'Completed with issues', 'conexao-event-importer' ),
			'failed'                 => __( 'Failed', 'conexao-event-importer' ),
			'cancelled'              => __( 'Completed with issues', 'conexao-event-importer' ),
			'ready'                  => __( 'Ready', 'conexao-event-importer' ),
		);

		return $labels[ $status ] ?? __( 'Ready', 'conexao-event-importer' );
	}
}
