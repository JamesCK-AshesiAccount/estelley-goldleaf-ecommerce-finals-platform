# Service booking, personalised quotations and institutional enquiries

## Implemented flow

Customers browse /care and submit a request while signed in. Individual visits have demonstration prices by tier. An administrator reviews the request and either proposes availability at that saved fee, issues a custom quote, or declines it. Customers review the date, scope, amount and validity period before accepting. Acceptance creates one service/quotation order linked to the existing Paystack test-payment flow. Booking confirmation is derived from order paid + payment success, not from a callback query string or an editable request flag.

Supported tiers: Essential Care, Signature Care and Goldleaf Private. Arrangements: individual visit, weekly, monthly and personalised long-term care. Weekly/monthly/long-term requests require a quotation; no visit counts, clinical scope or staffing levels are invented. Adult day care is not offered.

Institutional requests collect organisation name and non-medical scope/bulk item descriptions, then follow administrator quotation and customer acceptance. Bulk tiers have no commercial meaning and are not displayed on their detail/list summary. Bulk quote orders do not invent SKU quantities or reserve catalogue stock: structured SKU/warehouse allocation for an eventual real institutional order remains a commercial extension.

## Activation

Run these VS Code tasks in order:

1. Estelley: apply database migrations — expected 006_care_requests.sql. It adds care tables and order kind/summary. Earlier pending migrations are applied first.
2. Estelley: test PostgreSQL care and quotations — uses fictional fixtures, a fake gateway and real service transactions. No Paystack API is called.
3. Estelley: add demonstration care services — adds the four service listings and explicit demonstration tier fees. Existing records are not overwritten.

Open http://127.0.0.1:8080/care. Customer management is /care/bookings; administrator management is /admin/care. Use the existing local administrator provisioning task if your intended account has not yet been promoted.

Demonstration seed fees per individual visit: Essential GHS 200, Signature GHS 350, Goldleaf Private GHS 500. These are illustrative placeholders for every seeded service, not established business pricing, benefits or visit durations. Display banners identify this. Use only fictional contacts and locations. The prototype does not schedule or promise real healthcare staff.

## Tables and files

| Location | Purpose |
| --- | --- |
| database/migrations/006_care_requests.sql | Services, tier fees, requests, review provenance and linked orders |
| database/seeds/demo_services.sql | Four explicitly illustrative services and tier fees |
| app/Services/CareService.php | Request validation, administrator proposals, versioned acceptance and withdrawal |
| app/Models/CareRepository.php | Owned customer reads, protected admin reads and derived confirmation |
| app/Controllers/CareController.php | Forms, role/ownership checks, repeat-submit handling and redirects |
| routes/care.php | Customer/admin route map, shared with route tests |
| app/Views/care/ | Discovery, request form, customer/admin lists and proposal detail |
| scripts/seed_services.php | Development-only care seed |
| tests/care.php | Isolated suite or real database using --postgres |

care_services and care_prices separate service descriptions from tier fees. care_requests saves the requested service/tier/arrangement, preferred date, logistics, original standard fee, administrator proposal/quote, reviewer/time, version and optional order ID. Foreign keys/indexes cover users, services, reviewers and linked orders. orders.kind distinguishes product, service and quotation transactions. Product-sales metrics exclude care/quotation amounts; the dashboard reports care/quotation revenue separately within verified total test revenue.

## Access, pricing and data integrity

- Customer reads include user_id in SQL. Another account receives 404 for a request detail and cannot accept or withdraw it.
- Admin care list/detail/response routes require a current active administrator role. The service repeats the role check for proposal writes; a disabled/revoked administrator cannot issue a quote.
- Every write is POST + CSRF. New-request forms have an additional session request key so repeating the same completed browser submission does not create another request. This session mechanism is not a cross-device idempotency system.
- Preferred dates and confirmed times are parsed/validated; array input, invalid tier/region/phone/control characters and inactive services are rejected. Raw input is checked before trimming so a trailing null/control character cannot be hidden by normalization.
- Amounts come from care_prices or the administrator's validated quotation, not customer-submitted price fields. They use integer pesewas.
- Proposals are valid until the earlier of seven days or the proposed start. Expired proposal acceptance is rejected and its acceptance button is hidden. Administrators may issue a revised proposal, which increments the request version and records the reviewer/time.
- Acceptance locks the owned request, validates current version/expiry, creates the linked order and marks the request accepted in one transaction. Repeated acceptance returns the existing order rather than creating a second charge target.
- Accepted service orders have no physical stock lines and no invented product delivery fee. Their payment window is up to 20 minutes, bounded by the proposed start. Cancelling/expiring an unpaid service order uses the existing reservation service without trying to lock an empty product list.
- Product dispatch controls reject service/quotation orders. Care requests have their own management flow; no courier or staff assignment is executed.
- Confirmation uses verified payment state. Pending/failed/review payments do not confirm bookings. A late payment remains subject to the existing payment-review rule.
- Descriptions, proposals, names and logistics are escaped at the HTML boundary. Forms explicitly exclude medical records and request fictional data. The application does not attempt to determine clinical suitability automatically.

## Browser test / independent task

As a customer request one individual visit. Before review, confirm no payment action is available. As an administrator open Care & quotations, confirm a future date/time and save a clear demonstration proposal. Return as the customer, accept the proposal and inspect the linked order's fee and zero product-delivery charge. Complete a Paystack test payment only with test details; the care request should then display confirmed.

Repeat with a weekly or institutional bulk request: it must require a quote. Verify that the customer sees the proposed amount and cannot accept an older version after the administrator revises it. Use separate browser profiles or sign out/in to test distinct customer and administrator accounts. Report observed outcomes before recording them as passed.

## Defence questions

| Question | Reasoning and code |
| --- | --- |
| How is this different from buying a product? | A service requires availability/scope review before acceptance; no warehouse units are sold. CareService responds/accepts, while product checkout reserves stock. |
| Why do recurring arrangements require a quote? | The business has not determined visit counts, duration or commercial pricing. The application supports agreement without inventing those facts. |
| Can a customer edit the price before payment? | Standard fees and quotation amounts are read on the server. Acceptance creates a saved-price order that PaymentService verifies against Paystack. |
| How does a stale quotation fail safely? | The request version and validity/start timestamps are checked while its row is locked. A revised proposal must be reviewed again. |
| Why derive confirmed rather than update a second payment flag? | The existing payment ledger is the authority. CareRepository joins it to produce confirmation, avoiding conflicting truths in multiple tables. |
| How are institutional requests handled? | Organisation/logistics/scope enter the same quote-review flow. The prototype does not claim SKU-level bulk stock allocation. |

## Verification and limits

46 isolated care/quotation checks passed. Admin regression 50, account regression 45, checkout regression 30 and payment regression 32 also passed after integration. Relevant PHP syntax/task JSON checks passed. PostgreSQL care migration/test, seeding and browser role-switch flow are pending user execution. No actual Paystack API call was made by these tests.

Test fixtures use uniquely tagged fictional users/services/requests/orders and remove only their own IDs. The test commits transactions where required by application services, then cleans fixtures in finally; stop on any cleanup error. Concurrent PostgreSQL worker races are still a separate validation requirement.

Commercial extensions still needed: actual staffing/clinical suitability workflow, booking-resource/calendar conflict handling, contract and refund/cancellation policies, structured institutional SKU allocations, notifications, price/terms management beyond the demo seed, production data retention and a full security/deployment review. Product media and final branding remain separate unfinished modules.

## Calculated estimates (migration 007)

For a selected priced service, estimated total = saved tier visit rate × requested visits. Individual visit forces one; weekly count is per week, monthly per month and long-term count covers the requested arrangement. Customer chooses visit count; no discount, clinical surcharge or package duration is assumed. Server ignores submitted money and snapshots rate, count and total. Browser preview is advisory; administrator proposal and subsequent acceptance determine the actual saved payment order. Institutional bulk/unpriced requests need a manual quote. Apply migration 007 before submitting requests.
