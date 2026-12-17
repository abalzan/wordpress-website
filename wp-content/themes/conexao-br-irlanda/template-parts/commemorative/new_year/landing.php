<?php
/**
 * New Year package — dedicated landing-page journey.
 *
 * "Two Countries, One New Beginning" (brief §4): a five-chapter editorial
 * journey inside the shared landing shell. The shell renders the page's own
 * `<h1>` and intro from the PAGE record; this template then opens with the
 * approved celebration artwork, walks through the meaning of a new beginning,
 * two balanced ways of celebrating, the practical resources the portal
 * already publishes, the Shared Light interaction and a warm close.
 *
 * The composition is the package's REUSE MAP (r10 §7.12 field 6): every module
 * surfaces EXISTING records by slug and never copies their content. The slugs
 * are the canonical Portuguese records; the helper resolves the current
 * language through Polylang and falls back to the canonical record when a
 * translation is missing (B2 policy). Archive links go through
 * `conexao_lang_url()`, so no language-dependent route is ever hardcoded.
 *
 * The page therefore survives the event window: it reads pages, guides, jobs,
 * course providers, places and the shared upcoming-events engine — never the
 * event record's schedule. It renders identically inside or outside the
 * active window.
 *
 * Cultural accuracy: Chapter 3 describes how the turn of the year CAN be
 * marked in Brazil and in Ireland, never how a country "is". Each side closes
 * with a nuance note, and no historical origin is claimed.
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

$ce_art_uri = get_template_directory_uri() . '/assets/images/presentations/new_year/';

/*
 * Chapter copy. PT and EN are separate, natural texts — never a locale swap
 * on the same strings — and neither language ever appears in the other's
 * rendering.
 */
if ( $ce_english ) {
	$ce_copy = array(
		'ch1_kicker'        => __( 'Chapter 1 · One night, two cities', 'conexao-br-irlanda' ),
		'ch1_title'         => __( 'One night, two cities', 'conexao-br-irlanda' ),
		'ch1_text'          => __( 'When the year turns, it turns twice for us: once beneath the Brazilian summer sky, and once in the Irish winter night. The same midnight, two celebrations — and a community that belongs to both.', 'conexao-br-irlanda' ),
		'ch1_caption'       => __( 'One sky, two cities: Rio de Janeiro and Dublin welcome the New Year together.', 'conexao-br-irlanda' ),
		'ch1_alt'           => __( 'New Year celebration: fireworks over a shared night sky above Rio de Janeiro and Dublin, with champagne glasses and festive ribbons in the foreground.', 'conexao-br-irlanda' ),
		'ch2_kicker'        => __( 'Chapter 2 · The moment we begin again', 'conexao-br-irlanda' ),
		'ch2_title'         => __( 'The moment we begin again', 'conexao-br-irlanda' ),
		'ch2_intro'         => __( 'A new year is not a blank page. It is a page we turn, carrying everything the last one taught us.', 'conexao-br-irlanda' ),
		'ch2_steps'         => array(
			array(
				'title' => __( 'Looking back', 'conexao-br-irlanda' ),
				'text'  => __( 'Naming what the year held — the moves, the arrivals, the people who stayed.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Celebrating what held', 'conexao-br-irlanda' ),
				'text'  => __( 'Marking the achievements, large and small, that carried us here.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Learning from the hard parts', 'conexao-br-irlanda' ),
				'text'  => __( 'Letting difficulties teach without letting them define the next chapter.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Making room', 'conexao-br-irlanda' ),
				'text'  => __( 'Clearing space — in the calendar, at home, in our plans — for what comes next.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Beginning again', 'conexao-br-irlanda' ),
				'text'  => __( 'Starting another chapter, together, with the people who make it ours.', 'conexao-br-irlanda' ),
			),
		),
		'ch3_kicker'        => __( 'Chapter 3 · Two ways of celebrating', 'conexao-br-irlanda' ),
		'ch3_title'         => __( 'Two ways of celebrating', 'conexao-br-irlanda' ),
		'ch3_intro'         => __( 'The same turn of the year, marked in summer heat and in winter dark. Neither way is the “right” one — they are simply ours.', 'conexao-br-irlanda' ),
		'ch3_brazil'        => array(
			'tab'     => __( 'Brazil', 'conexao-br-irlanda' ),
			'season'  => __( 'summer', 'conexao-br-irlanda' ),
			'title'   => __( 'White clothes, warm night, open doors', 'conexao-br-irlanda' ),
			'body'    => __( 'In Brazil the year turns in summer. Many people wear white for Réveillon — a custom associated with peace and renewal — and gather with family and friends outdoors, where the night stays warm and the celebration can spill into the street.', 'conexao-br-irlanda' ),
			'details' => array(
				__( 'Family and friends together, often outdoors in the summer heat.', 'conexao-br-irlanda' ),
				__( 'White clothing is common for some, a personal choice for others.', 'conexao-br-irlanda' ),
				__( 'Fireworks over the water in coastal cities, gatherings at home elsewhere.', 'conexao-br-irlanda' ),
			),
			'note'    => __( 'Brazil is continental: coastal, inland, religious and secular celebrations differ widely, and every household keeps its own way.', 'conexao-br-irlanda' ),
		),
		'ch3_ireland'       => array(
			'tab'     => __( 'Ireland', 'conexao-br-irlanda' ),
			'season'  => __( 'winter', 'conexao-br-irlanda' ),
			'title'   => __( 'Early dark, warm rooms, close company', 'conexao-br-irlanda' ),
			'body'    => __( 'In Ireland the year turns in winter. The dark arrives early, and the celebration gathers indoors — family and friends at home, community gatherings, and local events that welcome the new year together.', 'conexao-br-irlanda' ),
			'details' => array(
				__( 'Winter atmosphere: an early night that brings everyone inside.', 'conexao-br-irlanda' ),
				__( 'Family, friends and community gatherings, at home and in local venues.', 'conexao-br-irlanda' ),
				__( 'A quieter, warmer welcome — and a new year that starts in the dark.', 'conexao-br-irlanda' ),
			),
			'note'    => __( 'Not a rule either: customs vary by family, town and person, and many people mark the turn of the year in their own way.', 'conexao-br-irlanda' ),
		),
		'ch4_kicker'        => __( 'Chapter 4 · Building a future between two countries', 'conexao-br-irlanda' ),
		'ch4_title'         => __( 'Building a future between two countries', 'conexao-br-irlanda' ),
		'ch4_intro'         => __( 'A new beginning is also practical: a job, a course, a document sorted, a community to belong to. These are doors already open in the portal — start with whichever one your next chapter needs.', 'conexao-br-irlanda' ),
		'ch5_kicker'        => __( 'Chapter 5 · One new beginning together', 'conexao-br-irlanda' ),
		'ch5_title'         => __( 'One new beginning together', 'conexao-br-irlanda' ),
		'ch5_text'          => __( 'Whether celebrating beneath the Brazilian summer sky or welcoming the future in the Irish winter, every new year carries the possibility of a new beginning. And wherever life takes us, we build stronger connections when we move forward together.', 'conexao-br-irlanda' ),
		'ch5_cta'           => __( 'Explore the community portal', 'conexao-br-irlanda' ),
		'ch5_cta_alt'       => __( 'See what is on in the community', 'conexao-br-irlanda' ),
		'label_guide'       => __( 'Guide', 'conexao-br-irlanda' ),
		'label_job'         => __( 'Job', 'conexao-br-irlanda' ),
		'label_course'      => __( 'Course', 'conexao-br-irlanda' ),
		'label_event'       => __( 'Event', 'conexao-br-irlanda' ),
		'mod_jobs_title'    => __( 'Work to begin the year', 'conexao-br-irlanda' ),
		'mod_jobs_intro'    => __( 'Published opportunities in the portal — a first step, or a next one.', 'conexao-br-irlanda' ),
		'mod_courses_title' => __( 'Learning for the year ahead', 'conexao-br-irlanda' ),
		'mod_courses_intro' => __( 'Course providers already listed in the portal directory.', 'conexao-br-irlanda' ),
		'mod_guides_title'  => __( 'Practical guides for a new start', 'conexao-br-irlanda' ),
		'mod_guides_intro'  => __( 'Documents, recognition and everyday essentials for life in Ireland.', 'conexao-br-irlanda' ),
		'mod_events_title'  => __( 'Community gatherings ahead', 'conexao-br-irlanda' ),
		'mod_events_intro'  => __( 'Upcoming events already published in the portal calendar.', 'conexao-br-irlanda' ),
		'path_jobs'         => __( 'See all jobs', 'conexao-br-irlanda' ),
		'path_courses'      => __( 'See all courses', 'conexao-br-irlanda' ),
		'path_guides'       => __( 'See all guides', 'conexao-br-irlanda' ),
		'path_events'       => __( 'See the events calendar', 'conexao-br-irlanda' ),
	);
} else {
	$ce_copy = array(
		'ch1_kicker'        => __( 'Capítulo 1 · Uma noite, duas cidades', 'conexao-br-irlanda' ),
		'ch1_title'         => __( 'Uma noite, duas cidades', 'conexao-br-irlanda' ),
		'ch1_text'          => __( 'Quando o ano vira, ele vira duas vezes para nós: uma sob o céu de verão brasileiro e outra na noite de inverno irlandesa. A mesma meia-noite, duas celebrações — e uma comunidade que pertence às duas.', 'conexao-br-irlanda' ),
		'ch1_caption'       => __( 'Um céu, duas cidades: o Rio de Janeiro e Dublin recebem o Ano Novo juntos.', 'conexao-br-irlanda' ),
		'ch1_alt'           => __( 'Celebração de Ano Novo: fogos de artifício sobre um céu noturno compartilhado acima do Rio de Janeiro e de Dublin, com taças de champanhe e fitas festivas ao primeiro plano.', 'conexao-br-irlanda' ),
		'ch2_kicker'        => __( 'Capítulo 2 · O momento de recomeçar', 'conexao-br-irlanda' ),
		'ch2_title'         => __( 'O momento de recomeçar', 'conexao-br-irlanda' ),
		'ch2_intro'         => __( 'Um ano novo não é uma página em branco. É uma página que viramos, carregando tudo o que o ano anterior nos ensinou.', 'conexao-br-irlanda' ),
		'ch2_steps'         => array(
			array(
				'title' => __( 'Olhar para trás', 'conexao-br-irlanda' ),
				'text'  => __( 'Nomear o que o ano guardou — as mudanças, as chegadas, as pessoas que ficaram.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Celebrar o que sustentou', 'conexao-br-irlanda' ),
				'text'  => __( 'Marcar as conquistas, grandes e pequenas, que nos trouxeram até aqui.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Aprender com o difícil', 'conexao-br-irlanda' ),
				'text'  => __( 'Deixar as dificuldades ensinarem, sem deixar que elas definam o próximo capítulo.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Abrir espaço', 'conexao-br-irlanda' ),
				'text'  => __( 'Fazer espaço — na agenda, em casa, nos planos — para o que vem a seguir.', 'conexao-br-irlanda' ),
			),
			array(
				'title' => __( 'Recomeçar', 'conexao-br-irlanda' ),
				'text'  => __( 'Começar outro capítulo, juntos, com as pessoas que fazem dele o nosso.', 'conexao-br-irlanda' ),
			),
		),
		'ch3_kicker'        => __( 'Capítulo 3 · Duas formas de celebrar', 'conexao-br-irlanda' ),
		'ch3_title'         => __( 'Duas formas de celebrar', 'conexao-br-irlanda' ),
		'ch3_intro'         => __( 'A mesma virada de ano, marcada no calor do verão e no escuro do inverno. Nenhuma das duas é a “certa” — são simplesmente as nossas.', 'conexao-br-irlanda' ),
		'ch3_brazil'        => array(
			'tab'     => __( 'Brasil', 'conexao-br-irlanda' ),
			'season'  => __( 'verão', 'conexao-br-irlanda' ),
			'title'   => __( 'Roupa branca, noite quente, portas abertas', 'conexao-br-irlanda' ),
			'body'    => __( 'No Brasil, o ano vira no verão. Muita gente usa branco no Réveillon — um costume associado à paz e à renovação — e se reúne com família e amigos ao ar livre, onde a noite continua quente e a celebração pode se espalhar pela rua.', 'conexao-br-irlanda' ),
			'details' => array(
				__( 'Família e amigos juntos, muitas vezes ao ar livre no calor do verão.', 'conexao-br-irlanda' ),
				__( 'A roupa branca é comum para alguns e uma escolha pessoal para outros.', 'conexao-br-irlanda' ),
				__( 'Fogos sobre a água nas cidades litorâneas, encontros em casa em outros lugares.', 'conexao-br-irlanda' ),
			),
			'note'    => __( 'O Brasil é continental: celebrações litorâneas, do interior, religiosas e seculares diferem muito, e cada casa guarda o seu jeito.', 'conexao-br-irlanda' ),
		),
		'ch3_ireland'       => array(
			'tab'     => __( 'Irlanda', 'conexao-br-irlanda' ),
			'season'  => __( 'inverno', 'conexao-br-irlanda' ),
			'title'   => __( 'Escuro cedo, salas aquecidas, companhia perto', 'conexao-br-irlanda' ),
			'body'    => __( 'Na Irlanda, o ano vira no inverno. O escuro chega cedo, e a celebração se reúne em ambientes fechados — família e amigos em casa, encontros da comunidade e eventos locais que recebem o ano novo juntos.', 'conexao-br-irlanda' ),
			'details' => array(
				__( 'Atmosfera de inverno: uma noite cedo que reúne todo mundo dentro de casa.', 'conexao-br-irlanda' ),
				__( 'Família, amigos e encontros da comunidade, em casa e em espaços locais.', 'conexao-br-irlanda' ),
				__( 'Uma recepção mais tranquila e acolhedora — e um ano novo que começa no escuro.', 'conexao-br-irlanda' ),
			),
			'note'    => __( 'Também não é regra: os costumes variam por família, cidade e pessoa, e muita gente marca a virada do ano do seu próprio jeito.', 'conexao-br-irlanda' ),
		),
		'ch4_kicker'        => __( 'Capítulo 4 · Construindo o futuro entre dois países', 'conexao-br-irlanda' ),
		'ch4_title'         => __( 'Construindo o futuro entre dois países', 'conexao-br-irlanda' ),
		'ch4_intro'         => __( 'Um novo começo também é prático: um emprego, um curso, um documento resolvido, uma comunidade para pertencer. Estas são portas já abertas no portal — comece pela que o seu próximo capítulo precisa.', 'conexao-br-irlanda' ),
		'ch5_kicker'        => __( 'Capítulo 5 · Um novo começo, juntos', 'conexao-br-irlanda' ),
		'ch5_title'         => __( 'Um novo começo, juntos', 'conexao-br-irlanda' ),
		'ch5_text'          => __( 'Seja celebrando sob o céu de verão brasileiro ou recebendo o futuro no inverno irlandês, cada ano novo carrega a possibilidade de um novo começo. E, onde quer que a vida nos leve, construímos conexões mais fortes quando avançamos juntos.', 'conexao-br-irlanda' ),
		'ch5_cta'           => __( 'Explorar o portal da comunidade', 'conexao-br-irlanda' ),
		'ch5_cta_alt'       => __( 'Ver o que acontece na comunidade', 'conexao-br-irlanda' ),
		'label_guide'       => __( 'Guia', 'conexao-br-irlanda' ),
		'label_job'         => __( 'Emprego', 'conexao-br-irlanda' ),
		'label_course'      => __( 'Curso', 'conexao-br-irlanda' ),
		'label_event'       => __( 'Evento', 'conexao-br-irlanda' ),
		'mod_jobs_title'    => __( 'Trabalho para começar o ano', 'conexao-br-irlanda' ),
		'mod_jobs_intro'    => __( 'Oportunidades já publicadas no portal — um primeiro passo, ou um próximo.', 'conexao-br-irlanda' ),
		'mod_courses_title' => __( 'Aprender para o ano que vem', 'conexao-br-irlanda' ),
		'mod_courses_intro' => __( 'Provedores de cursos já listados no diretório do portal.', 'conexao-br-irlanda' ),
		'mod_guides_title'  => __( 'Guias práticos para um novo começo', 'conexao-br-irlanda' ),
		'mod_guides_intro'  => __( 'Documentos, reconhecimento e o essencial do dia a dia na Irlanda.', 'conexao-br-irlanda' ),
		'mod_events_title'  => __( 'Encontros da comunidade pela frente', 'conexao-br-irlanda' ),
		'mod_events_intro'  => __( 'Eventos já publicados na agenda do portal.', 'conexao-br-irlanda' ),
		'path_jobs'         => __( 'Ver todos os empregos', 'conexao-br-irlanda' ),
		'path_courses'      => __( 'Ver todos os cursos', 'conexao-br-irlanda' ),
		'path_guides'       => __( 'Ver todos os guias', 'conexao-br-irlanda' ),
		'path_events'       => __( 'Ver a agenda de eventos', 'conexao-br-irlanda' ),
	);
}
?>
<section class="ce-new-year-chapter ce-new-year-chapter--one-night" aria-labelledby="ce-new-year-ch1-title">
	<div class="ce-new-year-chapter__head">
		<p class="ce-new-year-chapter__kicker"><?php echo esc_html( $ce_copy['ch1_kicker'] ); ?></p>
		<h2 class="ce-new-year-chapter__title" id="ce-new-year-ch1-title"><?php echo esc_html( $ce_copy['ch1_title'] ); ?></h2>
		<p class="ce-new-year-chapter__lede"><?php echo esc_html( $ce_copy['ch1_text'] ); ?></p>
	</div>
	<figure class="ce-new-year-chapter__art">
		<img
			src="<?php echo esc_url( $ce_art_uri . 'new_year-postcard-1120.webp' ); ?>"
			srcset="<?php echo esc_url( $ce_art_uri . 'new_year-postcard-760.webp' ); ?> 760w, <?php echo esc_url( $ce_art_uri . 'new_year-postcard-1120.webp' ); ?> 1120w"
			sizes="(max-width: 820px) calc(100vw - 32px), 700px"
			width="1120"
			height="630"
			alt="<?php echo esc_attr( $ce_copy['ch1_alt'] ); ?>"
			loading="lazy"
			decoding="async"
			draggable="false"
		>
		<figcaption class="ce-new-year-chapter__caption"><?php echo esc_html( $ce_copy['ch1_caption'] ); ?></figcaption>
	</figure>
</section>

<section class="ce-new-year-chapter ce-new-year-chapter--begin-again" aria-labelledby="ce-new-year-ch2-title">
	<div class="ce-new-year-chapter__head">
		<p class="ce-new-year-chapter__kicker"><?php echo esc_html( $ce_copy['ch2_kicker'] ); ?></p>
		<h2 class="ce-new-year-chapter__title" id="ce-new-year-ch2-title"><?php echo esc_html( $ce_copy['ch2_title'] ); ?></h2>
		<p class="ce-new-year-chapter__lede"><?php echo esc_html( $ce_copy['ch2_intro'] ); ?></p>
	</div>
	<ol class="ce-new-year-timeline">
		<?php foreach ( $ce_copy['ch2_steps'] as $ce_step_index => $ce_step ) : ?>
			<li class="ce-new-year-timeline__item">
				<span class="ce-new-year-timeline__spark" aria-hidden="true">
					<?php
					get_template_part(
						'template-parts/commemorative/new_year/spark',
						null,
						array(
							'id'    => 'timeline-' . ( $ce_step_index + 1 ),
							'class' => 'ce-new-year-timeline__spark-svg',
						)
					);
					?>
				</span>
				<h3 class="ce-new-year-timeline__title"><?php echo esc_html( $ce_step['title'] ); ?></h3>
				<p class="ce-new-year-timeline__text"><?php echo esc_html( $ce_step['text'] ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>
</section>

<section class="ce-new-year-chapter ce-new-year-chapter--two-ways" aria-labelledby="ce-new-year-ch3-title">
	<div class="ce-new-year-chapter__head">
		<p class="ce-new-year-chapter__kicker"><?php echo esc_html( $ce_copy['ch3_kicker'] ); ?></p>
		<h2 class="ce-new-year-chapter__title" id="ce-new-year-ch3-title"><?php echo esc_html( $ce_copy['ch3_title'] ); ?></h2>
		<p class="ce-new-year-chapter__lede"><?php echo esc_html( $ce_copy['ch3_intro'] ); ?></p>
	</div>
	<div class="ce-new-year-two-ways">
		<?php foreach ( array( 'ch3_brazil', 'ch3_ireland' ) as $ce_side_key ) : ?>
			<?php $ce_side = $ce_copy[ $ce_side_key ]; ?>
			<article class="ce-new-year-two-ways__panel ce-new-year-two-ways__panel--<?php echo esc_attr( 'ch3_brazil' === $ce_side_key ? 'brasil' : 'irlanda' ); ?>">
				<p class="ce-new-year-two-ways__season"><?php echo esc_html( $ce_side['season'] ); ?></p>
				<h3 class="ce-new-year-two-ways__title"><?php echo esc_html( $ce_side['tab'] ); ?> — <?php echo esc_html( $ce_side['title'] ); ?></h3>
				<p class="ce-new-year-two-ways__text"><?php echo esc_html( $ce_side['body'] ); ?></p>
				<ul class="ce-new-year-two-ways__details">
					<?php foreach ( $ce_side['details'] as $ce_detail ) : ?>
						<li><?php echo esc_html( $ce_detail ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p class="ce-new-year-two-ways__note"><?php echo esc_html( $ce_side['note'] ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<section class="ce-new-year-chapter ce-new-year-chapter--future" aria-labelledby="ce-new-year-ch4-title">
	<div class="ce-new-year-chapter__head">
		<p class="ce-new-year-chapter__kicker"><?php echo esc_html( $ce_copy['ch4_kicker'] ); ?></p>
		<h2 class="ce-new-year-chapter__title" id="ce-new-year-ch4-title"><?php echo esc_html( $ce_copy['ch4_title'] ); ?></h2>
		<p class="ce-new-year-chapter__lede"><?php echo esc_html( $ce_copy['ch4_intro'] ); ?></p>
	</div>
	<?php
	/*
	 * Chapter 4 modules: real published records only, resolved by slug through
	 * the shared helpers (Polylang-aware, B2 fallback). A module with no real
	 * items renders nothing — the shared module component owns that rule — so
	 * this chapter can never show a placeholder or a fake opportunity.
	 */
	$ce_modules = array();

	$ce_modules[] = conexao_commemorative_module_from_records(
		array(
			'id'      => 'empregos',
			'title'   => $ce_copy['mod_jobs_title'],
			'intro'   => $ce_copy['mod_jobs_intro'],
			'records' => array(
				array(
					'type'  => 'job',
					'slug'  => 'ajudante-de-cozinha-dublin',
					'label' => $ce_copy['label_job'],
				),
				array(
					'type'  => 'job',
					'slug'  => 'oportunidades',
					'label' => $ce_copy['label_job'],
				),
			),
		)
	);

	$ce_modules[] = conexao_commemorative_module_from_records(
		array(
			'id'      => 'cursos',
			'title'   => $ce_copy['mod_courses_title'],
			'intro'   => $ce_copy['mod_courses_intro'],
			'records' => array(
				array(
					'type'  => 'course_provider',
					'slug'  => 'microcreds',
					'label' => $ce_copy['label_course'],
				),
				array(
					'type'  => 'course_provider',
					'slug'  => 'apprenticeship-ie',
					'label' => $ce_copy['label_course'],
				),
				array(
					'type'  => 'course_provider',
					'slug'  => 'courses-ie',
					'label' => $ce_copy['label_course'],
				),
			),
		)
	);

	$ce_modules[] = conexao_commemorative_module_from_records(
		array(
			'id'      => 'guias',
			'title'   => $ce_copy['mod_guides_title'],
			'intro'   => $ce_copy['mod_guides_intro'],
			'records' => array(
				array(
					'type'  => 'guide',
					'slug'  => 'como-tirar-o-pps-number',
					'label' => $ce_copy['label_guide'],
				),
				array(
					'type'  => 'guide',
					'slug'  => 'reconhecer-diploma-brasileiro-na-irlanda-naric-qqi',
					'label' => $ce_copy['label_guide'],
				),
				array(
					'type'  => 'guide',
					'slug'  => 'servicos-emergencia',
					'label' => $ce_copy['label_guide'],
				),
			),
		)
	);

	$ce_modules[] = conexao_commemorative_module_upcoming_events(
		array(
			'id'       => 'agenda',
			'title'    => $ce_copy['mod_events_title'],
			'intro'    => $ce_copy['mod_events_intro'],
			'keywords' => array( 'new year', 'ano novo', 'réveillon', 'reveillon', 'celebration', 'celebração', 'community', 'comunidade' ),
			'label'    => $ce_copy['label_event'],
			'limit'    => 6,
		)
	);

	foreach ( $ce_modules as $ce_module ) {
		if ( empty( $ce_module['items'] ) ) {
			continue;
		}

		get_template_part( 'template-parts/commemorative/modules/module', null, array( 'module' => $ce_module ) );
	}
	?>
	<nav class="ce-new-year-pathways" aria-label="<?php echo esc_attr( $ce_copy['ch4_title'] ); ?>">
		<a class="ce-new-year-pathways__link" href="<?php echo esc_url( conexao_lang_url( '/empregos/' ) ); ?>"><?php echo esc_html( $ce_copy['path_jobs'] ); ?></a>
		<a class="ce-new-year-pathways__link" href="<?php echo esc_url( conexao_lang_url( '/cursos/' ) ); ?>"><?php echo esc_html( $ce_copy['path_courses'] ); ?></a>
		<a class="ce-new-year-pathways__link" href="<?php echo esc_url( conexao_lang_url( '/guias/' ) ); ?>"><?php echo esc_html( $ce_copy['path_guides'] ); ?></a>
		<a class="ce-new-year-pathways__link" href="<?php echo esc_url( conexao_lang_url( '/eventos/' ) ); ?>"><?php echo esc_html( $ce_copy['path_events'] ); ?></a>
	</nav>
</section>

<?php
get_template_part( 'template-parts/commemorative/new_year/shared-light', null, array( 'ce' => $ce ) );
?>
<section class="ce-new-year-chapter ce-new-year-chapter--closing" aria-labelledby="ce-new-year-ch5-title">
	<span class="ce-new-year-chapter__closing-spark" aria-hidden="true">
		<?php
		get_template_part(
			'template-parts/commemorative/new_year/spark',
			null,
			array(
				'id'    => 'closing',
				'class' => 'ce-new-year-chapter__closing-spark-svg',
			)
		);
		?>
	</span>
	<p class="ce-new-year-chapter__kicker"><?php echo esc_html( $ce_copy['ch5_kicker'] ); ?></p>
	<h2 class="ce-new-year-chapter__title" id="ce-new-year-ch5-title"><?php echo esc_html( $ce_copy['ch5_title'] ); ?></h2>
	<p class="ce-new-year-chapter__closing-text"><?php echo esc_html( $ce_copy['ch5_text'] ); ?></p>
	<p class="ce-new-year-chapter__actions">
		<a class="btn btn-primary ce-new-year-chapter__cta" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php echo esc_html( $ce_copy['ch5_cta'] ); ?>
		</a>
		<a class="ce-new-year-chapter__cta-secondary" href="<?php echo esc_url( conexao_lang_url( '/eventos/' ) ); ?>">
			<?php echo esc_html( $ce_copy['ch5_cta_alt'] ); ?>
		</a>
	</p>
</section>
