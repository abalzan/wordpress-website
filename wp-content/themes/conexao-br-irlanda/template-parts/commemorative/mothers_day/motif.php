<?php
/**
 * Mother's Day package — the signature motif: ONE CRADLE THREAD.
 *
 * A single drawn line loops into a shallow cradle, loops again inside it and rises
 * into a sprig with two leaves. That is deliberately everything the motif says: no
 * mother-and-child silhouette, no pink ribbon, no heart, no "perfect mother".
 *
 * The choice is editorial, not decorative. This one package serves two occasions
 * with different dates and different audiences — Mothering Sunday in Ireland and
 * Dia das Mães in Brazil — and it must be able to honour mothers, grandmothers,
 * aunts, godmothers, chosen family and anyone who mothers us, including readers who
 * have lost their mother or are not mothers themselves. A cradle and a growing
 * plant can hold all of that; a silhouette cannot.
 *
 * Flat strokes only — no gradient, no filter, no `<defs>` id, so two instances may
 * render on one page and nothing forces a repaint.
 *
 * Usage:
 *   get_template_part( 'template-parts/commemorative/mothers_day/motif', null, array(
 *       'class' => 'my-class',
 *   ) );
 *
 * Decorative by default (`aria-hidden`, `focusable="false"`).
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce_cradle       = isset( $args ) && is_array( $args ) ? $args : array();
$ce_cradle_class = isset( $ce_cradle['class'] ) ? (string) $ce_cradle['class'] : '';
?>
<svg
	class="ce-cradle-motif<?php echo '' !== $ce_cradle_class ? ' ' . esc_attr( $ce_cradle_class ) : ''; ?>"
	viewBox="0 0 240 260"
	aria-hidden="true"
	focusable="false"
	preserveAspectRatio="xMidYMid meet"
>
	<?php // The outer cradle: one continuous sweep, open at the top. ?>
	<path
		class="ce-cradle-motif__thread"
		d="M48 144C48 200 192 200 192 144"
		fill="none"
		stroke="var(--ce-md-thread, #9c6a4e)"
		stroke-width="3.4"
		stroke-linecap="round"
		pathLength="1"
	/>

	<?php // The inner loop: the same line, drawn again a little higher. ?>
	<path
		d="M76 150C76 186 164 186 164 150"
		fill="none"
		stroke="var(--ce-md-thread-soft, #b98a6b)"
		stroke-width="2.4"
		stroke-linecap="round"
		opacity="0.7"
	/>

	<?php // The stem rises from the middle of the cradle into the sprig. ?>
	<path
		d="M120 156C120 132 120 110 120 84"
		fill="none"
		stroke="var(--ce-md-stem, #2f5a56)"
		stroke-width="3.4"
		stroke-linecap="round"
	/>

	<path
		class="ce-cradle-motif__leaf"
		d="M120 100c-15-2-26-12-29-27 15-1 26 9 29 24Z"
		fill="var(--ce-md-leaf, #2f5a56)"
	/>
	<path
		class="ce-cradle-motif__leaf"
		d="M120 80c15-3 26-14 28-29-15 1-26 11-28 26Z"
		fill="var(--ce-md-leaf-2, #4b7d74)"
	/>

	<?php // Two seeds resting in the cradle: warmth, and the accent the palette needs. ?>
	<circle cx="104" cy="166" r="4.4" fill="var(--ce-md-seed, #c98b3f)" />
	<circle cx="136" cy="166" r="4.4" fill="var(--ce-md-seed, #c98b3f)" opacity="0.75" />
</svg>
