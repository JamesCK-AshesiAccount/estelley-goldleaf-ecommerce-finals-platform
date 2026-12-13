## 13 December — Submission wrap-up after reconnection

I am James Cantamantu-Koomson Jnr., 08442026. My overall self-reported contribution estimate is 55% AI / 45% student. I ran migration 009 and prepare_submission_data.php --apply: six photos preserved in PostgreSQL; two inspected fixtures hidden. Live browser showed six catalogue products, no inspected test fixtures and loaded visible photos. Render service display name changed to estelleygoldleaf; existing public subdomain did not change.

Prepared private submission report draft and a 13-minute recording guide. Report still requires the genuine owner agreement, its contact details, public video URL and final grading access instructions. Updated clean schema rebuild through 009. A final test run passed all suites except an outdated homepage 70/30 assertion; matched it to the current source's 60/40 and reran 33 experience checks successfully. Nine other suites passed in the same final pass. Added a secret-free GitHub Actions availability workflow (publication/run verification pending).

Attempted to temporarily freeze auto-deploy for recording; automatic approval review rejected the save as an unauthorised operational change. Cancelled the edit, left configuration unchanged and requested explicit user approval. No bypass attempted.

## 13 December — Live deployment verified

Render successfully deployed revision 3b00052 at https://estelley-goldleaf.onrender.com. Certificate staging resolved the Supabase connection problem without weakening verify-full. Browser checks passed: database-backed shop, filter to one thermometer, product detail, add/remove cart, session continuity, checkout and administrator guest redirects, invalid login response, .env denial and SQL-path denial. Test cart was cleared; no account/order/payment was created in this smoke test.

Remaining observed issues: two old order-test fixtures/category visible in catalogue; local product uploads are missing on Render and need durable storage/restoration. Authenticated end-to-end transactions, real Paystack test-mode callbacks, monitoring and full submission package remain outstanding. Updated docs/RENDER_SETUP.md with verified state.

## 13 December — Hosted certificate diagnosis

First hosted build succeeded and HTTPS pages rendered, but catalogue could not connect to Supabase. Safe private logs categorised the issue as certificate-file. Verified the secret filename and configured mount path, added native PGSSLROOTCERT in Render and redeployed; problem persisted. Added deploy/start.sh to validate/stage the mounted public CA into private storage readable by Apache workers, exporting both driver/application certificate paths without reducing verify-full. Dockerfile now uses this startup script. Added safe certificate existence/readability diagnostics. Hosted verification is ongoing; no successful database connection yet claimed. Public /.env and /database/submission_schema.sql were blocked during browser checks.

## 13 December — Render service created, build started

With user authorisation, AI transferred existing database credentials, APP_KEY and Paystack test secret into Render private environment settings using a temporary import file (removed after import). No secrets were printed or committed. Imported the existing public Supabase CA as secret file supabase-ca.crt; verify-full remains enabled. Confirmed Free selected, main branch, Dockerfile path ./Dockerfile and /login health check. Removed duplicate environment rows before deployment. Service srv-dcfgrp5g1s2s73ai7cgg created at https://estelley-goldleaf.onrender.com; first build dep-dcfgrpdg1s2s73ai7du0 started from 70412d6. APP_URL matches assigned URL. Build success and hosted functionality not yet verified.

## 13 December — Repository renamed and hosting sign-in opened

Following my request, renamed the public repository to JamesCK-AshesiAccount/estelley-goldleaf-ecommerce-finals-platform and updated the local origin URL. Render dashboard opened at its sign-in page; authentication is needed before creating the hosting service. No service deployed or credentials submitted in this step.

## 13 December — Public GitHub repository created

I confirmed JamesCK-AshesiAccount as the intended account and authorised repository creation. I used AI assistance to stage the reviewed application source, checked that .env, private storage and local agent files were excluded, committed the initial version (6e2f51d), and created/pushed the public repository https://github.com/JamesCK-AshesiAccount/estelley-goldleaf on main. Verified repository visibility and matching local/remote commit hashes. Original reference collections and private uploaded product images remain outside Git; public application assets are included. Hosting is not deployed yet.

## 13 December — GitHub preparation

I requested a repository under “jamesckashesi”. Local GitHub CLI is authenticated as JamesCK-AshesiAccount; requested literal account lookup returned 404, so account confirmation is pending before repository creation. Read-only source scan found no likely credential strings in candidate code/docs/config files (not a guarantee against every possible secret). .gitignore updated to exclude local agent tooling and original reference collections, alongside existing environment/storage exclusions. No repository or public upload is claimed at this stage.

## 13 December — Render packaging preparation

I used AI suggestions to add Dockerfile, .dockerignore, deploy/apache.conf, deploy/php.ini and render.yaml for PHP 8.3/Apache with PostgreSQL, mbstring and GD. Only public/ is served; private credentials and local uploads are excluded from the build. Production sessions use a writable private directory; CA file is expected as a Render secret file. Added docs/RENDER_SETUP.md with build, validation and persistence limitations.

No Docker executable is installed locally, so no container build or deployment success is claimed. The free host still needs durable product-image storage; sessions will be lost on restart. No Git remote is configured, credentials were not accessed, and no public deployment or monitoring was performed.

## 13 December — My self-reported declaration estimates

I reported design/layout 70% AI and 30% student, functional pages 50/50 to 60/40 in my favour, with AI assistance throughout. I used AI suggestions to help implement a shared top-of-page disclosure in app/Views/shared/ai-declaration.php, included by catalogue/header.php, auth/form.php and admin/header.php. Homepage uses design estimate 70/30; functional pages use the conservative 50/50 endpoint. Labels explicitly identify estimates and acknowledge rewritten AI-origin code; independently authored functions and an overall weighted estimate remain unverified. Updated CONTRIBUTIONS.md and AI_DECLARATION_DRAFT.md.

Validation: experience, accounts, catalogue, admin, care and orders isolated suites passed after the layout changes. Added a homepage declaration coverage assertion in tests/experience.php. No hosting changes made in this pass.

## 13 December — Submission compliance work, phase one

I used AI suggestions to change PaymentService.php to request card and mobile_money channels per official Paystack initialization documentation. Updated tests/payments.php and added a simulated successful mobile-money receipt/order assertion: 34 isolated checks passed; no gateway API request or real charge made. Updated docs/PAYMENTS.md.

Audited AI source comments; added missing project provenance comments to 11 source files, listed in docs/SOURCE_COMMENT_AUDIT.md. The first automated comment insertion swallowed same-line PHP imports in two templates; regression tests caught the issue despite syntax checks passing. Added the missing comment newline and reran all affected suites successfully. Across the pass, all ten isolated suites passed; syntax checked 101 PHP files.

Prepared database/submission_schema.sql from migrations 001–008 with migration-history records and transaction boundaries. This is a clean-database schema rebuild without users or private data, not a live database export; clean PostgreSQL import is outstanding. Added docs/SUBMISSION_CHECKLIST.md and docs/AI_DECLARATION_DRAFT.md. No fabricated percentages entered.

Hosting research verified PHP via Vercel’s community runtime and Render’s Docker support, free-instance idle sleep and ephemeral disk limitations. User questions pending: Render versus Vercel preference, and concrete independent contributions needed for the assignment’s page-level percentages. No hosting architecture adaptation or public deployment performed while those decisions remain pending.

## 13 December — Assessment audit, separate login and label removal

I requested assessment checks and removal of added indicative/illustrative labels. AI removed those repeated visible labels from customer templates, retained the single test-mode notice and the proposal/estimate distinction. Changed AuthController.php so successful registration redirects to login without creating an authenticated session, preserves pending care context and renews the session ID. Added two account regression checks. Email ownership verification is not implemented and is explicitly recorded as outstanding.

Changed templates: foundation.php, cart/index.php, catalogue/{index,show}.php, care/{form,request}.php, experience/{page,service}.php, shared/{home-project-note,home-equipment-card}.php. Added docs/ASSESSMENT_REVIEW.md with code evidence, test limits, a 15-minute rehearsal and independent student exercise. tests/accounts.php updated.

Validation: 47 account, 32 experience, 35 catalogue, 30 order, 90 care, 55 admin, 37 cart and 32 payment isolated checks passed. Source review covered server validation, database-owned roles, owner-scoped queries and filter allowlists. No new Supabase run, real payment, email activation or deployment is claimed.

## 13 December — Customer copy cleanup and deployment review

AI removed repeated demo/development wording and TODO markers from customer-facing templates, retaining one shared preview notice, indicative price labels and test-payment boundaries. Admin labels, internal is_demo flags, seeded IDs/slugs and test-only gateway restrictions remain unchanged. Sample product descriptions render a specifications-pending message; confirmed descriptions retain escaping. No real prices, policies or staffing claims were invented.

Files changed: app/Views/foundation.php; catalogue/{header,index,show}.php; auth/form.php; care/{form,request,services}.php; checkout/{form,order}.php; cart/index.php; experience/{page,service}.php; shared/{footer,home-project-note,home-equipment-card}.php; app/Services/{CareGuide,CareProgress,CareService,DeliveryDetails}.php; public/assets/catalogue.css; tests/{experience,catalogue,orders}.php. Added docs/DEPLOYMENT_READINESS.md.

Validation: all ten isolated suites (foundation, experience, accounts, catalogue, cart, orders, payments, admin, care, images) passed after updating copy assertions and explicitly testing both sample-description substitution and approved-description escaping. Catalogue/orders/care rerun after final service wording edits passed. Syntax check passed for 36 PHP view/test/service files before final wording-only service edits. Browser checked updated homepage and confirmed no visible demo/demonstration/TODO text; shared notice accurately identifies test mode. No real gateway call or database migration was made.

Deployment audit: inspected front controller security headers/error handling, configuration loading, encrypted PDO connection, Apache rewrite config, session production cookies and Git exclusions. This is not a comprehensive security audit or a hosted deployment test. Host compatibility, persistent sessions/uploads, production environment, final policy approval and full deployed transaction verification remain outstanding. No Vercel adaptation performed.

## 13 December — Homepage copy and neutral photo overlay

AI revised foundation.php homepage copy: explicit services and Greater Accra coverage in the hero, more concrete care descriptions, shorter request steps, concise diaspora message, organisation enquiry and equipment introduction. Retained demonstration notices, review-before-payment and medical-record limitations. Changed tokens.css from a green overlay to neutral black at 60% opacity; homepage.css gives the shorter privacy note supporting text size. No routes or business logic changed. All 32 isolated experience checks passed; browser review confirmed new copy and natural image colour.

## 13 December — Abroad image banner

AI copied the supplied desktop family-call image into public/assets/images/abroad-family-call.jpg (original unchanged), updated foundation.php, homepage.css and tokens.css. Centred the abroad section over the image with a dark contrast layer, retained the care request destination and privacy information, and placed the existing organisational enquiry below the banner. Image is visibly labelled illustrative. All 32 experience checks passed. Browser review caught the local static router not serving .jpeg; used the supported .jpg extension for the same JPEG bytes.

## 13 December — Homepage heading corrections

AI updated app/Views/foundation.php only for presentation: renamed the equipment heading to “Home Healthcare Essentials” with no italic span, and italicised the entire “Not sure which service fits?” heading. Existing typography, routes and application logic retained. PHP syntax checked.

## 13 December — Equipment section refinement

AI refined the homepage equipment presentation using shared tokens and a new shared/home-equipment-card.php partial. Updated foundation.php, homepage.css and tokens.css: editorial heading, shop link, consistent rounded photo tiles, intentional missing-photo placeholders, clearer prices and individual product links. No catalogue or checkout logic changed. All 32 isolated experience checks passed before removing redundant visible product-name suffixes from links. Browser review confirmed populated products, placeholder states and the narrow-screen layout. Real approved product photos and prices remain outstanding.

## 13 December — Header and care guidance refinement

I used AI suggestions to change foundation.php, homepage.css and tokens.css: removed individual white icon boxes in favour of a shared translucent header action surface; enlarged and centred the service guidance with editorial typography, italic emphasis and a primary CTA. Existing destinations preserved. All 32 isolated experience checks passed. Narrow-screen browser review confirmed the centred guidance renders as intended.


## 13 December 2026 — Request process card layout

- I used AI suggestions to help implement the requested three-card homepage process presentation: centred heading, large decorative step numbers, two white cards and a dark green final card. Copy describes the existing request, proposal and test-payment flow without adding staffing claims.
- Changed `app/Views/foundation.php`, added `app/Views/shared/home-request-step.php`, and updated `public/assets/tokens.css` and `public/assets/homepage.css`. Routes and transaction logic were not changed.
- Validation: PHP syntax passed; all 32 isolated experience checks passed. Browser inspection confirmed three equal 300px-high cards at 1440px and stacked cards at 390px with no horizontal overflow. Reviewed the rendered narrow-screen section.
- Outstanding: real operational details and photography remain subject to business approval.

# Development record

## 13 December 2026 — header contrast and reference copy restored

- I reported low-contrast utility icons over the hero and requested the supplied homepage wording. I used AI suggestions to restore the hero description, Explore our services label, care introduction and four service descriptions visible in the approved reference. Kept the italic The art of care hero label and existing lower-page operational explanations.
- Added token-driven white 48px surfaces with clearer 26px/1.8px-stroke account and bag icons; repositioned count badge within its surface. Homepage-only styling; routes and account/cart behaviour unchanged.
- Changed foundation.php, homepage.css and tokens.css. All 32 experience checks passed. Browser confirmed restored copy, white icon surfaces and no horizontal overflow at390/1280/1440; viewport reset.

## 13 December 2026 — reference layout restored with edited content retained

- I requested the original image-led layout while retaining the clearer content. I used AI suggestions to restore the serif/italic hero composition, image blend and four overlay service cards beside the introduction. Added exactly “The art of care” above the main headline in place of the previous healthcare label. Other slogan placements retain their earlier wording because this request specified the hero label.
- Retained five sections, practical copy, direct service links, one project notice and product-photo guards/placeholders. No routes, forms, data or transaction logic changed.
- Changed foundation.php, shared/home-service-card.php, homepage.css, tokens.css and relevant experience assertion. All 32 isolated experience checks passed. Browser confirmed hero slogan and five sections, four cards aligned in one desktop row at1440px without horizontal overflow, plus mobile render at343px. Viewport override reset.

## 13 December 2026 — edited homepage after external design critique

- I authorised the proposed editing pass. I used AI suggestions to reduce ten homepage sections to five, retained the approved main headline/slogan, removed extra slogans/eyebrow sequences and italic emphasis, replaced supporting copy with practical service/process descriptions, and consolidated organisation information beside the abroad-care section. No new operating facts invented.
- Four shared service-card instances now show distinct illustrative photo regions with text below on solid surfaces; no gradients or circular arrows. Hero photograph appears once. Existing images remain illustrative; real-care photography is visibly outstanding.
- Homepage product preview excludes the known watermarked demo monitor image using a presentation-only slug guard and supplies an identical-sized visible placeholder for missing/unreviewed images. This temporary guard must be removed after a reviewed replacement is uploaded. Prices/stock/cart records unchanged. Other shop/product pages are intentionally untouched by this guard.
- Added homepage.css and current-value homepage tokens.css (not the discarded component-kit palette), shared/home-service-card.php and shared/home-project-note.php. Conditional header/footer changes load the new presentation only on the homepage, with one project notice and a shorter footer. Other routes/forms/services unchanged.
- 32 isolated experience checks passed, covering existing public journeys, removed repetition, single hero use, one project notice, product-image exclusion/placeholders. PHP syntax passed. Browser DOM showed five sections, captions below images and no horizontal overflow at390/768/1440. No new real photography or completed commercial operations claimed.

## 13 December 2026 — warmer and larger global typography

- I reported that type felt cold and small across pages. I used AI suggestions to add typography.css as the final shared stylesheet for customer, account and admin pages. Libre Caslon Text replaces generic editorial serif; Source Sans 3 replaces Arial/system UI for reading and controls. Existing CSS font families now reference shared tokens, keeping functional headings sans-serif where appropriate.
- Root reading size is 18px at default browser settings; body, labels, controls and navigation use the shared scale. Supporting text increased to about17px, care-card descriptions18px, mobile hero description19.8px, desktop21.6px. Increased line-height and card heights to accommodate larger text. Responsive heading sizes retained and browser zoom remains usable.
- Downloaded four Latin WOFF2 faces (94168 bytes total) from Google Fonts, plus both upstream font licences. Served locally under public/assets/fonts with swap/fallbacks; no third-party font requests needed by customers. Added TTF to development router's static allowlist as a format fallback (actual downloaded files are WOFF2).
- Browser verified shared font-family rules, body18px and desktop description21.6px; mobile390px card text/labels/selects18px with page width390 and no horizontal overflow. Desktop1280px page width1280. Mobile/home and discovery/form screenshots inspected, temporary viewport reset. No transaction logic changed; no unnecessary transaction-suite repeat.

## 13 December 2026 — master brief applied across discovery and customer journeys

- Read James's entire 1557-line master design/CX brief and inspected the six official reference sites plus internal pages. Retained working commerce/security, identified disconnected public discovery, missing service overviews and thin account context. Detailed audit, sources, files, flows, defence prompts and limitations in docs/EXPERIENCE.md.
- I used AI suggestions to help implement public service pages, guided care discovery, loved-one context, dedicated organisation topics, care plans/about/support/explanatory policy destinations; shared menu/footer/design layer; progressive request steps with review and sticky estimate; account summaries from owned records; clearer bag/checkout copy; branded router recovery states and restrained admin styling. Removed unapproved 12-hour response target. No database migration or real pricing/clinical/staff claims added.
- Tests found shared navigation loop overwriting service-view variables; renamed menu locals and confirmed each service retains its own link/rates. Updated bag text assertion after deliberate terminology change. Added experience suite/task and care checks for recipient/topic persistence and array rejection.
- Observed 27 experience, 90 care, 45 account, 34 catalogue, 37 bag, 30 checkout, 32 fake payment, 55 admin and 19 image checks passed, plus foundation security checks. Browser confirmed discovery/service/login transition. Fictional static preview verified missing-date block, four steps, GHS1050 weekly estimate and Back preservation without any request/payment submission. Temporary preview server stopped.
- Homepage DOM layout widths matched 390/768/1024/1440. Browser/polish work is not a claim of production readiness. Exact business contacts/policies/standalone media, actual complete signed-in PostgreSQL journeys, Paystack test checkout, deployment and assignment submission artefacts remain outstanding.

## 13 December 2026 — quieter treatment from revised homepage reference

- I supplied a revised reference and requested less synthetic shine. AI updated the shared mark to an inline open three-leaf outline with equal-size names, reduced photo saturation/contrast via CSS, removed decorative radial glow and hover lifting/zoom, flattened plan panels and tightened desktop card proportions. Wide homepage header and hero now form one composition; mobile retains stacked readable text and photo.
- Browser-checked the updated hero, brand and care cards at the current mobile-width surface. PHP syntax checks passed for changed view files. Existing photo content is reused, not claimed to be new real-world photography. No business or transaction logic changed.

## 13 December 2026 — approved homepage implemented

- AI replaced the obsolete development checkpoint with a live responsive homepage matching the inspected approved reference: equal-size brand names, gold reference emblem, ivory/green palette, serif headline, hero, four direct care cards, tier overview, process and business introduction. Shared customer navigation, catalogue/forms and auth styling updated. Header/nav/actions are HTML; reference photo regions are SVG viewports over the approved composition, not an image-only homepage. Dedicated clean photography/logo files remain desirable before commercial release.
- Added brand.css, shared/brand.php and approved-care-reference.png public asset. CareController resolves allowlisted service_slug values against active database services, retains selection through login and rejects invalid slugs. Homepage works without a database query; request forms require services seeded.
- Observed browser render and mobile screenshots. Read-only layout check at 1440px reported page width 1440; at mobile 538px page width 538, no horizontal overflow. Desktop screenshot was clipped by the narrow browser surface, so desktop visual approval remains pending. Temporary viewport override reset. Checked actual photo cards and functional link targets in the page accessibility tree.
- Existing 87 care checks (including slug-based form navigation in isolation), 34 catalogue checks and 45 account checks passed. No live transaction, deployment or final design approval claimed.

## 13 December 2026 — Desktop images organised and browser upload confirmed

- I reported that product photo upload works. This is user-observed browser success; it is not an independently observed migration/test output.
- AI located and copied five clearly named product photographs (blood pressure monitor, digital thermometer, walking frame, first-aid kit, disposable gloves) and two design references from Desktop into website-assets/products and website-assets/references. Originals preserved; manifest records original names. Inspected the approved homepage composition and Seed inspiration. Did not assign source images to inventory or publish them automatically.
- Remaining release work: approved responsive visual design, complete browser/Supabase transaction and actual Paystack test flow verification, production hosting/HTTPS/environment/storage/background jobs, Git/source/SQL export, report/AI declaration and <=15-minute demonstration. Assignment-specific final checks still require latest four screenshots.

## 13 December 2026 — product image upload module

- I used AI suggestions to add migration 008 (image_filename), ProductImage sanitisation/storage, ProductImageController image delivery, protected admin photo action/form, catalogue image rendering and scoped CSS. Upload is a separate action after saving a product to keep stock/content changes independent. Added VS Code image test task.
- JPEG/PNG/WebP uploads: 4 MB input limit, 6000px per-side/12 MP bounds, GD decode and fresh JPEG re-encode to max1600px, random filenames, private Git-ignored storage outside public. Reject SVG/executables and arbitrary local files. CSRF, active administrator role and product version required; failed DB update removes new file; successful replacement removes old file. Image route hides inactive products/categories from guests.
- Observed: 19 isolated image checks, 55 admin checks and 34 catalogue checks passed. No actual browser multipart upload or Supabase migration 008 run. New catalogue query requires migration 008. Production needs persistent writable image storage, GD/fileinfo and backups; Supabase Storage remains an alternative if eventual host storage is ephemeral.

## 13 December 2026 — calculated care estimates

- I requested option-based calculation instead of an unexplained pending price. I used AI suggestions to add a tier rate × requested visits estimate, live external JavaScript preview, explicit per-week/per-month/whole-arrangement units and saved server-side rate/count/total snapshots. Single visits force count one. No age/living-status surcharges, invented discounts or staff availability claims.
- Added migration 007_care_estimates.sql with positive integer bounds and arithmetic consistency constraints; CareService, customer form/detail, isolated schema and tests updated. Institutional/unpriced requests still require manual quotations; an administrator's approved quote remains the payable amount.
- All 87 isolated care checks passed, including four arrangements, forged amount rejection and invalid visit counts. JavaScript syntax passed. Supabase migration 007 and live browser preview remain pending; no real payment made.

## 13 December 2026 — clear care pricing and next steps

- James identified confusing post-request expectations. I used AI suggestions to add pre-submission individual-visit tier prices from care_prices, recurring quotation explanation, free submission/payment-after-review guidance and account-update instructions. CareProgress supplies stage-specific messages for review, proposal, acceptance, payment review, confirmed, declined, cancelled and expired requests; list uses readable headings.
- Customer receipt explains no payment is due during review, displays saved expected visit fee or pending quotation and links to account tracking. Twelve-hour response target is explicitly a proposed demonstration policy; no actual staffing/SLA, email or SMS capability is claimed. Confirmed-start wording changed to proposed visit date/time.
- Existing verified-payment logic unchanged. 78 isolated care checks passed, including state guidance, payment-review no-repeat warning and expired proposal messaging. Remote/browser workflow remains to validate.

## 13 December 2026 — age entry field

- James clarified the desired controls: time dropdown and typed age field. AI removed age dropdown options; the existing numeric input (0–120, whole years) now renders. Server validation remains unchanged.

## 13 December 2026 — restored standard care dropdowns

- I reported that the wheel interaction did not work and requested the previous dropdowns. AI removed the wheel script, its form hook and scoped CSS. Age and time now use native selects, retaining existing values and server-side validation. No database changes.

## 13 December 2026 — wheel controls for care time and age

- I requested an Apple alarm-style scroll wheel. I used AI suggestions to add care-wheels.js and scoped CSS, enhanced time and age selects with centred scroll-snap lists, click selection, keyboard arrows/Page/Home/End, labelled listbox semantics and final submission synchronisation. No-JavaScript fallback remains a normal select; age choices are 0–120 and time choices retain 06:00–18:00 in half-hour steps. No age is assumed by default.
- Profile, form and stylesheet updated; existing server validation unchanged. All 71 isolated care checks passed; JavaScript syntax checked. Actual browser/touch interaction still needs visual validation.

## 13 December 2026 — clearer request instructions

- At James's request, AI replaced the technical scope/logistics label with “Anything else we should know about the arrangements?” for care and “Items and quantities required” for institutional enquiries. Added contextual examples and an accessible help description. Existing validation/storage and output escaping retained. PHP syntax verified.

## 13 December 2026 — practical care intake options

- I requested bounded time selection, patient age and intentional living arrangement options. AI expanded CareFormProfile and the care form with 30-minute choices from 06:00 to 18:00 inclusive, integer age 0–120, living arrangements, relationship to recipient, elderly support focus and nursing welcome-contact options. Fields remain optional and non-clinical; availability requires review.
- Dropdown values are allowlisted on the server, including time boundaries, and stored as readable labels in request details. Existing generic logistics fields remain; no database migration required. Combined details retain their 1500-character limit.
- All 71 isolated care checks passed, including saved age/living/time values, boundary times, invalid ages, forged dropdowns and rendered choices. No remote database or real gateway test claimed.

## 13 December 2026 — dedicated service request forms

- I requested service-specific pages with different headings and fields. AI updated CareController, AuthController, service discovery/form views and CareService, and added CareFormProfile.
- Selected service is fixed in the displayed form; active services and server prices remain validated. Four profiles ask optional non-medical logistics, validated to 200 characters each and saved in existing request details (combined 1500 maximum). No migration required.
- Preserved allowlisted service/kind context through login while retaining session regeneration. Personalised and institutional forms have distinct headings; organisation shown for institutions, bulk arrangements hidden for individual care.
- 58 isolated care checks passed, including four profile render/persistence/invalid-array checks. Canonical-slug profile tests run only in isolated SQLite to avoid collisions with seeded Supabase services. Browser and PostgreSQL follow-up remain pending.

## 13 December 2026 — local session storage repair

- Reproduced login CSRF failure across a fresh GET/POST. PHP logs showed permission denied writing XAMPP temp sessions.
- I used AI suggestions to change Security::startSession to use Git-ignored storage/sessions outside public for local/testing, creating it with mode 0700; failed session startup now throws instead of silently continuing. Production retains hosting session configuration.
- HTTP checks: fresh token passed CSRF; forged token returned 403. Fresh submission reached account handling but returned 503, so database-backed login is not verified from this environment. No password or token values recorded.

## 11 December 2026 — care and quotation module completed after reconnection

- Inspected saved files after the disconnect: migration 006, care services/model/controller/views, seed and route map all existed; wiring/tests remained incomplete. Finished route/navigation registration, customer/admin care links, service/quotation order presentation and sales separation.
- Added standard individual-visit request/availability acceptance, personalised recurring and long-term quotations, institutional/bulk enquiries, customer withdrawal, version/expiry checks, administrator review provenance and repeat-submit/acceptance handling. Tier fees and policies are explicitly demonstration defaults, not established operations.
- Accepted requests create a linked service/quotation order. Existing server-side Paystack verification is reused without duplicating payment truth. CareRepository derives confirmed from paid order + successful payment. Orders have no product inventory lines/delivery fee; fixed empty-ID product-lock handling so unpaid care cancellation/expiry works safely.
- Split care/quotation sales from product amounts and restricted product dispatch controls to product orders. Updated the admin test fixture to include order kind. No actual staff assignment, clinical assessment, real booking, payment API request or public deployment performed.
- Initial care suite caught a null/control character normalization edge case. Changed validation to inspect raw strings before trimming; dates use strict format guards before parsing.
- Final observed local tests: 46 care/quotation, 50 administrator, 45 account, 30 checkout and 32 payment checks passed. Relevant PHP syntax and task JSON checks passed. Test gateway only. Live migration 006, PostgreSQL care test, demo seed and browser workflow remain pending.
- Institutional bulk quotations currently record agreed scope/amount rather than invented SKU stock allocations. Media uploads, approved visual design, actual gateway/public webhook checks, concurrent worker verification, production roles/hosting and final submission artefacts remain outstanding.

## 11 December 2026 — item-sales reporting and access-control verification

- I requested tracking which items sell and reiterated access control. I used AI suggestions to add AdminRepository::soldItems, protected dashboard data wiring and an escaped Items sold table: current product/SKU, units, distinct paid-order count, saved line sales excluding delivery and latest sale. Ranked to 100 products. No additional schema migration or public reporting endpoint.
- Report uses only paid demonstration orders with successful verified payment records. Historical amounts use saved order-item totals even after catalogue prices change. Product visibility does not erase sales history.
- Expanded tests with pending/review item rows, per-product aggregates, saved-price invariance, report rendering and disabled-admin session invalidation. All 50 isolated admin checks passed; changed PHP syntax checks passed. Existing route-map tests deny customers across every admin page/action; writes retain CSRF, revoked roles are reloaded and guests redirect to login.
- Live PostgreSQL/admin browser validation remains pending. Migration 005 and local administrator provisioning are still required if not already performed. No gateway call, role promotion or real sale was initiated by AI.

## 11 December 2026 — administrator interface completed after reconnection

- Reconnected and inspected partial saved admin work. AdminController, AdminRepository, AdminService, migration 005 and four views had saved; remaining views/CSS/routing had not. Completed missing category/order views, admin CSS, explicit admin route map and local existing-account promotion script/task.
- Added explicit Back to shop/Home/Cart/Orders navigation to customer account. Admins have a separate workspace and role-based post-login destination; customer shop remains accessible. Retired the obsolete AuthController admin checkpoint and adjusted its role-read tests; actual admin authorization is now tested through the production route map.
- Admin product creation/editing includes categories, names/SKUs/slugs, text descriptions, exact GHS prices, initial stock, visibility and demo flags. Product editing does not replace stock. Stock deltas use atomic non-negative updates with a transactional administrator movement record. Version checks reject stale product edits.
- Added test-sales dashboard counting only verified successful paid demonstration orders and separate units/amount aggregates. Added order viewing and guarded sequential fulfilment stages; review/unverified payments cannot be fulfilled. No manual mark-paid endpoint or real delivery action added.
- Verified 44 isolated administrator checks and 45 account regression checks; PHP syntax and task JSON checks passed. PostgreSQL administrator test, migration 005, actual account promotion and browser validation remain pending. No payment API calls, account promotion or remote migration performed by AI.
- Tests use uniquely tagged fictional fixtures, commit where required by service transactions and clean only their own IDs. The PostgreSQL suite uses separate product IDs for multiple order lines to respect the real order_items unique constraint.
- No confirmed actual Paystack hosted-checkout result has been supplied yet; earlier PostgreSQL fake-gateway validation remains distinct from real gateway testing. Media uploads, service/quotation management, deployment and styling still outstanding.

## 11 December 2026 — test key configured privately

- I supplied the Paystack test secret through his local example-file edit. Located it without displaying its contents; moved PAYSTACK_SECRET_KEY into private .env and cleared the example placeholder. Other settings preserved; .env remains Git-ignored.
- PaystackClient accepted the test-key prefix and callback URL resolved to http://127.0.0.1:8080/payments/callback. This validates local configuration only, not the key against Paystack.
- No gateway request or payment initiated by this configuration check. Hosted test checkout remains the next user step.

## 11 December 2026 — PostgreSQL payment suite verified by James

- I supplied successful task output: scoped cleanup removed two fictional users and five empty test orders; migration 004_payments.sql applied; all 32 payment checks passed on PostgreSQL and fictional fixtures were removed.
- This verifies the real database payment queries/transactions with a fake gateway. No actual Paystack API call, hosted checkout, callback or remote webhook delivery is established by this test.
- Next validation: James creates a fresh demonstration order, opens hosted Paystack test checkout and confirms server-verified paid status. Only official test payment details should be used.

## 11 December 2026 — payment failure identified and scoped repair prepared

- I supplied read-only status: migrations 001–003 applied; payments/payment_events absent; retained fictional payment-test users 6 and 7. Missing migration 004 explains why the first payment initialization and subsequent payment-table cleanup failed.
- Added a development-only repair task scoped exactly to inspected IDs 6 and 7. It verifies the fixture name/email pattern, customer role, common run tag, exact initial fictional order fields, zero order items and no payment records before any deletion. Uses a transaction/row locks; no stock restoration is needed for these empty fixture orders. Refuses unexpected data and does not broadly delete by prefix.
- Repair guard tests passed on isolated SQLite: unrelated user protected, nonempty orders/payment records block cleanup, valid fixture-only removal succeeds and repeated removal is harmless. Syntax/task JSON checks passed.
- Remote cleanup and migration have not been run by AI because the execution session cannot resolve the database host. Next user tasks: scoped cleanup, apply migration 004, rerun PostgreSQL payment suite. No Paystack API call or financial transaction occurred.

## 11 December 2026 — PostgreSQL payment-test failure investigation

- I supplied a PostgreSQL payment-test failure before any PASS output, followed by fixture cleanup failure. Exact server-side cause is not yet known; do not label it a Paystack API failure because this suite uses a fake gateway.
- Agent database connection remains unavailable at DNS resolution, so direct remote inspection could not be completed.
- Added a read-only database status task to list expected table presence, migration names and strictly matched fictional payment-test user IDs. It does not mutate rows or print credentials/customer records.
- Added payment-test schema preflight before fixture creation and safe SQLSTATE/stage diagnostics, including retained fixture IDs if cleanup fails. No previous failed-run fixtures have been deleted or assumed absent.
- Local regression after the diagnostic changes: all 32 isolated payment checks passed and fixtures cleaned. PHP syntax/task JSON checks passed. Awaiting user's read-only status output before deciding a migration or targeted cleanup repair.

## 11 December 2026 — Paystack test integration and contribution review

- Reviewed current saved CartController: James changed removal/success/error wording. Preserved his edits. The add/update branch is still shared. James also reports independently rewriting all code; that extent remains user-reported, not a measured authorship percentage. Added docs/CONTRIBUTIONS.md to distinguish observed work and reported work.
- I used AI suggestions to add migration 004; PaymentGateway/PaystackClient, PaymentService, PaystackWebhook, PaymentRepository, PaymentController; worker script; fake-gateway tests; payment forms/receipt status and VS Code tasks. Modified Router for the explicit signed webhook POST, front controller to skip session startup only for that endpoint, order retrieval/view and example webhook-secret placeholder.
- Test keys only; hosted card checkout; saved order amounts; ownership checks; API verification of domain/reference/amount/currency/email; unique gateway receipt IDs; atomic receipt/order finalization; late confirmations recorded for review. No card data or raw webhook payload stored.
- Modern whsec timestamped signature and legacy HMAC formats implemented from current Paystack docs. Signed success events queue durable minimal receipts; background worker verifies via API. No actual webhook endpoint deployed or cron configured.
- Final isolated tests: 32 payment checks, 30 checkout regression checks and eight foundation checks passed. New/changed PHP syntax and task JSON checks passed. No actual Paystack API call was made; fake gateway used throughout.
- Private key check reported PAYSTACK_SECRET_KEY missing at this checkpoint. User confirmed owning a Ghana/GHS test environment and can enter the key privately. Migration 004, PostgreSQL payment test, actual test-card flow, callback/webhook validation and concurrent worker verification remain pending.
- No real financial transaction, refund, external message or deployment initiated.

## 11 December 2026 — checkout and order creation

- AI created migration 003_orders.sql; OrderRepository; CheckoutService, ReservationService, DeliveryDetails and AccountAccess services; CheckoutController; three checkout/order views; expiry script; checkout tests and VS Code tasks. Updated AuthController to share account checks and return customers to checkout after login, route registrations, cart checkout link and account orders link.
- Development defaults explicitly labelled: GHS 30 delivery fee, Greater Accra delivery coverage, 20-minute stock reservation, all orders demonstration-only. No real price policy, medical details, payments or delivery commitments established.
- Orders/items/totals and stock deductions share a transaction. PostgreSQL product locks use ascending IDs; a unique customer/request key prevents duplicate orders. Prices are snapshotted; stale quotes are rejected. Owner-scoped queries protect reading/cancelling orders. Cancellation/expiry locks the order and restores stock once.
- First isolated run failed because the test fixture kept a SQLite RETURNING cursor open across service commits. Closed the fixture cursor; rerun passed. This was a test harness issue, not a verified remote database failure.
- Final isolated checkout run passed 30 checks, including forced rollback after deduction and old-form replay preserving a new cart. Account regression passed 44 checks. New/changed PHP syntax checks passed; task JSON parsed.
- Live migration, PostgreSQL checkout run and browser checks are pending. PostgreSQL test expects 29 checks because the forced failure trigger is SQLite-only. Tests use committed fictional fixtures and clean only their own IDs; cleanup failure is an explicit stopping condition. Actual concurrent worker races remain untested.
- Existing independent CartController message exercise remains unchanged at inspection; do not claim independent code contributions.
- No payment API call or real transaction initiated. Scheduled expiry worker is not deployed; local expiry runs on relevant pages or the explicit cleanup task. Paystack test integration is next.

## 11 December 2026 — shopping cart

- James directed continuing functionality before styling and reported the preceding catalogue tasks worked. No exact catalogue task output or item counts were supplied in that report; do not invent them.
- I used AI suggestions to add SessionCart, CartService, CartController, cart view, cart tests and VS Code cart test tasks. Modified ProductRepository with prepared batch ID lookup, AuthSession to retain guest cart through login, catalogue detail/header, CSS for basic cart layout and public route registrations. No new brand design or database migration introduced.
- Cart implements add/update/remove, combined duplicate quantities, current-price subtotals, stock/visibility validation, CSRF-protected POST writes, cart count, empty/issues states and guest-to-login retention. Logout/timeout clears the cart. No inventory reservation, order, delivery charge or payment is implemented in this module.
- Verification: 37 isolated cart checks passed; account regression 44 and catalogue regression 34 passed; changed PHP files passed syntax checks and task JSON parsed. PostgreSQL cart and browser checks are pending user execution from VS Code.
- Independent code exercise left for James: distinguish add/update/remove confirmation messages in CartController without changing behaviour/security. Not yet completed or attributed as independent code.

## 11 December 2026 — product catalogue module

- I used AI suggestions to help implement product/category migration 002, separate demonstration seed and development-only seed command, ProductRepository, CatalogueFilters, Money helper, CatalogueController, catalogue views/CSS and tests/catalogue.php. Registered /shop and /product routes; linked shop from the temporary homepage and account page; added VS Code catalogue test/seed tasks.
- Catalogue includes search, category/price/availability filters, allowlisted sorting, pagination, detail pages and empty/error states. Prices use integer pesewas. Active category and product flags restrict both listing and direct detail access.
- Six fictional product records proposed for the development seed, explicitly labelled demo. No established prices, stock, medical claims or operating suppliers invented. No seed or live migration performed by AI.
- First isolated test run passed 34 checks. PHP files passed syntax checks. Added a similar-name fixture so wildcard escaping tests detect an actual overbroad result; final rerun recorded below.
- Final isolated rerun passed all 34 checks with the wildcard near-match fixture. VS Code task JSON parsed successfully. Live PostgreSQL migration/test/seed and browser/mobile checks remain pending; no successful remote catalogue operation is claimed.
- Account browser checks were not explicitly reported for every case; user said everything else was fine and requested the password change. Do not invent detailed user test outcomes.
- James's independent task is browser catalogue filtering and product lookup after running migration/test/seed tasks. Cart, checkout, payments, service/quotation workflows and product administration are still outstanding.

## 11 December 2026 — revised registration password rule

- I requested replacing technical byte/passphrase helper copy with a minimum of 12 characters, a capital letter and a special character such as %, ^, & or *.
- AI updated registration form help and browser pattern, AuthService server-side validation, account tests and account documentation. The internal bcrypt byte limit remains enforced without technical jargon in the user flow.
- Registration requires an ASCII A–Z capital and a Unicode punctuation/symbol character. Spaces alone do not count as special characters. Login accepts existing valid credentials without retroactively applying the new registration composition rule.
- My contribution: requirement and wording direction; implementation remains AI-assisted. No database migration is needed.
- Verification: 44 isolated account checks passed, including the new composition cases; seven JavaScript pattern checks passed under the browser pattern's Unicode mode; changed PHP files passed syntax checks. No live account passwords were changed.

## 11 December 2026 — migration and PostgreSQL account test passed

- I reported both migration and PostgreSQL test tasks succeeded. Supplied test output confirms PostgreSQL account creation, lookup, password hash, duplicate prevention, SQL parameter binding and attempt limits passed; fictional rows rolled back.
- Account schema is now reported installed on the development Supabase database. No payment or real medical/customer information was involved.
- Updated README to reflect the actual checkpoint. Earlier pending statements remain historical entries, superseded by this verification.
- Browser check remains outstanding: create a fictional account, sign out, confirm /account redirects to login, sign back in, and confirm /admin refuses a customer. James will perform these checks from the local server task, supplying observed results before they are marked complete.

## 11 December 2026 — user verified PostgreSQL connectivity

- I ran the VS Code connection task and supplied its output: PostgreSQL connection succeeded. The command opens PDO and runs SELECT 1. This is user-observed verification from his Terminal, not a successful connection from the agent's restricted execution session.
- Reviewed the existing account migration and prepared statements before application. Private schema has public grants revoked; runtime least-privilege role remains outstanding.
- I used AI suggestions to add tests/postgres_accounts.php and its VS Code task. It exercises real PostgreSQL account queries and counter upserts inside a transaction, then rolls back fictional test rows. It has not run successfully yet; the migration must be applied first. Sequence gaps after rollback are expected.
- Next practical steps for James: apply migrations, then run the PostgreSQL account test and browser registration/login checks. No completed migration is claimed yet.

## 11 December 2026 — certificate and private configuration

- User attached the Supabase Root 2021 CA certificate. Installed the exact attachment as storage/supabase-ca.crt, outside public/. Parsed certificate successfully; validity ends 26 April 2031. This checks the file format/dates, not a live server handshake.
- Found the user's saved database values in .env.example while .env fields remained empty. Moved those values into private .env without displaying credentials and restored the public example template. Preserved APP_KEY and set DB_SSLROOTCERT to the installed certificate path. Confirmed .env and certificate are Git-ignored; .env.example has never been tracked in this repository.
- Connection test failed at DNS resolution. Both the configured pooler host and supabase.com failed resolution from this agent execution session. No password authentication, TLS handshake, SQL query or migration succeeded.
- Added a ten-second PostgreSQL connection timeout to bound failed connection attempts. User must run the existing VS Code connection task to distinguish agent-session networking from Mac/network configuration.

## 11 December 2026 — official Supabase skills installed

- I requested `npx skills add supabase/agent-skills`.
- Installed both official skill folders using the bundled Codex GitHub installer, scoped to this project's .agents/skills directory. Used the normal sandbox successfully after escalation was unavailable. No npm package was executed.
- Source: https://github.com/supabase/agent-skills (main at installation). Files copied unchanged; no skills authored or modified. Inventory consists of Markdown instructions/references/assets, with no executable scripts in the installed folders.
- Reviewed main instructions before installation. Skills provide guidance; no MCP setup, credential grant, database connection or migration was performed by this installation.
- Main file SHA-256 values: supabase 697e0e949f97621c6fc1784169eb3ccbf673747d6bb8299a52962d3d84d93dc6; supabase-postgres-best-practices ad65e776f45e761bafc609d3f506c77c1032225aa65e0c4c02f241b8071e5855.
- Skills will be discoverable for subsequent turns in this project. PostgreSQL/SSL setup remains the next application step.

## 11 December 2026 — accounts and Supabase preparation

- User confirmed creating the Supabase project independently.
- Verified saved account implementation after desktop reconnection. The interrupted guide/task patch had not saved; recreated docs/ACCOUNTS.md and database/account VS Code tasks.
- AI created app/Core/AuthSession.php, ValidationException.php; app/Models/UserRepository.php, RateLimiter.php; app/Services/AuthService.php; app/Controllers/AuthController.php; app/Views/auth/{form,dashboard,admin}.php; database/migrations/001_accounts.sql; scripts/setup.php, database.php; tests/accounts.php. Modified public/index.php, Security.php, foundation view/CSS and .env.example. These account files were implemented on 10 December before disconnection.
- I used AI to help generate the private local APP_KEY through scripts/setup.php; no secrets printed or committed. Actual database settings are pending.
- Observed verification before interruption: 35 account integration checks and eight foundation checks passed. Account suite uses isolated SQLite and real PHP sessions. PHP syntax checks passed for files present then. Live PostgreSQL and browser verification not claimed.
- PostgreSQL test-file creation was interrupted and did not save. No PostgreSQL integration test has run. Account guide records the outstanding controls and academic explanations.
- No live database migrations, customer records, administrator provisioning, payments, GitHub push or deployment performed.

## 10 December 2026 — VS Code workspace

- User directed development in VS Code and Git submission at the end.
- I used AI suggestions to add .vscode/settings.json to select the installed XAMPP PHP validator and .vscode/tasks.json for starting the local server and running foundation checks.
- VS Code is installed. No Git remote is configured yet; publishing remains outstanding.
- These editor settings use James's Mac PHP path. Application source remains independent of this editor path.

## 10 December 2026 — inspection and foundation

### Evidence inspected

- Current desktop workspace was empty of application source.
- XAMPP PHP 8.2.4 is installed at `/Applications/XAMPP/xamppfiles/bin/php`; PDO PostgreSQL, cURL, OpenSSL, sessions and mbstring are present. PHP is not on the shell PATH. Git 2.54.0 is installed. Composer was not found on PATH.
- Inspected Shoppn core/core.php, core/paystack.php, core/db_class.php, actions/process_payment_action.php, actions/login.php and classes/CustomerClass.php. This was a selective review, not a complete security audit.
- Reliable ideas identified: prepared queries, password_hash/password_verify, session_regenerate_id after login, CSRF checks and server-side payment verification. No Shoppn source was copied into this application. Its mysqli database implementation is incompatible with the chosen PDO PostgreSQL layer.
- Located the latest four assignment screenshots by filename: 22.56.07, 22.56.18, 22.57.46 and 22.57.37 on 9 December. Image reads returned no pixels/text. Their requirements remain unverified; older assignment documents were not substituted.
- Located Estelley Goldleaf Care Homepage.png and Elegant Estelley Goldleaf Logo.png. Homepage extracted text supports the stated navigation and headline; actual visual inspection was unavailable. Download helper failed with a hosted-app DNS error. No assets were installed and no new brand design was substituted.

### Contributions

- User supplied the business context, scope, proposed stack, security requirements, design constraints and learning protocol.
- AI inspected the environment and selected Shoppn files; wrote every application file at this checkpoint, the tests, example configuration and documentation.
- User independent code contributions: none observed yet. Do not assign percentages.
- Every PHP file and stylesheet identifies AI assistance in a source comment. This is an interim provenance record; the assignment's exact declaration format remains unverified.

### Decisions and implementation

- Start a clean PHP project in the current authorised desktop workspace, leaving Shoppn unchanged.
- Use an explicit route map and a single public entry point. Keep private code and configuration outside the web document root.
- Use server-rendered PHP initially: direct alignment with the course stack and fewer frontend/backend moving parts. React could add interactivity later, but is not required for the three transaction flows.
- Build PostgreSQL PDO support without connecting or migrating any existing database. Native prepared statements enabled; encrypted transport required and certificate verification is the default.
- Add CSRF and output-escaping helpers, secure cookie settings, strict session mode and restrictive baseline response headers. Authentication, authorisation, session expiry and login throttling remain outstanding.
- No payment keys were read, copied or reused. No real or test transaction was initiated.
- Hosting remains provisional: Vercel PHP uses a community runtime; independent PHP hosting is the simpler candidate. Actual provider compatibility has not been established.

### Files created

`.gitignore`, `.env.example`, `bootstrap.php`, `app/Core/{Config,Database,Router,Security}.php`, `app/Controllers/FoundationController.php`, `app/Views/foundation.php`, `public/{index,router}.php`, `public/.htaccess`, `public/assets/foundation.css`, `storage/.gitkeep`, `tests/foundation.php`, `README.md`, `docs/DEVELOPMENT_LOG.md`, `docs/LEARNING.md`.

### Errors and resolution

- PHP not on PATH: use the existing XAMPP PHP binary explicitly.
- Reference download DNS failure: stopped; visual fidelity and screenshot compliance remain unverified.
- First test run printed progress before a header check: added an outer output buffer in the CLI test script. Final results are recorded below after rerun.
- Local server failed to bind 127.0.0.1:8080 with Operation not permitted. No browser or HTTP check is claimed; user Terminal execution is needed.

### Outstanding work

1. Inspect actual approved assets and latest four screenshots.
2. Verify the local server from user Terminal and check desktop/mobile layout.
3. Configure and test Supabase connection; design and run PostgreSQL migrations.
4. Implement customer authentication and role permissions.
5. Product discovery, cart, checkout, inventory and orders.
6. Service requests, availability confirmation, quotation review/acceptance and booking management.
7. Test-only Paystack integration, idempotent verification and transaction integrity.
8. Administrator/customer dashboards and institutional requests.
9. Deployment compatibility and live deployment, SQL export, report, AI declaration and video script.

## Reference links consulted

### Final checkpoint validation

- All eight CLI security/routing assertions passed without warnings after the test-buffer fix.
- All ten PHP source files passed PHP syntax checking (nine in app/public/tests plus bootstrap.php).
- Local Git repository initialised. No commit, remote, push or external deployment performed.
- Browser/HTTP, PostgreSQL connection, Apache configuration and end-to-end commerce remain untested.

- https://vercel.com/docs/functions/runtimes
- https://supabase.com/docs/guides/database/connecting-to-postgres
- https://supabase.com/docs/guides/platform/ssl-enforcement

These support provisional architecture decisions; they do not establish a successful connection or deployment.


### Browser tab icon — 13 December 2026
- I used AI to help extract the existing three-leaf logo paths into public/favicon.svg; retained brand gold on green with a slightly heavier stroke for small sizes.
- Added shared favicon partial to customer, authentication and administrator document heads. No routes or transaction logic changed.
- Validation: PHP syntax for modified views; SVG XML and original-path comparison. Deployment remains separate while automatic deployments are paused for recording.


## 13 December — My comment and documentation revision

I requested first-person comments and repository documentation. I used AI to help reword the attribution: I used its explanations and suggested code, then copied, edited or reworked suggestions as needed. I kept AI assistance explicit, preserved the existing commit history and did not turn rewriting into a claim of independent origin. PHP non-comment tokens were checked unchanged; I updated the homepage disclosure assertion to match my already-deployed 55/45 declaration. Historical entries describe the state at their recorded stage.


## 13 December — Paystack checkout redirect

I reported checkout stopping before Paystack opened. I used AI to help inspect the browser console, which showed form-action self blocking the external redirect. I kept the existing policy and allowed only https://checkout.paystack.com as the additional form destination. The gateway URL validator still requires that exact HTTPS host. No payment verification or live-key restriction was removed.
