# Testing report (developer testing)

This file records **only tests that were actually executed**, with their real results.
Testing still to be done by the student (on XAMPP, in browsers, and with users) is listed
in section 7 with empty result columns — fill these in when they are carried out.

## 1. Test environment used

| Item | Version |
|---|---|
| PHP | 8.2.37 (Docker image `php:8.2-apache`, extension `pdo_mysql`) |
| Web server | Apache 2.4.72, `mod_rewrite` enabled, `AllowOverride All` |
| Database A | MySQL 8.0.46 |
| Database B | MariaDB 10.4.34 (the database family shipped with XAMPP 8.2) |
| Client | `curl` (HTTP tests), PHP CLI (automated tests) |

The application was **not** run on Windows/XAMPP itself or in a graphical browser during this
testing; those checks are listed in section 7.

## 2. Automated business-rule tests (`tests/run.php`)

Approach: the script rebuilds an empty test database from `schema.sql` + `seed.sql`, creates
users for each role, then calls the real service classes (the same code the web pages use)
and asserts the outcome — including that forbidden actions are refused with the right error.

| Run | Database | Result |
|---|---|---|
| 1 | MySQL 8.0.46 | **73 passed, 0 failed** |
| 2 | MariaDB 10.4.34 | **73 passed, 0 failed** |
| 3 (after adding UNIQUE IMEI/serial) | MySQL 8.0.46 | **73 passed, 0 failed** |

Areas covered (number of assertions):

| Area | # | Examples |
|---|---|---|
| Repair jobs and roles | 8 | REP-YYYY-0001 format; second open job on same device refused; technician cannot change another technician's job; invalid transition refused; "collected" only via collection |
| Customer approval | 11 | repair cannot start without approved quotation; receptionist cannot override; admin override needs a reason and is written to history; expired quotation cannot be approved; one pending quotation per job |
| Inventory | 12 | technician request waits for approval; technician cannot issue; stock deducted exactly once; second issue of same request refused and stock unchanged; issuing more than stock refused; DB CHECK blocks negative stock; DB UNIQUE blocks second ledger deduction; adjustment cannot go below zero |
| Invoices | 11 | invoice = approved labour + issued parts; part issued after invoicing auto-added; returned part back in stock and off invoice; receptionist cannot discount; parts cannot be typed onto invoice |
| Payments | 8 | M-Pesa code format; bank reference required; amount > balance refused; balance arithmetic; receipt format; duplicate M-Pesa code refused |
| Collection | 5 | blocked with balance; only admin may override; override needs reason; job still in repair can never be collected |
| Reversal | 7 | receptionist cannot reverse; reversed payment kept but not counted; cannot reverse twice; full payment → status *paid*; device released; cannot collect twice; collected job and invoice locked |
| Purchases | 3 | receiving adds stock; cannot receive twice |
| Users | 4 | last active admin cannot be deactivated; cannot deactivate self; technician with active jobs cannot be deactivated; weak password refused |
| Audit | 1 | key actions present in audit log |

The two database-constraint tests were double-checked by running the offending SQL directly:
MySQL answered `Check constraint 'chk_sp_stock' is violated` and
`Duplicate entry '1-repair_out' for key 'inventory_transactions.uq_it_repair_part'`.

## 3. Page smoke tests (every page, every role)

Approach: fresh install through the setup wizard **with demo data**, log in as each role over
HTTP, request 79 URLs (all list, detail, form, print and report pages), and compare the HTTP
status with the status expected from `config/permissions.php` (200 allowed / 403 forbidden).
Any page containing a PHP error, warning, notice or SQL error counts as a failure.

| Role | MySQL 8.0 | MariaDB 10.4 |
|---|---|---|
| Administrator | 79/79 as expected (after fix B1) | 79/79 |
| Receptionist (21 pages expected 403) | 79/79 | 79/79 |
| Technician `tech.james` (63 pages expected 403) | 79/79 | 79/79 |
| Technician `tech.amina` on James's jobs | 6 job pages → 403, as designed (technicians see only their own jobs) | — |

## 4. Security checks over HTTP (MySQL)

| # | Check | Expected | Result |
|---|---|---|---|
| S1 | Open `/dashboard` while logged out | redirect to login | 302 → `/login` ✔ |
| S2 | Open `/setup` after installation | 404 | 404 ✔ |
| S3 | POST a payment without CSRF token | refused, nothing saved | 400 "Form expired", payment count unchanged ✔ (after fix B2) |
| S4 | Technician POSTs a payment with a valid token | 403 | 403 ✔ |
| S5 | Technician POSTs a stock adjustment | 403 | 403 ✔ |
| S6 | Receptionist opens `/users` | 403 | 403 ✔ |
| S7 | 6 wrong passwords, then the correct one | login refused, "Too many failed attempts" | refused with that message ✔ |
| S8 | `.env`, `config/database.php`, `database/schema.sql` via browser | 403 | 403 ✔ |
| S9 | Insert a second device with an existing IMEI directly in SQL | refused by DB | `Duplicate entry … for key 'devices.uq_devices_imei'` ✔ |

## 5. End-to-end workflow through the web forms (MySQL)

Executed with `curl` as receptionist and technician `tech.amina`:

| Step | Result |
|---|---|
| Register customer (phone `0712345678`) | 302 → add device ✔ |
| Register another customer with `+254712345678` | refused: "This phone number is already registered to … (CUS-00010)" ✔ |
| Register device with invalid IMEI `12345` | refused: "Please correct the highlighted fields" ✔ |
| Register device, create repair job assigned to tech.amina | REP-2026-0013, status *Received* ✔ |
| Technician records diagnosis | status → *Under Diagnosis* ✔ |
| Technician tries *In Repair* (tested with tech.james on his job) | refused: "The customer has not approved a quotation…" ✔ |
| Receptionist creates quotation (labour 700 + battery 1,200) | total 1,900.00; status → *Awaiting Customer Approval* ✔ |
| Record approval | status → *In Repair* (part in stock) ✔ |
| Technician requests battery | request *requested*, stock unchanged (7) ✔ |
| Technician tries to issue it | 403 ✔ |
| Receptionist issues it | *issued*, stock 7 → 6 ✔ |
| Receptionist issues it again | refused: "already been issued. Stock was not deducted again." stock still 6 ✔ |
| Technician → *Completed*; receptionist → *Ready for Collection* | ✔ |
| Generate invoice | total 1,900.00 ✔ |
| Try to release device | refused: "Outstanding balance of KES 1,600.00 must be paid first." (tested on demo job 5) ✔ |
| Pay 1,900 cash, release device | balance 0.00, status *Collected* ✔ |
| Job card, quotation, invoice, receipt print pages | all 200 ✔ |
| Status history | 7 rows from *Received* to *Collected*, with remarks ✔ |

## 6. Other functional checks

| Check | Result |
|---|---|
| CSV export (revenue, repairs list) | `text/csv` with download filename, UTF-8 BOM, title row, header row, data ✔ |
| Backup download → import into empty MySQL database | identical row counts (repair_jobs 13, payments 8, audit_logs 176, inventory_transactions 23) and identical total balance (2,100.00) ✔ |
| Same backup imported into MariaDB 10.4 | imported without errors; views work ✔ |
| Setup wizard with demo data on MySQL and on MariaDB | 12 jobs across all 9 stages, 7 payments ✔ |
| `php -l` on every PHP file | no syntax errors ✔ |

## 7. Defects found during testing and fixed

| # | Defect | Cause | Fix | Re-test |
|---|---|---|---|---|
| B1 | Suppliers detail, Purchases list and Purchases report returned *500* | SQL alias `lines` is a reserved word in MySQL | renamed to `line_count` | smoke test 79/79 ✔ |
| B2 | Missing CSRF token returned *500* instead of an error page code | Apache replaces the non-standard status 419 with 500 | use standard *400* with the same "Form expired" message | S3 ✔ |
| B3 | Setup with demo data failed and left an administrator without demo data | a demo deposit (2,000) was larger than that invoice's current total (1,000 — the part was not yet issued), correctly refused by the payment rule; and setup was not atomic | demo deposit corrected; setup wizard now runs in one transaction | fresh install ✔ |
| B4 | IMEI / serial uniqueness enforced only in PHP | missing DB constraint | `UNIQUE` keys added (NULL still allowed) | S9 ✔, tests 73/73 ✔ |
| B5 (earlier) | Dashboard *500* "Illegal mix of collations" on MySQL 8 | server default collation differs from table collation | connection sets `utf8mb4_unicode_ci` | ✔ |
| B6 (earlier) | Schema failed on MySQL 8 | column `last_value` is a reserved word | renamed `current_value` | ✔ |

## 8. Tests NOT yet performed — to be done by the student

These need a real Windows/XAMPP machine, browsers or real users. **Do not report results here
until they have been carried out.**

| # | Test | Expected | Actual result | Date / tester |
|---|---|---|---|---|
| T1 | Installation on XAMPP 8.2 (Windows) following README section 2 | wizard completes | [to be recorded] | |
| T2 | `php tests\run.php` on XAMPP | 73 passed | [to be recorded] | |
| T3 | Visual check in Chrome, Edge and Firefox (layout, modals, charts) | correct display | [to be recorded] | |
| T4 | Phone-size screen (DevTools device mode or real phone) | sidebar collapses, tables readable | [to be recorded] | |
| T5 | JavaScript features: quotation line editor totals, payment method switching, confirmation dialogs, double-click on *Record payment* | work as described | [to be recorded] | |
| T6 | Printing job card / invoice / receipt to paper or PDF | one clean page, no menus | [to be recorded] | |
| T7 | Session timeout after 30 idle minutes | redirected to login | [to be recorded] | |
| T8 | User acceptance test with shop staff (task list + questionnaire) | — | [to be recorded — results from real participants only] | |
| T9 | Performance with larger data (e.g. 5,000 jobs) | pages < 2 s | [to be recorded] | |
