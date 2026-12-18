# RepairDesk — Electronic Device Repair and Service Management System

A web application for a shop that repairs mobile phones, tablets, laptops and desktops.
It follows each device from the counter to collection: customer and device registration,
repair jobs, diagnosis, quotations and customer approval, technician work, spare-part stock,
invoices and payments (cash, M-Pesa, bank transfer), release to the customer, reports,
notifications and an audit trail.

Final-year project, BSc Computer Science, Technical University of Mombasa.

**Technology:** PHP 8.2+ (no framework, PDO prepared statements), MySQL 8 / MariaDB 10.4+,
HTML5, CSS3, vanilla JavaScript, Chart.js 4 (bundled locally). Runs on XAMPP.

---

## 1. Requirements

| | Minimum | Notes |
|---|---|---|
| XAMPP | 8.2.x | Includes Apache, PHP 8.2 and MariaDB 10.4 |
| PHP | 8.2 | Extensions `pdo_mysql` and `mbstring` (both enabled in XAMPP) |
| Database | MySQL 8.0.16+ or MariaDB 10.4+ | Tested on MySQL 8.0 and MariaDB 10.4.34 |
| Apache | `mod_rewrite` on, `AllowOverride All` for `htdocs` | Both are XAMPP defaults |
| Browser | Current Chrome, Edge or Firefox | |

No internet connection is needed: all icons, fonts and the chart library are bundled.

## 2. Installation on XAMPP (Windows)

1. **Copy the project** folder so that this file is at
   `C:\xampp\htdocs\electronic-repair-system\README.md`.
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Create the database.** Open <http://localhost/phpmyadmin> → *New* →
   name `repair_system`, collation `utf8mb4_unicode_ci` → *Create*. Leave it empty;
   the setup wizard creates the tables.
4. **Create the configuration file.** Copy `.env.example` to `.env` (same folder) and set
   the database login. For a default XAMPP installation:
   ```
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=repair_system
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   (XAMPP's `root` user has an empty password by default. On a shared or real computer,
   create a dedicated MySQL user with a strong password instead — see section 6.)
5. **Run the setup wizard.** Open <http://localhost/electronic-repair-system/>. You are
   redirected to the wizard:
   - *Step 1* checks the database connection (if it fails, fix `.env` and reload).
   - *Step 2* — **Install database** — creates the 31 tables, 2 views and the fixed lists
     (roles, repair statuses, categories, settings).
   - *Step 3* — create the **first administrator**: your name, a username and a password
     (at least 8 characters, letters and numbers). Optionally tick **Load demo data**.
6. You are logged in as the administrator. Open **Settings** and enter the real business
   name, address, phone, KRA PIN and M-Pesa till number; these appear on job cards,
   quotations, invoices and receipts.

After the first administrator exists the wizard is disabled (it returns *404 Not found*), so
nobody can run it again.

### Demo data (optional, for presentations)

Ticking *Load demo data* adds clearly fictitious records: 9 customers marked "(demo)",
12 devices, 12 repair jobs spread over every stage, 12 spare parts, 2 suppliers, quotations,
invoices and payments over the past ~2 months, so the dashboard and reports have content.
It also creates three staff accounts, which use **the same password you typed for the
administrator** (no password is written in the source code):

| Username | Role |
|---|---|
| `reception` | Receptionist (front office) |
| `tech.james` | Technician (phones and tablets) |
| `tech.amina` | Technician (laptops and desktops) |

For real use install **without** demo data (or drop and recreate the database and run the
wizard again).

## 3. Using the system — roles

| Role | Can |
|---|---|
| **Administrator** | Everything, including users, settings, financial reports, audit log, stock adjustments, purchases, discounts, voiding invoices, reversing payments, returning parts to stock, overriding the approval and collection rules (with a written reason), database backup |
| **Receptionist** | Customers, devices, new repair jobs, assigning technicians, quotations and customer approval, issuing requested parts, invoices, payments, receipts, releasing devices, operational reports |
| **Technician** | Own assigned jobs only: diagnosis, progress notes, status updates (diagnosis → repair → completed), requesting spare parts, viewing stock levels |

Permissions are checked on the server for every request (`config/permissions.php` + the
service classes), not just by hiding menu items. A technician who types the address of
another technician's job gets *403 Access denied*.

Typical workflow:

```
Customer + device  →  Repair job (REP-2026-0001, job card printed)
  →  Technician diagnosis  →  Quotation (QUO-…)  →  Customer approves / rejects
  →  Parts requested by technician, issued from stock by front office
  →  Repair completed  →  Ready for collection  →  Invoice (INV-…)
  →  Payment(s) (RCT-… receipt)  →  Device released (collector recorded)  →  Collected
```

## 4. Running the automated tests

The tests drive the business rules (stock, approvals, payments, collection, permissions)
through the same service classes the web pages use. They use a **separate** database that is
wiped on every run — your real data is not touched.

1. In phpMyAdmin create an empty database **`repair_system_test`** (collation
   `utf8mb4_unicode_ci`). The MySQL user in `.env` must have rights on it (XAMPP `root` does).
2. Open a command prompt in the project folder and run:
   ```
   C:\xampp\php\php.exe tests\run.php
   ```
3. Expected ending: `Passed: 73   Failed: 0` / `All tests passed.`

The script refuses to run on a database whose name does not end in `_test`.
See `docs/TESTING.md` for what was tested and the recorded results.

## 5. Backup and restore

**Settings → Backup → Download backup (.sql)** produces a complete SQL file (generated in PHP,
so it works without `mysqldump`). To restore: phpMyAdmin → create an empty database →
*Import* → choose the file → *Go*. Keep backups off the computer (flash disk / cloud).

## 6. Security notes

- Database credentials live only in `.env`, which is git-ignored and blocked from the web
  (`.htaccess`). The browser can only reach the `public/` folder; `app/`, `config/`,
  `database/`, `storage/` etc. return *403*.
- Passwords are stored with `password_hash()` (bcrypt). Login is limited to 5 failed attempts
  per username in 15 minutes. Sessions expire after 30 idle minutes (`SESSION_LIFETIME`),
  the session id is regenerated at login, and cookies are `HttpOnly` + `SameSite=Lax`.
- Every form carries a CSRF token; every query uses prepared statements; all output is escaped.
- Payments are never edited or deleted; an administrator can only *reverse* one, with a reason.
- Keep `APP_DEBUG=false` except while developing (it hides technical error details;
  errors are written to `storage/logs/app.log`).
- For anything beyond a lab demo: create a MySQL user with rights only on `repair_system`
  and a strong password, and give the MySQL `root` account a password.

**M-Pesa:** the system does **not** connect to Safaricom. The customer pays to the shop's
till/paybill on their phone and the cashier types the M-Pesa confirmation code; the system
checks its format (10 letters/digits) and rejects a code that was already used. A real
Daraja API (STK Push) integration is listed as future work.

## 7. Project structure

```
electronic-repair-system/
├── public/              ← the only web-accessible folder
│   ├── index.php        front controller: every request starts here
│   ├── .htaccess        sends all URLs to index.php, security headers
│   └── assets/          css/app.css, js/app.js, vendor/chart.umd.min.js
├── app/
│   ├── bootstrap.php    autoloader, .env, error handling, session
│   ├── Core/            Router, DB (PDO), Auth, Session, Csrf, Validator, View, Paginator, ErrorHandler
│   ├── Middleware/      Authenticate, VerifyCsrfToken
│   ├── Controllers/     one per module (thin: validate input, call a service, choose a view)
│   ├── Services/        business rules: RepairService, InventoryService, BillingService, …
│   ├── Models/          RepairJob (statuses, transitions, queries), Setting
│   └── Helpers/         view helpers (e(), money(), url()…) and icons
├── config/              app.php, database.php, permissions.php (role → permission matrix)
├── routes/web.php       every URL, its controller method and required permission
├── resources/views/     PHP templates (layouts, partials, one folder per module, print/)
├── database/            schema.sql, seed.sql
├── storage/             logs/, backups/ (not web-accessible)
├── tests/run.php        automated business-rule tests
└── docs/                ARCHITECTURE.md, DATABASE.md, TESTING.md
```

## 8. Troubleshooting

| Symptom | Fix |
|---|---|
| *Not Found* for every page except the home page | Apache `mod_rewrite` is off, or `AllowOverride` is not `All` for `htdocs` (in `C:\xampp\apache\conf\httpd.conf`). Restart Apache. |
| Setup says it cannot connect to the database | Check MySQL is running and the `DB_*` values in `.env`. |
| *Access denied for user* | Wrong `DB_USERNAME` / `DB_PASSWORD` in `.env`. |
| *Too many failed attempts* at login | Wait 15 minutes (the lock is per username). If the password is forgotten, an administrator can set a new one in *Users*. |
| A page shows *Something went wrong* | Read the newest entry in `storage/logs/app.log`. |
| Forgot the only administrator password | In a command prompt run `C:\xampp\php\php.exe -r "echo password_hash('YourNewPass1', PASSWORD_DEFAULT);"`, then in phpMyAdmin paste the printed hash into `users.password_hash` for that user. |

## 9. Documentation

- `docs/ARCHITECTURE.md` — how the code is organised and why (for the viva).
- `docs/DATABASE.md` — ERD, normalisation, integrity rules, full data dictionary.
- `docs/TESTING.md` — test approach and the results actually obtained.
- `../docs/` — academic project documents (proposal and report chapters).
