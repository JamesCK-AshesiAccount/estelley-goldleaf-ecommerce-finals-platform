# Shopping cart checkpoint

## Implemented behaviour

Guests and signed-in customers can add available products, update quantities, remove items and view an exact current subtotal. Repeated additions combine into one line. Each line allows 1–99 units, subject to current stock; a cart allows at most 50 distinct products. These are project limits, not confirmed business purchasing policies. Bulk institutional orders will have a separate quotation flow.

No database migration is needed for the cart. It uses PHP sessions and the existing product tables. The cart survives login/registration because AuthSession::login now preserves validated product IDs/quantities while regenerating the session ID. Explicit logout and authentication expiry clear the cart along with the rest of the session. It is not yet saved across devices or independent browsing sessions.

## Request and data flow

1. Product detail renders an add form with product ID, quantity and CSRF token. No price is submitted as an authority.
2. POST /cart/add passes through Router's CSRF check to CartController::add.
3. CartService validates the combined quantity, reloads the product from ProductRepository and checks stock/visibility.
4. SessionCart stores only ID => quantity in the server session. CartController redirects with status 303 to GET /cart.
5. CartService::snapshot reloads all selected products in one prepared query, computes line totals and sums them in integer pesewas. The view escapes product names and messages.

Update and remove also use POST + CSRF. Removing an unavailable item works without requiring the product to remain visible. A missing token returns 403; using GET for a write endpoint returns 405.

## Inventory and price boundaries

The cart is an intention to buy, not a reservation or order. It does not deduct stock. A price change appears on the next cart read. Stock reductions or hidden products trigger an issue message; the cart does not quietly replace the customer's requested quantities.

Known visible lines still contribute to the displayed subtotal even when their requested quantity exceeds stock; missing/hidden lines cannot contribute a current price. The page warns about issues and does not offer checkout yet. Checkout must reload/revalidate and atomically reserve or deduct stock before any order/payment state transition. This module is not an overselling solution by itself.

## Files and choices

| File | Purpose |
| --- | --- |
| app/Core/SessionCart.php | Clean/limit session ID-to-quantity data and count/remove/set lines |
| app/Services/CartService.php | Validate cart operations and calculate current snapshot |
| app/Models/ProductRepository.php | Added byIds prepared batch lookup with visibility conditions |
| app/Controllers/CartController.php | Cart page, POST actions, safe flash messages and redirect |
| app/Views/cart/index.php | Cart lines, quantity/removal forms and subtotal |
| app/Core/AuthSession.php | Preserve guest cart through login while rotating session identity |
| public/index.php | Four cart routes |
| app/Views/catalogue/show.php | Add form, absent for zero-stock products |
| app/Views/catalogue/header.php | Cart item count and navigation |
| tests/cart.php | Isolated/real PostgreSQL cart checks |

A database cart could persist across devices, but adds ownership, guest merging and cleanup rules. A session cart fits this initial scope. A browser localStorage cart would need the same server price/stock validation and would expose more state to JavaScript. Neither alternative replaces checkout validation.

## Verification

37 isolated cart checks passed, including duplicate additions, exact totals, stock and visibility changes, price tampering, CSRF, malformed input, session renewal and line limits. Account regression suite passed 44 checks and catalogue regression suite passed 34. Changed PHP files passed syntax checks. No actual PostgreSQL cart run or browser cart run is claimed yet.

Run VS Code task Estelley: test PostgreSQL cart. It creates uniquely tagged fictional records and rolls them back. Then use /shop, open a stocked product, add two, add it again and confirm one cart line with the combined quantity. Update it to one and remove it. Try a guest add followed by login and confirm the cart survives.

## Defence questions

| Question | Reasoning and code |
| --- | --- |
| Why cannot a user post a cheaper price? | CartController accepts only ID/quantity for a change; CartService reloads the price from ProductRepository. The subtotal never uses a posted price. |
| What prevents duplicate cart rows? | SessionCart keys each line by product ID; CartService::add increases that line's quantity. |
| Does adding to cart reduce stock? | No. It checks stock at the moment of the request. Inventory integrity still requires a transaction/lock at checkout. |
| Why might the subtotal change? | snapshot loads current database prices. An order will later need a frozen price snapshot and payment amount. |
| How does login retain a guest cart safely? | AuthSession saves validated cart values, rotates the session ID, then restores only cart data alongside the newly authenticated identity. |
| What if a product is hidden after being added? | byIds enforces visibility; snapshot flags the unavailable ID without disclosing hidden details, and the customer can remove it. |

## Independent implementation exercise

Objective: make the cart success message clearer. In CartController::change, keep the removal message, use a distinct message for adding an item, and use another for updating a quantity. Do not change CSRF checks, prices, quantities or redirect behaviour. Test add/update/remove in the browser and show your actual edit for review. I kept this as an independent exercise; I record completed changes separately from the AI suggestions.

Next module: checkout delivery details, order snapshots and inventory integrity. Payment gateway integration follows that foundation. Styling remains deferred at my direction.
