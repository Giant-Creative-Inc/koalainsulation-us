# Corporate NiceJob reviews — December 9, 2026

The corporate homepage and `/testimonials` now show the NiceJob aggregate rating and individual review cards in a 400px internally scrollable panel. The national account is `5343641076236288`. Five sources that return empty story feeds are excluded from cards while the aggregate rating retains all sources. Location-specific testimonial providers are preserved.

`koala-nicejob-sdk-compat.php` protects the original vendor SDK URL from WP Rocket minification, including external-script minification, defer and delay. NiceJob requires the account query in its own script URL to initialize. The compatibility exclusion works before page queries are available and does not enqueue widgets on other pages.

Validation:

- `php tests/homepage-reviews/test.php`
- `php tests/nicejob-sdk/test.php`
- PHP syntax checks on the integration and testimonial template.
- Final clean-browser checks on local, staging and production home/testimonials pages: HTTP 200, original SDK, matching source/configuration, 15 → 30 → 45 → 60 unique story/review IDs after three View more clicks.
- 320, 390, 430 and 1440px layout checks: no horizontal overflow, 400px panel and working internal scrolling.

Final audit verified runtime file hashes match source, active Local mirror, staging and production. No forms were submitted. No site-content/database migration is required; deploy the two review MU plugins and the corporate testimonial template together.
