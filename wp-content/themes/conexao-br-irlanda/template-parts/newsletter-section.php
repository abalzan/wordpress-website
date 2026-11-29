<?php
/**
 * Reusable Newsletter section
 *
 * The deep-green band that closes the homepage and every listing surface.
 * It is the SAME section everywhere (one definition, one submission
 * contract): the form keeps its existing `action`/`method`, so whatever
 * handler a deployment wires to it keeps working unchanged.
 *
 * Accessibility: the email field has a real (visually hidden) <label>, a
 * matching id, `type="email"` + `required`, and the privacy line is plain
 * text — no placeholder-only field.
 *
 * @package Conexao_BR_Irlanda
 */
?>

<section class="newsletter-section">
	<div class="site-container">
		<div class="newsletter-content">
			<div class="newsletter-text">
				<h2 class="newsletter-title"><?php esc_html_e( 'Receba novidades da Conexão BR Irlanda', 'conexao-br-irlanda' ); ?></h2>
				<p class="newsletter-description"><?php esc_html_e( 'Guias, eventos e conteúdos relevantes diretamente no seu e-mail.', 'conexao-br-irlanda' ); ?></p>
			</div>
			<div class="newsletter-form">
				<form class="newsletter-input-group" action="#" method="post">
					<label class="screen-reader-text" for="newsletter-email"><?php esc_html_e( 'Seu e-mail', 'conexao-br-irlanda' ); ?></label>
					<input id="newsletter-email" type="email" class="newsletter-input" placeholder="<?php esc_attr_e( 'Seu e-mail', 'conexao-br-irlanda' ); ?>" required>
					<button type="submit" class="newsletter-btn"><?php esc_html_e( 'Inscrever-se', 'conexao-br-irlanda' ); ?></button>
				</form>
				<p class="newsletter-privacy"><?php esc_html_e( 'Sem spam. Você pode cancelar quando quiser.', 'conexao-br-irlanda' ); ?></p>
			</div>
		</div>
	</div>
</section>
