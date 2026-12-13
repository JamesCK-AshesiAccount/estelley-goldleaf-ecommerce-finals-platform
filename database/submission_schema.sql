-- I used AI explanations and suggestions to help with this part: submission schema rebuild. PostgreSQL, clean database only.
-- No customer accounts, credentials, orders or payments included. Not a live-data dump.
BEGIN;

-- 001_accounts.sql
-- I used AI explanations and suggestions to help with this part: account foundation, 10 December 2026. No real customer/demo accounts.
-- Run once, using the migration CLI. Keep this schema out of Supabase exposed schemas.
CREATE SCHEMA IF NOT EXISTS estelley;
REVOKE ALL ON SCHEMA estelley FROM PUBLIC;

CREATE TABLE estelley.users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'admin')),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'disabled')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (email = lower(email))
);

-- Atomic counters limit attempts across sessions and PHP processes.
-- Keys are HMAC fingerprints, not raw emails or IP addresses.
CREATE TABLE estelley.auth_rate_limits (
    bucket_key VARCHAR(64) PRIMARY KEY,
    window_started BIGINT NOT NULL,
    attempts INTEGER NOT NULL CHECK (attempts > 0)
);
CREATE INDEX auth_rate_limits_cleanup ON estelley.auth_rate_limits(window_started);
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;


-- 002_catalogue.sql
-- I used AI explanations and suggestions to help with this part: catalogue tables. Product prices are stored in pesewas.
CREATE TABLE estelley.categories (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
    active BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE estelley.products (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    category_id BIGINT NOT NULL REFERENCES estelley.categories(id) ON DELETE RESTRICT,
    sku VARCHAR(60) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price_minor BIGINT NOT NULL CHECK (price_minor >= 0),
    currency CHAR(3) NOT NULL DEFAULT 'GHS' CHECK (currency = 'GHS'),
    stock_quantity INTEGER NOT NULL DEFAULT 0 CHECK (stock_quantity >= 0),
    active BOOLEAN NOT NULL DEFAULT false,
    is_demo BOOLEAN NOT NULL DEFAULT true,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX products_category_idx ON estelley.products(category_id);
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;


-- 003_orders.sql
-- I used AI explanations and suggestions to help with this part: development checkout. Orders remain unpaid until gateway verification.
CREATE TABLE estelley.orders (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES estelley.users(id) ON DELETE RESTRICT,
    reference VARCHAR(40) NOT NULL UNIQUE,
    checkout_key VARCHAR(64) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'awaiting_payment' CHECK (status IN ('awaiting_payment', 'paid', 'cancelled', 'expired')),
    recipient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address VARCHAR(300) NOT NULL,
    city VARCHAR(100) NOT NULL,
    region VARCHAR(40) NOT NULL CHECK (region = 'Greater Accra'),
    delivery_notes VARCHAR(500) NOT NULL DEFAULT '',
    subtotal_minor BIGINT NOT NULL CHECK (subtotal_minor >= 0),
    delivery_fee_minor BIGINT NOT NULL CHECK (delivery_fee_minor >= 0),
    total_minor BIGINT NOT NULL CHECK (total_minor = subtotal_minor + delivery_fee_minor),
    currency CHAR(3) NOT NULL DEFAULT 'GHS' CHECK (currency = 'GHS'),
    is_demo BOOLEAN NOT NULL DEFAULT true,
    expires_at BIGINT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, checkout_key)
);
CREATE INDEX orders_user_idx ON estelley.orders(user_id, created_at DESC);
CREATE INDEX orders_expiry_idx ON estelley.orders(expires_at) WHERE status = 'awaiting_payment';

CREATE TABLE estelley.order_items (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id BIGINT NOT NULL REFERENCES estelley.orders(id) ON DELETE RESTRICT,
    product_id BIGINT NOT NULL REFERENCES estelley.products(id) ON DELETE RESTRICT,
    product_name VARCHAR(150) NOT NULL,
    sku VARCHAR(60) NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 99),
    unit_price_minor BIGINT NOT NULL CHECK (unit_price_minor >= 0),
    line_total_minor BIGINT NOT NULL CHECK (line_total_minor = unit_price_minor * quantity),
    UNIQUE (order_id, product_id)
);
CREATE INDEX order_items_product_idx ON estelley.order_items(product_id);
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;


-- 004_payments.sql
-- I used AI explanations and suggestions to help with this part: payment records. Store the receipt fields we need, not card details.
CREATE TABLE estelley.payments (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id BIGINT NOT NULL UNIQUE REFERENCES estelley.orders(id) ON DELETE RESTRICT,
    reference VARCHAR(48) NOT NULL UNIQUE,
    amount_minor BIGINT NOT NULL CHECK (amount_minor > 0),
    currency CHAR(3) NOT NULL CHECK (currency = 'GHS'),
    email VARCHAR(254) NOT NULL,
    state VARCHAR(20) NOT NULL DEFAULT 'initializing' CHECK (state IN ('initializing', 'pending', 'success', 'review')),
    authorization_url TEXT,
    gateway_id VARCHAR(64) UNIQUE,
    gateway_status VARCHAR(40),
    verified_at BIGINT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE estelley.payment_events (
    event_key VARCHAR(64) PRIMARY KEY,
    payment_reference VARCHAR(48) NOT NULL REFERENCES estelley.payments(reference) ON DELETE RESTRICT,
    processed BOOLEAN NOT NULL DEFAULT false,
    received_at BIGINT NOT NULL
);
CREATE INDEX payment_events_reference_idx ON estelley.payment_events(payment_reference);
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;


-- 005_administration.sql
-- I used AI explanations and suggestions to help with this part: management controls: preserve stock and detect stale product edits.
ALTER TABLE estelley.products ADD COLUMN version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0);
ALTER TABLE estelley.orders ADD COLUMN fulfillment_status VARCHAR(20) NOT NULL DEFAULT 'unfulfilled'
    CHECK (fulfillment_status IN ('unfulfilled', 'processing', 'dispatched', 'delivered'));
CREATE TABLE estelley.inventory_movements (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    product_id BIGINT NOT NULL REFERENCES estelley.products(id) ON DELETE RESTRICT,
    actor_id BIGINT NOT NULL REFERENCES estelley.users(id) ON DELETE RESTRICT,
    quantity_change INTEGER NOT NULL CHECK (quantity_change <> 0),
    resulting_quantity INTEGER NOT NULL CHECK (resulting_quantity >= 0),
    reason VARCHAR(250) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX inventory_movements_product_idx ON estelley.inventory_movements(product_id, id DESC);
CREATE INDEX inventory_movements_actor_idx ON estelley.inventory_movements(actor_id);
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;


-- 006_care_requests.sql
-- I used AI explanations and suggestions to help with this part: service/quotation workflows. Orders keep using the existing payment ledger.
ALTER TABLE estelley.orders ADD COLUMN kind VARCHAR(20) NOT NULL DEFAULT 'product' CHECK (kind IN ('product','service','quotation'));
ALTER TABLE estelley.orders ADD COLUMN order_summary VARCHAR(300) NOT NULL DEFAULT 'Product purchase';
CREATE TABLE estelley.care_services (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    active BOOLEAN NOT NULL DEFAULT true
);
CREATE TABLE estelley.care_prices (
    service_id BIGINT NOT NULL REFERENCES estelley.care_services(id) ON DELETE RESTRICT,
    tier VARCHAR(30) NOT NULL CHECK (tier IN ('essential','signature','goldleaf_private')),
    price_minor BIGINT NOT NULL CHECK (price_minor > 0),
    PRIMARY KEY (service_id,tier)
);
CREATE TABLE estelley.care_requests (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    reference VARCHAR(40) NOT NULL UNIQUE,
    user_id BIGINT NOT NULL REFERENCES estelley.users(id) ON DELETE RESTRICT,
    service_id BIGINT REFERENCES estelley.care_services(id) ON DELETE RESTRICT,
    kind VARCHAR(20) NOT NULL CHECK (kind IN ('service','personalised','institution')),
    organisation VARCHAR(150) NOT NULL DEFAULT '',
    tier VARCHAR(30) NOT NULL CHECK (tier IN ('essential','signature','goldleaf_private')),
    arrangement VARCHAR(20) NOT NULL CHECK (arrangement IN ('visit','weekly','monthly','long_term','bulk')),
    preferred_date VARCHAR(10) NOT NULL,
    contact_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address VARCHAR(300) NOT NULL,
    city VARCHAR(100) NOT NULL,
    details VARCHAR(1500) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'requested' CHECK (status IN ('requested','available','quoted','accepted','declined','cancelled')),
    standard_price_minor BIGINT,
    quoted_price_minor BIGINT,
    proposal TEXT,
    confirmed_start BIGINT,
    valid_until BIGINT,
    reviewed_by BIGINT REFERENCES estelley.users(id) ON DELETE RESTRICT,
    reviewed_at BIGINT,
    order_id BIGINT UNIQUE REFERENCES estelley.orders(id) ON DELETE RESTRICT,
    version INTEGER NOT NULL DEFAULT 1,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (standard_price_minor IS NULL OR standard_price_minor > 0),
    CHECK (quoted_price_minor IS NULL OR quoted_price_minor > 0)
);
CREATE INDEX care_requests_user_idx ON estelley.care_requests(user_id,id DESC);
CREATE INDEX care_requests_service_idx ON estelley.care_requests(service_id);
CREATE INDEX care_requests_reviewer_idx ON estelley.care_requests(reviewed_by);
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;


-- 007_care_estimates.sql
-- I used AI explanations and suggestions to help with this part: price snapshots. Estimates are not approved quotations or payment amounts.
ALTER TABLE estelley.care_requests
    ADD COLUMN requested_visits INTEGER CHECK (requested_visits BETWEEN 1 AND 366),
    ADD COLUMN estimate_rate_minor BIGINT CHECK (estimate_rate_minor > 0),
    ADD COLUMN estimated_total_minor BIGINT CHECK (estimated_total_minor > 0),
    ADD CONSTRAINT care_estimate_consistent CHECK (
        (requested_visits IS NULL AND estimate_rate_minor IS NULL AND estimated_total_minor IS NULL)
        OR (requested_visits IS NOT NULL AND estimate_rate_minor IS NOT NULL AND estimated_total_minor IS NOT NULL
            AND estimated_total_minor = requested_visits::bigint * estimate_rate_minor)
    );


-- 008_product_images.sql
-- I used AI explanations and suggestions to help with this part: media reference. Files stay outside public/.
ALTER TABLE estelley.products ADD COLUMN image_filename VARCHAR(40)
    CHECK (image_filename IS NULL OR image_filename ~ '^[a-f0-9]{32}\.jpg$');


-- 009_durable_product_images.sql
-- I used AI explanations and suggestions to help with this part: durable product-photo storage for hosts with ephemeral local disks.
-- Only sanitised JPEGs are stored. Existing product ownership/visibility checks still apply.
CREATE TABLE estelley.product_images (
    filename VARCHAR(40) PRIMARY KEY CHECK (filename ~ '^[a-f0-9]{32}\.jpg$'),
    content_base64 TEXT NOT NULL CHECK (octet_length(content_base64) <= 8388608),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
REVOKE ALL ON estelley.product_images FROM PUBLIC;

CREATE TABLE estelley.schema_migrations (name VARCHAR(160) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP);
INSERT INTO estelley.schema_migrations (name) VALUES ('001_accounts.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('002_catalogue.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('003_orders.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('004_payments.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('005_administration.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('006_care_requests.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('007_care_estimates.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('008_product_images.sql');
INSERT INTO estelley.schema_migrations (name) VALUES ('009_durable_product_images.sql');
REVOKE ALL ON ALL TABLES IN SCHEMA estelley FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA estelley FROM PUBLIC;
COMMIT;
