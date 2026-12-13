-- I used AI explanations and suggestions to help with this part: demonstration services/prices. No real staff, visits or clinical claims.
INSERT INTO estelley.care_services (slug,name,description) VALUES
('elderly-care','Elderly care','Personal support at home. Care arrangements and professional suitability require review before confirmation.'),
('home-nursing','Routine home nursing visits','A request for a home nursing visit, subject to professional review and availability.'),
('medical-coordination','Medical care coordination','Help coordinating appointments and care arrangements, subject to an agreed scope.'),
('appointment-accompaniment','Medical appointment accompaniment','A request for support accompanying a person to an appointment, subject to availability.')
ON CONFLICT (slug) DO NOTHING;
INSERT INTO estelley.care_prices (service_id,tier,price_minor)
SELECT s.id,p.tier,p.price_minor FROM estelley.care_services s
CROSS JOIN (VALUES ('essential',20000),('signature',35000),('goldleaf_private',50000)) AS p(tier,price_minor)
ON CONFLICT (service_id,tier) DO NOTHING;
