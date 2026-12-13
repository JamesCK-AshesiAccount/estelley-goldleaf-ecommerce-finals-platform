# Checkout and order checkpoint

## Implemented

Signed-in customers can review a current cart, enter fictional delivery details for Greater Accra, create an unpaid demonstration order, view their own orders and cancel an unpaid order. Guests are sent to login and returned to checkout. The cart survives that login.

Development defaults: GHS 30 delivery fee and a 20-minute reservation. Neither is established business policy. Every new order is marked demonstration data. No actual fulfilment promise or payment is made.

## Flow and integrity

1. GET /checkout requires an active account. CheckoutService::quote reloads current prices/stock and creates a fingerprint of IDs, quantities, prices and the delivery fee.
2. The server stores that fingerprint with a random checkout request key in the session. The form contains the key and a separate CSRF token, not an authoritative total.
3. POST /checkout validates the request key and delivery data. Router checks CSRF before the controller runs. Customer identity comes from the session/account query, not a posted user ID.
4. CheckoutService::place starts a database transaction and checks the active account. It inserts an order with a unique (user_id, checkout_key) constraint. A repeat uses the existing order rather than deducting stock again.
5. Product rows are locked in ascending ID order using PostgreSQL FOR UPDATE OF p. Current prices, availability and the quote fingerprint are checked again. A stale quote is rejected for review.
6. Conditional stock updates reserve quantities. Item names/SKUs/prices are copied to order_items. Final totals are stored and the transaction commits. Any exception rolls back the order, items and stock changes together.
7. Only after success does the controller clear the cart and redirect to the saved order. A replay of an already completed form does not erase a newly filled cart.

The transaction does not call a payment API. Holding database locks while waiting for a network payment request would block other customers unnecessarily. Paystack integration follows as a separate step.

## Reservations

stock_quantity represents currently available units. Order creation reduces it immediately for an unpaid reservation. Cancellation or expiry locks the order row, checks that it is still awaiting_payment, locks its product rows in ID order, restores quantities and changes status in one transaction. Repeated cancellation/expiry cannot restore a reservation twice. Paid orders cannot be cancelled through this endpoint.

Reservation expiry is processed on the customer's checkout/order pages and by scripts/expire_orders.php. The host must schedule the script every minute before deployment. Until that worker is configured, expired stock is released when cleanup runs, not automatically at the exact deadline. Each script invocation processes up to 100 reservations.

Future payment verification must lock the same order row, confirm status/amount/currency/reference and handle payments arriving after expiry explicitly. Do not mark a late payment paid without checking inventory and recording any required reconciliation.

## Data protection and access

Delivery fields: recipient name, contact number, address, city, fixed region and optional instructions. They are validated server-side, escaped on output and displayed only to the order owner. No medical fields are collected. /order requests for another owner's reference return 404; both read and cancellation queries include the authenticated user ID. Protected responses use Cache-Control: no-store.

Order prices are integer pesewas and remain frozen even when catalogue prices change. References are random; unguessability supplements ownership checks rather than replacing them. Runtime database permissions, retention policy and deployment HTTPS remain outstanding commercial requirements.

## Files

| File | Responsibility |
| --- | --- |
| database/migrations/003_orders.sql | Orders, order items, unique request keys, constraints and indexes |
| app/Models/OrderRepository.php | Prepared order queries, product row locks and stock/item writes |
| app/Services/CheckoutService.php | Quote fingerprint, idempotent transaction and totals |
| app/Services/ReservationService.php | Cancel/expire and restore stock at most once |
| app/Services/DeliveryDetails.php | Delivery field and coverage validation |
| app/Services/AccountAccess.php | Shared current-account check |
| app/Controllers/CheckoutController.php | Form, submission, order list/detail and cancellation |
| app/Views/checkout/ | Delivery form, saved order and order list |
| scripts/expire_orders.php | Scheduled reservation cleanup |
| tests/orders.php | Isolated suite; --postgres tests real development database transactions |

## Activation and tests

Run VS Code task Estelley: apply database migrations, expecting 003_orders.sql. Then run Estelley: test PostgreSQL checkout. This suite creates uniquely tagged fictional users/categories/products/orders, exercises transactions and deletes its own fixtures in finally. Unlike the read/catalogue tests, it cannot wrap the entire run in an outer rollback because the application services commit/rollback their own transactions. If cleanup fails, stop and inspect before retrying. No payment API is called; paid status is simulated directly only on a fictional test order.

30 isolated checkout checks passed, including duplicate submissions, owner isolation, stale prices, cancellation/expiry, disabled users, CSRF, delivery validation and a forced item-insert failure after stock deduction. The real PostgreSQL variant omits the SQLite-specific forced-failure trigger, so its expected count is 29. Account regression suite passed 44. PHP syntax and task JSON checks passed. Neither the PostgreSQL checkout run nor a concurrent multi-worker race has been observed yet.

Browser test: add one demonstration product, open /cart and continue to checkout. Sign in if asked. Enter fictional details, create the order and confirm awaiting payment. Check /orders, then cancel the unpaid order and confirm it is cancelled. Check that stock was restored. Try refreshing the order page: it should not create a second order.

## Defence questions

| Question | Reasoning and code |
| --- | --- |
| Why save order_items instead of reading current products later? | The catalogue can change. Item snapshots preserve the purchased name, SKU, quantity and unit price. See OrderRepository::addItem. |
| Why is a CSRF token not enough to prevent double orders? | CSRF checks the form's session origin. A unique checkout request key identifies one intended order across repeated valid submissions. See create/place. |
| What stops two orders taking the last unit? | Row locks serialize stock checks, and conditional deductions require enough remaining quantity. The transaction rolls back failures. Concurrent-worker verification remains a final validation step. |
| Why reject a stale price instead of silently recalculating? | The customer should confirm the amount they will pay. A fingerprint change requires reviewing the updated quote. |
| Why not deduct only after payment? | This design reserves stock before payment so a payer has a bounded reservation. It requires expiry/cancellation cleanup and explicit handling of late payments. |
| How does cancellation avoid inflating stock? | It locks the order and checks its current status before restoring quantities and changing status atomically. |

Outstanding: Paystack test integration and webhook/reconciliation handling; multi-worker PostgreSQL tests; administrator order/inventory tools; real delivery policy; cron deployment; service/quotation workflows; final design.
