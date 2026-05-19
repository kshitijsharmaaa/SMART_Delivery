-- RBAC Migration: Support Tickets & Product Availability
-- Run this after schema.sql and catalog_migration.sql

-- 1. Ensure users.role column exists (it does in schema.sql, this is a safety check)
ALTER TABLE users
    MODIFY COLUMN role ENUM('customer', 'admin', 'driver') NOT NULL DEFAULT 'customer';

-- 2. Add availability column to products if not present
ALTER TABLE products
    ADD COLUMN IF NOT EXISTS availability ENUM('available', 'out_of_stock') NOT NULL DEFAULT 'available';

-- 3. Support tickets table (customer queries / complaints)
CREATE TABLE IF NOT EXISTS support_tickets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    order_id    INT NULL,
    subject     VARCHAR(200) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    admin_reply TEXT NULL,
    replied_at  DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tickets_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tickets_order    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_tickets_customer ON support_tickets(customer_id);
CREATE INDEX IF NOT EXISTS idx_tickets_status   ON support_tickets(status);

-- 4. Driver acceptance tracking
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS driver_accepted TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS driver_accepted_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS picked_up_at DATETIME NULL;
