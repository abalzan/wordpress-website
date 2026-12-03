<?php
/**
 * St Patrick's Day package — the signature motif: ONE SHAMROCK.
 *
 * Three notched lobes on a single stem, drawn as geometry rather than traced from
 * a photograph. The lobes are the same path rotated −120° / 0° / +120° about the
 * stem crown, so the plant is symmetrical, sober and recognisable down to 24 px.
 *
 * This is the whole of the package's Irish reference. There is no leprechaun, no
 * pot of gold and no cartoon rainbow: those are the clichés the package brief
 * explicitly forbids, and a community portal should be able to print its own
 * seasonal identity on a poster without embarrassing anyone.
 *
 * Flat fills and strokes only — no gradient, no filter, no `<defs>` id, so two
 * instances may render on one page without colliding and nothing forces a paint
 * on a low-end phone.
 *
 * Usage:
 *   get_template_part( 'template-parts/commemorative/st_patricks_day/motif', null, array(
 *       'class' => 'my-class',
 *   ) );
 *
 * Decorative by default (`aria-hidden`, `focusable="false"`); the hero's real
 * heading carries the meaning.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce_shamrock       = isset( $args ) && is_array( $args ) ? $args : array();
$ce_shamrock_class = isset( $ce_shamrock['class'] ) ? (string) $ce_shamrock['class'] : '';

// One lobe: a heart with the cleft at the OUTER edge and the point at the crown,
// so rotating it three times produces a shamrock rather than a three-petal flower.
$ce_shamrock_lobe = 'M0 0C-30-18-46-40-46-60-46-80-30-94-12-94-4-94 0-88 0-82 0-88 4-94 12-94 30-94 46-80 46-60 46-40 30-18 0 0Z';
?>
<svg
	class="ce-shamrock-motif<?php echo '' !== $ce_shamrock_class ? ' ' . esc_attr( $ce_shamrock_class ) : ''; ?>"
	viewBox="0 0 240 260"
	aria-hidden="true"
	focusable="false"
	preserveAspectRatio="xMidYMid meet"
>
	<?php // The stem, drawn first so the lobes sit over its crown. ?>
	<path
		d="M120 152C118 182 120 212 126 238"
		fill="none"
		stroke="var(--ce-sp-stem, #14563a)"
		stroke-width="6"
		stroke-linecap="round"
	/>

	<?php // Three identical lobes, rotated about the crown point (120, 152). ?>
	<g class="ce-shamrock-motif__lobes">
		<g transform="translate(120 152)">
			<path
				class="ce-shamrock-motif__lobe ce-shamrock-motif__lobe--up"
				d="<?php echo esc_attr( $ce_shamrock_lobe ); ?>"
				fill="var(--ce-sp-clover, #1f7a4d)"
			/>
			<path
				class="ce-shamrock-motif__lobe ce-shamrock-motif__lobe--right"
				d="<?php echo esc_attr( $ce_shamrock_lobe ); ?>"
				transform="rotate(120)"
				fill="var(--ce-sp-clover-deep, #17613d)"
			/>
			<path
				class="ce-shamrock-motif__lobe ce-shamrock-motif__lobe--left"
				d="<?php echo esc_attr( $ce_shamrock_lobe ); ?>"
				transform="rotate(-120)"
				fill="var(--ce-sp-clover-deep, #17613d)"
			/>
		</g>
	</g>

	<?php // A gold hairline through the veins: one accent, printed-poster restraint. ?>
	<g
		fill="none"
		stroke="var(--ce-sp-gold, #c8a24a)"
		stroke-width="2.2"
		stroke-linecap="round"
		opacity="0.9"
	>
		<path d="M120 148V76" />
		<path d="M118 150l-46 30" />
		<path d="M122 150l46 30" />
	</g>

	<?php // The crown knot where the three lobes meet. ?>
	<circle cx="120" cy="152" r="6.5" fill="var(--ce-sp-gold, #c8a24a)" />
</svg>
