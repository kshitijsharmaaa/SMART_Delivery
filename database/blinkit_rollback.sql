-- ============================================================
-- BlinkIT Import ROLLBACK
-- Removes all 1,559 products inserted by blinkit_import.sql
-- and the 13 categories (only if they have no remaining products)
--
-- Safe to run: uses transactions, checks before deleting categories
-- ============================================================

START TRANSACTION;

-- ── Step 1: Delete all Blinkit products ─────────────────────────
-- Identified by their description pattern (rated.) and placehold.co images
DELETE FROM products
WHERE
    description REGEXP '⭐ [0-9]+\.[0-9]+ rated\.'
    AND image_url LIKE '%placehold.co%';

-- ── Step 2: Delete Blinkit categories — only if now empty ────────
-- (skips any category that has your own products linked to it)
DELETE FROM categories
WHERE name IN (
    'Atta, Rice & Dal',
    'Bakery & Breads',
    'Baking & Cooking',
    'Canned & Packaged Foods',
    'Chicken, Meat & Fish',
    'Cleaning Essentials',
    'Cold Drinks & Juices',
    'Dairy & Breakfast',
    'Fruits & Vegetables',
    'Grocery Essentials',
    'Instant & Frozen Food',
    'Personal Care',
    'Snacks & Munchies'
)
AND id NOT IN (
    SELECT DISTINCT category_id FROM products
);

COMMIT;

-- ── Verify ───────────────────────────────────────────────────────
SELECT COUNT(*) AS remaining_blinkit_products
FROM products
WHERE description REGEXP '⭐ [0-9]+\.[0-9]+ rated\.'
  AND image_url LIKE '%placehold.co%';

SELECT COUNT(*) AS remaining_products_total FROM products;
SELECT COUNT(*) AS remaining_categories_total FROM categories;
