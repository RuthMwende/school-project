# DRAFT — Chapters 3 to 6

Design and Development of an Electronic Device Repair and Service Management System

> **How to use this draft.** Chapters 1–2 are in `../stage-1-proposal/project-proposal.md`
> and must be completed with your fieldwork findings. This file describes the system **as it
> was actually built**, so you can adapt it into your report. Everything in
> `[square brackets]` must be filled in by you, from real evidence only (screenshots you
> take, tests you run on XAMPP, feedback from real users). Do not invent results.
> Technical detail to quote or adapt: `electronic-repair-system/docs/ARCHITECTURE.md`,
> `DATABASE.md` and `TESTING.md`.

---

# CHAPTER 3: SYSTEMS DESIGN

## 3.1 Objectives of the Design

The design aims to make the system:

1. **Correct** — stock, money and repair status can never become inconsistent (rules in one
   place, database transactions, database constraints).
2. **Secure** — only authorised staff can see or change each kind of record, checked on the
   server for every request.
3. **Traceable** — every status change, payment, stock movement and sensitive action records
   who did it and when.
4. **Easy to use** — one screen per job showing everything about it; few clicks for the
   common front-office tasks; works on a phone screen.
5. **Maintainable** — layered structure (controllers, services, views) in plain PHP, readable
   by another student or developer.
6. **Inexpensive to run** — free software (XAMPP), runs on one ordinary PC on the shop LAN,
   works without internet.

## 3.2 Nature of the New System

A web-based, multi-user, three-tier application:

| Tier | Technology | Role |
|---|---|---|
| Presentation | HTML5, CSS3, JavaScript, in the browser | forms, lists, dashboard, printable documents |
| Application | PHP 8.2 on Apache | validation, business rules, access control |
| Data | MySQL / MariaDB | storage, integrity constraints, calculated totals (views) |

It is used on the shop's local network: the PC running XAMPP acts as the server, and other
PCs/phones on the network open it in a browser. It is an **online, real-time** system: a
payment or stock deduction is visible to all users immediately.

`[Figure 3.1: Architecture diagram — redraw the diagram in ARCHITECTURE.md section 1]`

## 3.3 File (Database) Design

### 3.3.1 Entities and relationships

31 tables and 2 views. See the ERD in `DATABASE.md` section 2.
`[Figure 3.2: Entity Relationship Diagram — redraw in draw.io from DATABASE.md]`

### 3.3.2 Normalisation

`[Show the steps using a real job card or receipt book page collected during fieldwork as
the unnormalised form (UNF):]`

- **UNF:** one record per job card with repeating groups (several parts, several payments,
  several status updates) and customer details repeated on every card.
- **1NF:** remove repeating groups → separate `repair_parts`, `payments`,
  `repair_status_history`, `quotation_items`, `invoice_items`.
- **2NF:** remove partial dependencies on composite keys → part name/price moved to
  `spare_parts`; technician skills to `technician_specializations`.
- **3NF:** remove transitive dependencies → customer details only in `customers`, reached
  through `devices`; category in `device_categories`; totals and balances **not stored** but
  calculated by views.

Two controlled denormalisations (current stock, current technician) are explained in
`DATABASE.md` section 4.

### 3.3.3 Data dictionary

Use `DATABASE.md` section 6 (generated from the installed database).

### 3.3.4 File organisation and access

InnoDB tables; direct access through primary keys and indexes (B-tree) on foreign keys and
search columns (phone, IMEI, serial number, job reference). Transactions with row locking for
stock, invoices and document numbers.

## 3.4 Input Design

`[Insert screenshots of each form and describe fields, validation and who uses it.]`

| Form | User | Main validation |
|---|---|---|
| Login | all | required fields; 5 failed attempts → 15-minute lock |
| Customer | receptionist | name; phone number format (9–15 digits, optional +), unique; e-mail format |
| Device | receptionist | category; brand; model; IMEI (exactly 15 digits) or serial required; both unique |
| New repair job | receptionist | customer + device; fault description; priority; promised date not in the past |
| Diagnosis | technician | fault; findings; labour and parts estimate ≥ 0 |
| Quotation | receptionist | at least one line; quantities ≥ 1; prices ≥ 0; validity date not in the past |
| Part request | technician | part, quantity 1–100 |
| Payment | receptionist | amount > 0 and ≤ balance; M-Pesa code 10 letters/digits, not used before; bank reference required |
| Collection | receptionist | collector's name; ID number if not the owner |
| Purchase | administrator | supplier; at least one line; date not in the future |

## 3.5 Output Design

`[Insert screenshots / printed samples.]`

- **Printed:** job card (intake slip), quotation, invoice, payment receipt, reports.
- **Screen:** role-based dashboard (counts, charts, overdue jobs, low stock), job details page
  with status timeline, lists with search and filters, notifications.
- **Reports (with date filter, print and CSV export):** daily, weekly and monthly repairs;
  repairs by status; by device category; pending and overdue repairs; technician performance;
  customer repair history; inventory stock; low stock; spare parts usage; revenue;
  outstanding payments; purchases.

## 3.6 Process Design

`[Draw flowcharts for each; the pseudocode below describes what the code does.]`

**Issue a spare part to a job**
```
BEGIN TRANSACTION
  lock part request; IF status ≠ "requested" THEN refuse ("already issued")
  lock spare part;   IF stock < quantity    THEN refuse ("not enough stock")
  stock ← stock − quantity
  write ledger row (repair_out, −quantity, balance_after = stock)
  request status ← "issued"
  IF job has an invoice THEN add part line to invoice
  IF stock ≤ re-order level THEN notify administrators
COMMIT
```

**Record a payment**
```
BEGIN TRANSACTION
  lock invoice; IF void THEN refuse
  check reference format; IF reference used before THEN refuse
  balance ← total − payments not reversed
  IF amount > balance THEN refuse
  type ← "full" if amount = balance, else "deposit" (before completion) or "partial"
  receipt number ← next RCT number (locked counter)
  save payment; write audit log
COMMIT
```

**Change repair status:** check allowed transition → role rules (technician: own job,
workshop statuses only) → workflow rules (diagnosis recorded; approved quotation before
repair, or administrator override with reason; no pending part requests before completion)
→ save with history row → notify.

**Release device:** status must be *Ready for Collection* or *Cancelled* → invoice exists and
balance is zero (setting) → otherwise only an administrator with a written reason → record
collector → status *Collected*.

## 3.7 Controls Design

Validation (client and server), role-based access control on every request, CSRF tokens,
prepared statements, output escaping, password hashing, login throttling, session timeout,
transactions with row locks, database constraints, payment reversal instead of deletion,
audit log, backup and restore. Details: `ARCHITECTURE.md` sections 3–6.

## 3.8 Test Design

Test plan: `TESTING.md`. It separates tests already executed by the developer (with results)
from tests still to be run on XAMPP and with users.

## 3.9 Program Design

`[Figure: structure chart — Main menu → Customers, Devices, Repair jobs, Quotations,
Collections, Invoices, Payments, Technicians, Inventory, Suppliers, Purchases, Reports,
Notifications, Users, Audit log, Settings.]`
Folder structure: README section 7.

---

# CHAPTER 4: SYSTEM IMPLEMENTATION

## 4.1 Hardware and Software Requirements

| | Minimum (server PC) | Recommended |
|---|---|---|
| Processor | dual-core 2 GHz | quad-core |
| RAM | 4 GB | 8 GB |
| Disk | 2 GB free | SSD |
| OS | Windows 10 | Windows 10/11 |
| Software | XAMPP 8.2 (Apache, PHP 8.2, MariaDB), Chrome/Edge/Firefox | + UPS, backup flash disk |
| Clients | any device with a modern browser on the same network | |
| Printer | any printer (A4) | |

`[Confirm against the shop's actual equipment found during fieldwork.]`

## 4.2 User Training

| Group | Content | Duration |
|---|---|---|
| Receptionists | customers, devices, intake, quotations, payments, collection, printing | `[ ]` |
| Technicians | own jobs, diagnosis, status updates, requesting parts | `[ ]` |
| Administrator | users, settings, stock, purchases, reports, overrides, audit, backup | `[ ]` |

## 4.3 Changeover Strategy

Compare direct, parallel, phased and pilot changeover. `[Recommend one, justified by your
findings — e.g. a short parallel run with the paper job book, then direct.]` Data
conversion: `[how existing customers / open jobs / stock counts will be entered]`; current
stock is entered as **opening stock** when a part is added.

## 4.4 System Security

The measures actually implemented: `ARCHITECTURE.md` section 6.

## 4.5 User Guide

`[Step-by-step guide with your own screenshots:]` installation (README section 2) → logging
in → registering a customer and device → booking a repair and printing the job card →
technician diagnosis → quotation and approval → requesting and issuing parts → completing →
invoice and payment → releasing the device → reports → administration (users, settings,
backup).

## 4.6 Testing

Summarise `TESTING.md`: automated business-rule tests (73 assertions, passed on MySQL 8.0 and
MariaDB 10.4), page tests for every role, security checks, end-to-end workflow, defects found
and fixed. `[Add your XAMPP, browser and user-acceptance results (TESTING.md section 8)
once performed.]`

---

# CHAPTER 5: CONCLUSION AND RECOMMENDATIONS

## 5.1 Achievement of Objectives

`[For each specific objective in Section 1.5.2 of the proposal, state whether it was met and
the evidence (feature + test). Be honest about any partly met objective.]`

## 5.2 Challenges Encountered

`[Your own experience.]` Technical ones from development that you may mention: MySQL vs
MariaDB differences (reserved words, collations), keeping stock consistent when two users act
at once (solved with transactions and row locks), non-standard HTTP status codes on Apache.

## 5.3 Limitations

M-Pesa recorded manually (no Daraja API); in-app notifications only (no SMS/e-mail); single
branch and currency; no KRA eTIMS integration; manual backups; `[limitations found in user
testing]`.

## 5.4 Recommendations and Future Work

Daraja API (STK Push) for M-Pesa; SMS to customers when the device is ready; customer
self-service job tracking by reference number; barcode/QR labels on devices; multi-branch
stock; scheduled automatic backups; eTIMS e-invoicing.

## 5.5 Conclusion

`[Short summary in your own words.]`

---

# CHAPTER 6: APPENDICES

1. Sample documents: job card, quotation, invoice, receipt `[printed from the system]` and the
   organisation's current paper forms `[collected during fieldwork]`.
2. Program listings: selected source files (e.g. `InventoryService.php`, `BillingService.php`,
   `RepairService.php`, `schema.sql`).
3. Design tools: ERD, DFDs, flowcharts, structure chart.
4. Test data and results: `TESTING.md`; output of `tests/run.php`.
5. Data dictionary: `DATABASE.md` section 6.
6. Questionnaires / interview guides `[as used]`.
7. Bibliography and index.
