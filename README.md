# MWO Optical Shop Management System

Web-based, multi-branch management system for **Mogadisho Watch & Optical**:
customers & eye exams, inventory, POS with partial payments, in-house job orders, and reports.

Plain PHP (lightweight MVC, no framework, no Composer required), MySQL, Tailwind CSS.

## Status

**MVP complete (Phases 0–5).** Later (not in MVP): SMS/WhatsApp "glasses ready", exam recall reminders,
barcode scanning & labels, stock transfers between branches, contact-lens reorder reminders.

| Phase | Scope | Status |
|---|---|---|
| 0 | Foundation: router, schema, auth, roles, branches, users, layout, settings | ✅ Done |
| 1 | Customers & eye exams, prescription print | ✅ Done |
| 2 | Inventory, stock ledger, CSV import | ✅ Done |
| 3 | POS, partial payments, receipts, void | ✅ Done |
| 4 | Job orders & workshop board | ✅ Done |
| 5 | Dashboard, reports, CSV export, audit viewer | ✅ Done |

The full database schema for **all** phases is already in `database/schema.sql`.

## Requirements

- PHP **8.0+** (8.2+ recommended) with `pdo_mysql`, `mbstring`, `fileinfo`
- MySQL **8.0+** or MariaDB **10.4+**
- Apache with `mod_rewrite` (or Nginx, see below)

## Setup

### 1. Get the files
Place the project folder on the server, e.g. `C:\xampp\htdocs\opticalshop` (XAMPP) or `/var/www/opticalshop` (VPS).

### 2. Create the database
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p opticalshop < database/seed.sql
```
Or use phpMyAdmin → Import → `schema.sql`, then select the `opticalshop` database → Import → `seed.sql`.

> ⚠️ `schema.sql` **drops all tables**. Only run it on a fresh install.

### 3. Configure `.env`
```bash
cp .env.example .env
```
Edit `.env`:
- `APP_URL` – full URL to the app, no trailing slash
  - XAMPP: `http://localhost/opticalshop`
  - VPS (document root = `public/`): `https://shop.example.com`
- `DB_*` – database credentials
- `APP_DEBUG=false` in production

### 4. Web server

**XAMPP / shared hosting (project folder is web-accessible):** nothing to do. The root `.htaccess`
forwards every request into `public/`, so `app/`, `config/`, `storage/` and `.env` are never served.

**VPS (recommended):** point the virtual host's document root to the `public/` folder.

Apache:
```apache
<VirtualHost *:80>
    ServerName shop.example.com
    DocumentRoot /var/www/opticalshop/public
    <Directory /var/www/opticalshop/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Nginx:
```nginx
root /var/www/opticalshop/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { include fastcgi_params; fastcgi_pass unix:/run/php/php8.2-fpm.sock;
                    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; }
location ~ /\. { deny all; }
```

Make `storage/` writable by the web server (`chown -R www-data storage` on Linux).

### 5. Log in

| Username | Password |
|---|---|
| `admin` | `Admin@123` |

You must choose a new password on first login. Then:
1. **Settings** – shop name, phones, logo, exam fee, receipt footer, payment methods.
2. **Branches** – check the main branch (invoice prefix `MWO1`), add more branches.
3. **Users** – create doctor and cashier accounts.

## Tailwind CSS

For development the layout loads the **Tailwind Play CDN** automatically (needs internet).
For production, build a static CSS file once – **no Node.js needed**, use the standalone CLI:

1. Download the Tailwind v3 standalone binary for your OS from
   <https://github.com/tailwindlabs/tailwindcss/releases> (e.g. `tailwindcss-windows-x64.exe`, v3.4.x).
2. From the project root:
   ```bash
   tailwindcss -i resources/css/app.css -o public/assets/css/app.css --minify
   ```
When `public/assets/css/app.css` exists, the app uses it instead of the CDN.
Re-run the build after changing views. Alpine.js is loaded from a CDN (can be downloaded into `public/assets/js` for fully offline use).

## Project structure

```
app/
  Core/          Router, Database (PDO), Auth, Csrf, Session, Permission, Validator, View, Upload, helpers
  Controllers/   One controller per module
  Models/        Data access (prepared statements only)
  Views/         PHP templates (layouts/, partials/, one folder per module)
config/          config.php (reads .env)
database/        schema.sql, seed.sql
public/          index.php (front controller) + assets – the ONLY web-accessible folder
resources/css/   Tailwind source
routes/web.php   All routes with their required permission
storage/         uploads (logos), logs, imports – not web-accessible
```

## Customers & eye exams (Phase 1)

- **Customers are shared across branches**: a patient registered at one branch can be found and examined at any branch.
  Search by phone (spaces/dashes ignored), name or code (`C-000123`, `c123`). Registering a phone that already exists
  shows the matching customers first, with a "Register anyway" option for family members sharing a phone.
- **Eye exams** are saved in the branch where they happen. Exam lists are per branch; a customer's full exam history
  (all branches) shows on their profile. Doctors/admins can edit exams of their own branch (admins: any branch).
- **Prescription rules** (`app/Services/Prescription.php`): SPH −20…+20, CYL −6…+6, ADD +0.75…+3.50 (0.25 steps);
  AXIS 1–180, required when CYL ≠ 0; IPD 50–80 mm or mono PD. `0`/`PL` is shown as **PL**; signs always shown.
  Distance only, near only, or both. CYL without SPH is stored as plano SPH.
- **Exam form**: Enter/Tab moves box to box; values auto-format; buttons for *Copy previous exam*,
  *Copy Right → Left* and *Near = Distance + ADD*.
- **Exam fee**: the fee from Settings is recorded on each exam as *Charged* or *Waived*. Collecting it at the POS comes in Phase 3.
- **Print**: `/exams/{id}/print` (A5) or `?size=a4`. Self-contained page (no CDN), uses the branch logo/phones,
  falling back to the shop logo/phones from Settings.

## Inventory & import (Phase 2)

- **Categories** (Admin): any new category (e.g. Watches) with its own SKU prefix; *Track stock* off for services;
  *Lens fields* adds lens type, material/index, coatings, power range (stored in `products.attributes` JSON).
- **Products**: SKU auto-generated (`FRM-000012`), optional barcode, cost/sale price, reorder level, opening stock.
  Price changes are written to the audit log. Cashiers see stock and sale prices but never cost prices.
- **Stock is per branch** and changes only through `App\Services\Stock::move()`, which updates `branch_stock` and
  writes a `stock_movements` row in the same transaction. Stock can never go below zero.
- **Receive stock** (Admin): keyboard flow — search, Enter, quantity, Enter, next item. Optional: update cost price.
- **Adjust stock** (Admin): set to counted qty / add / remove, reason required, confirmation, audited.
- **Stock movements** ledger and **Low stock** list (qty ≤ reorder level) for Admin and Cashier.
- **CSV import** (Admin): upload → match columns (auto-guessed) → preview with errors per row → confirm.
  Valid rows are imported in one transaction; rows with errors are skipped and listed. Handles Excel CSV with
  commas or semicolons, UTF-8 or Windows-1252, dates as YYYY-MM-DD / DD/MM/YYYY / Excel numbers. Templates at `/import`.

## POS & payments (Phase 3)

- **POS** (`/pos`, Admin + Cashier): keyboard-first — F2 product search, Enter adds, F4 customer, F8 pay full,
  F9 / Ctrl+Enter complete. Line discounts and invoice discount; prices always come from the database.
- **Customer**: search by phone/name or register inline (name + phone). Walk-in sales must be paid in full;
  a sale that leaves a balance needs a customer so it can be collected later.
- **Prescription**: the customer's latest exam is attached automatically; an unbilled *charged* exam fee is added
  as a service line (can be removed) and marked billed on the exam.
- **Payments**: several methods per sale (split), reference for EVC / eDahab / bank. Paid can't exceed the total.
  Status: `paid` / `partial` / `unpaid` / `void`. All sale + stock + payment writes are one DB transaction.
- **Invoice numbers** per branch per year: `MWO1-2026-000123` (no gaps, locked counter in `branch_sequences`).
- **Receive balance** (`/payments`): find open invoices by invoice no, phone, name or code and collect.
  **Each branch collects only its own invoices**; a debt at another branch is shown as information only.
- **Receipts**: 80mm thermal (default) and A4 invoice, self-contained (no CDN); auto-print after a sale/payment;
  show Total / Paid / payments list and **BALANCE DUE** or **PAID IN FULL**.
- **Void** (Admin, reason required): stock returned to the sale's branch, exam fee released, audit log entry with
  the amount to refund. Payments on void sales are excluded from takings.

## Job orders (Phase 4)

- Created from the POS (tick *Create job order* when a prescription is attached; lens items tick it automatically)
  or later from the sale page (*+ Create job order*, choose frame / lens items). Needs a customer and a prescription.
- Numbers per branch per year: `JO-MWO1-2026-00001`. Printed on the customer's receipt with the promised date.
- Flow: **Pending → In Workshop → Ready → Delivered**, *Cancelled* from any open status (reason required),
  *Ready → In Workshop* for a remake. Every change is logged (job history + audit log).
- **Delivered only when the sale balance is 0.** The job page lets the cashier collect the balance first;
  an Admin may override with a reason (audit `joborder.deliver_override`). Voiding a sale cancels its open jobs.
- **Job board** (`/job-orders`): Pending / In Workshop / Ready columns with one-click next step, tabs for
  Delivered / Cancelled / All, **Overdue** filter (promised date passed, not yet Ready), search, branch scope.
- **Job card** (A5, no prices): prescription grid, PD, lens type, frame & lens items, workshop notes, checklist.

## Dashboard, reports & audit (Phase 5)

- **Dashboard** (role-aware, per working branch): today's sales, money received, exams, open/overdue jobs,
  customer debts, low stock; 14-day sales chart; received-by-method; ready-for-pickup and overdue jobs;
  recent sales; low stock; today's exams.
- **Reports** (`/reports`), date range + quick ranges, CSV export on every report (UTF-8, opens in Excel):

  | Report | Admin | Cashier | Doctor |
  |---|---|---|---|
  | Sales summary (day / month) | ✔ | own branch | |
  | Payments by method | ✔ | own branch | |
  | Sales by user | ✔ | own branch | |
  | Outstanding balances | ✔ | own branch | |
  | Best sellers (product / category) | ✔ | own branch | |
  | Stock report (cost value Admin only) | ✔ | own branch | |
  | Stock movement history | ✔ | own branch | |
  | Exams per doctor, fees charged vs waived | ✔ | own branch | own branch |
  | Profit (revenue − cost at time of sale − invoice discounts) | ✔ | | |

  Admin chooses one branch or *All branches*; other roles are always locked to their own branch.
  Void sales are excluded everywhere. CSV exports are recorded in the audit log.
- **Audit log** (`/audit`, Admin): filter by date, action, user, branch, text; CSV export; read-only.

## Suppliers & payables (added after MVP)

Upgrade an existing install: `mysql -u root -p opticalshop < database/migrations/2026_11_28_suppliers.sql`
(only creates new tables). Fresh installs get them from `schema.sql`.

- **Suppliers** (`/suppliers`, Admin): contact details, total bought, paid, **what we still owe**, overdue.
  *Old debt* (owed before the system) can be entered when adding a supplier or later on its page.
- **Receive goods** (`/stock/in`): choose the supplier → a **purchase invoice** `PUR-MWO1-2026-00001` is saved with
  their invoice no., date, due date and discount; stock goes up; optional *paid now*. No supplier = plain stock-in.
- **Pay supplier**: from the supplier page (oldest open invoices are paid first) or from one invoice.
  Each payment is a **voucher** `PV-MWO1-2026-00001` (A5 print with the invoices it settled and what is still owed).
- **Void**: a payment voucher (the amount is owed again) and a purchase invoice (only with no payments;
  the goods are taken back out of stock, refused if already sold).
- Reports: *Owed to suppliers*, *Purchases by supplier*. Dashboard tile *Owed to suppliers*. All actions audited.

## Roles & permissions

Defined in one place: `app/Core/Permission.php`. Every route in `routes/web.php` names the permission it
needs and the router checks it **server-side** on every request; the sidebar uses the same map.

| Role | Access |
|---|---|
| Admin | Everything, all branches (branch switcher in the top bar; "All branches" for overviews) |
| Doctor | Customers, eye exams & prescriptions, view job orders – own branch only |
| POS (Cashier) | Customers (create/view), POS, payments, receipts, job order status, view stock – own branch only |

## Security

- Passwords: `password_hash` / `password_verify`; session ID regenerated on login.
- Idle timeout (`SESSION_TIMEOUT`, minutes) and account lock after `LOGIN_MAX_ATTEMPTS` failures.
- CSRF token required on every POST (checked centrally in the router).
- All output escaped with `e()` (`htmlspecialchars`); all SQL uses prepared statements.
- Uploads: type checked with `finfo` + `getimagesize`, size-limited, random file names,
  stored in `storage/` and served through a controller (never executed).
- Audit log records logins (incl. failures), user/branch/settings/payment-method changes,
  and (in later phases) voids, stock adjustments, price changes, job order status and delivery overrides.
