# SERV staging trial

Runtime is restricted to the exact US staging origin, WordPress environment `staging`, singular location pages, hard-coded Dallas/GFW IDs 4969/4972, and the `koala_serv_booking_location_ids` array option. Builder requests, other locations, related services and production retain their current forms. Disable the trial by deleting that staging option.

The shell replaces GF12 sidebar and GF13 popup outputs and loaders. One native dialog contains one persistent SERV component: a 52%-width nonmodal sidebar at 1230px+, a popup at smaller widths, and a modal for existing quote buttons at every width. Only SERV supplies the visible heading; the dialog retains an accessible name and a popup close button. The page header and content use the remaining 48% of the desktop viewport. No component reparenting occurs. Vendor script loads once on first visibility. A failed script exposes retry and the location phone number.

The component uses the vendor-supplied friendly ID and `https://dfwbook.koalainsulation.com/` API base without undocumented tracking attributes. No local conversion events or UTM handling are claimed. SERV must confirm attribution capture/persistence and CRM delivery, intended analytics destination, event hooks/deduplication, and staging/test-mode behavior before end-to-end conversion QA.

`LocationServBookingTest.php` runs with the Beanstalk PHPUnit/Brain Monkey development tooling (kept outside deployments). Copy it into the module's development `tests/` directory, then run `composer test` and `composer lint` from that module. The pre-existing sidebar tests require default `wp_get_environment_type=production` and `get_option=false` stubs in setup because the new tests define those WordPress function mocks process-wide.

No test tooling is deployed. Staging QA deliberately blocks SERV write requests and production analytics in the isolated browser; do not submit the vendor form without an agreed test lead procedure.
