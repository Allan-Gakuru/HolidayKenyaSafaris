<?php
/** Standalone Jamhuri Day Amboseli campaign and its fixed booking context. */
namespace HolidayKenyaSafaris\Core\Campaigns;

use HolidayKenyaSafaris\Core\Content\PostTypes\Campaign;
use HolidayKenyaSafaris\Core\Contracts\Module;

defined( 'ABSPATH' ) || exit;

final class JamhuriAmboseli implements Module {

	private const OPTION = 'hks_jamhuri_amboseli_campaign';
	private const MARKER = '_hks_jamhuri_amboseli';
	private const HERO_LINE = 'Wake up beneath Kilimanjaro this Jamhuri.';
	public const SLUG = 'jamhuri-day-amboseli-safari';
	public const TRIP_DATES = '11–13 December 2026';
	public const BOOK_BY = '2026-12-10';

	public function register() {
		add_action( 'admin_init', array( $this, 'ensure_draft' ) );
		add_action( 'admin_init', array( $this, 'update_hero_line' ) );
		foreach ( array( 'hks_linked_tour', 'hks_navigation_mode' ) as $name ) {
			add_filter( 'acf/prepare_field/name=' . $name, array( $this, 'hide_inapplicable_field' ) );
		}
		add_filter( 'acf/prepare_field/key=field_hks_campaign_native_mappings', array( $this, 'prepare_editor_note' ) );
		add_filter( 'acf/prepare_field/name=hks_campaign_from_price_ksh', array( $this, 'prepare_price_field' ) );
	}

	public static function matches( $post_id ): bool {
		return $post_id > 0 && Campaign::POST_TYPE === get_post_type( $post_id )
			&& '1' === get_post_meta( $post_id, self::MARKER, true );
	}

	/** Create a single draft without creating, linking or changing a Tour. */
	public function ensure_draft(): void {
		if ( ! current_user_can( 'manage_options' ) || get_option( self::OPTION ) || ! add_option( self::OPTION . '_lock', time(), '', false ) ) {
			return;
		}

		try {
			$existing = get_page_by_path( self::SLUG, OBJECT, Campaign::POST_TYPE );
			if ( $existing ) {
				if ( self::matches( $existing->ID ) ) {
					update_option( self::OPTION, $existing->ID, false );
				}
				return;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'   => Campaign::POST_TYPE,
					'post_status' => 'draft',
					'post_name'   => self::SLUG,
					'post_title'  => 'Jamhuri Day Amboseli Safari',
					'meta_input'  => array(
						self::MARKER => '1',
						'hks_supporting_copy' => self::HERO_LINE,
						'_hks_supporting_copy' => 'field_hks_campaign_supporting_copy',
						'hks_campaign_from_price_ksh' => 44500,
						'_hks_campaign_from_price_ksh' => 'field_hks_campaign_from_price',
						'hks_navigation_mode' => 'campaign_minimal',
						'_hks_navigation_mode' => 'field_hks_campaign_navigation_mode',
					),
				),
				true
			);
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_option( self::OPTION, $post_id, false );
			}
		} finally {
			delete_option( self::OPTION . '_lock' );
		}
	}

	/** Apply the revised line once to existing campaigns using the original copy. */
	public function update_hero_line(): void {
		$revision = 'hks_jamhuri_amboseli_hero_line';
		$post_id  = (int) get_option( self::OPTION );
		if ( ! current_user_can( 'manage_options' ) || get_option( $revision ) || ! self::matches( $post_id ) ) {
			return;
		}

		$previous = 'Trade Nairobi for elephant country.';
		if ( $previous === get_post_meta( $post_id, 'hks_supporting_copy', true )
			&& ! update_post_meta( $post_id, 'hks_supporting_copy', self::HERO_LINE, $previous ) ) {
			return;
		}
		update_option( $revision, true, false );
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

	public static function accepting_bookings(): bool {
		return wp_date( 'Y-m-d', null, new \DateTimeZone( 'Africa/Nairobi' ) ) <= self::BOOK_BY;
	}

	/** The REST endpoint and form render use the same standalone package identity. */
	public static function booking_context( $post_id ): array {
		return array(
			'tour_id'           => 0,
			'tour_slug'         => '',
			'campaign_id'       => $post_id,
			'campaign_label'    => self::SLUG,
			'page_type'         => 'campaign',
			'package_label'     => get_the_title( $post_id ),
			'destination_label' => __( 'Amboseli National Park', 'hks-core' ),
			'collects_date'     => false,
			'optional_questions' => array(),
			'allowed_questions' => array(),
			'fixed_trip_dates'  => self::TRIP_DATES,
		);
	}

	public static function accommodations(): array {
		return array(
			'kilima' => __( 'Kilima Safari Camp', 'hks-core' ),
			'sopa'   => __( 'Amboseli Sopa Lodge', 'hks-core' ),
			'kibo'   => __( 'Kibo Safari Camp', 'hks-core' ),
		);
	}

	public static function safari_types(): array {
		return array(
			'joining' => __( 'Joining safari', 'hks-core' ),
			'private' => __( 'Private safari', 'hks-core' ),
		);
	}
}
