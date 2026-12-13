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
