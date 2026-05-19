-- ============================================================
-- OTP & Phone Login Migration
-- Compatible with MySQL 5.7+ and MySQL 8.0+
--
-- Run order:
--   1. schema.sql
--   2. catalog_migration.sql
--   3. rbac_migration.sql
--   4. live_tracking_migration.sql   (if present)
--   5. expiry_migration.sql          (if present)
--   6. THIS FILE  ← otp_migration.sql
--
-- Safe to run multiple times (all statements are idempotent).
-- ============================================================

-- ── 1. users: phone_verified ──────────────────────────────────────────────
SET @col = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'users'
      AND COLUMN_NAME  = 'phone_verified'
);
SET @sql = IF(@col = 0,
    'ALTER TABLE users ADD COLUMN phone_verified TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT ''phone_verified already exists'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── 2. users: otp_code ────────────────────────────────────────────────────
SET @col = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'users'
      AND COLUMN_NAME  = 'otp_code'
);
SET @sql = IF(@col = 0,
    'ALTER TABLE users ADD COLUMN otp_code VARCHAR(10) NULL',
    'SELECT ''otp_code already exists'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── 3. users: otp_expires_at ──────────────────────────────────────────────
SET @col = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'users'
      AND COLUMN_NAME  = 'otp_expires_at'
);
SET @sql = IF(@col = 0,
    'ALTER TABLE users ADD COLUMN otp_expires_at DATETIME NULL',
    'SELECT ''otp_expires_at already exists'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── 4. users: make email nullable (drivers may not have one) ──────────────
ALTER TABLE users MODIFY COLUMN email VARCHAR(120) NULL;

-- ── 5. users: phone — ensure nullable VARCHAR(20) ────────────────────────
ALTER TABLE users MODIFY COLUMN phone VARCHAR(20) NULL;

-- ── 6. users: unique index on phone ──────────────────────────────────────
SET @idx = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'users'
      AND INDEX_NAME   = 'idx_users_phone'
);
SET @sql = IF(@idx = 0,
    'CREATE UNIQUE INDEX idx_users_phone ON users(phone)',
    'SELECT ''idx_users_phone already exists'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── 7. orders: unavailable_items_handled ─────────────────────────────────
SET @col = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'orders'
      AND COLUMN_NAME  = 'unavailable_items_handled'
);
SET @sql = IF(@col = 0,
    'ALTER TABLE orders ADD COLUMN unavailable_items_handled JSON NULL',
    'SELECT ''unavailable_items_handled already exists'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── 8. products: availability ─────────────────────────────────────────────
-- (also in rbac_migration.sql — safe to run again)
SET @col = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'products'
      AND COLUMN_NAME  = 'availability'
);
SET @sql = IF(@col = 0,
    "ALTER TABLE products ADD COLUMN availability ENUM('available','out_of_stock') NOT NULL DEFAULT 'available'",
    'SELECT ''availability already exists'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── 9. Verification: show final column list for users ────────────────────
SELECT
    COLUMN_NAME,
    COLUMN_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME   = 'users'
ORDER BY ORDINAL_POSITION;
