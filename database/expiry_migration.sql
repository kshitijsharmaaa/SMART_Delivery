-- ═══════════════════════════════════════════════════════════════
--  Expiry Date & Freshness Score Migration
--  Run ONCE after base schema.sql has been applied.
-- ═══════════════════════════════════════════════════════════════

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS expiry_date    DATE           NULL    DEFAULT NULL
        COMMENT 'Product best-before / expiry date (set by admin)',
    ADD COLUMN IF NOT EXISTS freshness_score TINYINT UNSIGNED NOT NULL DEFAULT 100
        COMMENT 'Auto-calculated 0-100 score from expiry_date (100 = no expiry set)';

-- Index for efficient expiry queries
CREATE INDEX IF NOT EXISTS idx_products_expiry ON products(expiry_date);

-- Seed existing rows to 100 (non-perishable default)
UPDATE products SET freshness_score = 100 WHERE expiry_date IS NULL;
