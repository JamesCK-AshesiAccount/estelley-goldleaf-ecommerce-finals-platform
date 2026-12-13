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
