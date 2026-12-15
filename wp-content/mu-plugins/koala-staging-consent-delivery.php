<?php
/**
 * Plugin Name: Koala US Staging Consent Delivery Test
 * Description: Allows new staging form submissions through the existing CRM pipeline. Never deploy to production.
 */
defined('ABSPATH') || exit;
if (wp_get_environment_type() !== 'staging'
    || home_url() !== 'https://staging.koalainsulation.com'
    || rtrim(ABSPATH, '/') !== '/var/www/staging.koalainsulation.com/htdocs') return;

function koala_staging_consent_test_eligible(array $entry): bool {
    return (int)($entry['id'] ?? 0) > 4258
        && in_array((int)($entry['form_id'] ?? 0), [12, 13], true)
        && ($entry['status'] ?? '') === 'active';
}

// No background/thank-you hooks are restored: old entries cannot be replayed.
add_action('wp_loaded', static function () {
    foreach ([12, 13] as $id) {
        add_action('gform_after_submission_' . $id, 'koala_staging_deliver_consent_test', 30, 2);
    }
}, 100);

function koala_staging_deliver_consent_test(array $entry, array $form): void {
    if (!koala_staging_consent_test_eligible($entry)
        || (int)$form['id'] !== (int)$entry['form_id']
        || !function_exists('kgi_handle_quote_form_submission')
        || !function_exists('kgi_process_quote_entry_job')) return;
    $entry_id = (int)$entry['id'];
    // Atomic claim prevents repeat dispatch, including retries after ambiguous failures.
    if (!add_option('koala_staging_consent_claim_' . $entry_id, time(), '', false)) return;
    gform_update_meta($entry_id, 'koala_staging_consent_test', 'yes');
    $webhook = (string)get_option('kgi_n8n_webhook_url', '');
    if (parse_url($webhook, PHP_URL_SCHEME) !== 'https'
        || parse_url($webhook, PHP_URL_HOST) !== 'empowerfranchising.app.n8n.cloud') {
        gform_update_meta($entry_id, 'kgi_submission_status', 'consent_test_invalid_webhook');
        return;
    }
    // This exception exists only during processing of this freshly submitted test.
    // Email, other feeds, background jobs and all other outbound URLs remain blocked.
    $allow = static function ($pre, $args, $url) use ($webhook) {
        return $url === $webhook && strtoupper($args['method'] ?? 'GET') === 'POST' ? false : $pre;
    };
    add_filter('pre_http_request', $allow, PHP_INT_MAX, 3);
    try {
        kgi_handle_quote_form_submission($entry, $form);
        // Scheduling remains disabled by the existing isolation plugin. Run this
        // one new test synchronously through the unchanged production processor.
        kgi_process_quote_entry_job($entry_id);
    } finally {
        remove_filter('pre_http_request', $allow, PHP_INT_MAX);
    }
}
