/* global kgiData */
/**
 * Attribution capture and hidden-field population.
 *
 * Loaded site-wide (see kgi_enqueue_attribution_capture()). Two jobs:
 *
 *   1. Capture — on the visitor's first page view, snapshot the marketing
 *      attribution available at that moment (UTMs, ad-platform click IDs, the
 *      landing page URL, the referrer, and a timestamp) into a first-party
 *      `kgi_attrib` cookie. This runs on every page so it works even when the
 *      landing page is not the page the form lives on.
 *
 *   2. Fill — on pages that carry one of this plugin's forms, write those
 *      values into the form's mapped hidden fields (kgiData.trackingFieldIds).
 *      AFL current-browser UTMs take priority when available. Otherwise
 *      for campaign params the current page URL wins (last touch) and the
 *      cookie is the fallback (the cookie tracks last touch too); referrer /
 *      landing page always come from the first-touch cookie.
 *
 * Everything is done client-side on purpose: the site serves forms from a
 * full-page cache, so server-side render injection would bake one visitor's
 * values into the shared cached HTML. This script runs in the browser after
 * the cached HTML loads, so each visitor gets their own values.
 */
( function () {
	'use strict';

	var COOKIE_NAME = 'kgi_attrib';
	var COOKIE_DAYS = 90;
	var CTA_STORAGE_KEY = 'kgi_cta';

	function analyticsAllowed() {
		return !!window.koalaConsent && window.koalaConsent.allows( 'analytics' );
	}

	// Tracking payload key => URL query parameter it is read from. Keys not in
	// this map (landing_page, referrer, form_timestamp, service, cta_text,
	// form_id) are derived rather than read from a query parameter.
	var URL_PARAM_KEYS = {
		UtmSource: 'utm_source',
		UtmMedium: 'utm_medium',
		UtmCampaign: 'utm_campaign',
		UtmTerm: 'utm_term',
		UtmContent: 'utm_content',
		gclid: 'gclid',
		gbraid: 'gbraid',
		wbraid: 'wbraid',
		fbclid: 'fbclid',
		msclkid: 'msclkid'
	};

	/**
	 * Reads a cookie value by name.
	 *
	 * @param {string} name
	 * @returns {string} Decoded value, or '' if absent.
	 */
	function getCookie( name ) {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + name + '=([^;]*)' ) );
		return match ? decodeURIComponent( match[ 1 ] ) : '';
	}

	/**
	 * Writes a cookie scoped to the whole site.
	 *
	 * @param {string} name
	 * @param {string} value
	 * @param {number} days Expiry in days.
	 */
	function setCookie( name, value, days ) {
		if ( ! analyticsAllowed() ) return;
		var expires = new Date( Date.now() + days * 864e5 ).toUTCString();
		document.cookie = name + '=' + encodeURIComponent( value ) +
			'; expires=' + expires + '; path=/; SameSite=Lax';
	}

	/**
	 * Returns a URL query parameter from the current page, trimmed.
	 *
	 * @param {string} param
	 * @returns {string}
	 */
	function getQueryParam( param ) {
		try {
			var value = new URLSearchParams( window.location.search ).get( param );
			return value ? value.trim() : '';
		} catch ( e ) {
			return '';
		}
	}

	/**
	 * Reads and parses the stored first-touch attribution cookie.
	 *
	 * @returns {Object} Parsed data, or an empty object if absent/invalid.
	 */
	function getStoredAttribution() {
		if ( ! analyticsAllowed() ) return {};
		var raw = getCookie( COOKIE_NAME );

		if ( ! raw ) {
			return {};
		}

		try {
			var parsed = JSON.parse( raw );
			return parsed && typeof parsed === 'object' ? parsed : {};
		} catch ( e ) {
			return {};
		}
	}

	/**
	 * Captures attribution into the cookie. Runs on every page load.
	 *
	 * Landing page, referrer, and timestamp are *first touch*: written only
	 * once, on the visitor's first page view, and never overwritten — they
	 * describe how the visit began.
	 *
	 * Campaign params (UTMs and ad-platform click IDs) are *last touch*:
	 * whenever one is present in the current URL it is refreshed in the cookie,
	 * even on later page views. This is what keeps a campaign value available
	 * on the form page when the visitor landed on a tagged URL and then
	 * navigated to an untagged one — the classic case where the current-page
	 * URL has no UTM but the form still needs it. Without this, a cookie
	 * created on a first, untagged page view would stay permanently empty and
	 * the hidden fields would never populate (the reported Denver behaviour).
	 *
	 * Only writes the cookie when something actually changed, so an untagged
	 * page view after the cookie exists is a no-op.
	 */
	function captureAttribution() {
		if ( ! analyticsAllowed() ) return;
		var stored = getStoredAttribution();
		var changed = false;

		// First touch: landing page / referrer / timestamp, set once.
		if ( ! getCookie( COOKIE_NAME ) ) {
			stored.landing_page = window.location.href;
			stored.referrer = document.referrer || '';
			stored.ts = new Date().toISOString();
			changed = true;
		}

		// Last touch: refresh any campaign param present in the current URL.
		Object.keys( URL_PARAM_KEYS ).forEach( function ( key ) {
			var value = getQueryParam( URL_PARAM_KEYS[ key ] );

			if ( value && stored[ key ] !== value ) {
				stored[ key ] = value;
				changed = true;
			}
		} );

		if ( changed ) {
			setCookie( COOKIE_NAME, JSON.stringify( stored ), COOKIE_DAYS );
		}
	}

	/**
	 * Remembers the text of a clicked call-to-action for the next form fill.
	 *
	 * Only elements explicitly marked with `data-kgi-cta` are captured, so
	 * incidental link/button clicks don't pollute the value. The attribute's
	 * own value is used as the CTA label when set, otherwise the element's
	 * visible text. Stored in sessionStorage so it survives the navigation to
	 * a form on another page but not a new browsing session.
	 */
	function bindCtaCapture() {
		document.addEventListener( 'click', function ( event ) {
			var target = event.target;

			if ( ! target || ! target.closest ) {
				return;
			}

			var cta = target.closest( '[data-kgi-cta]' );

			if ( ! cta ) {
				return;
			}

			var label = cta.getAttribute( 'data-kgi-cta' ) || ( cta.textContent || '' ).trim();

			if ( label ) {
				try {
					window.sessionStorage.setItem( CTA_STORAGE_KEY, label.slice( 0, 250 ) );
				} catch ( e ) {
					// sessionStorage unavailable (private mode / disabled) — ignore.
				}
			}
		}, true );
	}

	/**
	 * Resolves the "service" value from page context.
	 *
	 * A page declares its service with `<body data-kgi-service="...">` or
	 * `<meta name="kgi-service" content="...">`. No URL-path fallback: on this
	 * site the first path segment is the franchise location slug, not a
	 * service, so guessing from the path would mislabel the field.
	 *
	 * @returns {string}
	 */
	function resolveService() {
		var fromBody = document.body ? ( document.body.getAttribute( 'data-kgi-service' ) || '' ) : '';

		if ( fromBody ) {
			return fromBody.trim();
		}

		var meta = document.querySelector( 'meta[name="kgi-service"]' );

		return meta && meta.content ? meta.content.trim() : '';
	}

	/**
	 * Resolves the CTA text: a clicked, remembered CTA first, then a page-level
	 * `<body data-kgi-cta="...">` default.
	 *
	 * @returns {string}
	 */
	function resolveCtaText() {
		var stored = '';

		try {
			stored = window.sessionStorage.getItem( CTA_STORAGE_KEY ) || '';
		} catch ( e ) {
			stored = '';
		}

		if ( stored ) {
			return stored;
		}

		return document.body ? ( document.body.getAttribute( 'data-kgi-cta' ) || '' ).trim() : '';
	}

	/**
	 * Reads a UTM from AFL's current-browser last-touch attribution.
	 *
	 * Do not infer AFL success from a nonempty hidden input: shared cached
	 * HTML can contain another visitor's values. AFL dispatches
	 * afl_wc_utm_event_attribution_set after this browser's data is ready.
	 *
	 * @param {string} key Tracking payload key.
	 * @returns {string} AFL value, or empty so Koala can provide the fallback.
	 */
	function getAflUtmValue( key ) {
		var param = URL_PARAM_KEYS[ key ];
		var afl = window.afl_wc_utm_public;

		if ( ! param || param.indexOf( 'utm_' ) !== 0 || ! afl ||
			! afl.attribution || String( afl.attribution.status ) !== '1' ) {
			return '';
		}

		var lastTouch = afl.attribution.utm_last_touch;
		var value = lastTouch && lastTouch[ param ];

		return typeof value === 'string' ? value.trim() : '';
	}

	/**
	 * Computes the value for a single tracking key.
	 *
	 * @param {string} key    Tracking payload key.
	 * @param {Object} stored First-touch cookie data.
	 * @param {string|number} formId
	 * @returns {string}
	 */
	function resolveValue( key, stored, formId ) {
		if ( URL_PARAM_KEYS.hasOwnProperty( key ) ) {
			// AFL UTMs win; otherwise use the current URL, then Koala capture.
			return getAflUtmValue( key ) || getQueryParam( URL_PARAM_KEYS[ key ] ) || ( stored[ key ] || '' );
		}

		switch ( key ) {
			case 'landing_page':
				return stored.landing_page || window.location.href;
			case 'referrer':
				return stored.referrer || document.referrer || '';
			case 'form_timestamp':
				return new Date().toISOString();
			case 'service':
				return resolveService();
			case 'cta_text':
				return resolveCtaText();
			default:
				return '';
		}
	}

	/**
	 * Fills every mapped tracking hidden field on every form present.
	 *
	 * Reads kgiData.trackingFieldIds (form ID => { trackingKey => GF field ID })
	 * localized on form pages. Always resolve from current-browser AFL or
	 * Koala capture, including empty values, to replace stale cached markup.
	 * Walk every instance because a form may also appear in a popup.
	 */
	function fillForms() {
		if ( typeof kgiData === 'undefined' || ! kgiData || ! kgiData.trackingFieldIds ) {
			return;
		}

		var stored = getStoredAttribution();
		var trackingFieldIds = kgiData.trackingFieldIds;

		Object.keys( trackingFieldIds ).forEach( function ( formId ) {
			var fieldMap = trackingFieldIds[ formId ];

			document.querySelectorAll( '#gform_' + formId ).forEach( function ( form ) {
				Object.keys( fieldMap ).forEach( function ( key ) {
					var fieldId = fieldMap[ key ];
					var input = form.querySelector( 'input[name="input_' + fieldId + '"]' );

					if ( ! input ) {
						return;
					}

					var value = resolveValue( key, stored, formId );

					input.value = value;
				} );
			} );
		} );
	}

	/**
	 * Runs a callback once the DOM is ready.
	 *
	 * @param {Function} fn
	 */
	function onReady( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	captureAttribution();
	document.addEventListener( 'cookieyes_consent_update', function () {
		if ( analyticsAllowed() ) captureAttribution();
		else document.cookie = COOKIE_NAME + '=; path=/; max-age=0; Secure; SameSite=Lax';
		fillForms();
	} );
	bindCtaCapture();
	onReady( fillForms );
	document.addEventListener( 'afl_wc_utm_event_attribution_set', fillForms );
	document.addEventListener( 'gform/post_render', fillForms );
	document.addEventListener( 'submit', fillForms, true );
	window.addEventListener( 'pageshow', fillForms );

	// Re-fill after Gravity Forms rebuilds the DOM on multi-page or AJAX forms.
	// gform_post_render is a jQuery-triggered event, so bind it via jQuery when
	// present (it always is on a page with a Gravity Form).
	if ( window.jQuery ) {
		window.jQuery( document ).on( 'gform_post_render', fillForms );
	}
} )();
