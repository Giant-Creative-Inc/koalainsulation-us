# US staging synchronization — December 15, 2026

Merge `origin/main` (`ba226fe6437db386ffa52766bcd0b9abc7d92d2e`) into
`origin/staging` (`f9b49f40b7d04b91c1675b4fde1f01b67e055829`).

Keep the staging Beanstalk service-page rebuild, service financing/footer behavior,
service-aware popup context, national ZIP lookup protections, and current phone
validation/cache busting. Bring in main's city SEO/URL importer and redirects,
Resources/Areas Served navigation, alphabetical location communities, corporate
reviews, Boulder SEO fixes, and production activation guards.

The server snapshot also contained consent-aware video scripts, staging CookieYes
and attribution code, staging measurement/delivery isolation, and two existing
custom template assets absent from Git. These are preserved here rather than
replaced with older branch copies. Staging-only PHP integrations retain their
existing exact-host/environment guards; their delivery configuration is unchanged.
No real form or CRM test submission is part of this synchronization.

Conflict resolutions keep staging's reusable community/review helpers and extend
homepage community sorting through the shared renderer. The corporate service
review template uses main's provider selection within staging's existing service
layout. The city importer adopts main's newer SEO/URL support. No staging service
assets or runtime files are removed.

Validation: Beanstalk `composer test` and `composer lint`, standalone city/import,
review/navigation/activation regressions, JavaScript routing regressions, PHP
syntax checks, and staging browser smoke checks. Tests and Composer tooling remain
local; production receives no files or changes. A separate unfinished SERV test
was parked outside the active suite; no SERV runtime implementation is included.

Server target: `/var/www/staging.koalainsulation.com/htdocs` only. Preserve WordPress
core, uploads, database content/settings, third-party plugins, and hosting-managed
MU plugins. Deploy only differing tracked runtime files; compare every managed
runtime file by SHA-256 afterward. Development tests/docs/Composer files are outside
the runtime parity check and are not uploaded.

Private rollback code archive:
`/root/koala-staging-main-sync-20261215/code-before.tar.gz`.
The deployment manifest records newly added paths separately; rollback must restore
old files and remove only those newly introduced paths. No database migration runs.
