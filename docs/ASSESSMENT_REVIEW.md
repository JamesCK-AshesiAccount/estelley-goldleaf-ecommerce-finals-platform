# Assessment review and demonstration guide

13 December 2026. I used AI to help me understand and review the handwritten assessment notes against current code. These notes supplement, rather than replace, the official CS442 submission instructions.

## Findings

| Area | Evidence | Result |
|---|---|---|
| Registration | app/Controllers/AuthController.php; tests/accounts.php | Fixed automatic authentication after registration. New accounts redirect to /login with a success notice; intended care destination is preserved. |
| Email activation | app/Models/UserRepository.php; app/Services/AuthService.php | Not implemented: registration creates an active customer record. Separate login does not prove email ownership. Email delivery and verification tokens require a separate implementation. |
| PHP validation | app/Services/AuthService.php, CatalogueFilters.php, DeliveryDetails.php, CareService.php | Server checks remain effective without browser validation; malformed values and invalid passwords are tested. |
| Customer isolation | app/Models/OrderRepository.php, CareRepository.php; tests/orders.php, care.php, payments.php | Customer references are checked against the signed-in user. Other customers cannot inspect or pay another customer’s records in the isolated tests. |
| Administrator permissions | app/Services/AdminService.php; tests/admin.php | Guests/customers denied administrative actions; current role read from database. |
| Filters | app/Services/CatalogueFilters.php; app/Models/ProductRepository.php; tests/catalogue.php | Allowed sorts, escaped search wildcards, stock/category/price filters and pagination tested. |
| Payments | app/Services/PaymentService.php; tests/payments.php | Test-only fake-gateway checks pass. Real hosted callback/webhook flow remains to verify. |

## What was tested

47 account, 32 experience, 35 catalogue, 30 order, 90 care, 55 admin, 37 cart and 32 payment checks passed in isolated SQLite/fake-gateway runs. These are not a new Supabase validation or a deployed browser acceptance test.

## Rehearsal: maximum 15-minute demonstration

Use fictional test records, distinct customer/admin browser sessions and only Paystack test payments. Prepare a reviewed care proposal in advance if showing every branch would exceed the time limit.

| Minutes | Show | Explain |
|---|---|---|
| 0–1 | Homepage, services and business context | Greater Accra; products, standard care and personalised quotations. |
| 1–3 | Registration, success notice, separate login | Password hash, PHP validation, CSRF and session renewal. Email activation remains outstanding. |
| 3–6 | Shop filters, product, cart, checkout, saved order | Database prices determine totals; inventory reservation and order items are committed together. |
| 6–8 | Test payment and order status | Payment success requires server verification; redirect alone cannot mark an order paid. |
| 8–11 | Service-specific request and reviewed quotation | Preferred schedule is a request; proposal/acceptance/payment are separate stages. |
| 11–13 | Admin products, bookings and sales | Roles restrict access; verified paid orders drive reporting. |
| 13–14 | Access control example and code | Customer B cannot open Customer A’s reference. Show ownership condition, not just a hidden button. |
| 14–15 | Architecture and limitations | Browser → router → controller → service → repository → PostgreSQL. Identify test mode and outstanding email activation/hosting verification honestly. |

## My exercise before recording

1. Explain why changing an order reference in the address bar does not grant access. Find the ownership condition in OrderRepository.php.
2. Explain why removing the HTML password requirements would not bypass AuthService::registrationErrors().
3. Try a catalogue minimum price above its maximum and describe the feedback.
4. Explain why a newly registered account now requires sign-in and why this is different from email verification.

Attempt these independently first. Record your actual answers and any code you change in the development log.
