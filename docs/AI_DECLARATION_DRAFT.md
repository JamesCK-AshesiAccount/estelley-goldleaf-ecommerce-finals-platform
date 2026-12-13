# Page-level AI declaration preparation

I used AI to help me understand the declaration requirements and draft this document. Page estimates are now supplied by me; see CONTRIBUTIONS.md. I do not infer independently authored functions from my overall estimate.

I record my contribution evidence in CONTRIBUTIONS.md. I supplied requirements, design direction, configuration, local task output and functional rewrites. I used AI explanations, opinions and suggested implementations throughout. My overall estimate is 55% AI / 45% my contribution; it is self-reported, not an independent code-origin measurement.

For each page, confirm:

1. AI-assisted percentage and independently completed percentage, summing to 100. State what the estimate measures: code/design work, and how later rewrites are treated.
2. Specific assisted sections and why AI was used.
3. Risks/implications: assumptions, verification, security and limits.
4. Independently completed parts and why I chose to handle them.

## Shared page groups

| Group | Assisted implementation to disclose |
|---|---|
| Homepage and public information | Templates, shared navigation, responsive CSS, discovery guide, service presentation and copy revisions directed by me. |
| Login and registration | Form views, PHP validation, password hashing, database queries, rate limiting, CSRF and session lifecycle. |
| Customer account | Owner-scoped account summary, care/order links and status presentation. |
| Catalogue and product | Filters, pagination, prepared SQL, product views, image handling and escaping. |
| Cart and checkout | Session cart, quantity checks, saved-order totals, stock reservation, transactions and forms. I edited cart response text. |
| Care and quotations | Service-specific forms, estimates, quote acceptance, customer ownership and booking state transitions. |
| Orders and payments | Paystack test initialization, server verification, signed webhooks, duplicate handling and status UI. |
| Administrator pages | Role checks, products, inventory, order fulfilment, care proposals and verified-sales reporting. |
| Error/unavailable pages | Escaped messages, recovery links and shared layout. |

The final shared declaration component must select the page-specific statement and render above each page, including authentication and administrator layouts. The shared component is now implemented in shared/ai-declaration.php and included in all three HTML layout entry points. Detailed independently authored function attribution remains unresolved.
