# DFW SERV staging trial — 2026-12-15

Active only on https://staging.koalainsulation.com/dallas and https://staging.koalainsulation.com/greater-fort-worth. Production was not changed. `main` was not changed.

## Validation

- Red test run: five expected failures before implementing the staging gate and renderer.
- Final source and staging-worktree checks: `composer test` 316 tests / 1249 assertions, and `composer lint` 49 files, all pass.
- Actual staging widget.js and offer API GETs return 200 for both pages; form fields render inside the vendor shadow root.
- Browser checks at 1920, 1440, 1230, 768, 390 and 320px: no horizontal overflow; fields fit; header/footer and location phone present; quote CTA and bottom bar open native modal; Escape and close button work. Header and page shell reserve the full 540px panel width on large screens.
- Same widget and first input DOM nodes survive sidebar/modal transitions. GF12/GF13 and their legacy loaders are absent from the two trial pages.
- Dallas spray-foam service page and Boulder keep GF12 and have no SERV assets.
- Forced vendor-script failure shows phone fallback/retry; Escape restores trigger focus.
- No contact details entered and no CRM/booking submission made. SERV write requests and external analytics blocked in QA browser only.

## Remaining vendor validation

CRM integration is vendor supplied; actual test lead delivery and Dallas versus Fort Worth routing were not exercised. UTM/click-ID capture, persistence, CRM field mapping, GA4/ads destinations, event delivery, consent behavior and deduplication still need SERV coordination. Loading success does not prove attribution or conversions.

## Deployment and rollback

Only bootstrap.php, location-serv-booking.php and its CSS/JS deployed. Existing staging-only integrations retained. Staging option `koala_serv_booking_location_ids` is `[4969,4972]`. Original code backup: `/root/koala-serv-staging-20261215/before.tar.gz`; original option saved beside it. Delete the activation option and purge staging origin/CDN caches to return to the existing forms without removing code. Never copy this option or alter the environment gate to enable production without authorization.

Local QA artifacts: `/Users/44northdigitalmarketing/repositories/koala/output/serv-staging-20261215/`; screenshots under `output/playwright/serv-staging-*`.
