<?php
/**
 * SERV booking trial for the two DFW staging location route trees.
 *
 * @package Koala_Beanstalk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Resolve only the two explicit location path prefixes, including their subpages. */
function koala_beanstalk_serv_booking_location_id(): int {
	if ( ! preg_match( '~^/(dallas|greater-fort-worth)(?:/|\?|$)~', (string) ( $_SERVER['REQUEST_URI'] ?? '' ), $matches ) ) {
		return 0;
	}
	return 'dallas' === $matches[1] ? 4969 : 4972;
}

/** Require the staging origin, a scoped location route and explicit activation. */
function koala_beanstalk_serv_booking_enabled(): bool {
	$id = koala_beanstalk_serv_booking_location_id();
	if ( ! $id ) {
		return false;
	}
	if ( 'https://staging.koalainsulation.com' !== rtrim( home_url(), '/' )
	|| 'staging' !== wp_get_environment_type()
	|| ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() )
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Exclude builder requests.
	|| isset( $_GET['bricks'] ) ) {
		return false;
	}
	$ids = get_option( 'koala_serv_booking_location_ids', array() );
	return is_array( $ids ) && in_array( $id, array_map( 'intval', $ids ), true );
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
	add_filter( 'rocket_delay_js_exclusions', 'koala_beanstalk_serv_booking_keep_controller_ready' );
	add_filter( 'rocket_exclude_defer_js', 'koala_beanstalk_serv_booking_keep_controller_ready' );
	add_action( 'wp_footer', 'koala_beanstalk_serv_booking_output', 4 );
	add_filter( 'bricks/element/render', 'koala_beanstalk_serv_booking_bricks_element', 30, 2 );
	add_filter( 'bricks/element/settings', 'koala_beanstalk_serv_booking_bricks_settings', 30, 2 );
	add_filter( 'bricks/element/set_root_attributes', 'koala_beanstalk_serv_booking_bricks_attributes', 30, 2 );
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
	$phone   = (string) get_post_meta( koala_beanstalk_serv_booking_location_id(), 'location_phone_number', true );
	$sidebar = ! empty( $GLOBALS['koala_serv_has_sidebar'] );
	return '<div class="koala-serv-booking" data-serv-renderer="bricks" data-serv-mode="' . ( $sidebar ? 'sidebar' : 'popup' ) . '"' . ( $sidebar ? ' data-location-sidebar' : '' ) . ' data-serv-booking>'
	. '<button type="button" class="koala-serv-booking__trigger" data-sidebar-open aria-controls="koala-location-estimate" aria-expanded="false">Get a FREE Quote</button>'
	. '<dialog id="koala-location-estimate" class="koala-serv-booking__panel" data-serv-dialog aria-label="Get a free insulation quote">'
	. '<button type="button" class="koala-serv-booking__close" data-estimate-close aria-label="Close quote form">&times;</button>'
	. '<div class="koala-serv-booking__content"><p data-serv-status role="status">Loading booking options…</p>'
	. '<express-booking-widget friendly-id="koala-insulation-of-dallas-greater-fort-worth" api-base="https://dfwbook.koalainsulation.com/"></express-booking-widget>'
	. '<noscript>Please enable JavaScript or call us to arrange your free quote.</noscript></div>'
	. ( $phone ? '<a class="koala-serv-booking__phone" href="tel:' . esc_attr( preg_replace( '/[^+0-9]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '' )
	. '</dialog></div>';
}

/** Output the escaped booking shell outside the page layout. */
function koala_beanstalk_serv_booking_output(): void {
	echo koala_beanstalk_render_serv_booking(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer; vendor component contains no visitor data.
}

/**
 * Suppress existing form surfaces without editing shared Bricks templates.
 *
 * @param bool   $render Whether the element would render.
 * @param object $element Bricks element.
 */
function koala_beanstalk_serv_booking_bricks_element( bool $render, $element ): bool {
	if ( ! $render || ! koala_beanstalk_serv_booking_enabled() ) {
		return $render;
	}
	$id      = $element->id ?? '';
	$classes = preg_split( '/\s+/', trim( (string) ( $element->settings['_cssClasses'] ?? '' ) ) );
	if ( 'ptegrr' === $id || in_array( 'side-bar-form', $classes, true ) ) {
		$GLOBALS['koala_serv_has_sidebar'] = true;
		return false;
	}
	if ( 'ajpvom' === $id || in_array( 'location-get-a-quote-button-wrap', $classes, true ) ) {
		return false;
	}
	return $render;
}

/**
 * Route only the estimate-popup interaction to the persistent SERV dialog.
 *
 * @param array  $settings Saved element settings.
 * @param object $element Bricks element, unused.
 */
function koala_beanstalk_serv_booking_bricks_settings( array $settings, $element ): array {
	unset( $element );
	if ( ! koala_beanstalk_serv_booking_enabled() ) {
		return $settings;
	}
	$matched      = false;
	$interactions = array();
	foreach ( $settings['_interactions'] ?? array() as $interaction ) {
		if ( 'click' === ( $interaction['trigger'] ?? '' ) && 'show' === ( $interaction['action'] ?? '' )
		&& 'popup' === ( $interaction['target'] ?? '' ) && '4865' === (string) ( $interaction['templateId'] ?? '' ) ) {
			$matched = true;
		} else {
			$interactions[] = $interaction;
		}
	}
	if ( $matched ) {
		$settings['_interactions'] = $interactions;
		$settings['_attributes'][] = array(
			'name'  => 'data-serv-open',
			'value' => '1',
		);
	}
	return $settings;
}

/**
 * Replace interactions already computed by Bricks before its settings filter.
 *
 * @param array  $attributes Root HTML attributes.
 * @param object $element Bricks element.
 */
function koala_beanstalk_serv_booking_bricks_attributes( array $attributes, $element ): array {
	if ( ! koala_beanstalk_serv_booking_enabled() || empty( $attributes['data-interactions'] ) ) {
		return $attributes;
	}
	$interactions = json_decode( html_entity_decode( (string) $attributes['data-interactions'], ENT_QUOTES, 'UTF-8' ), true );
	if ( ! is_array( $interactions ) ) {
		return $attributes;
	}
	$settings = koala_beanstalk_serv_booking_bricks_settings( array( '_interactions' => $interactions ), $element );
	if ( ! empty( $settings['_attributes'] ) ) {
		$attributes['data-serv-open'] = '1';
		if ( empty( $settings['_interactions'] ) ) {
			unset( $attributes['data-interactions'], $attributes['data-interaction-id'] );
		} else {
			$attributes['data-interactions'] = htmlspecialchars( wp_json_encode( $settings['_interactions'] ), ENT_QUOTES, 'UTF-8' );
		}
	}
	return $attributes;
}

/**
 * Bind quote actions before the first click, without delaying behind unrelated scripts.
 *
 * @param array $excluded Existing WP Rocket script exclusions.
 */
function koala_beanstalk_serv_booking_keep_controller_ready( array $excluded ): array {
	if ( koala_beanstalk_serv_booking_enabled() ) {
		$excluded[] = '/beanstalk/assets/location-serv-booking.js';
	}
	return array_values( array_unique( $excluded ) );
}
