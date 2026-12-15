# SERV Bricks staging trial — Dallas and Greater Fort Worth

Active only on the exact US staging origin/environment with option `koala_serv_booking_location_ids=[4969,4972]`. Covers `/dallas` and `/greater-fort-worth`, including subpages. Prefix matching excludes similarly named locations and ignores query-string location hints. Shared blog content opened under another location remains outside the trial. Production and main unchanged.

## Rendering and replacement

These two route trees now use their existing saved Bricks layouts for staging testing. Native Beanstalk location, franchise-service and city-page selection is bypassed only inside the authorized staging trial. Other locations retain their existing renderers. No Bricks template content or global renderer options were edited.

Existing Bricks sidebar roots are suppressed at render time, and their presence determines whether SERV gets a sidebar or only a dormant popup. The 350px Bricks sidebar space is preserved; this revision does not restyle the header or hero. One persistent SERV component serves each page's sidebar and popup without reparenting. Pages with no sidebar do not gain a new sidebar or bottom bar.

Only click/show interactions for the estimate popup (template 4865) are routed to SERV. The estimate-popup root is suppressed, preventing GF13 rendering. Other popup interactions and forms remain untouched. Both saved settings and precomputed root attributes are handled because Bricks builds attributes before its settings filter. SERV captures owned quote clicks before legacy handlers, preventing duplicate popup/sidebar state.

Location phone fallback uses the route's location ID, not the service/blog post ID. Vendor hostname and friendly ID are unchanged.

## Validation

- PHP red/green tests cover subpage eligibility, exclusion of other location paths and query-string hints, quote-only interaction replacement, legacy sidebar/popup roots and precomputed Bricks attributes.
- `composer test`: 321 tests / 1274 assertions; `composer lint`: 49 files; both pass in source and staging worktree. Node step/click regression checks pass.
- Read-only audit: 92 published/navigation routes return 200 and include one SERV component using Bricks. Eight existing sidebar pages and 84 popup-only pages. No legacy GF12/GF13 quote forms remain in the audited pages.
- Twenty page/viewport checks cover home, services, Why Koala/Why Reinsulate, FAQ, blog/list/article and Meet the Team. Eight additional popup-only checks use actual desktop navigation clicks and mobile touch-menu taps on FAQ, blog, Why Koala and Meet the Team. Native Bricks entrance animations and deferred click replay are allowed to settle. Confirm popup opening/closing, mobile bar where appropriate, widget field bounds, no overflow and no lingering legacy form-active state.
- No contact data entered and no lead/booking/CRM submission. Vendor writes and external analytics blocked in isolated QA browser.

## Tracking and release

Prior attribution findings remain: URL UTMs/gclid/fbclid/msclkid captured; query-free loads lose attribution; gbraid/wbraid unsupported in the inspected release. SERV must confirm CRM mapping, persistence and analytics/Ads conversion routing before a controlled submission test.

Backup before this revision: `/root/koala-serv-bricks-pages-20261215/before.tar.gz`. Delete the staging activation option and purge staging caches to disable the trial and restore the prior renderers/forms. No production activation authorized. Local evidence: `output/serv-bricks-pages-20261215/route-audit.json` and browser QA reports/screenshots.

## Dropdown stacking fix

The nonmodal SERV rail uses z-index 998, below the existing Bricks header at 999. Its former 10002 level obscured Resources links extending over the rail. Native modal booking dialogs still use the top layer and remain above the page. No header styles changed. Browser red test reproduced the blocked link with elementFromPoint; regression callback: `tests/serv-booking/dropdown-browser-check.js`. Backup: `/root/koala-serv-dropdown-20261215/before.tar.gz`.

## In-page estimate controls

The earlier navigation-focused popup sweep did not cover hardcoded PHP-template buttons. These bypass Bricks element filters and still carry `data-interactions` targeting estimate popup 4865. The SERV controller now captures those exact click/show actions directly from the clicked element or its ancestors, plus the named legacy local estimate controls. Other popup actions and location-changing controls remain unchanged. This is scoped by the existing SERV shell/activation to Dallas and Greater Fort Worth staging only, with no template/layout edits.

Regression checks: `inline-trigger.test.js` (red before implementation), `inline-browser-check.js` (actual hero, content and footer controls, including the reported Greater Fort Worth batt-insulation button). The stale optimized controller in WP Rocket initially masked the fix; staging optimized-JS cache was cleared and emitted script content/version verified. Source JS and generated minified JS now both contain the routing. Backup before revision: `/root/koala-serv-inline-buttons-20261215/before.tar.gz`.

Final inline validation: 24 real button clicks/taps (hero, in-content, footer) across both batt-insulation and air-sealing pages for Dallas/GFW, desktop and mobile; all open SERV, fit the viewport and close correctly. No forms submitted. The controller is excluded from WP Rocket delay/defer only on the scoped trial routes to avoid first-click deferral; other site scripts remain unchanged. Readiness backup: `/root/koala-serv-inline-readiness-20261215/before.tar.gz`.
