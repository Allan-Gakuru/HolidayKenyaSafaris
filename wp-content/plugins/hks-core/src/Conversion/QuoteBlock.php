<?php
/**
 * Server-rendered quote CTA and accessible dialog.
 *
 * @package HolidayKenyaSafaris\Core
 */

namespace HolidayKenyaSafaris\Core\Conversion;

use HolidayKenyaSafaris\Core\Campaigns\ChristmasCoast;
use HolidayKenyaSafaris\Core\Campaigns\AmboseliCampaign;
use HolidayKenyaSafaris\Core\Content\PostTypes\Campaign;
use HolidayKenyaSafaris\Core\Content\PostTypes\Tour;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves the selected trip and renders a two-step inquiry journey.
 */
final class QuoteBlock {

	/**
	 * Official Holiday Kenya Safaris WhatsApp destination.
	 */
	private const WHATSAPP_NUMBER = '254712965131';

	/**
	 * Render a context-aware quote CTA.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$mode             = sanitize_key( $attributes['mode'] ?? 'quote' );
		$is_group_context = 'group_travel' === $mode;
		$context          = $is_group_context ? self::group_context() : self::context();

		if ( ! $context ) {
			return '';
		}

		wp_enqueue_style( 'hks-inquiry' );
		wp_enqueue_script( 'hks-inquiry' );

		$instance_id = wp_unique_id( 'hks-inquiry-' );
		$christmas   = ChristmasCoast::matches( $context['campaign_id'] );
		$amboseli     = isset( $context['fixed_trip_dates'] );
		$inline      = $is_group_context || $amboseli;
		$location    = sanitize_key( $attributes['location'] ?? 'content' );
		$label       = sanitize_text_field( $attributes['label'] ?? '' );

		if ( '' !== $label ) {
			$context['cta_label'] = $label;
		}

		ob_start();
		?>
		<div
			class="hks-inquiry<?php echo $inline ? ' hks-inquiry--inline' : ''; ?>"
			data-hks-inquiry
			<?php if ( $inline ) : ?>data-hks-inquiry-inline<?php endif; ?>
			<?php if ( $is_group_context ) : ?>data-hks-group-travel<?php endif; ?>
			<?php if ( $amboseli ) : ?>data-hks-amboseli-dates="<?php echo esc_attr( $context['fixed_trip_dates'] ); ?>"<?php endif; ?>
			data-capture-endpoint="<?php echo esc_url( rest_url( InquiryRepository::REST_NAMESPACE . '/inquiries' ) ); ?>"
			data-launch-endpoint="<?php echo esc_url( rest_url( InquiryRepository::REST_NAMESPACE . '/inquiries/' ) ); ?>"
			data-whatsapp-number="<?php echo esc_attr( self::WHATSAPP_NUMBER ); ?>"
			data-tour-id="<?php echo esc_attr( $context['tour_id'] ); ?>"
			data-tour-slug="<?php echo esc_attr( $context['tour_slug'] ); ?>"
			data-article-id="<?php echo esc_attr( $context['article_id'] ?? 0 ); ?>"
			data-article-format="<?php echo esc_attr( $context['article_format'] ?? '' ); ?>"
			data-campaign-id="<?php echo esc_attr( $context['campaign_id'] ); ?>"
			data-campaign-label="<?php echo esc_attr( $context['campaign_label'] ); ?>"
			data-page-type="<?php echo esc_attr( $context['page_type'] ); ?>"
			<?php if ( $christmas ) : ?>data-hks-christmas-coast="true"<?php endif; ?>
			data-cta-location="<?php echo esc_attr( $location ); ?>"
		>
			<?php if ( ! $inline ) : ?>
				<button class="hks-inquiry__trigger" type="button" data-hks-inquiry-open>
					<?php echo esc_html( $context['cta_label'] ); ?>
				</button>

				<dialog class="hks-inquiry__dialog" data-hks-inquiry-dialog aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-title">
			<?php endif; ?>
				<div class="hks-inquiry__panel">
					<?php if ( ! $inline ) : ?>
						<button class="hks-inquiry__close" type="button" data-hks-inquiry-close aria-label="<?php esc_attr_e( 'Close quote form', 'hks-core' ); ?>">
							<span aria-hidden="true">&times;</span>
						</button>
					<?php endif; ?>

					<div data-hks-form-step>
						<?php if ( $amboseli ) : ?>
							<h2 id="<?php echo esc_attr( $instance_id ); ?>-title"><?php echo esc_html( $context['form_title'] ); ?></h2>
							<p class="hks-inquiry__intro hks-amboseli-form-dates"><?php if ( $context['fixed_trip_dates'] ) : ?><?php echo esc_html( $context['fixed_trip_dates'] ); ?> · <?php endif; ?><?php esc_html_e( 'Nairobi return', 'hks-core' ); ?></p>
						<?php elseif ( $is_group_context ) : ?>
							<p class="hks-inquiry__eyebrow"><?php esc_html_e( 'Your group trip', 'hks-core' ); ?></p>
							<h2 id="<?php echo esc_attr( $instance_id ); ?>-title"><?php esc_html_e( 'Build one useful request', 'hks-core' ); ?></h2>
							<p class="hks-inquiry__intro"><?php esc_html_e( 'Choose your destination and tour, then add the dates and number of people travelling.', 'hks-core' ); ?></p>
						<?php else : ?>
						<p class="hks-inquiry__eyebrow"><?php esc_html_e( 'Step 1 of 2 · Your trip', 'hks-core' ); ?></p>
						<h2 id="<?php echo esc_attr( $instance_id ); ?>-title"><?php esc_html_e( 'Tell us about your trip', 'hks-core' ); ?></h2>
						<p class="hks-inquiry__intro"><?php esc_html_e( 'Add the essentials below. You can check the full request before opening WhatsApp to send it.', 'hks-core' ); ?></p>
						<?php endif; ?>

						<form class="hks-inquiry__form" data-hks-inquiry-form <?php if ( $amboseli ) : ?>method="post"<?php endif; ?> novalidate>
							<input type="hidden" name="tour_id" value="<?php echo esc_attr( $context['tour_id'] ); ?>">
							<input type="hidden" name="campaign_id" value="<?php echo esc_attr( $context['campaign_id'] ); ?>">
							<input type="hidden" name="form_token" value="<?php echo esc_attr( $is_group_context ? '' : FormToken::issue( $context['tour_id'], $context['campaign_id'] ) ); ?>">
							<input type="hidden" name="request_key" value="">
							<input type="hidden" name="started_at" value="">

							<div class="hks-inquiry__honeypot" aria-hidden="true">
								<label for="<?php echo esc_attr( $instance_id ); ?>-website">Website</label>
								<input id="<?php echo esc_attr( $instance_id ); ?>-website" type="text" name="website" tabindex="-1" autocomplete="off">
							</div>

							<?php if ( $is_group_context ) : ?>
								<?php self::group_fields( $instance_id, $context['destinations'], $context['tours'] ); ?>
							<?php endif; ?>

							<div class="hks-inquiry__package" aria-label="<?php esc_attr_e( 'Selected package', 'hks-core' ); ?>" <?php if ( $amboseli ) : ?>hidden<?php endif; ?>>
								<span><?php echo esc_html( $is_group_context ? __( 'Selected tour', 'hks-core' ) : __( 'Your trip', 'hks-core' ) ); ?></span>
								<strong data-hks-package-label><?php echo esc_html( $context['package_label'] ); ?></strong>
							</div>

							<div class="hks-inquiry__grid">
								<?php self::text_input( $instance_id, 'name', __( 'Your name', 'hks-core' ), 'text', 'name', true ); ?>
								<?php self::text_input( $instance_id, 'phone', __( 'Phone number', 'hks-core' ), 'tel', 'tel', true, __( 'e.g. 0722 000 000', 'hks-core' ) ); ?>
								<?php self::text_input( $instance_id, 'email', __( 'Email address', 'hks-core' ), 'email', 'email', true, __( 'e.g. you@example.com', 'hks-core' ), '', '', '254' ); ?>
								<?php if ( ! $christmas && ! $amboseli ) : ?>
								<div class="hks-inquiry__field hks-inquiry__date" data-hks-date>
									<label for="<?php echo esc_attr( $instance_id ); ?>-preferred_date"><?php esc_html_e( 'Preferred travel date (required)', 'hks-core' ); ?></label>
									<div class="hks-inquiry__date-control">
										<input id="<?php echo esc_attr( $instance_id ); ?>-preferred_date" name="preferred_date" type="text" required maxlength="10" autocomplete="off" placeholder="DD-MM-YYYY" aria-describedby="<?php echo esc_attr( $instance_id ); ?>-date-hint">
										<button type="button" data-hks-date-toggle aria-label="Open calendar" aria-expanded="false" aria-controls="<?php echo esc_attr( $instance_id ); ?>-calendar"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 11h18"/></svg></button>
									</div>
									<small id="<?php echo esc_attr( $instance_id ); ?>-date-hint"><?php esc_html_e( 'Choose a day from the calendar or enter DD-MM-YYYY.', 'hks-core' ); ?></small>
									<div id="<?php echo esc_attr( $instance_id ); ?>-calendar" class="hks-inquiry__calendar" data-hks-calendar role="group" aria-label="Choose your travel date" hidden></div>
								</div>
								<?php endif; ?>
								<?php if ( $christmas ) : ?>
									<?php self::text_input( $instance_id, 'adults', __( 'Number of adults', 'hks-core' ), 'number', 'off', true, '', '1', '99' ); ?>
									<?php self::text_input( $instance_id, 'children', __( 'Number of children (under 13)', 'hks-core' ), 'number', 'off', true, __( '0 if none', 'hks-core' ), '0', '99' ); ?>
								<?php elseif ( $amboseli ) : ?>
									<?php self::text_input( $instance_id, 'travelers', __( 'Total travellers (adults and children)', 'hks-core' ), 'number', 'off', true, '', '1', '99' ); ?>
									<?php self::text_input( $instance_id, 'children', __( 'Number of children (optional)', 'hks-core' ), 'number', 'off', false, '', '0', '99' ); ?>
								<?php else : ?>
									<?php self::text_input( $instance_id, 'travelers', __( 'Number of travelers', 'hks-core' ), 'number', 'off', true, '', '1', $is_group_context ? '999' : '99' ); ?>
								<?php endif; ?>
							</div>

							<?php if ( $amboseli ) : ?>
								<fieldset class="hks-amboseli-child-ages" data-hks-child-ages hidden disabled>
									<legend><?php esc_html_e( 'Ages of the children', 'hks-core' ); ?></legend>
									<p id="<?php echo esc_attr( $instance_id ); ?>-age-hint"><?php
										echo esc_html( $context['departure_label'] ? sprintf(
											/* translators: %s: campaign departure date. */
											__( 'Enter their ages on %s. Use 0 for a child under one.', 'hks-core' ),
											$context['departure_label']
										) : __( 'Enter their ages on the departure date. Use 0 for a child under one.', 'hks-core' ) );
										?></p>
									<div class="hks-inquiry__grid" data-hks-age-fields></div>
								</fieldset>
								<div class="hks-inquiry__grid">
									<?php self::select_input( $instance_id, 'accommodation_preference', __( 'Choose your accommodation', 'hks-core' ), AmboseliCampaign::accommodation_preferences(), true, __( 'Tell us which stay you prefer. We’ll confirm the property, room type and total before you pay.', 'hks-core' ) ); ?>
									<?php self::select_input( $instance_id, 'vehicle_preference', __( 'Which safari would you prefer?', 'hks-core' ), AmboseliCampaign::safari_types(), true, __( '(Joining is shared. Private is for your party.)', 'hks-core' ) ); ?>
								</div>
							<?php elseif ( $christmas ) : ?>
								<div class="hks-inquiry__field">
									<label for="<?php echo esc_attr( $instance_id ); ?>-family_activities"><?php esc_html_e( 'Family activities (optional)', 'hks-core' ); ?></label>
									<input id="<?php echo esc_attr( $instance_id ); ?>-family_activities" name="family_activities" type="text" autocomplete="off" maxlength="300" aria-describedby="<?php echo esc_attr( $instance_id ); ?>-family-activities-hint">
									<small id="<?php echo esc_attr( $instance_id ); ?>-family-activities-hint"><?php esc_html_e( 'What activities would you like planned for your family?', 'hks-core' ); ?></small>
								</div>
							<?php endif; ?>
							<?php self::optional_fields( $instance_id, $christmas ? array_diff( $context['optional_questions'], array( 'adults_children' ) ) : $context['optional_questions'] ); ?>

							<?php if ( ! $amboseli ) : ?>
								<p class="hks-inquiry__save-note"><?php esc_html_e( 'Backed by over 20 years of Ashford Tours and Travels’ experience, Holiday Kenya Safaris offers thoughtfully planned tours for Kenyans.', 'hks-core' ); ?></p>
							<?php endif; ?>
							<p class="hks-inquiry__status" data-hks-inquiry-status role="status" aria-live="polite"></p>
							<button class="hks-inquiry__submit" type="submit"><?php echo esc_html( $amboseli ? __( 'Review my booking request', 'hks-core' ) : ( $is_group_context ? __( 'Review group quote request', 'hks-core' ) : __( 'Review quote request', 'hks-core' ) ) ); ?></button>
						</form>
					</div>

					<div class="hks-inquiry__review" data-hks-review-step hidden>
						<?php if ( $amboseli ) : ?>
							<h2><?php esc_html_e( 'Review your booking request', 'hks-core' ); ?></h2>
							<p><?php esc_html_e( 'Check your message, then send your request by WhatsApp or email.', 'hks-core' ); ?></p>
						<?php else : ?>
							<p class="hks-inquiry__eyebrow"><?php esc_html_e( 'Step 2 of 2 · Review', 'hks-core' ); ?></p>
							<h2><?php esc_html_e( 'Check your quote request', 'hks-core' ); ?></h2>
							<p><?php esc_html_e( 'Review your message below, then send your inquiry on WhatsApp.', 'hks-core' ); ?></p>
						<?php endif; ?>
						<p class="hks-inquiry__reference"><span><?php esc_html_e( 'Request reference', 'hks-core' ); ?></span> <strong data-hks-reference></strong></p>
						<div class="hks-inquiry__preview">
							<div class="hks-inquiry__preview-toolbar">
								<button class="hks-inquiry__back" type="button" data-hks-inquiry-back><?php esc_html_e( 'Edit message', 'hks-core' ); ?></button>
							</div>
							<pre class="hks-inquiry__message" data-hks-message tabindex="0"></pre>
						</div>
						<a class="hks-inquiry__launch" data-hks-whatsapp-launch href="#" target="_blank" rel="noopener noreferrer"><svg width="24" height="24" fill="currentColor" focusable="false" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-1.76-.88-2.91-1.57-4.07-3.56-.31-.53.31-.49.88-1.63.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49 1.88.81 2.62.88 3.56.74.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35ZM12.05 21.8h-.01a9.9 9.9 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26C2.16 6.45 6.6 2 12.06 2a9.83 9.83 0 0 1 9.89 9.9c0 5.45-4.44 9.9-9.9 9.9Zm8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.9 11.9 0 0 0 5.69 1.45c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.23-6.16-3.48-8.41Z"></path></svg><span><?php esc_html_e( 'Send inquiry on Whatsapp', 'hks-core' ); ?></span></a>
						<?php if ( $amboseli ) : ?>
							<a class="hks-inquiry__email" data-hks-email-launch href="#"><?php esc_html_e( 'Send by email', 'hks-core' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php if ( ! $inline ) : ?>
				</dialog>
			<?php endif; ?>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Build the selectable published-Tour context for the Group Travel page.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function group_context() {
		$tour_ids     = get_posts(
			array(
				'post_type'              => Tour::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
			)
		);
		$destinations = array();
		$tours        = array();

		foreach ( $tour_ids as $tour_id ) {
			$terms = get_the_terms( $tour_id, 'hks_destination' );
			$title = sanitize_text_field( get_the_title( $tour_id ) );

			if ( '' === $title || ! is_array( $terms ) || ! $terms ) {
				continue;
			}

			$destination_ids = array();
			foreach ( $terms as $term ) {
				$term_id = absint( $term->term_id );
				$name    = sanitize_text_field( $term->name );

				if ( ! $term_id || '' === $name ) {
					continue;
				}

				$destination_ids[]            = $term_id;
				$destinations[ $term_id ]     = array(
					'id'   => $term_id,
					'name' => $name,
				);
			}

			if ( ! $destination_ids ) {
				continue;
			}

			$tours[] = array(
				'id'           => absint( $tour_id ),
				'label'        => $title,
				'slug'         => sanitize_title( get_post_field( 'post_name', $tour_id ) ),
				'destinations' => array_values( array_unique( $destination_ids ) ),
				'form_token'   => FormToken::issue( $tour_id, 0 ),
			);
		}

		if ( ! $tours ) {
			return null;
		}

		uasort(
			$destinations,
			static function ( $left, $right ) {
				return strnatcasecmp( $left['name'], $right['name'] );
			}
		);

		return array(
			'tour_id'            => 0,
			'tour_slug'          => '',
			'article_id'         => 0,
			'article_format'     => '',
			'campaign_id'        => 0,
			'campaign_label'     => '',
			'page_type'          => 'group_travel',
			'package_label'      => __( 'Choose a Tour to continue', 'hks-core' ),
			'cta_label'          => __( 'Request a group quote', 'hks-core' ),
			'optional_questions' => array(),
			'destinations'       => array_values( $destinations ),
			'tours'              => $tours,
		);
	}

	/**
	 * Render linked Destination and Tour selectors for Group Travel.
	 *
	 * @param string                          $instance_id Unique block ID.
	 * @param array<int, array<string,mixed>> $destinations Available Destination options.
	 * @param array<int, array<string,mixed>> $tours        Available Tour options.
	 * @return void
	 */
	private static function group_fields( $instance_id, $destinations, $tours ) {
		?>
		<div class="hks-inquiry__group-choice">
			<div class="hks-inquiry__field">
				<label for="<?php echo esc_attr( $instance_id ); ?>-destination"><?php esc_html_e( 'Destination (required)', 'hks-core' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id ); ?>-destination" name="destination_selection" required>
					<option value=""><?php esc_html_e( 'Choose a destination', 'hks-core' ); ?></option>
					<?php foreach ( $destinations as $destination ) : ?>
						<option value="<?php echo esc_attr( $destination['id'] ); ?>"><?php echo esc_html( $destination['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="hks-inquiry__field">
				<label for="<?php echo esc_attr( $instance_id ); ?>-tour"><?php esc_html_e( 'Tour (required)', 'hks-core' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id ); ?>-tour" name="tour_selection" required disabled>
					<option value=""><?php esc_html_e( 'Choose a destination first', 'hks-core' ); ?></option>
					<?php foreach ( $tours as $tour ) : ?>
						<option
							value="<?php echo esc_attr( $tour['id'] ); ?>"
							data-form-token="<?php echo esc_attr( $tour['form_token'] ); ?>"
							data-tour-slug="<?php echo esc_attr( $tour['slug'] ); ?>"
							data-destinations="<?php echo esc_attr( implode( ',', $tour['destinations'] ) ); ?>"
						><?php echo esc_html( $tour['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<?php
	}

	/**
	 * Resolve the current Tour or Campaign into canonical quote context.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function context() {
		$post_id   = get_the_ID();
		$post_type = get_post_type( $post_id );
		if ( AmboseliCampaign::matches( $post_id ) ) {
			return AmboseliCampaign::booking_context( $post_id, AmboseliCampaign::configuration( $post_id ) );
		}

		if ( Tour::POST_TYPE === $post_type ) {
			$tour_id     = $post_id;
			$campaign_id = 0;
			$page_type   = 'tour';
		} elseif ( Campaign::POST_TYPE === $post_type ) {
			$tour_id     = absint( self::field( 'hks_linked_tour', $post_id ) );
			$campaign_id = $post_id;
			$page_type   = 'campaign';
		} elseif ( 'post' === $post_type ) {
			$tour_id     = absint( self::field( 'hks_article_primary_tour', $post_id ) );
			$campaign_id = 0;
			$page_type   = 'article';
		} else {
			return null;
		}

		$draft_preview = $campaign_id && ChristmasCoast::matches( $campaign_id ) && is_preview() && current_user_can( 'edit_post', $campaign_id ) && current_user_can( 'edit_post', $tour_id );
		if ( ! $tour_id || Tour::POST_TYPE !== get_post_type( $tour_id ) || ( 'publish' !== get_post_status( $tour_id ) && ! $draft_preview ) ) {
			return null;
		}

		$package_label = sanitize_text_field( self::field( 'hks_whatsapp_package_label', $tour_id ) );
		$cta_label     = $campaign_id ? sanitize_text_field( self::field( 'hks_cta_label', $campaign_id ) ) : '';

		if ( '' === $cta_label ) {
			$cta_label = sanitize_text_field( self::field( 'hks_cta_label', $tour_id ) );
		}

		if ( '' === $cta_label ) {
			$cta_label = __( 'Request a quote', 'hks-core' );
		}

		if ( '' === $package_label ) {
			$package_label = get_the_title( $tour_id );
		}

		$optional_questions = self::field( 'hks_intake_questions', $tour_id );

		return array(
			'tour_id'            => $tour_id,
			'tour_slug'          => get_post_field( 'post_name', $tour_id ),
			'article_id'         => 'article' === $page_type ? $post_id : 0,
			'article_format'     => 'article' === $page_type ? sanitize_key( (string) self::field( 'hks_article_format', $post_id ) ) : '',
			'campaign_id'        => $campaign_id,
			'campaign_label'     => $campaign_id ? sanitize_text_field( self::field( 'hks_analytics_campaign_label', $campaign_id ) ) : '',
			'page_type'          => $page_type,
			'package_label'      => $package_label,
			'cta_label'          => $cta_label,
			'optional_questions' => is_array( $optional_questions ) ? $optional_questions : array(),
		);
	}

	/**
	 * Render enabled package-specific questions.
	 *
	 * @param string   $instance_id       Unique block ID.
	 * @param string[] $optional_questions Enabled questions.
	 * @return void
	 */
	private static function optional_fields( $instance_id, $optional_questions ) {
		if ( ! $optional_questions ) {
			return;
		}
		?>
		<fieldset class="hks-inquiry__optional">
			<legend><?php esc_html_e( 'A few useful details', 'hks-core' ); ?></legend>
			<div class="hks-inquiry__grid">
				<?php if ( in_array( 'departure_town', $optional_questions, true ) ) : ?>
					<?php self::text_input( $instance_id, 'departure_town', __( 'Departure town', 'hks-core' ), 'text', 'address-level2' ); ?>
				<?php endif; ?>

				<?php if ( in_array( 'adults_children', $optional_questions, true ) ) : ?>
					<?php self::text_input( $instance_id, 'adults', __( 'Adults', 'hks-core' ), 'number', 'off', false, '', '0', '99' ); ?>
					<?php self::text_input( $instance_id, 'children', __( 'Children', 'hks-core' ), 'number', 'off', false, '', '0', '99' ); ?>
				<?php endif; ?>

				<?php if ( in_array( 'residency', $optional_questions, true ) ) : ?>
					<?php self::select_input( $instance_id, 'residency', __( 'Residency', 'hks-core' ), array( 'kenyan_citizen' => __( 'Kenyan citizen', 'hks-core' ), 'resident' => __( 'Kenyan resident', 'hks-core' ), 'non_resident' => __( 'Non-resident', 'hks-core' ), 'mixed' => __( 'Mixed group', 'hks-core' ), 'not_sure' => __( 'Not sure', 'hks-core' ) ) ); ?>
				<?php endif; ?>

				<?php if ( in_array( 'vehicle_preference', $optional_questions, true ) ) : ?>
					<?php self::select_input( $instance_id, 'vehicle_preference', __( 'Vehicle preference', 'hks-core' ), array( 'safari_van' => __( 'Safari van', 'hks-core' ), 'land_cruiser' => __( 'Land Cruiser', 'hks-core' ), 'no_preference' => __( 'No preference', 'hks-core' ), 'not_sure' => __( 'Not sure', 'hks-core' ) ) ); ?>
				<?php endif; ?>

				<?php if ( in_array( 'accommodation_preference', $optional_questions, true ) ) : ?>
					<?php self::text_input( $instance_id, 'accommodation_preference', __( 'Accommodation preference', 'hks-core' ), 'text', 'off', false, __( 'Room, lodge or comfort preference', 'hks-core' ) ); ?>
				<?php endif; ?>

				<?php if ( in_array( 'budget_range', $optional_questions, true ) ) : ?>
					<?php self::text_input( $instance_id, 'budget_range', __( 'Budget range', 'hks-core' ), 'text', 'off', false, __( 'Optional KSh range for the group', 'hks-core' ) ); ?>
				<?php endif; ?>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Render one text-like input.
	 *
	 * @param string $instance_id Unique block ID.
	 * @param string $name        Field name.
	 * @param string $label       Label.
	 * @param string $type        Input type.
	 * @param string $autocomplete Autocomplete token.
	 * @param bool   $required    Required state.
	 * @param string $placeholder Placeholder.
	 * @param string $min         Optional numeric minimum.
	 * @param string $max         Optional numeric maximum.
	 * @param string $maxlength   Optional maximum text length.
	 * @return void
	 */
	private static function text_input( $instance_id, $name, $label, $type, $autocomplete, $required = false, $placeholder = '', $min = '', $max = '', $maxlength = '' ) {
		?>
		<div class="hks-inquiry__field">
			<label for="<?php echo esc_attr( $instance_id . '-' . $name ); ?>"><?php echo esc_html( $label ); ?><?php if ( $required ) : ?> <span aria-hidden="true">*</span><?php endif; ?></label>
			<input
				id="<?php echo esc_attr( $instance_id . '-' . $name ); ?>"
				type="<?php echo esc_attr( $type ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				autocomplete="<?php echo esc_attr( $autocomplete ); ?>"
				<?php if ( $placeholder ) : ?>placeholder="<?php echo esc_attr( $placeholder ); ?>"<?php endif; ?>
				<?php if ( $required ) : ?>required<?php endif; ?>
				<?php if ( '' !== $min ) : ?>min="<?php echo esc_attr( $min ); ?>"<?php endif; ?>
				<?php if ( $max ) : ?>max="<?php echo esc_attr( $max ); ?>"<?php endif; ?>
				<?php if ( $maxlength ) : ?>maxlength="<?php echo esc_attr( $maxlength ); ?>"<?php endif; ?>
			>
		</div>
		<?php
	}

	/**
	 * Render one optional select.
	 *
	 * @param string                $instance_id Unique block ID.
	 * @param string                $name        Field name.
	 * @param string                $label       Label.
	 * @param array<string, string> $options     Value/label options.
	 * @return void
	 */
	private static function select_input( $instance_id, $name, $label, $options, $required = false, $hint = '' ) {
		$field_id = $instance_id . '-' . $name;
		?>
		<div class="hks-inquiry__field">
			<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php if ( $required ) : ?>required<?php endif; ?> <?php if ( $hint ) : ?>aria-describedby="<?php echo esc_attr( $field_id ); ?>-hint"<?php endif; ?>>
				<option value=""><?php echo esc_html( $required ? __( 'Select an option', 'hks-core' ) : __( 'Choose if useful', 'hks-core' ) ); ?></option>
				<?php foreach ( $options as $value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $option_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $hint ) : ?>
				<small id="<?php echo esc_attr( $field_id ); ?>-hint"><em><?php echo esc_html( $hint ); ?></em></small>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Return an SCF value with metadata fallback.
	 *
	 * @param string $name    Field name.
	 * @param int    $post_id Post ID.
	 * @return mixed
	 */
	private static function field( $name, $post_id ) {
		if ( function_exists( 'get_field' ) ) {
			return get_field( $name, $post_id );
		}

		return get_post_meta( $post_id, $name, true );
	}
}
