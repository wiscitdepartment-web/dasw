# DASW — Daily Advance Scope of Work

PHP/MySQL app for mandatory Advance reports (attendance) and Daily SOW matching.

## Setup

1. Start Apache + MySQL in XAMPP.
2. Fresh install — import schema:

```bat
c:\xampp\mysql\bin\mysql.exe -u root < c:\xampp\htdocs\DASW\sql\schema.sql
```

3. Existing DB — run migrations once:

```
http://localhost/DASW/sql/migrate_v1_1.php
http://localhost/DASW/sql/migrate_v1_2.php
http://localhost/DASW/sql/migrate_v1_3.php
http://localhost/DASW/sql/migrate_v1_4.php
http://localhost/DASW/sql/migrate_v1_5.php
http://localhost/DASW/sql/migrate_v1_6.php
```

4. If `vendor/` is missing, install PhpSpreadsheet:

```bat
cd c:\xampp\htdocs\DASW
c:\xampp\php\php.exe composer.phar install
```

5. Open: http://localhost/DASW/

## Online hosting (InfinityFree / subdomain)

1. Create MySQL DB (e.g. `if0_42946262_dasw`) in the host panel.
2. Import `sql/schema.sql` with phpMyAdmin (or run migrations after upload).
3. Copy config:

```bat
copy config\app.local.example.php config\app.local.php
```

4. Edit `config/app.local.php`:

- `host` → MySQL hostname from panel (e.g. `sqlXXX.infinityfree.com`)
- `name` → `if0_42946262_dasw`
- `user` → usually `if0_42946262` (without `_dasw`)
- `pass` → MySQL password from panel
- `base_path` → `''` when the app is at the subdomain root (`https://dasw.yourdomain.com/`)

5. Upload all project files (including `vendor/`) to `htdocs` / subdomain folder.
6. Open the subdomain → login with `manager` / `manager123` → change password.

**Note:** Free hosts usually only allow PHP on their server to connect to their MySQL. Pointing local XAMPP at the online DB often fails — upload the app instead.

## Default login

- Username: `manager`
- Password: `manager123`

## Security

- **CSRF** — every POST form carries a per-session token, verified globally in `includes/bootstrap.php`. No extra setup.
- **Login rate limiting** — after 5 failed attempts (by username or IP) the account/IP is locked for 15 minutes. Needs the `login_attempts` table (`schema.sql` or `sql/migrate_v1_5.php`); login still works without it (throttling is skipped).
- **Password reset**
  - Manager → Users → **Reset pwd** sets a one-time temporary password and forces a change on next login.
  - Locked-out manager / any account, from the server console:

    ```bat
    c:\xampp\php\php.exe c:\xampp\htdocs\DASW\tools\reset_password.php <username> [new_password]
    ```

    Omit the password to generate a temporary one (printed once). CLI only.

## Front-end CSS (Tailwind)

Styles are compiled to a static `assets/css/app.css` (committed) — no CDN at runtime, so pages are fast and work fully offline.

After adding or changing Tailwind classes in any `.php`, rebuild:

```bat
cd c:\xampp\htdocs\DASW
npm install
npm run build:css
```

`npm run watch:css` recompiles on change while you develop. Class sources are scanned per `tailwind.config.js` (`*.php`, `manager/*.php`, `includes/*.php`).

## Features (v1.1)

- Advance / Daily SOW forms + side-by-side match
- Attendance by Advance deadline
- Excel match export with Warlen logo + form-style header (Matches → Export Excel)
- Print / Save as PDF preview (Matches → View / Print)
- Working days: Saturday/Sunday off + holidays (Settings)
- Late Advance request (staff) → Manager approve/reject
- Compliance overview (week / month / custom) by department & staff
- Copy previous working-day Advance into today’s form
- In-app deadline reminders + late-request badge for managers
- Manager mismatch notes (per day / per time slot) on Print & Excel
- PWA installable app

## PWA

Chrome/Edge: Install app / Add to Home screen. Needs localhost or HTTPS.
