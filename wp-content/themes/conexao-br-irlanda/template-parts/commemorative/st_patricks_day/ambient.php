<?php
/**
 * St Patrick's Day package — site-wide ambient layer content.
 *
 * Decorative and inert. The SHARED scheduler in `assets/js/commemorative.js` owns
 * the timer, the interval, the per-session cap, the visibility pause and the node
 * cleanup; this package supplies no scheduler of its own.
 *
 * The marker carries no text and no focusable node. The artwork the script inserts
 * is a single small clover, placed near an edge — never centred, never over the
 * header, a form or a call to action.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || 'st_patricks_day' !== $ce['package']['slug'] ) {
	return;
}
?>
<span class="ce-shamrock-ambient-marker" hidden></span>
