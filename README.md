# DASW — Daily Advance Scope of Work

Warlen Industrial Sales Corporation's PHP/MySQL system for the daily Advance (planned work), the Daily Accomplishment Report, overtime, and attendance. Submitting the Advance on time is what marks an employee Present.

Process documents (open in a browser, print or save as PDF):

- `docs/DASW-process-flowchart.html` — the whole process on one page
- `docs/DASW-gantt-chart.html` — project timeline and the daily schedule

## Daily rules

| What | When | Result |
|---|---|---|
| Advance | 12:00 AM – 8:00 AM, same day | Present |
| Afternoon Advance (missed 8:00 AM) | 8:00 AM – 1:00 PM, 1:00–5:00 PM slots only | Half-day (0.5 present, 0.5 absent) |
| No Advance by 1:00 PM | — | Absent (recorded automatically) |
| Daily Accomplishment Report | Draft during the day; submit 5:00 PM – 5:30 PM, same day only | — |
| Overtime report | Work 6:00 PM – 10:00 PM; file by 12:00 noon the next day | HR approves or rejects |

No Advance is needed on days off, holidays, leave or sick days recorded by HR, or an employee's first day (grace day). The cut-off time, weekends, and holidays are set by HR under **Settings**.

## Roles

| Role | Can do |
|---|---|
| Staff (employees) | Advance, accomplishment, overtime, own history, own profile photo. Sees only their own records. |
| HR (`manager`) | Everything: employees, attendance changes, employee reports (print / CSV), overtime approval, users, departments, settings. |
| Board of Directors (`director`) | Same monitoring pages as HR, view only. |

Employee usernames are their employee ID (`WISC-000123`). HR creates accounts under **Users**; the system gives a temporary password that must be changed at first sign-in. Deactivated accounts are signed out on their next click.

## Local setup (XAMPP)

1. Start Apache and MySQL in XAMPP.
2. Fresh install — create the database:

   ```bat
   c:\xampp\mysql\bin\mysql.exe -u root < c:\xampp\htdocs\DASW\sql\schema.sql
   ```

3. Open http://localhost/DASW/ and sign in with `manager` / `manager123`. You are asked to set a new password right away.
4. Create departments (**Departments**), then staff accounts (**Users**).

## Updating an existing database

Run each migration once, in order. In a browser: sign in to DASW as HR, open the link, and press **Run migration** (everyone else gets 403). From the command line: `php sql/migrate_v1_N.php`. Migrations are safe to run more than once.

```
sql/migrate_v1_1.php   … sql/migrate_v1_8.php
sql/migrate_v1_11.php
sql/migrate_v1_13.php  … sql/migrate_v1_21.php
```

Or run them all at once with `sql/migrate_all.php`.

Recent ones: v1.17 profile photos · v1.18 relationships and collation · v1.19 indexes for faster lookups · v1.20 DAR drafts · v1.21 hire date.

`migrate_v1_9`, `v1_10`, and `v1_12` are retired because they delete data. They never run from a browser, and on the command line they need `--force`. If v1.9 or v1.10 was ever run by accident, `migrate_v1_11.php` restores what they removed.

## Live hosting (InfinityFree or similar)

Full requirements, upload list, and after-deploy checks: `docs/DEPLOYMENT.md`.

1. Create the MySQL database in the host panel and import `sql/schema.sql` with phpMyAdmin.
2. Copy `config/app.local.example.php` to `config/app.local.php` and fill in the live block:
   - `host` — MySQL hostname from the panel (e.g. `sqlXXX.infinityfree.com`)
   - `name`, `user`, `pass` — from the panel
   - `base_path` — `''` when DASW is at the domain root
3. Upload the project files, **including every `.htaccess` file** (root, `config/`, `includes/`, `tools/`, `uploads/photos/`). They keep credentials, source code, backups, and photos private.
4. Do **not** upload `DASW.zip`, `website/website.zip`, `.env` files, `.git/`, or `node_modules/`.
5. Sign in as `manager`, set a new password, then run any migrations newer than your database.

Free hosts usually only let their own PHP reach their MySQL, so local XAMPP cannot point at the live database. Local and live data are separate.

## Security

- **Forms:** every POST carries a per-session CSRF token, checked in `includes/bootstrap.php`. All forms validate on the server (dates, times, % 0–100, length limits, required fields) and in the browser.
- **Sign-in:** 5 failed attempts lock the username or IP for 15 minutes. Each page re-checks the account, so deactivation, role changes, and HR password resets apply immediately.
- **Access:** pages check the role on the server; employees cannot open other employees' records, photos, or exports.
- **Private files:** `.htaccess` blocks archives, SQL dumps, logs, `.env`, `.git`, `config/`, `includes/`, and `tools/`. Profile photos are served only through `photo.php` to signed-in users.
- **Password reset:** HR uses **Users → Reset pwd** (temporary password, change forced at next sign-in). If HR is locked out, from the server console:

  ```bat
  c:\xampp\php\php.exe c:\xampp\htdocs\DASW\tools\reset_password.php <username> [new_password]
  ```

## Front-end styles

Styles are compiled to `assets/css/app.css` (committed, no CDN). After changing Tailwind classes in any `.php` file:

```bat
cd c:\xampp\htdocs\DASW
npm install
npm run build:css
```

`npm run watch:css` rebuilds while you work.

## Phone app (PWA)

Chrome or Edge: **Install app** / **Add to Home screen** (needs localhost or HTTPS). Pages always load fresh from the server; DASW needs a connection to submit anything. When you change `sw.js`, raise `CACHE_NAME` so phones drop their old cache.

## Maintenance tools

`tools/` holds command-line scripts only (password reset, logo helpers, QF template). `tools/make_template.php` needs PhpSpreadsheet (`composer install`); the app itself does not.
