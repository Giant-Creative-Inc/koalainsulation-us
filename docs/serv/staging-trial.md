# DFW SERV staging trial — 2026-12-15

Active only on https://staging.koalainsulation.com/dallas and https://staging.koalainsulation.com/greater-fort-worth. Production was not changed. `main` was not changed.

## Validation

- Red test run: five expected failures before implementing the staging gate and renderer.
- Final source and staging-worktree checks: `composer test` 316 tests / 1252 assertions, and `composer lint` 49 files, all pass.
- Actual staging widget.js and offer API GETs return 200 for both pages; form fields render inside the vendor shadow root.
- Browser checks at 1920, 1562, 1440, 1230, 1229, 768, 390 and 320px: no horizontal overflow; fields fit; header/footer and location phone present; quote CTA and bottom bar open native modal; Escape and close button work. At 1230px and above the panel uses 52% of the viewport; the page shell and header use the remaining 48%. The outer heading is removed; SERV owns its heading. The existing hero stacks in the narrower content column up to 1999px, and navigation fits within the left half. Smaller screens retain the modal.
- Same widget and first input DOM nodes survive sidebar/modal transitions. GF12/GF13 and their legacy loaders are absent from the two trial pages.
- Dallas spray-foam service page and Boulder keep GF12 and have no SERV assets.
- Forced vendor-script failure shows phone fallback/retry; Escape restores trigger focus.
- No contact details entered and no CRM/booking submission made. SERV write requests and external analytics blocked in QA browser only.

## Remaining vendor validation

CRM integration is vendor supplied; actual test lead delivery and Dallas versus Fort Worth routing were not exercised. UTM/click-ID capture, persistence, CRM field mapping, GA4/ads destinations, event delivery, consent behavior and deduplication still need SERV coordination. Loading success does not prove attribution or conversions.

## Deployment and rollback

Only bootstrap.php, location-serv-booking.php and its CSS/JS deployed. Existing staging-only integrations retained. Staging option `koala_serv_booking_location_ids` is `[4969,4972]`. Initial integration code backup: `/root/koala-serv-staging-20261215/before.tar.gz`; original option saved beside it. Delete the activation option and purge staging origin/CDN caches to return to the existing forms without removing code. Never copy this option or alter the environment gate to enable production without authorization.

Local QA artifacts: `/Users/44northdigitalmarketing/repositories/koala/output/serv-staging-20261215/`; screenshots under `output/playwright/serv-staging-*`.

## Prototype layout revision

Three runtime files revised to match the supplied half-screen example; staging-only gate unchanged. Backup before layout revision: `/root/koala-serv-layout-20261215/before.tar.gz`. Source and active Local mirror synchronized. Browser QA GET-only, no booking/CRM submissions. Actual current vendor heading is "Insulation Price Calculator"; its internal wording/steps are supplied by SERV. Desktop/mobile screenshots: `output/playwright/serv-half-*`; detailed QA: `output/serv-layout-20261215/browser-qa.txt`. Read-only checks found no SERV shell/assets on either live location, and unchanged GF12 on staging Boulder and Dallas spray-foam service page.

Mockup sizing refinement: desktop panel 52vw (812px at the supplied 1562px screenshot width), page column 48vw (750px). Mobile popup sizing unchanged. Before-change backup: `/root/koala-serv-size-20261215/before.tar.gz`.
