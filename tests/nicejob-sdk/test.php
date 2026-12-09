<?php
$hooks = [];
function add_filter($name, $callback) { $GLOBALS['hooks'][$name] = $callback; }
define('ABSPATH', __DIR__);
$plugin = dirname(__DIR__, 2) . '/wp-content/mu-plugins/koala-nicejob-sdk-compat.php';
function check($value, $message) { if (!$value) throw new RuntimeException($message); }
check(file_exists($plugin), 'Site-wide NiceJob SDK compatibility is missing');
require $plugin;
foreach (['rocket_exclude_js', 'rocket_minify_excluded_external_js', 'rocket_exclude_defer_js', 'rocket_delay_js_exclusions'] as $hook) {
    check(isset($hooks[$hook]), 'Missing SDK protection: ' . $hook);
    $result = call_user_func($hooks[$hook], ['existing.js']);
    check(in_array('existing.js', $result, true), 'Existing exclusions must remain');
    check(in_array('cdn.nicejob.co/js/sdk.min.js', $result, true), 'SDK account URL must survive optimization before page queries exist');
    check($result === call_user_func($hooks[$hook], $result), 'SDK exclusion must not accumulate duplicates');
}
check(count($hooks) === 4, 'Compatibility must only change the four SDK optimization exclusions');
echo "PASS: site-wide SDK URL, external minification, defer/delay and preserved exclusions\n";
