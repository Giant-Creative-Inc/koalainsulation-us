<?php
/**
 * Plugin Name: Koala NiceJob SDK Compatibility
 * Description: Preserve NiceJob's original SDK URL wherever an existing widget loads it.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * NiceJob reads its company ID from its own script URL. External minification
 * strips that query and breaks initialization. Do not depend on a page query:
 * Rocket can collect exclusions before WordPress resolves the requested page.
 */
function koala_nicejob_sdk_optimization_exclusions($excluded)
{
    $sdk = 'cdn.nicejob.co/js/sdk.min.js';
    if (!in_array($sdk, $excluded, true)) {
        $excluded[] = $sdk;
    }
    return $excluded;
}
add_filter('rocket_exclude_js', 'koala_nicejob_sdk_optimization_exclusions');
add_filter('rocket_minify_excluded_external_js', 'koala_nicejob_sdk_optimization_exclusions');
add_filter('rocket_exclude_defer_js', 'koala_nicejob_sdk_optimization_exclusions');
add_filter('rocket_delay_js_exclusions', 'koala_nicejob_sdk_optimization_exclusions');
