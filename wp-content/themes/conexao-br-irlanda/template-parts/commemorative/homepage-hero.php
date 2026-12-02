<?php
/**
 * Shared homepage-hero placement shell.
 *
 * A reusable component (r10 §7.3): the shell owns the placement wrapper, the
 * package design tokens and the layout; the package supplies its own content
 * template. The shell contains no event identity, so no template ever tests for
 * a holiday again.
 *
 * TWO PRESENTATIONS, ONE COMPONENT
 *
 * 1. **The band** (default). The content template is printed once inside
 *    `.ce-hero-shell`, exactly as it always was.
 * 2. **The welcome dialog** (a placement that declares `options.welcome`). The SAME
 *    single content template is printed once inside a native `<dialog>` that ships
 *    **CLOSED** — a server-rendered `open` would be a non-modal in-flow card — plus a
 *    compact fallback card. The shared controller
 *    (`assets/js/commemorative.js` → `createWelcomeDialog()`) promotes the dialog with
 *    `showModal()` on the first eligible homepage view of a tab session, and the
 *    signed private preview auto-opens the SAME modal.
 *
 * Why the shell owns it: the contract is identical for every package that opts in (a
 * closed dialog, one shared close control, one fallback card, one parse-time
 * capability guard, one set of `data-ce-welcome*` hooks), so no package may ship a
 * second copy of it. The celebration's identity stays in its own content template and
 * stylesheet; the shell adds no artwork and no palette.
 *
 * No-JS contract (r10 §7.8): without JavaScript — or without `showModal()` — the
 * dialog stays closed and the compact fallback card (the record's heading and the
 * same destination) carries the message, never as an inline dialog.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || empty( $ce['placement'] ) || empty( $ce['package']['slug'] ) ) {
	return;
}

$ce_attributes  = conexao_commemorative_wrapper_attributes( $ce );
$ce_content     = isset( $ce['placement']['content'] ) ? (string) $ce['placement']['content'] : '';
$ce_has_content = ( '' !== $ce_content && conexao_commemorative_theme_file_exists( $ce_content . '.php' ) );

$ce_welcome = array();

if ( isset( $ce['placement']['options']['welcome'] ) && is_array( $ce['placement']['options']['welcome'] ) ) {
	$ce_welcome = $ce['placement']['options']['welcome'];
}

$ce_slug       = (string) $ce['package']['slug'];
$ce_event      = isset( $ce['event'] ) ? $ce['event'] : null;
$ce_locale     = function_exists( 'conexao_current_locale' ) ? conexao_current_locale() : '';
$ce_english    = in_array( $ce_locale, array( 'en_US', 'en_GB', 'en' ), true );
$ce_is_preview = function_exists( 'conexao_commemorative_is_preview' ) && conexao_commemorative_is_preview();
?>
<div<?php echo $ce_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by conexao_commemorative_wrapper_attributes(). ?>>
	<?php
	/*
	 * No-JS contract (r10 §7.8): a hero that the package reveals from script must
	 * still be readable when JavaScript is unavailable, and a control that cannot
	 * work without script must not be offered. The shell owns this rule once, so
	 * every package inherits it.
	 */
	?>
	<noscript>
		<style>
			.ce-placement--homepage_hero [data-ce-reveal] { display: grid !important; }
			.ce-placement--homepage_hero [data-ce-dismiss] { display: none !important; }
		</style>
	</noscript>
	<div class="ce-hero-shell">
		<?php if ( empty( $ce_welcome ) ) : ?>
			<?php
			if ( $ce_has_content ) {
				get_template_part( $ce_content, null, array( 'ce' => $ce ) );
			}
			?>
		<?php else : ?>
			<?php
			/*
			 * --- The welcome dialog --------------------------------------------------
			 * The dismissal key is derived from the EVENT KEY (never a post ID, never a
			 * package constant), so two occasions that share one visual identity
			 * (Valentine's Day / Dia dos Namorados, Mothering Sunday / Dia das Mães) each
			 * keep their own tab-session dismissal.
			 */
			$ce_event_key   = ( $ce_event && ! empty( $ce_event->event_key ) ) ? (string) $ce_event->event_key : '';
			$ce_key_source  = '' !== $ce_event_key ? $ce_event_key : $ce_slug;
			$ce_storage_key = 'ce_welcome_dismissed_' . preg_replace( '/[^a-z0-9_]+/', '_', strtolower( $ce_key_source ) );

			$ce_dialog_id   = 'ce-welcome-dialog-' . sanitize_html_class( $ce_slug );
			$ce_labelledby  = isset( $ce_welcome['labelledby'] ) ? sanitize_html_class( (string) $ce_welcome['labelledby'] ) : '';
			$ce_describedby = isset( $ce_welcome['describedby'] ) ? sanitize_html_class( (string) $ce_welcome['describedby'] ) : '';

			$ce_close_label = $ce_english ? __( 'Close', 'conexao-br-irlanda' ) : __( 'Fechar', 'conexao-br-irlanda' );

			$ce_preview_label = $ce_english
				? __( 'Open the welcome preview', 'conexao-br-irlanda' )
				: __( 'Abrir a pré-visualização do boas-vindas', 'conexao-br-irlanda' );

			/*
			 * The fallback card is the degraded, no-JS presentation: the record's own
			 * heading (or its title) and the record's own destination, defaulting to the
			 * shared calendar — the same default every one of these packages already uses
			 * for its own CTA. No second copy of the artwork, the paragraph or the hero.
			 */
			$ce_fallback_title = isset( $ce['package']['label'] ) ? (string) $ce['package']['label'] : $ce_slug;

			if ( $ce_event && '' !== (string) $ce_event->heading ) {
				$ce_fallback_title = (string) $ce_event->heading;
			} elseif ( $ce_event && '' !== (string) $ce_event->title ) {
				$ce_fallback_title = (string) $ce_event->title;
			}

			$ce_fallback_cta = ( $ce_event && '' !== (string) $ce_event->cta_label )
				? (string) $ce_event->cta_label
				: ( $ce_english ? __( 'See the events calendar', 'conexao-br-irlanda' ) : __( 'Ver a agenda de eventos', 'conexao-br-irlanda' ) );

			$ce_fallback_href = ( $ce_event && '' !== (string) $ce_event->cta_url )
				? (string) $ce_event->cta_url
				: conexao_lang_url( '/eventos/' );
			?>
			<div
				class="ce-welcome"
				data-ce-welcome
				data-ce-welcome-key="<?php echo esc_attr( $ce_storage_key ); ?>"
				<?php echo $ce_is_preview ? 'data-ce-welcome-preview="1"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute, no user data. ?>
			>
				<script>
				/*
				 * Progressive-enhancement guard. Parse-time only: it asks the browser whether a
				 * modal dialog is really available and, if so, marks the page `pending` so the
				 * compact fallback card is hidden before first paint (no flash of a card that
				 * is about to become a modal). If the package script never takes the claim by
				 * DOMContentLoaded, the same guard reveals the fallback instead. Nothing is
				 * stored, calculated or decided here: never a date, never a dismissal rule.
				 */
				(function () {
					try {
						var html = document.documentElement;
						var probe = document.createElement('dialog');

						if (!probe || typeof probe.showModal !== 'function') {
							return;
						}

						html.setAttribute('data-ce-welcome-state', 'pending');

						var revealFallback = function () {
							if ('pending' === html.getAttribute('data-ce-welcome-state')) {
								html.setAttribute('data-ce-welcome-state', 'fallback');
							}
						};

						if ('loading' === document.readyState) {
							document.addEventListener('DOMContentLoaded', revealFallback);
						} else {
							revealFallback();
						}
					} catch (error) {
						/* No dialog support: the fallback card stays visible, exactly as rendered. */
					}
				}());
				</script>
				<dialog
					class="ce-welcome__dialog"
					id="<?php echo esc_attr( $ce_dialog_id ); ?>"
					data-ce-welcome-dialog
					<?php echo $ce_is_preview ? 'data-ce-welcome-preview="1"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute, no user data. ?>
					<?php if ( '' !== $ce_labelledby ) : ?>
						aria-labelledby="<?php echo esc_attr( $ce_labelledby ); ?>"
					<?php else : ?>
						aria-label="<?php echo esc_attr( $ce_fallback_title ); ?>"
					<?php endif; ?>
					<?php if ( '' !== $ce_describedby ) : ?>
						aria-describedby="<?php echo esc_attr( $ce_describedby ); ?>"
					<?php endif; ?>
				>
					<?php
					/*
					 * Fail closed (r10 §7.8): the close control ships `hidden` and is revealed
					 * only by the controller that can actually close a modal. A visitor without
					 * JavaScript never meets a button that cannot work.
					 */
					?>
					<button
						type="button"
						class="ce-welcome__close"
						data-ce-welcome-close
						hidden
					>
						<span class="ce-welcome__close-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" focusable="false"><path d="M6 6l12 12M18 6L6 18"></path></svg>
						</span>
						<span class="ce-welcome__close-label"><?php echo esc_html( $ce_close_label ); ?></span>
					</button>
					<div class="ce-welcome__body">
						<?php
						if ( $ce_has_content ) {
							get_template_part( $ce_content, null, array( 'ce' => $ce ) );
						}
						?>
					</div>
				</dialog>
				<div class="ce-welcome__fallback" data-ce-welcome-fallback>
					<p class="ce-welcome__fallback-title"><?php echo esc_html( $ce_fallback_title ); ?></p>
					<a class="btn btn-primary ce-welcome__fallback-cta" href="<?php echo esc_url( $ce_fallback_href ); ?>">
						<?php echo esc_html( $ce_fallback_cta ); ?>
					</a>
					<button
						type="button"
						class="ce-welcome__preview-trigger"
						data-ce-welcome-preview-open
						hidden
					>
						<?php echo esc_html( $ce_preview_label ); ?>
					</button>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
