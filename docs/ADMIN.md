# Administrator and customer interfaces

## Current result

The customer account now has explicit Back to shop, Home, Cart and Orders links. Customers can browse and manage their own orders; administrators use a separate /admin workspace for sales reporting, products, stock, categories and order fulfilment. Both use the same secure login, with database roles determining access. Administrators normally land on /admin after login; a checkout return takes precedence.

## Activate from VS Code

1. Run Estelley: apply database migrations. Expected new migration: 005_administration.sql.
2. Run Estelley: test PostgreSQL administrator tools. This uses fictional fixtures and no payment API. It removes its own fixtures afterward; stop if cleanup fails.
3. Run Estelley: enable administrator for an existing account (local). Click the terminal, enter the email you registered on this site, and press Enter. Do not use your Supabase or Paystack login unless that is also the site account you intentionally registered.
4. While signed in, open http://127.0.0.1:8080/admin. Role changes are checked from the database immediately, so refreshing /account will also reveal its administration link.

The promotion command runs only from the local CLI in local/testing mode, updates one matched active existing account and does not create a public administrator-registration route. No account has been promoted by AI. Production provisioning must be a controlled owner/administrator process rather than a web signup option.

## Add a product

Open Admin → Products & stock → Add product. Fill in name, unique SKU/product code, unique lowercase hyphenated URL name, category, description, GHS price and initial available stock. Add a category first if none exist. Keep demonstration data checked while actual commercial details remain undecided. Check Show in the shop to make the item visible; its category must also be active.

Use a clearly fictional product for the first test, for example Demo care organiser, SKU DEMO-ORG-002 and URL name demo-care-organiser. Choose a demonstration price and stock, then view /shop to confirm it appears. Product photography/upload is not implemented in this module; listings continue to use labelled image placeholders.

Edit a product by clicking its name in the product list. Hide it by unchecking Show in the shop. Hiding preserves historical order-item snapshots; no destructive product-delete action is provided.

## Stock and concurrent edits

Product editing changes descriptive fields/price/visibility, not stock. A separate stock adjustment accepts a signed whole-number change and reason. Enter 5 to add five available units, or -2 to remove two. Each manual change records product, actor, change, resulting available quantity, reason and timestamp in inventory_movements. This is an administrator adjustment history; checkout reservations/releases are tracked through order items and order status separately.

The stock update is atomic and conditional on a non-negative result. It and the audit entry share a transaction. Concurrent checkout deductions are not overwritten by a stale replacement stock total. Stock refers to available units, excluding active reservations. Do not use an available-stock adjustment to represent a loss of reserved goods without first addressing the affected orders.

A version field detects stale administrator edits. Saving increments the version and requires the version displayed when the form opened. Another edit or manual stock adjustment can invalidate an old form; reopen the product before saving again. Checkout stock changes do not overwrite descriptive fields and do not require this version to protect stock.

## Sales dashboard

Metrics are explicitly test-mode, demonstration revenue, not actual business performance. Sales require order status paid, payment state success and order is_demo=true. Pending, cancelled, expired and review payments are excluded from revenue. Product units are summed separately so an order with several items does not multiply its total revenue.

Dashboard shows verified test revenue including delivery, paid orders, product-only sales, units, awaiting-payment count, review count and active products with five or fewer available units. Five is an illustrative low-stock threshold, not an agreed business replenishment policy. Recent verified test sales are shown below.

The Items sold table ranks up to 100 products by verified test units. It shows product name, SKU, units sold, distinct paid orders, item sales excluding delivery and latest sale timestamp. It groups by product ID and displays current catalogue names/SKUs, while values come from saved order-item totals. Hidden products remain in their historical sales report. Pending/review records do not contribute, and catalogue price changes cannot rewrite past sales. This report is rendered only after the administrator guard; no public reporting API was added.

## Orders and fulfilment

Admin → Orders & payments lists up to 100 latest matching orders. An administrator may inspect delivery details and item snapshots. Payment review flags are visible but no manual mark-paid shortcut is provided.

Verified paid orders can progress unfulfilled → processing → dispatched → delivered. The write requires the expected current stage plus paid order status and a successful payment record. Users cannot skip stages, fulfil review/unverified orders or replay stale transitions. Current orders/fulfilment are demonstrations; the interface does not contact couriers or arrange a real delivery.

## Security and defence

| Question | Reasoning and files |
| --- | --- |
| Is hiding the admin link enough? | No. Every registered admin endpoint calls AdminController::actor; write services also check an active admin role. Tests exercise the actual routes/admin.php map. |
| Can a customer post role=admin? | Registration fixes customer role in SQL. There is no public role-promotion action. The local provisioning script is a separate trusted-owner operation. |
| How are forms protected? | All admin changes use POST and Router's normal CSRF guard. No administrator action uses the signed-webhook exemption. |
| Why separate stock from ordinary editing? | A stale form must not overwrite inventory changed by checkout. AdminService uses atomic deltas and records them transactionally. |
| How are old edit forms handled? | The update includes WHERE id=:id AND version=:version, then increments version. Zero matched rows produces a form error. |
| Why not count all paid-looking orders as revenue? | A stored order status alone is insufficient evidence. AdminRepository joins verified payment records and separates order totals from item quantities. |
| What happens when access is revoked? | Each request reloads role/status through AccountAccess. Session identity does not contain a trusted role claim. |

## Key files and validation

AdminController.php coordinates the management pages. AdminRepository.php contains read/report queries. AdminService.php validates/writes products/categories, stock and fulfilment. Migration 005 adds product versions, order fulfilment state and inventory_movements. routes/admin.php is shared with route-level tests. app/Views/admin contains the separate interface; public/assets/admin.css is functional layout, not final branding.

50 isolated administrator checks passed, covering route/service authorization, CSRF, stale edits, duplicate SKU/slug, integer prices, stock changes to zero, non-negative stock, audit entries, product/category visibility, HTML escaping, item-sales aggregates, historical prices, verified-sales counting, fulfilment restrictions, role revocation and disabled administrator sessions. Account regression has 45 checks including back-navigation. Syntax/task JSON checks passed. PostgreSQL admin test, actual provisioning and browser management checks remain pending.

Current list bounds: 200 latest products, 100 latest matching orders, 20 recent stock entries per product. Larger-scale management will need search/pagination and broader audit/retention policies. Runtime least-privilege database roles, production administrator provisioning, payment-review resolution, media uploads and service/quotation management remain outstanding. No passwords, keys or actual medical details should be entered into demonstration product content.
