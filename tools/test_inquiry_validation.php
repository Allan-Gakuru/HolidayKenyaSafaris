<?php
/** Standalone validation checks with WordPress boundary stubs; never sends mail. */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ );
function __( $value, $domain = '' ) { return $value; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function is_email( $value ) { return filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function sanitize_key( $value ) { return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_date( $format, $timestamp, $timezone ) { return ( new DateTimeImmutable( '2026-09-08T22:30:00Z' ) )->setTimezone( $timezone )->format( $format ); }
class WP_Error {
 public function __construct( public $code, public $message, public $data ) {}
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
require dirname( __DIR__ ) . '/wp-content/plugins/hks-core/src/Conversion/InquiryRepository.php';
$repository = new HolidayKenyaSafaris\Core\Conversion\InquiryRepository();
$method = new ReflectionMethod( $repository, 'validate_values' );
$base = array( 'name' => 'Test Traveller', 'phone' => '0712 345 678', 'email' => 'you@example.com', 'preferred_date' => '15-01-2027', 'travelers' => 2 );
$context = array( 'allowed_questions' => array(), 'campaign_id' => 0, 'destination_label' => '' );
$cases = json_decode( file_get_contents( __DIR__ . '/inquiry-validation-cases.json' ), true );
foreach ( $cases as [ $field, $value, $expected ] ) {
 $result = $method->invoke( $repository, array_replace( $base, array( $field => $value ) ), $context );
 if ( ( ! $result instanceof WP_Error ) !== $expected || ( $result instanceof WP_Error && $result->data['field'] !== $field ) ) {
  throw new RuntimeException( 'Unexpected validation result: ' . $field . ' ' . $value );
 }
}
foreach ( array( 'phone', 'email', 'preferred_date' ) as $field ) {
 $result = $method->invoke( $repository, array_replace( $base, array( $field => array( 'bad input' ) ) ), $context );
 if ( ! $result instanceof WP_Error || $result->data['field'] !== $field ) { throw new RuntimeException( 'Non-string input accepted.' ); }
}
echo 'Server validation: ' . ( count( $cases ) + 3 ) . " boundary checks passed.\n";

// Child details must survive validation even when the Tour enables no extras.
$with_children = $base + array( 'children' => '2', 'child_ages' => array( '0', '17' ) );
$result = $method->invoke( $repository, $with_children, $context );
if ( is_wp_error( $result ) || 2 !== $result['children'] || '0, 17' !== $result['child_ages'] ) {
 throw new RuntimeException( 'Global child details were not validated.' );
}
foreach ( array(
 array( 'children' => 3 ),
 array( 'children' => -1 ),
 array( 'children' => 1.5 ),
 array( 'children' => array( 1 ) ),
 array( 'child_ages' => array( '0' ) ),
 array( 'child_ages' => '0, 17' ),
 array( 'child_ages' => array( '0', '18' ) ),
 array( 'child_ages' => array( '-1', '7' ) ),
 array( 'child_ages' => array( '0', '7.5' ) ),
 array( 'child_ages' => array( '0', array( 7 ) ) ),
 array( 'children' => '', 'child_ages' => array( '7' ) ),
) as $invalid ) {
 $result = $method->invoke( $repository, array_replace( $with_children, $invalid ), $context );
 if ( ! is_wp_error( $result ) || 'children' !== $result->data['field'] ) {
  throw new RuntimeException( 'Invalid child details were accepted: ' . json_encode( $invalid ) );
 }
}
foreach ( array( '', 0 ) as $count ) {
 $result = $method->invoke( $repository, $base + array( 'children' => $count, 'child_ages' => array() ), $context );
 if ( is_wp_error( $result ) || '' !== $result['child_ages'] ) { throw new RuntimeException( 'Optional children must allow blank or zero.' ); }
}
$family_context = $context + array( 'family_intake' => true );
$result = $method->invoke( $repository, $base + array( 'adults' => 2, 'children' => 1, 'child_ages' => array( '17' ) ), $family_context );
if ( is_wp_error( $result ) || 3 !== $result['travelers'] || '17' !== $result['child_ages'] ) {
 throw new RuntimeException( 'Christmas coast should accept teenagers and derive its total.' );
}
$result = $method->invoke( $repository, $base + array( 'adults' => 2 ), $family_context );
if ( is_wp_error( $result ) || 2 !== $result['travelers'] || '' !== $result['children'] ) {
 throw new RuntimeException( 'Christmas coast child count must be optional.' );
}
$split_context = array_replace( $context, array( 'allowed_questions' => array( 'adults_children' ) ) );
$result = $method->invoke( $repository, $with_children + array( 'adults' => 2 ), $split_context );
if ( ! is_wp_error( $result ) || 'travelers' !== $result->data['field'] ) {
 throw new RuntimeException( 'Adult and child counts must still match the total.' );
}
echo "Global child validation: optional counts, age boundaries, malformed inputs and family totals passed.\n";
