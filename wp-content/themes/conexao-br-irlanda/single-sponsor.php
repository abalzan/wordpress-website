<?php
/**
 * Single Parceiro (sponsor) template.
 *
 * Renders the detail page for an /apoiadores/ entry — the rich information
 * destination behind every sponsor card and homepage carousel slide:
 *
 *   Who the Parceiro is  → name, category, county, main image
 *   What they do         → the existing WordPress content (description)
 *   How to contact them  → "Entre em contato" with one button per configured
 *                          channel (Website / Instagram / Facebook / WhatsApp /
 *                          LinkedIn / TikTok / E-mail / Outro), rendered ONLY
 *                          for channels that actually exist.
 *
 * Contact data comes exclusively from the existing data model — no new meta,
 * no duplicated storage:
 *
 *   - `_sponsor_contacts` structured repeater rows (admin-curated order),
 *     read through conexao_sponsor_contact_rows() which ALSO folds in the
 *     legacy `_sponsor_link` official website first, so records that only
 *     have that single field keep producing a complete detail page.
 *   - The main image reuses conexao_sponsor_image_id() (canonical
 *     "Imagem do Parceiro" → legacy mobile/desktop/logo metas → featured
 *     image fallback chain).
 *
 * The homepage Hero carousel stays visually clean: it links here instead of
 * carrying contact icons. External links open safely in a new tab
 * (target="_blank" rel="noopener noreferrer"); WhatsApp wa.me deep links
 * work immediately on mobile.
 *
 * @package Conexao_BR_Irlanda
 */

get_header();
?>

<?php
// STAGE 3.1 — B2 fallback notice (EN chrome + PT body). No-op on PT requests.
if ( function_exists( 'conexao_b2_fallback_notice' ) ) {
	conexao_b2_fallback_notice();
}
?>

<?php while ( have_posts() ) : the_post(); ?>

	<?php
	$sponsor_id = get_the_ID();

	// Ordered contact rows (official website + repeater rows, deduplicated).
	$sponsor_contact_rows = conexao_sponsor_contact_rows( $sponsor_id );

	// Taxonomy context.
	$sponsor_categories = get_the_terms( $sponsor_id, 'conexao_category' );
	$sponsor_counties   = get_the_terms( $sponsor_id, 'conexao_county' );

	// Canonical main image attachment ID with legacy fallbacks (0 = none).
	$sponsor_image_id = conexao_sponsor_image_id( $sponsor_id );

	$sponsor_archive_url = get_post_type_archive_link( 'sponsor' );
	if ( ! $sponsor_archive_url ) {
		$sponsor_archive_url = home_url( '/apoiadores/' );
	}
	?>

	<div class="site-container sponsor-single">
		<main id="primary" class="content-area">

			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

				<a href="<?php echo esc_url( $sponsor_archive_url ); ?>" class="sponsor-single-back">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
					<span><?php esc_html_e( 'Todos os Parceiros', 'conexao-br-irlanda' ); ?></span>
				</a>

				<div class="sponsor-single-layout">

				<?php
				// Main image: ONE canonical Parceiro asset ("Imagem do
				// Parceiro") — responsive WordPress image with srcset/sizes,
				// used identically on desktop and mobile. This image is the
				// page's LCP element: eager + fetchpriority high.
				$sponsor_hero_html = '';
				if ( $sponsor_image_id ) {
					$sponsor_src = wp_get_attachment_image_url( $sponsor_image_id, 'large' );

					if ( $sponsor_src ) {
						$sponsor_alt = trim( (string) get_post_meta( $sponsor_image_id, '_wp_attachment_image_alt', true ) );
						if ( '' === $sponsor_alt ) {
							$sponsor_alt = get_the_title();
						}

						$sponsor_dimensions = wp_get_attachment_image_src( $sponsor_image_id, 'large' );
						$sponsor_srcset     = wp_get_attachment_image_srcset( $sponsor_image_id, 'large' );

						$sponsor_hero_html = '<img src="' . esc_url( $sponsor_src ) . '"';
						if ( $sponsor_srcset ) {
							$sponsor_hero_html .= ' srcset="' . esc_attr( $sponsor_srcset ) . '"';
						}
						$sponsor_hero_html .= ' sizes="(min-width: 769px) 360px, 92vw"';
						if ( $sponsor_dimensions ) {
							$sponsor_hero_html .= ' width="' . esc_attr( (string) (int) $sponsor_dimensions[1] ) . '"'
								. ' height="' . esc_attr( (string) (int) $sponsor_dimensions[2] ) . '"';
						}
						$sponsor_hero_html .= ' alt="' . esc_attr( $sponsor_alt ) . '" loading="eager" fetchpriority="high" decoding="async" />';
					}
				}

				if ( $sponsor_hero_html ) : ?>
					<figure class="sponsor-single-hero">
						<?php echo $sponsor_hero_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?>
					</figure>
				<?php endif; ?>

				<div class="sponsor-single-info">

					<header class="sponsor-single-header">
						<?php if ( $sponsor_categories && ! is_wp_error( $sponsor_categories ) ) : ?>
							<div class="post-categories">
								<?php foreach ( $sponsor_categories as $category ) : ?>
									<span class="hero-category"><?php echo esc_html( $category->name ); ?></span>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<h1 class="entry-title"><?php the_title(); ?></h1>

						<?php if ( $sponsor_counties && ! is_wp_error( $sponsor_counties ) ) : ?>
							<div class="sponsor-single-location">
								<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
									<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"></path>
									<circle cx="12" cy="10" r="3"></circle>
								</svg>
								<span><?php echo esc_html( wp_list_pluck( $sponsor_counties, 'name' )[0] ); ?></span>
							</div>
						<?php endif; ?>
					</header>

					<div class="sponsor-single-body">

					<?php if ( trim( get_the_content() ) ) : ?>
						<div class="sponsor-single-content entry-content">
							<?php the_content(); ?>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $sponsor_contact_rows ) ) : ?>
						<aside class="sponsor-single-contact" aria-labelledby="sponsor-contact-title">
							<h2 class="sponsor-single-contact-title" id="sponsor-contact-title"><?php esc_html_e( 'Entre em contato', 'conexao-br-irlanda' ); ?></h2>
							<p class="sponsor-single-contact-intro"><?php esc_html_e( 'Escolha um canal para falar diretamente com o Parceiro:', 'conexao-br-irlanda' ); ?></p>

							<ul class="sponsor-contact-list">
								<?php foreach ( $sponsor_contact_rows as $contact_row ) :
									$contact_external = ! empty( $contact_row['external'] );
									$contact_attrs    = $contact_external ? ' target="_blank" rel="noopener noreferrer"' : '';
									?>
									<li class="sponsor-contact-item">
										<a href="<?php echo esc_url( $contact_row['url'] ); ?>"
											class="sponsor-contact-btn sponsor-contact-btn--<?php echo esc_attr( sanitize_html_class( $contact_row['type'] ) ); ?>"<?php echo $contact_attrs; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute pair built above. */ ?>>
											<span class="sponsor-contact-icon"><?php echo conexao_contact_icon( $contact_row['type'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG built by conexao_contact_icon(). ?></span>
											<span class="sponsor-contact-label"><?php echo esc_html( $contact_row['label'] ); ?></span>
											<?php if ( $contact_external ) : ?>
												<span class="screen-reader-text"><?php esc_html_e( '(abre em nova aba)', 'conexao-br-irlanda' ); ?></span>
											<?php endif; ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</aside>
					<?php endif; ?>

					</div><!-- /.sponsor-single-body -->

				</div><!-- /.sponsor-single-info -->

				</div><!-- /.sponsor-single-layout -->

				<?php
				// Related partners: by shared category or county, limit 3, excluding current post.
				$related_sponsors = conexao_seo_related_sponsors( $sponsor_id, 3 );
				if ( ! empty( $related_sponsors ) ) :
					?>
					<section class="related-posts" aria-labelledby="sponsor-related-title">
						<h3 class="related-posts-title" id="sponsor-related-title"><?php esc_html_e( 'Parceiros relacionados', 'conexao-br-irlanda' ); ?></h3>
						<div class="related-posts-grid">
							<?php foreach ( $related_sponsors as $related ) : ?>
								<?php
								$related_image_id   = conexao_sponsor_image_id( $related['id'] );
								$related_image_html = '';
								if ( $related_image_id ) {
									$related_src = wp_get_attachment_image_url( $related_image_id, 'medium' );
									if ( $related_src ) {
										$related_image_html = '<img src="' . esc_url( $related_src ) . '" alt="' . esc_attr( $related['title'] ) . '" loading="lazy" decoding="async" />';
									}
								}
								?>
								<article class="related-post-card">
									<?php if ( $related_image_html ) : ?>
										<a href="<?php echo esc_url( $related['url'] ); ?>" class="related-post-thumb"><?php echo $related_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></a>
									<?php endif; ?>
									<div class="related-post-content">
										<h4 class="related-post-title"><a href="<?php echo esc_url( $related['url'] ); ?>"><?php echo esc_html( $related['title'] ); ?></a></h4>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>


			</article>

		</main>
	</div>

<?php endwhile; ?>

<?php get_footer();