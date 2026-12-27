-- Optional sample listings for development. Never import this in production.
SET NAMES utf8mb4;
USE agrilien;

INSERT INTO products (user_id, name, category, description, price, unit, quantity, location, status)
SELECT u.id, d.name, d.category, d.description, d.price, d.unit, d.quantity, d.location, 'published'
FROM (
  SELECT 'ferme-virunga' AS farmer, 'Café arabica en parche' AS name, 'Café & cacao' AS category, 'Café lavé et séché au soleil, prêt à décortiquer.' AS description, 9500 AS price, 'kg' AS unit, 320 AS quantity, 'Rutshuru' AS location
  UNION ALL SELECT 'coop-kivu', 'Avocats', 'Fruits & légumes', 'Avocats cueillis à la commande.', 500, 'pièce', 800, 'Beni'
  UNION ALL SELECT 'coop-kivu', 'Choux pommés', 'Fruits & légumes', 'Choux fermes de la saison.', 1500, 'pièce', 260, 'Lubero'
  UNION ALL SELECT 'ferme-virunga', 'Maïs en grains', 'Céréales & légumineuses', 'Maïs sec, trié à la main.', 60000, 'sac de 50 kg', 40, 'Rutshuru'
  UNION ALL SELECT 'coop-kivu', 'Lait frais', 'Élevage', 'Lait du matin, à prendre sur place.', 2000, 'litre', 90, 'Masisi'
  UNION ALL SELECT 'ferme-virunga', 'Miel', 'Autres', 'Miel filtré, en bidon.', 12000, 'litre', 35, 'Walikale'
) d JOIN users u ON u.username = d.farmer
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.name = d.name);
UPDATE users SET verified_at = COALESCE(verified_at, CURRENT_TIMESTAMP) WHERE username = 'coop-kivu';
