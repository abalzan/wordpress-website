<?php
/**
 * Template Part: Featured partners in the sponsor directory.
 *
 * This is a compact directory showcase, not a second profile system. It uses
 * the same featured flag, display order, translation replacement and canonical
 * image relationship as the homepage component through
 * conexao_get_featured_sponsors(). The complete archive below still renders
 * every published partner exactly once.
 *
 * @package Conexao_BR_Irlanda
 */

$featured_sponsors = conexao_get_featured_sponsors();

if ( empty( $featured_sponsors ) ) {
	return;
}
?>

<section class="sponsor-featured-directory" aria-labelledby="sponsor-featured-directory-title">
	<div class="sponsor-featured-directory-header">
		<div>
			<span class="section-eyebrow"><?php esc_html_e( 'Reconhecimento à comunidade', 'conexao-br-irlanda' ); ?></span>
			<h2 class="section-title" id="sponsor-featured-directory-title"><?php esc_html_e( 'Parceiros em destaque', 'conexao-br-irlanda' ); ?></h2>
		</div>
		<p class="sponsor-featured-directory-intro"><?php esc_html_e( 'Juntos, fortalecemos nossa comunidade.', 'conexao-br-irlanda' ); ?></p>
	</div>

	<ul class="sponsor-featured-directory-list">
		<?php foreach ( $featured_sponsors as $featured_sponsor ) : ?>
			<li class="sponsor-featured-directory-item">
				<a class="sponsor-featured-directory-card" href="<?php echo esc_url( $featured_sponsor['permalink'] ); ?>">
					<span class="sponsor-featured-directory-image" aria-hidden="true">
						<?php $featured_image = ! empty( $featured_sponsor['image_id'] ) ? conexao_sponsor_carousel_image( $featured_sponsor['image_id'], $featured_sponsor['title'], false, '96px' ) : ''; ?>
						<?php if ( $featured_image ) : ?>
							<?php echo $featured_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by conexao_sponsor_carousel_image(), which escapes its own output. ?>
						<?php else : ?>
							<svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
						<?php endif; ?>
					</span>
					<span class="sponsor-featured-directory-content">
						<span class="sponsor-featured-directory-badge"><?php esc_html_e( 'Parceiro em destaque', 'conexao-br-irlanda' ); ?></span>
						<strong class="sponsor-featured-directory-title"><?php echo esc_html( $featured_sponsor['title'] ); ?></strong>
						<?php if ( ! empty( $featured_sponsor['category'] ) || ! empty( $featured_sponsor['county'] ) ) : ?>
							<span class="sponsor-featured-directory-meta"><?php echo esc_html( implode( ' · ', array_filter( array( $featured_sponsor['category'], $featured_sponsor['county'] ) ) ) ); ?></span>
						<?php endif; ?>
						<span class="sponsor-featured-directory-link"><?php esc_html_e( 'Conhecer o Parceiro', 'conexao-br-irlanda' ); ?><span aria-hidden="true"> →</span></span>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
