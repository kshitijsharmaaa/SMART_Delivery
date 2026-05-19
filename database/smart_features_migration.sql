-- ============================================================
-- SMART FEATURES MIGRATION
-- Run this AFTER existing migrations (otp_migration, etc.)
-- Safe to run on existing data — uses IF NOT EXISTS / IGNORE
-- ============================================================

-- 1. Add DOB + Birthday discount tracking to users
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS dob DATE NULL AFTER role,
    ADD COLUMN IF NOT EXISTS birthday_discount_used TINYINT(1) NOT NULL DEFAULT 0 AFTER dob;

-- 2. Add smart product tags to products
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS health_tags VARCHAR(255) NULL AFTER freshness_score,
    ADD COLUMN IF NOT EXISTS event_tag VARCHAR(60) NULL AFTER health_tags;

-- Index for fast event/health queries
CREATE INDEX IF NOT EXISTS idx_products_event_tag  ON products(event_tag);
CREATE INDEX IF NOT EXISTS idx_products_health_tags ON products(health_tags(50));

-- 3. Add cart_items table to track order history for "Buy Again"
--    (order_items links cart items to orders for frequency analysis)
CREATE TABLE IF NOT EXISTS order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT NOT NULL,
    product_id  INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    quantity    INT NOT NULL DEFAULT 1,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_oi_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_oi_order   ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_oi_product ON order_items(product_id);
CREATE INDEX IF NOT EXISTS idx_oi_customer ON order_items(order_id, product_id);

-- 4. Delivery fee config (stored in a simple config table)
CREATE TABLE IF NOT EXISTS app_config (
    config_key   VARCHAR(80) PRIMARY KEY,
    config_value VARCHAR(255) NOT NULL,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO app_config (config_key, config_value) VALUES
    ('delivery_fee',           '40'),
    ('free_delivery_threshold','1500')
ON DUPLICATE KEY UPDATE config_value = VALUES(config_value);

-- 5. Seed some example health_tags and event_tags on existing products
--    (safe — only updates where tags are NULL, won't overwrite custom data)
UPDATE products SET health_tags = 'healthy,organic'
WHERE LOWER(name) LIKE '%oat%'      AND health_tags IS NULL;

UPDATE products SET health_tags = 'healthy,protein'
WHERE LOWER(name) LIKE '%nut%'      AND health_tags IS NULL;

UPDATE products SET health_tags = 'healthy,protein,fitness snacks'
WHERE LOWER(name) LIKE '%protein%'  AND health_tags IS NULL;

UPDATE products SET health_tags = 'healthy,low sugar'
WHERE LOWER(name) LIKE '%sugar-free%' AND health_tags IS NULL;

UPDATE products SET health_tags = 'healthy,organic'
WHERE LOWER(name) LIKE '%juice%'    AND health_tags IS NULL;

-- Event tag seeds (adjust dates to your needs)
UPDATE products SET event_tag = 'birthday'
WHERE LOWER(name) LIKE '%cake%'     AND event_tag IS NULL;

UPDATE products SET event_tag = 'diwali'
WHERE LOWER(name) LIKE '%sweet%'    AND event_tag IS NULL;

UPDATE products SET event_tag = 'diwali'
WHERE LOWER(name) LIKE '%dry fruit%' AND event_tag IS NULL;
