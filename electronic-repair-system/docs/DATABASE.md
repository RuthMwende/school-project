# Database design

Electronic Device Repair and Service Management System — MySQL 8 / MariaDB 10.4+ (XAMPP).

Files: `database/schema.sql` (structure) and `database/seed.sql` (fixed reference data: roles,
statuses, categories, settings). Both are run by the setup wizard. No user accounts or business
data are seeded; the optional demo data is created by `app/Services/DemoDataSeeder.php`.

## 1. Overview

31 tables + 2 views, InnoDB (transactions + foreign keys), `utf8mb4` / `utf8mb4_unicode_ci`.
Money is `DECIMAL(12,2)` — never `FLOAT` — so amounts are exact.

| Area | Tables |
|---|---|
| Users and staff | roles, users, technicians, specializations, technician_specializations |
| Customers and devices | customers, device_categories, devices |
| Repairs | repair_statuses, repair_jobs, technician_assignments, repair_diagnostics, repair_status_history, repair_notes |
| Quotations | quotations, quotation_items |
| Inventory and purchasing | suppliers, spare_part_categories, spare_parts, repair_parts, inventory_transactions, purchases, purchase_items |
| Billing and collection | invoices, invoice_items, payments, device_collections |
| System | notifications, audit_logs, system_settings, sequences |
| Views | v_quotation_totals, v_invoice_totals |

## 2. Entity-relationship diagram

Crow's-foot notation (`||` exactly one, `|o` zero or one, `o{` zero or many). The many
"created by / recorded by → users" links are left out of the picture to keep it readable;
they are listed in the data dictionary. The diagram renders on GitHub/GitLab and in VS Code
(Markdown Preview Mermaid Support); for the report it can be redrawn in draw.io.

```mermaid
erDiagram
    repair_jobs ||--o| device_collections : "repair_job_id"
    device_categories ||--o{ devices : "category_id"
    customers ||--o{ devices : "customer_id"
    spare_parts ||--o{ inventory_transactions : "spare_part_id"
    purchase_items |o--o| inventory_transactions : "purchase_item_id"
    repair_parts |o--o{ inventory_transactions : "repair_part_id"
    invoices ||--o{ invoice_items : "invoice_id"
    repair_parts |o--o| invoice_items : "repair_part_id"
    repair_jobs ||--o| invoices : "repair_job_id"
    invoices ||--o{ payments : "invoice_id"
    spare_parts ||--o{ purchase_items : "spare_part_id"
    purchases ||--o{ purchase_items : "purchase_id"
    suppliers ||--o{ purchases : "supplier_id"
    spare_parts |o--o{ quotation_items : "spare_part_id"
    quotations ||--o{ quotation_items : "quotation_id"
    repair_jobs ||--o{ quotations : "repair_job_id"
    repair_jobs ||--o{ repair_diagnostics : "repair_job_id"
    technicians |o--o{ repair_diagnostics : "technician_id"
    devices ||--o{ repair_jobs : "device_id"
    repair_statuses ||--o{ repair_jobs : "status"
    technicians |o--o{ repair_jobs : "technician_id"
    repair_jobs ||--o{ repair_notes : "repair_job_id"
    spare_parts ||--o{ repair_parts : "spare_part_id"
    repair_jobs ||--o{ repair_parts : "repair_job_id"
    repair_statuses |o--o{ repair_status_history : "from_status"
    repair_jobs ||--o{ repair_status_history : "repair_job_id"
    repair_statuses ||--o{ repair_status_history : "to_status"
    spare_part_categories ||--o{ spare_parts : "category_id"
    suppliers |o--o{ spare_parts : "default_supplier_id"
    repair_jobs ||--o{ technician_assignments : "repair_job_id"
    technicians ||--o{ technician_assignments : "technician_id"
    specializations ||--o{ technician_specializations : "specialization_id"
    technicians ||--o{ technician_specializations : "technician_id"
    users ||--o| technicians : "user_id"
    roles ||--o{ users : "role_id"
```
## 3. Main relationships in words

- A **customer** owns many **devices**; a device belongs to one customer and one **device category**.
- A **device** can have many **repair jobs** over time, but only one *open* job at a time (enforced in `RepairService::create`).
- A **repair job** has many **status-history** rows, **diagnoses**, **notes**, **technician assignments**, **quotations** and **repair parts**; at most one **invoice** (UNIQUE) and at most one **collection** (UNIQUE).
- A **technician** (profile of a **user**) has many **specializations** (many-to-many through `technician_specializations`) and many assigned jobs.
- A **spare part** belongs to a category and optionally a default **supplier**; every stock change is one **inventory transaction**.
- A **repair part** (part used on a job) is linked to at most one invoice line (UNIQUE) and at most one `repair_out` and one `repair_return` ledger row (UNIQUE pair).
- A **purchase** from a **supplier** has many **purchase items**; each item creates at most one `purchase_in` ledger row (UNIQUE).
- An **invoice** has many **invoice items** and many **payments**.

## 4. Normalisation (3NF) and the two deliberate exceptions

All tables are in Third Normal Form: every non-key column depends on the key, the whole key
and nothing but the key.

- **No derived totals are stored.** Quotation and invoice totals, amount paid, balance and
  payment status are calculated by the views `v_quotation_totals` and `v_invoice_totals`
  from the item and payment rows. A stored total could disagree with its lines; a calculated
  one cannot.
- **The customer is not stored on `repair_jobs`.** It is reached through the device
  (`repair_jobs.device_id → devices.customer_id`). Storing it twice would be a transitive
  dependency and could become inconsistent.
- **Prices are copied at the time of use** (`repair_parts.unit_price`, `quotation_items.unit_price`,
  `invoice_items.unit_price`). This is not duplication: it records the historical price, so
  changing a part's selling price later does not change old invoices.

Controlled exceptions (denormalised on purpose, for speed and simplicity, with safeguards):

| Column | Why it is stored | Safeguard |
|---|---|---|
| `spare_parts.quantity_in_stock` | Current stock is needed on almost every screen; summing the ledger each time would be slow. | Changed only in `InventoryService::move()`, in the same transaction that writes the ledger row with `balance_after`. CHECK `>= 0`. The ledger can rebuild it. |
| `repair_jobs.technician_id` | "Who is working on this now?" is asked constantly. | `technician_assignments` keeps the full history; both are written together in `RepairService::assign()`. |

## 5. Integrity rules enforced by the database itself

These hold even if a bug or a manual SQL edit bypasses the PHP code.

| Rule | Mechanism |
|---|---|
| Stock never negative | `CHECK (quantity_in_stock >= 0)` on `spare_parts`; `CHECK (balance_after >= 0)` on the ledger |
| A part request is deducted from stock at most once | `UNIQUE (repair_part_id, txn_type)` on `inventory_transactions` |
| A purchase line is added to stock at most once | `UNIQUE (purchase_item_id)` on `inventory_transactions` |
| A used part is billed at most once | `UNIQUE (repair_part_id)` on `invoice_items` |
| One invoice per job; one collection per job | `UNIQUE (repair_job_id)` on `invoices` and on `device_collections` |
| No duplicate document numbers | `UNIQUE` on reference / quotation_number / invoice_number / receipt_number / purchase_number / customer_code |
| No duplicate customers / devices | `UNIQUE` phone (customers); `UNIQUE` IMEI and serial number (devices); `UNIQUE` username / email (users) |
| Amounts and quantities valid | `CHECK` constraints on quantities (> 0), prices (>= 0), payment amount (> 0), discount (>= 0) |
| No orphan records | Foreign keys on every relationship. Deleting a parent is refused, except that line items (quotation/invoice/purchase items), technician specializations and a user's notifications are removed with their parent (`ON DELETE CASCADE`). Business records are archived, deactivated or reversed — the application never deletes them. |

Note: MySQL enforces `CHECK` constraints from 8.0.16 and MariaDB from 10.2. On older servers
they are ignored, but the same rules are also checked in the PHP services.

## 5a. Document numbers

`sequences` holds one counter per prefix and year (`REP`, `QUO`, `INV`, `RCT`, `PUR`) plus a
non-yearly `CUS` counter. `NumberGenerator::next()` reads the row with `SELECT ... FOR UPDATE`
inside the caller's transaction, so two users saving at the same moment cannot receive the
same number, and numbering restarts at 0001 each year.

## 6. Data dictionary

_Generated from the live database (`information_schema`) after installation, so it matches `database/schema.sql` exactly._

Key: **PK** primary key, **FK** foreign key, **UQ** unique, **MUL** indexed.

### Users and staff

#### 6.1 `roles`

The three user roles (Administrator, Receptionist, Technician).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | tinyint unsigned | no | PK |  | auto number |
| `slug` | varchar(30) | no | UQ |  |  |
| `name` | varchar(50) | no |  |  |  |
| `description` | varchar(255) | yes |  |  |  |

Unique constraints: `uq_roles_slug`

#### 6.2 `users`

Staff login accounts. Passwords stored only as bcrypt hashes.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `role_id` | tinyint unsigned | no | MUL |  | FK → `roles.id` |
| `full_name` | varchar(100) | no |  |  |  |
| `username` | varchar(50) | no | UQ |  |  |
| `email` | varchar(120) | yes | UQ |  |  |
| `phone` | varchar(20) | yes |  |  |  |
| `password_hash` | varchar(255) | no |  |  |  |
| `is_active` | tinyint(1) | no |  | 1 |  |
| `last_login_at` | datetime | yes |  |  |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_users_email`, `uq_users_username`

#### 6.3 `technicians`

Technician profile (one per technician user): employment status, hire date.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `user_id` | int unsigned | no | UQ |  | FK → `users.id` |
| `employment_status` | enum('full_time','part_time','contract','intern','terminated') | no |  | full_time |  |
| `hire_date` | date | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |
| `is_active` | tinyint(1) | no |  | 1 |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_technicians_user`

#### 6.4 `specializations`

List of technician skills (phone repair, laptop repair, micro-soldering...).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | smallint unsigned | no | PK |  | auto number |
| `name` | varchar(60) | no | UQ |  |  |

Unique constraints: `uq_specializations_name`

#### 6.5 `technician_specializations`

Link table: which technician has which specializations (many-to-many).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `technician_id` | int unsigned | no | PK |  | FK → `technicians.id` |
| `specialization_id` | smallint unsigned | no | PK |  | FK → `specializations.id` |

### Customers and devices

#### 6.6 `customers`

Customers. Phone number unique to prevent duplicates. Archived, never deleted.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `customer_code` | varchar(20) | no | UQ |  |  |
| `full_name` | varchar(100) | no | MUL |  |  |
| `phone` | varchar(20) | no | UQ |  |  |
| `alt_phone` | varchar(20) | yes |  |  |  |
| `email` | varchar(120) | yes |  |  |  |
| `address` | varchar(255) | yes |  |  |  |
| `notes` | text | yes |  |  |  |
| `is_archived` | tinyint(1) | no |  | 0 |  |
| `created_by` | int unsigned | yes | MUL |  | FK → `users.id` |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_customers_phone`, `uq_customers_code`

#### 6.7 `device_categories`

Mobile Phone, Tablet, Laptop, Desktop. uses_imei decides whether IMEI applies.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | tinyint unsigned | no | PK |  | auto number |
| `name` | varchar(50) | no | UQ |  |  |
| `uses_imei` | tinyint(1) | no |  | 0 |  |

Unique constraints: `uq_device_categories_name`

#### 6.8 `devices`

Devices owned by customers. IMEI and serial number are unique.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `customer_id` | int unsigned | no | MUL |  | FK → `customers.id` |
| `category_id` | tinyint unsigned | no | MUL |  | FK → `device_categories.id` |
| `brand` | varchar(50) | no |  |  |  |
| `model` | varchar(80) | no |  |  |  |
| `serial_number` | varchar(80) | yes | UQ |  |  |
| `imei` | varchar(20) | yes | UQ |  |  |
| `operating_system` | varchar(50) | yes |  |  |  |
| `colour` | varchar(30) | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |
| `is_archived` | tinyint(1) | no |  | 0 |  |
| `created_by` | int unsigned | yes | MUL |  | FK → `users.id` |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_devices_serial`, `uq_devices_imei` (NULL allowed for devices without one)

### Repairs

#### 6.9 `repair_statuses`

The 9 repair stages with display order and colour; is_open marks unfinished stages.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `code` | varchar(30) | no | PK |  |  |
| `label` | varchar(50) | no |  |  |  |
| `sort_order` | tinyint unsigned | no |  |  |  |
| `colour` | varchar(20) | no |  |  |  |
| `is_open` | tinyint(1) | no |  | 1 |  |

#### 6.10 `repair_jobs`

One visit of one device for repair (REP-YYYY-0001). Customer reached via the device.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `reference` | varchar(20) | no | UQ |  |  |
| `device_id` | int unsigned | no | MUL |  | FK → `devices.id` |
| `technician_id` | int unsigned | yes | MUL |  | FK → `technicians.id` |
| `status` | varchar(30) | no | MUL | received | FK → `repair_statuses.code` |
| `priority` | enum('low','normal','high','urgent') | no |  | normal |  |
| `reported_fault` | text | no |  |  |  |
| `device_condition` | text | yes |  |  |  |
| `accessories` | varchar(255) | yes |  |  |  |
| `initial_diagnosis` | text | yes |  |  |  |
| `estimated_cost` | decimal(12,2) | yes |  |  |  |
| `estimated_completion` | date | yes |  |  |  |
| `received_at` | datetime | no | MUL | CURRENT_TIMESTAMP |  |
| `completed_at` | datetime | yes |  |  |  |
| `created_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_repair_jobs_reference`  
Check constraints: `chk_repair_jobs_estimate`: `((`estimated_cost` is null) or (`estimated_cost` >= 0))`

#### 6.11 `technician_assignments`

History of technician assignments; ended_at set on reassignment.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `repair_job_id` | int unsigned | no | MUL |  | FK → `repair_jobs.id` |
| `technician_id` | int unsigned | no | MUL |  | FK → `technicians.id` |
| `assigned_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `assigned_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `ended_at` | datetime | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |

#### 6.12 `repair_diagnostics`

Technician diagnosis: fault, findings, recommended work, cost estimate.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `repair_job_id` | int unsigned | no | MUL |  | FK → `repair_jobs.id` |
| `technician_id` | int unsigned | yes | MUL |  | FK → `technicians.id` |
| `recorded_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `identified_fault` | varchar(255) | no |  |  |  |
| `findings` | text | no |  |  |  |
| `recommended_repairs` | text | yes |  |  |  |
| `required_parts` | text | yes |  |  |  |
| `labour_cost` | decimal(12,2) | no |  | 0.00 |  |
| `estimated_parts_cost` | decimal(12,2) | no |  | 0.00 |  |
| `diagnosed_at` | datetime | no |  | CURRENT_TIMESTAMP |  |

Check constraints: `chk_rd_costs`: `((`labour_cost` >= 0) and (`estimated_parts_cost` >= 0))`

#### 6.13 `repair_status_history`

Every status change of every job: from, to, who, when, remarks (the timeline).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `repair_job_id` | int unsigned | no | MUL |  | FK → `repair_jobs.id` |
| `from_status` | varchar(30) | yes | MUL |  | FK → `repair_statuses.code` |
| `to_status` | varchar(30) | no | MUL |  | FK → `repair_statuses.code` |
| `changed_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `remarks` | varchar(255) | yes |  |  |  |
| `changed_at` | datetime | no |  | CURRENT_TIMESTAMP |  |

#### 6.14 `repair_notes`

Free-text progress notes on a job.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `repair_job_id` | int unsigned | no | MUL |  | FK → `repair_jobs.id` |
| `user_id` | int unsigned | no | MUL |  | FK → `users.id` |
| `note` | text | no |  |  |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |

### Quotations

#### 6.15 `quotations`

Price offered to the customer after diagnosis (QUO-YYYY-0001) and the customer's answer.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `quotation_number` | varchar(20) | no | UQ |  |  |
| `repair_job_id` | int unsigned | no | MUL |  | FK → `repair_jobs.id` |
| `description` | text | no |  |  |  |
| `valid_until` | date | no |  |  |  |
| `status` | enum('pending','approved','rejected') | no | MUL | pending |  |
| `issued_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `issued_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `response_method` | enum('in_person','phone_call','sms','whatsapp','email') | yes |  |  |  |
| `responded_at` | datetime | yes |  |  |  |
| `responded_by` | int unsigned | yes | MUL |  | FK → `users.id` |
| `response_notes` | varchar(255) | yes |  |  |  |

Unique constraints: `uq_quotations_number`

#### 6.16 `quotation_items`

Lines of a quotation (labour, part, other).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `quotation_id` | int unsigned | no | MUL |  | FK → `quotations.id` |
| `item_type` | enum('labour','part','other') | no |  |  |  |
| `spare_part_id` | int unsigned | yes | MUL |  | FK → `spare_parts.id` |
| `description` | varchar(255) | no |  |  |  |
| `quantity` | int | no |  | 1 |  |
| `unit_price` | decimal(12,2) | no |  |  |  |

Check constraints: `chk_qi_values`: `((`quantity` > 0) and (`unit_price` >= 0))`

### Inventory and purchasing

#### 6.17 `suppliers`

Spare-part suppliers.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `name` | varchar(100) | no | UQ |  |  |
| `contact_person` | varchar(100) | yes |  |  |  |
| `phone` | varchar(20) | yes |  |  |  |
| `email` | varchar(120) | yes |  |  |  |
| `address` | varchar(255) | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |
| `is_active` | tinyint(1) | no |  | 1 |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_suppliers_name`

#### 6.18 `spare_part_categories`

Groups of spare parts (screens, batteries...).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | smallint unsigned | no | PK |  | auto number |
| `name` | varchar(60) | no | UQ |  |  |

Unique constraints: `uq_spc_name`

#### 6.19 `spare_parts`

Spare-part catalogue and current stock (CHECK: never below zero).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `sku` | varchar(40) | no | UQ |  |  |
| `name` | varchar(120) | no | MUL |  |  |
| `category_id` | smallint unsigned | no | MUL |  | FK → `spare_part_categories.id` |
| `brand` | varchar(50) | yes |  |  |  |
| `compatible_models` | varchar(255) | yes |  |  |  |
| `description` | varchar(255) | yes |  |  |  |
| `purchase_price` | decimal(12,2) | no |  | 0.00 |  |
| `selling_price` | decimal(12,2) | no |  | 0.00 |  |
| `quantity_in_stock` | int | no |  | 0 |  |
| `reorder_level` | int | no |  | 2 |  |
| `default_supplier_id` | int unsigned | yes | MUL |  | FK → `suppliers.id` |
| `is_active` | tinyint(1) | no |  | 1 |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_spare_parts_sku`  
Check constraints: `chk_sp_prices`: `((`purchase_price` >= 0) and (`selling_price` >= 0))`; `chk_sp_reorder`: `(`reorder_level` >= 0)`; `chk_sp_stock`: `(`quantity_in_stock` >= 0)`

#### 6.20 `repair_parts`

Parts requested for/used on a job: requested, issued, rejected or returned. Price frozen at issue.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `repair_job_id` | int unsigned | no | MUL |  | FK → `repair_jobs.id` |
| `spare_part_id` | int unsigned | no | MUL |  | FK → `spare_parts.id` |
| `quantity` | int | no |  |  |  |
| `unit_price` | decimal(12,2) | no |  |  |  |
| `status` | enum('requested','issued','rejected','returned') | no |  | requested |  |
| `requested_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `requested_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `actioned_by` | int unsigned | yes | MUL |  | FK → `users.id` |
| `actioned_at` | datetime | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |

Check constraints: `chk_rp_values`: `((`quantity` > 0) and (`unit_price` >= 0))`

#### 6.21 `inventory_transactions`

Stock ledger: every stock movement with signed quantity and running balance.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `spare_part_id` | int unsigned | no | MUL |  | FK → `spare_parts.id` |
| `txn_type` | enum('purchase_in','repair_out','repair_return','adjustment_in','adjustment_out','opening_stock') | no | MUL |  |  |
| `quantity` | int | no |  |  |  |
| `balance_after` | int | no |  |  |  |
| `unit_cost` | decimal(12,2) | yes |  |  |  |
| `repair_part_id` | int unsigned | yes | MUL |  | FK → `repair_parts.id` |
| `purchase_item_id` | int unsigned | yes | UQ |  | FK → `purchase_items.id` |
| `user_id` | int unsigned | no | MUL |  | FK → `users.id` |
| `notes` | varchar(255) | yes |  |  |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |

Unique constraints: `uq_it_purchase_item`, `uq_it_repair_part`  
Check constraints: `chk_it_qty`: `((`quantity` <> 0) and (`balance_after` >= 0))`

#### 6.22 `purchases`

Purchases from suppliers (PUR-YYYY-0001): ordered, received or cancelled.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `purchase_number` | varchar(20) | no | UQ |  |  |
| `supplier_id` | int unsigned | no | MUL |  | FK → `suppliers.id` |
| `supplier_invoice` | varchar(50) | yes |  |  |  |
| `purchase_date` | date | no |  |  |  |
| `status` | enum('ordered','received','cancelled') | no |  | ordered |  |
| `notes` | varchar(255) | yes |  |  |  |
| `received_at` | datetime | yes |  |  |  |
| `received_by` | int unsigned | yes | MUL |  | FK → `users.id` |
| `created_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_purchases_number`

#### 6.23 `purchase_items`

Lines of a purchase: part, quantity, unit cost.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `purchase_id` | int unsigned | no | MUL |  | FK → `purchases.id` |
| `spare_part_id` | int unsigned | no | MUL |  | FK → `spare_parts.id` |
| `quantity` | int | no |  |  |  |
| `unit_cost` | decimal(12,2) | no |  |  |  |

Unique constraints: `uq_pi_part`  
Check constraints: `chk_pi_values`: `((`quantity` > 0) and (`unit_cost` >= 0))`

### Billing and collection

#### 6.24 `invoices`

One invoice per repair job (INV-YYYY-0001). Totals are NOT stored: see v_invoice_totals.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `invoice_number` | varchar(20) | no | UQ |  |  |
| `repair_job_id` | int unsigned | no | UQ |  | FK → `repair_jobs.id` |
| `discount_amount` | decimal(12,2) | no |  | 0.00 |  |
| `discount_reason` | varchar(255) | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |
| `is_void` | tinyint(1) | no |  | 0 |  |
| `void_reason` | varchar(255) | yes |  |  |  |
| `created_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `issued_at` | datetime | no |  | CURRENT_TIMESTAMP |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

Unique constraints: `uq_invoices_job`, `uq_invoices_number`  
Check constraints: `chk_inv_discount`: `(`discount_amount` >= 0)`

#### 6.25 `invoice_items`

Invoice lines. A used part can be billed only once (UNIQUE repair_part_id).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `invoice_id` | int unsigned | no | MUL |  | FK → `invoices.id` |
| `item_type` | enum('labour','part','other') | no |  |  |  |
| `repair_part_id` | int unsigned | yes | UQ |  | FK → `repair_parts.id` |
| `description` | varchar(255) | no |  |  |  |
| `quantity` | int | no |  | 1 |  |
| `unit_price` | decimal(12,2) | no |  |  |  |

Unique constraints: `uq_ii_repair_part`  
Check constraints: `chk_ii_values`: `((`quantity` > 0) and (`unit_price` >= 0))`

#### 6.26 `payments`

Payments (RCT-YYYY-0001): cash, M-Pesa (code typed in), bank transfer. Reversed, never deleted.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `receipt_number` | varchar(20) | no | UQ |  |  |
| `invoice_id` | int unsigned | no | MUL |  | FK → `invoices.id` |
| `amount` | decimal(12,2) | no |  |  |  |
| `method` | enum('cash','mpesa','bank_transfer') | no |  |  |  |
| `transaction_ref` | varchar(50) | yes | MUL |  |  |
| `payment_type` | enum('deposit','partial','full') | no |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |
| `received_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `paid_at` | datetime | no | MUL | CURRENT_TIMESTAMP |  |
| `is_reversed` | tinyint(1) | no |  | 0 |  |
| `reversed_by` | int unsigned | yes | MUL |  | FK → `users.id` |
| `reversed_at` | datetime | yes |  |  |  |
| `reversal_reason` | varchar(255) | yes |  |  |  |

Unique constraints: `uq_payments_receipt`  
Check constraints: `chk_pay_amount`: `(`amount` > 0)`

#### 6.27 `device_collections`

Release of the device to the customer; records collector and any override.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `repair_job_id` | int unsigned | no | UQ |  | FK → `repair_jobs.id` |
| `collector_name` | varchar(100) | no |  |  |  |
| `collector_id_number` | varchar(30) | yes |  |  |  |
| `collector_phone` | varchar(20) | yes |  |  |  |
| `is_owner` | tinyint(1) | no |  | 1 |  |
| `balance_at_collection` | decimal(12,2) | no |  | 0.00 |  |
| `is_override` | tinyint(1) | no |  | 0 |  |
| `override_reason` | varchar(255) | yes |  |  |  |
| `notes` | varchar(255) | yes |  |  |  |
| `released_by` | int unsigned | no | MUL |  | FK → `users.id` |
| `collected_at` | datetime | no |  | CURRENT_TIMESTAMP |  |

Unique constraints: `uq_dc_job`

### System

#### 6.28 `notifications`

In-app notifications per user.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | int unsigned | no | PK |  | auto number |
| `user_id` | int unsigned | no | MUL |  | FK → `users.id` |
| `type` | varchar(40) | no |  |  |  |
| `title` | varchar(120) | no |  |  |  |
| `message` | varchar(255) | no |  |  |  |
| `link` | varchar(255) | yes |  |  |  |
| `is_read` | tinyint(1) | no |  | 0 |  |
| `created_at` | datetime | no |  | CURRENT_TIMESTAMP |  |

#### 6.29 `audit_logs`

Audit trail of important actions, failed logins included. Insert-only.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `id` | bigint unsigned | no | PK |  | auto number |
| `user_id` | int unsigned | yes | MUL |  | FK → `users.id` |
| `action` | varchar(50) | no | MUL |  |  |
| `entity_type` | varchar(50) | yes | MUL |  |  |
| `entity_id` | int unsigned | yes |  |  |  |
| `description` | varchar(500) | no |  |  |  |
| `ip_address` | varchar(45) | yes |  |  |  |
| `user_agent` | varchar(255) | yes |  |  |  |
| `created_at` | datetime | no | MUL | CURRENT_TIMESTAMP |  |

#### 6.30 `system_settings`

Business settings editable by the administrator (name, M-Pesa till, rules).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `setting_key` | varchar(60) | no | PK |  |  |
| `setting_value` | varchar(500) | yes |  |  |  |
| `label` | varchar(100) | no |  |  |  |
| `updated_at` | datetime | no |  | CURRENT_TIMESTAMP | updated automatically |

#### 6.31 `sequences`

Counters for document numbers; row locked during use so numbers never repeat.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| `name` | varchar(20) | no | PK |  |  |
| `year` | smallint unsigned | no | PK |  |  |
| `current_value` | int unsigned | no |  | 0 |  |
