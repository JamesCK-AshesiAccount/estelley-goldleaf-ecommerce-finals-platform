-- I used AI explanations and suggestions to help with this part: media reference. Files stay outside public/.
ALTER TABLE estelley.products ADD COLUMN image_filename VARCHAR(40)
    CHECK (image_filename IS NULL OR image_filename ~ '^[a-f0-9]{32}\.jpg$');
