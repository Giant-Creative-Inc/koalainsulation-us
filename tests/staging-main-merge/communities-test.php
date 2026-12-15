<?php
// Exercise the merged homepage ordering and preserve staging's linked service grid.
define('ABSPATH', '/');
function add_action(...$args) {}
function add_filter(...$args) {}
function get_the_ID() { return 4972; }
function get_post_meta($id, $key, $single=true) {
    if ($key === 'linked_resource') return $id === 2;
    if ($key === 'resource_link') return 'https://example.test/gilbert';
    return ['show_location_areas_serviced'=>1,'local_cities'=>[1,2,3]][$key] ?? '';
}
function get_post_status($id) { return 'publish'; }
function get_the_title($id) { return [1=>'PHOENIX',2=>'Gilbert',3=>'COOKEVILLE'][$id]; }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_url($s) { return htmlspecialchars($s, ENT_QUOTES); }
function wpautop($s) { return $s; }
function wp_kses_post($s) { return $s; }
function koala_beanstalk_render_location_hero_quote($args) { return ''; }
require $argv[1] ?? dirname(__DIR__,2).'/wp-content/themes/bricks/beanstalk/location-community.php';
$html=koala_beanstalk_render_location_community(['section'=>'communities']);
if (!str_contains($html,'<li>Cookeville</li><li>Gilbert</li><li>Phoenix</li>')) throw new RuntimeException('Location communities must be alphabetical while retaining case normalization.');
if (!function_exists('koala_beanstalk_location_communities_list')) throw new RuntimeException('Staging service pages still need the shared communities renderer.');
if (!function_exists('koala_beanstalk_location_review_content')) throw new RuntimeException('Staging service pages still need their location review renderer.');
$grid=koala_beanstalk_location_communities_list([2,1]);
if (!str_contains($grid,'<li>Gilbert</li><li>Phoenix</li>')) throw new RuntimeException('Explicit service-grid order must be preserved.');
echo "Merged homepage sorting and staging service helpers passed.\n";
