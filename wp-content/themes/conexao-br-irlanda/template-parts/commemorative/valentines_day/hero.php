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
 * No modal, no dismissal state, no JavaScript dependency: the shared hero shell owns
 * the no-JS rules and this template is a plain server-rendered band.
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
	$ce_default_alt     = $ce_english
		? __( 'A heart drawn in a single continuous dark red line, with a rose-coloured thread curling away from its tip.', 'conexao-br-irlanda' )
		: __( 'Um coração desenhado com um único traço contínuo em vermelho escuro, do qual sai um fio rosado que se enrola.', 'conexao-br-irlanda' );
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
	$ce_default_alt     = $ce_english
		? __( 'A heart drawn in a single continuous dark red line, with a rose-coloured thread curling away from its tip.', 'conexao-br-irlanda' )
		: __( 'Um coração desenhado com um único traço contínuo em vermelho escuro, do qual sai um fio rosado que se enrola.', 'conexao-br-irlanda' );
}

$ce_heading  = '' !== (string) $ce_event->heading ? (string) $ce_event->heading : $ce_default_heading;
$ce_copy     = '' !== (string) $ce_event->subheading ? (string) $ce_event->subheading : $ce_default_copy;
$ce_cta      = '' !== (string) $ce_event->cta_label ? (string) $ce_event->cta_label : $ce_default_cta;
$ce_kicker   = $ce_default_kicker;
$ce_art_alt  = $ce_default_alt;
$ce_cta_href = '' !== (string) $ce_event->cta_url ? (string) $ce_event->cta_url : conexao_lang_url( '/eventos/' );
?>
<div class="ce-heart-hero ce-hero" data-ce-occasion="<?php echo esc_attr( $ce_is_namorados ? 'dia_dos_namorados' : 'valentines_day' ); ?>">
	<figure class="ce-heart-hero__art">
		<?php
		get_template_part(
			'template-parts/commemorative/valentines_day/motif',
			null,
			array( 'class' => 'ce-heart-hero__motif' )
		);
		?>
		<figcaption class="screen-reader-text"><?php echo esc_html( $ce_art_alt ); ?></figcaption>
	</figure>
	<div class="ce-heart-hero__body">
		<p class="ce-heart-hero__kicker"><?php echo esc_html( $ce_kicker ); ?></p>
		<h2 class="ce-heart-hero__title" id="ce-heart-hero-title"><?php echo esc_html( $ce_heading ); ?></h2>
		<p class="ce-heart-hero__copy"><?php echo esc_html( $ce_copy ); ?></p>
		<div class="ce-heart-hero__actions">
			<a class="btn btn-primary ce-heart-hero__cta" href="<?php echo esc_url( $ce_cta_href ); ?>">
				<?php echo esc_html( $ce_cta ); ?>
			</a>
		</div>
	</div>
</div>
