# SERV sidebar-only staging trial — 2026-12-15

Active only on https://staging.koalainsulation.com/dallas and https://staging.koalainsulation.com/greater-fort-worth. Production and main unchanged. The exact staging host/environment and explicit location IDs remain required.

## Current scope

Only the SERV sidebar and its quote popup are styled. All SERV stylesheet overrides targeting the site header, hero and page sections have been removed, including earlier compact navigation, hero stacking/image hiding, page fonts, colours and button restyling. Existing page content, images and data remain supplied by the existing location template. Existing location shell uses its sidebar-width variable to reserve the panel's space.

The reference starts with a 420px contact rail and expands to min(780px,58vw) during calculator steps. The staging sidebar follows those steps, capped to leave 880px for the unmodified site layout. At desktop widths under 1300px the contact rail can narrow to the existing 350px size. The native 1230px sidebar/mobile breakpoint is preserved. The mobile popup and quote buttons reuse one persistent component. Navy CTA, SERV fonts and full-height card/sticky heading/trust strip styling are confined to the sidebar. Phone fallback appears during loading/error.

## Validation

Red/green regression: step-driven panel changes, contact/done collapse, ignored unrelated/malformed events, and prohibition on header/hero/page styling selectors in the SERV stylesheet. `node tests/serv-booking/step-layout.test.js` passes. `composer test` (316 tests / 1252 assertions) and `composer lint` pass in the source module. Production files synchronized with the active Local mirror.

Browser QA covers both locations at 1920,1562,1440,1230,1024,1023,768,390,320px: original Alegreya hero type and visible image; native header; no horizontal overflow; correct sidebar reserved width; fields fit; persistent widget; modal opens/closes; header/footer/location phone present. Non-SERV routes retain Gravity Forms. Test layout events and UI-only state changes exercise panel behavior; no contact details, lead, booking or CRM submission. Vendor writes and analytics blocked in the isolated QA browser.

## Tracking

Current vendor captures five URL UTMs plus gclid/fbclid/msclkid in its attribution object and includes them in lead/enroll request construction. Query-free page loads lose attribution; gbraid/wbraid not captured. Backend acceptance, ServiceMinder mapping, persistence and GA4/Ads conversion delivery remain unverified. Both locations share vendor container GTM-TP6F79RQ; confirm account routing, consent, personal-data filtering and event deduplication with SERV before end-to-end test submissions.

## Deployment/rollback

Staging option `koala_serv_booking_location_ids=[4969,4972]`. Delete it and purge staging caches to restore existing forms. Do not activate production. Initial code backup `/root/koala-serv-staging-20261215/before.tar.gz`; before current revision `/root/koala-serv-prototype-match-20261215/before.tar.gz`. Only the sidebar CSS/JS changed in this revision. QA artifacts: `output/serv-prototype-match-20261215/sidebar-only-qa.txt`, screenshots `output/playwright/serv-sidebar-only-*`.
