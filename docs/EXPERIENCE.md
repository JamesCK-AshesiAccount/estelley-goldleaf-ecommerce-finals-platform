# Customer experience implementation — 13 December 2026

## Audit and decisions

Retain PHP MVC, current schemas, native inputs, ownership/role checks, prepared SQL, CSRF, payment verification, stock reservations and estimate snapshots. Improve transitions and information hierarchy rather than replace transactions. Add public service overviews and guided discovery before authentication; service, relationship and arrangement choices carry into the existing protected request.

The supplied master brief is the governing design direction. Reviewed official reference homepages and internal service/product/onboarding pages: Apple shop/buy-iphone and buy-iphone/iphone-18-pro; Venelle Life membership; Clinique La Prairie programs/revitalisation; Sollis Health membership; The Lanby discovery-call-request; Seed daily-synbiotic. Transferable observations: separate exploration from configuration/purchase, explain service scope and price, use human-centred service language, keep product education close to purchase. No proprietary brand content or medical claims copied.

Source URLs:
- https://www.apple.com/shop/buy-iphone
- https://www.venellelife.co.uk/membership
- https://cliniquelaprairie.com/programs/revitalisation/
- https://www.sollishealth.com/membership
- https://www.thelanby.com/discovery-call-request
- https://seed.com/daily-synbiotic

## Implemented

- Shared navigation with native accessible details menus, functional care-plan/organisation/about/support destinations, restrained footer and explanatory policy-information page. No fabricated support contact or unapproved commercial policy.
- Homepage keeps approved headline, hero and four image cards. Cards now lead to a specific public service overview; Find your care leads to non-clinical guided discovery. Added loved-one pathway, arrangement explanation, actual database product preview and organisation section.
- Four service pages explain proposed suitability/scope/boundaries, show server-held demo rates, FAQs and contextual request action. Inactive/unlisted services are not bookable. Care directory uses image rectangles.
- Care form groups recipient/support, schedule, contact and review into progressive JavaScript steps. Back retains controls, native validation blocks incomplete steps, final review uses textContent. Without JS, normal form controls remain visible. Sticky estimate on desktop; stacked on mobile. Age numeric and time dropdown retained.
- Recipient name/relationship saved as non-clinical request details, with no access grant to medical data. Institutional enquiry has its own topic and organisation controls, with hidden non-commercial tier/arrangement defaults. Topic is validated and saved in scope text. No new schema needed.
- Request acknowledgement shows GHS0 due while awaiting review, saved calculated estimate and account tracking. Removed the proposed 12-hour response target entirely.
- My Care shows only the signed-in customer's recent saved care requests and orders. If summary queries fail, it displays an unavailable message and working links rather than invented records.
- Catalogue/product/bag/checkout share navigation/footer, consistent Shopping Bag wording, clearer payment-stage explanation and expandable product/delivery information. Existing payment and inventory rules unchanged.
- Branded router 404/405/CSRF error pages explain recovery. Existing controller-specific plain errors are still a polish item. Admin retains functional dashboard/table layout with restrained shared branding.

## Files and flow

ExperienceController and routes/experience.php serve public pages. CareGuide supplies service explanations and a fixed practical discovery mapping; it is not a diagnostic model. CareRepository provides active services and rates. CareController retains incoming allowlisted context through login and passes it to the request view. care-steps.js only manages presentation and review; CareService still validates fields and computes estimates. Existing admin response, acceptance and PaymentService verification remain authoritative.

experience.css applies reusable editorial/transaction layouts. shared/footer.php and catalogue/header.php unify customer pages. AuthController loads scoped account summaries. Router renders a shared recovery view. No additional frontend framework or external scripts.

## Observed validation

- 27 isolated public experience checks: four services/rates/context, invalid/hidden services, seven public destinations, discovery mapping, unsure path, malformed parameters, homepage actions and menus.
- 90 care, 45 account, 34 catalogue, 37 bag, 30 checkout, 32 fake payment, 55 admin and 19 image checks passed; foundation security checks passed. No external payment call made by these tests.
- Live browser: parent + nursing discovery -> correct public nursing page -> login when arranging. Post-login completion still needs the user's signed-in test.
- Fictional static form preview: all four steps, missing-date validation, weekly Signature three-visit estimate GHS1050, review and backward preservation. No request submitted. Temporary preview server stopped.
- Homepage layout widths matched viewport at 390/768/1024/1440. Tablet card density improved after initial measurement; final visual approval remains user-led.

## Remaining before release

Actual full PostgreSQL/browser journeys and Paystack test checkout, public deployment/background workers, concurrency verification, business-approved contacts and policies, dedicated clean photo/approved logo assets and image rights, typography/spacing polish across dense pages, final source/SQL/report/AI declaration/video packaging. No real staffing, emergency service, clinical record portal, automated notifications, refunds or medical updates are offered. Current logo asset is the existing inline implementation; an exact standalone approved vector remains preferable.

## Defence prompts

Why public service pages before login? Customers can understand the offer before committing account details; writes remain authenticated. Why progressive enhancement? JavaScript improves navigation while PHP remains the validation/payment authority and native controls still work without JS. Why not charge the estimate immediately? Availability and scope must be reviewed, and the formal accepted proposal determines the payable order. Why a fixed discovery mapping? It routes practical customer intentions to known services without claiming medical assessment. Why shared headers/footers? They keep navigation and recovery consistent; local variable names must avoid overwriting the view's selected service (a regression test caught and fixed this).
