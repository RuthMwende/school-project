# Architecture and design decisions

This document explains how the system is built and **why** each main decision was taken.
It is written to support Chapter 4 (System Design) and the project defence.

## 1. Style: a small MVC application without a framework

The brief required native PHP (no Laravel etc.). Instead of mixing SQL and HTML in each
page (`customers.php`, `repairs.php`…), the code is split into layers, the same way
frameworks do it, but small enough to read completely:

```
Browser ──► public/index.php (front controller)
              │  1. bootstrap: autoload, .env, error handler, session
              │  2. Router: find route  → Authenticate → CSRF check (POST) → permission check
              ▼
          Controller  (app/Controllers)     reads input, validates, calls a service, picks a view
              ▼
          Service     (app/Services)        BUSINESS RULES + transactions
              ▼
          DB (PDO)    (app/Core/DB.php)     prepared statements only
              ▼
          MySQL / MariaDB                   constraints, views
              ▲
          View        (resources/views)     HTML templates, every value escaped with e()
```

| Decision | Reason |
|---|---|
| **Single entry point** (`public/index.php`) and only `public/` web-accessible | Security checks (login, CSRF, permissions) run in one place for every request; source, config and `.env` cannot be downloaded. |
| **Routes in one file** (`routes/web.php`) with the required permission on each | Anyone can see every URL of the system and who may use it — useful for testing and for the report's security section. |
| **Business rules in Services, not Controllers** | The same rule (e.g. "a part is deducted from stock only once") is used by web pages, the demo-data seeder and the automated tests. Controllers stay thin. |
| **Server-rendered PHP pages, little JavaScript** | Works on any browser, no build tools, easy to explain. JavaScript only improves usability (line-item editor, confirmation dialogs, payment form); every rule is also checked on the server. |
| **Assets bundled locally** (Chart.js, icons) | The demo works in a lab without internet. |

## 2. Request lifecycle (example: recording a payment)

1. The cashier submits the form → `POST /invoices/7/payments`.
2. `Router` matches the route `invoices/{id}/payments` → permission `payments.record`.
3. Middleware: `Authenticate` (logged in? session not idle > 30 min?), `VerifyCsrfToken`
   (hidden `_token` equals the session token?). Failure → redirect to login / *400*.
4. Router checks `Auth::can('payments.record')` → technician gets *403*.
5. `PaymentController::store()` validates the fields with `Validator`.
6. `BillingService::recordPayment()` opens a **transaction**, locks the invoice row
   (`SELECT … FOR UPDATE`), checks: invoice not void, M-Pesa code format, code not used
   before, amount ≤ balance. It decides the payment type (deposit / partial / full),
   takes the next receipt number from `sequences` (locked), inserts the payment, writes
   the audit log, commits.
7. Redirect back to the invoice with a success message and a *Print receipt* link
   (Post/Redirect/Get, so refreshing the page cannot submit the payment twice).

## 3. Role-based access control (RBAC)

`config/permissions.php` is a matrix: **permission → roles allowed**
(e.g. `'payments.reverse' => [admin]`). It is checked at three levels:

1. **Route** — each route names a permission; the router refuses the request (*403*).
2. **Service** — sensitive actions check again with `Auth::roleCan($actor['role'], …)`
   (discount, void, reverse payment, return part, override), so a future page that forgets
   the route permission still cannot break the rule.
3. **Record scope** — technicians see and change only jobs assigned to them
   (`RepairJob::isAssignedTo`, `RepairJob::visibleTo`), checked in the controller/service.

Menus are hidden according to the same matrix, but hiding is only for convenience.

## 4. How the critical business rules are guaranteed

| Rule | Where it is enforced |
|---|---|
| Repair moves only along allowed paths (e.g. not *Received → Completed*) | `RepairJob::TRANSITIONS` checked in `RepairService::changeStatus()` |
| No repair work before the customer approves the quotation | `changeStatus()` refuses *In Repair* without an approved quotation; only an administrator can override, with a reason stored in the history and audit log |
| Status changes are recorded | every change goes through `RepairService::setStatus()`, which writes `repair_status_history`; it updates with `WHERE status = <old>` so two users cannot both move the same job |
| Stock never negative; a part deducted only once | `InventoryService::issuePart()` locks the request and the part rows (`FOR UPDATE`), requires status *requested*, checks quantity, then `move()` updates stock and writes the ledger in the same transaction. Backed by DB `CHECK (quantity_in_stock >= 0)` and `UNIQUE (repair_part_id, txn_type)` |
| Parts used are billed, once | issuing a part adds it to the job's invoice (if one exists); creating the invoice later copies all issued parts. `UNIQUE (repair_part_id)` on `invoice_items` |
| Totals and balances always correct | not stored: calculated by the views `v_quotation_totals` and `v_invoice_totals` |
| Payment ≤ balance; no duplicate M-Pesa code | `BillingService::recordPayment()` with the invoice row locked |
| Payments not edited or deleted | there is no edit/delete code or route; an administrator can only **reverse** (kept, marked, reason, audit) |
| Device released only when ready and paid | `CollectionService::blockers()`; override = administrator + reason, stored on the collection record, audit log and a notification to all administrators |
| Unique document numbers | `NumberGenerator` with a locked counter row + `UNIQUE` keys |

The rule that **cannot** be overridden, even by an administrator: releasing a device whose
repair is still in progress.

## 5. Transactions and concurrency

`DB::transaction()` wraps a unit of work: everything is saved, or nothing is. Calls nest (an
inner `transaction()` joins the outer one), which lets `QuotationService::respond()` call
`RepairService::setStatus()` safely. Rows that two users could change at the same time are
locked with `SELECT … FOR UPDATE` (spare part, part request, invoice, number counter).

## 6. Security measures (OWASP Top 10 mapping)

| Risk | Measure |
|---|---|
| A01 Broken access control | Server-side RBAC at route, service and record level; setup wizard disabled once an administrator exists |
| A02 Cryptographic failures | `password_hash()` (bcrypt) with automatic rehash; no secrets in source code |
| A03 Injection | PDO prepared statements everywhere (`ATTR_EMULATE_PREPARES = false`); output escaped with `htmlspecialchars` (`e()`); CSV export neutralises spreadsheet formulas |
| A04 Insecure design | business rules centralised in services, backed by database constraints |
| A05 Security misconfiguration | only `public/` served; `.env` and folders blocked by `.htaccess`; security headers (X-Frame-Options, X-Content-Type-Options, Referrer-Policy); no PHP execution in `uploads/`; `APP_DEBUG=false` hides error details |
| A07 Identification & authentication failures | login throttling (5 failures / 15 min / username), session id regenerated at login, strict session mode, HttpOnly + SameSite cookies, idle timeout, inactive users rejected on every request |
| A08 Data integrity | CSRF token on every POST form; payments reversible but immutable |
| A09 Logging & monitoring | `audit_logs` (who, what, record, IP, time) incl. failed logins; technical errors in `storage/logs/app.log` |

## 7. Database design summary

See `DATABASE.md`. Key points: 3NF; derived values computed by views; two deliberate,
safeguarded denormalisations (current stock, current technician); integrity enforced by
foreign keys, UNIQUE and CHECK constraints in addition to PHP validation; `DECIMAL` money.

## 8. Front end

- One CSS file (`public/assets/css/app.css`) with design tokens (colours, spacing) defined as
  CSS variables; responsive layout (sidebar collapses on phones; tables turn into cards);
  print styles for job cards, quotations, invoices, receipts and reports.
- `public/assets/js/app.js`: sidebar, dropdowns, confirmation modal (`data-confirm`),
  prevention of double submission, line-item editor for quotations and purchases,
  customer → device loading, M-Pesa / bank reference field switching. If JavaScript is
  disabled the forms still work and the server still validates everything.

## 9. Known limitations and future work

- M-Pesa payments are recorded manually; an integration with Safaricom's Daraja API
  (STK Push + payment confirmation callback) would remove typing errors.
- Notifications are in-app only; SMS (e.g. Africa's Talking) / e-mail to customers when the
  device is ready would be a natural extension.
- Single branch / single currency; no customer self-service tracking portal.
- No VAT/eTIMS (KRA) e-invoice integration.
- Backups are manual (download from Settings); scheduled backups would need a Windows Task
  Scheduler job.
