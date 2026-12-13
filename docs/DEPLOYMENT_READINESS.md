# Deployment readiness — 13 December 2026

This application is being prepared for a publicly hosted preview. It is not cleared for real trading. Hosting architecture is not selected or adapted yet.

## Reviewed in this pass

- Customer views use professional copy rather than repeated development/demo wording. One shared preview notice identifies test payments and unconfirmed availability.
- Sample catalogue descriptions are replaced at render time with a specifications-pending message. Saved catalogue records, IDs, slugs and existing order links remain intact.
- Prices remain labelled indicative. Administrative record labels and test-only payment restrictions remain intact.
- Public entry point disables displayed errors, applies security headers and routes requests through the existing controllers.
- Configuration supports host environment variables. Production session cookies are secure; use HTTPS with APP_ENV=production.
- Git ignore excludes private environment files and storage contents. No credentials were read or printed in this review.

## Required before hosting the preview

1. Choose a compatible host and verify PHP version/extensions against the application; PDO PostgreSQL, cURL and fileinfo are needed. Use the same CA validation as local development.
2. Set the document root to public/. Never expose the repository root, .env, database exports, scripts or storage directly. Configure equivalent front-controller rewrites if Apache is unavailable.
3. Set APP_ENV=production, an HTTPS APP_URL, the existing private APP_KEY, database credentials/CA path and Paystack test credentials using private host configuration. Do not upload local .env into the public directory.
4. Ensure session storage and uploaded product images persist and are writable outside public/. A stateless host requires deliberate storage/session adaptation first.
5. Check applied migrations; back up the database before changes. Do not run seed scripts or cleanup scripts automatically during deployment.
6. Register the deployed HTTPS callback/webhook as appropriate, and verify ownership, CSRF, login, admin access, order creation and payment verification using fictional test fixtures only.
7. Verify all routes, static assets, private-path denial, mobile layout and error handling at the deployed URL.

## Required before real business launch

Business-approved prices, stock, service availability, staffing, contact details, privacy/retention policy, delivery/returns/cancellation terms and image rights remain necessary. Test payment code deliberately rejects live keys; enabling live transactions requires a separate reviewed implementation and explicit owner approval. Public deployment alone does not make these operations live.
