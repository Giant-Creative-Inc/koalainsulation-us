# SERV Bricks staging trial — Dallas and Greater Fort Worth

Active only on the exact US staging origin/environment with option `koala_serv_booking_location_ids=[4969,4972]`. Covers `/dallas` and `/greater-fort-worth`, including subpages. Prefix matching excludes similarly named locations and ignores query-string location hints. Shared blog content opened under another location remains outside the trial. Production and main unchanged.

## Rendering and replacement

These two route trees now use their existing saved Bricks layouts for staging testing. Native Beanstalk location, franchise-service and city-page selection is bypassed only inside the authorized staging trial. Other locations retain their existing renderers. No Bricks template content or global renderer options were edited.

Existing Bricks sidebar roots are suppressed at render time, and their presence determines whether SERV gets a sidebar or only a dormant popup. The 350px Bricks sidebar space is preserved; this revision does not restyle the header or hero. One persistent SERV component serves each page's sidebar and popup without reparenting. Pages with no sidebar do not gain a new sidebar or bottom bar.

Only click/show interactions for the estimate popup (template 4865) are routed to SERV. The estimate-popup root is suppressed, preventing GF13 rendering. Other popup interactions and forms remain untouched. Both saved settings and precomputed root attributes are handled because Bricks builds attributes before its settings filter. SERV captures owned quote clicks before legacy handlers, preventing duplicate popup/sidebar state.

Location phone fallback uses the route's location ID, not the service/blog post ID. Vendor hostname and friendly ID are unchanged.

## Validation

- PHP red/green tests cover subpage eligibility, exclusion of other location paths and query-string hints, quote-only interaction replacement, legacy sidebar/popup roots and precomputed Bricks attributes.
- `composer test`: 320 tests / 1270 assertions; `composer lint`: 49 files; both pass in source and staging worktree. Node step/click regression checks pass.
- Read-only audit: 92 published/navigation routes return 200 and include one SERV component using Bricks. Eight existing sidebar pages and 84 popup-only pages. No legacy GF12/GF13 quote forms remain in the audited pages.
- Twenty page/viewport checks cover home, services, Why Koala/Why Reinsulate, FAQ, blog/list/article and Meet the Team. Eight additional popup-only checks use actual desktop navigation clicks and mobile touch-menu taps on FAQ, blog, Why Koala and Meet the Team. Native Bricks entrance animations and deferred click replay are allowed to settle. Confirm popup opening/closing, mobile bar where appropriate, widget field bounds, no overflow and no lingering legacy form-active state.
- No contact data entered and no lead/booking/CRM submission. Vendor writes and external analytics blocked in isolated QA browser.

## Tracking and release

Prior attribution findings remain: URL UTMs/gclid/fbclid/msclkid captured; query-free loads lose attribution; gbraid/wbraid unsupported in the inspected release. SERV must confirm CRM mapping, persistence and analytics/Ads conversion routing before a controlled submission test.

Backup before this revision: `/root/koala-serv-bricks-pages-20261215/before.tar.gz`. Delete the staging activation option and purge staging caches to disable the trial and restore the prior renderers/forms. No production activation authorized. Local evidence: `output/serv-bricks-pages-20261215/route-audit.json` and browser QA reports/screenshots.

## Dropdown stacking fix

The nonmodal SERV rail uses z-index 998, below the existing Bricks header at 999. Its former 10002 level obscured Resources links extending over the rail. Native modal booking dialogs still use the top layer and remain above the page. No header styles changed. Browser red test reproduced the blocked link with elementFromPoint; regression callback: `tests/serv-booking/dropdown-browser-check.js`. Backup: `/root/koala-serv-dropdown-20261215/before.tar.gz`.
