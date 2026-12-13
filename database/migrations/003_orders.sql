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
