<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
$today = today_date();
$now = now_dt();

$period = (string) ($_GET['period'] ?? 'week');
$departmentId = (int) ($_GET['department_id'] ?? 0);

$dow = (int) $now->format('N'); // 1=Mon … 7=Sun
$mondayThis = $now->modify('-' . ($dow - 1) . ' days')->format('Y-m-d');
$sundayThis = $now->modify('+' . (7 - $dow) . ' days')->format('Y-m-d');
$mondayLast = $now->modify('-' . ($dow - 1 + 7) . ' days')->format('Y-m-d');
$sundayLast = $now->modify('-' . $dow . ' days')->format('Y-m-d');
$monthStart = $now->format('Y-m-01');
$monthEnd = $now->format('Y-m-t');

switch ($period) {
    case 'last_week':
        $from = $mondayLast;
        $to = $sundayLast;
        break;
    case 'month':
        $from = $monthStart;
        $to = min($monthEnd, $today);
        break;
    case 'custom':
        $from = (string) ($_GET['from'] ?? $mondayThis);
        $to = (string) ($_GET['to'] ?? $today);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = $mondayThis;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = $today;
        }
        break;
    case 'week':
    default:
        $period = 'week';
        $from = $mondayThis;
        $to = min($sundayThis, $today);
        break;
}

if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$workingDays = working_dates_between($from, $to);
$workDayCount = count($workingDays);

$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

$staffSql = "SELECT u.id, u.name, u.department_id, u.joined_on, d.name AS department_name
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE u.role = 'staff' AND u.active = 1";
$staffParams = [];
if ($departmentId > 0) {
    $staffSql .= ' AND u.department_id = ?';
    $staffParams[] = $departmentId;
}
$staffSql .= ' ORDER BY d.name IS NULL, d.name, u.name';
try {
    $staffStmt = db()->prepare($staffSql);
    $staffStmt->execute($staffParams);
    $staffList = $staffStmt->fetchAll();
} catch (Throwable $e) {
    $staffSql = "SELECT u.id, u.name, u.department_id, d.name AS department_name
                 FROM users u
                 LEFT JOIN departments d ON d.id = u.department_id
                 WHERE u.role = 'staff' AND u.active = 1";
    if ($departmentId > 0) {
        $staffSql .= ' AND u.department_id = ?';
    }
    $staffSql .= ' ORDER BY d.name IS NULL, d.name, u.name';
    $staffStmt = db()->prepare($staffSql);
    $staffStmt->execute($staffParams);
    $staffList = $staffStmt->fetchAll();
}
$staffIds = array_map(static fn($r) => (int) $r['id'], $staffList);
$staffCount = count($staffList);

$attByUserDate = [];
$advByUserDate = [];
$sowByUserDate = [];
$lateByUser = [];

if ($staffIds && $workDayCount > 0) {
    $placeholders = implode(',', array_fill(0, count($staffIds), '?'));

    $attStmt = db()->prepare(
        "SELECT user_id, attendance_date, status
         FROM attendance
         WHERE attendance_date BETWEEN ? AND ? AND user_id IN ($placeholders)"
    );
    $attStmt->execute(array_merge([$from, $to], $staffIds));
    foreach ($attStmt->fetchAll() as $row) {
        $attByUserDate[(int) $row['user_id']][$row['attendance_date']] = $row['status'];
    }

    $repStmt = db()->prepare(
        "SELECT user_id, report_date, type
         FROM reports
         WHERE report_date BETWEEN ? AND ? AND user_id IN ($placeholders)"
    );
    $repStmt->execute(array_merge([$from, $to], $staffIds));
    foreach ($repStmt->fetchAll() as $row) {
        $uid = (int) $row['user_id'];
        if ($row['type'] === 'advance') {
            $advByUserDate[$uid][$row['report_date']] = true;
        } else {
            $sowByUserDate[$uid][$row['report_date']] = true;
        }
    }

    $lateStmt = db()->prepare(
        "SELECT user_id, status, COUNT(*) AS c
         FROM late_requests
         WHERE request_date BETWEEN ? AND ? AND user_id IN ($placeholders)
         GROUP BY user_id, status"
    );
    $lateStmt->execute(array_merge([$from, $to], $staffIds));
    foreach ($lateStmt->fetchAll() as $row) {
        $lateByUser[(int) $row['user_id']][$row['status']] = (int) $row['c'];
    }
}

$totals = [
    'expected' => 0,
    'present' => 0,
    'absent' => 0,
    'excused' => 0,
    'pending' => 0,
    'advance' => 0,
    'missing_advance' => 0,
    'sow' => 0,
    'missing_sow' => 0,
    'late_pending' => 0,
    'late_approved' => 0,
    'grace' => 0,
];

$byDept = [];
$staffRows = [];

foreach ($staffList as $s) {
    $uid = (int) $s['id'];
    $joinedOn = (string) ($s['joined_on'] ?? '1970-01-01');
    $deptKey = $s['department_id'] !== null ? (string) (int) $s['department_id'] : 'none';
    $deptName = $s['department_name'] ?? 'No department';
    if (!isset($byDept[$deptKey])) {
        $byDept[$deptKey] = [
            'name' => $deptName,
            'staff' => 0,
            'expected' => 0,
            'present' => 0,
            'absent' => 0,
            'excused' => 0,
            'missing_advance' => 0,
            'missing_sow' => 0,
        ];
    }
    $byDept[$deptKey]['staff']++;

    $rowStats = [
        'present' => 0,
        'absent' => 0,
        'excused' => 0,
        'pending' => 0,
        'missing_advance' => 0,
        'missing_sow' => 0,
        'advance' => 0,
        'sow' => 0,
        'grace' => 0,
    ];

    foreach ($workingDays as $day) {
        // Not on payroll yet
        if ($joinedOn !== '' && $day < $joinedOn) {
            continue;
        }

        // First day grace: not counted absent / not in expected attendance denom
        if ($joinedOn !== '' && $day === $joinedOn) {
            $rowStats['grace']++;
            $totals['grace']++;
            $status = $attByUserDate[$uid][$day] ?? null;
            if ($status === 'present') {
                $rowStats['present']++;
                $totals['present']++;
                $totals['expected']++;
                $byDept[$deptKey]['expected']++;
                $byDept[$deptKey]['present']++;
            }
            // Still track Advance/SOW if filed; don't penalize missing on grace day
            $hasAdv = !empty($advByUserDate[$uid][$day]);
            $hasSow = !empty($sowByUserDate[$uid][$day]);
            if ($hasAdv) {
                $rowStats['advance']++;
                $totals['advance']++;
            }
            if ($hasSow) {
                $rowStats['sow']++;
                $totals['sow']++;
            }
            continue;
        }

        $status = $attByUserDate[$uid][$day] ?? null;

        // Leave / sick = excused: not absent, and excluded from the rate denominator
        if ($status === 'leave' || $status === 'sick') {
            $rowStats['excused']++;
            $totals['excused']++;
            $byDept[$deptKey]['excused']++;
            $hasAdv = !empty($advByUserDate[$uid][$day]);
            $hasSow = !empty($sowByUserDate[$uid][$day]);
            if ($hasAdv) {
                $rowStats['advance']++;
                $totals['advance']++;
            }
            if ($hasSow) {
                $rowStats['sow']++;
                $totals['sow']++;
            }
            continue;
        }

        $totals['expected']++;
        $byDept[$deptKey]['expected']++;
        if ($status === 'present') {
            $rowStats['present']++;
            $totals['present']++;
            $byDept[$deptKey]['present']++;
        } elseif ($status === 'absent') {
            $rowStats['absent']++;
            $totals['absent']++;
            $byDept[$deptKey]['absent']++;
        } elseif ($status === 'half_day') {
            $rowStats['present'] += 0.5;
            $rowStats['absent'] += 0.5;
            $totals['present'] += 0.5;
            $totals['absent'] += 0.5;
            $byDept[$deptKey]['present'] += 0.5;
            $byDept[$deptKey]['absent'] += 0.5;
        } else {
            $rowStats['pending']++;
            $totals['pending']++;
        }

        $hasAdv = !empty($advByUserDate[$uid][$day]);
        $hasSow = !empty($sowByUserDate[$uid][$day]);
        if ($hasAdv) {
            $rowStats['advance']++;
            $totals['advance']++;
        } else {
            $rowStats['missing_advance']++;
            $totals['missing_advance']++;
            $byDept[$deptKey]['missing_advance']++;
        }
        if ($hasSow) {
            $rowStats['sow']++;
            $totals['sow']++;
        } else {
            $rowStats['missing_sow']++;
            $totals['missing_sow']++;
            $byDept[$deptKey]['missing_sow']++;
        }
    }

    $latePending = (int) ($lateByUser[$uid]['pending'] ?? 0);
    $lateApproved = (int) ($lateByUser[$uid]['approved'] ?? 0);
    $totals['late_pending'] += $latePending;
    $totals['late_approved'] += $lateApproved;

    $issues = $rowStats['absent'] + $rowStats['missing_advance'] + $rowStats['missing_sow'];
    $staffRows[] = [
        'user' => $s,
        'stats' => $rowStats,
        'late_pending' => $latePending,
        'late_approved' => $lateApproved,
        'issues' => $issues,
    ];
}

usort($staffRows, static fn($a, $b) => $b['issues'] <=> $a['issues'] ?: strcmp($a['user']['name'], $b['user']['name']));
usort($byDept, static fn($a, $b) => strcmp($a['name'], $b['name']));

$fmtNum = static fn($n): string => (floor((float) $n) === (float) $n)
    ? (string) (int) $n
    : rtrim(rtrim(number_format((float) $n, 1, '.', ''), '0'), '.');

$presentRate = $totals['expected'] > 0
    ? round(($totals['present'] / $totals['expected']) * 100)
    : 0;
$advanceRate = $totals['expected'] > 0
    ? round(($totals['advance'] / $totals['expected']) * 100)
    : 0;
$sowRate = $totals['expected'] > 0
    ? round(($totals['sow'] / $totals['expected']) * 100)
    : 0;

render_header('Compliance', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Compliance overview</h1>
    <p class="mt-1 text-sm text-slate-500">
        Working days only · <?= e($from) ?> → <?= e($to) ?>
        · <?= (int) $workDayCount ?> day<?= $workDayCount === 1 ? '' : 's' ?>
        · <?= (int) $staffCount ?> staff
    </p>

    <form method="get" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <label class="<?= e(ui_label()) ?>">Period
            <select class="<?= e(ui_input()) ?>" name="period" id="period-select">
                <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>This week</option>
                <option value="last_week" <?= $period === 'last_week' ? 'selected' : '' ?>>Last week</option>
                <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>This month</option>
                <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom range</option>
            </select>
        </label>
        <label class="<?= e(ui_label()) ?>">From
            <input class="<?= e(ui_input()) ?>" type="date" name="from" value="<?= e($from) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">To
            <input class="<?= e(ui_input()) ?>" type="date" name="to" value="<?= e($to) ?>">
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
        <button class="<?= e(ui_btn()) ?>" type="submit">Apply</button>
    </form>
</section>

<section class="<?= e(ui_panel()) ?>">
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-blue-700">Present rate</div>
            <div class="mt-1 text-2xl font-bold text-blue-900"><?= (int) $presentRate ?>%</div>
            <div class="mt-1 text-xs text-blue-800"><?= e($fmtNum($totals['present'])) ?> / <?= (int) $totals['expected'] ?></div>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Absent</div>
            <div class="mt-1 text-2xl font-bold text-rose-900"><?= e($fmtNum($totals['absent'])) ?></div>
            <div class="mt-1 text-xs text-rose-800">staff-days</div>
        </div>
        <div class="rounded-xl border border-violet-200 bg-violet-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Leave / Sick</div>
            <div class="mt-1 text-2xl font-bold text-violet-900"><?= (int) $totals['excused'] ?></div>
            <div class="mt-1 text-xs text-violet-800">excused staff-days</div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-800">Missed Advance</div>
            <div class="mt-1 text-2xl font-bold text-amber-950"><?= (int) $totals['missing_advance'] ?></div>
            <div class="mt-1 text-xs text-amber-800"><?= (int) $advanceRate ?>% submitted</div>
        </div>
        <div class="rounded-xl border border-sky-200 bg-sky-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-800">Missing SOW</div>
            <div class="mt-1 text-2xl font-bold text-sky-950"><?= (int) $totals['missing_sow'] ?></div>
            <div class="mt-1 text-xs text-sky-800"><?= (int) $sowRate ?>% submitted</div>
        </div>
        <div class="rounded-xl border border-violet-200 bg-violet-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-violet-800">Late pending</div>
            <div class="mt-1 text-2xl font-bold text-violet-950"><?= (int) $totals['late_pending'] ?></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Late approved</div>
            <div class="mt-1 text-2xl font-bold text-slate-900"><?= (int) $totals['late_approved'] ?></div>
        </div>
    </div>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-bold text-slate-900">By department</h2>
    <?php if (!$byDept): ?>
        <p class="mt-3 text-sm text-slate-500">No staff in this filter.</p>
    <?php else: ?>
        <div class="mt-3 hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
            <table class="w-full min-w-[720px] border-collapse">
                <thead>
                    <tr>
                        <th class="<?= e(ui_th()) ?>">Department</th>
                        <th class="<?= e(ui_th()) ?>">Staff</th>
                        <th class="<?= e(ui_th()) ?>">Present %</th>
                        <th class="<?= e(ui_th()) ?>">Absent</th>
                        <th class="<?= e(ui_th()) ?>">Leave/Sick</th>
                        <th class="<?= e(ui_th()) ?>">Missed Advance</th>
                        <th class="<?= e(ui_th()) ?>">Missing SOW</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($byDept as $dept): ?>
                    <?php
                    $rate = $dept['expected'] > 0 ? round(($dept['present'] / $dept['expected']) * 100) : 0;
                    ?>
                    <tr class="odd:bg-white even:bg-slate-50/60">
                        <td class="<?= e(ui_td()) ?> font-medium"><?= e($dept['name']) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $dept['staff'] ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $rate ?>%</td>
                        <td class="<?= e(ui_td()) ?>"><?= e($fmtNum($dept['absent'])) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $dept['excused'] ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $dept['missing_advance'] ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $dept['missing_sow'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3 space-y-3 md:hidden">
            <?php foreach ($byDept as $dept): ?>
                <?php $rate = $dept['expected'] > 0 ? round(($dept['present'] / $dept['expected']) * 100) : 0; ?>
                <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div class="font-semibold text-slate-900"><?= e($dept['name']) ?></div>
                    <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                        <div>Staff: <strong><?= (int) $dept['staff'] ?></strong></div>
                        <div>Present: <strong><?= (int) $rate ?>%</strong></div>
                        <div>Absent: <strong><?= e($fmtNum($dept['absent'])) ?></strong></div>
                        <div>Leave/Sick: <strong><?= (int) $dept['excused'] ?></strong></div>
                        <div>Missed Adv: <strong><?= (int) $dept['missing_advance'] ?></strong></div>
                        <div>Missing SOW: <strong><?= (int) $dept['missing_sow'] ?></strong></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-bold text-slate-900">Staff detail</h2>
    <p class="mt-1 text-sm text-slate-500">Sorted by most issues (absent + missed Advance + missing SOW).</p>
    <?php if (!$staffRows): ?>
        <p class="mt-3 text-sm text-slate-500">No staff found.</p>
    <?php else: ?>
        <div class="mt-3 hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
            <table class="w-full min-w-[900px] border-collapse">
                <thead>
                    <tr>
                        <th class="<?= e(ui_th()) ?>">Staff</th>
                        <th class="<?= e(ui_th()) ?>">Department</th>
                        <th class="<?= e(ui_th()) ?>">Present</th>
                        <th class="<?= e(ui_th()) ?>">Absent</th>
                        <th class="<?= e(ui_th()) ?>">Leave/Sick</th>
                        <th class="<?= e(ui_th()) ?>">Missed Adv</th>
                        <th class="<?= e(ui_th()) ?>">Missing SOW</th>
                        <th class="<?= e(ui_th()) ?>">Late</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($staffRows as $item): ?>
                    <tr class="odd:bg-white even:bg-slate-50/60 <?= $item['issues'] > 0 ? '' : 'opacity-80' ?>">
                        <td class="<?= e(ui_td()) ?> font-medium"><?= e($item['user']['name']) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= e($item['user']['department_name'] ?? '—') ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= e($fmtNum($item['stats']['present'])) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= e($fmtNum($item['stats']['absent'])) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $item['stats']['excused'] ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $item['stats']['missing_advance'] ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= (int) $item['stats']['missing_sow'] ?></td>
                        <td class="<?= e(ui_td()) ?>">
                            <?php if ($item['late_pending'] || $item['late_approved']): ?>
                                <?= (int) $item['late_pending'] ?> pend / <?= (int) $item['late_approved'] ?> ok
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3 space-y-3 md:hidden">
            <?php foreach ($staffRows as $item): ?>
                <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                    <div class="font-semibold text-slate-900"><?= e($item['user']['name']) ?></div>
                    <div class="text-xs text-slate-500"><?= e($item['user']['department_name'] ?? '—') ?></div>
                    <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                        <div>Present: <strong><?= e($fmtNum($item['stats']['present'])) ?></strong></div>
                        <div>Absent: <strong><?= e($fmtNum($item['stats']['absent'])) ?></strong></div>
                        <div>Leave/Sick: <strong><?= (int) $item['stats']['excused'] ?></strong></div>
                        <div>Missed Adv: <strong><?= (int) $item['stats']['missing_advance'] ?></strong></div>
                        <div>Missing SOW: <strong><?= (int) $item['stats']['missing_sow'] ?></strong></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php
render_footer();
