<?php
/** Shared standalone Amboseli campaign setup and booking context. */
namespace HolidayKenyaSafaris\Core\Campaigns;

use HolidayKenyaSafaris\Core\Content\PostTypes\Campaign;
use HolidayKenyaSafaris\Core\Contracts\Module;

defined( 'ABSPATH' ) || exit;

final class AmboseliCampaign implements Module {
	public const CHRISTMAS_SLUG = 'christmas-amboseli-safari';
	public const NEW_YEARS_SLUG = 'new-years-amboseli-safari';
	public const CHRISTMAS_FOUR_DAY_SLUG = 'christmas-amboseli-safari-4-days';
	public const NEW_YEARS_FOUR_DAY_SLUG = 'new-years-amboseli-safari-4-days';
	public const DEPARTURE_FIELD = 'hks_amboseli_departure';
	public const DEADLINE_FIELD = 'hks_amboseli_booking_deadline';
	private const CHRISTMAS_OPTION = 'hks_christmas_amboseli_campaign';
	private const CHRISTMAS_MARKER = '_hks_christmas_amboseli';
	private const NEW_YEARS_OPTION = 'hks_new_years_amboseli_campaign';
	private const NEW_YEARS_MARKER = '_hks_new_years_amboseli';
	private const CHRISTMAS_FOUR_DAY_OPTION = 'hks_christmas_amboseli_four_day_campaign';
	private const CHRISTMAS_FOUR_DAY_MARKER = '_hks_christmas_amboseli_four_day';
	private const NEW_YEARS_FOUR_DAY_OPTION = 'hks_new_years_amboseli_four_day_campaign';
	private const NEW_YEARS_FOUR_DAY_MARKER = '_hks_new_years_amboseli_four_day';

	public function register() {
		add_action( 'admin_init', array( $this, 'ensure_christmas_draft' ) );
		add_action( 'admin_init', array( $this, 'update_christmas_departure' ) );
		add_action( 'admin_init', array( $this, 'ensure_new_years_draft' ) );
		add_action( 'admin_init', array( $this, 'ensure_four_day_drafts' ) );
		foreach ( array( 'hks_linked_tour', 'hks_navigation_mode' ) as $name ) {
			add_filter( 'acf/prepare_field/name=' . $name, array( $this, 'hide_inapplicable_field' ) );
		}
		add_filter( 'acf/prepare_field/key=field_hks_campaign_native_mappings', array( $this, 'prepare_editor_note' ) );
		add_filter( 'acf/prepare_field/name=hks_campaign_from_price_ksh', array( $this, 'prepare_price_field' ) );
	}

	public function ensure_christmas_draft(): void {
		self::ensure_draft(
			self::CHRISTMAS_OPTION,
			self::CHRISTMAS_MARKER,
			self::CHRISTMAS_SLUG,
			'Christmas Amboseli Safari',
			'Wake up beneath Kilimanjaro this Christmas.',
			self::offer_fields( '20261225', '20261220', 44500 )
		);
	}

	/** Apply the client's 25–27 December revision once to the existing three-day offer. */
	public function update_christmas_departure(): void {
		$revision = 'hks_christmas_amboseli_departure_20261225';
		$post_id = (int) get_option( self::CHRISTMAS_OPTION );
		if ( ! current_user_can( 'manage_options' ) || get_option( $revision ) || ! self::has_marker( $post_id, self::CHRISTMAS_MARKER ) ) {
			return;
		}
		if ( '20261225' !== get_post_meta( $post_id, self::DEPARTURE_FIELD, true ) ) {
			$result = wp_update_post( array(
				'ID' => $post_id,
				'meta_input' => array(
					self::DEPARTURE_FIELD => '20261225',
					'_' . self::DEPARTURE_FIELD => 'field_' . self::DEPARTURE_FIELD,
				),
			), true );
			if ( ! $result || is_wp_error( $result ) ) {
				return;
			}
		}
		update_option( $revision, true, false );
	}

	public function ensure_new_years_draft(): void {
		self::ensure_draft(
			self::NEW_YEARS_OPTION,
			self::NEW_YEARS_MARKER,
			self::NEW_YEARS_SLUG,
			'New Year’s Amboseli Safari',
			'Start the year beneath Kilimanjaro.',
			self::offer_fields( '20270101', '20261228', 44500 )
		);
	}

	public function ensure_four_day_drafts(): void {
		self::ensure_draft(
			self::CHRISTMAS_FOUR_DAY_OPTION,
			self::CHRISTMAS_FOUR_DAY_MARKER,
			self::CHRISTMAS_FOUR_DAY_SLUG,
			'4-Day Christmas Amboseli Safari',
			'Wake up beneath Kilimanjaro this Christmas.',
			self::offer_fields( '20261224', '20261220', 49500 )
		);
		self::ensure_draft(
			self::NEW_YEARS_FOUR_DAY_OPTION,
			self::NEW_YEARS_FOUR_DAY_MARKER,
			self::NEW_YEARS_FOUR_DAY_SLUG,
			'4-Day New Year’s Amboseli Safari',
			'Welcome the New Year beneath Kilimanjaro.',
			self::offer_fields( '20261231', '20261228', 49500 )
		);
	}

	private static function holiday_options(): array {
		return array( self::CHRISTMAS_OPTION, self::CHRISTMAS_FOUR_DAY_OPTION, self::NEW_YEARS_OPTION, self::NEW_YEARS_FOUR_DAY_OPTION );
	}

	private static function offer_fields( string $departure, string $deadline, int $price ): array {
		return array(
			self::DEPARTURE_FIELD => $departure,
			'_' . self::DEPARTURE_FIELD => 'field_' . self::DEPARTURE_FIELD,
			self::DEADLINE_FIELD => $deadline,
			'_' . self::DEADLINE_FIELD => 'field_' . self::DEADLINE_FIELD,
			'hks_campaign_from_price_ksh' => $price,
			'_hks_campaign_from_price_ksh' => 'field_hks_campaign_from_price',
		);
	}

	/** Create a draft once and leave existing editorial records alone. */
	public static function ensure_draft( string $option, string $marker, string $slug, string $title, string $lead, array $offer = array() ): void {
		if ( ! current_user_can( 'manage_options' ) || get_option( $option ) || ! add_option( $option . '_lock', time(), '', false ) ) {
			return;
		}

		try {
			$existing = get_page_by_path( $slug, OBJECT, Campaign::POST_TYPE );
			if ( $existing ) {
				if ( '1' === get_post_meta( $existing->ID, $marker, true ) ) {
					update_option( $option, $existing->ID, false );
				}
				return;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'   => Campaign::POST_TYPE,
					'post_status' => 'draft',
					'post_name'   => $slug,
					'post_title'  => $title,
					'meta_input'  => array(
						$marker => '1',
						'hks_supporting_copy' => $lead,
						'_hks_supporting_copy' => 'field_hks_campaign_supporting_copy',
						'hks_navigation_mode' => 'campaign_minimal',
						'_hks_navigation_mode' => 'field_hks_campaign_navigation_mode',
					) + $offer,
				),
				true
			);
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_option( $option, $post_id, false );
			}
		} finally {
			delete_option( $option . '_lock' );
		}
	}

	public static function matches( $post_id ): bool {
		return JamhuriAmboseli::matches( $post_id ) || self::has_editable_dates( $post_id );
	}

	public static function has_editable_dates( $post_id ): bool {
		return self::is_christmas( $post_id ) || self::is_new_years( $post_id );
	}

	public static function is_christmas( $post_id ): bool {
		return self::has_marker( $post_id, self::CHRISTMAS_MARKER ) || self::has_marker( $post_id, self::CHRISTMAS_FOUR_DAY_MARKER );
	}

	public static function is_new_years( $post_id ): bool {
		return self::has_marker( $post_id, self::NEW_YEARS_MARKER ) || self::has_marker( $post_id, self::NEW_YEARS_FOUR_DAY_MARKER );
	}

	private static function has_marker( $post_id, string $marker ): bool {
		return $post_id > 0 && Campaign::POST_TYPE === get_post_type( $post_id )
			&& '1' === get_post_meta( $post_id, $marker, true );
	}

	public static function configuration( int $post_id ): array {
		$four_day = self::has_marker( $post_id, self::CHRISTMAS_FOUR_DAY_MARKER ) || self::has_marker( $post_id, self::NEW_YEARS_FOUR_DAY_MARKER );
		$labels = match ( true ) {
			self::is_new_years( $post_id ) => array(
				'occasion'   => 'the New Year',
				'slug'       => $four_day ? self::NEW_YEARS_FOUR_DAY_SLUG : self::NEW_YEARS_SLUG,
				'cta_label'  => __( 'Book my New Year’s Safari', 'hks-core' ),
				'form_title' => __( 'Book your New Year’s Safari', 'hks-core' ),
			),
			self::is_christmas( $post_id ) => array(
				'occasion'   => 'Christmas',
				'slug'       => $four_day ? self::CHRISTMAS_FOUR_DAY_SLUG : self::CHRISTMAS_SLUG,
				'cta_label'  => __( 'Book my Christmas Safari', 'hks-core' ),
				'form_title' => __( 'Book your Christmas Safari', 'hks-core' ),
			),
			default => array(
				'occasion'   => 'Jamhuri',
				'slug'       => JamhuriAmboseli::SLUG,
				'cta_label'  => __( 'Book my Jamhuri Safari', 'hks-core' ),
				'form_title' => __( 'Book your Jamhuri Safari', 'hks-core' ),
			),
		};
		$editable = JamhuriAmboseli::SLUG !== $labels['slug'];
		$departure = self::date( $editable ? get_post_meta( $post_id, self::DEPARTURE_FIELD, true ) : JamhuriAmboseli::DEPARTURE );
		$nights = $four_day ? 3 : 2;
		$return = $departure ? $departure->modify( '+' . $nights . ' days' ) : null;

		return $labels + array(
			'days'        => $nights + 1,
			'nights'      => $nights,
			'departure'   => $departure,
			'deadline'    => self::date( $editable ? get_post_meta( $post_id, self::DEADLINE_FIELD, true ) : JamhuriAmboseli::BOOK_BY ),
			'dates_label' => $return ? self::date_range( $departure, $return ) : '',
		);
	}

	public static function date( $value ): ?\DateTimeImmutable {
		if ( ! is_string( $value ) || ! preg_match( '/^(?:\d{8}|\d{4}-\d{2}-\d{2})$/D', $value ) ) {
			return null;
		}
		$digits = str_replace( '-', '', $value );
		$date   = \DateTimeImmutable::createFromFormat( '!Ymd', $digits, new \DateTimeZone( 'Africa/Nairobi' ) );
		return $date && $digits === $date->format( 'Ymd' ) ? $date : null;
	}

	private static function date_range( \DateTimeImmutable $start, \DateTimeImmutable $end ): string {
		if ( $start->format( 'Ym' ) === $end->format( 'Ym' ) ) {
			return $start->format( 'j' ) . '–' . $end->format( 'j F Y' );
		}
		return $start->format( $start->format( 'Y' ) === $end->format( 'Y' ) ? 'j F' : 'j F Y' ) . ' – ' . $end->format( 'j F Y' );
	}

	/** The REST endpoint and form use the same standalone package identity. */
	public static function booking_context( int $post_id, array $offer ): array {
		return array(
			'tour_id'           => 0,
			'tour_slug'         => '',
			'campaign_id'       => $post_id,
			'campaign_label'    => $offer['slug'],
			'page_type'         => 'campaign',
			'package_label'     => get_the_title( $post_id ),
			'destination_label' => __( 'Amboseli National Park', 'hks-core' ),
			'collects_date'     => false,
			'optional_questions' => array(),
			'allowed_questions' => array(),
			'fixed_trip_dates'  => $offer['dates_label'],
			'departure_label'   => $offer['departure'] ? $offer['departure']->format( 'j F' ) : '',
			'form_title'        => $offer['form_title'],
		);
	}

	public static function accommodations(): array {
		return array(
			'kilima' => __( 'Kilima Safari Camp', 'hks-core' ),
			'sopa'   => __( 'Amboseli Sopa Lodge', 'hks-core' ),
			'kibo'   => __( 'Kibo Safari Camp', 'hks-core' ),
		);
	}

	public static function accommodation_preferences(): array {
		return self::accommodations() + array( 'help_me_choose' => __( 'Help me choose', 'hks-core' ) );
	}

	/** Suggest public holiday alternatives, including longer stays on the same dates. */
	public static function other_departures( int $current_post_id ): array {
		$departures = array();
		foreach ( self::holiday_options() as $option ) {
			$post_id = (int) get_option( $option );
			if ( $post_id === $current_post_id || ! self::has_editable_dates( $post_id ) || 'publish' !== get_post_status( $post_id ) || get_post_field( 'post_password', $post_id ) ) {
				continue;
			}
			$offer = self::configuration( $post_id );
			if ( $offer['departure'] ) {
				$departures[ $post_id ] = $offer;
			}
		}
		uasort( $departures, static fn( $left, $right ) => ( $left['departure'] <=> $right['departure'] ) ?: ( $left['days'] <=> $right['days'] ) );
		return $departures;
	}

	public static function safari_types(): array {
		return array(
			'joining' => __( 'Joining safari', 'hks-core' ),
			'private' => __( 'Private safari', 'hks-core' ),
		);
	}

	public function hide_inapplicable_field( $field ) {
		return self::editor_is_current() ? false : $field;
	}

	public function prepare_editor_note( $field ) {
		if ( self::editor_is_current() ) {
			$field['message'] = __( 'This standalone campaign has its own itinerary and booking form. It does not use a linked Tour.', 'hks-core' );
		}
		return $field;
	}

	public function prepare_price_field( $field ) {
		if ( self::editor_is_current() ) {
			$field['instructions'] = __( 'Starting price for the joining safari. Leave blank to hide the price.', 'hks-core' );
		}
		return $field;
	}

	private static function editor_is_current(): bool {
		$form_id = function_exists( 'acf_get_form_data' ) ? acf_get_form_data( 'post_id' ) : 0;
		return self::matches( absint( $form_id ) ?: get_the_ID() );
	}

	public static function date_fields(): array {
		$locations = array();
		foreach ( self::holiday_options() as $option ) {
			$post_id = (int) get_option( $option );
			if ( self::has_editable_dates( $post_id ) ) {
				$locations[] = array(
					array( 'param' => 'post', 'operator' => '==', 'value' => (string) $post_id ),
					array( 'param' => 'post_type', 'operator' => '==', 'value' => Campaign::POST_TYPE ),
				);
			}
		}

		return array(
			// Retain the group key registered for the original Christmas campaign.
			'key' => 'group_hks_christmas_amboseli',
			'title' => __( 'Amboseli travel dates', 'hks-core' ),
			'fields' => array(
				array(
					'key' => 'field_' . self::DEPARTURE_FIELD,
					'name' => self::DEPARTURE_FIELD,
					'label' => __( 'Departure date', 'hks-core' ),
					'type' => 'date_picker',
					'display_format' => 'j F Y',
					'return_format' => 'Y-m-d',
					'instructions' => __( 'Required for publication. The return date follows this campaign’s three-day or four-day safari length.', 'hks-core' ),
				),
				array(
					'key' => 'field_' . self::DEADLINE_FIELD,
					'name' => self::DEADLINE_FIELD,
					'label' => __( 'Booking deadline', 'hks-core' ),
					'type' => 'date_picker',
					'display_format' => 'j F Y',
					'return_format' => 'Y-m-d',
					'instructions' => __( 'Optional. The deadline appears on the public page.', 'hks-core' ),
				),
			),
			'location' => $locations,
			'show_in_rest' => 1,
		);
	}
}
