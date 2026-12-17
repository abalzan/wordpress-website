<?php
/**
 * Shared dedicated landing-page placement shell.
 *
 * A normal page, never an overlay (r10 §7.8): the shell renders a semantic
 * `<main>`-level hero (one `<h1>`), the page's own intro and then the package's
 * module composition. Because the copy comes from the PAGE (not the event), the
 * page keeps its archival value after the event window closes (r10 §7.13).
 *
 * @package Conexao_BR_Irlanda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ce = isset( $args['ce'] ) && is_array( $args['ce'] ) ? $args['ce'] : array();

if ( empty( $ce['package'] ) || empty( $ce['placement'] ) || empty( $ce['page_id'] ) ) {
	return;
}

$ce_page = get_post( (int) $ce['page_id'] );

if ( ! $ce_page instanceof WP_Post ) {
	return;
}

$ce_attributes         = conexao_commemorative_wrapper_attributes( $ce );
$ce_content            = isset( $ce['placement']['content'] ) ? (string) $ce['placement']['content'] : '';
$ce_template_uri       = get_template_directory_uri();
$ce_partner_invitation = 'en' === conexao_current_language_slug()
	? array(
		'heading' => 'Celebrating together. Supporting our community.',
		'body'    => 'Behind every celebration is a community of people and businesses helping us stay connected. Meet the partners who support Conexão Brasil-Irlanda.',
		'link'    => 'Discover our Partners',
	)
	: array(
		'heading' => 'Celebrar juntos. Fortalecer nossa comunidade.',
		'body'    => 'Por trás de cada celebração existe uma comunidade de pessoas e empresas que ajudam a manter essa conexão viva. Conheça os parceiros que apoiam a Conexão Brasil-Irlanda.',
		'link'    => 'Conheça nossos Parceiros',
	);
?>
<div<?php echo $ce_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by conexao_commemorative_wrapper_attributes(). ?> data-ce-landing="<?php echo esc_attr( (string) $ce['page_id'] ); ?>" data-ce-template-uri="<?php echo esc_url( $ce_template_uri ); ?>">
	<div class="site-container ce-landing">
		<header class="ce-landing__hero">
			<p class="ce-landing__kicker"><?php echo esc_html( $ce['package']['label'] ); ?></p>
			<h1 class="ce-landing__title"><?php echo esc_html( get_the_title( $ce_page ) ); ?></h1>
			<?php if ( '' !== trim( (string) $ce_page->post_content ) ) : ?>
				<div class="ce-landing__intro"><?php echo wp_kses_post( apply_filters( 'the_content', $ce_page->post_content ) ); ?></div>
			<?php endif; ?>
		</header>
		<?php
		if ( '' !== $ce_content && conexao_commemorative_theme_file_exists( $ce_content . '.php' ) ) {
			get_template_part(
				$ce_content,
				null,
				array(
					'ce'   => $ce,
					'page' => $ce_page,
				)
			);
		}
		?>
		<section class="ce-partner-invitation" aria-labelledby="ce-partner-invitation-title">
			<div class="ce-partner-invitation__copy">
				<h2 class="ce-partner-invitation__title" id="ce-partner-invitation-title"><?php echo esc_html( $ce_partner_invitation['heading'] ); ?></h2>
				<p class="ce-partner-invitation__body"><?php echo esc_html( $ce_partner_invitation['body'] ); ?></p>
			</div>
			<a class="ce-partner-invitation__link" href="<?php echo esc_url( conexao_lang_url( '/apoiadores/' ) ); ?>">
				<span><?php echo esc_html( $ce_partner_invitation['link'] ); ?></span>
				<span aria-hidden="true">→</span>
			</a>
		</section>
	</div>
</div>
