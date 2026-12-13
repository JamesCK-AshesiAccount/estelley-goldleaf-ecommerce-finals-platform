# Render preview setup

I used AI explanations and suggested configuration to help prepare this deployment. Deployed to https://estelley-goldleaf.onrender.com on 13 December 2026. Render built the Docker image successfully. Docker is not installed locally. Public smoke checks passed; signed-in transaction acceptance remains outstanding.

1. Publish the reviewed repository to GitHub without .env, storage contents or personal data. If publishing the parent workspace, set Render's root directory to estelley-goldleaf; if publishing the project itself, leave it empty.
2. Create a Render Web Service from that repository, runtime Docker, Free instance. render.yaml can provision the equivalent service settings. The default container listens on port 80; Render can detect that bound port. Use /login as the HTTP health path (it does not confirm database health).
3. Add private environment values listed in render.yaml. APP_URL must be the assigned HTTPS service URL. Preserve the existing APP_KEY. Do not paste credentials into GitHub or chat.
4. Upload the Supabase CA certificate as a Render secret file named supabase-ca.crt. Its path is /etc/secrets/supabase-ca.crt. Certificate validation stays verify-full.
5. Deploy; inspect the build log for pdo_pgsql, mbstring and GD installation errors. The base PHP image provides cURL/fileinfo; confirm extensions in the built container. Never enable public phpinfo.
6. Use existing Supabase tables; migrations and seed scripts are deliberately absent from the public container. No startup SQL, cleanup or seeding runs.
7. Test register → login, shop/filter/cart/checkout, care requests, admin access, card and mobile-money test checkout, verification and callbacks. A newly initialized test checkout is required to request both channels; old checkout references are reused unchanged.
8. Before submission, verify private paths such as /.env, /storage/ and /database/ do not expose files. Check HTTPS cookies, images and sessions after an actual service restart.

## Persistence blockers

Supabase retains database rows independently of Render restarts. Local uploaded product images and sessions do not persist on Free Render. Users must sign in again after restarts; image references could point to missing files. Do not call the deployment complete until product uploads have durable storage or the limitation is resolved with an appropriate hosting plan. No private product uploads are included in the Docker image.

## Availability

Free services sleep after 15 minutes idle and can take about a minute to resume. They can also restart or hit free-plan limits. Monitoring can detect availability problems; it is not a guarantee of uninterrupted access. Choose a supported plan if uninterrupted lecturer access is essential. No monitor has been configured in this pass.

## Source references

- https://render.com/docs/free
- https://render.com/docs/docker
- https://render.com/docs/configure-environment-variables
- https://hub.docker.com/_/php

## Verified hosted deployment

Runtime service: srv-dcfgrp5g1s2s73ai7cgg. Working code revision: 3b00052. Initial database connection failed with certificate-file; adding the native PostgreSQL CA variable alone did not fix it. deploy/start.sh now validates the mounted certificate, copies it into private storage readable by Apache workers and exports DB_SSLROOTCERT and PGSSLROOTCERT. verify-full remains enabled.

Browser checks passed: homepage, database-backed catalogue, thermometer filter (one result), product detail, add/remove cart with CSRF/session continuity, checkout guest redirect, invalid login response, admin guest redirect, private .env denial and SQL-path denial. No account was created and no payment was made during these checks.

Remaining: two old order-test products/category are visible and should be reviewed/hidden through the administrator; uploaded images are absent from ephemeral container storage and need durable storage/restoration. Full signed-in checkout, care quotation acceptance, actual Paystack test card/mobile money, callbacks/webhooks and availability monitoring remain unverified/unconfigured.
