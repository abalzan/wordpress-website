<?php
/**
 * The footer for our theme
 *
 * Editorial footer: brand + one short description + social channels, three
 * link columns (Explore / Community / Contact) and one legal line.
 *
 * Everything is existing content or resolved through an existing helper:
 *   - archive destinations via conexao_lang_url() / conexao_get_guides_archive_url();
 *   - social channels via the same theme mods the header drawer already uses;
 *   - legal pages via conexao_lang_url();
 *   - copyright via the existing `conexao_footer_text` theme mod.
 *
 * The "Explore" column is what carries the four destinations that left the
 * homepage quick-access band (Lazer, Cursos, Apoiadores, Artigos) so no
 * destination became unreachable from the homepage.
 *
 * @package Conexao_BR_Irlanda
 */
?>

	</div><!-- #content -->

	<footer id="colophon" class="site-footer">
		<?php
		$footer_instagram = get_theme_mod( 'conexao_instagram', 'https://www.instagram.com/conexaobr.ie/' );
		$footer_whatsapp  = get_theme_mod( 'conexao_whatsapp', 'https://wa.me/353899451428' );
		$footer_facebook  = get_theme_mod( 'conexao_facebook', '' );
		?>
		<div class="footer-main">
			<div class="site-container">
				<div class="footer-grid">
					<!-- Brand column -->
					<div class="footer-brand">
						<div class="footer-logo">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" class="site-logo-link">
								<img
									src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo_dark_mode-240.webp' ); ?>"
									srcset="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo_dark_mode-240.webp' ); ?> 240w, <?php echo esc_url( get_template_directory_uri() . '/assets/images/logo_dark_mode.webp' ); ?> 480w"
									sizes="(max-width: 768px) 240px, 480px"
									width="480"
									height="180"
									alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
									class="site-logo-img"
									loading="lazy"
								>
							</a>
						</div>
						<p class="footer-about">
							<?php esc_html_e( 'Informação, apoio e comunidade para brasileiros que vivem na Irlanda. Guias práticos, eventos, cursos e serviços em um só lugar.', 'conexao-br-irlanda' ); ?>
						</p>
						<div class="footer-social">
							<?php if ( $footer_instagram ) : ?>
								<a href="<?php echo esc_url( $footer_instagram ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
									<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
								</a>
							<?php endif; ?>
							<?php if ( $footer_whatsapp ) : ?>
								<a href="<?php echo esc_url( $footer_whatsapp ); ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
									<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
								</a>
							<?php endif; ?>
							<?php if ( $footer_facebook ) : ?>
								<a href="<?php echo esc_url( $footer_facebook ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
									<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
								</a>
							<?php endif; ?>
						</div>

						<?php
						/*
						 * Theme control — the site's ONLY theme toggle.
						 *
						 * Moved here from the header. The moon/sun `.theme-toggle`
						 * writes a manual light/dark preference; "Usar tema do
						 * sistema" clears it and resumes following the operating
						 * system. The state word (Sistema / Claro / Escuro) is
						 * switched by CSS from `data-theme-preference`, which the
						 * pre-paint snippet in header.php has already written, so
						 * the indicator is never wrong on the first painted frame.
						 * Every string is a theme string, so /en/ uses the EN
						 * catalogue. Behaviour lives in initThemeToggle()
						 * (assets/js/main.js); styles in editorial.css
						 * (§ footer theme control).
						 */
						?>
						<div class="footer-theme" role="group" aria-label="<?php esc_attr_e( 'Tema do site', 'conexao-br-irlanda' ); ?>">
							<span class="footer-theme-label"><?php esc_html_e( 'Tema', 'conexao-br-irlanda' ); ?></span>
							<span class="footer-theme-state" aria-live="polite">
								<span class="footer-theme-state-value" data-theme-state="system"><?php esc_html_e( 'Sistema', 'conexao-br-irlanda' ); ?></span>
								<span class="footer-theme-state-value" data-theme-state="light"><?php esc_html_e( 'Claro', 'conexao-br-irlanda' ); ?></span>
								<span class="footer-theme-state-value" data-theme-state="dark"><?php esc_html_e( 'Escuro', 'conexao-br-irlanda' ); ?></span>
							</span>
							<button type="button" class="theme-toggle" aria-label="<?php esc_attr_e( 'Alternar tema claro/escuro', 'conexao-br-irlanda' ); ?>" aria-pressed="false">
								<span class="theme-toggle-icon theme-toggle-icon--moon" aria-hidden="true">
									<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
								</span>
								<span class="theme-toggle-icon theme-toggle-icon--sun" aria-hidden="true">
									<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
								</span>
							</button>
							<button type="button" class="footer-theme-reset" data-theme-reset aria-pressed="false"><?php esc_html_e( 'Usar tema do sistema', 'conexao-br-irlanda' ); ?></button>
						</div>
					</div>

					<!-- Explore -->
					<nav class="footer-column" aria-labelledby="footer-explore-title">
						<h2 class="footer-column-title" id="footer-explore-title"><?php esc_html_e( 'Explorar', 'conexao-br-irlanda' ); ?></h2>
						<ul class="footer-links">
							<li><a href="<?php echo esc_url( conexao_get_guides_archive_url() ); ?>"><?php esc_html_e( 'Guias', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/blog/' ) ); ?>"><?php esc_html_e( 'Artigos', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/eventos/' ) ); ?>"><?php esc_html_e( 'Eventos', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/cursos/' ) ); ?>"><?php esc_html_e( 'Cursos', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/lazer/' ) ); ?>"><?php esc_html_e( 'Lazer e turismo', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/empregos/' ) ); ?>"><?php esc_html_e( 'Empregos', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/apoiadores/' ) ); ?>"><?php esc_html_e( 'Apoiadores', 'conexao-br-irlanda' ); ?></a></li>
						</ul>
					</nav>

					<!-- Community -->
					<nav class="footer-column" aria-labelledby="footer-community-title">
						<h2 class="footer-column-title" id="footer-community-title"><?php esc_html_e( 'Comunidade', 'conexao-br-irlanda' ); ?></h2>
						<ul class="footer-links">
							<li><a href="<?php echo esc_url( conexao_lang_url( '/contato/' ) ); ?>"><?php esc_html_e( 'Contato', 'conexao-br-irlanda' ); ?></a></li>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/anuncie/' ) ); ?>"><?php esc_html_e( 'Anuncie aqui', 'conexao-br-irlanda' ); ?></a></li>
						</ul>
					</nav>

					<!-- Contact -->
					<div class="footer-column">
						<h2 class="footer-column-title"><?php esc_html_e( 'Fale com a gente', 'conexao-br-irlanda' ); ?></h2>
						<ul class="footer-links">
							<?php if ( $footer_whatsapp ) : ?>
								<li><a href="<?php echo esc_url( $footer_whatsapp ); ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a></li>
							<?php endif; ?>
							<?php if ( $footer_instagram ) : ?>
								<li><a href="<?php echo esc_url( $footer_instagram ); ?>" target="_blank" rel="noopener noreferrer">Instagram</a></li>
							<?php endif; ?>
							<?php if ( $footer_facebook ) : ?>
								<li><a href="<?php echo esc_url( $footer_facebook ); ?>" target="_blank" rel="noopener noreferrer">Facebook</a></li>
							<?php endif; ?>
							<li><a href="<?php echo esc_url( conexao_lang_url( '/contato/' ) ); ?>"><?php esc_html_e( 'Enviar uma mensagem', 'conexao-br-irlanda' ); ?></a></li>
						</ul>
					</div>
				</div>
			</div>
		</div>

		<div class="footer-bottom">
			<div class="site-container">
				<div class="footer-copyright">
					<?php
					$footer_text = get_theme_mod( 'conexao_footer_text', __( '© 2025 Conexão BR Irlanda. Todos os direitos reservados.', 'conexao-br-irlanda' ) );
					echo wp_kses_post( $footer_text );
					?>
				</div>
				<div class="footer-bottom-links">
					<a href="<?php echo esc_url( conexao_lang_url( '/politica-de-privacidade/' ) ); ?>"><?php esc_html_e( 'Privacidade', 'conexao-br-irlanda' ); ?></a>
					<span class="footer-bottom-sep" aria-hidden="true">·</span>
					<a href="<?php echo esc_url( conexao_lang_url( '/termos-de-uso/' ) ); ?>"><?php esc_html_e( 'Termos', 'conexao-br-irlanda' ); ?></a>
					<span class="footer-bottom-sep" aria-hidden="true">·</span>
					<a href="<?php echo esc_url( conexao_lang_url( '/cookies/' ) ); ?>"><?php esc_html_e( 'Cookies', 'conexao-br-irlanda' ); ?></a>
				</div>
			</div>
		</div>
	</footer>
</div><!-- #page -->

<?php
/*
 * Commemorative site-wide ambient placement.
 *
 * The dispatcher decides whether this renders at all (one selected event, one
 * package, one placement); with no active event this call outputs nothing and no
 * commemorative asset is enqueued. The layer is decorative and `aria-hidden`.
 */
if ( function_exists( 'conexao_commemorative_render_placement' ) ) {
	conexao_commemorative_render_placement( 'site_wide_ambient' );
}
?>

<?php wp_footer(); ?>
</body>
</html>
