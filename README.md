# Estelley Goldleaf

CS442 e-commerce final project. Business slogan: The art of caring.

## My project

I developed this CS442 project for Estelley Goldleaf, with AI assistance throughout. I used AI to help me understand the architecture, ask for opinions on implementation choices, and draft code and documentation. I copied, edited or reworked suggestions as appropriate. My contribution notes are in [docs/CONTRIBUTIONS.md](docs/CONTRIBUTIONS.md); rewriting a suggestion does not remove its AI origin.

My application includes accounts, a product catalogue, cart, checkout, Paystack test payments, an administrator workspace, care requests and quotations. I deployed it at https://estelley-goldleaf.onrender.com using Render and Supabase PostgreSQL. I keep actual checks and remaining work in the development log. Test payments do not establish that real healthcare operations have begun.

## Run on my Mac

From this project directory:

```sh
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8080 -t public public/router.php
```

Open http://127.0.0.1:8080. Stop the development server with Control-C. This server is for local development only. I run this from my VS Code terminal.

```sh
/Applications/XAMPP/xamppfiles/bin/php tests/foundation.php
```

Private `.env` and the Supabase CA certificate are configured privately on my Mac. For a fresh checkout, use scripts/setup.php to generate private configuration, then enter local database settings. Never paste real keys into source code, screenshots, reports or Git. Environment variables provided by hosting take precedence over `.env`. The small local parser accepts literal KEY=value lines only; it does not implement shell expansion or multiline values.

## Structure

| Location | Purpose |
| --- | --- |
| public/index.php | Web entry point, response headers and explicit routes |
| app/Core/Router.php | URL and HTTP method matching; CSRF guard for form writes |
| app/Core/Config.php | Private environment configuration |
| app/Core/Security.php | HTML escaping, CSRF tokens and session cookie settings |
| app/Core/Database.php | PostgreSQL PDO connection factory |
| app/Controllers/FoundationController.php | Homepage request handler |
| app/Views/foundation.php | Homepage HTML output |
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

The document root must be `public/`, never the project root. I supplied Apache rewrite configuration and checked the hosted public pages. The PHP server router is for local development only. I am using this deployment for academic assessment with test payments. Production requires supported patched PHP, HTTPS, a persistent session store, PostgreSQL connectivity, secrets configuration, backups and the outstanding commerce/security work.

The application is deployed on Render using PHP 8.3/Apache Docker, with Supabase PostgreSQL. See docs/RENDER_SETUP.md for the live URL, deployment verification and outstanding acceptance checks. Sanitised product photos can be persisted in PostgreSQL after migration 009; local files are only a cache on ephemeral hosts.
