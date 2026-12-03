<?php
/**
 * Event Card Template Part
 *
 * Renders a single event card with a fully clickable banner, title,
 * date/time, location, category, short description and registration info.
 *
 * Relies on the WordPress loop; expected custom fields:
 *   - _event_date       (Y-m-d)
 *   - _event_time
 *   - _event_location
 *   - _event_url        (destination URL the banner links to; defaults to permalink)
 *   - _event_banner     (banner image URL; falls back to the featured image)
 *   - _event_registration (registration / booking information)
 *
 * @package Conexao_BR_Irlanda
 */

$event_id         = get_the_ID();
$event_url        = get_post_meta( $event_id, '_event_url', true );
$event_url        = $event_url ? $event_url : get_permalink();
$event_target     = conexao_event_link_target_attrs( $event_id );
$event_banner     = get_post_meta( $event_id, '_event_banner', true );
$banner_attach_id = get_post_meta( $event_id, '_event_banner_attachment_id', true );
// Recurring events show their NEXT occurrence, not the series start date.
$event_date       = conexao_event_display_date( $event_id );
$event_time       = get_post_meta( $event_id, '_event_time', true );
$event_location   = get_post_meta( $event_id, '_event_location', true );
$event_reg        = get_post_meta( $event_id, '_event_registration', true );
$event_counties   = get_the_terms( $event_id, 'conexao_county' );
$event_categories = get_the_terms( $event_id, 'conexao_category' );

// Determine the best image source: prefer WordPress attachment, then external URL, then placeholder.
$has_attachment = $banner_attach_id && wp_attachment_is_image( $banner_attach_id );
if ( ! $has_attachment ) {
	$has_attachment = has_post_thumbnail( $event_id );
}

$event_end_date = get_post_meta( $event_id, '_event_end_date', true );

/*
 * Localized date presentation for the Event archive.
 *
 * Site content and imported events are Portuguese, but the WP install itself
 * runs in English — so date_i18n( 'M' ) would print English month names. These
 * maps derive a consistent Portuguese abbreviation set from the REAL stored
 * dates (never hard-coded, never a replacement for the data), matching the
 * surrounding UI: JAN–DEZ and DOM–SÁB.
 */
$month_short_pt = array(
	1 => 'JAN', 2 => 'FEV', 3 => 'MAR', 4 => 'ABR', 5 => 'MAI', 6 => 'JUN',
	7 => 'JUL', 8 => 'AGO', 9 => 'SET', 10 => 'OUT', 11 => 'NOV', 12 => 'DEZ',
);
$month_short_en = array(
	1  => 'Jan',
	2  => 'Feb',
	3  => 'Mar',
	4  => 'Apr',
	5  => 'May',
	6  => 'Jun',
	7  => 'Jul',
	8  => 'Aug',
	9  => 'Sep',
	10 => 'Oct',
	11 => 'Nov',
	12 => 'Dec',
);

/*
 * Localized month abbreviation for the badge and the metadata line.
 *
 * The active UI locale (pt_BR / en_US via Polylang, read through the shared
 * conexao_current_locale()) decides the map, so the English archive shows
 * "Oct" instead of the Portuguese "OUT". The PT archive keeps the established
 * uppercase JAN–DEZ set unchanged.
 */
$event_card_locale = conexao_current_locale();
$month_short       = ( 0 === strpos( $event_card_locale, 'pt' ) ) ? $month_short_pt : $month_short_en;
$month_full_pt     = array(
	1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril', 5 => 'maio', 6 => 'junho',
	7 => 'julho', 8 => 'agosto', 9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
);
$weekday_short_pt  = array(
	0 => 'DOM', 1 => 'SEG', 2 => 'TER', 3 => 'QUA', 4 => 'QUI', 5 => 'SEX', 6 => 'SÁB',
);
$weekday_full_pt   = array(
	0 => 'domingo', 1 => 'segunda-feira', 2 => 'terça-feira', 3 => 'quarta-feira',
	4 => 'quinta-feira', 5 => 'sexta-feira', 6 => 'sábado',
);

$date_ts    = $event_date ? strtotime( $event_date ) : 0;
$end_ts     = $event_end_date ? strtotime( $event_end_date ) : 0;
$month_num  = $event_date ? (int) date( 'n', $date_ts ) : 0;

$day     = $month = $weekday = '--';
$date_iso = '';
$sr_label = '';
// Declared up front: the date block below only runs when the event HAS a date,
// but the badge markup further down reads this flag unconditionally.
$show_range = false;

/*
 * Recurrence presentation (Step 4): a concise label such as
 * "Toda quarta-feira" and an optional end-date range ("até 15 SET").
 * Computed here — before the date block — so the values enrich both the
 * screen-reader <time> sentence and the visual badge. All recurrence
 * logic lives in the runtime class; this is presentation only and never
 * surfaces raw weekday CSV, ISO numbers or internal meta keys.
 */
$recurrence_label    = conexao_event_recurrence_label( $event_id );
$recurrence_end_html = '';
if ( conexao_event_is_recurring( $event_id ) ) {
	$r_end = Conexao_Event_Recurrence::recurrence_end( (int) $event_id );
	if ( $r_end ) {
		$r_end_ts  = strtotime( $r_end );
		$r_end_day = (int) date( 'j', $r_end_ts );
		$r_end_mon = isset( $month_short[ (int) date( 'n', $r_end_ts ) ] )
			? $month_short[ (int) date( 'n', $r_end_ts ) ] : '';
		$recurrence_end_html = sprintf(
			/* translators: %1$d is the day of the month, %2$s the abbreviated month name, e.g. "até 26 OUT". */
			__( 'até %1$d %2$s', 'conexao-br-irlanda' ),
			$r_end_day,
			$r_end_mon
		);
	}
}

if ( $event_date ) {
	$start_day = (string) date( 'j', $date_ts );
	$day       = $start_day;
	$month     = isset( $month_short[ $month_num ] ) ? $month_short[ $month_num ] : '---';
	$weekday   = isset( $weekday_short_pt[ (int) date( 'w', $date_ts ) ] ) ? $weekday_short_pt[ (int) date( 'w', $date_ts ) ] : '---';
	$date_iso  = $event_date;

	// Full readable date sentence for assistive tech (the visual badge above
	// keeps the compact "12 SET SÁB" form; this <time> carries the rest).
	$month_full = isset( $month_full_pt[ $month_num ] ) ? $month_full_pt[ $month_num ] : '';
	$year_num   = date( 'Y', $date_ts );

	/*
	 * A WEEKLY SERIES IS NOT A MULTI-DAY RANGE.
	 *
	 * For a series, `_event_end_date` holds the end of the LAST OCCURRENCE,
	 * not the end of a continuous run: the collapsed ICS encoding puts the
	 * whole series in one DTSTART..DTEND pair. Rendering that pair as a date
	 * range is precisely the pre-fix interpretation this card must not
	 * reproduce — it would advertise the event on every day in between. The
	 * series already carries its own, correct end-of-series chip
	 * ("até 18 OUT") rendered above, so the single next-occurrence date is
	 * both sufficient and accurate here.
	 */
	// Metadata-line date text. The badge shows the start day+month; the line
	// carries the full range so a multi-day event's duration stays visible.
	$line_date  = $start_day . ' ' . $month;
	$show_range = ( $event_end_date && $end_ts > $date_ts && ! conexao_event_is_recurring( $event_id ) );
	if ( $show_range ) {
		$end_day = (int) date( 'j', $end_ts );
		// Multi-day event: surface the stored _event_end_date as a range.
		if ( date( 'Y-m', $end_ts ) === date( 'Y-m', $date_ts ) ) {
			$day       = $start_day . '-' . $end_day; // "12-15" on the same line.
			$line_date = $day . ' ' . $month;
			$sr_label  = sprintf( '%s a %s de %s de %s', $start_day, $end_day, $month_full, $year_num );
		} else {
			$end_month      = isset( $month_short[ (int) date( 'n', $end_ts ) ] ) ? $month_short[ (int) date( 'n', $end_ts ) ] : '';
			$end_month_full = isset( $month_full_pt[ (int) date( 'n', $end_ts ) ] ) ? $month_full_pt[ (int) date( 'n', $end_ts ) ] : '';
			$day            = $start_day; // badge shows the start day only
			$line_date      = sprintf( '%s %s – %d %s', $start_day, $month, $end_day, $end_month );
			$sr_label       = sprintf( 'de %s de %s a %s de %s de %s', $start_day, $month_full, $end_day, $end_month_full, date( 'Y', $end_ts ) );
		}
		$date_iso .= '/' . $event_end_date; // ISO 8601 range, machine-readable.
	} else {
		$sr_label = sprintf( '%s de %s de %s', $start_day, $month_full, $year_num );
	}
	$sr_label .= ', ' . $weekday_full_pt[ (int) date( 'w', $date_ts ) ];
	if ( $event_time ) {
		$sr_label .= ', às ' . $event_time;
	}
	if ( $recurrence_label ) {
		$sr_label .= ' — ' . $recurrence_label;
	}
}

// "Hoje"/"Amanhã" — the visual hint chip is GONE (audit T1.9): the date on
// the card already tells the visitor which day the event falls on, so a
// second "Hoje" label was redundant noise on the densest card of the site.
//
// The `is-today` state survives: it keeps the badge's accent border, so the
// emphasis is still there without a second typographic treatment.
//
// The shared recurrence evaluator decides whether the event occurs on the
// current local date — more robust than a raw string comparison against the
// cached "next occurrence" date, and keeps all recurrence logic in the
// runtime class (no logic duplicated in template). Routing one-time events
// through the same evaluator also means a multi-day event is recognised on
// every day it is running, not only on day 1.
// Today / tomorrow detection in the site's configured timezone
// (Europe/Dublin for this Irish site, including DST). Never rely on the
// visitor's browser timezone or the server's default timezone.
$dublin_now    = current_datetime(); // DateTimeImmutable in wp_timezone() (= Europe/Dublin).
$today_date    = $dublin_now->format( 'Y-m-d' );
$tomorrow_date = $dublin_now->modify( '+1 day' )->format( 'Y-m-d' );

$is_today    = false;
$is_tomorrow = false;

if ( $event_date && class_exists( 'Conexao_Event_Recurrence' ) ) {
	if ( Conexao_Event_Recurrence::occurs_on_date( (int) $event_id, $dublin_now ) ) {
		$is_today = true;
	}
	if ( ! $is_today ) {
		$tomorrow_dt = new DateTimeImmutable( $tomorrow_date, wp_timezone() );
		if ( Conexao_Event_Recurrence::occurs_on_date( (int) $event_id, $tomorrow_dt ) ) {
			$is_tomorrow = true;
		}
	}
} elseif ( $event_date ) {
	// Runtime inactive: preserve the legacy raw date comparison.
	$event_date_str = (string) $event_date;
	$event_end_date_str = (string) $event_end_date;

	$is_today = ( $event_date_str === $today_date )
		|| ( '' !== $event_end_date_str && $event_date_str <= $today_date && $today_date <= $event_end_date_str );

	if ( ! $is_today ) {
		$is_tomorrow = ( $event_date_str === $tomorrow_date )
			|| ( '' !== $event_end_date_str && $event_date_str <= $tomorrow_date && $tomorrow_date <= $event_end_date_str );
	}
}
?>

<?php
/*
 * T1.6 (audit D4) — heading-level contract for the event card.
 *
 * Measured, not assumed: the card title rendered as a bare <h3> on every
 * archive, but /eventos/ has an <h1> page title and NO <h2> above the grid,
 * so every card produced an `h1 -> h3` jump (WCAG 2.4.10 heading order). The
 * audit described this as "h1 -> h4 on 9 pages"; the measured reality is
 * `h1 -> h3` on the event and course archives (5 URLs including EN) plus one
 * `h1 -> h4` on the event single from the footer column title, which is fixed
 * in footer.php at its own landmark scope.
 *
 * The card title is a direct child of the archive grid that sits under the
 * page <h1>, so <h2> is the correct level there. A caller that renders the
 * card one level deeper passes 'heading_level' explicitly, and the default
 * stays <h3> so no existing nested context changes. Visual output is
 * unaffected: card titles are styled by the class-based shared card-title
 * rule, never by the element level.
 */
$conexao_card_heading_level = isset( $args['heading_level'] ) ? (int) $args['heading_level'] : 0;
if ( $conexao_card_heading_level < 2 || $conexao_card_heading_level > 6 ) {
	$conexao_card_heading_level = ( is_archive() || is_home() || is_search() ) ? 2 : 3;
}
$conexao_card_heading_tag = 'h' . $conexao_card_heading_level;
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( 'event-card' ); ?>>

	<a class="event-card-banner" href="<?php echo esc_url( $event_url ); ?>" aria-label="<?php echo esc_attr( sprintf( 'Banner para %s', get_the_title() ) ); ?>"<?php echo $event_target; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?>>
		<?php if ( $has_attachment ) : ?>
			<?php
			// Use WordPress image functions for responsive images and proper sizing.
			// This ensures the image is correctly scaled for the card dimensions.
			if ( $banner_attach_id && wp_attachment_is_image( $banner_attach_id ) ) {
				echo wp_get_attachment_image(
					$banner_attach_id,
					'conexao-event-banner',
					false,
					array(
						'class'   => 'event-card-banner-img',
						'loading' => 'lazy',
						'alt'     => esc_attr( get_the_title() ),
						// Real rendered banner widths (main.css): 1-column mobile
						// (~85vw) and a 3-column desktop grid cell (~320px inside
						// the site container). Capped at 320px so the DPR-2 need
						// stays ≤640 device px and the browser always picks the
						// 640×360 cropped conexao-event-banner derivative instead
						// of the uncropped (often portrait) original.
						'sizes'   => '(max-width: 768px) 85vw, 320px',
					)
				);
			} else {
				the_post_thumbnail( 'conexao-event-banner', array(
					'class'   => 'event-card-banner-img',
					'loading' => 'lazy',
					'alt'     => esc_attr( get_the_title() ),
					'sizes'   => '(max-width: 768px) 85vw, 320px',
				) );
			}
			?>
		<?php elseif ( $event_banner ) : ?>
			<img class="event-card-banner-img" src="<?php echo esc_url( $event_banner ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
		<?php else : ?>
			<img class="event-card-banner-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/events/event-placeholder.svg' ); ?>" alt="" loading="lazy">
		<?php endif; ?>

		<?php
		$date_label = '';
		if ( $is_today ) {
			/* translators: date badge label for events happening today. */
			$date_label = __( 'HOJE', 'conexao-br-irlanda' );
		} elseif ( $is_tomorrow ) {
			/* translators: date badge label for events happening tomorrow. */
			$date_label = __( 'AMANHÃ', 'conexao-br-irlanda' );
		}
		?>
		<div class="event-card-date-badge<?php echo $is_today ? ' is-today' : ''; ?><?php echo $is_tomorrow ? ' is-tomorrow' : ''; ?>" aria-hidden="true">
			<span class="event-card-date-day"><?php echo esc_html( $day ); ?></span>
			<?php if ( $date_label ) : ?>
				<span class="event-card-date-label"><?php echo esc_html( $date_label ); ?></span>
			<?php endif; ?>
			<span class="event-card-date-month"><?php echo esc_html( $month ); ?></span>
		</div>
	</a>

	<div class="event-card-body">
		<?php if ( $event_date && $sr_label ) : ?>
			<time class="event-card-date-iso screen-reader-text" datetime="<?php echo esc_attr( $date_iso ); ?>"><?php echo esc_html( $sr_label ); ?></time>
		<?php endif; ?>

		<?php if ( $event_categories && ! is_wp_error( $event_categories ) ) : ?>
			<span class="event-card-category">
				<svg viewBox="0 0 24 24" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
					<line x1="7" y1="7" x2="7.01" y2="7"></line>
				</svg>
				<?php echo esc_html( $event_categories[0]->name ); ?>
			</span>
		<?php endif; ?>

		<<?php echo esc_html( $conexao_card_heading_tag ); ?> class="event-card-title"><a href="<?php echo esc_url( $event_url ); ?>"<?php echo $event_target; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?>><?php the_title(); ?></a></<?php echo esc_html( $conexao_card_heading_tag ); ?>>

		<div class="event-card-details">
			<?php if ( $event_date ) : ?>
				<span class="event-card-detail event-card-detail--datetime">
					<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="12" cy="12" r="10"></circle>
						<polyline points="12 6 12 12 16 14"></polyline>
					</svg>
					<span class="event-card-date-text"><?php echo esc_html( $line_date ); ?></span>
					<?php if ( $event_time ) : ?>
						<span class="event-card-time"><?php echo esc_html( $event_time ); ?></span>
					<?php endif; ?>
					<?php if ( $recurrence_label ) : ?>
						<span class="event-card-recurrence"><?php echo esc_html( $recurrence_label ); ?></span>
					<?php endif; ?>
					<?php if ( $recurrence_end_html ) : ?>
						<span class="event-card-recurrence-end"><?php echo esc_html( $recurrence_end_html ); ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>

			<?php
			/*
			 * T1.8 (audit D7) — ONE location row.
			 *
			 * The card used to print `_event_location` and then the
			 * `conexao_county` term as two separate rows with two nearly
			 * identical map-pin icons, so a card whose town sits in that county
			 * read "Laois / Laois". This merges them into a single row: the town
			 * (when it is not the county itself) followed by the county. Both
			 * values are still shown — only the duplicated row and the second icon
			 * are gone. No data is dropped and nothing is deleted.
			 */
			$event_location_parts = array();
			if ( $event_location ) {
				$event_location_parts[] = $event_location;
			}
			if ( $event_counties && ! is_wp_error( $event_counties ) ) {
				$event_county_name = $event_counties[0]->name;
				// Only add the county when the location text is not already it.
				if ( ! $event_location || mb_strtolower( $event_location ) !== mb_strtolower( $event_county_name ) ) {
					$event_location_parts[] = $event_county_name;
				}
			}
			if ( ! empty( $event_location_parts ) ) :
				?>
				<span class="event-card-detail event-card-detail--location">
					<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
						<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
						<circle cx="12" cy="10" r="3"></circle>
					</svg>
					<?php echo esc_html( implode( ' · ', $event_location_parts ) ); ?>
				</span>
			<?php endif; ?>
		</div>

		<p class="event-card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18, '...' ) ); ?></p>

		<?php if ( $event_price = get_post_meta( $event_id, '_event_price', true ) ) : ?>
			<p class="event-card-price">
				<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
					<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
					<circle cx="12" cy="10" r="3"></circle>
				</svg>
				<?php echo esc_html( $event_price ); ?>
			</p>
		<?php endif; ?>

		<?php if ( $event_reg ) : ?>
			<p class="event-card-registration"><?php echo esc_html( $event_reg ); ?></p>
		<?php endif; ?>

		<a href="<?php echo esc_url( $event_url ); ?>" class="event-card-cta"<?php echo $event_target; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?>>
			<?php echo esc_html( get_post_meta( $event_id, '_event_cta', true ) ? get_post_meta( $event_id, '_event_cta', true ) : __( 'Saiba mais', 'conexao-br-irlanda' ) ); ?>
			<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<line x1="5" y1="12" x2="19" y2="12"></line>
				<polyline points="12 5 19 12 12 19"></polyline>
			</svg>
		</a>
	</div>
</article>