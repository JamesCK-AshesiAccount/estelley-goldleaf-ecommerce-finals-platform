# Page-level AI declaration preparation

AI-assisted draft. Page estimates are now supplied by the student; see CONTRIBUTIONS.md. Detailed independent-function attribution and an overall weighted estimate still require substantiation.

The current contribution evidence is in CONTRIBUTIONS.md. James supplied business requirements, design direction, configuration and local test execution, and edited cart messages. Further independently written code is reported but not measured. AI generated and assisted the application modules, tests, security implementation and subsequent edits.

For each page, confirm:

1. AI-assisted percentage and independently completed percentage, summing to 100. State what the estimate measures: code/design work, and how later rewrites are treated.
2. Specific assisted sections and why AI was used.
3. Risks/implications: assumptions, verification, security and limits.
4. Independently completed parts and why the student chose to handle them.

## Shared page groups

| Group | Assisted implementation to disclose |
|---|---|
| Homepage and public information | Templates, shared navigation, responsive CSS, discovery guide, service presentation and copy revisions directed by James. |
| Login and registration | Form views, PHP validation, password hashing, database queries, rate limiting, CSRF and session lifecycle. |
| Customer account | Owner-scoped account summary, care/order links and status presentation. |
| Catalogue and product | Filters, pagination, prepared SQL, product views, image handling and escaping. |
| Cart and checkout | Session cart, quantity checks, saved-order totals, stock reservation, transactions and forms. James edited cart response text. |
| Care and quotations | Service-specific forms, estimates, quote acceptance, customer ownership and booking state transitions. |
| Orders and payments | Paystack test initialization, server verification, signed webhooks, duplicate handling and status UI. |
| Administrator pages | Role checks, products, inventory, order fulfilment, care proposals and verified-sales reporting. |
| Error/unavailable pages | Escaped messages, recovery links and shared layout. |

The final shared declaration component must select the page-specific statement and render above each page, including authentication and administrator layouts. The shared component is now implemented in shared/ai-declaration.php and included in all three HTML layout entry points. Detailed independently authored function attribution remains unresolved.
