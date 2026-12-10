<?php
/** Regression checks for the standalone intake. Supply an isolated local wp-load.php. */
if ( PHP_SAPI !== 'cli' || empty( $argv[1] ) ) {
	exit( "Supply an isolated wp-load.php path.\n" );
}
require $argv[1];

if ( ! defined( 'HKS_WEBINAR_TESTING' ) || true !== HKS_WEBINAR_TESTING || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'An isolated WordPress fixture is required.' );
}

use HolidayKenyaSafaris\Core\Campaigns\AmboseliCampaign;
use HolidayKenyaSafaris\Core\Campaigns\JamhuriAmboseli;
use HolidayKenyaSafaris\Core\Conversion\FormToken;
use HolidayKenyaSafaris\Core\Conversion\InquiryNotification;
use HolidayKenyaSafaris\Core\Fields\PublicationRules;

function check_jamhuri( $condition, $description ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $description );
	}
}

function capture_jamhuri( array $payload ): WP_REST_Response {
	static $ip = 70;
	$_SERVER['REMOTE_ADDR'] = '192.0.2.' . ++$ip;
	$request = new WP_REST_Request( 'POST', '/hks/v1/inquiries' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( $payload ) );
	return rest_get_server()->dispatch( $request );
}

wp_set_current_user( 1 );
( new JamhuriAmboseli() )->ensure_draft();
$campaign = (int) get_option( 'hks_jamhuri_amboseli_campaign' );
check_jamhuri( JamhuriAmboseli::matches( $campaign ), 'The seeded Campaign is standalone.' );
check_jamhuri( 'draft' === get_post_status( $campaign ), 'Setup leaves the Campaign in draft.' );
check_jamhuri( '' === get_post_meta( $campaign, 'hks_linked_tour', true ), 'Campaign has no linked Tour.' );
check_jamhuri( 44500 === (int) get_post_meta( $campaign, 'hks_campaign_from_price_ksh', true ), 'The seeded starting price is KSh 44,500.' );
check_jamhuri( PublicationRules::validate_campaign( array(), array( 'post_title' => 'A regular campaign' ), 0 ), 'A regular Campaign still requires a linked Tour.' );

$test_date = '2026-12-11';
add_filter( 'wp_date', static function ( $date, $format, $timestamp, $timezone ) use ( &$test_date ) {
	return 'Y-m-d' === $format && 'Africa/Nairobi' === $timezone->getName() ? $test_date : $date;
}, 10, 4 );

$mail = array();
add_filter( 'pre_wp_mail', static function ( $sent, $arguments ) use ( &$mail ) {
	$mail[] = $arguments;
	return true;
}, PHP_INT_MAX, 2 );
add_filter( 'hks_inquiry_notification_recipients', static fn() => array( 'fixture@example.test' ) );

$request_key = wp_generate_uuid4();
$payload = array(
	'tour_id' => 0,
	'campaign_id' => $campaign,
	'form_token' => FormToken::issue( 0, $campaign ),
	'request_key' => $request_key,
	'started_at' => (int) ( microtime( true ) * 1000 ) - 2000,
	'name' => 'Test Traveller',
	'phone' => '0712 345 678',
	'email' => 'traveller@example.test',
	'travelers' => 4,
	'children' => 2,
	'child_ages' => array( '0', '7' ),
	'accommodation_preference' => 'kibo',
	'vehicle_preference' => 'private',
);
$inquiry_id = 0;

try {
	check_jamhuri( 422 === capture_jamhuri( $payload )->get_status(), 'Draft preview cannot save a booking.' );
	wp_update_post( array( 'ID' => $campaign, 'post_status' => 'publish' ) );
	check_jamhuri( 'publish' === get_post_status( $campaign ), 'The complete campaign can publish without a Tour.' );
	foreach ( array(
		'accommodation_preference' => 'another-lodge',
		'vehicle_preference' => 'not-an-option',
		'children' => 5,
		'child_ages' => array( '18', '2' ),
		'travelers' => '4.2',
	) as $field => $invalid ) {
		check_jamhuri( 422 === capture_jamhuri( array_replace( $payload, array( $field => $invalid ) ) )->get_status(), "Reject invalid $field." );
	}

	$result = capture_jamhuri( $payload + array( 'preferred_date' => '22-11-2026' ) );
	check_jamhuri( 201 === $result->get_status() && $result->get_data()['saved'], 'The published Jamhuri campaign accepts a valid booking after its advertised deadline.' );
	$inquiry_id = (int) substr( $result->get_data()['reference'], 4 );
	check_jamhuri( 'private' === get_post_status( $inquiry_id ), 'Booking is saved privately.' );
	check_jamhuri( 0 === (int) get_post_meta( $inquiry_id, '_hks_inquiry_tour_id', true ), 'The inquiry stores no Tour.' );
	check_jamhuri( JamhuriAmboseli::TRIP_DATES === get_post_meta( $inquiry_id, '_hks_inquiry_fixed_trip_dates', true ), 'Trip dates come from server context.' );
	check_jamhuri( '' === get_post_meta( $inquiry_id, '_hks_inquiry_preferred_date', true ), 'Visitor-supplied dates are ignored.' );
	check_jamhuri( '0, 7' === get_post_meta( $inquiry_id, '_hks_inquiry_child_ages', true ), 'Both ages are retained.' );
	check_jamhuri( 'Kibo Safari Camp' === get_post_meta( $inquiry_id, '_hks_inquiry_accommodation_preference', true ), 'Accommodation is saved as the verified label.' );
	check_jamhuri( 'Private safari' === get_post_meta( $inquiry_id, '_hks_inquiry_vehicle_preference', true ), 'Joining/private preference reaches the private inquiry.' );
	InquiryNotification::send_saved( $inquiry_id );
	$body = $mail[0]['message'] ?? '';
	check_jamhuri( str_contains( $body, JamhuriAmboseli::TRIP_DATES ) && str_contains( $body, '0, 7' ) && str_contains( $body, 'Private safari' ), 'Background email carries the fixed trip dates and preferences.' );

	$retry = array_replace( $payload, array( 'children' => '', 'child_ages' => array(), 'vehicle_preference' => 'joining' ) );
	check_jamhuri( 200 === capture_jamhuri( $retry )->get_status(), 'Revised answers save to the same request.' );
	check_jamhuri( '' === get_post_meta( $inquiry_id, '_hks_inquiry_child_ages', true ), 'Removing the children clears the previous ages.' );

	echo "Jamhuri campaign integration checks passed.\n";
} finally {
	if ( $inquiry_id ) {
		wp_clear_scheduled_hook( InquiryNotification::CRON_HOOK, array( $inquiry_id ) );
		wp_delete_post( $inquiry_id, true );
	}
	wp_update_post( array( 'ID' => $campaign, 'post_status' => 'draft' ) );
}

( new AmboseliCampaign() )->ensure_christmas_draft();
( new AmboseliCampaign() )->update_christmas_departure();
$christmas = (int) get_option( 'hks_christmas_amboseli_campaign' );
check_jamhuri( AmboseliCampaign::is_christmas( $christmas ) && $campaign !== $christmas, 'Christmas has a separate standalone record.' );
check_jamhuri( 'draft' === get_post_status( $christmas ) && '' === get_post_meta( $christmas, 'hks_linked_tour', true ), 'Christmas starts as a separate draft with no linked Tour.' );

$four_day = (int) get_option( 'hks_christmas_amboseli_four_day_campaign' );
$four_day_departure = get_post_meta( $four_day, AmboseliCampaign::DEPARTURE_FIELD, true );
delete_option( 'hks_christmas_amboseli_departure_20261225' );
update_post_meta( $christmas, AmboseliCampaign::DEPARTURE_FIELD, '20261224' );
( new AmboseliCampaign() )->update_christmas_departure();
check_jamhuri( '20261225' === get_post_meta( $christmas, AmboseliCampaign::DEPARTURE_FIELD, true ), 'The one-time revision updates the existing three-day record.' );
check_jamhuri( $four_day_departure === get_post_meta( $four_day, AmboseliCampaign::DEPARTURE_FIELD, true ), 'The date revision leaves the four-day offer alone.' );
update_post_meta( $christmas, AmboseliCampaign::DEPARTURE_FIELD, '20261226' );
( new AmboseliCampaign() )->update_christmas_departure();
check_jamhuri( '20261226' === get_post_meta( $christmas, AmboseliCampaign::DEPARTURE_FIELD, true ), 'Later editor changes survive repeated administrator visits.' );
update_post_meta( $christmas, AmboseliCampaign::DEPARTURE_FIELD, '20261225' );

$departure = get_post_meta( $christmas, AmboseliCampaign::DEPARTURE_FIELD, true );
$deadline = get_post_meta( $christmas, AmboseliCampaign::DEADLINE_FIELD, true );
$price = get_post_meta( $christmas, 'hks_campaign_from_price_ksh', true );
check_jamhuri( '25–27 December 2026' === AmboseliCampaign::configuration( $christmas )['dates_label'], 'The draft has the revised Christmas trip dates.' );
check_jamhuri( '2026-12-20' === AmboseliCampaign::configuration( $christmas )['deadline']->format( 'Y-m-d' ), 'The draft has the confirmed deadline.' );
check_jamhuri( 44500 === (int) $price, 'The draft has the confirmed Christmas starting price.' );
$test_date = '2026-12-21';
$inquiry_id = 0;
$mail = array();

try {
	update_field( 'field_' . AmboseliCampaign::DEPARTURE_FIELD, '', $christmas );
	wp_update_post( array( 'ID' => $christmas, 'post_status' => 'publish' ) );
	check_jamhuri( 'draft' === get_post_status( $christmas ), 'Publication is blocked when a fixed departure is missing.' );

	update_field( 'field_' . AmboseliCampaign::DEPARTURE_FIELD, '20261225', $christmas );
	update_field( 'field_' . AmboseliCampaign::DEADLINE_FIELD, '20261226', $christmas );
	wp_update_post( array( 'ID' => $christmas, 'post_status' => 'publish' ) );
	check_jamhuri( 'draft' === get_post_status( $christmas ), 'A deadline after departure blocks publication.' );

	update_field( 'field_' . AmboseliCampaign::DEADLINE_FIELD, $deadline, $christmas );
	update_field( 'field_hks_campaign_from_price', 47100, $christmas );
	wp_update_post( array( 'ID' => $christmas, 'post_status' => 'publish' ) );
	check_jamhuri( 'publish' === get_post_status( $christmas ), 'Christmas can publish with its own dates and no Tour.' );
	check_jamhuri( 44500 === (int) get_post_meta( $campaign, 'hks_campaign_from_price_ksh', true ), 'Christmas price edits leave the Jamhuri price alone.' );

	$christmas_payload = array_replace(
		$payload,
		array(
			'campaign_id' => $christmas,
			'form_token' => FormToken::issue( 0, $christmas ),
			'request_key' => wp_generate_uuid4(),
			'preferred_date' => '11-12-2026',
		)
	);
	$result = capture_jamhuri( $christmas_payload );
	check_jamhuri( 201 === $result->get_status() && $result->get_data()['saved'], 'The published Christmas campaign accepts a booking after its advertised deadline.' );
	check_jamhuri( 'Christmas Amboseli Safari' === $result->get_data()['package_label'], 'Christmas requests return their own package label.' );
	$inquiry_id = (int) substr( $result->get_data()['reference'], 4 );
	check_jamhuri( $christmas === (int) get_post_meta( $inquiry_id, '_hks_inquiry_campaign_id', true ), 'The request belongs to Christmas.' );
	check_jamhuri( '25–27 December 2026' === get_post_meta( $inquiry_id, '_hks_inquiry_fixed_trip_dates', true ), 'The server records the revised Christmas dates instead of a posted preference.' );
	check_jamhuri( 'Kibo Safari Camp' === get_post_meta( $inquiry_id, '_hks_inquiry_accommodation_preference', true ), 'Christmas records the same accommodation choices.' );
	InquiryNotification::send_saved( $inquiry_id );
	$body = $mail[0]['message'] ?? '';
	check_jamhuri( str_contains( $body, 'Christmas Amboseli Safari' ) && str_contains( $body, '25–27 December 2026' ), 'The background email names the Christmas package and revised dates.' );
	echo "Christmas Amboseli integration checks passed.\n";
} finally {
	if ( $inquiry_id ) {
		wp_clear_scheduled_hook( InquiryNotification::CRON_HOOK, array( $inquiry_id ) );
		wp_delete_post( $inquiry_id, true );
	}
	wp_update_post( array( 'ID' => $christmas, 'post_status' => 'draft' ) );
	update_field( 'field_' . AmboseliCampaign::DEPARTURE_FIELD, $departure, $christmas );
	update_field( 'field_' . AmboseliCampaign::DEADLINE_FIELD, $deadline, $christmas );
	update_field( 'field_hks_campaign_from_price', $price, $christmas );
}

( new AmboseliCampaign() )->ensure_new_years_draft();
$new_years = (int) get_option( 'hks_new_years_amboseli_campaign' );
$offer = AmboseliCampaign::configuration( $new_years );
check_jamhuri( AmboseliCampaign::is_new_years( $new_years ) && ! in_array( $new_years, array( $campaign, $christmas ), true ), 'New Year’s has its own standalone record.' );
check_jamhuri( 'draft' === get_post_status( $new_years ) && '' === get_post_meta( $new_years, 'hks_linked_tour', true ), 'New Year’s starts as a draft with no linked Tour.' );
check_jamhuri( '1–3 January 2027' === $offer['dates_label'] && '2026-12-28' === $offer['deadline']->format( 'Y-m-d' ), 'New Year’s has the confirmed dates and deadline across the year boundary.' );
check_jamhuri( 44500 === (int) get_post_meta( $new_years, 'hks_campaign_from_price_ksh', true ), 'New Year’s starts at KSh 44,500.' );
$date_group = acf_get_valid_field_group( AmboseliCampaign::date_fields() );
check_jamhuri( acf_get_field_group_visibility( $date_group, array( 'post_id' => $new_years ) ), 'New Year’s editors can set the departure and deadline.' );
check_jamhuri( acf_get_field_group_visibility( $date_group, array( 'post_id' => $christmas ) ), 'Christmas editors can still set the departure and deadline.' );
check_jamhuri( ! acf_get_field_group_visibility( $date_group, array( 'post_id' => $campaign ) ), 'Jamhuri keeps its existing fixed dates.' );
$inquiry_id = 0;
$mail = array();

try {
	wp_update_post( array( 'ID' => $new_years, 'post_status' => 'publish' ) );
	check_jamhuri( 'publish' === get_post_status( $new_years ), 'New Year’s can publish independently.' );
	$new_years_payload = array_replace(
		$payload,
		array(
			'campaign_id' => $new_years,
			'form_token' => FormToken::issue( 0, $new_years ),
			'request_key' => wp_generate_uuid4(),
			'accommodation_preference' => 'help_me_choose',
		)
	);
	$test_date = '2026-12-29';
	$result = capture_jamhuri( $new_years_payload );
	check_jamhuri( 201 === $result->get_status() && $result->get_data()['saved'], 'The published New Year’s campaign accepts a booking after its advertised deadline.' );
	$inquiry_id = (int) substr( $result->get_data()['reference'], 4 );
	check_jamhuri( $new_years === (int) get_post_meta( $inquiry_id, '_hks_inquiry_campaign_id', true ), 'New Year’s requests are attributed to their own campaign.' );
	check_jamhuri( '1–3 January 2027' === get_post_meta( $inquiry_id, '_hks_inquiry_fixed_trip_dates', true ), 'The stored request has the January trip dates.' );
	check_jamhuri( 'Help me choose' === get_post_meta( $inquiry_id, '_hks_inquiry_accommodation_preference', true ), 'The saved request stores the readable accommodation preference.' );
	InquiryNotification::send_saved( $inquiry_id );
	$body = $mail[0]['message'] ?? '';
	check_jamhuri( str_contains( $body, 'New Year’s Amboseli Safari' ) && str_contains( $body, '1–3 January 2027' ), 'The background email names the New Year’s package and dates.' );
	check_jamhuri( str_contains( $body, 'Accommodation preference: Help me choose' ), 'The notification tells the team that the guest wants help choosing a stay.' );
	echo "New Year’s Amboseli integration checks passed.\n";
} finally {
	if ( $inquiry_id ) {
		wp_clear_scheduled_hook( InquiryNotification::CRON_HOOK, array( $inquiry_id ) );
		wp_delete_post( $inquiry_id, true );
	}
	wp_update_post( array( 'ID' => $new_years, 'post_status' => 'draft' ) );
}
