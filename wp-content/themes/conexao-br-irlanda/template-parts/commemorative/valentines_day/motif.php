<?php
/**
 * Valentine's Day package — the signature motif: ONE HEART AND A THREAD.
 *
 * A single continuous editorial line draws the heart; the same line leaves the
 * heart's tip and trails away as a length of thread. Drawn, not rendered: no
 * gloss, no bevel, no 3D shine and no Cupid, because this package has to serve
 * TWO occasions with completely different emotional registers — the Irish
 * 14 February and the Brazilian 12 June — and must not look like a greetings-card
 * advertisement for either.
 *
 * Flat strokes only. The line lengths are exposed as CSS custom properties so the
 * package stylesheet can draw the stroke once (`stroke-dashoffset`) without
 * JavaScript and without a layout shift under reduced motion.
 *
 * Usage:
 *   get_template_part( 'template-parts/commemorative/valentines_day/motif', null, array(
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

$ce_heart       = isset( $args ) && is_array( $args ) ? $args : array();
$ce_heart_class = isset( $ce_heart['class'] ) ? (string) $ce_heart['class'] : '';

// The heart outline, drawn in one stroke from the tip and back to the tip.
$ce_heart_path = 'M120 210C60 168 28 140 28 104c0-30 24-52 52-52 18 0 32 10 40 26 8-16 22-26 40-26 28 0 52 22 52 52 0 36-32 64-92 106Z';

// The thread: it leaves the same tip and curls away, so heart and thread are one line.
$ce_heart_thread = 'M120 210c14 16 34 18 40 32 5 12-6 23-18 19-10-3-11-15-2-20';
?>
<svg
	class="ce-heart-motif<?php echo '' !== $ce_heart_class ? ' ' . esc_attr( $ce_heart_class ) : ''; ?>"
	viewBox="0 0 240 260"
	aria-hidden="true"
	focusable="false"
	preserveAspectRatio="xMidYMid meet"
>
	<?php // A wide, very soft blush wash behind the line — a printed-paper feel. ?>
	<path d="<?php echo esc_attr( $ce_heart_path ); ?>" fill="var(--ce-vd-wash, #f7e6e2)" opacity="0.85" />

	<?php // The heart, in one stroke. ?>
	<path
		class="ce-heart-motif__line"
		d="<?php echo esc_attr( $ce_heart_path ); ?>"
		fill="none"
		stroke="var(--ce-vd-line, #6b1f2e)"
		stroke-width="3.2"
		stroke-linejoin="round"
		stroke-linecap="round"
		pathLength="1"
	/>

	<?php // An inner echo at half weight: depth without a gradient. ?>
	<g transform="translate(120 130) scale(0.84) translate(-120 -130)">
		<path
			d="<?php echo esc_attr( $ce_heart_path ); ?>"
			fill="none"
			stroke="var(--ce-vd-echo, #b76b81)"
			stroke-width="1.6"
			stroke-linejoin="round"
			opacity="0.55"
		/>
	</g>

	<?php // The thread leaves the tip, so the motif is one continuous drawing. ?>
	<path
		class="ce-heart-motif__thread"
		d="<?php echo esc_attr( $ce_heart_thread ); ?>"
		fill="none"
		stroke="var(--ce-vd-thread, #b76b81)"
		stroke-width="2.4"
		stroke-linecap="round"
	/>
	<circle cx="140" cy="241" r="3.4" fill="var(--ce-vd-thread, #b76b81)" />
</svg>
