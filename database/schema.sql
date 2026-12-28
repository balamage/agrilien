SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS agrilien
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE agrilien;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  username VARCHAR(190) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('farmer', 'buyer', 'admin') NOT NULL DEFAULT 'buyer',
  location VARCHAR(120) NOT NULL,
  village VARCHAR(120) NULL,
  activity VARCHAR(120) NULL,
  profile_image VARCHAR(255) NULL,
  verified_at TIMESTAMP NULL DEFAULT NULL,
  status ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
  MODIFY email VARCHAR(190) NULL,
  ADD COLUMN IF NOT EXISTS village VARCHAR(120) NULL,
  ADD COLUMN IF NOT EXISTS activity VARCHAR(120) NULL,
  ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS status ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
  MODIFY status ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active';

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(140) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12,2) UNSIGNED NOT NULL,
  currency ENUM('CDF', 'USD') NOT NULL DEFAULT 'CDF',
  unit VARCHAR(30) NOT NULL,
  quantity DECIMAL(12,2) UNSIGNED NOT NULL,
  location VARCHAR(120) NOT NULL,
  place VARCHAR(120) NULL,
  image_path VARCHAR(255) NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending', 'published', 'rejected', 'paused', 'sold', 'deleted') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_products_catalog (status, category, created_at)
) ENGINE=InnoDB;

ALTER TABLE products
  ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS currency ENUM('CDF', 'USD') NOT NULL DEFAULT 'CDF' AFTER price,
  ADD COLUMN IF NOT EXISTS place VARCHAR(120) NULL AFTER location,
  ADD COLUMN IF NOT EXISTS views INT UNSIGNED NOT NULL DEFAULT 0,
  MODIFY status ENUM('pending', 'published', 'rejected', 'paused', 'sold', 'deleted') NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  buyer_id INT UNSIGNED NOT NULL,
  farmer_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(12,2) UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
  total_amount DECIMAL(14,2) UNSIGNED NOT NULL,
  currency ENUM('CDF', 'USD') NOT NULL DEFAULT 'CDF',
  buyer_phone VARCHAR(30) NOT NULL,
  delivery_location VARCHAR(190) NOT NULL,
  buyer_note TEXT NULL,
  status ENUM('pending', 'accepted', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_farmer FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_orders_buyer (buyer_id, created_at),
  INDEX idx_orders_farmer (farmer_id, status, created_at)
) ENGINE=InnoDB;

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS currency ENUM('CDF', 'USD') NOT NULL DEFAULT 'CDF' AFTER total_amount;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  art VARCHAR(20) NOT NULL DEFAULT 'autres'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id INT UNSIGNED NOT NULL,
  recipient_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  body VARCHAR(2000) NOT NULL,
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  INDEX idx_messages_sender (sender_id, recipient_id, id),
  INDEX idx_messages_recipient (recipient_id, sender_id, read_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,
  title VARCHAR(140) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(255) NOT NULL,
  read_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_unread (user_id, read_at, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  reporter_id INT UNSIGNED NOT NULL,
  reason ENUM('inaccurate', 'unavailable', 'inappropriate', 'fraud', 'other') NOT NULL,
  details TEXT NULL,
  status ENUM('open', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_user FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_report_product_user (product_id, reporter_id),
  INDEX idx_reports_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL UNIQUE,
  buyer_id INT UNSIGNED NOT NULL,
  farmer_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_farmer FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_reviews_farmer (farmer_id, created_at)
) ENGINE=InnoDB;

INSERT INTO users (name, username, email, phone, password, role, location)
VALUES (
  'Administrateur Agrilien',
  'admin',
  'admin@agrilien.cd',
  '+243000000000',
  '$2y$10$WV5SuwxB83sxhKQMryNddeIf5AK6kbvaUmOUwfKXknkq4QjZdb8rK',
  'admin',
  'Goma'
)
ON DUPLICATE KEY UPDATE username = 'admin', role = 'admin';

INSERT INTO users (name, username, email, phone, password, role, location) VALUES
('Ferme de la Virunga', 'ferme-virunga', 'ferme.virunga@example.cd', '+243991234567', '$2y$10$FjegQlzx81w.7Uu4MV.R5.a2G8/VHfv4uVN25hT6ZUZfxYCidALbK', 'farmer', 'Rutshuru'),
('Coopérative du Kivu', 'coop-kivu', 'coop.kivu@example.cd', '+243992345678', '$2y$10$FjegQlzx81w.7Uu4MV.R5.a2G8/VHfv4uVN25hT6ZUZfxYCidALbK', 'farmer', 'Masisi')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (user_id, name, category, description, price, unit, quantity, location, status)
SELECT id, 'Haricots rouges du Kivu', 'Légumineuses',
       'Haricots soigneusement triés, récoltés dans les terres fertiles de Rutshuru. Vente en gros et au détail.',
       2800, 'kg', 500, 'Rutshuru', 'published'
FROM users WHERE email = 'ferme.virunga@example.cd'
AND NOT EXISTS (SELECT 1 FROM products WHERE name = 'Haricots rouges du Kivu');

INSERT INTO products (user_id, name, category, description, price, unit, quantity, location, status)
SELECT id, 'Pommes de terre fraîches', 'Tubercules',
       'Pommes de terre de montagne, fraîchement récoltées et disponibles en sacs de 50 kg.',
       1800, 'kg', 1200, 'Masisi', 'published'
FROM users WHERE email = 'coop.kivu@example.cd'
AND NOT EXISTS (SELECT 1 FROM products WHERE name = 'Pommes de terre fraîches');

-- Starting categories. The administrator can rename them, so they are only added to an empty table.
INSERT INTO categories (name, art)
SELECT name, art FROM (
  SELECT 'Tubercules' AS name, 'tubercules' AS art
  UNION ALL SELECT 'Céréales', 'cereales'
  UNION ALL SELECT 'Légumineuses', 'legumineuses'
  UNION ALL SELECT 'Légumes', 'legumes'
  UNION ALL SELECT 'Fruits', 'fruits'
  UNION ALL SELECT 'Élevage', 'elevage'
  UNION ALL SELECT 'Café & cacao', 'cafe'
  UNION ALL SELECT 'Autres', 'autres'
) defaults WHERE NOT EXISTS (SELECT 1 FROM categories);

-- Keep the categories that existing listings already use.
INSERT INTO categories (name, art)
SELECT DISTINCT p.category, CASE p.category WHEN 'Fruits & légumes' THEN 'fruits' WHEN 'Céréales & légumineuses' THEN 'cereales' ELSE 'autres' END
FROM products p WHERE NOT EXISTS (SELECT 1 FROM categories c WHERE c.name = p.category);
