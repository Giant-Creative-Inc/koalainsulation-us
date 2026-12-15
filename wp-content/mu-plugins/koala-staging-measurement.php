<?php
/**
 * Plugin Name: Koala Staging Measurement Isolation
 * Description: Staging-only analytics destination and blocked external lead delivery. Never deploy to production.
 */
defined('ABSPATH') || exit;
if (wp_get_environment_type() !== 'staging'
    || wp_parse_url(home_url(), PHP_URL_HOST) !== 'staging.koalainsulation.com'
    || !in_array(rtrim(ABSPATH, '/'), array('/var/www/staging.koalainsulation.com/htdocs', '/var/www/staging.ca.koalainsulation.com/htdocs'), true)) return;

// Keep existing consent bridge, forms and navigation; suppress mixed legacy tracking.
add_action('wp_loaded', static function () {
    remove_action('wp_head', 'output_custom_or_default_gtm_head', 1);
    remove_action('wp_body_open', 'output_custom_or_default_gtm_body');
    remove_action('wp_footer', 'output_custom_or_default_gtm_body');
    remove_action('template_redirect', 'kgi_maybe_process_queued_entry_now');
    remove_action('kgi_process_quote_entry', 'kgi_process_quote_entry_job');
    foreach (array_merge(function_exists('kgi_get_all_quote_form_ids') ? kgi_get_all_quote_form_ids() : array(), array(1,3,12,13)) as $id) {
        remove_action('gform_after_submission_' . $id, 'kgi_handle_quote_form_submission', 10);
        remove_action('gform_after_submission_' . $id, 'kgi_handle_fixed_location_form_submission', 10);
    }
});
add_filter('gform_disable_notification', '__return_true', PHP_INT_MAX);
add_filter('gform_addon_pre_process_feeds', '__return_empty_array', PHP_INT_MAX);
add_filter('pre_wp_mail', '__return_true', PHP_INT_MAX);
// Fail closed, including asynchronous requests. Only bot verification and read-only
// location lookups may leave staging. No payload or credentials are logged.
add_filter('pre_http_request', static function ($pre, $args, $url) {
    $host = strtolower(wp_parse_url($url, PHP_URL_HOST) ?: '');
    if ($host === 'challenges.cloudflare.com' && wp_parse_url($url, PHP_URL_PATH) === '/turnstile/v0/siteverify') return $pre;
    if (strtoupper($args['method'] ?? 'GET') === 'GET' && in_array($host, array('www.zipcodeapi.com','zipcodeapi.com'), true)) return $pre;
    return new WP_Error('koala_staging_delivery_isolated', 'Outbound delivery is disabled on consent-test staging.');
}, PHP_INT_MAX, 3);
add_filter('pre_schedule_event', static function ($pre, $event) {
    return str_contains($event->hook ?? '', 'kgi_') ? false : $pre;
}, PHP_INT_MAX, 2);
add_filter('gform_entry_post_save', static function ($entry) {
    gform_update_meta((int)$entry['id'], 'koala_staging_isolated', 'yes');
    gform_update_meta((int)$entry['id'], 'kgi_submission_status', 'staging_isolated_no_delivery');
    return $entry;
}, PHP_INT_MAX);

// A conversion is eligible only for a genuine saved entry with its existing
// signed confirmation. Atomic per-entry claiming prevents reload duplicates.
add_action('rest_api_init', static function () {
    register_rest_route('koala-staging-measurement/v1', '/conversion', array(
        'methods' => 'POST',
        'permission_callback' => static function () { return ($_SERVER['HTTP_ORIGIN'] ?? '') === 'https://staging.koalainsulation.com'; },
        'callback' => static function ($request) {
            nocache_headers();
            $id = absint($request->get_param('entry'));
            $sig = (string)$request->get_param('signature');
            if (!$id || !function_exists('kgi_sign_entry_id') || !hash_equals(kgi_sign_entry_id($id), $sig)
                || gform_get_meta($id, 'koala_staging_isolated') !== 'yes') {
                return new WP_Error('invalid_test_conversion', 'A signed isolated submission is required.', array('status'=>403));
            }
            $entry = GFAPI::get_entry($id);
            if (is_wp_error($entry) || ($entry['status'] ?? '') !== 'active') return new WP_Error('invalid_test_entry', 'No successful entry.', array('status'=>403));
            $claimed = add_option('koala_staging_conversion_' . $id, time(), '', false);
            return new WP_REST_Response(array('eligible'=>(bool)$claimed, 'form_id'=>(int)$entry['form_id'], 'event_id'=>hash('sha256', home_url() . ':' . $id)));
        },
    ));
});

function koala_measurement_transform($html) {
    if (!preg_match('/<head\b/i', $html)) return $html;
    $html = preg_replace_callback('~<script\b[^>]*>.*?</script>~is', static function ($m) {
        if (preg_match('~koalaLocationHeadMarkup|googletagmanager\.com|_gtg_pilot|gtag\([\s\x27\x22]*config~i', $m[0])) return '';
        return $m[0];
    }, $html);
    $html = preg_replace('~<noscript\b[^>]*>(?:(?!</noscript>).)*googletagmanager\.com.*?</noscript>~is', '', $html);
    $html = preg_replace('~(koala-staging-measurement\.js)\?ver=[^"\s<>]+~', '$1?ver='.filemtime(__DIR__.'/koala-staging-measurement.js'), $html);
    if (str_contains($html, 'id="koala-staging-measurement"')) return $html;
    $base = rtrim(home_url(), '/');
    $loader = '<script id="koala-staging-measurement" data-cookieyes="ignore" data-cfasync="false" data-rocket-exclude="true" data-no-minify="1" data-no-defer="1" src="'.$base.'/wp-content/mu-plugins/koala-staging-measurement.js?ver='.filemtime(__DIR__.'/koala-staging-measurement.js').'"></script>';
    if (preg_match('~<script\b[^>]*id=[\x22\x27]cookieyes[\x22\x27]~i', $html)) {
        return preg_replace('~(?=<script\b[^>]*id=[\x22\x27]cookieyes[\x22\x27])~i', $loader, $html, 1);
    }
    return preg_replace('~</head>~i', $loader.'</head>', $html, 1);
}
add_filter('rocket_buffer', 'koala_measurement_transform', PHP_INT_MAX);
add_action('template_redirect', static function () {
    if (is_admin() || is_feed() || strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]) !== 'staging.koalainsulation.com') return;
    if (isset($_GET['kgi_entry'])) { nocache_headers(); if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true); }
    ob_start('koala_measurement_transform');
}, -10000);
foreach (array('rocket_exclude_js','rocket_exclude_defer_js','rocket_delay_js_exclusions') as $filter) {
    add_filter($filter, static function ($items) { $items[]='/mu-plugins/koala-staging-measurement.js'; return $items; });
}
