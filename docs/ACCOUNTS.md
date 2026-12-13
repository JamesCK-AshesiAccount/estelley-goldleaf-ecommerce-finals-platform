# Account module checkpoint

I used AI suggestions to help implement registration, login, logout, session expiry, customer/admin checkpoint pages, prepared user queries, shared authentication attempt limits and account migrations. I supplied the requirements and created the Supabase project. No independent code contribution has been observed yet.

## Supabase connection

1. In the Supabase project, open Connect and select the Session pooler. Copy its actual parameters into this project's private .env file: DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD. Keep APP_KEY unchanged and private. Do not send credentials in chat or screenshots.
2. Keep DB_SSLMODE=verify-full. Download the appropriate database SSL certificate from Database Settings and place it outside public/, for example storage/supabase-ca.crt. Set DB_SSLROOTCERT to the absolute path of that certificate. Follow the current Supabase endpoint certificate instructions if its issuer differs.
3. In VS Code, Terminal → Run Task → Estelley: check PostgreSQL connection.
4. After a successful connection, run Estelley: apply database migrations. Do not manually paste the migration SQL first: the CLI records versions and wraps changes in a transaction.
5. Start the local server task, visit /register and create a fictional account with a unique test password. Sign out, sign in and visit /admin. A customer must receive access denied.

Session pooling supports prepared statements and IPv4 connections. PHP owns authentication in this design; Supabase supplies PostgreSQL, rather than Supabase Auth. Keep the estelley schema outside Supabase's exposed API schemas. Production needs a separate least-privilege runtime database role and migration role.

## Flow and defence

Browser form → public/index.php → Router CSRF check → AuthController → AuthService → UserRepository prepared SQL → PostgreSQL. On success, AuthSession renews the session ID and CSRF token, stores identity and timestamps, and the controller redirects to /account. Protected pages reload the current database role and status.

| Question | Explanation and code |
| --- | --- |
| Why cannot a customer choose admin? | UserRepository::createCustomer hardcodes customer and active; posted role fields are ignored. Every admin endpoint uses AdminController::actor to check the current database role. The former admin checkpoint was replaced by the management module. |
| How are passwords stored? | AuthService hashes with bcrypt and checks using password_verify. Registration requires at least 12 characters, an A–Z capital and a punctuation/symbol character. Passwords are never decrypted or repopulated. The internal 72-byte maximum prevents bcrypt truncation; the interface asks users to shorten overlong passwords. Existing credentials remain usable at login. |
| Why prepared SQL? | Fixed SQL and bound values prevent input from becoming query instructions. See UserRepository. HTML escaping has a separate job at output. |
| What happens to an old login? | AuthSession renews IDs on login/logout and expires sessions after 30 minutes idle or eight hours absolute. |
| Why use database counters? | RateLimiter uses an atomic upsert across sessions/processes. Counts persist when cookies change. Keys are HMAC fingerprints instead of raw emails/IPs. |

Limits are initial project settings: registration 10/IP, login 10/email and 60/IP per 15-minute fixed window. Fixed windows permit bursts at boundaries and can inconvenience shared networks. Reverse proxies require trusted-proxy configuration. Schedule scripts/database.php prune-auth daily to remove old counters.

## Verification

35 isolated account checks and eight foundation checks passed before the desktop interruption. The account suite uses real PDO queries and PHP sessions with an in-memory SQLite test database. It does not prove PostgreSQL migrations, Supabase connectivity or browser behaviour. Those remain pending. No live customer or administrator account has been created by AI.

Outstanding: real database/browser checks, administrator provisioning, email verification/recovery, production runtime roles, HTTPS/session deployment verification and commerce workflows. The homepage and dashboard are temporary checkpoints, not completed commercial interfaces.

Sources: https://supabase.com/docs/guides/database/connecting-to-postgres and https://www.php.net/manual/en/function.password-hash.php
