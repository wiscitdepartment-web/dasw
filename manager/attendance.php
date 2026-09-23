<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
$date = request_date('date');
[$exportFrom, $exportTo] = request_date_range(31);
$departmentId = (int) ($_GET['department_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');
$today = today_date();
$statusLabels = attendance_status_labels();

// From/To default to board date when not sent (export week pack)
if (!isset($_GET['from']) && !isset($_GET['to'])) {
    $exportFrom = $date;
    $exportTo = $date;
}

ensure_absent_for_date($date);

// Manager override: set / reset one staff member's attendance state
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user_id'])) {
    $editUserId = (int) $_POST['edit_user_id'];
    $editDate = (string) ($_POST['edit_date'] ?? $date);
    $editStatus = (string) ($_POST['edit_status'] ?? '');
    $editNote = trim((string) ($_POST['edit_note'] ?? ''));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $editDate) || $editDate > $today) {
        flash('error', 'Cannot edit attendance for a future date.');
    } else {
        $target = db()->prepare('SELECT id, name FROM users WHERE id = ? AND role = \'staff\' AND active = 1 LIMIT 1');
        $target->execute([$editUserId]);
        $targetUser = $target->fetch();
        if (!$targetUser) {
            flash('error', 'Staff member not found.');
        } elseif ($editStatus === 'reset') {
            clear_attendance_status($editUserId, $editDate);
            flash('success', 'Attendance reset to pending for ' . $targetUser['name'] . ' (' . $editDate . ').');
        } elseif (!isset($statusLabels[$editStatus])) {
            flash('error', 'Unknown attendance state.');
        } else {
            $existing = db()->prepare('SELECT report_id FROM attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
            $existing->execute([$editUserId, $editDate]);
            $reportId = $existing->fetchColumn();
            if ($reportId) {
                flash('error', 'Present via Advance submission — use the late-request flow to change this day.');
            } else {
                set_attendance_status($editUserId, $editDate, $editStatus, (int) $user['id'], $editNote, now_dt());
                flash('success', 'Attendance for ' . $targetUser['name'] . ' (' . $editDate . ') set to ' . $statusLabels[$editStatus] . '.');
            }
        }
    }

    $back = array_filter([
        'date' => $date,
        'department_id' => $departmentId > 0 ? $departmentId : null,
        'q' => $q !== '' ? $q : null,
        'status' => $statusFilter !== 'all' ? $statusFilter : null,
    ], static fn($v) => $v !== null);
    redirect('manager/attendance.php' . ($back ? '?' . http_build_query($back) : ''));
}

// Overtime / undertime flags (independent of attendance status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['flag_user_id'])) {
    $flagUserId = (int) $_POST['flag_user_id'];
    $flagDate = (string) ($_POST['flag_date'] ?? $date);
    $overtime = isset($_POST['flag_overtime']);
    $undertime = isset($_POST['flag_undertime']);
    $flagNote = trim((string) ($_POST['flag_note'] ?? ''));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $flagDate) || $flagDate > $today) {
        flash('error', 'Cannot set flags for a future date.');
    } else {
        $target = db()->prepare('SELECT id, name FROM users WHERE id = ? AND role = \'staff\' AND active = 1 LIMIT 1');
        $target->execute([$flagUserId]);
        $targetUser = $target->fetch();
        if (!$targetUser) {
            flash('error', 'Staff member not found.');
        } else {
            set_overtime_flag($flagUserId, $flagDate, $overtime, $undertime, (int) $user['id'], $flagNote !== '' ? $flagNote : null, now_dt());
            $label = [];
            if ($overtime) {
                $label[] = 'Overtime';
            }
            if ($undertime) {
                $label[] = 'Undertime';
            }
            $label = $label ? implode(' + ', $label) : 'no flags';
            flash('success', 'Flags for ' . $targetUser['name'] . ' (' . $flagDate . ') set to ' . $label . '.');
        }
    }

    $back = array_filter([
        'date' => $date,
        'department_id' => $departmentId > 0 ? $departmentId : null,
        'q' => $q !== '' ? $q : null,
        'status' => $statusFilter !== 'all' ? $statusFilter : null,
    ], static fn($v) => $v !== null);
    redirect('manager/attendance.php' . ($back ? '?' . http_build_query($back) : ''));
}

$editUserId = (int) ($_GET['edit'] ?? 0);
$editTarget = null;
if ($editUserId > 0 && $date <= $today) {
    $stmt = db()->prepare(
        'SELECT u.id, u.name, a.status AS att_status, a.note AS att_note, a.report_id
         FROM users u
         LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
         WHERE u.id = ? AND u.role = \'staff\' AND u.active = 1
         LIMIT 1'
    );
    $stmt->execute([$date, $editUserId]);
    $editTarget = $stmt->fetch() ?: null;
}

$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

$where = ["u.role = 'staff'", 'u.active = 1'];
$params = [$date, $date, $date];
if ($departmentId > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $departmentId;
}
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($statusFilter === 'pending') {
    $where[] = 'a.status IS NULL';
} elseif (isset($statusLabels[$statusFilter])) {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
}

$whereSql = implode(' AND ', $where);

$countSql = "SELECT COUNT(*)
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
             LEFT JOIN reports ra ON ra.user_id = u.id AND ra.report_date = ? AND ra.type = 'advance'
             LEFT JOIN reports rx ON rx.user_id = u.id AND rx.report_date = ? AND rx.type = 'actual'
             WHERE $whereSql";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, 15);

// Totals for filtered set (ignore status filter so cards stay meaningful)
$statWhere = ["u.role = 'staff'", 'u.active = 1'];
$statParams = [$date];
if ($departmentId > 0) {
    $statWhere[] = 'u.department_id = ?';
    $statParams[] = $departmentId;
}
if ($q !== '') {
    $statWhere[] = '(u.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    $statParams[] = $like;
    $statParams[] = $like;
}
$statWhereSql = implode(' AND ', $statWhere);
$statSql = "SELECT
              SUM(CASE WHEN a.status = 'present' THEN 1
                       WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END) AS present_c,
              SUM(CASE WHEN a.status = 'absent' THEN 1
                       WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END) AS absent_c,
              SUM(CASE WHEN a.status IN ('leave', 'sick') THEN 1 ELSE 0 END) AS excused_c,
              SUM(CASE WHEN a.status IS NULL THEN 1 ELSE 0 END) AS pending_c
            FROM users u
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
            WHERE $statWhereSql";
$statStmt = db()->prepare($statSql);
$statStmt->execute($statParams);
$stats = $statStmt->fetch() ?: ['present_c' => 0, 'absent_c' => 0, 'excused_c' => 0, 'pending_c' => 0];
$present = (float) $stats['present_c'];
$absent = (float) $stats['absent_c'];
$excused = (int) $stats['excused_c'];
$pending = (int) $stats['pending_c'];
$fmtHalf = static fn(float $n): string => (floor($n) === $n) ? (string) (int) $n : rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');

$listSql = "SELECT u.id, u.name, d.name AS department_name,
                   a.status AS attendance_status, a.marked_at, a.note AS attendance_note, a.report_id,
                   ra.submitted_at AS advance_at,
                   rx.submitted_at AS actual_at
            FROM users u
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
            LEFT JOIN reports ra ON ra.user_id = u.id AND ra.report_date = ? AND ra.type = 'advance'
            LEFT JOIN reports rx ON rx.user_id = u.id AND rx.report_date = ? AND rx.type = 'actual'
            WHERE $whereSql
            ORDER BY d.name IS NULL, d.name, u.name
            LIMIT ? OFFSET ?";
$listStmt = db()->prepare($listSql);
$i = 1;
foreach ($params as $p) {
    $listStmt->bindValue($i++, $p);
}
$listStmt->bindValue($i++, $pager['per_page'], PDO::PARAM_INT);
$listStmt->bindValue($i, $pager['offset'], PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

// Batch-fetch overtime/undertime flags for today's board
$flagMap = [];
if ($rows) {
    $ids = array_map(static fn($r) => (int) $r['id'], $rows);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    try {
        $fStmt = db()->prepare(
            "SELECT user_id, overtime, undertime, note FROM attendance_days
             WHERE attendance_date = ? AND user_id IN ($ph)"
        );
        $fStmt->execute(array_merge([$date], $ids));
        foreach ($fStmt->fetchAll() as $fr) {
            $flagMap[(int) $fr['user_id']] = [
                'overtime' => (bool) $fr['overtime'],
                'undertime' => (bool) $fr['undertime'],
                'note' => $fr['note'] !== null ? (string) $fr['note'] : null,
            ];
        }
    } catch (Throwable $e) {
        // table may be missing until migrate_v1_8; ignore
    }
}

$queryExtra = array_filter([
    'date' => $date,
    'from' => $exportFrom !== $date || $exportTo !== $date ? $exportFrom : null,
    'to' => $exportFrom !== $date || $exportTo !== $date ? $exportTo : null,
    'department_id' => $departmentId > 0 ? $departmentId : null,
    'q' => $q !== '' ? $q : null,
    'status' => $statusFilter !== 'all' ? $statusFilter : null,
], static fn($v) => $v !== null);

$exportQs = http_build_query(array_filter([
    'from' => $exportFrom,
    'to' => $exportTo,
    'department_id' => $departmentId > 0 ? $departmentId : null,
], static fn($v) => $v !== null && $v !== '' && $v !== 0));

render_header('Attendance', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Attendance board</h1>
    <p class="mt-1 text-sm text-slate-500">Present = Advance submitted before deadline. Export can cover a date range (max 31 days).</p>
    <form method="get" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 xl:items-end">
        <label class="<?= e(ui_label()) ?>">Board date
            <input class="<?= e(ui_input()) ?>" type="date" name="date" value="<?= e($date) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">Export from
            <input class="<?= e(ui_input()) ?>" type="date" name="from" value="<?= e($exportFrom) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">Export to
            <input class="<?= e(ui_input()) ?>" type="date" name="to" value="<?= e($exportTo) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">Department
            <select class="<?= e(ui_input()) ?>" name="department_id">
                <option value="0">All departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= (int) $dept['id'] ?>" <?= $departmentId === (int) $dept['id'] ? 'selected' : '' ?>>
                        <?= e($dept['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="<?= e(ui_label()) ?>">Search
            <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" placeholder="Staff name">
        </label>
        <label class="<?= e(ui_label()) ?>">Status
            <select class="<?= e(ui_input()) ?>" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
            </select>
        </label>
        <div class="grid grid-cols-2 gap-2 xl:col-span-6 sm:max-w-xs">
            <button class="<?= e(ui_btn()) ?>" type="submit">Filter</button>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/export.php?' . $exportQs)) ?>">Export CSV</a>
        </div>
    </form>
    <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-3 sm:p-4">
            <div class="text-[10px] font-semibold uppercase text-blue-700 sm:text-xs">Present</div>
            <div class="mt-1 text-xl font-bold text-blue-900 sm:text-2xl"><?= e($fmtHalf($present)) ?></div>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 sm:p-4">
            <div class="text-[10px] font-semibold uppercase text-rose-700 sm:text-xs">Absent</div>
            <div class="mt-1 text-xl font-bold text-rose-900 sm:text-2xl"><?= e($fmtHalf($absent)) ?></div>
        </div>
        <div class="rounded-xl border border-violet-200 bg-violet-50 p-3 sm:p-4">
            <div class="text-[10px] font-semibold uppercase text-violet-700 sm:text-xs">Leave / Sick</div>
            <div class="mt-1 text-xl font-bold text-violet-900 sm:text-2xl"><?= $excused ?></div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 sm:p-4">
            <div class="text-[10px] font-semibold uppercase text-amber-700 sm:text-xs">Pending</div>
            <div class="mt-1 text-xl font-bold text-amber-900 sm:text-2xl"><?= $pending ?></div>
        </div>
    </div>
</section>
<?php if ($editTarget): ?>
<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-bold text-slate-900">Edit attendance — <?= e($editTarget['name']) ?> · <?= e($date) ?></h2>
    <?php if ($editTarget['report_id']): ?>
        <p class="mt-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            This day is <strong>Present</strong> because an Advance report was submitted. To change it, reject the
            staff member's late request or handle it outside the system — the submission-derived record stays as the source of truth.
        </p>
    <?php else: ?>
        <form method="post" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="edit_user_id" value="<?= (int) $editTarget['id'] ?>">
            <input type="hidden" name="edit_date" value="<?= e($date) ?>">
            <label class="<?= e(ui_label()) ?>">Status
                <select class="<?= e(ui_input()) ?>" name="edit_status">
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $editTarget['att_status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                    <option value="reset" <?= $editTarget['att_status'] === null || $editTarget['att_status'] === '' ? 'selected' : '' ?>>Reset to pending</option>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?> sm:col-span-2 lg:col-span-3">Reason (optional, max 200 chars)
                <input class="<?= e(ui_input()) ?>" type="text" name="edit_note" maxlength="200"
                       value="<?= e((string) ($editTarget['att_note'] ?? '')) ?>"
                       placeholder="e.g. Filed leave yesterday, approved by HR">
            </label>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
                <button class="<?= e(ui_btn()) ?>" type="submit">Save</button>
                <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/attendance.php?date=' . urlencode($date))) ?>">Cancel</a>
            </div>
        </form>
    <?php endif; ?>
    <?php
    $editFlags = fetch_attendance_day_flags((int) $editTarget['id'], $date);
    ?>
    <form method="post" class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <?= csrf_field() ?>
        <input type="hidden" name="flag_user_id" value="<?= (int) $editTarget['id'] ?>">
        <input type="hidden" name="flag_date" value="<?= e($date) ?>">
        <div class="flex flex-wrap items-center gap-4">
            <span class="text-sm font-semibold text-slate-700">Overtime / undertime flags:</span>
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="flag_overtime" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" <?= !empty($editFlags['overtime']) ? 'checked' : '' ?>>
                Overtime
            </label>
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="flag_undertime" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" <?= !empty($editFlags['undertime']) ? 'checked' : '' ?>>
                Undertime
            </label>
            <label class="min-w-[180px] flex-1">
                <span class="sr-only">Flag note</span>
                <input class="<?= e(ui_input()) ?>" type="text" name="flag_note" maxlength="200"
                       value="<?= e((string) ($editFlags['note'] ?? '')) ?>"
                       placeholder="Flag note (optional)">
            </label>
            <button class="<?= e(ui_btn('secondary')) ?>" type="submit">Save flags</button>
        </div>
    </form>
</section>
<?php endif; ?>
<section class="<?= e(ui_panel()) ?>">
    <div class="space-y-3 md:hidden">
        <?php if (!$rows): ?>
            <p class="text-sm text-slate-500">No staff found.</p>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-900"><?= e($row['name']) ?></div>
                        <div class="text-xs text-slate-500"><?= e($row['department_name'] ?? '—') ?></div>
                    </div>
                    <?php if ($row['attendance_status']): ?>
                        <?= ui_pill($row['attendance_status'], $statusLabels[$row['attendance_status']] ?? $row['attendance_status']) ?>
                    <?php else: ?>
                        <?= ui_pill('due', 'pending') ?>
                    <?php endif; ?>
                </div>
                <?php if ($row['attendance_note']): ?>
                    <p class="mt-1 text-xs italic text-slate-500"><?= e($row['attendance_note']) ?></p>
                <?php endif; ?>
                <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                    <div><span class="text-xs text-slate-500">Advance</span><div class="font-medium"><?= e($row['advance_at'] ? substr((string) $row['advance_at'], 11, 5) : '—') ?></div></div>
                    <div><span class="text-xs text-slate-500">Daily SOW</span><div class="font-medium"><?= e($row['actual_at'] ? substr((string) $row['actual_at'], 11, 5) : '—') ?></div></div>
                </div>
                <div class="mt-3 flex items-center gap-4">
                    <a class="inline-flex min-h-[40px] items-center font-semibold text-blue-700" href="<?= e(base_url('manager/matches.php?date=' . urlencode($date) . '&user_id=' . (int) $row['id'])) ?>">View match →</a>
                    <?php if (!$row['report_id'] && $date <= $today): ?>
                        <a class="inline-flex min-h-[40px] items-center font-semibold text-slate-600" href="<?= e(base_url('manager/attendance.php?' . http_build_query(array_filter(['date' => $date, 'edit' => (int) $row['id'], 'department_id' => $departmentId > 0 ? $departmentId : null, 'q' => $q !== '' ? $q : null, 'status' => $statusFilter !== 'all' ? $statusFilter : null], static fn($v) => $v !== null)))) ?>">Edit</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
        <table class="w-full min-w-[800px] border-collapse">
            <thead>
                <tr>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Staff</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Department</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Attendance</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Advance</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Daily SOW</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0"></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td class="<?= e(ui_td()) ?> text-slate-400" colspan="6">No staff found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr class="odd:bg-white even:bg-slate-50/60">
                    <td class="<?= e(ui_td()) ?> font-medium"><?= e($row['name']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= e($row['department_name'] ?? '—') ?></td>
                    <td class="<?= e(ui_td()) ?>">
                        <?php if ($row['attendance_status']): ?>
                            <?= ui_pill($row['attendance_status'], $statusLabels[$row['attendance_status']] ?? $row['attendance_status']) ?>
                            <?php if ($row['attendance_note']): ?>
                                <div class="mt-1 max-w-[180px] truncate text-xs italic text-slate-500" title="<?= e($row['attendance_note']) ?>"><?= e($row['attendance_note']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <?= ui_pill('due', 'pending') ?>
                        <?php endif; ?>
                    </td>
                    <td class="<?= e(ui_td()) ?>"><?= e($row['advance_at'] ? substr((string) $row['advance_at'], 11, 5) : '—') ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= e($row['actual_at'] ? substr((string) $row['actual_at'], 11, 5) : '—') ?></td>
                    <td class="<?= e(ui_td()) ?>">
                        <a class="font-semibold text-blue-700 hover:text-blue-900" href="<?= e(base_url('manager/matches.php?date=' . urlencode($date) . '&user_id=' . (int) $row['id'])) ?>">Match</a>
                        <?php if (!$row['report_id'] && $date <= $today): ?>
                            · <a class="font-semibold text-slate-600 hover:text-slate-900" href="<?= e(base_url('manager/attendance.php?' . http_build_query(array_filter(['date' => $date, 'edit' => (int) $row['id'], 'department_id' => $departmentId > 0 ? $departmentId : null, 'q' => $q !== '' ? $q : null, 'status' => $statusFilter !== 'all' ? $statusFilter : null], static fn($v) => $v !== null)))) ?>">Edit</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination('manager/attendance.php', $pager, $queryExtra, 'Attendance pagination'); ?>
</section>
<?php render_footer(); ?>
