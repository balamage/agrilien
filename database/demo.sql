-- Optional sample listings for development. Never import this in production.
SET NAMES utf8mb4;
USE agrilien;

INSERT INTO products (user_id, name, category, description, price, currency, unit, quantity, location, place, status)
SELECT u.id, d.name, d.category, d.description, d.price, d.currency, d.unit, d.quantity, d.location, d.place, 'published'
FROM (
  SELECT 'ferme-virunga' AS farmer, 'Café arabica en parche' AS name, 'Café & cacao' AS category, 'Café lavé et séché au soleil, prêt à décortiquer.' AS description, 4 AS price, 'USD' AS currency, 'kg' AS unit, 320 AS quantity, 'Rutshuru' AS location, 'Kiwanja' AS place
  UNION ALL SELECT 'coop-kivu', 'Avocats', 'Fruits', 'Avocats cueillis à la commande.', 500, 'CDF', 'pièce', 800, 'Beni', 'Oicha'
  UNION ALL SELECT 'coop-kivu', 'Choux pommés', 'Légumes', 'Choux fermes de la saison.', 1500, 'CDF', 'pièce', 260, 'Lubero', 'Kirumba'
  UNION ALL SELECT 'ferme-virunga', 'Maïs en grains', 'Céréales', 'Maïs sec, trié à la main.', 60000, 'CDF', 'sac de 50 kg', 40, 'Rutshuru', 'Nyamilima'
  UNION ALL SELECT 'coop-kivu', 'Lait frais', 'Élevage', 'Lait du matin, à prendre sur place.', 2000, 'CDF', 'litre', 90, 'Masisi', 'Kitchanga'
  UNION ALL SELECT 'ferme-virunga', 'Miel', 'Autres', 'Miel filtré, en bidon.', 12000, 'CDF', 'litre', 35, 'Walikale', NULL
) d JOIN users u ON u.username = d.farmer
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.name = d.name);
UPDATE users SET verified_at = COALESCE(verified_at, CURRENT_TIMESTAMP) WHERE username = 'coop-kivu';

-- A demo buyer, with the same password as the demo farmers, one order in each state and a conversation.
INSERT INTO users (name, username, email, phone, password, role, location)
SELECT 'Restaurant du Lac', 'restaurant-lac', 'restaurant.lac@example.cd', '+243993456789', password, 'buyer', 'Goma' FROM users WHERE username = 'coop-kivu'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO orders (product_id, buyer_id, farmer_id, quantity, unit_price, total_amount, currency, buyer_phone, delivery_location, buyer_note, status)
SELECT p.id, b.id, p.user_id, d.quantity, p.price, d.quantity * p.price, p.currency, b.phone, 'Goma, quartier Himbi', d.note, d.status
FROM (
  SELECT 'Pommes de terre fraîches' AS product, 150 AS quantity, 'Livraison possible vendredi matin ?' AS note, 'pending' AS status
  UNION ALL SELECT 'Choux pommés', 40, NULL, 'accepted'
  UNION ALL SELECT 'Avocats', 100, NULL, 'completed'
) d JOIN products p ON p.name = d.product JOIN users b ON b.username = 'restaurant-lac'
WHERE NOT EXISTS (SELECT 1 FROM orders o WHERE o.buyer_id = b.id);

INSERT INTO messages (sender_id, recipient_id, product_id, body)
SELECT IF(d.from_buyer, b.id, p.user_id), IF(d.from_buyer, p.user_id, b.id), p.id, d.body
FROM (
  SELECT 1 AS position, 1 AS from_buyer, 'Bonjour, vos pommes de terre sont-elles triées par taille ?' AS body
  UNION ALL SELECT 2, 0, 'Bonjour. Oui, je sépare les grosses et les moyennes.'
  UNION ALL SELECT 3, 1, 'Pour 150 kg, pouvez-vous faire 1 700 FC le kilo ?'
) d JOIN products p ON p.name = 'Pommes de terre fraîches' JOIN users b ON b.username = 'restaurant-lac'
WHERE NOT EXISTS (SELECT 1 FROM messages m WHERE m.sender_id = b.id) ORDER BY d.position;

-- Demo accounts for development sign in with demo1234.
UPDATE users SET password = '$2y$12$9jttzy69s/GEhifXWpBScuECXX.lhGvO06zS2E0b6q588URVP4T9O' WHERE username IN ('ferme-virunga', 'coop-kivu', 'restaurant-lac');
