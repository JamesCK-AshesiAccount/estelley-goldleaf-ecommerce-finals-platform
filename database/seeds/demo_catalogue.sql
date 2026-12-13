-- I used AI explanations and suggestions to help with this part: demonstration data only. These are not confirmed prices or inventory.
INSERT INTO estelley.categories (name, slug) VALUES
    ('Medical equipment', 'medical-equipment'),
    ('Healthcare supplies', 'healthcare-supplies'),
    ('Selected merchandise', 'selected-merchandise')
ON CONFLICT (slug) DO NOTHING;

INSERT INTO estelley.products (category_id, sku, slug, name, description, price_minor, stock_quantity, active, is_demo)
SELECT c.id, d.sku, d.slug, d.name,
    'Demonstration listing. Product specifications, suppliers, pricing and availability will be confirmed before launch.',
    d.price_minor, d.stock_quantity, true, true
FROM (VALUES
    ('medical-equipment', 'DEMO-BP-001', 'demo-blood-pressure-monitor', 'Blood pressure monitor', 45000, 8),
    ('medical-equipment', 'DEMO-THERM-001', 'demo-digital-thermometer', 'Digital thermometer', 9500, 20),
    ('medical-equipment', 'DEMO-MOB-001', 'demo-walking-frame', 'Walking frame', 65000, 0),
    ('healthcare-supplies', 'DEMO-KIT-001', 'demo-first-aid-kit', 'First aid kit', 18000, 12),
    ('healthcare-supplies', 'DEMO-GLOVE-001', 'demo-disposable-gloves', 'Disposable gloves', 8500, 30),
    ('selected-merchandise', 'DEMO-TOTE-001', 'demo-care-tote', 'Care essentials tote', 12000, 6)
) AS d(category_slug, sku, slug, name, price_minor, stock_quantity)
JOIN estelley.categories c ON c.slug = d.category_slug
ON CONFLICT (sku) DO NOTHING;
