# DASW — Process-by-Process Guide

Warlen Industrial Sales Corporation’s **Daily Advance Scope of Work** system.

This guide walks through the system **one process at a time**, in the order things usually happen.

Related visuals:

- [DASW process flowchart](DASW-process-flowchart.html) — one-page diagram (print / PDF)
- [DASW gantt chart](DASW-gantt-chart.html) — daily schedule timeline
- [Deployment](DEPLOYMENT.md) — live hosting steps

---

## What DASW is

DASW has two surfaces in the same project:

1. **Public website** — company marketing (services, projects, contact)
2. **Employee app** — Advance, attendance, Daily Accomplishment Report (DAR), overtime

There is also a separate **Deka Connect** ERP under `website/portal/` (different login and database). This guide focuses on **DASW proper** (the Advance / attendance app + public site).

---

## Process 1 — Set up the system (one-time)

**Who:** IT / HR  
**Goal:** Database ready, HR can sign in

1. Start Apache and MySQL (XAMPP) or provision hosting MySQL.
2. Import `sql/schema.sql` to create the `dasw` database.
3. Configure `config/app.php` (local) or `config/app.local.php` (live).
4. Open the site and sign in as default HR: `manager` / `manager123`.
5. Change the HR password immediately when prompted.
6. Run any pending migrations under `sql/migrate_v1_*.php` if the DB is older than the code.

**Result:** System is live and HR can administer it.

---

## Process 2 — Create departments

**Who:** HR (`manager`)  
**Where:** Manager → **Departments**

1. Open **Departments**.
2. Add each company department (e.g. Aircon, Fabrication, Electrical).
3. Save.

**Result:** Departments exist so staff accounts can be assigned correctly.

---

## Process 3 — Create employee accounts

**Who:** HR (`manager`)  
**Where:** Manager → **Users**

1. Open **Users**.
2. Create a staff account:
   - Username = employee ID (example: `WISC-000123`)
   - Role = **staff** (or **manager** / **director** if needed)
   - Assign a department
3. System issues a **temporary password**.
4. Tell the employee their username and temp password.

**Result:** Employee can sign in; they must change the password on first login.

---

## Process 4 — Employee first sign-in

**Who:** Staff  
**Where:** `login.php`

1. Employee opens Employee Login.
2. Enters username (employee ID) and temporary password.
3. System forces **Change password**.
4. Employee sets a new password.
5. Redirect to **Dashboard**.

**Security notes:**

- 5 failed attempts → locked for 15 minutes
- Deactivated accounts are signed out on the next page load
- Every form POST uses a CSRF token

**Result:** Employee is active and can use daily features.

---

## Process 5 — Configure daily rules (HR)

**Who:** HR  
**Where:** Manager → **Settings**

HR sets:

- Advance deadline (default morning cut-off **8:00 AM**)
- Afternoon Advance window (until **1:00 PM**)
- DAR submit window (default **5:00 PM – 5:30 PM**)
- Overtime rules / next-day filing noon cut-off
- Timezone
- Weekends / rest days
- Holidays

**Result:** Attendance and report windows match company policy.

---

## Process 6 — Morning Advance (main attendance driver)

**Who:** Staff  
**Where:** **Advance**  
**When:** Same day, **12:00 AM – 8:00 AM** (default)

1. Employee opens **Advance** from the dashboard or nav.
2. Fills planned work for morning and afternoon slots.
3. Can copy from a previous day’s Advance if allowed.
4. Submits before the morning deadline.

**Outcome:**

| Action | Attendance |
|--------|------------|
| Advance submitted on time (before 8:00 AM) | **Present** |
| Day off / holiday / leave / sick / first-day grace | Advance not required |

**Result:** That day’s attendance starts as Present.

---

## Process 7 — Afternoon Advance (half-day recovery)

**Who:** Staff who missed the 8:00 AM cut-off  
**Where:** **Advance**  
**When:** After 8:00 AM until **1:00 PM**

1. Employee can still submit, but only for **afternoon slots** (1:00–5:00 PM work).
2. System records **Half-day** (0.5 present + 0.5 absent).

**Result:** Partial attendance credit instead of full Absent (if submitted by 1:00 PM).

---

## Process 8 — Auto-absent (no Advance)

**Who:** System  
**When:** After **1:00 PM** with no Advance filed

1. If the employee did not submit Advance by 1:00 PM
2. And the day is a normal workday (not holiday / leave / grace)
3. System records **Absent**

**Result:** Attendance is complete for that day without HR manually marking Absent for missed Advance.

---

## Process 9 — Work the day + draft DAR

**Who:** Staff  
**Where:** **Accomplishment** (`actual.php`)  
**When:** During the workday

1. Employee opens Daily Accomplishment Report (DAR).
2. Drafts what was actually done vs the planned Advance.
3. Draft can autosave / be edited during the day.
4. Final submit is only allowed in the evening window (Process 10).

**Result:** Report content is ready before the submit window.

---

## Process 10 — Submit Daily Accomplishment Report

**Who:** Staff  
**Where:** **Accomplishment**  
**When:** Same day only, **5:00 PM – 5:30 PM** (default)

1. Employee reviews the draft.
2. Submits inside the DAR window.
3. After the window closes, that day’s DAR can no longer be submitted.

**Result:** Official end-of-day report is on file for HR/board review.

---

## Process 11 — Overtime (optional)

**Who:** Staff (then HR)  
**Where:** Staff → **Overtime**; HR → Manager → **Overtime**

### 11a. Staff files overtime

1. Employee works overtime (typical window **6:00 PM – 10:00 PM**).
2. Files overtime report by **12:00 noon the next day**.
3. Status becomes **pending**.

### 11b. HR decides

1. HR opens **Overtime**.
2. Reviews pending requests.
3. **Approves** or **rejects**.

**Result:** Overtime is either credited or declined with an audit trail.

---

## Process 12 — Employee history & profile

**Who:** Staff  
**Where:** **History**, **Profile**

### History

1. Open **History**.
2. Filter by month/day.
3. View own Advance, Accomplishment, and Overtime records.

### Profile photo

1. Open **Profile**.
2. Upload a face photo for HR/board identification.
3. Photo is served only through `photo.php` to signed-in users (not a public folder).

**Result:** Employee can review their own record; HR can identify staff.

---

## Process 13 — HR monitors attendance

**Who:** HR (`manager`) or Board (`director`, view-only)  
**Where:** Manager → **Attendance**

1. Open attendance board for a date/range.
2. See Present / Half-day / Absent driven by Advance rules.
3. HR may edit attendance when needed (board cannot).

**Result:** Daily headcount and compliance are visible.

---

## Process 14 — HR reviews employee reports

**Who:** HR / Board  
**Where:** Manager → **Employees**, **Reports**

1. Open employee detail or reports list.
2. Filter by date, department, employee.
3. Print or export CSV when needed.

**Result:** Management can audit Advance and DAR content.

---

## Process 15 — HR administers users & access

**Who:** HR only  
**Where:** **Users**, **Departments**, **Settings**

Typical actions:

- Reset password → forces change on next login
- Deactivate account → blocks on next page load
- Change role (staff / manager / director)
- Move employee to another department
- Adjust deadlines and holidays

**Result:** Access and policy stay under HR control.

---

## Process 16 — Board monitoring (view-only)

**Who:** Board of Directors (`director`)

1. Sign in with director account.
2. Open the same monitoring pages as HR (employees, attendance, reports, overtime).
3. Cannot open Users / Departments / Settings (nav hidden + server checks).

**Result:** Leadership oversight without admin rights.

---

## Process 17 — Public website visit

**Who:** Guest / client  
**Where:** `index.php`, `products.php`, `projects.php`, `about.php`, `careers.php`, `contact.php`

1. Visitor browses company pages.
2. Sees offices, services, projects, credentials.
3. May open Google Maps links from Coverage (Bacolod / Iloilo / Makati).

**Note:** If an employee is already logged in and opens the homepage, they are redirected to the dashboard.

**Result:** Marketing and company information are public.

---

## Process 18 — Contact / quote inquiry

**Who:** Guest  
**Where:** Contact form on `index.php` or `contact.php` → `send.php`

1. Visitor fills name, company, email, phone, service, message.
2. Form posts to `send.php`.
3. System:
   - Validates input
   - Saves a copy under `site/inquiries/`
   - Sends email via the mailer
   - May also create a portal lead if Deka Connect is available

**Result:** Sales/office team receives the inquiry.

---

## Process 19 — Sign out

**Who:** Any signed-in user  
**Where:** Logout

1. Click logout.
2. Session is cleared.
3. User returns to the public home page.

**Result:** Session ends cleanly.

---

## Daily schedule (quick reference)

| Time (default) | Process |
|----------------|---------|
| 12:00 AM – 8:00 AM | Process 6 — Morning Advance → Present |
| 8:00 AM – 1:00 PM | Process 7 — Afternoon Advance → Half-day |
| After 1:00 PM (no Advance) | Process 8 — Absent |
| During day | Process 9 — Draft DAR |
| 5:00 PM – 5:30 PM | Process 10 — Submit DAR |
| 6:00 PM – 10:00 PM | Overtime work window |
| Next day by 12:00 noon | Process 11 — File overtime |

Exact times can change in **Settings**.

---

## Roles cheat sheet

| Role | Main processes |
|------|----------------|
| Staff | 4, 6–12, 19 |
| HR (`manager`) | 2, 3, 5, 11b, 13–15, 19 |
| Board (`director`) | 13, 14, 16, 19 |
| Guest | 17, 18 |
| System | 8 (auto-absent) |

---

## Folder map (for developers)

| Path | Used by |
|------|---------|
| `advance.php` | Process 6–7 |
| `actual.php` | Process 9–10 |
| `overtime.php` | Process 11a |
| `history.php`, `profile.php` | Process 12 |
| `dashboard.php` | Home after login |
| `login.php` / `logout.php` | Process 4 / 19 |
| `manager/*` | Process 2–3, 5, 11b, 13–15 |
| `index.php`, `products.php`, `projects.php`, … | Process 17 |
| `send.php` | Process 18 |
| `includes/helpers.php` | Shared rules (Advance → attendance, windows, auth) |
| `sql/` | Process 1 (schema + migrations) |

---

## Not the same system: Deka Connect portal

`website/portal/` is a **separate** ERP:

- Different database (`deka_connect`)
- Different login (`website/login.php`)
- Roles: admin / accounting / employee
- Modules: sales, accounting, warehouse, logistics, payroll, etc.

Do not confuse portal users with DASW staff accounts.

---

*Last aligned with the DASW README daily rules and role model.*
