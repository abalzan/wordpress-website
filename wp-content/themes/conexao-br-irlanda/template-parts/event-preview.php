<?php
/**
 * Event Preview Template Part (homepage agenda row)
 *
 * Renders one upcoming event as a compact agenda ROW for the homepage's
 * "Próximos eventos" column: a date block on the left, the title and its
 * where/when details in the middle, and an arrow that mirrors the link.
 *
 * It is intentionally lighter than the /eventos/ archive card: no banner, no
 * long description, no price or registration copy. Photography is omitted on
 * purpose — the third homepage column is a scannable agenda, not a gallery —
 * but the media markup is kept so nothing that reads this part breaks.
 *
 * It reads the SAME underlying event data as every other event surface (no
 * separate copy) and reuses the existing link logic, so the row opens exactly
 * the same destination as the archive card.
 *
 * Relies on the WordPress loop; expected custom fields:
 *   - _event_date            (Y-m-d)
 *   - _event_time
 *   - _event_url             (destination URL; defaults to permalink)
 *   - _event_banner          (banner image URL; falls back to featured image)
 *   - _event_banner_attachment_id
 * Location shown here is derived from the conexao_town / conexao_county
 * taxonomies (never the full _event_address).
 *
 * The date is presented twice: as a decorative day/month block (aria-hidden)
 * and as a machine-readable <time datetime="Y-m-d"> carrying the localized
 * sentence, which is what assistive technology announces. The month label is
 * derived from the same `date_i18n()` localization the archive card uses, so
 * an English request never shows a Portuguese month.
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

// Determine the best image source: prefer WordPress attachment, then the
// featured image, then the external banner URL, then the placeholder.
$has_attachment = $banner_attach_id && wp_attachment_is_image( $banner_attach_id );
if ( ! $has_attachment ) {
	$has_attachment = has_post_thumbnail( $event_id );
}

// Compact "where": show the town/city via the conexao_town taxonomy, falling
// back to the county. The full street address (_event_address) is intentionally
// NOT shown on the homepage preview.
$preview_location = '';
$event_towns      = get_the_terms( $event_id, 'conexao_town' );
$event_counties   = get_the_terms( $event_id, 'conexao_county' );
if ( $event_towns && ! is_wp_error( $event_towns ) && ! empty( $event_towns ) ) {
	$preview_location = $event_towns[0]->name;
} elseif ( $event_counties && ! is_wp_error( $event_counties ) && ! empty( $event_counties ) ) {
	$preview_location = $event_counties[0]->name;
}

// Date block parts. Both come from the SAME locale-aware formatter that
// prints the sentence below, so the block and the <time> node can never
// disagree, and no second month table exists in this theme.
$preview_timestamp = $event_date ? strtotime( $event_date ) : 0;
$preview_day       = $preview_timestamp ? date_i18n( 'd', $preview_timestamp ) : '';
$preview_month     = $preview_timestamp ? strtoupper( rtrim( date_i18n( 'M', $preview_timestamp ), '.' ) ) : '';
$preview_sentence  = $preview_timestamp ? date_i18n( 'd M Y', $preview_timestamp ) : '';
$preview_recurrence = conexao_event_recurrence_label( $event_id );
?>

<article id="event-preview-<?php echo esc_attr( (string) $event_id ); ?>" <?php post_class( 'event-preview' ); ?>>

	<a class="event-preview-link" href="<?php echo esc_url( $event_url ); ?>"<?php echo $event_target; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by conexao_event_link_target_attrs(). */ ?>>

		<?php if ( $preview_day ) : ?>
			<span class="event-preview-date" aria-hidden="true">
				<span class="event-preview-date-day"><?php echo esc_html( $preview_day ); ?></span>
				<span class="event-preview-date-month"><?php echo esc_html( $preview_month ); ?></span>
			</span>
		<?php endif; ?>

		<span class="event-preview-body">
			<h3 class="event-preview-title"><?php the_title(); ?></h3>

			<?php if ( $event_date || $event_time ) : ?>
				<span class="event-preview-meta">
					<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
						<line x1="16" y1="2" x2="16" y2="6"></line>
						<line x1="8" y1="2" x2="8" y2="6"></line>
						<line x1="3" y1="10" x2="21" y2="10"></line>
					</svg>
					<?php if ( $preview_sentence ) : ?>
						<time datetime="<?php echo esc_attr( $event_date ); ?>"><?php echo esc_html( $preview_sentence ); ?></time>
					<?php endif; ?>
					<?php if ( $event_time ) : ?>
						<span class="event-preview-meta-sep" aria-hidden="true">&middot;</span>
						<span class="event-preview-time"><?php echo esc_html( $event_time ); ?></span>
					<?php endif; ?>
					<?php if ( $preview_recurrence ) : ?>
						<span class="event-preview-meta-sep" aria-hidden="true">&middot;</span>
						<span class="event-preview-recurrence"><?php echo esc_html( $preview_recurrence ); ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>

			<?php if ( $preview_location ) : ?>
				<span class="event-preview-location">
					<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
						<circle cx="12" cy="10" r="3"></circle>
					</svg>
					<?php echo esc_html( $preview_location ); ?>
				</span>
			<?php endif; ?>
		</span>

		<span class="event-preview-media" aria-hidden="true">
			<?php if ( $has_attachment ) : ?>
				<?php
				if ( $banner_attach_id && wp_attachment_is_image( $banner_attach_id ) ) {
					echo wp_get_attachment_image(
						$banner_attach_id,
						'conexao-event-preview',
						false,
						array(
							'class'   => 'event-preview-img',
							'loading' => 'lazy',
							'alt'     => '',
							'sizes'   => '96px',
						)
					);
				} else {
					the_post_thumbnail(
						'conexao-event-preview',
						array(
							'class'   => 'event-preview-img',
							'loading' => 'lazy',
							'alt'     => '',
							'sizes'   => '96px',
						)
					);
				}
				?>
			<?php elseif ( $event_banner ) : ?>
				<img class="event-preview-img" src="<?php echo esc_url( $event_banner ); ?>" alt="" loading="lazy">
			<?php else : ?>
				<img class="event-preview-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/events/event-placeholder.svg' ); ?>" alt="" loading="lazy">
			<?php endif; ?>
		</span>

		<span class="event-preview-arrow" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<line x1="5" y1="12" x2="19" y2="12"></line>
				<polyline points="12 5 19 12 12 19"></polyline>
			</svg>
		</span>

	</a>

</article>
