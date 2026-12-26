<?php
/**
 * New Year package — the shared-light spark motif (code-drawn SVG).
 *
 * "Two Countries, One New Beginning" has ONE recurring motif: a single golden
 * spark whose light is shared between a Brazilian summer night and an Irish
 * winter night. It is drawn here as vector geometry (never cut out of the
 * supplied celebration artwork, never a raster spark), so it stays crisp at
 * every size, costs no network request and can be scaled down to a small
 * inline glyph. The geometry is deliberately distinct from the Christmas
 * star: four long points and four short diagonals around a warm core, with a
 * soft halo — a spark of light, not a Christmas star.
 *
 * Usage:
 *   get_template_part( 'template-parts/commemorative/new_year/spark', null, array(
 *       'id'    => 'shared-light',   // unique per page: gradient ids must not collide
 *       'class' => 'my-class',       // optional class on the <svg>
 *       'label' => '',               // a non-empty value makes the SVG informative
 *   ) );
 *
 * Decorative by default: `aria-hidden="true"` and `focusable="false"`, so the
 * motif is never announced and never reachable by keyboard. Pass a `label`
 * only when the spark carries meaning that the surrounding copy does not.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce_spark = isset( $args ) && is_array( $args ) ? $args : array();

$ce_spark_id    = isset( $ce_spark['id'] ) ? sanitize_html_class( (string) $ce_spark['id'] ) : 'default';
$ce_spark_class = isset( $ce_spark['class'] ) ? (string) $ce_spark['class'] : '';
$ce_spark_label = isset( $ce_spark['label'] ) ? (string) $ce_spark['label'] : '';

$ce_spark_glow_id = 'ce-ny-spark-glow-' . $ce_spark_id;
$ce_spark_core_id = 'ce-ny-spark-core-' . $ce_spark_id;

// Four long points (up/down/left/right) and four short diagonals, so the spark
// reads as a burst of light (not a diamond, not a star) even at 16 px.
$ce_spark_path = 'M60 4 L66 44 L104 24 L76 52 L116 60 L76 68 L104 96 L66 76 L60 116 L54 76 L16 96 L44 68 L4 60 L44 52 L16 24 L54 44 Z';
?>
<svg
	viewBox="0 0 120 120"
	class="ce-ny-spark<?php echo '' !== $ce_spark_class ? ' ' . esc_attr( $ce_spark_class ) : ''; ?>"
	<?php if ( '' !== $ce_spark_label ) : ?>
		role="img"
		aria-label="<?php echo esc_attr( $ce_spark_label ); ?>"
	<?php else : ?>
		aria-hidden="true"
	<?php endif; ?>
	focusable="false"
	preserveAspectRatio="xMidYMid meet"
>
	<defs>
		<radialGradient id="<?php echo esc_attr( $ce_spark_glow_id ); ?>" cx="50%" cy="50%" r="50%">
			<stop offset="0%" stop-color="#fff3cf" stop-opacity="0.95"/>
			<stop offset="55%" stop-color="#f5c451" stop-opacity="0.28"/>
			<stop offset="100%" stop-color="#f5c451" stop-opacity="0"/>
		</radialGradient>
		<linearGradient id="<?php echo esc_attr( $ce_spark_core_id ); ?>" x1="0" y1="0" x2="0" y2="1">
			<stop offset="0%" stop-color="#fffdf4"/>
			<stop offset="55%" stop-color="#f7d774"/>
			<stop offset="100%" stop-color="#e8a81c"/>
		</linearGradient>
	</defs>
	<circle cx="60" cy="60" r="58" class="ce-ny-spark__glow" fill="url(#<?php echo esc_attr( $ce_spark_glow_id ); ?>)"/>
	<path class="ce-ny-spark__body" d="<?php echo esc_attr( $ce_spark_path ); ?>" fill="url(#<?php echo esc_attr( $ce_spark_core_id ); ?>)"/>
	<circle cx="60" cy="60" r="5" class="ce-ny-spark__core"/>
</svg>
