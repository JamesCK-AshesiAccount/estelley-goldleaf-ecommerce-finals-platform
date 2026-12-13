-- I used AI explanations and suggestions to help with this part: durable product-photo storage for hosts with ephemeral local disks.
-- Only sanitised JPEGs are stored. Existing product ownership/visibility checks still apply.
CREATE TABLE estelley.product_images (
    filename VARCHAR(40) PRIMARY KEY CHECK (filename ~ '^[a-f0-9]{32}\.jpg$'),
    content_base64 TEXT NOT NULL CHECK (octet_length(content_base64) <= 8388608),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
REVOKE ALL ON estelley.product_images FROM PUBLIC;
