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
