<?php
$front = false;
$corporate_page = false;
$test_home = 'https://example.test';
$hooks = $removed = $scripts = [];
function add_action(...$args) { $GLOBALS['hooks'][] = $args; }
function add_filter(...$args) { $GLOBALS['hooks'][] = $args; }
function remove_filter(...$args) { $GLOBALS['removed'][] = $args; }
function is_front_page() { return $GLOBALS['front']; }
function is_page($slug) { return ($slug === 'testimonials' && $GLOBALS['corporate_page']) || ($slug === 'why-koala' && !empty($GLOBALS['why_page'])); }
function is_singular($type) { return ($GLOBALS['singular_type'] ?? '') === $type; }
function home_url($path = '') { return $GLOBALS['test_home'] . $path; }
function wp_deregister_script($handle) { unset($GLOBALS['scripts'][$handle]); }
function wp_enqueue_script($handle, $src, ...$args) { $GLOBALS['scripts'][$handle] = $src; }
function check($value, $message) { if (!$value) throw new RuntimeException($message); }
define('ABSPATH', __DIR__);
$plugin = dirname(__DIR__, 2) . '/wp-content/mu-plugins/koala-homepage-nicejob.php';
check(file_exists($plugin), 'Homepage NiceJob integration is missing');
require $plugin;
koala_homepage_nicejob_setup();
check(!$removed, 'Other pages must keep their Google reviews filter');
koala_homepage_nicejob_enqueue();
check(!$scripts, 'Other pages must not load the national SDK');
check(koala_homepage_nicejob_exclusions(['existing.js']) === ['existing.js'], 'Other pages must keep optimization settings');
$front = true;
check(in_array('cdn.nicejob.co/js/sdk.min.js', koala_homepage_nicejob_exclusions([]), true), 'Homepage SDK must retain its account query and initialize reliably');
koala_homepage_nicejob_setup();
check($removed[0][0] === 'bricks/frontend/render_data', 'Homepage must stop the Google replacement');
$html = '<h2>Reviews</h2><div id="main-page-widget"><div class="nj-badge" data-source="123,456"></div></div><div id="main-page-stories-widget"><div class="nj-stories" data-branding="bottom"></div></div><div id="local-page-stories-widget"><div class="nj-stories"></div></div><div id="google-review-shortcode-wrapper"></div>';
$result = koala_homepage_nicejob_markup($html);
check(str_contains($result, 'data-branding="bottom" data-source="123,456"'), 'Stories must use the same aggregate sources as the badge');
check(str_contains($result, 'data-show="reviews"'), 'Stories must explicitly request review cards rather than the default story feed');
check(!str_contains($result, 'id="local-page-stories-widget"'), 'Homepage must expose only one stories widget to the SDK');
check(str_contains($result, '#main-page-widget{display:flex!important'), 'Aggregate badge must remain visible after location selection');
check(str_contains($result, 'max-height:400px;overflow-y:auto;overflow-x:hidden'), 'Review cards must stay in a short scrollable panel');
check(str_contains($result, 'tabindex="0" role="region" aria-label="Customer reviews"'), 'Scrollable reviews must be reachable by keyboard');
check(str_contains($result, '#google-review-shortcode-wrapper'), 'Google placeholder must be hidden on homepage');
check(koala_homepage_nicejob_markup('<header>Header</header>') === '<header>Header</header>', 'Unrelated render areas must stay unchanged');
$failed_sources = ['6112224302596096', '6015551902318592', '5433561228771328', '6619382869655552', '5306963775979520'];
$working_sources = ['5343641076236288', '5863204264083456', '6197155397632000', '6164825363709952', '6528393355198464'];
$all_sources = implode(',', array_merge($working_sources, $failed_sources));
$aggregate_html = str_replace('123,456', $all_sources, $html);
$aggregate_result = koala_homepage_nicejob_markup($aggregate_html);
check(str_contains($aggregate_result, 'class="nj-badge" data-source="' . $all_sources . '"'), 'Aggregate rating must retain every saved source');
preg_match('/id="main-page-stories-widget"[^>]*>\s*<div[^>]*data-source="([^"]+)"/', $aggregate_result, $story_match);
check(($story_match[1] ?? '') === implode(',', $working_sources), 'Cards must omit only the five sources that return an empty NiceJob feed');
koala_homepage_nicejob_enqueue();
check(count($scripts) === 1 && str_contains($scripts['nicejob-sdk'], 'id=5343641076236288'), 'Homepage must enqueue one national SDK');
echo "PASS: homepage aggregate sources, visibility, SDK and non-homepage isolation\n";

$front = false;
$corporate_page = true;
$_SERVER['REQUEST_URI'] = '/testimonials/?preview=1';
check(koala_corporate_nicejob_enabled(), 'Corporate testimonial page must enable the aggregate integration');
$corporate_markup = koala_corporate_testimonials_reviews('5343641076236288,6069682734366720,6112224302596096');
check(str_contains($corporate_markup, 'id="main-page-widget"'), 'Corporate testimonials must render the aggregate badge');
check(str_contains($corporate_markup, 'id="main-page-stories-widget"'), 'Corporate testimonials must render the scrollable cards');
check(!str_contains($corporate_markup, 'hidden class="nj-'), 'Corporate widgets must be visible');
$_SERVER['REQUEST_URI'] = '/boulder/testimonials';
check(!koala_corporate_nicejob_enabled(), 'Location testimonial URLs must retain their own review provider');
$_SERVER['REQUEST_URI'] = '/testimonials/';
$corporate_page = false;
check(!koala_corporate_nicejob_enabled(), 'Unrelated pages must not activate corporate reviews by URL alone');
echo "PASS: corporate testimonial integration and location page isolation\n";

$front = $corporate_page = false;
$GLOBALS['singular_type'] = 'service';
$_SERVER['REQUEST_URI'] = parse_url(home_url('/services/insulation-removal-services'), PHP_URL_PATH);
check(koala_corporate_nicejob_enabled(), 'Corporate service reviews must use the aggregate integration');
$_SERVER['REQUEST_URI'] = parse_url(home_url('/london/services/insulation-removal'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Location services must preserve their review provider');
$_SERVER['REQUEST_URI'] = parse_url(home_url('/services/nested/invalid'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Nested routes must not be treated as corporate services');
$GLOBALS['singular_type'] = 'location-service';
$_SERVER['REQUEST_URI'] = parse_url(home_url('/services/insulation-removal-services'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Location-service queries must not activate aggregate reviews');
$GLOBALS['singular_type'] = '';
$GLOBALS['why_page'] = true;
$_SERVER['REQUEST_URI'] = parse_url(home_url('/why-koala'), PHP_URL_PATH);
check(koala_corporate_nicejob_enabled(), 'Corporate Why Koala reviews must use the aggregate integration');
$_SERVER['REQUEST_URI'] = parse_url(home_url('/london/why-koala'), PHP_URL_PATH);
check(!koala_corporate_nicejob_enabled(), 'Location Why Koala pages must preserve their review provider');
echo "PASS: corporate service and Why Koala scope with location isolation\n";
