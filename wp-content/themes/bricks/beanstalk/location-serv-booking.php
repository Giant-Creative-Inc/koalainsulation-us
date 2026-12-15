<?php
/**
 * Bounded SERV booking trial for the two DFW staging location pages.
 *
 * @package Koala_Beanstalk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Require both the staging origin and an explicit location activation. */
function koala_beanstalk_serv_booking_enabled(): bool {
	if ( 'https://staging.koalainsulation.com' !== rtrim( home_url(), '/' )
		|| 'staging' !== wp_get_environment_type()
		|| ! is_singular( 'location' )
		|| ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() )
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Exclude builder requests.
		|| isset( $_GET['bricks'] ) ) {
		return false;
	}
	$ids = get_option( 'koala_serv_booking_location_ids', array() );
	$id  = (int) get_queried_object_id();
	return is_array( $ids ) && in_array( $id, array( 4969, 4972 ), true ) && in_array( $id, array_map( 'intval', $ids ), true );
}

/** Replace the two native form surfaces before assets and body are rendered. */
function koala_beanstalk_configure_serv_booking(): void {
	if ( ! koala_beanstalk_serv_booking_enabled() ) {
		return;
	}
	remove_action( 'wp_body_open', 'koala_beanstalk_sidebar_preview_output', 5 );
	remove_action( 'wp_footer', 'koala_beanstalk_sidebar_preview_output', 5 );
	remove_action( 'wp_footer', 'koala_beanstalk_location_estimate_output', 6 );
	remove_action( 'wp_enqueue_scripts', 'koala_beanstalk_sidebar_assets', 1001 );
	remove_action( 'wp_enqueue_scripts', 'koala_beanstalk_location_estimate_assets', 1002 );
	add_action( 'wp_enqueue_scripts', 'koala_beanstalk_serv_booking_assets', 1003 );
	add_action( 'wp_body_open', 'koala_beanstalk_serv_booking_output', 5 );
}
add_action( 'wp', 'koala_beanstalk_configure_serv_booking' );

/** Keep vendor code isolated to the activated pages. */
function koala_beanstalk_serv_booking_assets(): void {
	foreach ( array( 'css', 'js' ) as $extension ) {
		$file = '/beanstalk/assets/location-serv-booking.' . $extension;
		$url  = get_template_directory_uri() . $file;
		$ver  = (string) filemtime( __DIR__ . '/assets/location-serv-booking.' . $extension );
		if ( 'css' === $extension ) {
			wp_enqueue_style( 'koala-serv-booking', $url, array(), $ver );
		} else {
			wp_enqueue_script( 'koala-serv-booking', $url, array(), $ver, true );
		}
	}
}

/** One persistent component: a nonmodal desktop panel or native modal popup. */
function koala_beanstalk_render_serv_booking(): string {
	$phone = (string) get_post_meta( get_queried_object_id(), 'location_phone_number', true );
	return '<div class="koala-serv-booking" data-location-sidebar data-serv-booking>'
	. '<button type="button" class="koala-serv-booking__trigger" data-sidebar-open aria-controls="koala-location-estimate" aria-expanded="false">Get a FREE Quote</button>'
	. '<dialog id="koala-location-estimate" class="koala-serv-booking__panel" data-serv-dialog aria-labelledby="koala-serv-title">'
	. '<div class="koala-serv-booking__heading"><h2 id="koala-serv-title">Talk to Our Insulation Experts Today.</h2><button type="button" data-estimate-close aria-label="Close quote form">&times;</button></div>'
	. ( $phone ? '<a class="koala-serv-booking__phone" href="tel:' . esc_attr( preg_replace( '/[^+0-9]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '' )
	. '<div class="koala-serv-booking__content"><p data-serv-status role="status">Loading booking options…</p>'
	. '<express-booking-widget friendly-id="koala-insulation-of-dallas-greater-fort-worth" api-base="https://dfwbook.koalainsulation.com/"></express-booking-widget>'
	. '<noscript>Please enable JavaScript or call us to arrange your free quote.</noscript></div></dialog></div>';
}

/** Output the escaped booking shell outside the page layout. */
function koala_beanstalk_serv_booking_output(): void {
	echo koala_beanstalk_render_serv_booking(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer; vendor component contains no visitor data.
}
