-- ============================================================
-- CHECKOUT SIMPLIFICATION MIGRATION
-- Add delivery_address to users table.
-- Make orders.sender_* fields nullable for backward compat.
-- Run ONCE on existing database — all changes are safe/additive.
-- ============================================================

-- 1. Add delivery_address to users (nullable — prompted on first checkout)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS delivery_address TEXT NULL AFTER phone;

-- 2. Make sender fields nullable in orders (keep old data intact)
ALTER TABLE orders
    MODIFY COLUMN sender_name  VARCHAR(120) NULL,
    MODIFY COLUMN sender_phone VARCHAR(20)  NULL,
    MODIFY COLUMN pickup_address TEXT NULL;

-- 3. Back-fill existing orders: set sender = receiver where sender is blank
UPDATE orders
SET sender_name  = receiver_name,
    sender_phone = receiver_phone
WHERE (sender_name  IS NULL OR sender_name  = '')
  AND (receiver_name IS NOT NULL AND receiver_name != '');
