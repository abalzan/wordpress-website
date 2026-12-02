<?php
/**
 * Easter package — homepage-hero content ("Páscoa, tempo de recomeçar").
 *
 * The celebration is rendered ONCE, inside the closed `<dialog>` that the shared
 * shell `template-parts/commemorative/homepage-hero.php` owns (`options.welcome` in
 * the package registry). The shell and the shared controller promote it to a modal
 * on the homepage and own the no-JS fallback, so nothing here depends on JavaScript
 * and there is no dismissal state to get wrong.
 *
 * Copy contract:
 *   - the event record's `_ce_heading` / `_ce_subheading` / `_ce_cta_*` always win;
 *   - otherwise the package supplies its own bilingual default below;
 *   - every heading, sentence and button is real localised HTML — never baked into
 *     the artwork — so it reflows, translates, zooms and reads out loud.
 *
 * The one cultural rule this template enforces: Easter is spring in Ireland and
 * AUTUMN in Brazil. The Portuguese copy never says "primavera" about Brazil. That
 * is why the two languages are written independently rather than translated.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['event'] ) ) {
	return;
}

$ce_event   = $ce['event'];
$ce_locale  = function_exists( 'conexao_current_locale' ) ? conexao_current_locale() : '';
$ce_english = in_array( $ce_locale, array( 'en_US', 'en_GB', 'en' ), true );

$ce_heading = '' !== (string) $ce_event->heading
	? (string) $ce_event->heading
	: ( $ce_english ? __( 'Easter, a season of renewal', 'conexao-br-irlanda' ) : __( 'Páscoa, tempo de recomeçar', 'conexao-br-irlanda' ) );

$ce_copy = '' !== (string) $ce_event->subheading
	? (string) $ce_event->subheading
	: ( $ce_english
		? __( 'Ireland is waking up to spring while Brazil moves into autumn light. Here, Easter is family, rest and a fresh start — and not only chocolate. This is what is happening around Dublin.', 'conexao-br-irlanda' )
		: __( 'A Irlanda acorda na primavera enquanto o Brasil entra na luz do outono. Por aqui, a Páscoa é família, descanso e recomeço — e não só chocolate. Veja o que acontece em Dublin.', 'conexao-br-irlanda' ) );

$ce_cta = '' !== (string) $ce_event->cta_label
	? (string) $ce_event->cta_label
	: ( $ce_english ? __( 'See the Easter calendar', 'conexao-br-irlanda' ) : __( 'Ver a agenda da Páscoa', 'conexao-br-irlanda' ) );

$ce_cta_href = '' !== (string) $ce_event->cta_url ? (string) $ce_event->cta_url : conexao_lang_url( '/eventos/' );

$ce_kicker = $ce_english
	? __( 'Easter · Ireland and Brazil', 'conexao-br-irlanda' )
	: __( 'Páscoa · Irlanda e Brasil', 'conexao-br-irlanda' );

/*
 * Artwork contract. The supplied 16:9 scene is the band's art column: one decorated
 * egg opening into a sprout, spring blossom, and an Irish round tower with a Rio de
 * Janeiro mountain across the bay. It is a real <img> — intrinsic width/height (so
 * the band never shifts), two local WebP candidates and an honest `sizes` — never a
 * CSS background, so the browser can pick a file and a screen reader can describe it.
 *
 * The drawn motif is NOT this artwork: it survives as the package's small decorative
 * mark beside the kicker, `aria-hidden` and unreachable by keyboard. No heading, no
 * sentence and no button is ever baked into an image.
 */
$ce_art_uri = get_template_directory_uri() . '/assets/images/presentations/easter/';

$ce_art_alt = $ce_english
	? __( 'A painted ivory egg, banded with green leaves, cracked open around a green sprout; white lilies and pink blossom in the grass in front, with an Irish round tower and a Rio de Janeiro mountain across the bay behind at sunrise.', 'conexao-br-irlanda' )
	: __( 'Um ovo de casca marfim pintado com folhas verdes, aberto em volta de um broto verde; lírios brancos e flores cor-de-rosa na grama à frente e, ao fundo, uma torre irlandesa e um morro do Rio de Janeiro diante da baía ao amanhecer.', 'conexao-br-irlanda' );
?>
<div class="ce-easter-hero ce-hero">
	<figure class="ce-easter-hero__art">
		<img
			class="ce-easter-hero__image"
			src="<?php echo esc_url( $ce_art_uri . 'easter-hero-832.webp' ); ?>"
			srcset="<?php echo esc_url( $ce_art_uri . 'easter-hero-640.webp' ); ?> 640w, <?php echo esc_url( $ce_art_uri . 'easter-hero-832.webp' ); ?> 832w"
			sizes="(max-width: 640px) calc(100vw - 64px), 420px"
			width="832"
			height="467"
			alt="<?php echo esc_attr( $ce_art_alt ); ?>"
			loading="lazy"
			decoding="async"
			draggable="false"
		>
	</figure>
	<div class="ce-easter-hero__body">
		<p class="ce-easter-hero__kicker">
			<?php
			get_template_part(
				'template-parts/commemorative/easter/motif',
				null,
				array(
					'id'    => 'hero',
					'class' => 'ce-easter-hero__mark',
				)
			);
			?>
			<span class="ce-easter-hero__kicker-text"><?php echo esc_html( $ce_kicker ); ?></span>
		</p>
		<h2 class="ce-easter-hero__title" id="ce-easter-hero-title"><?php echo esc_html( $ce_heading ); ?></h2>
		<p class="ce-easter-hero__copy" id="ce-easter-hero-copy"><?php echo esc_html( $ce_copy ); ?></p>
		<div class="ce-easter-hero__actions">
			<a class="btn btn-primary ce-easter-hero__cta" href="<?php echo esc_url( $ce_cta_href ); ?>">
				<?php echo esc_html( $ce_cta ); ?>
			</a>
		</div>
	</div>
</div>
