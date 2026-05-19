-- ============================================================
-- Live Location Tracking Migration
-- Run this after your existing schema.sql
-- ============================================================

-- Driver real-time location table
CREATE TABLE IF NOT EXISTS driver_locations (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    driver_id  INT NOT NULL,
    latitude   DECIMAL(10,6) NOT NULL,
    longitude  DECIMAL(10,6) NOT NULL,
    accuracy   FLOAT NULL,
    heading    FLOAT NULL COMMENT 'degrees 0-360',
    speed      FLOAT NULL COMMENT 'm/s',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_dl_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_driver_location (driver_id)  -- one row per driver, always overwritten
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index for fast lookups by driver
CREATE INDEX IF NOT EXISTS idx_driver_locations_driver ON driver_locations(driver_id);
CREATE INDEX IF NOT EXISTS idx_driver_locations_updated ON driver_locations(updated_at);

-- Add driver_accepted and picked_up_at to orders if not already present
-- (already used in DriverController but may be missing from original schema)
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS driver_accepted  TINYINT(1)  NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS picked_up_at     DATETIME    NULL;
