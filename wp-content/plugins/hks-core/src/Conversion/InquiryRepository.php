<?php
/**
 * Anonymous inquiry capture and WhatsApp-open recovery state.
 *
 * @package HolidayKenyaSafaris\Core
 */

namespace HolidayKenyaSafaris\Core\Conversion;

use HolidayKenyaSafaris\Core\Campaigns\ChristmasCoast;
use HolidayKenyaSafaris\Core\Campaigns\AmboseliCampaign;
use HolidayKenyaSafaris\Core\Content\PostTypes\Campaign;
use HolidayKenyaSafaris\Core\Content\PostTypes\Inquiry;
use HolidayKenyaSafaris\Core\Content\PostTypes\Tour;

defined( 'ABSPATH' ) || exit;

/**
 * Stores a minimal private inquiry after an explicit visitor action.
 */
final class InquiryRepository {

	/**
	 * Public API namespace.
	 */
	public const REST_NAMESPACE = 'hks/v1';

	/**
	 * Whitelisted attribution fields.
	 */
	private const ATTRIBUTION_KEYS = array(
		'utm_source',
		'utm_medium',
		'utm_campaign',
		'utm_content',
		'utm_term',
		'landing_path',
		'referrer_host',
	);

	/**
	 * Whitelisted optional field names.
	 */
	private const OPTIONAL_FIELDS = array(
		'departure_town',
		'adults',
		'children',
		'residency',
		'vehicle_preference',
		'accommodation_preference',
		'budget_range',
		'family_activities',
	);

	/**
	 * Register public capture routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/inquiries',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'capture' ),
				'permission_callback' => array( $this, 'allow_public_request' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/inquiries/(?P<request_key>[a-f0-9-]{36})/whatsapp-open',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'mark_whatsapp_opened' ),
				'permission_callback' => array( $this, 'allow_public_request' ),
			)
		);
	}

	/**
	 * Anonymous visitors may reach these signed, validated endpoints.
	 *
	 * @return true
	 */
	public function allow_public_request() {
		return true;
	}

	/**
	 * Validate, store, and queue team notification before message review.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function capture( \WP_REST_Request $request ) {
		$payload = $request->get_json_params();

		if ( ! is_array( $payload ) ) {
			return $this->error( 'request', __( 'The quote request could not be read. Please try again.', 'hks-core' ) );
		}

		$tour_id     = absint( $payload['tour_id'] ?? 0 );
		$campaign_id = absint( $payload['campaign_id'] ?? 0 );

		if ( ! FormToken::verify( $payload['form_token'] ?? '', $tour_id, $campaign_id ) ) {
			return new \WP_Error(
				'hks_inquiry_token',
				__( 'This quote form has expired. Refresh the page and try again.', 'hks-core' ),
				array( 'status' => 403 )
			);
		}

		$context = $this->validate_context( $tour_id, $campaign_id );

		if ( is_wp_error( $context ) ) {
			return $context;
		}

		if ( ! $this->within_rate_limit() ) {
			return new \WP_Error(
				'hks_inquiry_rate_limit',
				__( 'Too many quote requests were received from this connection. Please wait a few minutes and try again.', 'hks-core' ),
				array( 'status' => 429 )
			);
		}

		if ( '' !== trim( (string) ( $payload['website'] ?? '' ) ) ) {
			return $this->response( 0, 'HKS-RECEIVED', $context['package_label'], 201 );
		}

		$started_at = (int) ( $payload['started_at'] ?? 0 );
		$now_ms     = (int) floor( microtime( true ) * 1000 );

		if ( $started_at <= 0 || $started_at > $now_ms || ( $now_ms - $started_at ) < 1200 ) {
			return new \WP_Error(
				'hks_inquiry_timing',
				__( 'Please take a moment to check the quote details, then try again.', 'hks-core' ),
				array( 'status' => 422 )
			);
		}

		$values = $this->validate_values( $payload, $context );

		if ( is_wp_error( $values ) ) {
			return $values;
		}

		$request_key = strtolower( sanitize_text_field( $payload['request_key'] ?? '' ) );

		if ( 1 !== preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/', $request_key ) ) {
			return $this->error( 'request_key', __( 'The quote request reference is invalid. Refresh the page and try again.', 'hks-core' ) );
		}

		$inquiry_id = $this->find_by_request_key( $request_key );
		$meta       = $this->build_meta( $request_key, $context, $values );

		if ( $inquiry_id ) {
			if ( Inquiry::POST_TYPE !== get_post_type( $inquiry_id ) ) {
				return $this->error( 'request_key', __( 'The quote request reference is already in use.', 'hks-core' ) );
			}

			wp_update_post(
				array(
					'ID'          => $inquiry_id,
					'post_status' => 'private',
				)
			);
			$this->update_meta( $inquiry_id, $meta );
			$status = 200;
		} else {
			$inquiry_id = wp_insert_post(
				array(
					'post_type'   => Inquiry::POST_TYPE,
					'post_status' => 'private',
					'post_title'  => __( 'Quote inquiry', 'hks-core' ),
					'post_author' => 0,
					'meta_input'  => $meta,
				),
				true
			);

			if ( is_wp_error( $inquiry_id ) ) {
				return new \WP_Error(
					'hks_inquiry_save',
					__( 'We could not save your quote request. Please try again.', 'hks-core' ),
					array( 'status' => 500 )
				);
			}

			$status = 201;
		}

		$reference = self::reference( $inquiry_id );
		wp_update_post(
			array(
				'ID'         => $inquiry_id,
				'post_title' => sprintf(
					/* translators: %s: non-sensitive inquiry reference. */
					__( 'Quote inquiry %s', 'hks-core' ),
					$reference
				),
			)
		);
		InquiryNotification::queue( $inquiry_id );

		return $this->response( $inquiry_id, $reference, $context['package_label'], $status );
	}

	/**
	 * Record that the website opened WhatsApp, never that a message was sent.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function mark_whatsapp_opened( \WP_REST_Request $request ) {
		$request_key = strtolower( sanitize_text_field( $request['request_key'] ) );
		$inquiry_id  = $this->find_by_request_key( $request_key );

		if ( ! $inquiry_id ) {
			return new \WP_Error( 'hks_inquiry_missing', __( 'Quote request not found.', 'hks-core' ), array( 'status' => 404 ) );
		}

		update_post_meta( $inquiry_id, '_hks_whatsapp_opened_at', current_time( 'mysql', true ) );

		$response = new \WP_REST_Response( array( 'recorded' => true ), 200 );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	/**
	 * Validate that public context resolves to a published Tour.
	 *
	 * @param int $tour_id     Tour ID.
	 * @param int $campaign_id Campaign ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function validate_context( $tour_id, $campaign_id ) {
		if ( AmboseliCampaign::matches( $campaign_id ) ) {
			if ( $tour_id || 'publish' !== get_post_status( $campaign_id ) ) {
				return $this->error( 'campaign', __( 'Bookings aren’t open for this safari.', 'hks-core' ) );
			}
			return AmboseliCampaign::booking_context( $campaign_id, AmboseliCampaign::configuration( $campaign_id ) );
		}

		if ( Tour::POST_TYPE !== get_post_type( $tour_id ) || 'publish' !== get_post_status( $tour_id ) ) {
			return $this->error( 'package', __( 'This package is not currently available for quote requests.', 'hks-core' ) );
		}

		if ( $campaign_id ) {
			$linked_tour = absint( $this->field( 'hks_linked_tour', $campaign_id ) );

			if (
				Campaign::POST_TYPE !== get_post_type( $campaign_id )
				|| 'publish' !== get_post_status( $campaign_id )
				|| $linked_tour !== $tour_id
			) {
				return $this->error( 'campaign', __( 'This campaign is not currently available for quote requests.', 'hks-core' ) );
			}
			if ( ChristmasCoast::matches( $campaign_id ) && ! ChristmasCoast::payment( $campaign_id ) ) {
				return $this->error( 'campaign', __( 'This offer is being updated. Please contact us for the current booking details.', 'hks-core' ) );
			}
		}

		$package_label = sanitize_text_field( $this->field( 'hks_whatsapp_package_label', $tour_id ) );

		if ( '' === $package_label ) {
			$package_label = get_the_title( $tour_id );
		}

		$allowed_questions = $this->field( 'hks_intake_questions', $tour_id );
		$destination_names = wp_get_post_terms( $tour_id, 'hks_destination', array( 'fields' => 'names' ) );
		$destination_label = is_wp_error( $destination_names ) ? '' : implode( ', ', array_map( 'sanitize_text_field', $destination_names ) );

		return array(
			'tour_id'           => $tour_id,
			'campaign_id'       => $campaign_id,
			'collects_date'     => ! ChristmasCoast::matches( $campaign_id ),
			'family_intake'     => ChristmasCoast::matches( $campaign_id ),
			'package_label'     => $package_label,
			'destination_label' => $destination_label,
			'allowed_questions' => is_array( $allowed_questions ) ? $allowed_questions : array(),
		);
	}

	/**
	 * Validate required, optional, consent, and attribution values.
	 *
	 * @param array<string, mixed> $payload Request payload.
	 * @param array<string, mixed> $context Validated Tour and Campaign context.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function validate_values( $payload, $context ) {
		$allowed_questions = $context['allowed_questions'];
		$name              = $this->text( $payload['name'] ?? '', 100 );

		if ( strlen( $name ) < 2 ) {
			return $this->error( 'name', __( 'Enter your name.', 'hks-core' ) );
		}

		$phone = is_string( $payload['phone'] ?? null ) ? trim( $payload['phone'] ) : '';
		$digits = preg_replace( '/[ ().-]/', '', $phone );
		$phone_valid = strlen( $phone ) <= 30 && 1 === preg_match( '/^\+?[0-9 () .-]+$/D', $phone );
		// Apply the same lightweight filler check as the browser, after formatting is removed.
		$phone_valid = $phone_valid && 1 !== preg_match( '/([0-9])\1{6}$/D', $digits );
		$phone_valid = $phone_valid && ( 1 === preg_match( '/^0[17][0-9]{8}$/D', $digits ) || 1 === preg_match( '/^0[2-6][0-9]{7,8}$/D', $digits ) || 1 === preg_match( '/^\+[1-9][0-9]{7,14}$/D', $digits ) );
		if ( 0 === strpos( $digits, '+254' ) ) {
			$phone_valid = $phone_valid && 1 === preg_match( '/^\+254(?:[17][0-9]{8}|[2-6][0-9]{7,8})$/D', $digits );
		}

		if ( ! $phone_valid ) {
			return $this->error( 'phone', __( 'Enter your contact number, not repeated-digit filler. Use Kenyan format or include + and your country code.', 'hks-core' ) );
		}

		$email_input = is_string( $payload['email'] ?? null ) ? trim( $payload['email'] ) : '';
		$email       = sanitize_email( $email_input );
		$email_parts = explode( '@', $email_input );
		if ( count( $email_parts ) === 2 && 1 === preg_match( '/^[0-9]+$/D', $email_parts[0] ) ) {
			return $this->error( 'email', __( 'Use an email address whose name before @ is not only numbers.', 'hks-core' ) );
		}
		$email_shape = count( $email_parts ) === 2 && strlen( $email_parts[0] ) <= 64 && 1 === preg_match( '/^[^.](?:.*[^.])?$/D', $email_parts[0] ) && false === strpos( $email_parts[0], '..' );
		if ( $email_shape ) {
			foreach ( explode( '.', $email_parts[1] ) as $label ) {
				$email_shape = $email_shape && strlen( $label ) <= 63;
			}
		}

		if ( ! $email_shape || ! $email || strlen( $email ) > 254 || ! is_email( $email ) || 0 !== strcasecmp( $email, $email_input ) ) {
			return $this->error( 'email', __( 'Enter a valid email address.', 'hks-core' ) );
		}

		// This flag comes only from validated, signed Campaign context, never the payload.
		$collects_date = $context['collects_date'] ?? true;
		$travel_date = $collects_date && is_string( $payload['preferred_date'] ?? null ) ? trim( $payload['preferred_date'] ) : '';
		$date_parts = array();
		$date_valid = 1 === preg_match( '/^([0-9]{2})-([0-9]{2})-([0-9]{4})$/D', $travel_date, $date_parts );
		$date_valid = $date_valid && checkdate( (int) $date_parts[2], (int) $date_parts[1], (int) $date_parts[3] );
		$today = wp_date( 'Y-m-d', null, new \DateTimeZone( 'Africa/Nairobi' ) );

		if ( $collects_date && ( ! $date_valid || implode( '-', array_reverse( explode( '-', $travel_date ) ) ) < $today ) ) {
			return $this->error( 'preferred_date', __( 'Choose today or a future date in DD-MM-YYYY format.', 'hks-core' ) );
		}

		$requested_route = sanitize_key( $payload['inquiry_route'] ?? '' );
		$inquiry_route   = 'group_travel' === $requested_route && ! $context['campaign_id']
			? 'group_travel'
			: ( $context['campaign_id'] ? 'campaign' : ( 'article' === $requested_route ? 'article' : 'tour' ) );
		$traveler_limit  = 'group_travel' === $inquiry_route ? 999 : 99;
		if ( isset( $context['fixed_trip_dates'] ) && ! self::whole_in_range( $payload['travelers'] ?? null, 1, $traveler_limit ) ) {
			return $this->error( 'travelers', __( 'Enter a whole number of travelers from 1 to 99.', 'hks-core' ) );
		}
		$travelers       = absint( $payload['travelers'] ?? 0 );
		$family_intake   = $context['family_intake'] ?? false;
		if ( $family_intake ) {
			if ( ! self::whole_in_range( $payload['adults'] ?? null, 1, 99 ) ) {
				return $this->error( 'adults', __( 'Enter the number of adults, from 1 to 99.', 'hks-core' ) );
			}
			$child_count = $payload['children'] ?? '';
			if ( '' !== $child_count && ! self::whole_in_range( $child_count, 0, 99 ) ) {
				return $this->error( 'children', __( 'Enter the number of children, from 0 to 99.', 'hks-core' ) );
			}
			$travelers = (int) $payload['adults'] + (int) $child_count;
			if ( $travelers > $traveler_limit ) {
				return $this->error( 'children', __( 'The total number of adults and children must be 99 or fewer.', 'hks-core' ) );
			}
		}

		if ( $travelers < 1 || $travelers > $traveler_limit ) {
			return $this->error(
				'travelers',
				sprintf(
					/* translators: %d: maximum traveler count accepted by this form. */
					__( 'Enter the number of travelers, from 1 to %d.', 'hks-core' ),
					$traveler_limit
				)
			);
		}

		$destination_label = $context['destination_label'];

		if ( 'group_travel' === $inquiry_route ) {
			$destination_id      = absint( $payload['destination_id'] ?? 0 );
			$tour_destination_ids = wp_get_post_terms( $context['tour_id'], 'hks_destination', array( 'fields' => 'ids' ) );

			if ( is_wp_error( $tour_destination_ids ) || ! in_array( $destination_id, array_map( 'absint', $tour_destination_ids ), true ) ) {
				return $this->error( 'destination_selection', __( 'Choose a Destination assigned to the selected Tour.', 'hks-core' ) );
			}

			$destination = get_term( $destination_id, 'hks_destination' );
			if ( ! $destination instanceof \WP_Term ) {
				return $this->error( 'destination_selection', __( 'Choose a valid Destination.', 'hks-core' ) );
			}

			$destination_label = sanitize_text_field( $destination->name );
		}

		$values = array(
			'name'              => $name,
			'phone'             => $phone,
			'email'             => $email,
			'preferred_date'    => $travel_date,
			'travelers'         => $travelers,
			'destination_label' => $destination_label,
			'inquiry_route'     => $inquiry_route,
			'attribution'       => $this->attribution( $payload['attribution'] ?? array() ),
		);
		if ( $family_intake ) {
			$values['family_intake'] = true;
			$values['adults'] = (int) $payload['adults'];
			$values['family_activities'] = $this->text( $payload['family_activities'] ?? '', 300 );
		}
		$children = $this->validate_children( $payload, $travelers );
		if ( is_wp_error( $children ) ) {
			return $children;
		}
		$values += $children;

		foreach ( self::OPTIONAL_FIELDS as $field ) {
			if ( in_array( $field, array( 'family_activities', 'children' ), true ) || ( $family_intake && 'adults' === $field ) ) {
				continue;
			}
			if ( ! $this->optional_field_allowed( $field, $allowed_questions ) ) {
				continue;
			}

			if ( in_array( $field, array( 'adults', 'children' ), true ) ) {
				$value = isset( $payload[ $field ] ) && '' !== $payload[ $field ] ? absint( $payload[ $field ] ) : '';
				$values[ $field ] = '' !== $value ? min( 99, $value ) : '';
			} else {
				$values[ $field ] = $this->text( $payload[ $field ] ?? '', 120 );
			}
		}

		if (
			isset( $values['adults'], $values['children'] )
			&& '' !== $values['adults']
			&& '' !== $values['children']
			&& ( $values['adults'] + $values['children'] ) !== $travelers
		) {
			return $this->error( 'travelers', __( 'The adult and child counts must add up to the total number of travelers.', 'hks-core' ) );
		}

		$choice_errors = array(
			'residency'          => array( 'kenyan_citizen', 'resident', 'non_resident', 'mixed', 'not_sure' ),
			'vehicle_preference' => array( 'safari_van', 'land_cruiser', 'no_preference', 'not_sure' ),
		);

		foreach ( $choice_errors as $field => $allowed ) {
			if ( ! empty( $values[ $field ] ) && ! in_array( $values[ $field ], $allowed, true ) ) {
				return $this->error( $field, __( 'Choose a valid option.', 'hks-core' ) );
			}
		}
		if ( isset( $context['fixed_trip_dates'] ) ) {
			$booking = $this->validate_amboseli_booking( $payload );
			if ( is_wp_error( $booking ) ) {
				return $booking;
			}
			$values += $booking + array( 'fixed_trip_dates' => $context['fixed_trip_dates'] );
		}

		return $values;
	}

	/** Validate the genuine Amboseli booking options server-side. */
	private function validate_amboseli_booking( array $payload ) {
		$values = array();
		foreach ( array( 'accommodation_preference' => AmboseliCampaign::accommodation_preferences(), 'vehicle_preference' => AmboseliCampaign::safari_types() ) as $field => $choices ) {
			$selection = $payload[ $field ] ?? '';
			if ( ! is_string( $selection ) || ! isset( $choices[ $selection ] ) ) {
				return $this->error( $field, __( 'Choose one of the available options.', 'hks-core' ) );
			}
			$values[ $field ] = $choices[ $selection ];
		}
		return $values;
	}

	/** Validate optional child counts and one departure age for each child. */
	private function validate_children( array $payload, int $travelers ) {
		$children = $payload['children'] ?? '';
		if ( '' !== $children && ! self::whole_in_range( $children, 0, min( 99, $travelers ) ) ) {
			return $this->error( 'children', __( 'Enter a whole child count that fits within the total number of travelers.', 'hks-core' ) );
		}
		$ages = $payload['child_ages'] ?? array();
		if ( ! is_array( $ages ) || count( $ages ) !== (int) $children ) {
			return $this->error( 'children', __( 'Enter one age for each child in your party.', 'hks-core' ) );
		}
		foreach ( $ages as $age ) {
			if ( ! self::whole_in_range( $age, 0, 17 ) ) {
				return $this->error( 'children', __( 'Enter a whole age from 0 to 17 for each child.', 'hks-core' ) );
			}
		}
		return array(
			'children'   => '' === $children ? '' : (int) $children,
			'child_ages' => implode( ', ', array_map( 'intval', $ages ) ),
		);
	}

	private static function whole_in_range( $value, int $minimum, int $maximum ): bool {
		return ( is_int( $value ) || is_string( $value ) )
			&& 1 === preg_match( '/^(0|[1-9][0-9]?)$/D', (string) $value )
			&& (int) $value >= $minimum && (int) $value <= $maximum;
	}

	/**
	 * Build protected post meta for an inquiry.
	 *
	 * @param string               $request_key Idempotency key.
	 * @param array<string, mixed> $context     Validated context.
	 * @param array<string, mixed> $values      Validated visitor values.
	 * @return array<string, mixed>
	 */
	private function build_meta( $request_key, $context, $values ) {
		$meta = array(
			'_hks_inquiry_request_key'     => $request_key,
			'_hks_inquiry_status'          => 'captured',
			'_hks_inquiry_name'            => $values['name'],
			'_hks_inquiry_phone'           => $values['phone'],
			'_hks_inquiry_email'           => $values['email'],
			'_hks_inquiry_preferred_date'  => $values['preferred_date'],
			'_hks_inquiry_travelers'       => $values['travelers'],
			'_hks_inquiry_child_ages'      => $values['child_ages'],
			'_hks_inquiry_family_intake'   => ! empty( $values['family_intake'] ) ? '1' : '',
			'_hks_inquiry_tour_id'         => $context['tour_id'],
			'_hks_inquiry_campaign_id'     => $context['campaign_id'],
			'_hks_inquiry_package_label'   => $context['package_label'],
			'_hks_inquiry_destination'     => $values['destination_label'],
			'_hks_inquiry_route'           => $values['inquiry_route'],
			'_hks_inquiry_attribution'     => wp_json_encode( $values['attribution'] ),
		);

		foreach ( self::OPTIONAL_FIELDS as $field ) {
			if ( array_key_exists( $field, $values ) ) {
				$meta[ '_hks_inquiry_' . $field ] = $values[ $field ];
			}
		}
		if ( isset( $values['fixed_trip_dates'] ) ) {
			$meta['_hks_inquiry_fixed_trip_dates'] = $values['fixed_trip_dates'];
		}

		return $meta;
	}

	/**
	 * Update each protected value without touching the WhatsApp-open timestamp.
	 *
	 * @param int                  $inquiry_id Inquiry post ID.
	 * @param array<string, mixed> $meta       Protected meta.
	 * @return void
	 */
	private function update_meta( $inquiry_id, $meta ) {
		foreach ( $meta as $key => $value ) {
			update_post_meta( $inquiry_id, $key, $value );
		}
	}

	/**
	 * Find an existing idempotent inquiry.
	 *
	 * @param string $request_key Request key.
	 * @return int
	 */
	private function find_by_request_key( $request_key ) {
		$posts = get_posts(
			array(
				'post_type'        => Inquiry::POST_TYPE,
				'post_status'      => array( 'private', 'trash' ),
				'numberposts'      => 1,
				'fields'           => 'ids',
				'meta_key'         => '_hks_inquiry_request_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $request_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'suppress_filters' => true,
			)
		);

		return empty( $posts ) ? 0 : (int) $posts[0];
	}

	/**
	 * Allow up to eight capture attempts per connection in fifteen minutes.
	 *
	 * The raw IP address is never stored; only a salted hash is used as a short
	 * transient key.
	 *
	 * @return bool
	 */
	private function within_rate_limit() {
		$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
		$key     = 'hks_inquiry_rate_' . hash_hmac( 'sha256', $address, wp_salt( 'nonce' ) );
		$count   = (int) get_transient( $key );

		if ( $count >= 8 ) {
			return false;
		}

		set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );

		return true;
	}

	/**
	 * Check whether a stored optional value is enabled by the Tour.
	 *
	 * @param string   $field             Request field.
	 * @param string[] $allowed_questions Enabled Tour questions.
	 * @return bool
	 */
	private function optional_field_allowed( $field, $allowed_questions ) {
		if ( in_array( $field, array( 'adults', 'children' ), true ) ) {
			return in_array( 'adults_children', $allowed_questions, true );
		}

		return in_array( $field, $allowed_questions, true );
	}

	/**
	 * Sanitize allowlisted attribution without click identifiers or full URLs.
	 *
	 * @param mixed $attribution Untrusted attribution.
	 * @return array<string, string>
	 */
	private function attribution( $attribution ) {
		$clean = array();

		if ( ! is_array( $attribution ) ) {
			return $clean;
		}

		foreach ( self::ATTRIBUTION_KEYS as $key ) {
			$value = $this->text( $attribution[ $key ] ?? '', 160 );

			if ( '' !== $value ) {
				$clean[ $key ] = $value;
			}
		}

		return $clean;
	}

	/**
	 * Return an SCF value with a metadata fallback.
	 *
	 * @param string $name    Field name.
	 * @param int    $post_id Post ID.
	 * @return mixed
	 */
	private function field( $name, $post_id ) {
		if ( function_exists( 'get_field' ) ) {
			return get_field( $name, $post_id );
		}

		return get_post_meta( $post_id, $name, true );
	}

	/**
	 * Sanitize and limit one text value.
	 *
	 * @param mixed $value  Untrusted value.
	 * @param int   $length Maximum byte length.
	 * @return string
	 */
	private function text( $value, $length ) {
		return substr( sanitize_text_field( (string) $value ), 0, $length );
	}

	/**
	 * Create a field-specific validation error.
	 *
	 * @param string $field   Field name.
	 * @param string $message Public error.
	 * @return \WP_Error
	 */
	private function error( $field, $message ) {
		return new \WP_Error(
			'hks_inquiry_invalid',
			$message,
			array(
				'status' => 422,
				'field'  => $field,
			)
		);
	}

	/**
	 * Build a no-store capture response.
	 *
	 * @param int    $inquiry_id   Inquiry post ID, not exposed.
	 * @param string $reference    Public reference.
	 * @param string $package_label Canonical WhatsApp label.
	 * @param int    $status       HTTP response status.
	 * @return \WP_REST_Response
	 */
	private function response( $inquiry_id, $reference, $package_label, $status ) {
		$response = new \WP_REST_Response(
			array(
				'saved'         => (bool) $inquiry_id,
				'reference'     => $reference,
				'package_label' => $package_label,
			),
			$status
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	/**
	 * Format the non-sensitive human reference.
	 *
	 * @param int $inquiry_id Inquiry ID.
	 * @return string
	 */
	public static function reference( $inquiry_id ) {
		return 'HKS-' . str_pad( (string) absint( $inquiry_id ), 6, '0', STR_PAD_LEFT );
	}
}
