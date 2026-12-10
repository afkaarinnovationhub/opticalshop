-- =====================================================================
-- Migration: suppliers, purchase invoices (payables) and supplier payments
-- Safe on a live database: only CREATE TABLE IF NOT EXISTS, no data changes.
--   mysql -u root -p opticalshop < database/migrations/2026_11_28_suppliers.sql
-- (Also included in database/schema.sql for fresh installs.)
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS suppliers (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(150) NOT NULL,
  contact_person  VARCHAR(100) NULL,
  phone           VARCHAR(30)  NULL,
  phone2          VARCHAR(30)  NULL,
  email           VARCHAR(150) NULL,
  address         VARCHAR(255) NULL,
  notes           TEXT         NULL,
  active          TINYINT(1)   NOT NULL DEFAULT 1,
  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_suppliers_name (name),
  KEY idx_suppliers_phone (phone),
  CONSTRAINT fk_suppliers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase invoices = what we owe suppliers (payables).
-- type 'opening' = debt that existed before the system (no items, no stock).
CREATE TABLE IF NOT EXISTS purchases (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id            INT UNSIGNED NOT NULL COMMENT 'Branch that received the goods',
  supplier_id          INT UNSIGNED NOT NULL,
  purchase_no          VARCHAR(30)  NOT NULL COMMENT 'PUR-MWO1-2026-00001',
  type                 ENUM('purchase','opening') NOT NULL DEFAULT 'purchase',
  supplier_invoice_no  VARCHAR(60)  NULL COMMENT 'The number printed on the supplier''s invoice',
  invoice_date         DATE         NOT NULL,
  due_date             DATE         NULL,
  subtotal             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total                DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid                 DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  balance              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status               ENUM('paid','partial','unpaid','void') NOT NULL DEFAULT 'unpaid',
  notes                VARCHAR(500) NULL,
  void_reason          VARCHAR(255) NULL,
  voided_by            INT UNSIGNED NULL,
  voided_at            DATETIME     NULL,
  created_by           INT UNSIGNED NULL,
  created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_purchases_no (purchase_no),
  KEY idx_purchases_supplier (supplier_id),
  KEY idx_purchases_branch_date (branch_id, invoice_date),
  KEY idx_purchases_status (status),
  KEY idx_purchases_due (due_date),
  CONSTRAINT fk_purchases_branch   FOREIGN KEY (branch_id)   REFERENCES branches(id),
  CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_purchases_voided_by  FOREIGN KEY (voided_by)  REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_purchases_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_id  INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NOT NULL,
  item_name    VARCHAR(150) NOT NULL,
  sku          VARCHAR(30)  NULL,
  quantity     INT          NOT NULL,
  unit_cost    DECIMAL(12,2) NOT NULL,
  line_total   DECIMAL(12,2) NOT NULL,
  KEY idx_pi_purchase (purchase_id),
  KEY idx_pi_product (product_id),
  CONSTRAINT fk_pi_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id),
  CONSTRAINT fk_pi_product  FOREIGN KEY (product_id)  REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One payment voucher can settle several invoices (see allocations).
CREATE TABLE IF NOT EXISTS supplier_payments (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id          INT UNSIGNED NOT NULL COMMENT 'Branch that paid',
  supplier_id        INT UNSIGNED NOT NULL,
  voucher_no         VARCHAR(30)  NOT NULL COMMENT 'PV-MWO1-2026-00001',
  payment_method_id  INT UNSIGNED NOT NULL,
  amount             DECIMAL(12,2) NOT NULL,
  reference          VARCHAR(100) NULL,
  notes              VARCHAR(255) NULL,
  status             ENUM('active','void') NOT NULL DEFAULT 'active',
  void_reason        VARCHAR(255) NULL,
  voided_by          INT UNSIGNED NULL,
  voided_at          DATETIME     NULL,
  paid_by            INT UNSIGNED NULL,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sp_voucher (voucher_no),
  KEY idx_sp_supplier (supplier_id),
  KEY idx_sp_created (created_at),
  CONSTRAINT fk_sp_branch   FOREIGN KEY (branch_id)   REFERENCES branches(id),
  CONSTRAINT fk_sp_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_sp_method   FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id),
  CONSTRAINT fk_sp_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_sp_paid_by   FOREIGN KEY (paid_by)   REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_payment_allocations (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_payment_id  INT UNSIGNED NOT NULL,
  purchase_id          INT UNSIGNED NOT NULL,
  amount               DECIMAL(12,2) NOT NULL,
  KEY idx_spa_payment (supplier_payment_id),
  KEY idx_spa_purchase (purchase_id),
  CONSTRAINT fk_spa_payment  FOREIGN KEY (supplier_payment_id) REFERENCES supplier_payments(id),
  CONSTRAINT fk_spa_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
