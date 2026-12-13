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
