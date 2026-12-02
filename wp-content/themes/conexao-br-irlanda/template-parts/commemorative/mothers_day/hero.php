<?php
/**
 * Mother's Day package — homepage-hero content.
 *
 * ONE package, TWO separate occasions with DIFFERENT dates. This template reads the
 * EVENT KEY and picks the occasion's own copy pair:
 *
 *   - `mothering_sunday` / `mothers_day_ie` → Mothering Sunday, fourth Sunday of Lent
 *     (Ireland). The date moves every year and is maintained by an editor.
 *   - `dia_das_maes`                        → Dia das Mães, second Sunday of May
 *     (Brazil).
 *   - anything else                          → the Irish copy, which is the package
 *     default for a site served from Ireland.
 *
 * It never derives one date from the other, never derives either from Easter, and
 * never presents the two as a translation pair.
 *
 * The inclusive rule this template enforces in BOTH languages: it thanks "the
 * mothers and mother figures in our lives". It never assumes the reader is a mother,
 * has a mother, or wants to celebrate — and it contains no "perfect mother" imagery.
 *
 * The record's `_ce_heading` / `_ce_subheading` / `_ce_cta_*` always win.
 *
 * No modal, no dismissal state and no JavaScript dependency of its OWN: the homepage
 * presentation is the shared welcome dialog, so this template renders the celebration
 * ONCE inside the closed `<dialog>` that
 * `template-parts/commemorative/homepage-hero.php` owns (`options.welcome` in the
 * package registry), and the shell owns the no-JS fallback.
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

// Normalise the key: `dia-das-maes-2027` and `dia_das_maes` agree.
$ce_key          = str_replace( '-', '_', strtolower( (string) $ce_event->event_key ) );
$ce_is_dia_maes  = false !== strpos( $ce_key, 'dia_das_maes' );

if ( $ce_is_dia_maes ) {
	$ce_default_heading = $ce_english
		? __( 'Dia das Mães', 'conexao-br-irlanda' )
		: __( 'Dia das Mães', 'conexao-br-irlanda' );
	$ce_default_copy    = $ce_english
		? __( 'In Brazil, Mother\'s Day is always the second Sunday of May. Far from home, the Sunday lunch becomes a video call — so we gathered what you can do in Dublin to mark the day.', 'conexao-br-irlanda' )
		: __( 'No Brasil, o Dia das Mães é sempre o segundo domingo de maio. Longe de casa, o almoço de domingo vira chamada de vídeo — e a gente junta aqui o que dá para fazer em Dublin para a data não passar em branco.', 'conexao-br-irlanda' );
	$ce_default_kicker  = $ce_english
		? __( 'Dia das Mães · second Sunday of May', 'conexao-br-irlanda' )
		: __( 'Dia das Mães · segundo domingo de maio', 'conexao-br-irlanda' );
	$ce_default_cta     = $ce_english
		? __( 'See Dia das Mães ideas', 'conexao-br-irlanda' )
		: __( 'Ver ideias para o Dia das Mães', 'conexao-br-irlanda' );
} else {
	$ce_default_heading = $ce_english
		? __( 'Mothering Sunday', 'conexao-br-irlanda' )
		: __( 'Mothering Sunday na Irlanda', 'conexao-br-irlanda' );
	$ce_default_copy    = $ce_english
		? __( 'In Ireland, Mothering Sunday falls on the fourth Sunday of Lent, so the date moves every year. It began as the day you walked back to the church where you were baptised; today it is the day we say thank you to the mothers and mother figures in our lives.', 'conexao-br-irlanda' )
		: __( 'Na Irlanda, o Mothering Sunday cai no quarto domingo da Quaresma, por isso a data muda todo ano. Nasceu como o dia de voltar à igreja onde você foi batizado; hoje é o dia de agradecer às mães e às figuras maternas da nossa vida.', 'conexao-br-irlanda' );
	$ce_default_kicker  = $ce_english
		? __( 'Mothering Sunday · fourth Sunday of Lent', 'conexao-br-irlanda' )
		: __( 'Mothering Sunday · quarto domingo da Quaresma', 'conexao-br-irlanda' );
	$ce_default_cta     = $ce_english
		? __( 'See Mothering Sunday ideas', 'conexao-br-irlanda' )
		: __( 'Ver ideias para o Mothering Sunday', 'conexao-br-irlanda' );
}

$ce_heading  = '' !== (string) $ce_event->heading ? (string) $ce_event->heading : $ce_default_heading;
$ce_copy     = '' !== (string) $ce_event->subheading ? (string) $ce_event->subheading : $ce_default_copy;
$ce_cta      = '' !== (string) $ce_event->cta_label ? (string) $ce_event->cta_label : $ce_default_cta;
$ce_cta_href = '' !== (string) $ce_event->cta_url ? (string) $ce_event->cta_url : conexao_lang_url( '/eventos/' );

/*
 * Artwork contract. The supplied 16:9 scene serves BOTH Sundays: one golden
 * heart-shaped frame holding pink and ivory flowers and green foliage, on a stone
 * ledge, with an Irish round tower and a Rio de Janeiro mountain across the bay at
 * sunset. One artwork, one description — the two occasions differ in their copy,
 * never in a second image, and neither date is ever derived from the other.
 *
 * It is a real <img> — intrinsic width/height (so the band never shifts), two local
 * WebP candidates and an honest `sizes` — never a CSS background. The drawn cradle
 * thread survives as the package's small decorative mark beside the kicker,
 * `aria-hidden` and unreachable by keyboard.
 */
$ce_art_uri = get_template_directory_uri() . '/assets/images/presentations/mothers_day/';

$ce_art_alt = $ce_english
	? __( 'A golden heart-shaped frame filled with pink and ivory flowers and green leaves, standing on a stone ledge, with an Irish round tower and a Rio de Janeiro mountain across the bay at sunset.', 'conexao-br-irlanda' )
	: __( 'Uma moldura dourada em forma de coração com flores rosadas e marfim e folhas verdes, sobre um peitoril de pedra, com uma torre irlandesa e um morro do Rio de Janeiro do outro lado da baía ao pôr do sol.', 'conexao-br-irlanda' );
?>
<div class="ce-cradle-hero ce-hero" data-ce-occasion="<?php echo esc_attr( $ce_is_dia_maes ? 'dia_das_maes' : 'mothering_sunday' ); ?>">
	<figure class="ce-cradle-hero__art">
		<img
			class="ce-cradle-hero__image"
			src="<?php echo esc_url( $ce_art_uri . 'mothers-day-hero-832.webp' ); ?>"
			srcset="<?php echo esc_url( $ce_art_uri . 'mothers-day-hero-640.webp' ); ?> 640w, <?php echo esc_url( $ce_art_uri . 'mothers-day-hero-832.webp' ); ?> 832w"
			sizes="(max-width: 720px) calc(100vw - 64px), 420px"
			width="832"
			height="467"
			alt="<?php echo esc_attr( $ce_art_alt ); ?>"
			loading="lazy"
			decoding="async"
			draggable="false"
		>
	</figure>
	<div class="ce-cradle-hero__body">
		<p class="ce-cradle-hero__kicker">
			<?php
			get_template_part(
				'template-parts/commemorative/mothers_day/motif',
				null,
				array( 'class' => 'ce-cradle-hero__mark' )
			);
			?>
			<span class="ce-cradle-hero__kicker-text"><?php echo esc_html( $ce_default_kicker ); ?></span>
		</p>
		<h2 class="ce-cradle-hero__title" id="ce-cradle-hero-title"><?php echo esc_html( $ce_heading ); ?></h2>
		<p class="ce-cradle-hero__copy" id="ce-cradle-hero-copy"><?php echo esc_html( $ce_copy ); ?></p>
		<div class="ce-cradle-hero__actions">
			<a class="btn btn-primary ce-cradle-hero__cta" href="<?php echo esc_url( $ce_cta_href ); ?>">
				<?php echo esc_html( $ce_cta ); ?>
			</a>
		</div>
	</div>
</div>
