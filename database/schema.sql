-- =====================================================================
-- MWO Optical Shop Management System - database schema
-- Target: MySQL 8.0+ (also tested on MariaDB 10.4+), InnoDB, utf8mb4
--
-- Import:  mysql -u root -p < database/schema.sql
--          mysql -u root -p opticalshop < database/seed.sql
--
-- WARNING: this script DROPS and recreates every table. Only run it on a
-- fresh install, never on a database that already holds shop data.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS opticalshop
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE opticalshop;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS supplier_payment_allocations, supplier_payments, purchase_items, purchases, suppliers,
  audit_logs, settings, job_order_status_logs, job_order_items, job_orders,
  payments, payment_methods, sale_items, sales, stock_movements, branch_stock, products,
  categories, exams, customers, branch_sequences, users, branches;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Branches
-- ---------------------------------------------------------------------
CREATE TABLE branches (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(10)  NOT NULL COMMENT 'Short code used as invoice prefix, e.g. MWO1',
  name            VARCHAR(150) NOT NULL,
  address         VARCHAR(255) NULL,
  phone           VARCHAR(30)  NULL,
  phone2          VARCHAR(30)  NULL,
  logo_path       VARCHAR(100) NULL COMMENT 'File name in storage/uploads/logos (falls back to shop logo)',
  receipt_footer  VARCHAR(500) NULL COMMENT 'Falls back to the global receipt footer when empty',
  active          TINYINT(1)   NOT NULL DEFAULT 1,
  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_branches_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Users (each belongs to one branch)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id             INT UNSIGNED NOT NULL,
  full_name             VARCHAR(150) NOT NULL,
  username              VARCHAR(50)  NOT NULL,
  phone                 VARCHAR(30)  NULL,
  password_hash         VARCHAR(255) NOT NULL,
  role                  ENUM('admin','doctor','cashier') NOT NULL,
  active                TINYINT(1)   NOT NULL DEFAULT 1,
  must_change_password  TINYINT(1)   NOT NULL DEFAULT 0,
  failed_attempts       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until          DATETIME     NULL,
  last_login_at         DATETIME     NULL,
  created_by            INT UNSIGNED NULL,
  created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_branch (branch_id),
  CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE branches ADD CONSTRAINT fk_branches_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE users    ADD CONSTRAINT fk_users_created_by    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
-- Per-branch number sequences (invoice no, job order no ...)
-- Locked with SELECT ... FOR UPDATE inside the sale transaction.
-- ---------------------------------------------------------------------
CREATE TABLE branch_sequences (
  branch_id   INT UNSIGNED NOT NULL,
  seq_name    VARCHAR(20)  NOT NULL COMMENT 'invoice | job',
  seq_year    SMALLINT UNSIGNED NOT NULL,
  last_value  INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (branch_id, seq_name, seq_year),
  CONSTRAINT fk_seq_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Customers / patients (soft delete)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_code  VARCHAR(20)  NULL COMMENT 'C-000123, set right after insert',
  branch_id      INT UNSIGNED NOT NULL COMMENT 'Branch registered at',
  full_name      VARCHAR(150) NOT NULL,
  phone          VARCHAR(30)  NOT NULL,
  phone2         VARCHAR(30)  NULL,
  gender         ENUM('male','female') NULL,
  date_of_birth  DATE         NULL,
  age            TINYINT UNSIGNED NULL COMMENT 'Age at registration when DOB unknown',
  address        VARCHAR(255) NULL,
  notes          TEXT         NULL,
  created_by     INT UNSIGNED NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at     DATETIME     NULL,
  UNIQUE KEY uq_customers_code (customer_code),
  KEY idx_customers_phone (phone),
  KEY idx_customers_phone2 (phone2),
  KEY idx_customers_name (full_name),
  KEY idx_customers_branch (branch_id),
  KEY idx_customers_created (created_at),
  CONSTRAINT fk_customers_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_customers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Eye exams / prescriptions (one per visit)
-- OD = right eye, OS = left eye. DV = distance, NV = near.
-- NULL = not measured; 0.00 is displayed as "PL" (plano).
-- ---------------------------------------------------------------------
CREATE TABLE exams (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id       INT UNSIGNED NOT NULL,
  customer_id     INT UNSIGNED NOT NULL,
  doctor_id       INT UNSIGNED NULL,
  exam_date       DATE         NOT NULL,

  od_dv_sph  DECIMAL(5,2) NULL, od_dv_cyl DECIMAL(5,2) NULL, od_dv_axis SMALLINT UNSIGNED NULL, od_dv_va VARCHAR(10) NULL,
  od_nv_sph  DECIMAL(5,2) NULL, od_nv_cyl DECIMAL(5,2) NULL, od_nv_axis SMALLINT UNSIGNED NULL, od_nv_va VARCHAR(10) NULL,
  od_add     DECIMAL(4,2) NULL,
  os_dv_sph  DECIMAL(5,2) NULL, os_dv_cyl DECIMAL(5,2) NULL, os_dv_axis SMALLINT UNSIGNED NULL, os_dv_va VARCHAR(10) NULL,
  os_nv_sph  DECIMAL(5,2) NULL, os_nv_cyl DECIMAL(5,2) NULL, os_nv_axis SMALLINT UNSIGNED NULL, os_nv_va VARCHAR(10) NULL,
  os_add     DECIMAL(4,2) NULL,

  ipd             DECIMAL(4,1) NULL COMMENT 'Binocular PD in mm',
  pd_right        DECIMAL(4,1) NULL COMMENT 'Mono PD right',
  pd_left         DECIMAL(4,1) NULL COMMENT 'Mono PD left',
  recommendation  VARCHAR(50)  NULL COMMENT 'single_vision | bifocal | progressive | reading | other',
  remarks         TEXT         NULL,

  fee_status      ENUM('charged','waived') NOT NULL DEFAULT 'charged',
  fee_amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  fee_sale_id     INT UNSIGNED NULL COMMENT 'Sale that charged the exam fee',

  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_exams_customer (customer_id),
  KEY idx_exams_branch_date (branch_id, exam_date),
  KEY idx_exams_doctor (doctor_id),
  KEY idx_exams_created (created_at),
  CONSTRAINT fk_exams_branch   FOREIGN KEY (branch_id)   REFERENCES branches(id),
  CONSTRAINT fk_exams_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_exams_doctor   FOREIGN KEY (doctor_id)   REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_exams_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Inventory
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  sku_prefix   VARCHAR(6)   NOT NULL COMMENT 'Used for auto SKU, e.g. FRM-000123',
  track_stock  TINYINT(1)   NOT NULL DEFAULT 1 COMMENT 'Default for new products (off for services)',
  is_lens      TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Shows lens attribute fields',
  active       TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order   SMALLINT     NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku            VARCHAR(30)  NOT NULL,
  barcode        VARCHAR(50)  NULL COMMENT 'Reserved for future barcode scanning',
  name           VARCHAR(150) NOT NULL,
  category_id    INT UNSIGNED NOT NULL,
  brand          VARCHAR(100) NULL,
  model          VARCHAR(100) NULL,
  color          VARCHAR(50)  NULL,
  size           VARCHAR(50)  NULL,
  description    TEXT         NULL,
  cost_price     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sale_price     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  reorder_level  INT          NOT NULL DEFAULT 0,
  track_stock    TINYINT(1)   NOT NULL DEFAULT 1,
  attributes     JSON         NULL COMMENT 'Lens: type, material/index, coatings, power range',
  active         TINYINT(1)   NOT NULL DEFAULT 1,
  created_by     INT UNSIGNED NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at     DATETIME     NULL,
  UNIQUE KEY uq_products_sku (sku),
  UNIQUE KEY uq_products_barcode (barcode),
  KEY idx_products_name (name),
  KEY idx_products_category (category_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_products_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Current quantity per branch. Only ever changed together with a stock_movements row.
CREATE TABLE branch_stock (
  branch_id   INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  quantity    INT          NOT NULL DEFAULT 0,
  updated_at  TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id, product_id),
  KEY idx_branch_stock_product (product_id),
  CONSTRAINT fk_bs_branch  FOREIGN KEY (branch_id)  REFERENCES branches(id),
  CONSTRAINT fk_bs_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Full stock ledger. quantity is signed (+ in, - out).
CREATE TABLE stock_movements (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id       INT UNSIGNED NOT NULL,
  product_id      INT UNSIGNED NOT NULL,
  type            ENUM('stock_in','sale','return','adjustment','transfer_in','transfer_out','opening') NOT NULL,
  quantity        INT          NOT NULL,
  balance_after   INT          NOT NULL,
  unit_cost       DECIMAL(12,2) NULL,
  reference_type  VARCHAR(30)  NULL COMMENT 'sale | import | ...',
  reference_id    INT UNSIGNED NULL,
  reason          VARCHAR(255) NULL,
  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_sm_branch_product (branch_id, product_id),
  KEY idx_sm_product (product_id),
  KEY idx_sm_created (created_at),
  KEY idx_sm_reference (reference_type, reference_id),
  CONSTRAINT fk_sm_branch  FOREIGN KEY (branch_id)  REFERENCES branches(id),
  CONSTRAINT fk_sm_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_sm_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Sales & payments
-- ---------------------------------------------------------------------
CREATE TABLE payment_methods (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50)  NOT NULL,
  active      TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order  SMALLINT     NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_methods_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id        INT UNSIGNED NOT NULL,
  invoice_no       VARCHAR(30)  NOT NULL COMMENT 'e.g. MWO1-2026-000123',
  customer_id      INT UNSIGNED NULL COMMENT 'NULL = walk-in customer',
  exam_id          INT UNSIGNED NULL COMMENT 'Attached prescription',
  subtotal         DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of line totals (after line discounts)',
  discount         DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Invoice-level discount',
  total            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  balance          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status           ENUM('paid','partial','unpaid','void') NOT NULL DEFAULT 'unpaid',
  notes            VARCHAR(500) NULL,
  void_reason      VARCHAR(255) NULL,
  voided_by        INT UNSIGNED NULL,
  voided_at        DATETIME     NULL,
  created_by       INT UNSIGNED NULL,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sales_invoice (invoice_no),
  KEY idx_sales_branch_created (branch_id, created_at),
  KEY idx_sales_customer (customer_id),
  KEY idx_sales_status (status),
  KEY idx_sales_created (created_at),
  CONSTRAINT fk_sales_branch   FOREIGN KEY (branch_id)   REFERENCES branches(id),
  CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_sales_exam     FOREIGN KEY (exam_id)     REFERENCES exams(id) ON DELETE SET NULL,
  CONSTRAINT fk_sales_voided_by  FOREIGN KEY (voided_by)  REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_sales_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE exams ADD CONSTRAINT fk_exams_fee_sale FOREIGN KEY (fee_sale_id) REFERENCES sales(id) ON DELETE SET NULL;

CREATE TABLE sale_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id      INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NULL COMMENT 'NULL for ad-hoc service lines such as exam fee',
  item_name    VARCHAR(150) NOT NULL COMMENT 'Snapshot of product name at time of sale',
  sku          VARCHAR(30)  NULL,
  quantity     INT          NOT NULL DEFAULT 1,
  unit_price   DECIMAL(12,2) NOT NULL,
  unit_cost    DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Snapshot for profit report',
  discount     DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Line discount amount',
  line_total   DECIMAL(12,2) NOT NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_si_sale (sale_id),
  KEY idx_si_product (product_id),
  CONSTRAINT fk_si_sale    FOREIGN KEY (sale_id)    REFERENCES sales(id),
  CONSTRAINT fk_si_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id            INT UNSIGNED NOT NULL,
  branch_id          INT UNSIGNED NOT NULL COMMENT 'Branch where the money was received',
  payment_method_id  INT UNSIGNED NOT NULL,
  amount             DECIMAL(12,2) NOT NULL,
  reference          VARCHAR(100) NULL COMMENT 'EVC / eDahab / bank transaction ref',
  notes              VARCHAR(255) NULL,
  received_by        INT UNSIGNED NULL,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_payments_sale (sale_id),
  KEY idx_payments_branch_created (branch_id, created_at),
  KEY idx_payments_created (created_at),
  CONSTRAINT fk_payments_sale   FOREIGN KEY (sale_id)   REFERENCES sales(id),
  CONSTRAINT fk_payments_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
  CONSTRAINT fk_payments_method FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id),
  CONSTRAINT fk_payments_user   FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Job orders (in-house lens cutting / fitting)
-- ---------------------------------------------------------------------
CREATE TABLE job_orders (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id          INT UNSIGNED NOT NULL,
  job_no             VARCHAR(30)  NOT NULL,
  sale_id            INT UNSIGNED NOT NULL,
  customer_id        INT UNSIGNED NULL,
  exam_id            INT UNSIGNED NULL,
  status             ENUM('pending','in_workshop','ready','delivered','cancelled') NOT NULL DEFAULT 'pending',
  promised_date      DATE         NULL,
  notes              TEXT         NULL,
  delivered_at       DATETIME     NULL,
  delivered_by       INT UNSIGNED NULL,
  override_reason    VARCHAR(255) NULL COMMENT 'Admin reason when delivered with balance',
  created_by         INT UNSIGNED NULL,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_job_orders_no (job_no),
  KEY idx_jo_branch_status (branch_id, status),
  KEY idx_jo_sale (sale_id),
  KEY idx_jo_customer (customer_id),
  KEY idx_jo_promised (promised_date),
  KEY idx_jo_created (created_at),
  CONSTRAINT fk_jo_branch   FOREIGN KEY (branch_id)   REFERENCES branches(id),
  CONSTRAINT fk_jo_sale     FOREIGN KEY (sale_id)     REFERENCES sales(id),
  CONSTRAINT fk_jo_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_jo_exam     FOREIGN KEY (exam_id)     REFERENCES exams(id) ON DELETE SET NULL,
  CONSTRAINT fk_jo_delivered_by FOREIGN KEY (delivered_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_jo_created_by   FOREIGN KEY (created_by)   REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which sale lines (frame, lens(es)) belong to the job
CREATE TABLE job_order_items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_order_id  INT UNSIGNED NOT NULL,
  sale_item_id  INT UNSIGNED NOT NULL,
  item_role     ENUM('frame','lens','other') NOT NULL,
  KEY idx_joi_job (job_order_id),
  CONSTRAINT fk_joi_job  FOREIGN KEY (job_order_id) REFERENCES job_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_joi_item FOREIGN KEY (sale_item_id) REFERENCES sale_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_order_status_logs (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_order_id  INT UNSIGNED NOT NULL,
  from_status   VARCHAR(20)  NULL,
  to_status     VARCHAR(20)  NOT NULL,
  note          VARCHAR(255) NULL,
  created_by    INT UNSIGNED NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_josl_job (job_order_id),
  CONSTRAINT fk_josl_job  FOREIGN KEY (job_order_id) REFERENCES job_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_josl_user FOREIGN KEY (created_by)   REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Settings (global key/value) & audit log
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key    VARCHAR(50)  NOT NULL,
  setting_value  TEXT         NULL,
  updated_by     INT UNSIGNED NULL,
  updated_at     TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_settings_key (setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_id    INT UNSIGNED NULL,
  user_id      INT UNSIGNED NULL,
  action       VARCHAR(50)  NOT NULL COMMENT 'login, sale.void, stock.adjust, product.price, user.update ...',
  entity_type  VARCHAR(30)  NULL,
  entity_id    INT UNSIGNED NULL,
  details      JSON         NULL,
  ip_address   VARCHAR(45)  NULL,
  user_agent   VARCHAR(255) NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_branch_created (branch_id, created_at),
  KEY idx_audit_user (user_id),
  KEY idx_audit_action (action),
  KEY idx_audit_entity (entity_type, entity_id),
  KEY idx_audit_created (created_at)
  -- No FKs on purpose: audit rows must survive anything.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Suppliers, purchase invoices (payables), supplier payments
-- ---------------------------------------------------------------------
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
