# Estelley Goldleaf

CS442 e-commerce final project. Business slogan: The art of caring.

## Current checkpoint

The PHP foundation, accounts, catalogue, cart, checkout/orders, Paystack test integration, administrator tools, care requests and quotations are implemented. Apply migrations through 008 before using care routes or updated reporting. See docs/CARE.md for service seeding and the availability → acceptance → verified-payment flow, and docs/ADMIN.md for local administrator activation. Actual PostgreSQL/browser/gateway results and remaining checks are tracked in the development log. Browser validation of product photo uploads (docs/IMAGES.md), approved visual design, deployment and submission artefacts remain outstanding. Styling is deferred while completing transactions.

## Run on James's Mac

From this project directory:

```sh
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8080 -t public public/router.php
```

Open http://127.0.0.1:8080. Stop the development server with Control-C. This server is for local development only. The agent session could not bind the port; this command still requires verification in your own Terminal.

```sh
/Applications/XAMPP/xamppfiles/bin/php tests/foundation.php
```

Private `.env` and the Supabase CA certificate are configured on James's Mac. For a fresh checkout, use scripts/setup.php to generate private configuration, then enter local database settings. Never paste real keys into source code, screenshots, reports or Git. Environment variables provided by hosting take precedence over `.env`. The small local parser accepts literal KEY=value lines only; it does not implement shell expansion or multiline values.

## Structure

| Location | Purpose |
| --- | --- |
| public/index.php | Web entry point, response headers and explicit routes |
| app/Core/Router.php | URL and HTTP method matching; CSRF guard for form writes |
| app/Core/Config.php | Private environment configuration |
| app/Core/Security.php | HTML escaping, CSRF tokens and session cookie settings |
| app/Core/Database.php | PostgreSQL PDO connection factory |
| app/Controllers/FoundationController.php | Temporary page request handler |
| app/Views/foundation.php | Temporary HTML output |
| tests/foundation.php | Security boundary checks |
| app/Controllers/AuthController.php | Registration, login, logout and protected account/admin pages |
| app/Services/AuthService.php | Account validation, password hashing and credential checks |
| app/Models/UserRepository.php | Prepared account database queries |
| database/migrations/001_accounts.sql | Account tables in the private estelley schema |
| tests/postgres_accounts.php | Real PostgreSQL query checks with rolled-back fictional rows |
| docs/ACCOUNTS.md | Account implementation, setup and defence notes |
| docs/DEVELOPMENT_LOG.md | Contribution and verification record |
| docs/LEARNING.md | Explanation, independent task and defence questions |

## Deployment boundary

The document root must be `public/`, never the project root. Apache rewrite configuration is supplied but untested. The PHP server router is for local development only. Do not deploy this checkpoint commercially. Production requires supported patched PHP, HTTPS, a persistent session store, PostgreSQL connectivity, secrets configuration, backups and the outstanding commerce/security work.

The proposed deployment is independent PHP-compatible hosting with Supabase PostgreSQL. No host is selected or purchased. Vercel remains an option requiring a community PHP runtime and assessment of session persistence, functions and scheduled processing. Verify host support before committing.

The PDO factory defaults to certificate and hostname verification (`verify-full`). James verified connectivity and account queries from VS Code using the configured CA certificate. The agent execution session cannot resolve the database host. A least-privilege runtime role remains a production requirement; do not expose database credentials in frontend code. No Supabase client API access is needed for these account operations.
