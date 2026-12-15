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

## Corporate service and Why Koala follow-up

The initial integration missed corporate `service` posts. The exact corporate `/services/{slug}` routes and `/why-koala` now use the same aggregate provider, source filtering, SDK and scroll panel. Location service post types, location URLs and nested routes remain excluded by regression tests. The corporate Why Koala fallback uses the shared renderer; an empty location slug no longer triggers a location lookup.

The existing Beanstalk national-service preview renderer also uses the shared feed when available, preserving its original fallback and location provider. Its review fragment is included here for installations already using that renderer; this change does not enable the preview on production.

Corporate service/Why Koala production sweep: all eight service pages and Why Koala show the aggregate integration. US/Canada staging and production insulation-removal/Why Koala checks passed 15→30→45 unique reviews, 400px panels, and 320/390/430/1440px layouts. The actual US production removal URL was visually checked and showed 4.9 / 18,775 reviews. Local native service rendering and a real location data endpoint were smoke-tested. Module-level `composer test` (310 tests, 1,220 assertions) and `composer lint` pass; new standalone checks are `php tests/corporate-service-reviews/test.php` and `php tests/why-koala-route/test.php`.
