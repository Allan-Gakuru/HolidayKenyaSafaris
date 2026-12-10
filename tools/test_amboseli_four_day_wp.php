<?php
/** Run only against an isolated local WordPress fixture. No external email. */
if ( PHP_SAPI !== 'cli' || empty( $argv[1] ) ) { exit( "Supply an isolated wp-load.php path.\n" ); }
require $argv[1];
if ( ! defined( 'HKS_WEBINAR_TESTING' ) || true !== HKS_WEBINAR_TESTING || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'An isolated local WordPress fixture is required.' );
}

use HolidayKenyaSafaris\Core\Campaigns\AmboseliCampaign;
use HolidayKenyaSafaris\Core\Conversion\{FormToken, InquiryNotification};
use HolidayKenyaSafaris\Core\Fields\PublicationRules;
use HKS_Wayfinder\AmboseliCampaignPage;

$checks = 0;
function check_four_day( $condition, string $message ): void {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
	++$GLOBALS['checks'];
}
wp_set_current_user( 1 );
$module = new AmboseliCampaign();
$module->ensure_four_day_drafts();
$christmas = (int) get_option( 'hks_christmas_amboseli_four_day_campaign' );
$new_year = (int) get_option( 'hks_new_years_amboseli_four_day_campaign' );
$older = array_map( 'intval', array( get_option( 'hks_jamhuri_amboseli_campaign' ), get_option( 'hks_christmas_amboseli_campaign' ), get_option( 'hks_new_years_amboseli_campaign' ) ) );
check_four_day( $christmas && $new_year && $christmas !== $new_year && ! in_array( $christmas, $older, true ) && ! in_array( $new_year, $older, true ), 'New campaigns must have independent IDs.' );
$all = array_merge( $older, array( $christmas, $new_year ) );
$snapshot = array();
foreach ( $all as $id ) { $snapshot[ $id ] = array( 'status' => get_post_status( $id ), 'price' => get_post_meta( $id, 'hks_campaign_from_price_ksh', true ), 'password' => get_post_field( 'post_password', $id ) ); }
$inquiries = array();
$mail = array();
add_filter( 'pre_wp_mail', static function ( $value, $args ) use ( &$mail ) { $mail[] = $args; return true; }, PHP_INT_MAX, 2 );
add_filter( 'hks_inquiry_notification_recipients', static fn() => array( 'fixture@example.test' ) );
try {
	foreach ( array( $christmas => array( '24–27 December 2026', '2026-12-20' ), $new_year => array( '31 December 2026 – 3 January 2027', '2026-12-28' ) ) as $id => list( $dates, $deadline ) ) {
		check_four_day( 'draft' === get_post_status( $id ), 'New campaigns start in draft.' );
		check_four_day( '' === get_post_meta( $id, 'hks_linked_tour', true ), 'New campaigns must not link to a Tour.' );
		$offer = AmboseliCampaign::configuration( $id );
		check_four_day( 4 === $offer['days'] && 3 === $offer['nights'] && $dates === $offer['dates_label'], 'Four-day trip duration and dates must agree.' );
		check_four_day( $deadline === $offer['deadline']->format( 'Y-m-d' ), 'Use the existing holiday booking deadline.' );
		check_four_day( 49500 === (int) get_post_meta( $id, 'hks_campaign_from_price_ksh', true ), 'New offers start at KSh 49,500.' );
		check_four_day( ! PublicationRules::validate_campaign( array( AmboseliCampaign::DEPARTURE_FIELD => get_post_meta( $id, AmboseliCampaign::DEPARTURE_FIELD, true ) ), array( 'post_title' => get_the_title( $id ) ), $id ), 'Complete standalone campaigns should be valid for publication.' );
		check_four_day( PublicationRules::validate_campaign( array(), array( 'post_title' => get_the_title( $id ) ), $id ), 'Missing departure must still block publication.' );
		$metadata = AmboseliCampaignPage::sharing_metadata( $id );
		check_four_day( str_contains( $metadata['title'], $dates ) && str_contains( $metadata['description'], '49,500' ) && str_contains( $metadata['description'], 'three nights' ), 'Share preview needs the correct dates, price and stay length.' );
		update_post_meta( $id, 'hks_campaign_from_price_ksh', 50700 );
		$module->ensure_four_day_drafts();
		check_four_day( 50700 === (int) get_post_meta( $id, 'hks_campaign_from_price_ksh', true ), 'Setup must preserve later editorial changes.' );
		update_post_meta( $id, 'hks_campaign_from_price_ksh', '' );
		$metadata = AmboseliCampaignPage::sharing_metadata( $id );
		check_four_day( ! str_contains( $metadata['description'], 'KSh' ) && str_contains( $metadata['description'], 'three nights' ), 'Blank share prices must disappear cleanly.' );
		update_post_meta( $id, 'hks_campaign_from_price_ksh', 49500 );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		check_four_day( 'publish' === get_post_status( $id ), 'Four-day campaigns should publish without a Tour.' );
		$payload = array( 'tour_id' => 0, 'campaign_id' => $id, 'form_token' => FormToken::issue( 0, $id ), 'request_key' => wp_generate_uuid4(), 'started_at' => (int) ( microtime( true ) * 1000 ) - 3000, 'name' => 'Fixture Traveller', 'phone' => '0712345678', 'email' => 'fixture@example.test', 'travelers' => 4, 'children' => 2, 'child_ages' => array( '0', '17' ), 'accommodation_preference' => 'help_me_choose', 'vehicle_preference' => 'joining' );
		$_SERVER['REMOTE_ADDR'] = '192.0.2.' . ( $id % 150 + 90 );
		$request = new WP_REST_Request( 'POST', '/hks/v1/inquiries' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $payload ) );
		$response = rest_get_server()->dispatch( $request );
		check_four_day( 201 === $response->get_status(), 'A valid four-day booking should save.' );
		$inquiry_id = (int) substr( $response->get_data()['reference'], 4 ); $inquiries[] = $inquiry_id;
		check_four_day( $dates === get_post_meta( $inquiry_id, '_hks_inquiry_fixed_trip_dates', true ) && $id === (int) get_post_meta( $inquiry_id, '_hks_inquiry_campaign_id', true ) && 0 === (int) get_post_meta( $inquiry_id, '_hks_inquiry_tour_id', true ), 'Saved request must have its own dates and campaign identity.' );
		check_four_day( '0, 17' === get_post_meta( $inquiry_id, '_hks_inquiry_child_ages', true ), 'Children’s ages must reach the new campaign inquiry.' );
		check_four_day( InquiryNotification::send_saved( $inquiry_id ) && str_contains( end( $mail )['message'], $dates ) && str_contains( end( $mail )['message'], get_the_title( $id ) ), 'Team notification must identify the four-day package and dates.' );
	}
	foreach ( $older as $id ) {
		check_four_day( 3 === AmboseliCampaign::configuration( $id )['days'] && (string) $snapshot[ $id ]['price'] === (string) get_post_meta( $id, 'hks_campaign_from_price_ksh', true ), 'Existing three-day durations and prices must remain intact.' );
		$links = AmboseliCampaign::other_departures( $id );
		check_four_day( isset( $links[ $christmas ], $links[ $new_year ] ) && ! isset( $links[ $id ] ), 'Every older campaign must suggest both published four-day offers without self-linking.' );
	}
	wp_update_post( array( 'ID' => $christmas, 'post_status' => 'draft' ) );
	check_four_day( ! isset( AmboseliCampaign::other_departures( $older[0] )[ $christmas ] ), 'Draft alternatives must not be linked publicly.' );
	wp_update_post( array( 'ID' => $christmas, 'post_status' => 'publish', 'post_password' => 'fixture-only' ) );
	check_four_day( ! isset( AmboseliCampaign::other_departures( $older[0] )[ $christmas ] ), 'Password-protected alternatives must not be linked publicly.' );
	$date_group = acf_get_valid_field_group( AmboseliCampaign::date_fields() );
	foreach ( array( $christmas, $new_year ) as $id ) { check_four_day( acf_get_field_group_visibility( $date_group, array( 'post_id' => $id ) ), 'Both new campaigns need the existing editable departure and deadline fields.' ); }
} finally {
	foreach ( $snapshot as $id => $original ) {
		update_post_meta( $id, 'hks_campaign_from_price_ksh', $original['price'] );
		wp_update_post( array( 'ID' => $id, 'post_status' => $original['status'], 'post_password' => $original['password'] ) );
	}
	foreach ( $inquiries as $id ) { wp_clear_scheduled_hook( InquiryNotification::CRON_HOOK, array( $id ) ); wp_delete_post( $id, true ); }
}
echo "Four-day Amboseli: $checks integration checks passed; original publication states restored.\n";
