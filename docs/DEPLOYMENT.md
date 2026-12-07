# DASW — Online deployment requirements

Live site: https://dasw.infinityfreeapp.com/ (InfinityFree, free plan). The domain root serves the Deka Sales website (`index.php`); DASW is at `/login.php`.

Reviewed 24 Oct 2026 against the local project and the live site.

---

## 1. Live site status (checked 24 Oct 2026)

| Check | Result |
|---|---|
| DASW sign-in page loads over HTTPS | OK |
| `config/`, `includes/`, `tools/`, `uploads/photos/`, `sql/migrate_*.php` | Blocked (403), OK |
| `DASW.zip`, `website/website.zip` | Not on the server (404), OK |
| `.env` files | Blocked by the host, OK |
| **`sql/schema.sql`, `README.md`, `composer.json`, `composer.lock`, `package.json`, `tailwind.config.js`, `templates/qf_hr_061.xlsx`, `assets/css/tailwind.input.css`, `D.theia-workspace`** | **Downloadable by anyone. Must fix (section 6).** |
| **`composer.phar`** | **Runs as a PHP page when opened. Delete it from the server.** |
| Dark mode (`assets/js/theme.js`, new `assets/css/app.css`) | Not uploaded yet |
| Migrations v1.20 (DAR drafts) and v1.21 (hire date) | Not confirmed. Run `sql/migrate_all.php` (section 4). |

The folder-level `.htaccess` files work on the server, but the rules in the **root** `.htaccess` do not. That file is missing or out of date on the server. Re-upload it, then delete the files above from the server anyway.

---

## 2. Server requirements

| Item | Requirement | Notes |
|---|---|---|
| PHP | **8.0 or newer** (8.2 or 8.3 recommended) | Code uses PHP 8 features (`match`, `str_starts_with`, `str_contains`). Tested locally on 8.0.30. |
| PHP extensions | `pdo_mysql`, `mbstring`, `gd`, `session`, `json` | `gd` resizes profile photos to JPEG. All are on by default on InfinityFree. |
| PHP settings | `upload_max_filesize` ≥ 5 MB, `post_max_size` ≥ 6 MB, `memory_limit` ≥ 128 MB | Photos are limited to 5 MB in the app. |
| Database | MySQL 5.7+ or MariaDB 10.3+, InnoDB, `utf8mb4` | Schema uses foreign keys and `utf8mb4_unicode_ci`. The DB user needs CREATE, ALTER, INDEX for migrations. |
| Web server | Apache with `.htaccess` allowed | `.htaccess` files keep credentials, code, and photos private. |
| HTTPS | Required | The phone app (PWA) only installs over HTTPS. InfinityFree provides free SSL for the subdomain. |
| Writable folders | `uploads/photos/`, `site/inquiries/` | Profile photos and website inquiries are saved here. |
| Cron / scheduled tasks | **Not needed** | Absent records are filled in automatically when HR or staff open DASW pages. |
| Command line / SSH | **Not needed** | Everything (including migrations) runs from the browser. |
| Time zone | None on the server | DASW computes times in PHP using the time zone in **Settings** (default Asia/Manila), not the database clock. |

---

## 3. Configuration

### 3.1 `config/app.local.php` (DASW)

One file holds both the local and the live settings; DASW picks the block from the URL (localhost = local, anything else = live). Live block:

| Key | Value |
|---|---|
| `db.host` | MySQL hostname from the InfinityFree panel, e.g. `sqlXXX.infinityfree.com` (never `localhost`) |
| `db.name` | e.g. `if0_XXXXXXXX_dasw` |
| `db.user` | e.g. `if0_XXXXXXXX` |
| `db.pass` | MySQL password from the panel |
| `db.charset` | `utf8mb4` |
| `base_path` | `''` (DASW is at the domain root) |

- Upload `config/app.local.php` together with `config/.htaccess`. Never upload `config/app.local.example.php`.
- **Remove the unused `semaphore` and `telegram` blocks** from `config/app.local.php`. No DASW code uses them, so they are just stored secrets. If this file (or `DASW.zip`) was ever shared, revoke the Telegram bot token in @BotFather and regenerate the Semaphore API key.

### 3.1b Ask Warlen chatbot (optional)

Floating **Ask Warlen** widget on the public site and DASW portal answers only from the company profile (`docs/company-profile.txt` / `docs/company-profile-chunks.json`).

Default provider is **Groq** (free tier, OpenAI-compatible HTTPS) so it works on **InfinityFree** without a local LLM. Optional: set `chat_provider` to `openai` if you prefer paid OpenAI.

| Key | Value |
|---|---|
| `chat_provider` | `groq` (default) or `openai` |
| `chat_api_key` | Free key from [console.groq.com/keys](https://console.groq.com/keys) (never commit) |
| `chat_model` | `openai/gpt-oss-20b` (Groq free-tier default) |

- Set the key in both `local` and `live` blocks of `config/app.local.php`. Empty key → “Chat unavailable”.
- After updating `docs/company-profile.pdf`, refresh the text extract and chunks:
  - Prefer editing `docs/company-profile.txt` (image-only PDFs need OCR), then run `php tools/extract_company_profile.php`.
  - On Windows, optional OCR path: `tools/render_pdf_pages.ps1` then `tools/ocr_pdf_pages.ps1`, clean into `company-profile.txt`, then re-run the extract script.
- Ensure `storage/chat_rate/` is writable (rate limit: ~20 questions / 15 minutes per IP). Keep `storage/.htaccess` denying web access.

### 3.2 Website contact form (optional, only for `contact.php`)

`send.php` always saves each inquiry as a text file in `site/inquiries/`. It also tries to email it and to save it to the Deka portal database. Those two need:

| File | Purpose |
|---|---|
| `site/.env` (or `website/.env`) | `MAILTRAP_API_KEY`, `MAIL_SMTP_PASS` |
| `website/data/mail.php` | Mail driver, sender, and recipient |
| `website/data/config.php` | Portal database (`deka_connect`). Without a second database on the host this step fails quietly and the inquiry is still saved and emailed. |
| `website/vendor/` | Mail library (Mailtrap / Symfony Mailer) |
| `website/portal/bootstrap.php`, `website/portal/erp-lib.php` | Inquiry saving |

After deploying, send one test inquiry from the Contact page and confirm the email arrives. Free hosts sometimes block outgoing mail connections.

---

## 4. Database

### Fresh install (empty database)

1. In the InfinityFree panel, create the MySQL database.
2. In phpMyAdmin, select that database and import `sql/schema.sql` **from your PC** (do not upload it to the server). First delete its first two lines (`CREATE DATABASE IF NOT EXISTS dasw …` and `USE dasw;`), because the host names the database for you and does not allow creating one.
3. Sign in at `/login.php` as `manager` / `manager123`. DASW forces a new password immediately.
4. Create departments, then staff accounts.

### Existing database (update)

1. Upload the new files (section 5).
2. Sign in as HR, open `https://dasw.infinityfreeapp.com/sql/migrate_all.php`, and press **Run migration**.
3. Expect the last line `ALL DONE: 18 migrations ran successfully.` Migrations are safe to run more than once. If it stops, the message names the migration that failed.

Current migrations: v1.1–v1.8, v1.11, v1.13–v1.21. v1.9, v1.10, and v1.12 are retired (they delete data) and are blocked from the browser.

---

## 5. Upload manifest

Upload everything below, **including every `.htaccess` file**. FileZilla hides dot-files by default: turn on *Server → Force showing hidden files*.

### Upload

| Path | Contents |
|---|---|
| `.htaccess` | Blocks private files. **Required.** |
| Website pages | `index.php`, `about.php`, `careers.php`, `contact.php`, `products.php`, `projects.php`, `send.php` |
| DASW pages | `login.php`, `logout.php`, `dashboard.php`, `advance.php`, `actual.php`, `overtime.php`, `history.php`, `profile.php`, `photo.php`, `change_password.php`, `late_request.php` |
| Phone app | `manifest.php`, `manifest.webmanifest`, `offline.html`, `sw.js` |
| `assets/` | `css/app.css`, `js/` (`pwa.js`, `password-toggle.js`, `theme.js`), `icons/`, `img/` (skip `css/tailwind.input.css`) |
| `img/` | Logo and login background |
| `includes/` | `bootstrap.php`, `helpers.php`, `.htaccess` |
| `manager/` | All files |
| `config/` | `app.php`, `app.local.php`, `.htaccess` |
| `sql/` | `_migration_guard.php`, `migrate_all.php`, `migrate_v1_*.php` (skip `schema.sql`, `migration_v1_1.sql`) |
| `uploads/photos/` | The folder with its `.htaccess` (existing photos stay on the server) |
| `site/` | `assets/`, `images/`, `includes/`, `inquiries/.htaccess`, `.env` (if the contact form emails) |
| `website/` (contact form only) | `.htaccess`, `portal/`, `data/` (with its `.htaccess`), `vendor/` |

### Never upload

| Path | Why |
|---|---|
| `DASW.zip`, `website/website.zip` | Full backups with credentials |
| `.git/`, `.gitignore`, `.cursor/`, `D.theia-workspace` | Version control and editor files |
| `node_modules/`, `package.json`, `package-lock.json`, `tailwind.config.js`, `assets/css/tailwind.input.css` | Only used on your PC to build `app.css` |
| `vendor/` (root), `composer.json`, `composer.lock`, `composer.phar` (root and `website/`) | Only needed by `tools/make_template.php` |
| `tools/` | Command-line scripts; InfinityFree has no command line |
| `docs/`, `README.md`, `templates/` | Internal documents |
| `config/app.local.example.php` | Template only |
| `sql/schema.sql`, `sql/migration_v1_1.sql` | Import from your PC with phpMyAdmin instead |
| `*.log`, `.env.example` | Not needed |

Skipping these keeps the upload at about **850 files instead of 3,500**, well inside InfinityFree's file-count (inode) limit. Most of the 850 are the mail library in `website/vendor/`.

### Delete from the live server now

`sql/schema.sql`, `sql/migration_v1_1.sql`, `README.md`, `composer.json`, `composer.lock`, `composer.phar`, `package.json`, `tailwind.config.js`, `D.theia-workspace`, `templates/`, `assets/css/tailwind.input.css`, the root `vendor/` folder, and `docs/` (if uploaded).

---

## 6. Security checklist

- [ ] Root `.htaccess` re-uploaded, and the files in "Delete from the live server now" removed.
- [ ] Opening any of these returns **403 or 404**, not the file: `/sql/schema.sql`, `/README.md`, `/composer.json`, `/package.json`, `/config/app.local.php`, `/includes/helpers.php`, `/tools/reset_password.php`, `/uploads/photos/`.
- [ ] `manager` password changed from `manager123` (forced at first sign-in).
- [ ] At least **two** HR accounts exist. InfinityFree has no command line, so `tools/reset_password.php` cannot be used there; a second HR account is the way back in if one HR is locked out.
- [ ] Unused `semaphore` / `telegram` keys removed from `config/app.local.php` (section 3.1).
- [ ] If `DASW.zip` was ever uploaded or shared: change the MySQL password in the InfinityFree panel and update `config/app.local.php`.
- [ ] No test accounts left in **Users**.

---

## 7. After-deploy verification

| Test | Expected |
|---|---|
| Open `/login.php` | Sign-in page, sun/moon button in the top-right corner |
| Sign in as HR | Dashboard loads; sidebar shows Home, Employees, Attendance, Reports, Overtime, Departments, Users, Settings |
| Run `/sql/migrate_all.php` | `ALL DONE: 18 migrations ran successfully.` |
| Toggle dark mode, reload | Stays in the chosen mode |
| **Users → edit a staff member** | Hire date and DASW start date fields show |
| Staff: open the Accomplishment page before 5:00 PM, type, reload | Draft is still there |
| Upload a profile photo | Photo shows in the sidebar |
| **Reports → Print** | Prints on white, without the sidebar |
| Phone (Chrome): open the site | "Install app" / "Add to Home screen" is offered |
| Contact page: send a test inquiry | Success message; email arrives (if mail is configured) |

---

## 8. InfinityFree limits to know

- **Browser check:** the host shows a short JavaScript check to new visitors. Browsers pass it automatically; scripts and outside services (uptime monitors, curl) are blocked.
- **No command line or cron:** not needed by DASW (section 2).
- **Daily hit and file-count limits:** fine for one company's staff. Keep the upload lean (section 5).
- **No outgoing database access:** your PC cannot connect to the live MySQL. Local XAMPP and live keep separate data; use phpMyAdmin in the panel for live data.
- **PHP version** is chosen in the panel (*Alter PHP Config*). Use 8.2 or 8.3.
