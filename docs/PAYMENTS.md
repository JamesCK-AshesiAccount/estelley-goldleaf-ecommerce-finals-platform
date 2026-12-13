# Paystack test-payment checkpoint

## Implemented and pending

Server-side transaction initialization, hosted checkout redirect, authenticated callback/manual verification, signed webhook queue and a reconciliation worker are implemented. Live API keys and live-domain verification responses are rejected. No Paystack API request or actual test checkout has been performed by AI. Hosted checkout, callback and public webhook delivery remain unverified until exercised.

## Setup in VS Code

1. Open .env, not .env.example. Enter the Ghana/GHS Paystack test secret in PAYSTACK_SECRET_KEY. Leave the key private. A public key is not needed for this hosted-redirect design.
2. APP_URL must match the browser address, currently http://127.0.0.1:8080. Production callbacks must use HTTPS; local HTTP is allowed only for localhost/loopback in APP_ENV=local.
3. Run Estelley: apply database migrations, expecting 004_payments.sql. If 003 has not been applied yet, the migration runner will apply it first.
4. Run Estelley: test PostgreSQL payments (fake gateway). It uses real database transactions but a fake gateway, so it does not contact Paystack. It creates uniquely tagged fictional fixtures and removes them afterward.
5. Create a fresh demonstration order before its reservation expires. Click Pay with Paystack (test), use Paystack's documented test payment details, then return to the order. Expect paid only after server verification. Refreshing or verifying again must not create another receipt or deduct stock again.

If the browser does not return, open Your orders and use Verify test payment status. If initialization is uncertain, do not create another payment for that order. The attempt/reference remains available for verification. A timeout before the checkout URL was saved can require cancelling the unpaid order and creating a fresh order after confirming its payment state. Automatic retry/recovery of ambiguous initialization remains a commercial-hardening item.

## Payment data flow

POST /payments/start requires an active account and CSRF token. PaymentService locks the owned order, checks its unpaid/unexpired state, and creates one payment row per order. Amount and email come from server records, not posted values. The transaction commits before calling Paystack.

PaystackClient initializes the gateway transaction in GHS minor units and accepts redirects only to HTTPS checkout.paystack.com. The customer enters card data on the hosted page. The application does not collect card numbers or store gateway authorization/card payloads.

GET /payments/callback receives only a reference. It requires login and checks payment ownership. PHP then calls Paystack's verify API. A status query string or successful redirect cannot mark an order paid. Verification requires matching reference, integer amount, GHS currency, customer email, domain=test, status=success and a valid unique gateway transaction ID.

Remote verification happens outside the transaction. A short final transaction locks the order, then payment, and stores the receipt plus paid status together. Stock was already reserved at checkout and is not deducted again. Repeated successful callbacks reuse the saved result.

## Late payments and review

If a verified payment arrives after cancellation/expiry or after the reservation deadline, payment state becomes review and the order is not marked paid. The receipt is preserved for reconciliation. This prevents a released reservation silently becoming a paid fulfilment commitment. If the order is still awaiting_payment past its deadline, expiry cleanup releases it on the next cleanup run. Refund/reallocation decisions and administrator review tooling are not implemented yet. No automated refund is initiated.

## Webhooks and background tasks

POST /webhooks/paystack is the only CSRF-exempt signed external endpoint. It does not open a browser session. It validates the raw request body before parsing JSON. Payload size is limited to 1 MiB. A verified test charge.success for a known local reference is queued with a hash key; duplicate receipts are ignored. Only reference, receipt hash, timestamp and processing flag are saved, not the raw event/card payload.

Paystack-Signature uses a whsec_ signing secret, a 300-second timestamp window and HMAC-SHA512 over timestamp + '.' + raw body. Multiple v1 signatures are checked for rotation. If this modern header is present but invalid/unconfigured, the handler does not fall back to legacy verification. Events using only X-Paystack-Signature are checked with HMAC-SHA512 over the raw body and the test API secret. The legacy format has no timestamp; durable event deduplication and idempotent payment verification remain necessary.

After deployment configure the test webhook URL as https://your-domain/webhooks/paystack. Localhost cannot receive Paystack's remote events. If using modern signing, privately add PAYSTACK_WEBHOOK_SECRET=whsec_... to hosting configuration and local .env as appropriate. Never paste it into the example file or chat.

Schedule scripts/reconcile_payments.php and scripts/expire_orders.php every minute on the eventual host. Reconciliation handles pending/initializing attempts and unprocessed queued events. Run reconciliation before expiry when scheduling, but always handle late confirmations safely. No cron worker is deployed yet. The simple 100-attempt batch requires fair scheduling/backoff and long-term retention planning before commercial scale.

## Files and defence

| File | Responsibility / question it answers |
| --- | --- |
| database/migrations/004_payments.sql | One attempt per order, unique gateway IDs and private event receipts |
| app/Services/PaystackClient.php | Why keys stay server-side; HTTPS API transport; test-only restriction |
| app/Services/PaymentGateway.php | How tests replace the real gateway without financial activity |
| app/Services/PaymentService.php | Why a callback is not proof; amount/email/currency/reference checks and atomic finalization |
| app/Models/PaymentRepository.php | Prepared ownership lookups, minimal durable events and worker selection |
| app/Services/PaystackWebhook.php | Why a public endpoint needs cryptographic origin checks |
| app/Controllers/PaymentController.php | Customer authorization, safe redirects, manual verification and webhook acknowledgement |
| app/Core/Router.php | Normal forms retain CSRF; explicit signedPost exception is only for external signatures |
| scripts/reconcile_payments.php | How confirmation can finish when the customer's browser never returns |
| tests/payments.php | Fake-gateway tests locally or against PostgreSQL using --postgres |

## Verification

32 isolated payment checks passed: incorrect amounts/types/currency/domain/email/reference, unauthorized owner, duplicate callbacks/receipt IDs, late payments, pending failures, uncertain initialization, test-key restriction, safe redirect validation, legacy and timestamped signatures, replay/tampering and event deduplication. Checkout regression 30 and foundation regression eight passed. PHP syntax and task JSON checks passed. These do not prove gateway connectivity, actual test-card flow, public webhook delivery or concurrent PostgreSQL worker behaviour.

## Sources consulted

- https://paystack.com/docs/api/transaction/
- https://paystack.com/docs/payments/verify-payments/
- https://paystack.com/docs/payments/webhooks/
- https://paystack.com/docs/payments/test-payments/

Outstanding: real test checkout, deployed webhook and workers, administrator payment review, controlled concurrent worker tests, recovery/backoff, refunds/reversals and commercial release review. Service-booking and quotation payments still need to be connected to this gateway boundary in their own modules.

## Submission compliance update — 13 December 2026

PaymentService now initializes Paystack checkout with channels [card, mobile_money]. Existing references keep their original hosted checkout; use a new test order to inspect both options. Account/channel availability and a complete real Paystack test-mode flow remain to verify. The isolated fake gateway suite now has 34 checks, including a successful mobile_money receipt/order update. Live keys remain rejected.

Official API reference: https://paystack.com/docs/api/transaction/ (channels parameter).
