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
	public const DEPARTURE = '2026-12-11';
	public const TRIP_DATES = '11–13 December 2026';
	public const BOOK_BY = '2026-12-10';

	public function register() {
		add_action( 'admin_init', array( $this, 'ensure_draft' ) );
		add_action( 'admin_init', array( $this, 'update_hero_line' ) );
	}

	public static function matches( $post_id ): bool {
		return $post_id > 0 && Campaign::POST_TYPE === get_post_type( $post_id )
			&& '1' === get_post_meta( $post_id, self::MARKER, true );
	}

	/** Create a single draft without creating, linking or changing a Tour. */
	public function ensure_draft(): void {
		AmboseliCampaign::ensure_draft(
			self::OPTION,
			self::MARKER,
			self::SLUG,
			'Jamhuri Day Amboseli Safari',
			self::HERO_LINE,
			array(
				'hks_campaign_from_price_ksh' => 44500,
				'_hks_campaign_from_price_ksh' => 'field_hks_campaign_from_price',
			)
		);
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

}
