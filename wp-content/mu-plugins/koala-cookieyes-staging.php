<?php
/**
 * Plugin Name: Koala CookieYes Staging QA
 * Description: Installs the separate CookieYes staging banner only on the confirmed U.S. staging site.
 */

defined( 'ABSPATH' ) || exit;

if ( 'staging' !== wp_get_environment_type()
    || 'staging.koalainsulation.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
    return;
}

// Exclude this loader from the staging site's WP Rocket optimizations.
foreach ( array( 'rocket_exclude_js', 'rocket_exclude_defer_js', 'rocket_delay_js_exclusions' ) as $filter ) {
    add_filter( $filter, static function ( $excluded ) {
        $excluded[] = 'cdn-cookieyes.com/client_data/';
        $excluded[] = '/mu-plugins/koala-cookieyes-staging.js';
        $excluded[] = '/mu-plugins/koala-consent-attribution.js';
        $excluded[] = '/beanstalk/assets/location-hero.js';
        $excluded[] = '/beanstalk/assets/service-video.js';
        return array_values( array_unique( $excluded ) );
    } );
}

// Keep form-field population available while persistence follows Analytics consent.
add_filter( 'script_loader_src', static function ( $src, $handle ) {
    if ( 'kgi-attribution' !== $handle ) return $src;
    return 'https://staging.koalainsulation.com/wp-content/mu-plugins/koala-consent-attribution.js?ver=' . filemtime( __DIR__ . '/koala-consent-attribution.js' );
}, PHP_INT_MAX, 2 );

function koala_staging_consent_has( $category ) {
    $cookie = rawurldecode( $_COOKIE['cookieyes-consent'] ?? '' );
    return preg_match( '/(?:^|,)action:yes(?:,|$)/', $cookie )
        && preg_match( '/(?:^|,)' . preg_quote( $category, '/' ) . ':yes(?:,|$)/', $cookie );
}

// HandL's init hook writes personal Set-Cookie headers that must never enter page caches.
// Retain the plugin's integrations; capture only through an uncached, consent-gated POST.
add_action( 'plugins_loaded', static function () {
    remove_action( 'init', 'CaptureUTMs' );
    remove_action( 'wp_enqueue_scripts', 'handl_utm_grabber_enqueue' );
}, PHP_INT_MAX );

add_action( 'rest_api_init', static function () {
    register_rest_route( 'koala-staging-consent/v1', '/handl', array(
        'methods' => 'POST',
        'permission_callback' => static function ( $request ) {
            if ( 'https://staging.koalainsulation.com' !== ( $_SERVER['HTTP_ORIGIN'] ?? '' ) ) {
                return false;
            }
            return 'revoke' === $request->get_param( 'mode' ) || koala_staging_consent_has( 'analytics' );
        },
        'callback' => static function ( $request ) {
            nocache_headers();
            $fields = array( 'utm_source', 'utm_medium', 'utm_term', 'utm_content', 'utm_campaign', 'gclid', 'handl_original_ref', 'handl_landing_page', 'handl_ip', 'handl_ref', 'handl_url', 'email', 'username' );
            if ( 'revoke' === $request->get_param( 'mode' ) ) {
                foreach ( $fields as $field ) {
                    foreach ( array( '', '.staging.koalainsulation.com' ) as $domain ) {
                        setcookie( $field, '', array( 'expires' => 1, 'path' => '/', 'domain' => $domain, 'secure' => true, 'httponly' => true, 'samesite' => 'Lax' ) );
                    }
                }
                return new WP_REST_Response( array( 'revoked' => true ) );
            }
            $url = $request->get_param( 'url' );
            if ( ! is_string( $url ) || 'staging.koalainsulation.com' !== wp_parse_url( $url, PHP_URL_HOST ) ) {
                return new WP_Error( 'invalid_staging_url', 'A staging page URL is required.', array( 'status' => 400 ) );
            }
            if ( ! function_exists( 'CaptureUTMs' ) ) {
                return new WP_Error( 'handl_unavailable', 'HandL is unavailable.', array( 'status' => 503 ) );
            }
            $original_server = $_SERVER;
            $original_get = $_GET;
            try {
                $query = wp_parse_url( $url, PHP_URL_QUERY ) ?: '';
                parse_str( $query, $parameters );
                $_GET = array_intersect_key( $parameters, array_flip( $fields ) );
                $_SERVER['REQUEST_URI'] = ( wp_parse_url( $url, PHP_URL_PATH ) ?: '/' ) . ( $query ? '?' . $query : '' );
                $_SERVER['HTTP_REFERER'] = esc_url_raw( $request->get_param( 'referrer' ) ?: '' );
                CaptureUTMs();
            } finally {
                $_SERVER = $original_server;
                $_GET = $original_get;
            }
            return new WP_REST_Response( array( 'captured' => true ) );
        },
    ) );
} );

// Inject into both cached HTML and the uncached response, after optimization.
$koala_cookieyes_staging_inject = static function ( $html ) {
    $attribution = 'https://staging.koalainsulation.com/wp-content/mu-plugins/koala-consent-attribution.js?ver=' . filemtime( __DIR__ . '/koala-consent-attribution.js' );
    $html = preg_replace( '~https://staging\\.koalainsulation\\.com/(?:wp-content/cache/min/1/)?wp-content/plugins/koala-gravity-integration-main/assets/js/attribution\\.js(?:\\?ver=[^"\\s<>]*)?~', $attribution, $html );
    // Some stored service markup contains an older, literal hero asset version.
    foreach ( array( 'location-hero', 'service-video' ) as $asset ) {
        $path = get_template_directory() . '/beanstalk/assets/' . $asset . '.js';
        if ( is_file( $path ) ) {
            $url = 'https://staging.koalainsulation.com/wp-content/themes/bricks/beanstalk/assets/' . $asset . '.js?ver=' . filemtime( $path );
            $html = preg_replace( '~https://staging\.koalainsulation\.com/(?:wp-content/cache/min/1/)?wp-content/themes/bricks/beanstalk/assets/' . $asset . '\.js(?:\?ver=[^"\s<>]*)?~', $url, $html );
        }
    }
    if ( strpos( $html, 'koalaConsent.allowHotjar()' ) === false ) {
        $html = preg_replace( '/window\.koalaLoadHotjar\s*=\s*function\s*\(\s*\)\s*\{/', '$0 if (!window.koalaConsent.allowHotjar()) return; ', $html );
    }
    // Cached HTML may already contain the old bridge tag; refresh its version too.
    $bridge_version = filemtime( __DIR__ . '/koala-cookieyes-staging.js' );
    $html = preg_replace( '~(https://staging\\.koalainsulation\\.com/(?:ca/)?wp-content/mu-plugins/koala-cookieyes-staging\\.js)(?:\\?ver=[^"\\s<>]*)?~', '$1?ver=' . $bridge_version, $html );
    if ( ! preg_match( '/<head\b[^>]*>/i', $html ) || strpos( $html, 'id="cookieyes"' ) !== false ) {
        return $html;
    }
    $version = filemtime( __DIR__ . '/koala-cookieyes-staging.js' );
    $loader = "\n" . '<script id="koala-staging-consent" data-cfasync="false" data-no-minify="1" data-no-defer="1" data-rocket-exclude="true" src="https://staging.koalainsulation.com/wp-content/mu-plugins/koala-cookieyes-staging.js?ver=' . $version . '"></script>' . "\n";
    $loader .= '<script id="cookieyes" type="text/javascript" data-cfasync="false" data-no-minify="1" data-no-defer="1" data-rocket-exclude="true" src="https://cdn-cookieyes.com/client_data/c18e2e2815c517f0e970d51ed5b8147a/script.js"></script>' . "\n";
    return preg_replace_callback( '/<head\b[^>]*>/i', static function ( $match ) use ( $loader ) {
        return $match[0] . $loader;
    }, $html, 1 );
};
add_filter( 'rocket_buffer', $koala_cookieyes_staging_inject, PHP_INT_MAX );

// The outer buffer also handles pages WP Rocket does not cache.
add_action( 'template_redirect', static function () use ( $koala_cookieyes_staging_inject ) {
    if ( is_admin() || is_feed() || is_robots() || is_trackback()
        || 'staging.koalainsulation.com' !== strtolower( explode( ':', $_SERVER['HTTP_HOST'] ?? '' )[0] ) ) {
        return;
    }
    ob_start( $koala_cookieyes_staging_inject );
}, -9999 );
