<?php
/**
 * Plugin Name: Koala Corporate Aggregate Reviews
 * Description: Restore the existing aggregate NiceJob badge and stories on the national homepage.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Enable aggregate reviews only on exact corporate routes, never location pages. */
function koala_corporate_nicejob_enabled()
{
    if (is_front_page()) {
        return true;
    }
    $request_path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    foreach (['testimonials', 'why-koala'] as $slug) {
        $corporate_path = rtrim((string) parse_url(home_url('/' . $slug), PHP_URL_PATH), '/');
        if (is_page($slug) && $request_path === $corporate_path) {
            return true;
        }
    }
    $services_path = (string) parse_url(home_url('/services/'), PHP_URL_PATH);
    return is_singular('service')
        && preg_match('~^' . preg_quote($services_path, '~') . '[^/]+$~', $request_path) === 1;
}

/** Reuse the homepage's provider, source filtering, visibility and scroll panel. */
function koala_corporate_testimonials_reviews($sources = '')
{
    if ($sources === '') {
        $sources = '5343641076236288,6069682734366720,6360224282181632,5857166636875776,5464982618112000,6180301227687936,5478677163278336,5376848448454656,6502259928596480,5788360505819136,5552839244382208,6144525232242688,5317999534276608,5771252565803008,5302672838623232,5795954379194368,5863204264083456,5132810422059008,6337240249139200,6112224302596096,5065990066405376,6649367102750720,5805497607520256,6166911908052992,6243193575702528,6043164410642432,4912272438984704,6015551902318592,4796275749027840,5254413281394688,5336099562192896,5516534754050048,6094148991451136,4688286394613760,5560370003968000,5473611873255424,4540512139214848,6197241828605952,5260062348541952,6091363329769472,5723836408922112,5664417027457024,4515013264408576,6359640479105024,5719381782298624,6597935092989952,6548585351479296,5571005320265728,6339767237607424,4542830743912448,5243577428344832,6192713626550272,4690597992988672,5734897471193088,4965425320820736,6300339693682688,5718249231089664,5433561228771328,6197155397632000,6164825363709952,5946693042569216,5679918312849408,4983666626789376,5649313048297472,4765327585443840,6019794881216512,5708212221509632,4764484473454592,5118694767460352,4809809653399552,4822080161054720,6528393355198464,4508743762182144,4944769023737856,6619382869655552,5306963775979520,5517095434190848,5909384913485824,6459478990651392';
    }
    $sources = htmlspecialchars($sources, ENT_QUOTES, 'UTF-8');
    return koala_homepage_nicejob_markup(
        '<div id="main-page-widget"><div class="nj-badge" data-source="' . $sources . '"></div></div>'
        . '<div id="main-page-stories-widget"><div class="nj-stories" data-branding="bottom"></div></div>'
    );
}

/** Leave location, service and City Page review providers unchanged. */
function koala_homepage_nicejob_setup()
{
    if (!koala_corporate_nicejob_enabled()) {
        return;
    }
    remove_filter('bricks/frontend/render_data', 'koala_render_bricks_google_review_placeholder', 20);
    add_filter('bricks/frontend/render_data', 'koala_homepage_nicejob_markup', 21);
}
add_action('wp', 'koala_homepage_nicejob_setup');

/** Reuse the homepage's saved aggregate sources for its stories as well as its badge. */
function koala_homepage_nicejob_markup($content)
{
    if (strpos($content, 'id="main-page-widget"') === false) {
        return $content;
    }
    if (preg_match('/class="nj-badge"[^>]*data-source="([0-9,]+)"/', $content, $matches)) {
        // Verified December 8, 2026: including any of these company IDs causes
        // NiceJob's STORIES endpoint to return no content for the whole feed.
        // Keep them in the badge, where NiceJob still returns the aggregate rating.
        $unavailable_story_sources = [
            '6112224302596096',
            '6015551902318592',
            '5433561228771328',
            '6619382869655552',
            '5306963775979520',
        ];
        $sources = implode(',', array_diff(explode(',', $matches[1]), $unavailable_story_sources));
        $content = preg_replace_callback(
            '/(<div\b[^>]*id="main-page-stories-widget"[^>]*>\s*<div\b[^>]*class="nj-stories"[^>]*)(>)/',
            function ($match) use ($sources) {
                $tag = preg_replace('/\s+data-(?:source|show|style)="[^"]*"/', '', $match[1]);
                return $tag . ' data-source="' . $sources . '" data-show="reviews" data-style="grid">';
            },
            $content,
            1
        );
    }
    // The SDK must only see the aggregate widgets on a national homepage.
    $content = preg_replace(
        '/<div\b[^>]*id="local-page-(?:stories-)?widget"[^>]*>\s*<div\b[^>]*class="nj-(?:badge|stories)"[^>]*>.*?<\/div>\s*<\/div>/s',
        '',
        $content
    );
    $content = preg_replace_callback(
        '/<div\b[^>]*id="main-page-stories-widget"[^>]*>/',
        function ($match) {
            $tag = rtrim($match[0], '>');
            foreach (['tabindex' => '0', 'role' => 'region', 'aria-label' => 'Customer reviews'] as $name => $value) {
                if (strpos($tag, $name . '=') === false) {
                    $tag .= ' ' . $name . '="' . $value . '"';
                }
            }
            return $tag . '>';
        },
        $content,
        1
    );
    // Legacy location switching uses inline display rules. The national homepage
    // must keep its aggregate widgets even when a visitor has selected a location.
    return '<style id="koala-homepage-nicejob-visibility">'
        . '#main-page-widget{display:flex!important;visibility:visible!important}'
        . '.nicejob-embed-constraints:has(>#main-page-stories-widget){width:100%;max-height:none;overflow:visible;border:0}'
        . '#main-page-stories-widget{display:block!important;visibility:visible!important;width:100%;max-height:400px;overflow-y:auto;overflow-x:hidden;scrollbar-gutter:stable}'
        . '#local-page-widget,#local-page-stories-widget,#google-review-shortcode-wrapper{display:none!important}'
        . '</style>' . $content;
}

/** Use the existing SDK handle so the NiceJob plugin cannot enqueue a second copy. */
function koala_homepage_nicejob_enqueue()
{
    if (!koala_corporate_nicejob_enabled()) {
        return;
    }
    wp_deregister_script('nicejob-sdk');
    wp_enqueue_script('nicejob-sdk', 'https://cdn.nicejob.co/js/sdk.min.js?id=5343641076236288', [], null, true);
}
add_action('wp_enqueue_scripts', 'koala_homepage_nicejob_enqueue', 1003);

/** Keep the vendor SDK URL and account ID intact through WP Rocket. */
function koala_homepage_nicejob_exclusions($excluded)
{
    if (koala_corporate_nicejob_enabled()) {
        $excluded[] = 'cdn.nicejob.co/js/sdk.min.js';
    }
    return $excluded;
}
add_filter('rocket_exclude_js', 'koala_homepage_nicejob_exclusions');
add_filter('rocket_exclude_defer_js', 'koala_homepage_nicejob_exclusions');
add_filter('rocket_delay_js_exclusions', 'koala_homepage_nicejob_exclusions');
