<?php
/**
 * Easter package — the signature motif: ONE PAINTED EGG opening into new growth.
 *
 * The egg is the anchor, and it is painted rather than chocolate: three broad
 * painted bands, a hand-painted zigzag and a scatter of dots, all in soft pastels
 * over a linen shell. A single sprig grows out from behind the crown, so the motif
 * carries renewal and hope — never confectionery, never a bunny mascot.
 *
 * Drawn as vector geometry, so it stays crisp at every size, costs no network
 * request and can never ship a missing asset. Emerald palette values are CSS
 * custom properties with hard fallbacks, so the artwork follows the package theme
 * in light and dark mode without a second stylesheet.
 *
 * Every path is flat fill or stroke: there is no gradient and no filter, so this
 * artwork cannot force a repaint on a low-end phone.
 *
 * Usage:
 *   get_template_part( 'template-parts/commemorative/easter/motif', null, array(
 *       'id'    => 'hero',      // unique per page: the clipPath id must not collide
 *       'class' => 'my-class',  // optional extra class on the <svg>
 *   ) );
 *
 * Decorative by default (`aria-hidden`, `focusable="false"`): the hero's real
 * <h2> and paragraph carry the meaning, so the drawing is never announced and
 * never reachable by keyboard.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce_egg      = isset( $args ) && is_array( $args ) ? $args : array();
$ce_egg_id   = isset( $ce_egg['id'] ) ? sanitize_html_class( (string) $ce_egg['id'] ) : 'default';
$ce_egg_class = isset( $ce_egg['class'] ) ? (string) $ce_egg['class'] : '';

$ce_egg_clip = 'ce-easter-egg-clip-' . $ce_egg_id;

// The egg silhouette: taller than wide, weight at the base — an egg, not an oval.
$ce_egg_path = 'M120 52C168 52 200 116 200 166c0 48-35 78-80 78s-80-30-80-78c0-50 32-114 80-114Z';
?>
<svg
	class="ce-easter-motif<?php echo '' !== $ce_egg_class ? ' ' . esc_attr( $ce_egg_class ) : ''; ?>"
	viewBox="0 0 240 280"
	aria-hidden="true"
	focusable="false"
	preserveAspectRatio="xMidYMid meet"
>
	<defs>
		<clipPath id="<?php echo esc_attr( $ce_egg_clip ); ?>">
			<path d="<?php echo esc_attr( $ce_egg_path ); ?>" />
		</clipPath>
	</defs>

	<?php // Ground shadow keeps the egg standing rather than floating. ?>
	<ellipse cx="120" cy="252" rx="60" ry="8" fill="var(--ce-easter-shadow, #3f5a3f)" opacity="0.13" />

	<?php // The sprig is drawn FIRST so the egg hides its base: growth from within. ?>
	<g class="ce-easter-motif__sprig">
		<path
			d="M120 104C120 76 120 54 120 28"
			fill="none"
			stroke="var(--ce-easter-stem, #6f8f63)"
			stroke-width="3.6"
			stroke-linecap="round"
		/>
		<path
			class="ce-easter-motif__leaf ce-easter-motif__leaf--left"
			d="M120 72c-17-2-30-13-33-29 16-1 29 9 33 25Z"
			fill="var(--ce-easter-leaf, #5c7f5e)"
		/>
		<path
			class="ce-easter-motif__leaf ce-easter-motif__leaf--right"
			d="M120 54c16-3 28-15 30-31-16 0-28 11-30 27Z"
			fill="var(--ce-easter-leaf-2, #7d9a6f)"
		/>
		<circle cx="120" cy="28" r="4.2" fill="var(--ce-easter-bud, #a3677d)" />
	</g>

	<?php // The painted shell: everything inside is clipped to the egg silhouette. ?>
	<g clip-path="url(#<?php echo esc_attr( $ce_egg_clip ); ?>)">
		<rect x="30" y="40" width="180" height="72" fill="var(--ce-easter-shell, #fdfbf5)" />
		<rect x="30" y="112" width="180" height="56" fill="var(--ce-easter-blush, #f0d3da)" />
		<rect x="30" y="168" width="180" height="82" fill="var(--ce-easter-butter, #f5e7c2)" />
		<rect x="30" y="96" width="180" height="16" fill="var(--ce-easter-mint, #cfe3d4)" />

		<?php // A painted zigzag, the way a real wax-resist egg is banded. ?>
		<polyline
			points="34,206 52,194 70,206 88,194 106,206 124,194 142,206 160,194 178,206 196,194 206,200"
			fill="none"
			stroke="var(--ce-easter-shell, #fdfbf5)"
			stroke-width="6"
			stroke-linecap="round"
			stroke-linejoin="round"
			opacity="0.8"
		/>

		<?php // A scatter of painted dots in the blush band. ?>
		<g fill="var(--ce-easter-shell, #fdfbf5)" opacity="0.85">
			<circle cx="82" cy="140" r="4.6" />
			<circle cx="120" cy="140" r="4.6" />
			<circle cx="158" cy="140" r="4.6" />
			<circle cx="101" cy="154" r="2.6" />
			<circle cx="139" cy="154" r="2.6" />
		</g>
	</g>

	<?php // The egg outline sits on top so the pastel bands never bleed past the edge. ?>
	<path
		d="<?php echo esc_attr( $ce_egg_path ); ?>"
		fill="none"
		stroke="var(--ce-easter-ink, #3f5a3f)"
		stroke-width="2.6"
		stroke-linejoin="round"
		opacity="0.75"
	/>
</svg>
