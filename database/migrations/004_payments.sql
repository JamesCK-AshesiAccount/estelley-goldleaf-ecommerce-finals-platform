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
