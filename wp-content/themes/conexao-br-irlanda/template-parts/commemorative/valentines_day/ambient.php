<?php
/**
 * Valentine's Day package — site-wide ambient layer content.
 *
 * Decorative and inert. The SHARED scheduler in `assets/js/commemorative.js` owns
 * the timing, the per-session cap, the visibility pause and the cleanup. This
 * package supplies no scheduler, and it deliberately does not read the occasion —
 * the same quiet decoration serves 14 February and 12 June.
 *
 * The marker carries no text and no focusable node.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || 'valentines_day' !== $ce['package']['slug'] ) {
	return;
}
?>
<span class="ce-heart-ambient-marker" hidden></span>
