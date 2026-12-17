<?php
/**
 * New Year package — "The Shared Light" signature interaction.
 *
 * One small, user-initiated moment: a golden spark rests unlit at the centre
 * of a midnight-blue section until the visitor chooses to light it. It is
 * SERVER-RENDERED and complete without JavaScript:
 *
 *   - the spark, the invitation and the message are all real HTML in the DOM;
 *   - the message ships visible (the static fallback), so a visitor without
 *     JavaScript — or with a script that never loads — still receives the
 *     whole moment, and the button ships `hidden` until the package script
 *     reveals it, so no visitor ever meets a control that cannot work;
 *   - `createSharedLight()` in `new_year.js` reveals the button and, on
 *     activation, lights the spark once (a bounded glow expansion and a few
 *     restrained sparkles), reveals the message and disables the button.
 *
 * It is NOT a game and NOT a scheduler: no autoplay, no countdown, no audio,
 * no perpetual loop, no clock, no storage, no network, no analytics. The
 * state lives in the DOM for the life of the page and is gone on reload.
 * Reduced motion removes the glow travel and the sparkles; the message still
 * appears. The visitor is free to ignore it and keep reading.
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || 'new_year' !== $ce['package']['slug'] ) {
	return;
}

$ce_locale  = function_exists( 'conexao_current_locale' ) ? conexao_current_locale() : '';
$ce_english = in_array( $ce_locale, array( 'en_US', 'en_GB', 'en' ), true );

$ce_copy = $ce_english
	? array(
		'kicker'  => __( 'The Shared Light', 'conexao-br-irlanda' ),
		'title'   => __( 'One light, lit together', 'conexao-br-irlanda' ),
		'intro'   => __( 'A small light for the year ahead — lit by whoever passes by, and shared by everyone who sees it.', 'conexao-br-irlanda' ),
		'button'  => __( 'Light our shared light', 'conexao-br-irlanda' ),
		'message' => __( 'May the next chapter be written together.', 'conexao-br-irlanda' ),
		'hint'    => __( 'You can light it, or simply keep reading — both are fine.', 'conexao-br-irlanda' ),
	)
	: array(
		'kicker'  => __( 'A luz compartilhada', 'conexao-br-irlanda' ),
		'title'   => __( 'Uma luz, acesa juntos', 'conexao-br-irlanda' ),
		'intro'   => __( 'Uma pequena luz para o ano que vem — acesa por quem passa e compartilhada por quem vê.', 'conexao-br-irlanda' ),
		'button'  => __( 'Acender a nossa luz', 'conexao-br-irlanda' ),
		'message' => __( 'Que o próximo capítulo seja escrito juntos.', 'conexao-br-irlanda' ),
		'hint'    => __( 'Você pode acendê-la ou simplesmente continuar lendo — os dois estão certos.', 'conexao-br-irlanda' ),
	);
?>
<section class="ce-new-year-shared-light" aria-labelledby="ce-new-year-shared-light-title">
	<div class="ce-new-year-shared-light__scene" data-ce-shared-light data-ce-shared-light-state="unlit">
		<span class="ce-new-year-shared-light__halo" aria-hidden="true"></span>
		<span class="ce-new-year-shared-light__spark" aria-hidden="true">
			<?php
			get_template_part(
				'template-parts/commemorative/new_year/spark',
				null,
				array(
					'id'    => 'shared-light',
					'class' => 'ce-new-year-shared-light__spark-svg',
				)
			);
			?>
		</span>
		<span class="ce-new-year-shared-light__particles" data-ce-shared-light-particles aria-hidden="true"></span>

		<p class="ce-new-year-shared-light__kicker"><?php echo esc_html( $ce_copy['kicker'] ); ?></p>
		<h2 class="ce-new-year-shared-light__title" id="ce-new-year-shared-light-title"><?php echo esc_html( $ce_copy['title'] ); ?></h2>
		<p class="ce-new-year-shared-light__intro"><?php echo esc_html( $ce_copy['intro'] ); ?></p>

		<button
			type="button"
			class="btn btn-primary ce-new-year-shared-light__button"
			data-ce-shared-light-button
			aria-describedby="ce-new-year-shared-light-message"
			hidden
		>
			<?php echo esc_html( $ce_copy['button'] ); ?>
		</button>

		<p class="ce-new-year-shared-light__message" id="ce-new-year-shared-light-message" data-ce-shared-light-message>
			<?php echo esc_html( $ce_copy['message'] ); ?>
		</p>
		<p class="ce-new-year-shared-light__hint" data-ce-shared-light-hint><?php echo esc_html( $ce_copy['hint'] ); ?></p>
	</div>
</section>
