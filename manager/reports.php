<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_monitor();
ensure_absent_backfill();
ensure_overtime_tables();
$hasHired = ensure_user_hired_column();
$today = today_date();
$statusLabels = attendance_status_labels();

/* ------------------------------------------------------------ filters */
$monthStart = substr($today, 0, 8) . '01';
$from = request_date('from', $monthStart);
$to = request_date('to', $today);
if (!valid_ymd($from)) {
    $from = $monthStart;
}
if (!valid_ymd($to) || $to > $today) {
    $to = $today;
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$maxStart = (new DateTimeImmutable($to))->modify('-366 days')->format('Y-m-d');
if ($from < $maxStart) {
    $from = $maxStart;
}
$q = search_query();
$departmentId = department_filter();
$employeeId = (int) (is_scalar($_GET['employee'] ?? null) ? $_GET['employee'] : 0);
$csv = ($_GET['format'] ?? '') === 'csv';

$filters = [
    'from' => $from,
    'to' => $to,
    'q' => $q,
    'department_id' => $departmentId ?: null,
    'employee' => $employeeId ?: null,
];
$reportUrl = static fn(array $extra = []): string => base_url('manager/reports.php?' . http_build_query(array_filter(
    array_merge($filters, $extra),
    static fn($v) => $v !== null && $v !== '' && $v !== 0
)));

$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$allStaff = db()->query(
    "SELECT u.id, u.name, u.username, u.active FROM users u WHERE u.role = 'staff' ORDER BY u.active DESC, u.name"
)->fetchAll();

/* ------------------------------------------------------------ employees in scope */
$where = ["u.role = 'staff'", 'COALESCE(u.joined_on, DATE(u.created_at)) <= ?'];
$params = [$to];
if ($employeeId > 0) {
    $where[] = 'u.id = ?';
    $params[] = $employeeId;
} else {
    $where[] = 'u.active = 1';
    if ($departmentId > 0) {
        $where[] = 'u.department_id = ?';
        $params[] = $departmentId;
    }
    [$searchSql, $searchParams] = people_search_sql($q);
    if ($searchSql !== '') {
        $where[] = $searchSql;
        array_push($params, ...$searchParams);
    }
}
$staffStmt = db()->prepare(
    'SELECT u.id, u.name, u.username, u.position, u.photo, u.active,
            COALESCE(u.joined_on, DATE(u.created_at)) AS joined_on, '
    . ($hasHired ? 'u.hired_on' : 'NULL AS hired_on') . ',
            d.name AS department_name
     FROM users u
     LEFT JOIN departments d ON d.id = u.department_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY d.name IS NULL, d.name, u.name'
);
$staffStmt->execute($params);
$staff = $staffStmt->fetchAll();
$ids = array_map(static fn($s) => (int) $s['id'], $staff);

/* ------------------------------------------------------------ totals per employee */
$rows = [];
$workingDates = working_dates_between($from, $to);
foreach ($staff as $s) {
    $joined = (string) $s['joined_on'];
    $expected = 0;
    foreach ($workingDates as $d) {
        if ($d > $joined) {
            $expected++;
        }
    }
    $rows[(int) $s['id']] = $s + [
        'expected' => $expected,
        'present' => 0.0, 'absent' => 0.0, 'leave' => 0, 'sick' => 0, 'half_day' => 0,
        'advance' => 0, 'actual' => 0,
        'ot_approved' => 0, 'ot_pending' => 0, 'ot_rejected' => 0, 'ot_hours' => 0.0,
    ];
}

if ($ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $range = array_merge([$from, $to], $ids);

    $att = db()->prepare(
        "SELECT user_id, status, COUNT(*) AS c FROM attendance
         WHERE attendance_date BETWEEN ? AND ? AND user_id IN ($ph) GROUP BY user_id, status"
    );
    $att->execute($range);
    foreach ($att->fetchAll() as $r) {
        $uid = (int) $r['user_id'];
        $c = (int) $r['c'];
        $status = (string) $r['status'];
        if ($status === 'half_day') {
            $rows[$uid]['half_day'] += $c;
            $rows[$uid]['present'] += $c / 2;
            $rows[$uid]['absent'] += $c / 2;
        } elseif (in_array($status, ['present', 'absent', 'leave', 'sick'], true)) {
            $rows[$uid][$status] += $c;
        }
    }

    $rep = db()->prepare(
        "SELECT user_id, type, COUNT(*) AS c FROM reports
         WHERE report_date BETWEEN ? AND ? AND user_id IN ($ph) GROUP BY user_id, type"
    );
    $rep->execute($range);
    foreach ($rep->fetchAll() as $r) {
        $type = (string) $r['type'];
        if (isset($rows[(int) $r['user_id']][$type])) {
            $rows[(int) $r['user_id']][$type] = (int) $r['c'];
        }
    }

    $ot = db()->prepare(
        "SELECT user_id, status, COUNT(*) AS c,
                COALESCE(SUM(GREATEST(TIME_TO_SEC(time_out) - TIME_TO_SEC(time_in), 0)), 0) AS secs
         FROM overtime_reports
         WHERE report_date BETWEEN ? AND ? AND user_id IN ($ph) GROUP BY user_id, status"
    );
    $ot->execute($range);
    foreach ($ot->fetchAll() as $r) {
        $uid = (int) $r['user_id'];
        $status = (string) $r['status'];
        if (isset($rows[$uid]['ot_' . $status])) {
            $rows[$uid]['ot_' . $status] = (int) $r['c'];
        }
        if ($status === 'approved') {
            $rows[$uid]['ot_hours'] = (int) $r['secs'] / 3600;
        }
    }
}

foreach ($rows as $uid => $r) {
    $counted = $r['present'] + $r['absent'];
    $rows[$uid]['rate'] = $counted > 0 ? $r['present'] / $counted * 100 : null;
}

$totals = ['expected' => 0, 'present' => 0.0, 'absent' => 0.0, 'excused' => 0, 'advance' => 0, 'actual' => 0, 'ot_approved' => 0, 'ot_hours' => 0.0];
foreach ($rows as $r) {
    $totals['expected'] += $r['expected'];
    $totals['present'] += $r['present'];
    $totals['absent'] += $r['absent'];
    $totals['excused'] += $r['leave'] + $r['sick'];
    $totals['advance'] += $r['advance'];
    $totals['actual'] += $r['actual'];
    $totals['ot_approved'] += $r['ot_approved'];
    $totals['ot_hours'] += $r['ot_hours'];
}
$totalCounted = $totals['present'] + $totals['absent'];
$totals['rate'] = $totalCounted > 0 ? $totals['present'] / $totalCounted * 100 : null;

/* ------------------------------------------------------------ one employee: day by day */
$selected = $employeeId > 0 ? ($rows[$employeeId] ?? null) : null;
$log = [];
if ($selected) {
    $joined = (string) $selected['joined_on'];
    $days = [];
    foreach ($workingDates as $d) {
        if ($d >= $joined) {
            $days[$d] = true;
        }
    }
    $attDay = db()->prepare('SELECT attendance_date, status, note FROM attendance WHERE user_id = ? AND attendance_date BETWEEN ? AND ?');
    $attDay->execute([$employeeId, $from, $to]);
    $attMap = [];
    foreach ($attDay->fetchAll() as $r) {
        $attMap[(string) $r['attendance_date']] = $r;
        $days[(string) $r['attendance_date']] = true;
    }
    $repDay = db()->prepare('SELECT report_date, type, submitted_at FROM reports WHERE user_id = ? AND report_date BETWEEN ? AND ?');
    $repDay->execute([$employeeId, $from, $to]);
    $repMap = [];
    foreach ($repDay->fetchAll() as $r) {
        $repMap[(string) $r['report_date']][(string) $r['type']] = (string) $r['submitted_at'];
        $days[(string) $r['report_date']] = true;
    }
    $otDay = db()->prepare('SELECT report_date, status, time_in, time_out FROM overtime_reports WHERE user_id = ? AND report_date BETWEEN ? AND ?');
    $otDay->execute([$employeeId, $from, $to]);
    $otMap = [];
    foreach ($otDay->fetchAll() as $r) {
        $otMap[(string) $r['report_date']] = $r;
        $days[(string) $r['report_date']] = true;
    }
    ksort($days);
    $workingSet = array_flip($workingDates);
    foreach (array_keys($days) as $d) {
        $status = $attMap[$d]['status'] ?? null;
        $label = match (true) {
            $status !== null => $statusLabels[$status] ?? $status,
            $d === $joined => 'First day (grace)',
            !isset($workingSet[$d]) => 'Day off',
            default => 'Not in yet',
        };
        $otRow = $otMap[$d] ?? null;
        $otHours = null;
        if ($otRow && $otRow['time_in'] && $otRow['time_out']) {
            $otHours = max(0, (clock_minutes((string) $otRow['time_out']) ?? 0) - (clock_minutes((string) $otRow['time_in']) ?? 0)) / 60;
        }
        $log[] = [
            'date' => $d,
            'status' => $status,
            'label' => $label,
            'note' => (string) ($attMap[$d]['note'] ?? ''),
            'advance' => $repMap[$d]['advance'] ?? null,
            'actual' => $repMap[$d]['actual'] ?? null,
            'ot_status' => $otRow ? (string) $otRow['status'] : null,
            'ot_hours' => $otHours,
        ];
    }
}

$clock = static fn(?string $dt): string => $dt ? date('g:i A', strtotime($dt)) : '';
$hours = static fn(float $h): string => $h > 0 ? rtrim(rtrim(number_format($h, 1, '.', ''), '0'), '.') . ' h' : '0 h';
$rateText = static fn(?float $r): string => $r === null ? '—' : (string) round($r) . '%';
$periodLabel = date('M j, Y', strtotime($from)) . ' – ' . date('M j, Y', strtotime($to));

/* ------------------------------------------------------------ CSV */
if ($csv) {
    header('Content-Type: text/csv; charset=utf-8');
    $name = $selected
        ? 'dasw-report-' . $selected['username'] . '-' . $from . '-to-' . $to . '.csv'
        : 'dasw-employee-report-' . $from . '-to-' . $to . '.csv';
    header('Content-Disposition: attachment; filename="' . $name . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    if ($selected) {
        fputcsv($out, ['Employee', $selected['name'], $selected['username'], $selected['department_name'] ?? '']);
        fputcsv($out, ['Period', $from, $to]);
        fputcsv($out, []);
        fputcsv($out, ['Date', 'Attendance', 'Note', 'Advance submitted', 'Accomplishment submitted', 'Overtime', 'Overtime hours']);
        foreach ($log as $l) {
            fputcsv($out, [
                $l['date'], $l['label'], $l['note'], $clock($l['advance']), $clock($l['actual']),
                $l['ot_status'] ? ucfirst($l['ot_status']) : '', $l['ot_hours'] !== null ? round($l['ot_hours'], 2) : '',
            ]);
        }
    } else {
        fputcsv($out, ['Period', $from, $to]);
        fputcsv($out, []);
        fputcsv($out, ['Employee ID', 'Name', 'Department', 'Position', 'Working days', 'Present', 'Absent', 'Half-days', 'Leave', 'Sick', 'Attendance rate %', 'Advance filed', 'Accomplishment filed', 'Overtime approved', 'Overtime pending', 'Approved overtime hours']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['username'], $r['name'], $r['department_name'] ?? '', $r['position'] ?? '',
                $r['expected'], format_day_count($r['present']), format_day_count($r['absent']), $r['half_day'], $r['leave'], $r['sick'],
                $r['rate'] === null ? '' : round($r['rate'], 1), $r['advance'], $r['actual'], $r['ot_approved'], $r['ot_pending'], round($r['ot_hours'], 2),
            ]);
        }
    }
    fclose($out);
    exit;
}

/* ------------------------------------------------------------ page */
$thisMonth = ['from' => $monthStart, 'to' => $today];
$lastMonthStart = (new DateTimeImmutable($monthStart))->modify('-1 month');
$lastMonth = ['from' => $lastMonthStart->format('Y-m-d'), 'to' => $lastMonthStart->format('Y-m-t')];
$rateTone = static fn(?float $r): string => $r === null ? 'text-muted-foreground' : ($r >= 90 ? 'text-primary' : ($r >= 75 ? 'text-amber-700' : 'text-destructive'));
$rateStat = static fn(?float $r): string => $r === null ? '' : ($r >= 90 ? 'dash-stat--present' : ($r >= 75 ? 'dash-stat--warn' : 'dash-stat--absent'));

function rep_pill(string $variant, string $text): string
{
    return '<span class="dash-pill dash-pill--' . e($variant) . '">' . e($text) . '</span>';
}

function rep_status_variant(string $status): string
{
    return match ($status) {
        'present' => 'ok',
        'absent' => 'bad',
        'half_day', 'pending', 'due' => 'warn',
        default => 'muted',
    };
}

function rep_day_variant(?string $status, string $label): string
{
    if ($status !== null) {
        return rep_status_variant($status);
    }
    return match ($label) {
        'First day (grace)', 'Not in yet' => 'warn',
        default => 'muted',
    };
}

render_header('Reports', $user);
?>
<style>
    @media print {
        #app-sidebar, #sidebar-backdrop, #app-shell > header, .no-print { display: none !important; }
        #app-shell { padding-left: 0 !important; }
        body { background: #fff !important; }
        .report-sheet { box-shadow: none !important; border: 0 !important; padding: 0 !important; }
        .report-sheet table { min-width: 0 !important; font-size: 11px; }
        .report-sheet a { color: inherit !important; text-decoration: none !important; }
    }
</style>

<div class="dash rep">
    <section class="dash-hero no-print">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>HR reporting · <?= e($periodLabel) ?></p>
                <h1>Employee <em>reports</em></h1>
                <p class="dash-lede">Attendance, Advance, accomplishment, and overtime totals for any period. Pick one employee to see their day-by-day log.</p>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Report scope</p>
                <strong><?= $selected ? '1 employee' : count($rows) . ' employees' ?></strong>
                <p><?= e($periodLabel) ?></p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard no-print"></div>

    <section class="dash-panel no-print">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Filters</p>
                <h2>Build report</h2>
            </div>
        </div>
        <form method="get" class="rep-filters">
            <label class="<?= e(ui_label()) ?>">From
                <input class="<?= e(ui_input()) ?>" type="date" name="from" value="<?= e($from) ?>" max="<?= e($today) ?>" required>
            </label>
            <label class="<?= e(ui_label()) ?>">To
                <input class="<?= e(ui_input()) ?>" type="date" name="to" value="<?= e($to) ?>" max="<?= e($today) ?>" required>
            </label>
            <label class="<?= e(ui_label()) ?>">Employee
                <select class="<?= e(ui_input()) ?>" name="employee">
                    <option value="">All employees</option>
                    <?php foreach ($allStaff as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= $employeeId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name'] . ' · ' . $s['username'] . ((int) $s['active'] ? '' : ' (inactive)')) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Department
                <select class="<?= e(ui_input()) ?>" name="department_id" <?= $employeeId ? 'disabled' : '' ?>>
                    <option value="0">All departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= (int) $dept['id'] ?>" <?= $departmentId === (int) $dept['id'] ? 'selected' : '' ?>><?= e($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Search
                <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Name, ID, or position" <?= $employeeId ? 'disabled' : '' ?>>
            </label>
            <button class="dash-btn dash-btn-primary" type="submit">Show report</button>
        </form>
        <div class="rep-periods">
            <span>Quick period:</span>
            <a class="dash-btn dash-btn-secondary" href="<?= e($reportUrl($thisMonth)) ?>">This month</a>
            <a class="dash-btn dash-btn-secondary" href="<?= e($reportUrl($lastMonth)) ?>">Last month</a>
            <span class="rep-periods-spacer"></span>
            <button type="button" class="dash-btn dash-btn-secondary" onclick="window.print()">Print</button>
            <a class="dash-btn dash-btn-secondary" href="<?= e($reportUrl(['format' => 'csv'])) ?>">Download CSV</a>
        </div>
    </section>

    <?php if ($employeeId > 0 && !$selected): ?>
    <section class="dash-panel">
        <?= ui_empty_state('No report for this employee in this period.', 'They may not have started DASW yet by ' . $to . '.', ['Show all employees' => $reportUrl(['employee' => null])]) ?>
    </section>
    <?php elseif ($selected): ?>
    <section class="dash-panel report-sheet">
        <div class="rep-head">
            <div class="flex items-center gap-4 min-w-0">
                <?= user_avatar($selected, 'h-16 w-16 text-xl') ?>
                <div class="min-w-0">
                    <p class="dash-kicker"><span class="dash-dot"></span>Employee report</p>
                    <h2 class="rep-name"><?= e((string) $selected['name']) ?></h2>
                    <p class="rep-sub-line"><?= e((string) $selected['username']) ?> · <?= e(user_position($selected)) ?> · <?= e((string) ($selected['department_name'] ?? 'No department')) ?></p>
                    <p class="rep-sub-line">
                        <?= !empty($selected['hired_on']) ? 'Hired ' . e(date('M j, Y', strtotime((string) $selected['hired_on']))) . ' · ' : '' ?>Using DASW since <?= e(date('M j, Y', strtotime((string) $selected['joined_on']))) ?>
                    </p>
                </div>
            </div>
            <div class="rep-head-meta">
                <div class="rep-period-label">Report period</div>
                <div><?= e($periodLabel) ?></div>
                <a class="no-print" href="<?= e(base_url('manager/employees.php?id=' . $employeeId)) ?>">Open profile →</a>
            </div>
        </div>

        <div class="dash-stats">
            <div class="dash-stat <?= e($rateStat($selected['rate'])) ?>">
                <span>Attendance rate</span>
                <strong><?= e($rateText($selected['rate'])) ?></strong>
            </div>
            <div class="dash-stat dash-stat--present">
                <span>Present</span>
                <strong><?= e(format_day_count($selected['present'])) ?><span class="emp-stat-sub"> / <?= (int) $selected['expected'] ?> days</span></strong>
            </div>
            <div class="dash-stat dash-stat--absent">
                <span>Absent</span>
                <strong><?= e(format_day_count($selected['absent'])) ?></strong>
            </div>
            <div class="dash-stat">
                <span>Leave / Sick</span>
                <strong><?= (int) $selected['leave'] ?> / <?= (int) $selected['sick'] ?></strong>
            </div>
            <div class="dash-stat">
                <span>Advance / Accomplishment</span>
                <strong><?= (int) $selected['advance'] ?> / <?= (int) $selected['actual'] ?></strong>
            </div>
            <div class="dash-stat dash-stat--warn">
                <span>Overtime approved</span>
                <strong><?= (int) $selected['ot_approved'] ?><span class="emp-stat-sub"> · <?= e($hours($selected['ot_hours'])) ?></span></strong>
            </div>
        </div>

        <h3 class="rep-log-title">Daily log</h3>
        <?php if (!$log): ?>
            <p class="rep-foot">No working days in this period yet.</p>
        <?php else: ?>
            <div class="emp-table-wrap">
                <table class="emp-table rep-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Attendance</th>
                            <th>Advance</th>
                            <th>Accomplishment</th>
                            <th>Overtime</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($log as $l): ?>
                        <tr>
                            <td class="whitespace-nowrap">
                                <a class="rep-emp-link" title="Open this day's forms" href="<?= e(base_url('manager/employees.php?' . http_build_query(['id' => $employeeId, 'month' => substr($l['date'], 0, 7), 'day' => $l['date']]))) ?>#day"><?= e(date('D, M j', strtotime($l['date']))) ?></a>
                            </td>
                            <td>
                                <?= rep_pill(rep_day_variant($l['status'], $l['label']), $l['label']) ?>
                                <?php if ($l['note'] !== ''): ?><div class="rep-note"><?= e($l['note']) ?></div><?php endif; ?>
                            </td>
                            <td><?= $l['advance'] ? e($clock($l['advance'])) : '<span class="rep-muted">—</span>' ?></td>
                            <td><?= $l['actual'] ? e($clock($l['actual'])) : '<span class="rep-muted">—</span>' ?></td>
                            <td>
                                <?php if ($l['ot_status']): ?>
                                    <?= e(ucfirst($l['ot_status'])) ?><?= $l['ot_hours'] !== null ? ' · ' . e($hours($l['ot_hours'])) : '' ?>
                                <?php else: ?>
                                    <span class="rep-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="rep-foot no-print">Click a date to open that day's Advance, accomplishment, and overtime forms.</p>
        <?php endif; ?>
    </section>
    <?php else: ?>
    <section class="dash-panel report-sheet">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Summary</p>
                <h2>All employees · <?= e($periodLabel) ?></h2>
            </div>
            <span class="dash-chip"><?= count($rows) ?> employee<?= count($rows) === 1 ? '' : 's' ?></span>
        </div>
        <?php if (!$rows): ?>
            <?php
            $active = [];
            if ($q !== '') {
                $active['“' . $q . '”'] = 'q';
            }
            foreach ($departments as $dept) {
                if ((int) $dept['id'] === $departmentId) {
                    $active[(string) $dept['name']] = 'department_id';
                }
            }
            ?>
            <?= ui_filtered_empty('employees', 'manager/reports.php', $filters, $active, 'Add staff under Users to start reporting.') ?>
        <?php else: ?>
            <div class="dash-stats">
                <div class="dash-stat <?= e($rateStat($totals['rate'])) ?>">
                    <span>Overall attendance</span>
                    <strong><?= e($rateText($totals['rate'])) ?></strong>
                </div>
                <div class="dash-stat dash-stat--absent">
                    <span>Absent days</span>
                    <strong><?= e(format_day_count($totals['absent'])) ?></strong>
                </div>
                <div class="dash-stat">
                    <span>Accomplishments filed</span>
                    <strong><?= (int) $totals['actual'] ?></strong>
                </div>
                <div class="dash-stat dash-stat--warn">
                    <span>Approved overtime</span>
                    <strong><?= e($hours($totals['ot_hours'])) ?></strong>
                </div>
            </div>
            <div class="emp-table-wrap">
                <table class="emp-table rep-table rep-table--wide">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th class="num">Working days</th>
                            <th class="num">Present</th>
                            <th class="num">Absent</th>
                            <th class="num">Leave / Sick</th>
                            <th class="num">Rate</th>
                            <th class="num">Advance</th>
                            <th class="num">Accomplishment</th>
                            <th class="num">Overtime</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $uid => $r): ?>
                        <tr>
                            <td>
                                <a class="rep-emp-link" href="<?= e($reportUrl(['employee' => $uid, 'q' => null, 'department_id' => null])) ?>"><?= e((string) $r['name']) ?></a>
                                <span class="rep-sub"><?= e((string) $r['username']) ?> · <?= e((string) ($r['department_name'] ?? 'No department')) ?></span>
                            </td>
                            <td class="num"><?= (int) $r['expected'] ?></td>
                            <td class="num"><?= e(format_day_count($r['present'])) ?></td>
                            <td class="num <?= $r['absent'] > 0 ? 'rep-absent' : '' ?>"><?= e(format_day_count($r['absent'])) ?></td>
                            <td class="num"><?= (int) $r['leave'] ?> / <?= (int) $r['sick'] ?></td>
                            <td class="num <?= e($rateTone($r['rate'])) ?>"><?= e($rateText($r['rate'])) ?></td>
                            <td class="num"><?= (int) $r['advance'] ?></td>
                            <td class="num"><?= (int) $r['actual'] ?></td>
                            <td class="num"><?= (int) $r['ot_approved'] ?> · <?= e($hours($r['ot_hours'])) ?><?= $r['ot_pending'] ? '<div class="rep-pending-note">' . (int) $r['ot_pending'] . ' pending</div>' : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="num"><?= (int) $totals['expected'] ?></td>
                            <td class="num"><?= e(format_day_count($totals['present'])) ?></td>
                            <td class="num"><?= e(format_day_count($totals['absent'])) ?></td>
                            <td class="num"><?= (int) $totals['excused'] ?></td>
                            <td class="num"><?= e($rateText($totals['rate'])) ?></td>
                            <td class="num"><?= (int) $totals['advance'] ?></td>
                            <td class="num"><?= (int) $totals['actual'] ?></td>
                            <td class="num"><?= (int) $totals['ot_approved'] ?> · <?= e($hours($totals['ot_hours'])) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="rep-foot">Working days exclude days off, holidays, and each employee's first (grace) day. A half-day counts as ½ present and ½ absent. Click a name for that employee's day-by-day log.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>
<?php
render_footer();
