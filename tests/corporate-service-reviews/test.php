<?php
/** Exercise the actual service review template without loading WordPress. */
define('ABSPATH', __DIR__);
function get_queried_object_id() { return 288; }
function koala_beanstalk_service_reviews_data($id) { return ['title'=>'Reviews','content'=>'Location reviews','locationId'=>42,'images'=>[]]; }
function get_post_meta(...$args) { return []; }
function shortcode_exists($tag) { return false; }
function get_post_status($id) { return 'publish'; }
function do_shortcode($value) { return '<div>Legacy Google feed</div>'; }
function koala_corporate_nicejob_enabled() { return true; }
function koala_corporate_testimonials_reviews() { return '<div id="main-page-stories-widget">Aggregate NiceJob feed</div>'; }
function koala_beanstalk_location_review_content($id) { return '<div>Original location feed</div>'; }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_url($value) { return $value; }
function wpautop($value) { return $value; }
function wp_kses_post($value) { return $value; }
function home_url($path) { return 'https://example.test'.$path; }
function check($value, $message) { if (!$value) throw new RuntimeException($message); }
$template = dirname(__DIR__, 2).'/wp-content/themes/bricks/beanstalk/service-reviews-template.php';
$editorial = ['reviews'=>['title'=>'National reviews','content'=>'National intro']];
$national_service = true;
ob_start();
require $template;
$html = ob_get_clean();
check(str_contains($html, 'Aggregate NiceJob feed'), 'National service template must use the shared corporate feed');
check(!str_contains($html, 'Legacy Google feed'), 'Corporate Google feed must not duplicate the NiceJob feed');
$national_service = false;
unset($national_feed, $national_reviews);
ob_start();
require $template;
$html = ob_get_clean();
check(!str_contains($html, 'Aggregate NiceJob feed'), 'Location service template must retain its original provider');
echo "PASS: national service NiceJob integration and location isolation\n";
