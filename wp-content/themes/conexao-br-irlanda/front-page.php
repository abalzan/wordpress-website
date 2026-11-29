<?php
/**
 * Front Page Template
 *
 * @package Conexao_BR_Irlanda
 */

get_header();

// Get dynamic content or use defaults
$hero_title    = get_theme_mod( 'conexao_hero_title', __( 'Informação, apoio e comunidade para a sua jornada na <span>Irlanda</span>', 'conexao-br-irlanda' ) );
$hero_subtitle = get_theme_mod( 'conexao_hero_subtitle', __( 'Guias práticos, notícias, eventos e conteúdos feitos por e para brasileiros que vivem na Irlanda.', 'conexao-br-irlanda' ) );
// The hero background is a responsive <picture> element (see below) that
// selects the correct asset based on viewport:
//   Desktop (≥769px): conexaobr_Hero_image.png — the 3.71:1 cinematic master
//                     (with the brand's green text-safe zone on the left).
//   Mobile (≤768px):  conexaobr_Hero_image_mobile.webp/.png — dedicated
//                     1.8:1 compositions (WebP 900×500, PNG fallback
//                     1683×935).
// The EDITORIAL layer (assets/css/editorial.css) composes this same picture as
// the right-hand half of the cover — no markup, source or asset change — and
// crops it with object-position so the castle and family, not the text-safe
// wash, fill the frame. The markup, the three sources and the LCP attributes
// are pinned by tests/test-hero-preload-fallback.php.
// All assets are committed project files loaded via
// get_template_directory_uri() so they resolve identically in local and
// production (no Media Library / localhost URL).

// Featured Apoiadores availability. Data-driven from the EXISTING sponsor
// fields ("Apoiador em destaque" / "Ordem de exibição") via
// conexao_get_featured_sponsors() — see template-parts/featured-sponsors.php.
// The banner below the hero renders only when at least one supporter is
// featured, so no empty band is ever reserved (the transient-cached query
// makes this check cheap).
$featured_sponsors_available = ! empty( conexao_get_featured_sponsors() );
?>

<main id="primary" class="site-main">

<!-- Hero Section -->
<section class="hero-section" aria-label="<?php esc_attr_e( 'Destaque da Comunidade', 'conexao-br-irlanda' ); ?>">

	<!-- Full-bleed cinematic hero image (project asset). The img is decorative:
	     the overlaid copy carries the page message, so alt="" + aria-hidden. -->
	<div class="hero-background" aria-hidden="true">
		<picture>
			<!-- Mobile (≤768px): dedicated 1.8:1 full-bleed compositions.
			     WebP first (900×500, ≈100 KB — re-encoded from the PNG master
			     at q85; 900 device px covers the mobile hero at DPR 2 up to
			     450 CSS px, which spans every phone width this layout ships),
			     PNG fallback (1683×935 — same 1.8:1 framing at higher
			     resolution). The browser selects the matching asset
			     automatically — no JavaScript. The width/height attributes
			     give each source a truthful pre-load intrinsic-ratio hint
			     (1.8:1); they never stretch the image because CSS fully
			     determines the rendered box. -->
			<source
				media="(max-width: 768px)"
				type="image/webp"
				width="900"
				height="500"
				srcset="<?php echo esc_url( get_template_directory_uri() . '/assets/images/conexaobr_Hero_image_mobile.webp' ); ?>">
			<source
				media="(max-width: 768px)"
				width="1683"
				height="935"
				srcset="<?php echo esc_url( get_template_directory_uri() . '/assets/images/conexaobr_Hero_image_mobile.png' ); ?>">
			<!-- Desktop (≥769px): WebP first with a two-candidate responsive
			     ladder (q88, visually lossless, same encoding as the master):
			       - conexaobr_Hero_image-1600.webp (1600×594, ≈140 KB) — covers
			         DPR-1 desktops rendering the hero at ≤1600 CSS px (the
			         hero is full-bleed, so sizes="100vw" is exact). PageSpeed
			         measured the hero rendering at ~1516×563 while the
			         2057px master was being downloaded (~84.5 KiB waste).
			       - conexaobr_Hero_image.webp (2057×764, ≈225 KB) — kept for
			         DPR-2 / very wide screens where it is genuinely needed.
			     PNG fallback for browsers without WebP support. Placed AFTER
			     the mobile sources so mobile WebP-capable browsers keep
			     matching the dedicated mobile asset first. -->
			<source
				media="(min-width: 769px)"
				type="image/webp"
				width="2057"
				height="764"
				sizes="100vw"
				srcset="<?php echo esc_url( get_template_directory_uri() . '/assets/images/conexaobr_Hero_image-1600.webp' ); ?> 1600w, <?php echo esc_url( get_template_directory_uri() . '/assets/images/conexaobr_Hero_image.webp' ); ?> 2057w">
			<!-- Desktop: cinematic composition (conexaobr_Hero_image.png,
			     2057×764 intrinsic). The 3.71:1 hero slot is reserved by the
			     .hero-section aspect-ratio rule in CSS — not by these
			     attributes — so width/height only carry honest pre-load
			     intrinsic metadata; object-fit:cover handles the crop. -->
			<img class="hero-background-img"
				src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/conexaobr_Hero_image.png' ); ?>"
				width="2057"
				height="764"
				alt=""
				loading="eager"
				fetchpriority="high"
				aria-hidden="true">
		</picture>
	</div>

	<div class="site-container">
		<!-- Hero copy: Badge → Heading → Description → CTAs. Single column by
		     design — the copy never shares its line box with the photograph or
		     the Apoiadores banner, which both live in their own bands. -->
		<div class="hero-content">
			<!-- Left column: Badge → Heading → Description → CTAs. Content and
			     links unchanged; only wrapped for the two-column layout. -->
			<div class="hero-copy">
				<div class="hero-badge">
					<span class="hero-badge-dot"></span>
					<?php esc_html_e( 'Brasileiros na Irlanda', 'conexao-br-irlanda' ); ?>
				</div>
				<h1 class="hero-title"><?php echo wp_kses_post( $hero_title ); ?></h1>
				<p class="hero-subtitle"><?php echo esc_html( $hero_subtitle ); ?></p>
				<div class="hero-ctas">
					<a href="<?php echo esc_url( conexao_get_guides_archive_url() ); ?>" class="btn btn-primary">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
							<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
							<path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
						</svg>
						<?php esc_html_e( 'Explorar Guias', 'conexao-br-irlanda' ); ?>
					</a>
					<a href="<?php echo esc_url( conexao_lang_url( '/eventos/' ) ); ?>" class="btn btn-outline">
						<?php esc_html_e( 'Ver Eventos', 'conexao-br-irlanda' ); ?>
					</a>
				</div>
			</div>
		</div>
	</div>
	<?php
	/*
	 * One generic dispatch call — the template no longer knows any event identity
	 * (r10 §7.11). The engine selects the event, the theme resolves its package and
	 * renders only the placements that belong on this route; with no active event
	 * this prints nothing at all.
	 */
	if ( function_exists( 'conexao_commemorative_render_placement' ) ) {
		conexao_commemorative_render_placement( 'homepage_hero' );
	}
	?>
</section>

<?php if ( $featured_sponsors_available ) : ?>
<!-- Featured Apoiadores banner -->
<?php
/*
 * The Apoiadores carousel lives in its OWN band immediately below the hero
 * cover, before Acesso Rápido — the single, predictable sponsor placement on
 * the homepage. It is the SAME component (query, ordering, links, arrows, dots,
 * autoplay, live region and accessibility all untouched): only its container
 * changed. `$featured_sponsors_available` gates the band, so a site with no
 * supporter marked "Apoiador em destaque" renders nothing at all.
 */
?>
<section class="featured-sponsors-section" aria-labelledby="featured-sponsors-label">
	<div class="site-container">
		<div class="featured-sponsors-card">
			<p class="featured-sponsors-label" id="featured-sponsors-label"><?php esc_html_e( 'Apoiadores em destaque', 'conexao-br-irlanda' ); ?></p>
			<?php get_template_part( 'template-parts/featured-sponsors' ); ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- Quick Access Categories -->
<section class="quick-access-section" aria-labelledby="quick-access-heading">
	<div class="site-container">
		<h2 id="quick-access-heading" class="quick-access-heading"><?php esc_html_e( 'Acesso Rápido', 'conexao-br-irlanda' ); ?></h2>
		<div class="quick-access-grid">
			<?php
			/*
			 * CANONICAL QUICK-ACCESS CARDS.
			 *
			 * Eight destinations, one source of truth. The array below is the
			 * ONLY definition of this band's label / icon / destination: the
			 * footer's Explore column and every other surface resolve their
			 * links through the same URL helpers, so a destination can never
			 * drift between two hand-maintained copies.
			 *
			 * Card resolution (see template-parts/quick-access-card.php):
			 *   'term'   → the existing /guias/?categoria=… guide filter, using
			 *              the real conexao_category term slug (translated in an
			 *              English request);
			 *   'url'    → a canonical PORTUGUESE path, resolved through
			 *              conexao_lang_url() so EN visitors reach /en/…;
			 *   'guides' → the canonical Guias archive.
			 *
			 * The EIGHTH card is the discovery action ("Ver todos os guias").
			 * It is deliberately last: editorial.css tints the last tile
			 * orange, so the band always ends on its one outward action.
			 *
			 * Order follows the reader's journey — where to live, how to stay
			 * healthy, how to work, which papers you need, money in, money
			 * from the State, what is happening, and finally "show me
			 * everything".
			 */
			$quick_access_cards = array(
				array( 'key' => 'moradia', 'icon' => 'home', 'title' => __( 'Moradia', 'conexao-br-irlanda' ), 'description' => __( 'Casas e apartamentos', 'conexao-br-irlanda' ), 'term' => 'moradia' ),
				array( 'key' => 'saude', 'icon' => 'heart', 'title' => __( 'Saúde', 'conexao-br-irlanda' ), 'description' => __( 'Acesso à saúde', 'conexao-br-irlanda' ), 'term' => 'saude' ),
				array( 'key' => 'empregos', 'icon' => 'briefcase', 'title' => __( 'Empregos', 'conexao-br-irlanda' ), 'description' => __( 'Oportunidades de trabalho', 'conexao-br-irlanda' ), 'url' => '/empregos/' ),
				array( 'key' => 'documentos', 'icon' => 'file-text', 'title' => __( 'Documentos', 'conexao-br-irlanda' ), 'description' => __( 'Vistos e PPS Number', 'conexao-br-irlanda' ), 'term' => 'documentos' ),
				array( 'key' => 'financas', 'icon' => 'dollar', 'title' => __( 'Finanças', 'conexao-br-irlanda' ), 'description' => __( 'Bancos e impostos', 'conexao-br-irlanda' ), 'term' => 'financas' ),
				array( 'key' => 'beneficios', 'icon' => 'gift', 'title' => __( 'Benefícios', 'conexao-br-irlanda' ), 'description' => __( 'Auxílios e subsídios', 'conexao-br-irlanda' ), 'term' => 'beneficios' ),
				array( 'key' => 'eventos', 'icon' => 'calendar', 'title' => __( 'Eventos', 'conexao-br-irlanda' ), 'description' => __( 'Agenda da comunidade', 'conexao-br-irlanda' ), 'url' => '/eventos/' ),
				array( 'key' => 'guias', 'icon' => 'book', 'title' => __( 'Ver todos os guias', 'conexao-br-irlanda' ), 'description' => __( 'Guias práticos', 'conexao-br-irlanda' ), 'guides' => true ),
			);

			$icon_svgs = array(
				'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline>',
				'briefcase' => '<rect x="3" y="7" width="18" height="14" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><path d="M3 12h18"></path>',
				'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>',
				'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>',
				'dollar' => '<line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>',
				'gift' => '<polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path>',
				'utensils' => '<path d="M18 8h1a4 4 0 0 1 0 8h-1"></path><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path><line x1="6" y1="1" x2="6" y2="4"></line><line x1="10" y1="1" x2="10" y2="4"></line><line x1="14" y1="1" x2="14" y2="4"></line>',
				'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line>',
				'graduation-cap' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 2.5 3 6 3s3 0 6-3v-5"></path>',
				'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline>',
				'map' => '<polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon><line x1="8" y1="2" x2="8" y2="18"></line><line x1="16" y1="6" x2="16" y2="22"></line>',
				'book' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>',
				'pen' => '<path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>',
				'compass' => '<circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>',
			);

			foreach ( $quick_access_cards as $card ) :
				get_template_part( 'template-parts/quick-access-card', null, array( 'card' => $card, 'icons' => $icon_svgs ) );
			endforeach;
			?>
		</div>
	</div>
</section>

<!-- Editorial block: featured story, latest articles, upcoming events -->
<?php
/*
 * One editorial block, three columns, ONE query per concern:
 *
 *   Column 1 "Em destaque"      — the newest editorial record (guide/post)
 *   Column 2 "Mais recentes"    — the next three from the SAME query
 *   Column 3 "Próximos eventos" — upcoming events from the shared event ID list
 *
 * Content types are deliberately restricted to genuinely editorial records:
 * Guias (guide) and Blog (post). Eventos, Lazer, Apoiadores and Empregos have
 * their own surfaces (this block's third column, /lazer/, the Hero carousel and
 * /empregos/) and must never be duplicated here. Nothing is hard-coded: every
 * title, image, category and date comes from the CMS.
 */
$editorial_query = new WP_Query(
	array(
		'post_type'           => array( 'guide', 'post' ),
		'posts_per_page'      => 4,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	)
);
?>
<section class="section section--editorial" aria-label="<?php esc_attr_e( 'Conteúdo em destaque', 'conexao-br-irlanda' ); ?>">
	<div class="site-container">
		<div class="editorial-grid">

			<!-- Column 1 — Em destaque -->
			<div class="editorial-col editorial-col--feature">
				<div class="editorial-head">
					<h2 class="section-title"><?php esc_html_e( 'Em destaque', 'conexao-br-irlanda' ); ?></h2>
				</div>
				<?php if ( $editorial_query->have_posts() ) :
					$editorial_query->the_post();
					$featured_categories = get_the_terms( get_the_ID(), 'conexao_category' );
					$featured_type       = get_post_type_object( get_post_type() );
					?>
					<article class="featured-article">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="featured-article-image">
								<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'conexao-hero', array( 'loading' => 'lazy', 'sizes' => '(max-width: 768px) 92vw, 38vw' ) ); ?></a>
							</div>
						<?php endif; ?>
						<div class="featured-article-content">
							<?php if ( $featured_type || ( $featured_categories && ! is_wp_error( $featured_categories ) ) ) : ?>
								<div class="featured-article-categories">
									<?php if ( $featured_categories && ! is_wp_error( $featured_categories ) ) : ?>
										<span class="featured-article-category"><?php echo esc_html( $featured_categories[0]->name ); ?></span>
									<?php endif; ?>
									<?php if ( $featured_type ) : ?>
										<span class="featured-article-category"><?php echo esc_html( conexao_content_type_label( get_post_type() ) ); ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<h3 class="featured-article-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="featured-article-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28, '...' ) ); ?></p>
							<div class="featured-article-meta">
								<span>
									<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
										<circle cx="12" cy="12" r="10"></circle>
										<polyline points="12 6 12 12 16 14"></polyline>
									</svg>
									<?php echo esc_html( conexao_reading_time_text() ); ?>
								</span>
								<span>
									<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
										<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
										<line x1="16" y1="2" x2="16" y2="6"></line>
										<line x1="8" y1="2" x2="8" y2="6"></line>
										<line x1="3" y1="10" x2="21" y2="10"></line>
									</svg>
									<?php echo esc_html( get_the_date() ); ?>
								</span>
							</div>
						</div>
					</article>
				<?php else : ?>
					<p class="editorial-empty"><?php esc_html_e( 'Novos conteúdos serão publicados em breve.', 'conexao-br-irlanda' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- Column 2 — Mais recentes -->
			<div class="editorial-col editorial-col--recent">
				<div class="editorial-head">
					<h2 class="section-title"><?php esc_html_e( 'Mais recentes', 'conexao-br-irlanda' ); ?></h2>
					<a href="<?php echo esc_url( conexao_lang_url( '/blog/' ) ); ?>" class="section-link">
						<?php esc_html_e( 'Ver todos', 'conexao-br-irlanda' ); ?>
						<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
							<line x1="5" y1="12" x2="19" y2="12"></line>
							<polyline points="12 5 19 12 12 19"></polyline>
						</svg>
					</a>
				</div>
				<?php if ( $editorial_query->have_posts() ) : ?>
					<ul class="editorial-list">
						<?php
						$recent_rendered = 0;
						while ( $editorial_query->have_posts() && $recent_rendered < 3 ) :
							$editorial_query->the_post();
							$recent_rendered++;
							$recent_categories = get_the_terms( get_the_ID(), 'conexao_category' );
							?>
							<li>
								<article class="post-card post-card--row">
									<?php if ( has_post_thumbnail() ) : ?>
										<div class="post-card-image">
											<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'conexao-card', array( 'loading' => 'lazy', 'sizes' => '96px' ) ); ?></a>
										</div>
									<?php endif; ?>
									<div class="post-card-body">
										<?php
										$recent_type = get_post_type_object( get_post_type() );
										if ( $recent_type || ( $recent_categories && ! is_wp_error( $recent_categories ) ) ) :
											?>
											<div class="post-card-categories">
												<?php if ( $recent_categories && ! is_wp_error( $recent_categories ) ) : ?>
													<span class="post-card-category"><?php echo esc_html( $recent_categories[0]->name ); ?></span>
												<?php endif; ?>
												<?php if ( $recent_type ) : ?>
													<span class="post-card-category"><?php echo esc_html( conexao_content_type_label( get_post_type() ) ); ?></span>
												<?php endif; ?>
											</div>
										<?php endif; ?>
										<h3 class="post-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
										<div class="post-card-meta">
											<span>
												<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
													<circle cx="12" cy="12" r="10"></circle>
													<polyline points="12 6 12 12 16 14"></polyline>
												</svg>
												<?php echo esc_html( conexao_reading_time_text() ); ?>
											</span>
										</div>
									</div>
								</article>
							</li>
						<?php endwhile; ?>
					</ul>
				<?php endif; wp_reset_postdata(); ?>
			</div>

			<!-- Column 3 — Próximos eventos -->
			<div class="editorial-col editorial-col--events">
				<div class="editorial-head">
					<h2 class="section-title"><?php esc_html_e( 'Próximos eventos', 'conexao-br-irlanda' ); ?></h2>
				</div>
				<?php
				/*
				 * SAME event selection as the /eventos/ archive: the shared ordered
				 * upcoming-ID list (recurrence-aware via Conexao_Event_Query) when the
				 * event runtime is active, the legacy date-meta query otherwise.
				 */
				$front_upcoming_ids = conexao_event_upcoming_ids();

				$front_events_args = array(
					'post_type'              => 'event',
					'post_status'            => 'publish',
					'posts_per_page'         => 2,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				);

				// B2 fallback: secondary queries do not inherit the archive's language
				// scope, so Polylang would narrow this query to `en` only and drop the
				// curated PT fallback records. Widen to EN+PT exactly like the archive
				// does; the ID list itself stays language-curated, so no event is ever
				// shown twice. PT behaviour is byte-for-byte unchanged.
				if ( function_exists( 'conexao_polylang_active' ) && conexao_polylang_active() && function_exists( 'conexao_requested_language_slug' ) && 'en' === conexao_requested_language_slug() ) {
					$front_events_args['lang'] = 'en,pt';
				}

				if ( is_array( $front_upcoming_ids ) ) {
					$front_events_args['post__in'] = empty( $front_upcoming_ids ) ? array( 0 ) : $front_upcoming_ids;
					$front_events_args['orderby']  = 'post__in';
					$front_events_args['order']    = 'ASC';
				} else {
					$front_events_args['meta_key']     = '_event_date';
					$front_events_args['meta_value']   = current_time( 'Y-m-d' );
					$front_events_args['meta_compare'] = '>=';
					$front_events_args['meta_type']    = 'DATE';
					$front_events_args['orderby']      = 'meta_value';
					$front_events_args['order']        = 'ASC';
				}

				$events_list = new WP_Query( $front_events_args );
				if ( $events_list->have_posts() ) :
					?>
					<ul class="editorial-events">
						<?php while ( $events_list->have_posts() ) : $events_list->the_post(); ?>
							<li><?php get_template_part( 'template-parts/event', 'preview' ); ?></li>
						<?php endwhile; wp_reset_postdata(); ?>
					</ul>
					<?php
				else :
					?>
					<p class="editorial-empty"><?php esc_html_e( 'Nenhum evento próximo no momento.', 'conexao-br-irlanda' ); ?></p>
					<?php
				endif;
				?>
				<a href="<?php echo esc_url( conexao_lang_url( '/eventos/' ) ); ?>" class="editorial-more">
					<?php esc_html_e( 'Ver todos os eventos', 'conexao-br-irlanda' ); ?>
					<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<line x1="5" y1="12" x2="19" y2="12"></line>
						<polyline points="12 5 19 12 12 19"></polyline>
					</svg>
				</a>
			</div>

		</div>
	</div>
</section>

<!-- Latest News (Blog) -->

<?php
// "Ultimas Novidades" — the newest Blog posts, answering "what's new?"
// (the editorial block above answers "what's in focus?"). Blog posts (post) ONLY: Guias,
// Eventos, Cursos, Lazer, Empregos and Apoiadores are intentionally
// excluded. One bounded query, ID list transient-cached under
// conexao_home_latest and invalidated on save/delete (functions.php),
// then re-fetched by post__in so the cards reuse the existing post-card
// component and its responsive-image treatment unchanged. The section
// renders nothing while there are no posts to show.
$latest_news_ids = conexao_latest_blog_posts( 3 );
if ( ! empty( $latest_news_ids ) ) :
	?>
<section class="section section--gray section--latest-news" aria-labelledby="latest-news-heading">
	<div class="site-container">
		<div class="section-header">
			<div class="section-header-left">
				<span class="section-eyebrow"><?php esc_html_e( 'Blog', 'conexao-br-irlanda' ); ?></span>
				<h2 class="section-title" id="latest-news-heading"><?php esc_html_e( 'Últimas novidades', 'conexao-br-irlanda' ); ?></h2>
			</div>
			<a href="<?php echo esc_url( conexao_lang_url( '/blog/' ) ); ?>" class="section-link">
				<?php esc_html_e( 'Ver todos', 'conexao-br-irlanda' ); ?>
				<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
					<line x1="5" y1="12" x2="19" y2="12"></line>
					<polyline points="12 5 19 12 12 19"></polyline>
				</svg>
			</a>
		</div>

		<div class="cards-grid">
			<?php
			$latest_news_query = new WP_Query( array(
				'post__in'               => $latest_news_ids,
				'post_type'              => 'post',
				// Must match conexao_latest_blog_posts(): publication date,
				// newest first (post__in preserves the cached ID order).
				'orderby'                => 'post__in',
				'posts_per_page'         => count( $latest_news_ids ),
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			) );
			if ( $latest_news_query->have_posts() ) :
				while ( $latest_news_query->have_posts() ) : $latest_news_query->the_post();
					$latest_news_cats = get_the_terms( get_the_ID(), 'conexao_category' );
					?>
					<article class="post-card">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="post-card-image">
								<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'conexao-card', array( 'loading' => 'lazy', 'sizes' => '(max-width: 768px) 92vw, 380px' ) ); ?></a>
							</div>
						<?php endif; ?>
						<div class="post-card-body">
							<?php if ( $latest_news_cats && ! is_wp_error( $latest_news_cats ) ) : ?>
								<div class="post-card-categories">
									<span class="post-card-category"><?php echo esc_html( $latest_news_cats[0]->name ); ?></span>
								</div>
							<?php endif; ?>
							<h3 class="post-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="post-card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 15, '...' ) ); ?></p>
							<div class="post-card-meta">
								<span><?php echo esc_html( get_the_date() ); ?></span>
								<span><?php echo esc_html( conexao_reading_time_text() ); ?></span>
							</div>
						</div>
					</article>
				<?php endwhile; wp_reset_postdata();
			endif; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- Job Search Resources (single source of truth: conexao_job_resources(), same data as /empregos/) -->
<section class="section section--gray section--jobs" aria-labelledby="jobs-home-title">
	<div class="site-container">
		<div class="section-header">
			<div class="section-header-left">
				<span class="section-eyebrow"><?php esc_html_e( 'Oportunidades', 'conexao-br-irlanda' ); ?></span>
				<h2 class="section-title" id="jobs-home-title"><?php esc_html_e( 'Onde procurar emprego', 'conexao-br-irlanda' ); ?></h2>
			</div>
			<a href="<?php echo esc_url( conexao_lang_url( '/empregos/' ) ); ?>" class="section-link"><?php esc_html_e( 'Ver mais', 'conexao-br-irlanda' ); ?></a>
		</div>
		<?php get_template_part( 'template-parts/job-resources', 'preview' ); ?>
	</div>
</section>

<?php get_template_part( 'template-parts/newsletter-section' ); ?>

<!-- Apoiadores strip -->
<?php
/*
 * Apoiadores strip above the footer.
 *
 * Data comes from the SAME helper the Hero carousel uses
 * (conexao_get_featured_sponsors(): published sponsors flagged "Apoiador em
 * destaque", ordered by "Ordem de exibição", transient-cached under the
 * language-scoped `conexao_home_sponsors` key). No new query, no new cache and
 * no hard-coded business: editing a supporter in wp-admin updates this band.
 * Capped at six so the strip stays one line on a desktop.
 */
$sponsor_strip_items = function_exists( 'conexao_get_featured_sponsors' ) ? conexao_get_featured_sponsors() : array();
if ( ! empty( $sponsor_strip_items ) ) :
	$sponsor_strip_items = array_slice( $sponsor_strip_items, 0, 6 );
	?>
<section class="section section--sponsors" aria-labelledby="sponsor-strip-title">
	<div class="site-container">
		<div class="sponsor-strip">
			<p class="sponsor-strip-label" id="sponsor-strip-title"><?php esc_html_e( 'Apoiadores que fortalecem a nossa comunidade', 'conexao-br-irlanda' ); ?></p>
			<ul class="sponsor-strip-list">
				<?php foreach ( $sponsor_strip_items as $sponsor_strip_item ) : ?>
					<li>
						<a class="sponsor-strip-link" href="<?php echo esc_url( $sponsor_strip_item['permalink'] ); ?>">
							<?php if ( ! empty( $sponsor_strip_item['image_id'] ) ) : ?>
								<?php
								echo wp_get_attachment_image(
									(int) $sponsor_strip_item['image_id'],
									'medium',
									false,
									array(
										'class'   => 'sponsor-strip-logo',
										'loading' => 'lazy',
										'alt'     => $sponsor_strip_item['title'],
									)
								);
								?>
							<?php endif; ?>
							<span class="sponsor-strip-name"><?php echo esc_html( $sponsor_strip_item['title'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
<?php endif; ?>

</main>

<?php get_footer();
