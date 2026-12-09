<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/gmail_smtp.php';

$user = require_manager();
$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$hasHired = ensure_user_hired_column();

$q = search_query();
$filterDept = department_filter();
$filterActive = (string) ($_GET['active'] ?? 'all');
if (!in_array($filterActive, ['all', '1', '0'], true)) {
    $filterActive = 'all';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    $fail = static function (string $message) use ($q, $filterDept, $filterActive): void {
        flash('error', $message);
        $qs = http_build_query(array_filter([
            'q' => $q !== '' ? $q : null,
            'department_id' => $filterDept > 0 ? $filterDept : null,
            'active' => $filterActive !== 'all' ? $filterActive : null,
            'page' => (int) ($_GET['page'] ?? 0) ?: null,
        ], static fn($v) => $v !== null && $v !== ''));
        redirect('manager/users.php' . ($qs !== '' ? '?' . $qs : ''));
    };
    $usernameOwner = static function (string $username, int $exceptId = 0): ?string {
        $stmt = db()->prepare('SELECT name FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $stmt->execute([$username, $exceptId]);
        $owner = $stmt->fetchColumn();
        return $owner === false ? null : (string) $owner;
    };

    if ($action === 'create') {
        [$f, $error] = validate_staff_input($_POST);
        $employeeNo = posted_text($_POST, 'employee_no');
        $username = $employeeNo === '' ? generate_staff_username() : normalize_staff_username($employeeNo);
        if ($error === null && $username === null) {
            $error = 'Employee ID must look like WISC-000123 (or just the digits, e.g. 123).';
        }
        if ($error === null && ($owner = $usernameOwner((string) $username)) !== null) {
            $error = 'Employee ID ' . $username . ' is already used by ' . $owner . '.';
        }
        if ($error !== null) {
            $fail($error);
        }

        $sameName = db()->prepare("SELECT COUNT(*) FROM users WHERE name = ? AND role = 'staff'");
        $sameName->execute([$f['name']]);
        $password = generate_temp_password();
        db()->prepare(
            "INSERT INTO users (name, username, password_hash, role, department_id, position, email, active, must_change_password, joined_on)
             VALUES (?, ?, ?, 'staff', ?, ?, ?, 1, 1, ?)"
        )->execute([$f['name'], $username, password_hash($password, PASSWORD_DEFAULT), $f['department_id'], $f['position'], $f['email'], $f['joined_on']]);
        $newId = (int) db()->lastInsertId();
        if ($hasHired) {
            db()->prepare('UPDATE users SET hired_on = ? WHERE id = ?')->execute([$f['hired_on'], $newId]);
        }
        db()->prepare(
            "DELETE FROM attendance WHERE user_id = ? AND attendance_date = ? AND status = 'absent' AND marked_by IS NULL AND report_id IS NULL"
        )->execute([$newId, $f['joined_on']]);

        // Send credentials email via Gmail SMTP
        $loginUrl = base_url('login.php');
        $emailSent = false;
        $emailError = null;
        if (!empty($f['email'])) {
            try {
                send_employee_credentials_email($f['email'], $f['name'], $username, $password, $loginUrl);
                $emailSent = true;
            } catch (Throwable $e) {
                // Log error but don't fail the user creation
                $emailError = $e->getMessage();
                error_log('Failed to send credential email: ' . $emailError);
            }
        }

        flash(
            'success',
            'Staff created. Username (employee no.): ' . $username
            . ' · Temporary password: ' . $password
            . ' — copy both now; they must change the password on first login. First day (' . $f['joined_on'] . ') is grace.'
            . ((int) $sameName->fetchColumn() > 0 ? ' Note: another staff member already has the name ' . $f['name'] . '.' : '')
            . (!empty($f['email']) ? ($emailSent ? ' Credentials sent to ' . $f['email'] : ' Email failed: ' . ($emailError ?: 'unknown error')) : ' (No email provided)')
        );
    } elseif ($action === 'update') {
        $id = (int) posted_text($_POST, 'id');
        $curStmt = db()->prepare("SELECT username, COALESCE(joined_on, DATE(created_at)) AS joined_on FROM users WHERE id = ? AND role = 'staff' LIMIT 1");
        $curStmt->execute([$id]);
        $cur = $curStmt->fetch();
        if (!$cur) {
            $fail('Staff member not found.');
        }

        [$f, $error] = validate_staff_input($_POST, (string) $cur['joined_on']);
        $employeeNo = posted_text($_POST, 'employee_no');
        $newUsername = (string) $cur['username'];
        if ($error === null && $employeeNo !== '' && strcasecmp($employeeNo, $newUsername) !== 0) {
            $normalized = normalize_staff_username($employeeNo);
            if ($normalized === null) {
                $error = 'New login ID must be WISC-000123 (or digits). To keep the old username, leave it unchanged.';
            } elseif (($owner = $usernameOwner($normalized, $id)) !== null) {
                $error = 'Employee ID ' . $normalized . ' is already used by ' . $owner . '.';
            } else {
                $newUsername = $normalized;
            }
        }
        $password = is_scalar($_POST['password'] ?? null) ? (string) $_POST['password'] : '';
        if ($error === null && $password !== '' && !is_temp_password_format($password) && (strlen($password) < 8 || strlen($password) > 72)) {
            $error = 'New password must be 8+ characters, or 3 capital letters + 3 numbers (e.g. KMP472).';
        }
        $oldJoin = (string) $cur['joined_on'];
        if ($error === null && $f['joined_on'] > $oldJoin) {
            $kept = db()->prepare(
                'SELECT MIN(d) FROM (
                    SELECT attendance_date AS d FROM attendance WHERE user_id = ? AND attendance_date < ? AND (report_id IS NOT NULL OR marked_by IS NOT NULL)
                    UNION ALL
                    SELECT report_date FROM reports WHERE user_id = ? AND report_date < ?
                 ) x'
            );
            $kept->execute([$id, $f['joined_on'], $id, $f['joined_on']]);
            $firstKept = $kept->fetchColumn();
            if ($firstKept) {
                $error = 'This employee already has reports or HR-recorded attendance from ' . $firstKept
                    . '. Use a start date on or before ' . $firstKept . '.';
            }
        }
        if ($error !== null) {
            $fail($error);
        }

        $active = isset($_POST['active']) ? 1 : 0;
        $forceChange = isset($_POST['must_change_password']) ? 1 : 0;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                "UPDATE users SET name = ?, username = ?, department_id = ?, position = ?, email = ?, active = ?, joined_on = ? WHERE id = ? AND role = 'staff'"
            )->execute([$f['name'], $newUsername, $f['department_id'], $f['position'], $f['email'], $active, $f['joined_on'], $id]);
            if ($hasHired) {
                $pdo->prepare("UPDATE users SET hired_on = ? WHERE id = ? AND role = 'staff'")->execute([$f['hired_on'], $id]);
            }
            // Automatic Absents before the start date, or on the grace day itself, no longer apply.
            $pdo->prepare(
                "DELETE FROM attendance WHERE user_id = ? AND attendance_date <= ? AND status = 'absent' AND marked_by IS NULL AND report_id IS NULL"
            )->execute([$id, $f['joined_on']]);
            if ($password !== '') {
                $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ? AND role = 'staff'")
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $pdo->prepare("UPDATE users SET must_change_password = ? WHERE id = ? AND role = 'staff'")->execute([$forceChange, $id]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            $fail('Could not save the changes. Nothing was updated.');
        }
        $notes = [];
        if ($newUsername !== (string) $cur['username']) {
            $notes[] = 'Login username is now ' . $newUsername . '.';
        }
        if ($f['joined_on'] < $oldJoin) {
            $notes[] = 'Past working days from the new start date with no record will be marked Absent.';
        }
        flash('success', trim('Staff updated. ' . implode(' ', $notes)));
    } elseif ($action === 'reset_password') {
        $id = (int) ($_POST['id'] ?? 0);
        $temp = generate_temp_password();
        $hash = password_hash($temp, PASSWORD_DEFAULT);
        try {
            $stmt = db()->prepare(
                'UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ? AND role = \'staff\''
            );
            $stmt->execute([$hash, $id]);
            $affected = $stmt->rowCount();
        } catch (PDOException $e) {
            // must_change_password column missing until migrate_v1_4
            $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND role = \'staff\'');
            $stmt->execute([$hash, $id]);
            $affected = $stmt->rowCount();
            if ($affected > 0) {
                flash('success', 'Temporary password: ' . $temp . ' — run sql/migrate_v1_4.php to force a change on next login.');
                $temp = null;
            }
        }
        if ($temp !== null) {
            if ($affected > 0) {
                $nameStmt = db()->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
                $nameStmt->execute([$id]);
                $nm = (string) ($nameStmt->fetchColumn() ?: 'staff');
                flash('success', 'Temporary password for ' . $nm . ': ' . $temp . ' — they must change it on next login.');
            } else {
                flash('error', 'Staff member not found.');
            }
        }
    } elseif ($action === 'toggle_active') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT name, active FROM users WHERE id = ? AND role = \'staff\' LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('error', 'Staff member not found.');
        } else {
            $next = (int) $row['active'] ? 0 : 1;
            db()->prepare('UPDATE users SET active = ? WHERE id = ? AND role = \'staff\'')->execute([$next, $id]);
            flash(
                'success',
                $next
                    ? ((string) $row['name']) . ' is now active.'
                    : ((string) $row['name']) . ' has been deactivated.'
            );
        }
    } elseif ($action === 'create_director') {
        $name = clean_line(posted_text($_POST, 'name'));
        $username = posted_text($_POST, 'username');
        $position = clean_line(posted_text($_POST, 'position'));
        if ($position === '') {
            $position = 'Board of Director';
        }
        $password = generate_temp_password();

        if (($nameError = person_name_error($name)) !== null) {
            flash('error', $nameError);
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
            flash('error', 'Username must be 3–40 letters, numbers, dots, underscores, or hyphens.');
        } elseif (normalize_staff_username($username) !== null) {
            flash('error', 'Board usernames cannot look like an employee ID (WISC-… or digits only). Use something like director.santos.');
        } elseif (mb_strlen($position) > 80) {
            flash('error', 'Position must be 80 characters or fewer.');
        } elseif (($owner = $usernameOwner($username)) !== null) {
            flash('error', 'That username is already used by ' . $owner . '.');
        } else {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO users (name, username, password_hash, role, department_id, position, active, must_change_password, joined_on)
                     VALUES (?, ?, ?, \'director\', NULL, ?, 1, 1, ?)'
                );
                $stmt->execute([
                    $name,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $position,
                    today_date(),
                ]);
                flash(
                    'success',
                    'Board account created. Username: ' . $username
                    . ' · Temporary password: ' . $password
                    . ' — they must change it on first login. Monitoring only (employees, attendance, reports, overtime).'
                );
            } catch (PDOException $e) {
                $msg = strtolower($e->getMessage());
                if (str_contains($msg, 'duplicate')) {
                    flash('error', 'That username already exists.');
                } elseif (str_contains($msg, 'data truncated') || str_contains($msg, 'director')) {
                    flash('error', 'Could not create a Board account. Run sql/migrate_v1_14.php once, then try again.');
                } else {
                    flash('error', 'Could not create the Board account.');
                }
            }
        }
    } elseif ($action === 'reset_director_password') {
        $id = (int) ($_POST['id'] ?? 0);
        $temp = generate_temp_password();
        $hash = password_hash($temp, PASSWORD_DEFAULT);
        $stmt = db()->prepare(
            'UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ? AND role = \'director\''
        );
        $stmt->execute([$hash, $id]);
        if ($stmt->rowCount() > 0) {
            $nameStmt = db()->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
            $nameStmt->execute([$id]);
            $nm = (string) ($nameStmt->fetchColumn() ?: 'director');
            flash('success', 'Temporary password for ' . $nm . ': ' . $temp . ' — they must change it on next login.');
        } else {
            flash('error', 'Board account not found.');
        }
    } elseif ($action === 'toggle_director') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT name, active FROM users WHERE id = ? AND role = \'director\' LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('error', 'Board account not found.');
        } else {
            $next = (int) $row['active'] ? 0 : 1;
            db()->prepare('UPDATE users SET active = ? WHERE id = ? AND role = \'director\'')->execute([$next, $id]);
            flash(
                'success',
                $next
                    ? ((string) $row['name']) . ' can sign in again.'
                    : ((string) $row['name']) . ' has been deactivated.'
            );
        }
    }

    $redir = 'manager/users.php';
    $qs = http_build_query(array_filter([
        'q' => $q !== '' ? $q : null,
        'department_id' => $filterDept > 0 ? $filterDept : null,
        'active' => $filterActive !== 'all' ? $filterActive : null,
        'page' => (int) ($_GET['page'] ?? 0) ?: null,
    ], static fn($v) => $v !== null && $v !== ''));
    if ($qs !== '') {
        $redir .= '?' . $qs;
    }
    redirect($redir);
}

$where = ["u.role = 'staff'"];
$params = [];
[$searchSql, $searchParams] = people_search_sql($q);
if ($searchSql !== '') {
    $where[] = $searchSql;
    array_push($params, ...$searchParams);
}
if ($filterDept > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $filterDept;
}
if ($filterActive === '1' || $filterActive === '0') {
    $where[] = 'u.active = ?';
    $params[] = (int) $filterActive;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM users u WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, 10);

$listSql = "SELECT u.id, u.name, u.username, u.position, u.email, u.active, u.department_id, u.joined_on, u.must_change_password, d.name AS department_name" . ($hasHired ? ', u.hired_on' : '') . "
            FROM users u
            LEFT JOIN departments d ON d.id = u.department_id
            WHERE $whereSql
            ORDER BY u.name
            LIMIT ? OFFSET ?";
try {
    $listStmt = db()->prepare($listSql);
    $i = 1;
    foreach ($params as $p) {
        $listStmt->bindValue($i++, $p);
    }
    $listStmt->bindValue($i++, $pager['per_page'], PDO::PARAM_INT);
    $listStmt->bindValue($i, $pager['offset'], PDO::PARAM_INT);
    $listStmt->execute();
    $staff = $listStmt->fetchAll();
} catch (Throwable $e) {
    $listSql = "SELECT u.id, u.name, u.username, u.position, u.email, u.active, u.department_id, u.joined_on, d.name AS department_name
                FROM users u
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE $whereSql
                ORDER BY u.name
                LIMIT ? OFFSET ?";
    try {
        $listStmt = db()->prepare($listSql);
        $i = 1;
        foreach ($params as $p) {
            $listStmt->bindValue($i++, $p);
        }
        $listStmt->bindValue($i++, $pager['per_page'], PDO::PARAM_INT);
        $listStmt->bindValue($i, $pager['offset'], PDO::PARAM_INT);
        $listStmt->execute();
        $staff = $listStmt->fetchAll();
    } catch (Throwable $e2) {
        $listSql = "SELECT u.id, u.name, u.username, u.active, u.department_id, d.name AS department_name
                    FROM users u
                    LEFT JOIN departments d ON d.id = u.department_id
                    WHERE $whereSql
                    ORDER BY u.name
                    LIMIT ? OFFSET ?";
        $listStmt = db()->prepare($listSql);
        $i = 1;
        foreach ($params as $p) {
            $listStmt->bindValue($i++, $p);
        }
        $listStmt->bindValue($i++, $pager['per_page'], PDO::PARAM_INT);
        $listStmt->bindValue($i, $pager['offset'], PDO::PARAM_INT);
        $listStmt->execute();
        $staff = $listStmt->fetchAll();
    }
}

$queryExtra = array_filter([
    'q' => $q !== '' ? $q : null,
    'department_id' => $filterDept > 0 ? $filterDept : null,
    'active' => $filterActive !== 'all' ? $filterActive : null,
], static fn($v) => $v !== null);

$directors = [];
try {
    $directors = db()->query(
        "SELECT id, name, username, position, active
         FROM users
         WHERE role = 'director'
         ORDER BY name"
    )->fetchAll();
} catch (Throwable $e) {
    $directors = [];
}

function usr_pill(string $variant, string $text): string
{
    return '<span class="dash-pill dash-pill-' . e($variant) . '">' . e($text) . '</span>';
}

render_header('Users', $user);
$nextUsername = generate_staff_username();
?>
<div class="dash usr">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>Administration</p>
                <h1>Staff <em>accounts</em></h1>
                <p class="dash-lede">Create staff and board logins, then manage access, departments, and passwords.</p>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Staff accounts</p>
                <strong><?= (int) $total ?></strong>
                <p>Page <?= (int) ($pager['page'] ?? 1) ?> of <?= (int) ($pager['pages'] ?? 1) ?></p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>New</p>
                <h2>Create staff account</h2>
            </div>
        </div>
        <p class="rep-sub-line" style="margin-top:-.35rem">Enter the staff name and their ID badge number (<strong>WISC-000000</strong>). Leave ID blank to auto-assign <strong><?= e($nextUsername) ?></strong>. Password is generated; staff must change it on first login.</p>
        <form method="post" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="<?= e(ui_label()) ?>">Full name
                    <input class="<?= e(ui_input()) ?>" type="text" name="name" required minlength="2" maxlength="120" autocomplete="name" placeholder="e.g. Juan Dela Cruz">
                </label>
                <label class="<?= e(ui_label()) ?>">Employee ID <span class="font-normal text-muted-foreground">(username)</span>
                    <input class="<?= e(ui_input()) ?>" type="text" name="employee_no" maxlength="12" placeholder="<?= e($nextUsername) ?>" autocomplete="off">
                    <span class="usr-hint">Type the badge ID, e.g. <code>WISC-000042</code> or just <code>42</code> — saved as WISC-000042. Blank → <?= e($nextUsername) ?>.</span>
                </label>
                <label class="<?= e(ui_label()) ?>">Department
                    <select class="<?= e(ui_input()) ?>" name="department_id" required>
                        <option value="">— Choose a department —</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= (int) $dept['id'] ?>"><?= e($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="<?= e(ui_label()) ?>">Position
                    <input class="<?= e(ui_input()) ?>" type="text" name="position" placeholder="e.g. IT Staff, Welder, Foreman" maxlength="80" required>
                    <span class="usr-hint">Printed on the Advance and accomplishment forms.</span>
                </label>
                <label class="<?= e(ui_label()) ?>">Email <span class="font-normal text-muted-foreground">(optional)</span>
                    <input class="<?= e(ui_input()) ?>" type="email" name="email" placeholder="employee@example.com" maxlength="255">
                    <span class="usr-hint">Account credentials will be sent to this email automatically.</span>
                </label>
                <label class="<?= e(ui_label()) ?>">Hire date <span class="font-normal text-muted-foreground">(optional)</span>
                    <input class="<?= e(ui_input()) ?>" type="date" name="hired_on" min="1970-01-01" max="<?= e(today_date()) ?>">
                    <span class="usr-hint">When they joined the company — any year, e.g. 2024. For records only; it does not affect attendance.</span>
                </label>
                <label class="<?= e(ui_label()) ?>">DASW start date
                    <input class="<?= e(ui_input()) ?>" type="date" name="joined_on" value="<?= e(today_date()) ?>" min="<?= e(now_dt()->modify('-' . DASW_START_BACKDATE_DAYS . ' days')->format('Y-m-d')) ?>" max="<?= e(now_dt()->modify('+90 days')->format('Y-m-d')) ?>" required>
                    <span class="usr-hint">The day they start using DASW — usually today. Attendance is counted from this day (the first day is a grace day, never Absent).</span>
                </label>
            </div>
            <button class="dash-btn dash-btn-primary" type="submit">Create staff</button>
        </form>
    </section>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Board</p>
                <h2>Board of Directors</h2>
            </div>
        </div>
        <p class="rep-sub-line" style="margin-top:-.35rem">Same monitoring as HR: employees, attendance, reports, and overtime. They cannot change records, manage users, or open settings.</p>
        <form method="post" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_director">
            <div class="grid gap-4 sm:grid-cols-3">
                <label class="<?= e(ui_label()) ?>">Full name
                    <input class="<?= e(ui_input()) ?>" type="text" name="name" required minlength="2" maxlength="120" autocomplete="name">
                </label>
                <label class="<?= e(ui_label()) ?>">Username
                    <input class="<?= e(ui_input()) ?>" type="text" name="username" required maxlength="40" pattern="[A-Za-z0-9._-]{3,40}" placeholder="e.g. director.jp" autocomplete="off">
                </label>
                <label class="<?= e(ui_label()) ?>">Position
                    <input class="<?= e(ui_input()) ?>" type="text" name="position" value="Board of Director" maxlength="80">
                </label>
            </div>
            <button class="dash-btn dash-btn-primary" type="submit">Create board account</button>
        </form>
        <?php if (!$directors): ?>
            <p class="dept-empty">No board accounts yet.</p>
        <?php else: ?>
            <div class="emp-table-wrap mt-5">
                <table class="emp-table usr-director-table">
                    <thead>
                        <tr>
                            <th class="<?= e(ui_th()) ?>">Name</th>
                            <th class="<?= e(ui_th()) ?>">Username</th>
                            <th class="<?= e(ui_th()) ?>">Position</th>
                            <th class="<?= e(ui_th()) ?>">Status</th>
                            <th class="<?= e(ui_th()) ?>" style="width:1%;text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($directors as $d): ?>
                        <tr>
                            <td class="<?= e(ui_td()) ?>"><span class="usr-name"><?= e($d['name']) ?></span></td>
                            <td class="<?= e(ui_td()) ?>"><code class="usr-code"><?= e($d['username']) ?></code></td>
                            <td class="<?= e(ui_td()) ?>"><?= e((string) ($d['position'] !== '' ? $d['position'] : 'Board of Director')) ?></td>
                            <td class="<?= e(ui_td()) ?>"><?= usr_pill((int) $d['active'] === 1 ? 'ok' : 'muted', (int) $d['active'] === 1 ? 'Active' : 'Inactive') ?></td>
                            <td class="<?= e(ui_td()) ?>">
                                <div class="usr-actions">
                                    <form method="post" class="m-0 inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset_director_password">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <button class="dash-btn dash-btn-secondary" type="submit">Reset pwd</button>
                                    </form>
                                    <form method="post" class="m-0 inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_director">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <button class="dash-btn <?= (int) $d['active'] === 1 ? 'dash-btn-secondary usr-btn-danger' : 'dash-btn-primary' ?>" type="submit"><?= (int) $d['active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Directory</p>
                <h2>Existing staff</h2>
            </div>
            <span class="dash-chip"><?= count($staff) ?> shown</span>
        </div>
        <form method="get" class="usr-filters">
            <label class="<?= e(ui_label()) ?>">Search
                <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Name, employee ID, or position">
            </label>
            <label class="<?= e(ui_label()) ?>">Department
                <select class="<?= e(ui_input()) ?>" name="department_id">
                    <option value="0">All departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= (int) $dept['id'] ?>" <?= $filterDept === (int) $dept['id'] ? 'selected' : '' ?>><?= e($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Status
                <select class="<?= e(ui_input()) ?>" name="active">
                    <option value="all" <?= $filterActive === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="1" <?= $filterActive === '1' ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= $filterActive === '0' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </label>
            <div class="usr-filter-actions">
                <button class="dash-btn dash-btn-primary" type="submit">Search</button>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('manager/users.php')) ?>">Reset</a>
            </div>
        </form>

        <?php if (!$staff): ?>
            <?php
            $userFilters = ['q' => $q, 'department_id' => $filterDept, 'active' => $filterActive !== 'all' ? $filterActive : null];
            $userActive = [];
            if ($q !== '') {
                $userActive['“' . $q . '”'] = 'q';
            }
            foreach ($departments as $dept) {
                if ((int) $dept['id'] === $filterDept) {
                    $userActive[(string) $dept['name']] = 'department_id';
                }
            }
            if ($filterActive !== 'all') {
                $userActive[$filterActive === '1' ? 'active only' : 'inactive only'] = 'active';
            }
            ?>
            <?= ui_filtered_empty('staff accounts', 'manager/users.php', $userFilters, $userActive, 'Create the first staff account with the form above.') ?>
        <?php else: ?>
        <div class="emp-table-wrap">
            <table class="emp-table usr-table">
                <thead>
                    <tr>
                        <th class="<?= e(ui_th()) ?>">Name</th>
                        <th class="<?= e(ui_th()) ?>" style="width:1%;text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($staff as $s): ?>
                    <?php
                    $isActive = (int) ($s['active'] ?? 0) === 1;
                    $staffPayload = [
                        'id' => (int) $s['id'],
                        'name' => (string) $s['name'],
                        'username' => (string) $s['username'],
                        'department_id' => (string) ((int) ($s['department_id'] ?? 0) ?: ''),
                        'position' => (string) ($s['position'] ?? ''),
                        'email' => (string) ($s['email'] ?? ''),
                        'joined_on' => (string) ($s['joined_on'] ?? ''),
                        'hired_on' => (string) ($s['hired_on'] ?? ''),
                        'active' => $isActive ? '1' : '0',
                        'must_change_password' => !empty($s['must_change_password']) ? '1' : '0',
                    ];
                    ?>
                    <tr>
                        <td class="<?= e(ui_td()) ?>">
                            <span class="usr-name"><?= e($s['name']) ?></span>
                            <div class="usr-meta">
                                <code class="usr-code"><?= e($s['username']) ?></code>
                                <?php if (!empty($s['department_name'])): ?>
                                    <span>· <?= e((string) $s['department_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($s['position'])): ?>
                                    <span>· <?= e((string) $s['position']) ?></span>
                                <?php endif; ?>
                                <?= usr_pill($isActive ? 'ok' : 'muted', $isActive ? 'Active' : 'Inactive') ?>
                                <?php if (!empty($s['must_change_password'])): ?>
                                    <?= usr_pill('warn', 'Must change pwd') ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="<?= e(ui_td()) ?>">
                            <div class="usr-actions">
                                <button
                                    type="button"
                                    class="dash-btn dash-btn-secondary"
                                    data-edit-staff="<?= e(json_encode($staffPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"
                                >Edit</button>
                                <form method="post" class="m-0 inline" onsubmit="return confirm('Reset to a temporary password? They must change it on next login.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <button class="dash-btn dash-btn-secondary" type="submit">Reset</button>
                                </form>
                                <form method="post" class="m-0 inline" onsubmit="return confirm(<?= $isActive ? "'Deactivate this staff member? They will not be able to sign in.'" : "'Reactivate this staff member?'" ?>);">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <button class="dash-btn <?= $isActive ? 'dash-btn-secondary usr-btn-danger' : 'dash-btn-primary' ?>" type="submit">
                                        <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?php render_pagination('manager/users.php', $pager, $queryExtra, 'Users pagination'); ?>
    </section>
</div>

<div id="staff-edit-modal" class="fixed inset-0 z-[110] hidden" role="dialog" aria-modal="true" aria-labelledby="staff-edit-title" hidden>
    <div class="absolute inset-0 bg-foreground/50 backdrop-blur-[2px]" data-staff-edit-close aria-hidden="true"></div>
    <div class="absolute inset-0 flex items-end justify-center p-4 sm:items-center">
        <div class="relative z-10 flex w-full max-w-lg max-h-[min(92dvh,40rem)] flex-col overflow-hidden rounded-lg border border-border bg-card text-card-foreground shadow-soft">
            <div class="shrink-0 border-b border-border px-5 py-4">
                <h2 id="staff-edit-title" class="text-lg font-semibold tracking-tight text-foreground">Edit staff</h2>
                <p class="mt-1 text-sm text-muted-foreground">Update name, login ID, department, and account options.</p>
            </div>
            <form method="post" id="staff-edit-form" class="flex min-h-0 flex-1 flex-col">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit-staff-id" value="">
                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                    <label class="<?= e(ui_label()) ?>">Name
                        <input class="<?= e(ui_input()) ?>" type="text" name="name" id="edit-staff-name" required minlength="2" maxlength="120">
                    </label>
                    <label class="<?= e(ui_label()) ?>">Employee ID <span class="font-normal text-muted-foreground">(username)</span>
                        <input class="<?= e(ui_input()) ?>" type="text" name="employee_no" id="edit-staff-username" maxlength="12" required>
                        <span class="usr-hint">Badge format <code class="text-foreground">WISC-000000</code>. Old usernames still work until changed.</span>
                    </label>
                    <label class="<?= e(ui_label()) ?>">Department
                        <select class="<?= e(ui_input()) ?>" name="department_id" id="edit-staff-department" required>
                            <option value="">— Choose a department —</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= (int) $dept['id'] ?>"><?= e($dept['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="<?= e(ui_label()) ?>">Position
                        <input class="<?= e(ui_input()) ?>" type="text" name="position" id="edit-staff-position" placeholder="e.g. IT Staff" maxlength="80" required>
                    </label>
                    <label class="<?= e(ui_label()) ?>">Email <span class="font-normal text-muted-foreground">(optional)</span>
                        <input class="<?= e(ui_input()) ?>" type="email" name="email" id="edit-staff-email" placeholder="employee@example.com" maxlength="255">
                        <span class="usr-hint">Update to send credential emails.</span>
                    </label>
                    <label class="<?= e(ui_label()) ?>">Hire date <span class="font-normal text-muted-foreground">(optional)</span>
                        <input class="<?= e(ui_input()) ?>" type="date" name="hired_on" id="edit-staff-hired" min="1970-01-01" max="<?= e(today_date()) ?>">
                        <span class="usr-hint">Company hire date, any year. Records only.</span>
                    </label>
                    <label class="<?= e(ui_label()) ?>">DASW start date
                        <input class="<?= e(ui_input()) ?>" type="date" name="joined_on" id="edit-staff-joined" max="<?= e(now_dt()->modify('+90 days')->format('Y-m-d')) ?>" required>
                        <span class="usr-hint">Attendance counts from this day. A new date cannot be more than <?= DASW_START_BACKDATE_DAYS ?> days back.</span>
                    </label>
                    <label class="<?= e(ui_label()) ?> flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="active" id="edit-staff-active" class="h-4 w-4 rounded border-input text-primary focus:ring-ring" value="1">
                        Active
                    </label>
                    <label class="<?= e(ui_label()) ?>">New password
                        <input class="<?= e(ui_input()) ?>" type="password" name="password" id="edit-staff-password" placeholder="Leave blank to keep" minlength="6" maxlength="72" autocomplete="new-password">
                    </label>
                    <label class="<?= e(ui_label()) ?> flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="must_change_password" id="edit-staff-must-change" value="1" class="h-4 w-4 rounded border-input text-primary focus:ring-ring">
                        Force change on next login
                    </label>
                </div>
                <div class="mt-auto flex shrink-0 flex-col-reverse gap-2 border-t border-border bg-card px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" class="dash-btn dash-btn-secondary w-full sm:w-auto" data-staff-edit-close>Cancel</button>
                    <button type="submit" class="dash-btn dash-btn-primary w-full sm:w-auto">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('staff-edit-modal');
    if (!modal) return;
    var form = document.getElementById('staff-edit-form');
    var openBtn = null;

    function openModal(data, trigger) {
        openBtn = trigger || null;
        document.getElementById('edit-staff-id').value = data.id || '';
        document.getElementById('edit-staff-name').value = data.name || '';
        document.getElementById('edit-staff-username').value = data.username || '';
        document.getElementById('edit-staff-department').value = data.department_id || '';
        document.getElementById('edit-staff-position').value = data.position || '';
        document.getElementById('edit-staff-email').value = data.email || '';
        document.getElementById('edit-staff-joined').value = data.joined_on || '';
        document.getElementById('edit-staff-hired').value = data.hired_on || '';
        document.getElementById('edit-staff-active').checked = data.active === '1';
        document.getElementById('edit-staff-must-change').checked = data.must_change_password === '1';
        document.getElementById('edit-staff-password').value = '';
        modal.hidden = false;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        document.getElementById('edit-staff-name').focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.hidden = true;
        document.body.classList.remove('overflow-hidden');
        if (openBtn) openBtn.focus();
    }

    document.querySelectorAll('[data-edit-staff]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var raw = btn.getAttribute('data-edit-staff');
            if (!raw) return;
            try {
                openModal(JSON.parse(raw), btn);
            } catch (err) {
                console.error(err);
            }
        });
    });

    modal.querySelectorAll('[data-staff-edit-close]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
})();
</script>
<?php render_footer(); ?>
