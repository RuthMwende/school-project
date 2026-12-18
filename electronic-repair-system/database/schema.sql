-- =====================================================================
--  Electronic Device Repair and Service Management System
--  Database schema (MySQL 8+ / MariaDB 10.4+ as shipped with XAMPP)
--
--  Design notes (see docs/DATABASE.md for the full explanation):
--   * Normalised to 3NF. Totals (quotation total, invoice total, amount
--     paid, balance) are NOT stored; they are calculated by the views at
--     the bottom of this file so they can never go out of sync.
--   * Two controlled exceptions are documented:
--       spare_parts.quantity_in_stock  - running balance; every change is
--                                        also written to inventory_transactions
--       repair_jobs.technician_id      - current technician; full history is
--                                        in technician_assignments
--   * Money uses DECIMAL(12,2). Never FLOAT.
--   * InnoDB everywhere so foreign keys and transactions work.
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS v_invoice_totals;
DROP VIEW IF EXISTS v_quotation_totals;
DROP TABLE IF EXISTS audit_logs, notifications, device_collections, payments,
  invoice_items, invoices, quotation_items, quotations, repair_parts,
  inventory_transactions, purchase_items, purchases, spare_parts,
  spare_part_categories, suppliers, repair_notes, repair_status_history,
  repair_diagnostics, technician_assignments, repair_jobs, repair_statuses,
  devices, device_categories, customers, technician_specializations,
  specializations, technicians, users, roles, system_settings, sequences;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. Security: roles and users
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id           TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug         VARCHAR(30)  NOT NULL,           -- admin | receptionist | technician
  name         VARCHAR(50)  NOT NULL,
  description  VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id        TINYINT UNSIGNED NOT NULL,
  full_name      VARCHAR(100) NOT NULL,
  username       VARCHAR(50)  NOT NULL,
  email          VARCHAR(120) NULL,
  phone          VARCHAR(20)  NULL,
  password_hash  VARCHAR(255) NOT NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  last_login_at  DATETIME     NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Technicians (a profile on top of a user account with role technician)
-- ---------------------------------------------------------------------
CREATE TABLE technicians (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id            INT UNSIGNED NOT NULL,
  employment_status  ENUM('full_time','part_time','contract','intern','terminated') NOT NULL DEFAULT 'full_time',
  hire_date          DATE NULL,
  notes              VARCHAR(255) NULL,
  is_active          TINYINT(1) NOT NULL DEFAULT 1,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_technicians_user (user_id),
  CONSTRAINT fk_technicians_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE specializations (
  id    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name  VARCHAR(60) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_specializations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Many-to-many: a technician can have several specializations.
CREATE TABLE technician_specializations (
  technician_id     INT UNSIGNED NOT NULL,
  specialization_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (technician_id, specialization_id),
  CONSTRAINT fk_ts_technician FOREIGN KEY (technician_id) REFERENCES technicians (id) ON DELETE CASCADE,
  CONSTRAINT fk_ts_specialization FOREIGN KEY (specialization_id) REFERENCES specializations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Customers and devices
-- ---------------------------------------------------------------------
CREATE TABLE customers (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_code  VARCHAR(20)  NOT NULL,            -- e.g. CUS-00001
  full_name      VARCHAR(100) NOT NULL,
  phone          VARCHAR(20)  NOT NULL,
  alt_phone      VARCHAR(20)  NULL,
  email          VARCHAR(120) NULL,
  address        VARCHAR(255) NULL,
  notes          TEXT         NULL,
  is_archived    TINYINT(1)   NOT NULL DEFAULT 0,  -- soft delete
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_code (customer_code),
  UNIQUE KEY uq_customers_phone (phone),           -- prevents duplicate registration
  KEY idx_customers_name (full_name),
  CONSTRAINT fk_customers_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE device_categories (
  id             TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(50) NOT NULL,
  uses_imei      TINYINT(1)  NOT NULL DEFAULT 0,   -- phones/tablets have IMEI
  PRIMARY KEY (id),
  UNIQUE KEY uq_device_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE devices (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id       INT UNSIGNED NOT NULL,
  category_id       TINYINT UNSIGNED NOT NULL,
  brand             VARCHAR(50)  NOT NULL,
  model             VARCHAR(80)  NOT NULL,
  serial_number     VARCHAR(80)  NULL,
  imei              VARCHAR(20)  NULL,
  operating_system  VARCHAR(50)  NULL,
  colour            VARCHAR(30)  NULL,
  notes             VARCHAR(255) NULL,
  is_archived       TINYINT(1)   NOT NULL DEFAULT 0,
  created_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_devices_customer (customer_id),
  UNIQUE KEY uq_devices_serial (serial_number),   -- NULLs allowed (many devices have no serial recorded)
  UNIQUE KEY uq_devices_imei (imei),               -- one IMEI = one physical device
  CONSTRAINT fk_devices_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
  CONSTRAINT fk_devices_category FOREIGN KEY (category_id) REFERENCES device_categories (id),
  CONSTRAINT fk_devices_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Repair jobs
-- ---------------------------------------------------------------------
CREATE TABLE repair_statuses (
  code        VARCHAR(30) NOT NULL,
  label       VARCHAR(50) NOT NULL,
  sort_order  TINYINT UNSIGNED NOT NULL,
  colour      VARCHAR(20) NOT NULL,     -- CSS badge class
  is_open     TINYINT(1)  NOT NULL DEFAULT 1, -- 0 for collected / cancelled
  PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The customer is reached through the device (repair_jobs -> devices -> customers).
-- Storing customer_id here as well would be a transitive dependency (breaks 3NF).
CREATE TABLE repair_jobs (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference             VARCHAR(20)  NOT NULL,      -- REP-2026-0001
  device_id             INT UNSIGNED NOT NULL,
  technician_id         INT UNSIGNED NULL,          -- current technician
  status                VARCHAR(30)  NOT NULL DEFAULT 'received',
  priority              ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  reported_fault        TEXT         NOT NULL,
  device_condition      TEXT         NULL,          -- physical condition at intake
  accessories           VARCHAR(255) NULL,          -- accessories received at intake
  initial_diagnosis     TEXT         NULL,          -- quick check at the counter
  estimated_cost        DECIMAL(12,2) NULL,         -- rough estimate given at intake
  estimated_completion  DATE         NULL,
  received_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at          DATETIME     NULL,
  created_by            INT UNSIGNED NOT NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_repair_jobs_reference (reference),
  KEY idx_repair_jobs_status (status),
  KEY idx_repair_jobs_device (device_id),
  KEY idx_repair_jobs_technician (technician_id),
  KEY idx_repair_jobs_received (received_at),
  CONSTRAINT fk_repair_jobs_device FOREIGN KEY (device_id) REFERENCES devices (id),
  CONSTRAINT fk_repair_jobs_technician FOREIGN KEY (technician_id) REFERENCES technicians (id),
  CONSTRAINT fk_repair_jobs_status FOREIGN KEY (status) REFERENCES repair_statuses (code),
  CONSTRAINT fk_repair_jobs_created_by FOREIGN KEY (created_by) REFERENCES users (id),
  CONSTRAINT chk_repair_jobs_estimate CHECK (estimated_cost IS NULL OR estimated_cost >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE technician_assignments (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  repair_job_id  INT UNSIGNED NOT NULL,
  technician_id  INT UNSIGNED NOT NULL,
  assigned_by    INT UNSIGNED NOT NULL,
  assigned_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at       DATETIME NULL,          -- set when the job is reassigned
  notes          VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_ta_job (repair_job_id),
  KEY idx_ta_technician (technician_id),
  CONSTRAINT fk_ta_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_ta_technician FOREIGN KEY (technician_id) REFERENCES technicians (id),
  CONSTRAINT fk_ta_assigned_by FOREIGN KEY (assigned_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repair_diagnostics (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  repair_job_id         INT UNSIGNED NOT NULL,
  technician_id         INT UNSIGNED NULL,
  recorded_by           INT UNSIGNED NOT NULL,
  identified_fault      VARCHAR(255) NOT NULL,
  findings              TEXT NOT NULL,
  recommended_repairs   TEXT NULL,
  required_parts        TEXT NULL,
  labour_cost           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  estimated_parts_cost  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  diagnosed_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rd_job (repair_job_id),
  CONSTRAINT fk_rd_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_rd_technician FOREIGN KEY (technician_id) REFERENCES technicians (id),
  CONSTRAINT fk_rd_recorded_by FOREIGN KEY (recorded_by) REFERENCES users (id),
  CONSTRAINT chk_rd_costs CHECK (labour_cost >= 0 AND estimated_parts_cost >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repair_status_history (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  repair_job_id  INT UNSIGNED NOT NULL,
  from_status    VARCHAR(30) NULL,       -- NULL for the first entry
  to_status      VARCHAR(30) NOT NULL,
  changed_by     INT UNSIGNED NOT NULL,
  remarks        VARCHAR(255) NULL,
  changed_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rsh_job (repair_job_id, changed_at),
  CONSTRAINT fk_rsh_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_rsh_from FOREIGN KEY (from_status) REFERENCES repair_statuses (code),
  CONSTRAINT fk_rsh_to FOREIGN KEY (to_status) REFERENCES repair_statuses (code),
  CONSTRAINT fk_rsh_user FOREIGN KEY (changed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repair_notes (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  repair_job_id  INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  note           TEXT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rn_job (repair_job_id),
  CONSTRAINT fk_rn_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_rn_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Suppliers, spare parts, purchases and stock movements
-- ---------------------------------------------------------------------
CREATE TABLE suppliers (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(100) NOT NULL,
  contact_person  VARCHAR(100) NULL,
  phone           VARCHAR(20)  NULL,
  email           VARCHAR(120) NULL,
  address         VARCHAR(255) NULL,
  notes           VARCHAR(255) NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_suppliers_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE spare_part_categories (
  id    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name  VARCHAR(60) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_spc_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE spare_parts (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sku                  VARCHAR(40)  NOT NULL,
  name                 VARCHAR(120) NOT NULL,
  category_id          SMALLINT UNSIGNED NOT NULL,
  brand                VARCHAR(50)  NULL,
  compatible_models    VARCHAR(255) NULL,
  description          VARCHAR(255) NULL,
  purchase_price       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  selling_price        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  quantity_in_stock    INT NOT NULL DEFAULT 0,
  reorder_level        INT NOT NULL DEFAULT 2,
  default_supplier_id  INT UNSIGNED NULL,
  is_active            TINYINT(1) NOT NULL DEFAULT 1,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_spare_parts_sku (sku),
  KEY idx_spare_parts_name (name),
  CONSTRAINT fk_sp_category FOREIGN KEY (category_id) REFERENCES spare_part_categories (id),
  CONSTRAINT fk_sp_supplier FOREIGN KEY (default_supplier_id) REFERENCES suppliers (id),
  CONSTRAINT chk_sp_stock CHECK (quantity_in_stock >= 0),          -- no negative stock
  CONSTRAINT chk_sp_prices CHECK (purchase_price >= 0 AND selling_price >= 0),
  CONSTRAINT chk_sp_reorder CHECK (reorder_level >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchases (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_number  VARCHAR(20) NOT NULL,         -- PUR-2026-0001
  supplier_id      INT UNSIGNED NOT NULL,
  supplier_invoice VARCHAR(50) NULL,
  purchase_date    DATE NOT NULL,
  status           ENUM('ordered','received','cancelled') NOT NULL DEFAULT 'ordered',
  notes            VARCHAR(255) NULL,
  received_at      DATETIME NULL,
  received_by      INT UNSIGNED NULL,
  created_by       INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchases_number (purchase_number),
  KEY idx_purchases_supplier (supplier_id),
  CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id),
  CONSTRAINT fk_purchases_received_by FOREIGN KEY (received_by) REFERENCES users (id),
  CONSTRAINT fk_purchases_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_items (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_id    INT UNSIGNED NOT NULL,
  spare_part_id  INT UNSIGNED NOT NULL,
  quantity       INT NOT NULL,
  unit_cost      DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pi_part (purchase_id, spare_part_id),
  CONSTRAINT fk_pi_purchase FOREIGN KEY (purchase_id) REFERENCES purchases (id) ON DELETE CASCADE,
  CONSTRAINT fk_pi_part FOREIGN KEY (spare_part_id) REFERENCES spare_parts (id),
  CONSTRAINT chk_pi_values CHECK (quantity > 0 AND unit_cost >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parts requested for / used on a repair job.
CREATE TABLE repair_parts (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  repair_job_id  INT UNSIGNED NOT NULL,
  spare_part_id  INT UNSIGNED NOT NULL,
  quantity       INT NOT NULL,
  unit_price     DECIMAL(12,2) NOT NULL,          -- selling price at the time of use
  status         ENUM('requested','issued','rejected','returned') NOT NULL DEFAULT 'requested',
  requested_by   INT UNSIGNED NOT NULL,
  requested_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actioned_by    INT UNSIGNED NULL,               -- user who issued/rejected/returned
  actioned_at    DATETIME NULL,
  notes          VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_rp_job (repair_job_id),
  KEY idx_rp_part (spare_part_id),
  CONSTRAINT fk_rp_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_rp_part FOREIGN KEY (spare_part_id) REFERENCES spare_parts (id),
  CONSTRAINT fk_rp_requested_by FOREIGN KEY (requested_by) REFERENCES users (id),
  CONSTRAINT fk_rp_actioned_by FOREIGN KEY (actioned_by) REFERENCES users (id),
  CONSTRAINT chk_rp_values CHECK (quantity > 0 AND unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock ledger. Every change to spare_parts.quantity_in_stock writes one row here.
CREATE TABLE inventory_transactions (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  spare_part_id     INT UNSIGNED NOT NULL,
  txn_type          ENUM('purchase_in','repair_out','repair_return','adjustment_in','adjustment_out','opening_stock') NOT NULL,
  quantity          INT NOT NULL,                 -- signed: + into stock, - out of stock
  balance_after     INT NOT NULL,
  unit_cost         DECIMAL(12,2) NULL,
  repair_part_id    INT UNSIGNED NULL,
  purchase_item_id  INT UNSIGNED NULL,
  user_id           INT UNSIGNED NOT NULL,
  notes             VARCHAR(255) NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_it_part (spare_part_id, created_at),
  KEY idx_it_type (txn_type),
  -- An issued repair part can only be deducted ONCE (and returned once):
  UNIQUE KEY uq_it_repair_part (repair_part_id, txn_type),
  UNIQUE KEY uq_it_purchase_item (purchase_item_id),
  CONSTRAINT fk_it_part FOREIGN KEY (spare_part_id) REFERENCES spare_parts (id),
  CONSTRAINT fk_it_repair_part FOREIGN KEY (repair_part_id) REFERENCES repair_parts (id),
  CONSTRAINT fk_it_purchase_item FOREIGN KEY (purchase_item_id) REFERENCES purchase_items (id),
  CONSTRAINT fk_it_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT chk_it_qty CHECK (quantity <> 0 AND balance_after >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Quotations
-- ---------------------------------------------------------------------
CREATE TABLE quotations (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quotation_number  VARCHAR(20) NOT NULL,          -- QUO-2026-0001
  repair_job_id     INT UNSIGNED NOT NULL,
  description       TEXT NOT NULL,                  -- proposed work
  valid_until       DATE NOT NULL,
  status            ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  issued_by         INT UNSIGNED NOT NULL,
  issued_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  response_method   ENUM('in_person','phone_call','sms','whatsapp','email') NULL,
  responded_at      DATETIME NULL,
  responded_by      INT UNSIGNED NULL,              -- staff member who recorded the answer
  response_notes    VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_quotations_number (quotation_number),
  KEY idx_quotations_job (repair_job_id),
  KEY idx_quotations_status (status),
  CONSTRAINT fk_q_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_q_issued_by FOREIGN KEY (issued_by) REFERENCES users (id),
  CONSTRAINT fk_q_responded_by FOREIGN KEY (responded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotation_items (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quotation_id   INT UNSIGNED NOT NULL,
  item_type      ENUM('labour','part','other') NOT NULL,
  spare_part_id  INT UNSIGNED NULL,
  description    VARCHAR(255) NOT NULL,
  quantity       INT NOT NULL DEFAULT 1,
  unit_price     DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_qi_quotation (quotation_id),
  CONSTRAINT fk_qi_quotation FOREIGN KEY (quotation_id) REFERENCES quotations (id) ON DELETE CASCADE,
  CONSTRAINT fk_qi_part FOREIGN KEY (spare_part_id) REFERENCES spare_parts (id),
  CONSTRAINT chk_qi_values CHECK (quantity > 0 AND unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Invoices, payments, collections
-- ---------------------------------------------------------------------
CREATE TABLE invoices (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_number   VARCHAR(20) NOT NULL,           -- INV-2026-0001
  repair_job_id    INT UNSIGNED NOT NULL,
  discount_amount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_reason  VARCHAR(255) NULL,
  notes            VARCHAR(255) NULL,
  is_void          TINYINT(1) NOT NULL DEFAULT 0,
  void_reason      VARCHAR(255) NULL,
  created_by       INT UNSIGNED NOT NULL,
  issued_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invoices_number (invoice_number),
  UNIQUE KEY uq_invoices_job (repair_job_id),       -- one invoice per repair job
  CONSTRAINT fk_inv_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_inv_created_by FOREIGN KEY (created_by) REFERENCES users (id),
  CONSTRAINT chk_inv_discount CHECK (discount_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_items (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_id      INT UNSIGNED NOT NULL,
  item_type       ENUM('labour','part','other') NOT NULL,
  repair_part_id  INT UNSIGNED NULL,                -- set for parts used on the job
  description     VARCHAR(255) NOT NULL,
  quantity        INT NOT NULL DEFAULT 1,
  unit_price      DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ii_invoice (invoice_id),
  UNIQUE KEY uq_ii_repair_part (repair_part_id),     -- a used part is billed once only
  CONSTRAINT fk_ii_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE,
  CONSTRAINT fk_ii_repair_part FOREIGN KEY (repair_part_id) REFERENCES repair_parts (id),
  CONSTRAINT chk_ii_values CHECK (quantity > 0 AND unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments are never deleted. A mistaken payment is REVERSED (is_reversed = 1)
-- by an administrator, with a reason, and stops counting towards the balance.
CREATE TABLE payments (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  receipt_number   VARCHAR(20) NOT NULL,           -- RCT-2026-0001
  invoice_id       INT UNSIGNED NOT NULL,
  amount           DECIMAL(12,2) NOT NULL,
  method           ENUM('cash','mpesa','bank_transfer') NOT NULL,
  transaction_ref  VARCHAR(50) NULL,               -- M-Pesa code / bank reference
  payment_type     ENUM('deposit','partial','full') NOT NULL,
  notes            VARCHAR(255) NULL,
  received_by      INT UNSIGNED NOT NULL,
  paid_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_reversed      TINYINT(1) NOT NULL DEFAULT 0,
  reversed_by      INT UNSIGNED NULL,
  reversed_at      DATETIME NULL,
  reversal_reason  VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_receipt (receipt_number),
  KEY idx_payments_txn (transaction_ref),  -- duplicate M-Pesa codes are rejected in PaymentService
  KEY idx_payments_invoice (invoice_id),
  KEY idx_payments_paid_at (paid_at),
  CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id),
  CONSTRAINT fk_pay_received_by FOREIGN KEY (received_by) REFERENCES users (id),
  CONSTRAINT fk_pay_reversed_by FOREIGN KEY (reversed_by) REFERENCES users (id),
  CONSTRAINT chk_pay_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE device_collections (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  repair_job_id         INT UNSIGNED NOT NULL,
  collector_name        VARCHAR(100) NOT NULL,
  collector_id_number   VARCHAR(30)  NULL,         -- national ID / passport
  collector_phone       VARCHAR(20)  NULL,
  is_owner              TINYINT(1)   NOT NULL DEFAULT 1,
  balance_at_collection DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  is_override           TINYINT(1)   NOT NULL DEFAULT 0,
  override_reason       VARCHAR(255) NULL,
  notes                 VARCHAR(255) NULL,
  released_by           INT UNSIGNED NOT NULL,
  collected_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dc_job (repair_job_id),             -- a job is collected once
  CONSTRAINT fk_dc_job FOREIGN KEY (repair_job_id) REFERENCES repair_jobs (id),
  CONSTRAINT fk_dc_released_by FOREIGN KEY (released_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Notifications, audit logs, settings, number sequences
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  type        VARCHAR(40)  NOT NULL,
  title       VARCHAR(120) NOT NULL,
  message     VARCHAR(255) NOT NULL,
  link        VARCHAR(255) NULL,
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user (user_id, is_read),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NULL,                   -- NULL for failed logins
  action       VARCHAR(50)  NOT NULL,
  entity_type  VARCHAR(50)  NULL,
  entity_id    INT UNSIGNED NULL,
  description  VARCHAR(500) NOT NULL,
  ip_address   VARCHAR(45)  NULL,
  user_agent   VARCHAR(255) NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_user (user_id),
  KEY idx_audit_action (action),
  KEY idx_audit_entity (entity_type, entity_id),
  KEY idx_audit_created (created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE system_settings (
  setting_key    VARCHAR(60)  NOT NULL,
  setting_value  VARCHAR(500) NULL,
  label          VARCHAR(100) NOT NULL,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Used to generate REP-/QUO-/INV-/RCT-/PUR- numbers without duplicates,
-- even when two users save at the same moment (row is locked FOR UPDATE).
CREATE TABLE sequences (
  name        VARCHAR(20) NOT NULL,
  year        SMALLINT UNSIGNED NOT NULL,
  current_value INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (name, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. Views: derived totals (never stored, so never inconsistent)
-- ---------------------------------------------------------------------
CREATE VIEW v_quotation_totals AS
SELECT q.id AS quotation_id,
       COALESCE(SUM(CASE WHEN qi.item_type = 'labour' THEN qi.quantity * qi.unit_price END), 0) AS labour_total,
       COALESCE(SUM(CASE WHEN qi.item_type = 'part'   THEN qi.quantity * qi.unit_price END), 0) AS parts_total,
       COALESCE(SUM(CASE WHEN qi.item_type = 'other'  THEN qi.quantity * qi.unit_price END), 0) AS other_total,
       COALESCE(SUM(qi.quantity * qi.unit_price), 0) AS total
FROM quotations q
LEFT JOIN quotation_items qi ON qi.quotation_id = q.id
GROUP BY q.id;

CREATE VIEW v_invoice_totals AS
SELECT i.id AS invoice_id,
       t.labour_total, t.parts_total, t.other_total, t.subtotal,
       i.discount_amount,
       (t.subtotal - i.discount_amount) AS total,
       COALESCE(p.paid, 0) AS amount_paid,
       (t.subtotal - i.discount_amount - COALESCE(p.paid, 0)) AS balance,
       CASE
         WHEN i.is_void = 1 THEN 'void'
         WHEN COALESCE(p.paid, 0) <= 0 THEN 'unpaid'
         WHEN COALESCE(p.paid, 0) >= (t.subtotal - i.discount_amount) THEN 'paid'
         ELSE 'partially_paid'
       END AS payment_status
FROM invoices i
JOIN (
  SELECT ii0.id AS invoice_id,
         COALESCE(SUM(CASE WHEN it.item_type = 'labour' THEN it.quantity * it.unit_price END), 0) AS labour_total,
         COALESCE(SUM(CASE WHEN it.item_type = 'part'   THEN it.quantity * it.unit_price END), 0) AS parts_total,
         COALESCE(SUM(CASE WHEN it.item_type = 'other'  THEN it.quantity * it.unit_price END), 0) AS other_total,
         COALESCE(SUM(it.quantity * it.unit_price), 0) AS subtotal
  FROM invoices ii0
  LEFT JOIN invoice_items it ON it.invoice_id = ii0.id
  GROUP BY ii0.id
) t ON t.invoice_id = i.id
LEFT JOIN (
  SELECT invoice_id, SUM(amount) AS paid
  FROM payments
  WHERE is_reversed = 0
  GROUP BY invoice_id
) p ON p.invoice_id = i.id;
