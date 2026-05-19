-- ============================================================
-- COUPON SYSTEM MIGRATION
-- Safe to run on existing database — uses IF NOT EXISTS
-- ============================================================

-- 1. Coupons master table
CREATE TABLE IF NOT EXISTS coupons (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(40) NOT NULL UNIQUE,
    description      VARCHAR(255) NULL,
    type             ENUM('percent','flat','free_delivery','category') NOT NULL DEFAULT 'percent',
    value            DECIMAL(10,2) NOT NULL DEFAULT 0,      -- % or ₹ amount
    category_tag     VARCHAR(80)  NULL,                      -- for type=category (matches health_tags)
    min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_discount     DECIMAL(10,2) NULL,                     -- cap on percent discounts
    valid_from       DATE NOT NULL DEFAULT (CURDATE()),
    valid_to         DATE NOT NULL,
    usage_limit      INT NULL,                               -- total uses allowed (NULL = unlimited)
    per_user_limit   INT NOT NULL DEFAULT 1,
    active           TINYINT(1) NOT NULL DEFAULT 1,
    is_birthday      TINYINT(1) NOT NULL DEFAULT 0,         -- links to birthday logic
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Coupon usage log
CREATE TABLE IF NOT EXISTS coupon_usages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id  INT NOT NULL,
    user_id    INT NOT NULL,
    order_id   INT NULL,
    used_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cu_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    CONSTRAINT fk_cu_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_cu_order  FOREIGN KEY (order_id)  REFERENCES orders(id)  ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_cu_coupon ON coupon_usages(coupon_id);
CREATE INDEX IF NOT EXISTS idx_cu_user   ON coupon_usages(user_id);

-- 3. Add coupon tracking columns to orders (nullable — safe for existing rows)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS coupon_code     VARCHAR(40)    NULL AFTER handling_badges,
    ADD COLUMN IF NOT EXISTS coupon_discount DECIMAL(10,2)  NULL DEFAULT 0 AFTER coupon_code,
    ADD COLUMN IF NOT EXISTS grand_total     DECIMAL(10,2)  NULL AFTER coupon_discount;

-- 4. Seed example coupons
INSERT INTO coupons (code, description, type, value, min_order_amount, max_discount, valid_from, valid_to, usage_limit, per_user_limit, active, is_birthday)
VALUES
    ('HAPPYBDAY10',   '10% OFF on your birthday!',            'percent',      10,  0,    200,  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), NULL, 1, 1, 1),
    ('SAVE100',       '₹100 OFF on orders above ₹999',        'flat',        100, 999,  NULL,  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 MONTH), 500, 3, 1, 0),
    ('FREEDELIVERY',  'Free delivery on any order',           'free_delivery',  0,  0,   NULL,  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 200, 2, 1, 0),
    ('HEALTH50',      '₹50 OFF on healthy products',          'category',     50, 299,  NULL,  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 MONTH), 300, 5, 1, 0),
    ('WELCOME20',     '20% OFF for new customers',            'percent',      20,  0,    300,  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 6 MONTH), 1000, 1, 1, 0)
ON DUPLICATE KEY UPDATE updated_at = updated_at;
