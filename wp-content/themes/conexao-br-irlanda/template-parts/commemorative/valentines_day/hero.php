<?php
/**
 * Valentine's Day package — homepage-hero content.
 *
 * ONE package, TWO separate occasions. This template reads the EVENT KEY and picks
 * the occasion's own copy pair; it never merges the records and never treats one
 * occasion as a translation of the other.
 *
 *   - `valentines_day`      → international Valentine's Day, 7–14 February.
 *   - `dia_dos_namorados`   → Dia dos Namorados, 12 June (Brazil).
 *   - anything else         → the international copy, which is the package default.
 *
 * The rule the Portuguese copy obeys: in Brazil "Dia dos Namorados" is 12 June, and
 * 14 February is called "Valentine's Day". Translating one onto the other would be
 * wrong in both directions, so the two fallbacks are written independently.
 *
 * The record's `_ce_heading` / `_ce_subheading` / `_ce_cta_*` always win over these
 * defaults, which is how an editor adds a year-specific line without a code change.
 *
 * No modal, no dismissal state, no JavaScript dependency of its OWN: the homepage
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

// Normalise the key once: `dia-dos-namorados-2027` and `dia_dos_namorados` agree.
$ce_key             = str_replace( '-', '_', strtolower( (string) $ce_event->event_key ) );
$ce_is_namorados    = false !== strpos( $ce_key, 'namorados' );

if ( $ce_is_namorados ) {
	$ce_default_heading = $ce_english
		? __( 'Dia dos Namorados: 12 June', 'conexao-br-irlanda' )
		: __( 'Dia dos Namorados: 12 de junho', 'conexao-br-irlanda' );
	$ce_default_copy    = $ce_english
		? __( 'In Brazil, June belongs to Santo Antônio — the matchmaker saint — and the 12th is our own day for couples. If you are far from home, here is how to mark it in Dublin.', 'conexao-br-irlanda' )
		: __( 'No Brasil, junho é o mês de Santo Antônio, o santo casamenteiro, e o dia 12 é o nosso. Se você está longe de casa, aqui vai um jeito de comemorar em Dublin sem deixar a data passar.', 'conexao-br-irlanda' );
	$ce_default_kicker  = $ce_english
		? __( 'Dia dos Namorados · 12 June', 'conexao-br-irlanda' )
		: __( 'Dia dos Namorados · 12 de junho', 'conexao-br-irlanda' );
	$ce_default_cta     = $ce_english
		? __( 'See where to celebrate', 'conexao-br-irlanda' )
		: __( 'Ver onde comemorar', 'conexao-br-irlanda' );
} else {
	$ce_default_heading = $ce_english
		? __( 'Valentine\'s Day in Dublin', 'conexao-br-irlanda' )
		: __( 'Valentine\'s Day: 14 de fevereiro', 'conexao-br-irlanda' );
	$ce_default_copy    = $ce_english
		? __( 'The relics of St Valentine are kept in Dublin, at Whitefriar Street Church. Flowers, dinner and a walk through the city: 14 February has its own tradition here.', 'conexao-br-irlanda' )
		: __( 'As relíquias de São Valentim estão guardadas em Dublin, na igreja da Whitefriar Street. Flores, jantar e um passeio pela cidade: o 14 de fevereiro aqui tem tradição própria.', 'conexao-br-irlanda' );
	$ce_default_kicker  = $ce_english
		? __( 'Valentine\'s Day · 14 February', 'conexao-br-irlanda' )
		: __( 'Valentine\'s Day · 14 de fevereiro', 'conexao-br-irlanda' );
	$ce_default_cta     = $ce_english
		? __( 'See where to celebrate', 'conexao-br-irlanda' )
		: __( 'Ver onde comemorar', 'conexao-br-irlanda' );
}

/*
 * Artwork contract. The supplied 16:9 scene serves BOTH occasions: one red satin
 * ribbon curled into a heart on a stone ledge, with Dublin's Ha'penny Bridge and a
 * Rio de Janeiro mountain across the water at sunset. One artwork, one description —
 * the two occasions differ in their copy, never in a second image, and neither is
 * ever treated as the other's translation.
 *
 * It is a real <img> — intrinsic width/height (so the band never shifts), two local
 * WebP candidates and an honest `sizes` — never a CSS background. The drawn heart and
 * thread survive as the package's small decorative mark beside the kicker,
 * `aria-hidden` and unreachable by keyboard.
 */
$ce_art_uri = get_template_directory_uri() . '/assets/images/presentations/valentines_day/';

$ce_art_alt = $ce_english
	? __( 'A red satin ribbon curled into a heart on a stone ledge, with Dublin\'s Ha\'penny Bridge and a Rio de Janeiro mountain across the water at sunset.', 'conexao-br-irlanda' )
	: __( 'Um fio de cetim vermelho enrolado em forma de coração sobre um peitoril de pedra, com a Ha\'penny Bridge de Dublin e um morro do Rio de Janeiro do outro lado da água ao pôr do sol.', 'conexao-br-irlanda' );

$ce_heading  = '' !== (string) $ce_event->heading ? (string) $ce_event->heading : $ce_default_heading;
$ce_copy     = '' !== (string) $ce_event->subheading ? (string) $ce_event->subheading : $ce_default_copy;
$ce_cta      = '' !== (string) $ce_event->cta_label ? (string) $ce_event->cta_label : $ce_default_cta;
$ce_kicker   = $ce_default_kicker;
$ce_cta_href = '' !== (string) $ce_event->cta_url ? (string) $ce_event->cta_url : conexao_lang_url( '/eventos/' );
?>
<div class="ce-heart-hero ce-hero" data-ce-occasion="<?php echo esc_attr( $ce_is_namorados ? 'dia_dos_namorados' : 'valentines_day' ); ?>">
	<figure class="ce-heart-hero__art">
		<img
			class="ce-heart-hero__image"
			src="<?php echo esc_url( $ce_art_uri . 'valentines-day-hero-832.webp' ); ?>"
			srcset="<?php echo esc_url( $ce_art_uri . 'valentines-day-hero-640.webp' ); ?> 640w, <?php echo esc_url( $ce_art_uri . 'valentines-day-hero-832.webp' ); ?> 832w"
			sizes="(max-width: 720px) calc(100vw - 48px), 420px"
			width="832"
			height="467"
			alt="<?php echo esc_attr( $ce_art_alt ); ?>"
			loading="lazy"
			decoding="async"
			draggable="false"
		>
	</figure>
	<div class="ce-heart-hero__body">
		<p class="ce-heart-hero__kicker">
			<?php
			get_template_part(
				'template-parts/commemorative/valentines_day/motif',
				null,
				array( 'class' => 'ce-heart-hero__mark' )
			);
			?>
			<span class="ce-heart-hero__kicker-text"><?php echo esc_html( $ce_kicker ); ?></span>
		</p>
		<h2 class="ce-heart-hero__title" id="ce-heart-hero-title"><?php echo esc_html( $ce_heading ); ?></h2>
		<p class="ce-heart-hero__copy" id="ce-heart-hero-copy"><?php echo esc_html( $ce_copy ); ?></p>
		<div class="ce-heart-hero__actions">
			<a class="btn btn-primary ce-heart-hero__cta" href="<?php echo esc_url( $ce_cta_href ); ?>">
				<?php echo esc_html( $ce_cta ); ?>
			</a>
		</div>
	</div>
</div>
