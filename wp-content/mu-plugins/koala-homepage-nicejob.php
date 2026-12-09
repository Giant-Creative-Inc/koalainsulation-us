<?php
/**
 * Plugin Name: Koala Corporate Aggregate Reviews
 * Description: Restore the existing aggregate NiceJob badge and stories on the national homepage.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Enable only the homepage and the exact corporate testimonials URL. */
function koala_corporate_nicejob_enabled()
{
    if (is_front_page()) {
        return true;
    }
    if (!is_page('testimonials')) {
        return false;
    }
    $request_path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $corporate_path = rtrim((string) parse_url(home_url('/testimonials'), PHP_URL_PATH), '/');
    return $request_path === $corporate_path;
}

/** Reuse the homepage's provider, source filtering, visibility and scroll panel. */
function koala_corporate_testimonials_reviews($sources)
{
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
