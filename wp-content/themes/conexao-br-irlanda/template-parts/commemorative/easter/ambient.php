<?php
/**
 * Easter package — site-wide ambient layer content.
 *
 * The ambient layer is decorative and inert: the SHARED scheduler in
 * `assets/js/commemorative.js` owns the timer, the interval, the per-session cap,
 * the visibility pause and the node cleanup. This package supplies no scheduler and
 * no second decoration system — only the marker its own script looks for.
 *
 * It renders no text and no focusable node: the wrapper is `aria-hidden` and
 * `pointer-events: none` already (see `ambient-layer.php`).
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || 'easter' !== $ce['package']['slug'] ) {
	return;
}
?>
<span class="ce-easter-ambient-marker" hidden></span>
