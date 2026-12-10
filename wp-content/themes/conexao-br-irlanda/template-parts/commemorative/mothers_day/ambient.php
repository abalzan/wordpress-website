<?php
/**
 * Mother's Day package — site-wide ambient layer content.
 *
 * Decorative and inert. The SHARED scheduler in `assets/js/commemorative.js` owns
 * the timing, the per-session cap, the visibility pause and the cleanup. This
 * package supplies no scheduler, and it deliberately does not read the occasion: the
 * same calm decoration serves Mothering Sunday and Dia das Mães.
 *
 * The discretion is the point. A Mother's Day decoration can land on someone who has
 * lost their mother, or on someone who is grieving a child, so the ambient layer is
 * one small sprig near an edge — never a banner, never a heart, never centred.
 *
 * The marker carries no text and no focusable node.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || 'mothers_day' !== $ce['package']['slug'] ) {
	return;
}
?>
<span class="ce-cradle-ambient-marker" hidden></span>
