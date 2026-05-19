-- ============================================================
-- Warehouse & Tracking Fix Migration
-- Run this ONCE against your existing database.
-- Adds delivery destination lat/lng to orders so the map can
-- draw a real warehouse → customer route.
-- ============================================================

-- Step 1: Add delivery destination coordinates to orders.
-- delivery_lat / delivery_lng = the customer's address coordinates.
-- These are set at order-creation time and never change.
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS delivery_lat  DECIMAL(10,6) NULL COMMENT 'Customer destination latitude',
    ADD COLUMN IF NOT EXISTS delivery_lng  DECIMAL(10,6) NULL COMMENT 'Customer destination longitude';

-- Step 2: Index for fast joins in ETA queries
CREATE INDEX IF NOT EXISTS idx_orders_delivery_coords
    ON orders (delivery_lat, delivery_lng);

-- Step 3: Seed the warehouse/driver starting location as a
-- constant so the app can reference it without hardcoding in PHP.
-- (Optional – the PHP constant is the canonical value; this is
--  for reference / admin queries.)
CREATE TABLE IF NOT EXISTS app_settings (
    `key`        VARCHAR(80)  NOT NULL PRIMARY KEY,
    `value`      TEXT         NOT NULL,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO app_settings (`key`, `value`) VALUES
    ('warehouse_lat', '22.76681673284267'),
    ('warehouse_lng', '75.90734989806201'),
    ('warehouse_label', 'SMART Delivery Warehouse')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
