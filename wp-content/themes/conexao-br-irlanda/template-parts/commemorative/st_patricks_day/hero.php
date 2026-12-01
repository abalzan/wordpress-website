<?php
/**
 * St Patrick's Day package — homepage-hero content ("São Patrício, a Irlanda e nós").
 *
 * A server-rendered strip at the foot of the homepage hero; no modal, no
 * JavaScript dependency, no dismissal state. The shared hero shell owns the no-JS
 * rules, so this template adds none.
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

// The artwork is decorative SVG; this caption is its text alternative.
$ce_art_alt = $ce_english
	? __( 'A three-leaf shamrock in two shades of green, with a fine gold line through its veins and a curving stem.', 'conexao-br-irlanda' )
	: __( 'Um trevo de três folhas em dois tons de verde, com um traço dourado nas nervuras e o caule curvado.', 'conexao-br-irlanda' );
?>
<div class="ce-shamrock-hero ce-hero">
	<figure class="ce-shamrock-hero__art">
		<?php
		get_template_part(
			'template-parts/commemorative/st_patricks_day/motif',
			null,
			array( 'class' => 'ce-shamrock-hero__motif' )
		);
		?>
		<figcaption class="screen-reader-text"><?php echo esc_html( $ce_art_alt ); ?></figcaption>
	</figure>
	<div class="ce-shamrock-hero__body">
		<p class="ce-shamrock-hero__kicker"><?php echo esc_html( $ce_kicker ); ?></p>
		<h2 class="ce-shamrock-hero__title" id="ce-shamrock-hero-title"><?php echo esc_html( $ce_heading ); ?></h2>
		<p class="ce-shamrock-hero__copy"><?php echo esc_html( $ce_copy ); ?></p>
		<div class="ce-shamrock-hero__actions">
			<a class="btn btn-primary ce-shamrock-hero__cta" href="<?php echo esc_url( $ce_cta_href ); ?>">
				<?php echo esc_html( $ce_cta ); ?>
			</a>
		</div>
	</div>
</div>
