<?php
// No database, HTTP, mail or form submissions: check the staging-only guard boundaries.
$mode=$argv[1] ?? 'production';
define('ABSPATH','/var/www/'.($mode==='canada'?'staging.ca.koalainsulation.com':'staging.koalainsulation.com').'/htdocs/');
$hooks=[];
function wp_get_environment_type(){global $mode;return $mode==='production'?'production':'staging';}
function home_url(){global $mode;return $mode==='production'?'https://koalainsulation.com':($mode==='canada'?'https://staging.koalainsulation.com/ca':'https://staging.koalainsulation.com');}
function wp_parse_url($u,$part){return parse_url($u,$part);}
function add_action($name,...$args){$GLOBALS['hooks'][]=$name;}
function add_filter($name,...$args){$GLOBALS['hooks'][]=$name;}
foreach(['koala-cookieyes-staging.php','koala-staging-measurement.php','koala-staging-consent-delivery.php'] as $file) {
    $before=count($hooks);
    require dirname(__DIR__,2).'/wp-content/mu-plugins/'.$file;
    if($mode==='canada' && $file==='koala-staging-consent-delivery.php' && count($hooks)!==$before) throw new RuntimeException('US delivery hooks activated on Canada.');
}
if($mode==='production' && $hooks)throw new RuntimeException('Staging plugins must not install hooks on production.');
if($mode==='staging' && !in_array('pre_http_request',$hooks,true))throw new RuntimeException('Staging delivery isolation must remain installed.');
echo "Staging guard boundary passed: $mode\n";
