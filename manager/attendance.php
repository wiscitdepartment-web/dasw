<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_monitor();
$canEditAttendance = is_manager($user);
$date = request_date('date');
[$exportFrom, $exportTo] = request_date_range(31);
$departmentId = department_filter();
$q = search_query();
$statusFilter = (string) ($_GET['status'] ?? 'all');
$today = today_date();
$statusLabels = attendance_status_labels();
if ($statusFilter !== 'all' && $statusFilter !== 'pending' && !isset($statusLabels[$statusFilter])) {
    $statusFilter = 'all';
}

// From/To default to board date when not sent (export week pack)
if (!isset($_GET['from']) && !isset($_GET['to'])) {
    $exportFrom = $date;
    $exportTo = $date;
}

ensure_absent_backfill();
ensure_absent_for_date($date);
ensure_user_photo_column();

// Manager override: set / reset one staff member's attendance state
if ($canEditAttendance && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user_id'])) {
    $editUserId = (int) posted_text($_POST, 'edit_user_id');
    $editDate = posted_text($_POST, 'edit_date') ?: $date;
    $editStatus = posted_text($_POST, 'edit_status');
    $editNote = clean_line(posted_text($_POST, 'edit_note'));

    if (!valid_ymd($editDate) || $editDate > $today) {
        flash('error', 'Cannot edit attendance for a future or invalid date.');
    } elseif (mb_strlen($editNote) > 200) {
        flash('error', 'The reason must be 200 characters or fewer.');
    } else {
        $target = db()->prepare('SELECT id, name, COALESCE(joined_on, DATE(created_at)) AS joined_on FROM users WHERE id = ? AND role = \'staff\' AND active = 1 LIMIT 1');
        $target->execute([$editUserId]);
        $targetUser = $target->fetch();
        if (!$targetUser) {
            flash('error', 'Staff member not found.');
        } elseif ($editDate < (string) $targetUser['joined_on']) {
            flash('error', $targetUser['name'] . ' started on ' . $targetUser['joined_on'] . '. Attendance cannot be recorded before the start date.');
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
                flash('error', 'Present via Advance submission — cannot override from here.');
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
if ($canEditAttendance && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['flag_user_id'])) {
    $flagUserId = (int) posted_text($_POST, 'flag_user_id');
    $flagDate = posted_text($_POST, 'flag_date') ?: $date;
    $overtime = isset($_POST['flag_overtime']);
    $undertime = isset($_POST['flag_undertime']);
    $flagNote = clean_line(posted_text($_POST, 'flag_note'));

    if (!valid_ymd($flagDate) || $flagDate > $today) {
        flash('error', 'Cannot set flags for a future or invalid date.');
    } elseif (mb_strlen($flagNote) > 200) {
        flash('error', 'The flag note must be 200 characters or fewer.');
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
if ($canEditAttendance && $editUserId > 0 && $date <= $today) {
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

// Only people who had started by the board date belong on it.
$where = ["u.role = 'staff'", 'u.active = 1', 'COALESCE(u.joined_on, DATE(u.created_at)) <= ?'];
$params = [$date, $date, $date];
if ($departmentId > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $departmentId;
}
[$searchSql, $searchParams] = people_search_sql($q);
if ($searchSql !== '') {
    $where[] = $searchSql;
    array_push($params, ...$searchParams);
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
             WHERE $whereSql";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, 15);

// Totals for filtered set (ignore status filter so cards stay meaningful)
$statWhere = ["u.role = 'staff'", 'u.active = 1', 'COALESCE(u.joined_on, DATE(u.created_at)) <= ?'];
$statParams = [$date, $date];
if ($departmentId > 0) {
    $statWhere[] = 'u.department_id = ?';
    $statParams[] = $departmentId;
}
if ($searchSql !== '') {
    $statWhere[] = $searchSql;
    array_push($statParams, ...$searchParams);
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

$listSql = "SELECT u.id, u.name, u.photo, d.name AS department_name,
                   a.status AS attendance_status, a.marked_at, a.note AS attendance_note, a.report_id,
                   ra.submitted_at AS advance_at
            FROM users u
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
            LEFT JOIN reports ra ON ra.user_id = u.id AND ra.report_date = ? AND ra.type = 'advance'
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

$activeFilters = [];
if ($q !== '') {
    $activeFilters['“' . $q . '”'] = 'q';
}
foreach ($departments as $dept) {
    if ((int) $dept['id'] === $departmentId) {
        $activeFilters[(string) $dept['name']] = 'department_id';
    }
}
if ($statusFilter !== 'all') {
    $activeFilters[$statusLabels[$statusFilter] ?? 'Pending'] = 'status';
}
$emptyHtml = ui_filtered_empty('staff on ' . $date, 'manager/attendance.php', $queryExtra, $activeFilters, 'Nobody had started work by this date. Pick a later date or add staff under Users.');

$exportQs = http_build_query(array_filter([
    'from' => $exportFrom,
    'to' => $exportTo,
    'department_id' => $departmentId > 0 ? $departmentId : null,
], static fn($v) => $v !== null && $v !== '' && $v !== 0));

function att_pill(string $variant, string $text): string
{
    return '<span class="dash-pill dash-pill--' . e($variant) . '">' . e($text) . '</span>';
}

function att_status_variant(string $status): string
{
    return match ($status) {
        'present' => 'ok',
        'absent' => 'bad',
        'half_day', 'pending', 'due' => 'warn',
        default => 'muted',
    };
}

render_header('Attendance', $user);
?>
<div class="dash att">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>HR attendance<?= $canEditAttendance ? '' : ' · View only' ?> · <?= e($date) ?></p>
                <h1>Attendance <em>board</em></h1>
                <p class="dash-lede">Present = Advance submitted before deadline. Export can cover a date range (max 31 days).<?= $canEditAttendance ? '' : ' HR records attendance changes.' ?></p>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Board date</p>
                <strong><?= e($date) ?></strong>
                <p><?= e(number_format($total)) ?> staff listed<?= $statusFilter !== 'all' ? ' · filtered' : '' ?></p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <section class="dash-stats" aria-label="Attendance summary">
        <div class="dash-stat dash-stat--present">
            <span>Present</span>
            <strong><?= e($fmtHalf($present)) ?></strong>
        </div>
        <div class="dash-stat dash-stat--absent">
            <span>Absent</span>
            <strong><?= e($fmtHalf($absent)) ?></strong>
        </div>
        <div class="dash-stat">
            <span>Leave / Sick</span>
            <strong><?= $excused ?></strong>
        </div>
        <div class="dash-stat dash-stat--warn">
            <span>Pending</span>
            <strong><?= $pending ?></strong>
        </div>
    </section>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Filters</p>
                <h2>Board controls</h2>
            </div>
        </div>
        <form method="get" class="att-filters">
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
                        <option value="<?= (int) $dept['id'] ?>" <?= $departmentId === (int) $dept['id'] ? 'selected' : '' ?>><?= e($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Search
                <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Name, employee ID, or position">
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
            <div class="att-filter-actions">
                <button class="dash-btn dash-btn-primary" type="submit">Filter</button>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('manager/export.php?' . $exportQs)) ?>">Export CSV</a>
            </div>
        </form>
    </section>

    <?php if ($editTarget): ?>
    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Edit attendance</p>
                <h2><?= e($editTarget['name']) ?> · <?= e($date) ?></h2>
            </div>
        </div>
        <?php if ($editTarget['report_id']): ?>
            <p class="att-note">This day is <strong>Present</strong> because an Advance report was submitted. The submission-derived record is the source of truth — edit leave/sick/absent only on days without a submitted Advance.</p>
        <?php else: ?>
            <form method="post" class="att-form">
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
                <label class="<?= e(ui_label()) ?> att-span-2 att-lg-span-3">Reason (optional, max 200 chars)
                    <input class="<?= e(ui_input()) ?>" type="text" name="edit_note" maxlength="200"
                           value="<?= e((string) ($editTarget['att_note'] ?? '')) ?>"
                           placeholder="e.g. Filed leave yesterday, approved by HR">
                </label>
                <div class="att-span-2 att-lg-span-5">
                    <button class="dash-btn dash-btn-primary" type="submit">Save</button>
                    <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('manager/attendance.php?date=' . urlencode($date))) ?>">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
        <?php
        $editFlags = fetch_attendance_day_flags((int) $editTarget['id'], $date);
        ?>
        <form method="post" class="att-flags">
            <?= csrf_field() ?>
            <input type="hidden" name="flag_user_id" value="<?= (int) $editTarget['id'] ?>">
            <input type="hidden" name="flag_date" value="<?= e($date) ?>">
            <div class="att-flags-row">
                <span class="att-flags-title">Overtime / undertime flags</span>
                <label class="att-check">
                    <input type="checkbox" name="flag_overtime" value="1" <?= !empty($editFlags['overtime']) ? 'checked' : '' ?>>
                    Overtime
                </label>
                <label class="att-check">
                    <input type="checkbox" name="flag_undertime" value="1" <?= !empty($editFlags['undertime']) ? 'checked' : '' ?>>
                    Undertime
                </label>
                <label class="att-flag-note">
                    <span class="sr-only">Flag note</span>
                    <input class="<?= e(ui_input()) ?>" type="text" name="flag_note" maxlength="200"
                           value="<?= e((string) ($editFlags['note'] ?? '')) ?>"
                           placeholder="Flag note (optional)">
                </label>
                <button class="dash-btn dash-btn-secondary" type="submit">Save flags</button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <section class="dash-panel">
        <?php if (!$rows): ?>
            <?= $emptyHtml ?>
        <?php else: ?>
        <div class="att-list-mobile">
            <?php foreach ($rows as $row): ?>
                <article class="att-card">
                    <div class="att-card-head">
                        <div class="flex items-start gap-3 min-w-0">
                            <?= user_avatar($row, 'h-10 w-10 text-xs') ?>
                            <div class="min-w-0">
                                <a class="att-card-name" href="<?= e(base_url('manager/employees.php?' . http_build_query(['id' => (int) $row['id'], 'day' => $date, 'month' => substr($date, 0, 7)]))) ?>#day"><?= e($row['name']) ?></a>
                                <div class="att-card-sub"><?= e($row['department_name'] ?? '—') ?></div>
                            </div>
                        </div>
                        <?php if ($row['attendance_status']): ?>
                            <?= att_pill(att_status_variant($row['attendance_status']), $statusLabels[$row['attendance_status']] ?? $row['attendance_status']) ?>
                        <?php else: ?>
                            <?= att_pill('warn', 'Pending') ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($row['attendance_note']): ?>
                        <p class="att-note"><?= e($row['attendance_note']) ?></p>
                    <?php endif; ?>
                    <div class="att-card-info">
                        <div><span>Advance</span><strong><?= e($row['advance_at'] ? substr((string) $row['advance_at'], 11, 5) : '—') ?></strong></div>
                        <div><span>Attendance</span><strong><?= $row['attendance_status'] ? e($statusLabels[$row['attendance_status']] ?? $row['attendance_status']) : 'Pending' ?></strong></div>
                    </div>
                    <?php if ($canEditAttendance && !$row['report_id'] && $date <= $today): ?>
                        <div class="att-card-actions">
                            <a class="dash-link" href="<?= e(base_url('manager/attendance.php?' . http_build_query(array_filter(['date' => $date, 'edit' => (int) $row['id'], 'department_id' => $departmentId > 0 ? $departmentId : null, 'q' => $q !== '' ? $q : null, 'status' => $statusFilter !== 'all' ? $statusFilter : null], static fn($v) => $v !== null)))) ?>">Edit</a>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="att-table-wrap">
            <table class="emp-table att-table">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Department</th>
                        <th>Attendance</th>
                        <th>Advance</th>
                        <th><span class="sr-only">Edit</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <a class="flex items-center gap-3" href="<?= e(base_url('manager/employees.php?' . http_build_query(['id' => (int) $row['id'], 'day' => $date, 'month' => substr($date, 0, 7)]))) ?>#day">">
                                <?= user_avatar($row, 'h-9 w-9 text-xs') ?>
                                <span class="font-medium text-foreground hover:underline"><?= e($row['name']) ?></span>
                            </a>
                        </td>
                        <td><?= e($row['department_name'] ?? '—') ?></td>
                        <td>
                            <?php if ($row['attendance_status']): ?>
                                <?= att_pill(att_status_variant($row['attendance_status']), $statusLabels[$row['attendance_status']] ?? $row['attendance_status']) ?>
                                <?php if ($row['attendance_note']): ?>
                                    <div class="att-note" title="<?= e($row['attendance_note']) ?>"><?= e($row['attendance_note']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= att_pill('warn', 'Pending') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['advance_at'] ? substr((string) $row['advance_at'], 11, 5) : '—') ?></td>
                        <td class="text-right">
                            <?php if ($canEditAttendance && !$row['report_id'] && $date <= $today): ?>
                                <a class="dash-link" href="<?= e(base_url('manager/attendance.php?' . http_build_query(array_filter(['date' => $date, 'edit' => (int) $row['id'], 'department_id' => $departmentId > 0 ? $departmentId : null, 'q' => $q !== '' ? $q : null, 'status' => $statusFilter !== 'all' ? $statusFilter : null], static fn($v) => $v !== null)))) ?>">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php render_pagination('manager/attendance.php', $pager, $queryExtra, 'Attendance pagination'); ?>
        <?php endif; ?>
    </section>
</div>
<?php render_footer(); ?>
