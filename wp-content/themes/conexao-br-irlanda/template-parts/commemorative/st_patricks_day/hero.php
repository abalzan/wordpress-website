<?php
/**
 * St Patrick's Day package — homepage-hero content ("São Patrício, a Irlanda e nós").
 *
 * The celebration is rendered ONCE, inside the closed `<dialog>` that the shared
 * shell `template-parts/commemorative/homepage-hero.php` owns (`options.welcome` in
 * the package registry); the shell and the shared controller own the modal, the
 * tab-session dismissal and the no-JS fallback, so this template adds none of them.
 *
 * Copy contract: the event record's `_ce_heading` / `_ce_subheading` / `_ce_cta_*`
 * always win; otherwise the bilingual default below applies. Every word is real
 * localised HTML, never part of the artwork.
 *
 * The cultural rule this template enforces: 17 March is Ireland's national day and
 * this community is a guest at it. The copy therefore says "we walk in with it" —
 * it never claims the day, never pretends the parade is ours, and never dresses the
 * community up in a green costume. No leprechaun, no pot of gold, no rainbow.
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
	: ( $ce_english ? __( 'St Patrick\'s Day, Ireland and us', 'conexao-br-irlanda' ) : __( 'São Patrício, a Irlanda e nós', 'conexao-br-irlanda' ) );

$ce_copy = '' !== (string) $ce_event->subheading
	? (string) $ce_event->subheading
	: ( $ce_english
		? __( 'On 17 March Ireland opens its doors: parades, sessions and community. We walk in with it — and we gather here where to follow the celebrations in Dublin.', 'conexao-br-irlanda' )
		: __( 'No dia 17 de março a Irlanda abre as portas: desfile, música e comunidade. A gente entra junto — e reúne aqui onde acompanhar a festa em Dublin.', 'conexao-br-irlanda' ) );

$ce_cta = '' !== (string) $ce_event->cta_label
	? (string) $ce_event->cta_label
	: ( $ce_english ? __( 'See the programme', 'conexao-br-irlanda' ) : __( 'Ver a programação', 'conexao-br-irlanda' ) );

$ce_cta_href = '' !== (string) $ce_event->cta_url ? (string) $ce_event->cta_url : conexao_lang_url( '/eventos/' );

$ce_kicker = $ce_english
	? __( 'St Patrick\'s Day · 17 March', 'conexao-br-irlanda' )
	: __( 'São Patrício · 17 de março', 'conexao-br-irlanda' );

/*
 * Artwork contract. The supplied 16:9 scene is the band's art column: one fresh
 * clover on a mossy ledge above the Liffey, with Dublin's Ha'penny Bridge and the
 * city behind it. It is a real <img> — intrinsic width/height (so the band never
 * shifts), two local WebP candidates and an honest `sizes` — never a CSS background.
 *
 * The drawn shamrock is NOT this artwork: it survives as the package's small
 * decorative mark beside the kicker, `aria-hidden` and unreachable by keyboard. No
 * heading, no sentence and no button is ever baked into an image.
 */
$ce_art_uri = get_template_directory_uri() . '/assets/images/presentations/st_patricks_day/';

$ce_art_alt = $ce_english
	? __( 'A fresh green clover with water droplets on its leaves, on a mossy stone ledge beside the River Liffey, with Dublin\'s Ha\'penny Bridge and the city skyline behind it in golden evening light.', 'conexao-br-irlanda' )
	: __( 'Um trevo verde e viçoso com gotas de água nas folhas, sobre um muro de pedra com musgo junto ao rio Liffey, com a Ha\'penny Bridge e o casario de Dublin ao fundo na luz dourada do fim da tarde.', 'conexao-br-irlanda' );
?>
<div class="ce-shamrock-hero ce-hero">
	<figure class="ce-shamrock-hero__art">
		<img
			class="ce-shamrock-hero__image"
			src="<?php echo esc_url( $ce_art_uri . 'st-patricks-day-hero-832.webp' ); ?>"
			srcset="<?php echo esc_url( $ce_art_uri . 'st-patricks-day-hero-640.webp' ); ?> 640w, <?php echo esc_url( $ce_art_uri . 'st-patricks-day-hero-832.webp' ); ?> 832w"
			sizes="(max-width: 640px) calc(100vw - 64px), 420px"
			width="832"
			height="467"
			alt="<?php echo esc_attr( $ce_art_alt ); ?>"
			loading="lazy"
			decoding="async"
			draggable="false"
		>
	</figure>
	<div class="ce-shamrock-hero__body">
		<p class="ce-shamrock-hero__kicker">
			<?php
			get_template_part(
				'template-parts/commemorative/st_patricks_day/motif',
				null,
				array( 'class' => 'ce-shamrock-hero__mark' )
			);
			?>
			<span class="ce-shamrock-hero__kicker-text"><?php echo esc_html( $ce_kicker ); ?></span>
		</p>
		<h2 class="ce-shamrock-hero__title" id="ce-shamrock-hero-title"><?php echo esc_html( $ce_heading ); ?></h2>
		<p class="ce-shamrock-hero__copy" id="ce-shamrock-hero-copy"><?php echo esc_html( $ce_copy ); ?></p>
		<div class="ce-shamrock-hero__actions">
			<a class="btn btn-primary ce-shamrock-hero__cta" href="<?php echo esc_url( $ce_cta_href ); ?>">
				<?php echo esc_html( $ce_cta ); ?>
			</a>
		</div>
	</div>
</div>
