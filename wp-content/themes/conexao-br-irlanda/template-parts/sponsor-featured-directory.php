<?php
/**
 * Template Part: Partner showcase for the main content pages.
 *
 * This is a compact directory showcase, not a second profile system. It uses
 * the complete published sponsor set and the archive's existing ordering,
 * translation replacement and canonical image relationship. The homepage
 * carousel remains on its separate featured-only helper.
 *
 * @package Conexao_BR_Irlanda
 */

$sponsors = conexao_get_directory_sponsors();

if ( empty( $sponsors ) ) {
	return;
}
?>

<section class="sponsor-featured-directory" aria-label="<?php esc_attr_e( 'Parceiros', 'conexao-br-irlanda' ); ?>">
	<ul class="sponsor-featured-directory-list">
		<?php foreach ( $sponsors as $sponsor ) : ?>
			<li class="sponsor-featured-directory-item">
				<a class="sponsor-featured-directory-card" href="<?php echo esc_url( $sponsor['permalink'] ); ?>">
					<span class="sponsor-featured-directory-image" aria-hidden="true">
						<?php $sponsor_image = ! empty( $sponsor['sponsor_id'] ) ? conexao_sponsor_carousel_image( $sponsor['sponsor_id'], $sponsor['title'], false, '96px' ) : ''; ?>
						<?php if ( $sponsor_image ) : ?>
							<?php echo $sponsor_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by conexao_sponsor_carousel_image(), which escapes its own output. ?>
						<?php else : ?>
							<svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
						<?php endif; ?>
					</span>
					<span class="sponsor-featured-directory-content">
						<?php if ( ! empty( $sponsor['is_featured'] ) ) : ?>
							<span class="sponsor-featured-directory-badge"><?php esc_html_e( 'Parceiro em destaque', 'conexao-br-irlanda' ); ?></span>
						<?php endif; ?>
						<strong class="sponsor-featured-directory-title"><?php echo esc_html( $sponsor['title'] ); ?></strong>
						<?php if ( ! empty( $sponsor['category'] ) || ! empty( $sponsor['county'] ) ) : ?>
							<span class="sponsor-featured-directory-meta"><?php echo esc_html( implode( ' · ', array_filter( array( $sponsor['category'], $sponsor['county'] ) ) ) ); ?></span>
						<?php endif; ?>
						<span class="sponsor-featured-directory-link"><?php esc_html_e( 'Conhecer o Parceiro', 'conexao-br-irlanda' ); ?><span aria-hidden="true"> →</span></span>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
