CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    icon VARCHAR(20) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_categories_name (name)
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    category_id INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_products_category (category_id),
    INDEX idx_products_name (name),
    INDEX idx_products_stock (stock)
);

INSERT INTO categories (name, icon) VALUES
('Fruits & Vegetables', '🥦'),
('Dairy & Breakfast', '🥛'),
('Snacks & Munchies', '🍿'),
('Cold Drinks & Juices', '🥤'),
('Instant & Frozen Food', '🍜'),
('Tea, Coffee & Health Drinks', '☕'),
('Sweet Cravings', '🍫'),
('Atta, Rice & Dal', '🌾'),
('Masala & Dry Fruits', '🌶️'),
('Sauces & Spreads', '🍯'),
('Chicken, Meat & Fish', '🍗'),
('Organic & Premium', '🌿'),
('Baby Care', '🍼'),
('Pet Care', '🐾'),
('Cleaning Essentials', '🧴'),
('Personal Care', '🛁')
ON DUPLICATE KEY UPDATE icon = VALUES(icon);

INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Amul Milk', 'Fresh toned milk 1L pack.', 68.00, c.id, 180, 'https://placehold.co/400x260/png?text=Amul+Milk' FROM categories c WHERE c.name = 'Dairy & Breakfast' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Amul Milk');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Mother Dairy Curd', 'Classic fresh curd cup.', 42.00, c.id, 120, 'https://placehold.co/400x260/png?text=Curd' FROM categories c WHERE c.name = 'Dairy & Breakfast' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Mother Dairy Curd');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Lays Chips', 'Classic salted potato chips.', 20.00, c.id, 250, 'https://placehold.co/400x260/png?text=Lays+Chips' FROM categories c WHERE c.name = 'Snacks & Munchies' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Lays Chips');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Coca Cola', '750ml chilled soft drink bottle.', 40.00, c.id, 140, 'https://placehold.co/400x260/png?text=Coca+Cola' FROM categories c WHERE c.name = 'Cold Drinks & Juices' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Coca Cola');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Maggi Noodles', '2-minute masala noodles pack.', 16.00, c.id, 320, 'https://placehold.co/400x260/png?text=Maggi' FROM categories c WHERE c.name = 'Instant & Frozen Food' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Maggi Noodles');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Bananas', 'Fresh ripe bananas, pack of 6.', 48.00, c.id, 90, 'https://placehold.co/400x260/png?text=Bananas' FROM categories c WHERE c.name = 'Fruits & Vegetables' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Bananas');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Tomatoes', 'Farm fresh red tomatoes 500g.', 24.00, c.id, 110, 'https://placehold.co/400x260/png?text=Tomatoes' FROM categories c WHERE c.name = 'Fruits & Vegetables' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Tomatoes');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Basmati Rice', 'Premium long grain basmati rice 1kg.', 135.00, c.id, 70, 'https://placehold.co/400x260/png?text=Basmati+Rice' FROM categories c WHERE c.name = 'Atta, Rice & Dal' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Basmati Rice');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Orange Juice', 'Refreshing orange fruit drink 1L.', 85.00, c.id, 60, 'https://placehold.co/400x260/png?text=Orange+Juice' FROM categories c WHERE c.name = 'Cold Drinks & Juices' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Orange Juice');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Dark Chocolate', 'Rich cocoa chocolate bar.', 95.00, c.id, 130, 'https://placehold.co/400x260/png?text=Chocolate' FROM categories c WHERE c.name = 'Sweet Cravings' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Dark Chocolate');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Green Tea', 'Immunity support green tea bags.', 175.00, c.id, 55, 'https://placehold.co/400x260/png?text=Green+Tea' FROM categories c WHERE c.name = 'Tea, Coffee & Health Drinks' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Green Tea');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Mixed Dry Fruits', 'Roasted almonds, cashews, and raisins.', 299.00, c.id, 45, 'https://placehold.co/400x260/png?text=Dry+Fruits' FROM categories c WHERE c.name = 'Masala & Dry Fruits' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Mixed Dry Fruits');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Peanut Butter', 'Creamy protein-rich peanut butter jar.', 210.00, c.id, 65, 'https://placehold.co/400x260/png?text=Peanut+Butter' FROM categories c WHERE c.name = 'Sauces & Spreads' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Peanut Butter');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Chicken Breast', 'Fresh cleaned chicken breast 500g.', 245.00, c.id, 38, 'https://placehold.co/400x260/png?text=Chicken' FROM categories c WHERE c.name = 'Chicken, Meat & Fish' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Chicken Breast');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Organic Honey', 'Premium organic honey jar 250g.', 320.00, c.id, 28, 'https://placehold.co/400x260/png?text=Organic+Honey' FROM categories c WHERE c.name = 'Organic & Premium' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Organic Honey');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Baby Lotion', 'Gentle baby body lotion.', 155.00, c.id, 32, 'https://placehold.co/400x260/png?text=Baby+Lotion' FROM categories c WHERE c.name = 'Baby Care' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Baby Lotion');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Dog Food', 'Complete nutrition dog food pack.', 499.00, c.id, 24, 'https://placehold.co/400x260/png?text=Dog+Food' FROM categories c WHERE c.name = 'Pet Care' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Dog Food');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Floor Cleaner', 'Lemon fresh disinfectant floor cleaner.', 120.00, c.id, 85, 'https://placehold.co/400x260/png?text=Floor+Cleaner' FROM categories c WHERE c.name = 'Cleaning Essentials' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Floor Cleaner');
INSERT INTO products (name, description, price, category_id, stock, image_url)
SELECT 'Face Wash', 'Daily use gentle face wash.', 149.00, c.id, 75, 'https://placehold.co/400x260/png?text=Face+Wash' FROM categories c WHERE c.name = 'Personal Care' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Face Wash');