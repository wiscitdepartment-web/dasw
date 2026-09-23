<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

$q = trim((string) ($_GET['q'] ?? ''));
$filterDept = (int) ($_GET['department_id'] ?? 0);
$filterActive = (string) ($_GET['active'] ?? 'all');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $departmentId = (int) ($_POST['department_id'] ?? 0) ?: null;
        $position = trim((string) ($_POST['position'] ?? ''));
        $mustChange = isset($_POST['must_change_password']) ? 1 : 0;
        $joinedOn = (string) ($_POST['joined_on'] ?? today_date());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $joinedOn)) {
            $joinedOn = today_date();
        }

        if ($name === '' || $username === '' || $password === '') {
            flash('error', 'Name, username, and password are required.');
        } elseif (strlen($password) < 8) {
            flash('error', 'Password must be at least 8 characters.');
        } else {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO users (name, username, password_hash, role, department_id, position, active, must_change_password, joined_on)
                     VALUES (?, ?, ?, \'staff\', ?, ?, 1, ?, ?)'
                );
                $stmt->execute([
                    $name,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $departmentId,
                    $position,
                    $mustChange,
                    $joinedOn,
                ]);
                $newId = (int) db()->lastInsertId();
                db()->prepare(
                    "DELETE FROM attendance
                     WHERE user_id = ? AND attendance_date = ? AND status = 'absent'"
                )->execute([$newId, $joinedOn]);
                flash('success', 'Staff created. First day (' . $joinedOn . ') is grace — not auto-absent; can submit after deadlines until midnight.');
            } catch (PDOException $e) {
                try {
                    $stmt = db()->prepare(
                        'INSERT INTO users (name, username, password_hash, role, department_id, active, joined_on)
                         VALUES (?, ?, ?, \'staff\', ?, 1, ?)'
                    );
                    $stmt->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $departmentId, $joinedOn]);
                    flash('error', 'Staff created, but run sql/migrate_v1_4.php for password-change force flag.');
                } catch (PDOException $e2) {
                    try {
                        $stmt = db()->prepare(
                            'INSERT INTO users (name, username, password_hash, role, department_id, active)
                             VALUES (?, ?, ?, \'staff\', ?, 1)'
                        );
                        $stmt->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $departmentId]);
                        flash('error', 'Staff created. Run sql/migrate_v1_3.php and migrate_v1_4.php.');
                    } catch (PDOException $e3) {
                        flash('error', 'Username already exists.');
                    }
                }
            }
        }
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $departmentId = (int) ($_POST['department_id'] ?? 0) ?: null;
        $position = trim((string) ($_POST['position'] ?? ''));
        $active = isset($_POST['active']) ? 1 : 0;
        $password = (string) ($_POST['password'] ?? '');
        $forceChange = isset($_POST['must_change_password']) ? 1 : 0;
        $joinedOn = (string) ($_POST['joined_on'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $joinedOn)) {
            $joinedOn = '';
        }

        try {
            if ($joinedOn !== '') {
                $stmt = db()->prepare(
                    'UPDATE users SET name = ?, department_id = ?, position = ?, active = ?, joined_on = ? WHERE id = ? AND role = \'staff\''
                );
                $stmt->execute([$name, $departmentId, $position, $active, $joinedOn, $id]);
            } else {
                $stmt = db()->prepare(
                    'UPDATE users SET name = ?, department_id = ?, position = ?, active = ? WHERE id = ? AND role = \'staff\''
                );
                $stmt->execute([$name, $departmentId, $position, $active, $id]);
            }
        } catch (PDOException $e) {
            try {
                if ($joinedOn !== '') {
                    $stmt = db()->prepare(
                        'UPDATE users SET name = ?, department_id = ?, active = ?, joined_on = ? WHERE id = ? AND role = \'staff\''
                    );
                    $stmt->execute([$name, $departmentId, $active, $joinedOn, $id]);
                } else {
                    $stmt = db()->prepare(
                        'UPDATE users SET name = ?, department_id = ?, active = ? WHERE id = ? AND role = \'staff\''
                    );
                    $stmt->execute([$name, $departmentId, $active, $id]);
                }
            } catch (PDOException $e2) {
                $stmt = db()->prepare(
                    'UPDATE users SET name = ?, department_id = ?, active = ? WHERE id = ? AND role = \'staff\''
                );
                $stmt->execute([$name, $departmentId, $active, $id]);
            }
        }

        if ($password !== '') {
            if (strlen($password) < 8) {
                flash('error', 'New password must be at least 8 characters.');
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
            try {
                $pwd = db()->prepare(
                    'UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ? AND role = \'staff\''
                );
                $pwd->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            } catch (PDOException $e) {
                $pwd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND role = \'staff\'');
                $pwd->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
        } else {
            try {
                $flag = db()->prepare(
                    'UPDATE users SET must_change_password = ? WHERE id = ? AND role = \'staff\''
                );
                $flag->execute([$forceChange, $id]);
            } catch (PDOException $e) {
                // column may be missing until migrate_v1_4
            }
        }
        flash('success', 'Staff updated.');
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
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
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

$listSql = "SELECT u.id, u.name, u.username, u.position, u.active, u.department_id, u.joined_on, u.must_change_password, d.name AS department_name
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
    $listSql = "SELECT u.id, u.name, u.username, u.active, u.department_id, u.joined_on, d.name AS department_name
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

render_header('Users', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Staff accounts</h1>
    <p class="mt-1 text-sm text-slate-500">Manager assigns each staff member to a department. First day = grace (not auto-absent; can submit after 5pm until midnight).</p>
    <form method="post" class="mt-5 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="<?= e(ui_label()) ?>">Full name
                <input class="<?= e(ui_input()) ?>" type="text" name="name" required>
            </label>
            <label class="<?= e(ui_label()) ?>">Username
                <input class="<?= e(ui_input()) ?>" type="text" name="username" required>
            </label>
            <label class="<?= e(ui_label()) ?>">Password
                <input class="<?= e(ui_input()) ?>" type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            <label class="<?= e(ui_label()) ?>">Department
                <select class="<?= e(ui_input()) ?>" name="department_id">
                    <option value="">— Unassigned —</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= (int) $dept['id'] ?>"><?= e($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Position
                <input class="<?= e(ui_input()) ?>" type="text" name="position" placeholder="e.g. Welder, Foreman, Encoder" maxlength="80">
                <span class="mt-1 block text-xs font-normal text-slate-500">Printed on the POSITION line of the QF-HR-061 form. Blank = "Staff".</span>
            </label>
            <label class="<?= e(ui_label()) ?>">Start / join date
                <input class="<?= e(ui_input()) ?>" type="date" name="joined_on" value="<?= e(today_date()) ?>" required>
                <span class="mt-1 block text-xs font-normal text-slate-500">Grace day — not counted Absent; Advance &amp; Daily SOW open until midnight.</span>
            </label>
            <label class="<?= e(ui_label()) ?> flex items-center gap-2 pt-6 font-semibold sm:col-span-2">
                <input type="checkbox" name="must_change_password" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" checked>
                Must change password on first login
            </label>
        </div>
        <button class="<?= e(ui_btn()) ?>" type="submit">Create staff</button>
    </form>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="mb-4 text-lg font-bold text-slate-900">Existing staff</h2>
    <form method="get" class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
        <label class="<?= e(ui_label()) ?>">Search
            <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" placeholder="Name or username">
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
        <button class="<?= e(ui_btn()) ?>" type="submit">Search</button>
    </form>

    <?php if (!$staff): ?>
        <p class="text-sm text-slate-500">No staff found.<?= $q !== '' || $filterDept > 0 ? ' Try clearing filters.' : ' Create one above.' ?></p>
    <?php endif; ?>
    <div class="space-y-3">
        <?php foreach ($staff as $s): ?>
            <form method="post" class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <label class="<?= e(ui_label()) ?>">Name
                    <input class="<?= e(ui_input()) ?>" type="text" name="name" value="<?= e($s['name']) ?>" required>
                </label>
                <label class="<?= e(ui_label()) ?>">Username
                    <input class="<?= e(ui_input()) ?> bg-slate-100" type="text" value="<?= e($s['username']) ?>" disabled>
                </label>
                <label class="<?= e(ui_label()) ?>">Department
                    <select class="<?= e(ui_input()) ?>" name="department_id">
                        <option value="">— Unassigned —</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= (int) $dept['id'] ?>" <?= (int) $s['department_id'] === (int) $dept['id'] ? 'selected' : '' ?>>
                                <?= e($dept['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="<?= e(ui_label()) ?>">Position
                    <input class="<?= e(ui_input()) ?>" type="text" name="position" value="<?= e((string) ($s['position'] ?? '')) ?>" placeholder="Blank = Staff" maxlength="80">
                </label>
                <label class="<?= e(ui_label()) ?>">Join date
                    <input class="<?= e(ui_input()) ?>" type="date" name="joined_on" value="<?= e((string) ($s['joined_on'] ?? '')) ?>">
                </label>
                <label class="<?= e(ui_label()) ?> flex items-center gap-2 pt-6 font-semibold">
                    <input type="checkbox" name="active" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" <?= (int) $s['active'] ? 'checked' : '' ?>>
                    Active
                </label>
                <label class="<?= e(ui_label()) ?>">New password
                    <input class="<?= e(ui_input()) ?>" type="password" name="password" placeholder="Leave blank to keep" minlength="8" autocomplete="new-password">
                </label>
                <label class="<?= e(ui_label()) ?> flex items-center gap-2 pt-6 font-semibold sm:col-span-2">
                    <input type="checkbox" name="must_change_password" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" <?= !empty($s['must_change_password']) ? 'checked' : '' ?>>
                    Force change on next login
                    <?php if (!empty($s['must_change_password'])): ?>
                        <span class="text-xs font-normal text-amber-700">(pending)</span>
                    <?php endif; ?>
                </label>
                <div class="flex flex-wrap items-end gap-2">
                    <button class="<?= e(ui_btn('secondary')) ?>" type="submit" name="action" value="update">Save</button>
                    <button class="<?= e(ui_btn('danger')) ?>" type="submit" name="action" value="reset_password"
                            onclick="return confirm('Reset to a temporary password? The staff member must change it on next login.');">Reset pwd</button>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
    <?php render_pagination('manager/users.php', $pager, $queryExtra, 'Users pagination'); ?>
</section>
<?php render_footer(); ?>
