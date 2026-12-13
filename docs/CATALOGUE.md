# Product catalogue checkpoint

## What is implemented

Public /shop and /product?slug=... pages, active categories, product search, category/availability/price filters, four sorting options and 12 products per page. Clear demonstration labels are displayed; no real stock, prices or suppliers have been established. Product images are placeholders until approved assets are available. No cart, payment or administrator product editor exists yet.

## Information flow

The browser submits the shop filter form using GET. The selected values appear in the URL. public/index.php maps /shop to CatalogueController::index. CatalogueFilters validates the URL values. ProductRepository builds fixed SQL conditions and binds the customer's values through PDO. The controller passes product rows and category rows to the view, which escapes text before rendering HTML. The product detail route validates a readable slug and then performs a prepared lookup.

A GET form is appropriate here because searching reads data rather than changing it. It does not need a CSRF token. The later add-to-cart action will use POST and a CSRF check.

## Database and money

002_catalogue.sql creates categories and products in the private estelley schema. A foreign key is a database rule connecting a product to an existing category. ON DELETE RESTRICT prevents deleting a category while products still reference it. The category_id index supports that relationship. Unique slugs and SKUs prevent ambiguous product lookups. Database checks reject negative price/stock values.

Prices use whole pesewas: price_minor=25000 means GHS 250.00. Money::parse converts filter input using string/integer operations, and Money::format renders it without floating-point arithmetic. This also fits the payment gateway's minor-unit amount format later. Product sale currency is constrained to GHS.

## Search and security

- All customer values are bound parameters; no user value is used directly as a column name.
- Sort order comes from a fixed map of SQL expressions. An unsupported sort value produces status 422.
- LIKE normally treats % and _ as wildcards. ProductRepository escapes them using ! so a customer searches for the literal characters.
- Invalid arrays, negative/overprecise prices, reversed price ranges, invalid slugs and excessive page numbers are rejected.
- Products and categories must both be active. A direct link cannot reveal a hidden product or a product in an inactive category.
- Views escape names, descriptions, filters and link attributes. Descriptions are plain text, not HTML.
- Requests for missing or malformed products return 404. Database errors produce a generic 503 message and log only the exception class.
- Demo data is a separate development-only seed task. It uses one transaction and leaves matching existing SKUs/categories unchanged when rerun. It does not reset edited inventory. Do not use it to populate a real operating business.

## Files

| File | Purpose |
| --- | --- |
| database/migrations/002_catalogue.sql | Product/category structure |
| database/seeds/demo_catalogue.sql | Six explicitly fictional product listings |
| scripts/seed_demo.php | Development-only transaction for adding demo records |
| app/Models/ProductRepository.php | Category, filtered search and detail queries |
| app/Services/CatalogueFilters.php | Filter validation and pagination links |
| app/Core/Money.php | Exact money input/output |
| app/Controllers/CatalogueController.php | URL-to-model-to-view coordination |
| app/Views/catalogue/ | Filter form, product cards and product details |
| public/assets/catalogue.css | Responsive catalogue layout, not homepage branding |
| tests/catalogue.php | Isolated tests; --postgres uses the live development PostgreSQL database |

## Verification and activation

34 isolated catalogue checks passed on SQLite before the additional wildcard near-match fixture was added; the final rerun is recorded in the development log. PHP syntax checks passed. This does not establish that the PostgreSQL migration or seed has run. The --postgres suite creates uniquely tagged fictional categories/products inside a transaction and rolls all rows back; sequence gaps are expected.

From VS Code run these tasks in order:

1. Estelley: apply database migrations — expected new file 002_catalogue.sql.
2. Estelley: test PostgreSQL catalogue — verifies real query compatibility and rolls back test rows.
3. Estelley: add demonstration products — persists the six labelled sample listings for browser testing.

Open http://127.0.0.1:8080/shop while the local server is running. No server restart should be needed for ordinary PHP/CSS file changes; refresh the page. Search thermometer, choose a category, sort by price and open a product. Check the layout at a narrow browser width.

## Independent task — your browser test

Without changing code, find the Digital thermometer using a search. Then clear search, set maximum price to GHS 100 and note which items remain. Turn on Available items only and explain why the walking frame is omitted. Open a product and inspect the URL slug. Supply actual observed results before we record these tests as passed.

## Defence questions

| Question | Reasoning and code |
| --- | --- |
| Why separate categories and products? | One category can organise many products; a foreign key prevents products referring to nonexistent categories. See 002_catalogue.sql. |
| Why store 45000 instead of 450.00? | 45000 is GHS 450 in whole pesewas. Integer arithmetic avoids binary floating-point rounding and can feed payment amounts later. See Money.php. |
| Does preparing SQL make sorting safe? | Values can be bound, but column/order expressions require a fixed allowlist. See ProductRepository::search and CatalogueFilters::SORTS. |
| Why GET instead of POST for filters? | Filters only read records; URLs retain the selection for bookmarks and pagination. Adding to cart will change state and use POST. |
| Can a hidden product be accessed by guessing its URL? | Detail queries enforce both product and category active flags, not just the catalogue list. See ProductRepository::bySlug. |
| Why separate demo seeding from migration? | Schema installation is different from inventing business inventory. Demo records are explicit and only added by a separate task. |

The next module is the cart. Administrator inventory management, confirmed product photos, real business pricing, checkout and payment remain outstanding.
