# SERV staging regression checks

The trial covers the Dallas/GFW route trees only on the exact US staging host/environment with explicit location activation. It uses saved Bricks layouts for these two locations; other locations and live retain their existing rendering and forms.

`LocationServBookingTest.php` exercises route scope (including subpages/shared posts), builder and production exclusions, original-form suppression and targeted replacement of estimate-popup interactions. Copy into the Beanstalk module's development `tests/` directory and run `composer test` and `composer lint` there using its PHPUnit/Brain Monkey tooling. The source suite also supplies default WordPress environment/option stubs in LocationSidebarTest setup.

Run `node tests/serv-booking/step-layout.test.js` from the repository root to check SERV step events, style isolation and capture-phase quote handling. Development dependencies/tooling stay out of server deployments.

One component per page is reused for sidebar and modal. Only pages with an existing Bricks sidebar get a sidebar; popup-only pages stay popup-only. Only estimate popup 4865 is intercepted. Keep other popup interactions untouched. Match location by exact route prefix, not a shared post's first related location or query parameters.

Do not submit the vendor form until an agreed test lead/booking procedure exists; QA blocks SERV writes and analytics in its isolated browser.

`dropdown-browser-check.js` is a Playwright CLI `run-code` callback for both staging locations. It hit-tests every visible Services/Resources link at its right edge, including the area overlapping the sidebar, then checks desktop/mobile popup behavior. Create `output/playwright/` before running; it saves screenshots there and blocks SERV writes/analytics.

`node tests/serv-booking/inline-trigger.test.js` covers hardcoded PHP-template quote interactions, ancestor handling, legacy local estimate IDs, malformed actions, unrelated popups and absence of the scoped shell. `inline-browser-check.js` is a Playwright CLI callback that clicks every visible in-page quote control on representative batt/air-sealing service pages for both locations, desktop and mobile. It checks hero/content/footer controls rather than relying on navigation alone.

After SERV JavaScript updates, clear staging WP Rocket optimized JavaScript (`rocket_clean_minify(["js"])`) as well as page/origin/CDN caches. Verify the actual emitted minified script URL contains the new routing logic; clearing page caches alone can preserve the old optimized controller.

SERV controller delay/defer exclusions are scoped to the existing staging trial. The controller has no third-party dependencies and must bind before the first inline quote click; the vendor widget remains asynchronously loaded on demand.
