-- ============================================================
-- Substitution Feature Migration
-- SMART Delivery — run this after the base schema.sql
-- ============================================================

-- 1. Drop legacy single-row substitution columns from orders
--    (they are now stored properly in substitution_requests)
--    Only alter if columns exist — safe to run multiple times.
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS substitution_status VARCHAR(20) NOT NULL DEFAULT 'none',
    ADD COLUMN IF NOT EXISTS substitution_original_item VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS substitution_suggested_item VARCHAR(150) NULL;

-- 2. Drop and recreate substitution_requests with multi-item support
DROP TABLE IF EXISTS substitution_items;
DROP TABLE IF EXISTS substitution_responses;
DROP TABLE IF EXISTS substitution_requests;

CREATE TABLE substitution_requests (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT         NOT NULL,
    original_item VARCHAR(150) NOT NULL,         -- item name that became unavailable
    reason        TEXT        NULL,               -- admin note to customer
    status        ENUM('pending','approved','rejected','cancelled')
                              NOT NULL DEFAULT 'pending',
    requested_by  INT         NULL,               -- admin user id
    requested_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at  DATETIME    NULL,
    CONSTRAINT fk_sub_req_order  FOREIGN KEY (order_id)     REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_req_admin  FOREIGN KEY (requested_by) REFERENCES users(id)  ON DELETE SET NULL
);

-- 3. One row per substitute product option (admin picks 1-N)
CREATE TABLE substitution_items (
    id                     INT AUTO_INCREMENT PRIMARY KEY,
    substitution_request_id INT          NOT NULL,
    product_id             INT          NULL,     -- NULL = free-text option
    product_name           VARCHAR(150) NOT NULL,
    product_price          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    product_image_url      VARCHAR(500) NULL,
    product_category       VARCHAR(100) NULL,
    sort_order             TINYINT      NOT NULL DEFAULT 0,
    CONSTRAINT fk_sub_item_req  FOREIGN KEY (substitution_request_id)
        REFERENCES substitution_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_item_prod FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE SET NULL
);

-- 4. Customer response: which option they chose (or rejected all)
CREATE TABLE substitution_responses (
    id                     INT AUTO_INCREMENT PRIMARY KEY,
    substitution_request_id INT NOT NULL UNIQUE,
    chosen_item_id         INT  NULL,             -- NULL = rejected all
    decision               ENUM('accepted','rejected') NOT NULL,
    responded_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sub_resp_req  FOREIGN KEY (substitution_request_id)
        REFERENCES substitution_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_resp_item FOREIGN KEY (chosen_item_id)
        REFERENCES substitution_items(id) ON DELETE SET NULL
);

-- 5. Useful indexes
CREATE INDEX idx_sub_req_order   ON substitution_requests(order_id);
CREATE INDEX idx_sub_req_status  ON substitution_requests(status);
CREATE INDEX idx_sub_item_req    ON substitution_items(substitution_request_id);
CREATE INDEX idx_sub_resp_req    ON substitution_responses(substitution_request_id);
