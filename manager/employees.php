<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_monitor();
ensure_absent_backfill();
ensure_user_photo_column();
$canManage = is_manager($user);

if ($canManage && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_photo') {
    $targetId = (int) ($_POST['employee_id'] ?? 0);
    if ($targetId > 0) {
        delete_user_photo($targetId);
        flash('success', 'Photo removed. The employee can upload a new one from My profile.');
    }
    redirect('manager/employees.php?id=' . $targetId);
}
$today = today_date();
$statusLabels = attendance_status_labels();

$monthParam = (string) ($_GET['month'] ?? substr($today, 0, 7));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) || $monthParam > substr($today, 0, 7)) {
    $monthParam = substr($today, 0, 7);
}
$monthStart = $monthParam . '-01';
$monthDt = new DateTimeImmutable($monthStart);
$monthEnd = $monthDt->format('Y-m-t');
$rangeEnd = min($monthEnd, $today);
$monthLabel = $monthDt->format('F Y');
$prevMonth = $monthDt->modify('-1 month')->format('Y-m');
$nextMonth = $monthDt->modify('+1 month')->format('Y-m');
$hasNextMonth = $nextMonth <= substr($today, 0, 7);

function emp_url(array $params): string
{
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '' && $v !== 0);
    return base_url('manager/employees.php' . ($params ? '?' . http_build_query($params) : ''));
}

function emp_tenure(string $joined, string $today): string
{
    try {
        $from = new DateTimeImmutable($joined);
        $to = new DateTimeImmutable($today);
    } catch (Throwable $e) {
        return '';
    }
    if ($from > $to) {
        return 'Starts ' . $from->format('M j, Y');
    }
    $diff = $from->diff($to);
    $parts = [];
    if ($diff->y) {
        $parts[] = $diff->y . ' yr';
    }
    if ($diff->m) {
        $parts[] = $diff->m . ' mo';
    }
    if (!$diff->y && $diff->d) {
        $parts[] = $diff->d . ' day' . ($diff->d === 1 ? '' : 's');
    }
    return $parts ? implode(' ', $parts) : 'First day';
}

function emp_num(float $n): string
{
    return floor($n) === $n ? (string) (int) $n : rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
}

function emp_when(?string $dt, string $format = 'M j, g:i A'): string
{
    if ($dt === null || $dt === '') {
        return '—';
    }
    try {
        return (new DateTimeImmutable($dt))->format($format);
    } catch (Throwable $e) {
        return $dt;
    }
}

/** @return array{text:string,bar:string,stat:string} */
function emp_rate_tone(?float $rate): array
{
    if ($rate === null) {
        return ['text' => 'text-muted-foreground', 'bar' => 'bg-muted', 'stat' => ''];
    }
    if ($rate >= 90) {
        return ['text' => 'text-primary', 'bar' => 'bg-primary', 'stat' => 'dash-stat--present'];
    }
    if ($rate >= 75) {
        return ['text' => 'text-amber-700', 'bar' => 'bg-amber-500', 'stat' => 'dash-stat--warn'];
    }
    return ['text' => 'text-destructive', 'bar' => 'bg-destructive', 'stat' => 'dash-stat--absent'];
}

function emp_rate_bar(?float $rate): string
{
    $tone = emp_rate_tone($rate);
    $width = $rate === null ? 0 : max(2, min(100, (int) round($rate)));
    return '<span class="emp-rate">'
        . '<span class="emp-rate-bar" aria-hidden="true"><span class="emp-rate-fill ' . e($tone['bar']) . '" style="width:' . $width . '%"></span></span>'
        . '<span class="emp-rate-val ' . e($tone['text']) . '">' . ($rate === null ? '—' : e((string) round($rate)) . '%') . '</span>'
        . '</span>';
}

/**
 * Attendance totals per employee for a date range (half-day counts 0.5 each way).
 *
 * @param list<int> $ids
 * @return array<int,array{present:float,absent:float,excused:int,rate:?float}>
 */
function emp_attendance_stats(array $ids, string $from, string $to): array
{
    $out = [];
    foreach ($ids as $id) {
        $out[$id] = ['present' => 0.0, 'absent' => 0.0, 'excused' => 0, 'rate' => null];
    }
    if (!$ids || $from > $to) {
        return $out;
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT user_id,
                SUM(CASE WHEN status = 'present' THEN 1 WHEN status = 'half_day' THEN 0.5 ELSE 0 END) AS present_c,
                SUM(CASE WHEN status = 'absent' THEN 1 WHEN status = 'half_day' THEN 0.5 ELSE 0 END) AS absent_c,
                SUM(CASE WHEN status IN ('leave', 'sick') THEN 1 ELSE 0 END) AS excused_c
         FROM attendance
         WHERE attendance_date BETWEEN ? AND ? AND user_id IN ($ph)
         GROUP BY user_id"
    );
    $stmt->execute(array_merge([$from, $to], $ids));
    foreach ($stmt->fetchAll() as $r) {
        $present = (float) $r['present_c'];
        $absent = (float) $r['absent_c'];
        $out[(int) $r['user_id']] = [
            'present' => $present,
            'absent' => $absent,
            'excused' => (int) $r['excused_c'],
            'rate' => ($present + $absent) > 0 ? $present / ($present + $absent) * 100 : null,
        ];
    }
    return $out;
}

/** Compact read-only table of filled report rows. */
function emp_rows_table(array $rows, array $labels): string
{
    $filled = array_values(array_filter(
        $rows,
        static fn($r) => trim((string) ($r['scope_of_work'] ?? '')) !== '' || trim((string) ($r['remarks'] ?? '')) !== ''
    ));
    if (!$filled) {
        return '<p class="emp-empty">No tasks entered.</p>';
    }
    $html = '<div class="emp-table-wrap"><table class="emp-table"><thead><tr>'
        . '<th class="w-36">Time</th>'
        . '<th>Scope of work</th>'
        . '<th class="w-16">QTY</th>'
        . '<th class="w-16">%</th>'
        . '<th>Remarks</th>'
        . '</tr></thead><tbody>';
    foreach ($filled as $r) {
        $slot = (string) ($r['time_slot'] ?? '');
        $html .= '<tr>'
            . '<td class="whitespace-nowrap"><span class="text-muted-foreground">' . e($labels[$slot] ?? $slot) . '</span></td>'
            . '<td>' . nl2br(e((string) ($r['scope_of_work'] ?? ''))) . '</td>'
            . '<td>' . e((string) ($r['qty'] ?? '')) . '</td>'
            . '<td>' . e((string) ($r['percent'] ?? '')) . '</td>'
            . '<td><span class="text-muted-foreground">' . nl2br(e((string) ($r['remarks'] ?? ''))) . '</span></td>'
            . '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function emp_pill(string $variant, string $text): string
{
    return '<span class="dash-pill dash-pill--' . e($variant) . '">' . e($text) . '</span>';
}

function emp_status_variant(string $status): string
{
    return match ($status) {
        'present' => 'ok',
        'absent' => 'bad',
        'half_day', 'pending', 'due' => 'warn',
        default => 'muted',
    };
}

function emp_today_pill(array $emp, ?string $status, string $today, array $statusLabels): string
{
    if (!(int) $emp['active']) {
        return emp_pill('muted', 'Inactive');
    }
    if ($status !== null) {
        return emp_pill(emp_status_variant($status), $statusLabels[$status] ?? $status);
    }
    if ((string) $emp['joined_on'] > $today) {
        return emp_pill('muted', 'Not started');
    }
    if (!is_working_day($today)) {
        return emp_pill('muted', 'Day off');
    }
    if ((string) $emp['joined_on'] === $today) {
        return emp_pill('warn', 'First day');
    }
    return emp_pill('warn', 'Not in yet');
}

$employeeId = (int) ($_GET['id'] ?? 0);

/* ---------------------------------------------------------------- profile */
if ($employeeId > 0) {
    $stmt = db()->prepare(
        "SELECT u.id, u.name, u.username, u.role, u.position, u.photo, u.active, u.must_change_password,
                COALESCE(u.joined_on, DATE(u.created_at)) AS joined_on, u.created_at,
                " . (ensure_user_hired_column() ? 'u.hired_on' : 'NULL AS hired_on') . ",
                u.department_id, d.name AS department_name
         FROM users u
         LEFT JOIN departments d ON d.id = u.department_id
         WHERE u.id = ? AND u.role = 'staff'
         LIMIT 1"
    );
    $stmt->execute([$employeeId]);
    $emp = $stmt->fetch();
    if (!$emp) {
        flash('error', 'Employee not found.');
        redirect('manager/employees.php');
    }
    $joined = (string) $emp['joined_on'];
    $hired = (string) ($emp['hired_on'] ?? '');

    $day = (string) ($_GET['day'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || $day < $monthStart || $day > $rangeEnd) {
        $day = $rangeEnd >= $monthStart ? $rangeEnd : '';
    }

    $attMap = [];
    $attStmt = db()->prepare(
        'SELECT attendance_date, status, note FROM attendance WHERE user_id = ? AND attendance_date BETWEEN ? AND ?'
    );
    $attStmt->execute([$employeeId, $monthStart, $monthEnd]);
    foreach ($attStmt->fetchAll() as $r) {
        $attMap[(string) $r['attendance_date']] = $r;
    }

    $reportMap = [];
    $repStmt = db()->prepare(
        'SELECT report_date, type, submitted_at FROM reports WHERE user_id = ? AND report_date BETWEEN ? AND ?'
    );
    $repStmt->execute([$employeeId, $monthStart, $monthEnd]);
    foreach ($repStmt->fetchAll() as $r) {
        $reportMap[(string) $r['report_date']][(string) $r['type']] = (string) $r['submitted_at'];
    }

    $otMap = [];
    try {
        ensure_overtime_tables();
        $otStmt = db()->prepare(
            'SELECT report_date, status FROM overtime_reports WHERE user_id = ? AND report_date BETWEEN ? AND ?'
        );
        $otStmt->execute([$employeeId, $monthStart, $monthEnd]);
        foreach ($otStmt->fetchAll() as $r) {
            $otMap[(string) $r['report_date']] = (string) $r['status'];
        }
    } catch (Throwable $e) {
        $otMap = [];
    }

    $lastLogin = null;
    try {
        $llStmt = db()->prepare('SELECT MAX(attempted_at) FROM login_attempts WHERE success = 1 AND username = ?');
        $llStmt->execute([(string) $emp['username']]);
        $lastLogin = $llStmt->fetchColumn() ?: null;
    } catch (Throwable $e) {
        $lastLogin = null;
    }
    $lastAdvStmt = db()->prepare("SELECT MAX(submitted_at) FROM reports WHERE user_id = ? AND type = 'advance'");
    $lastAdvStmt->execute([$employeeId]);
    $lastAdvance = $lastAdvStmt->fetchColumn() ?: null;
    $todayStatusStmt = db()->prepare('SELECT status FROM attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
    $todayStatusStmt->execute([$employeeId, $today]);
    $todayStatus = $todayStatusStmt->fetchColumn() ?: null;

    $stats = emp_attendance_stats([$employeeId], $monthStart, $rangeEnd)[$employeeId];
    $workingSet = array_flip(working_dates_between($monthStart, $monthEnd));
    $expectedDays = 0;
    foreach (array_keys($workingSet) as $d) {
        if ($d > $joined && $d <= $rangeEnd) {
            $expectedDays++;
        }
    }
    $advCount = 0;
    $darCount = 0;
    foreach ($reportMap as $types) {
        $advCount += isset($types['advance']) ? 1 : 0;
        $darCount += isset($types['actual']) ? 1 : 0;
    }
    $otCounts = ['approved' => 0, 'pending' => 0, 'rejected' => 0];
    foreach ($otMap as $st) {
        if (isset($otCounts[$st])) {
            $otCounts[$st]++;
        }
    }

    $short = ['present' => 'P', 'absent' => 'A', 'leave' => 'L', 'sick' => 'S', 'half_day' => '½'];
    $cellTone = [
        'present' => 'emp-cal-cell--present',
        'absent' => 'emp-cal-cell--absent',
        'leave' => 'emp-cal-cell--leave',
        'sick' => 'emp-cal-cell--sick',
        'half_day' => 'emp-cal-cell--half_day',
        'pending' => 'emp-cal-cell--pending',
        'start' => 'emp-cal-cell--start',
        'off' => 'emp-cal-cell--off',
        'future' => 'emp-cal-cell--future',
        'before' => 'emp-cal-cell--before',
    ];
    $dayState = static function (string $d) use ($today, $joined, $attMap, $workingSet, $statusLabels, $short): array {
        if ($d > $today) {
            return ['future', 'Upcoming', ''];
        }
        if ($d < $joined) {
            return ['before', 'Before start date', ''];
        }
        $status = $attMap[$d]['status'] ?? null;
        if ($status) {
            return [$status, $statusLabels[$status] ?? $status, $short[$status] ?? ''];
        }
        if (!isset($workingSet[$d])) {
            return ['off', 'Day off', ''];
        }
        if ($d === $joined) {
            return ['start', 'First day (grace)', 'Start'];
        }
        return ['pending', 'Not in yet', '…'];
    };

    $cells = array_fill(0, (int) $monthDt->format('N') - 1, null);
    for ($n = 1, $last = (int) $monthDt->format('t'); $n <= $last; $n++) {
        $cells[] = sprintf('%s-%02d', $monthParam, $n);
    }
    while (count($cells) % 7 !== 0) {
        $cells[] = null;
    }

    $dayAdvance = $day !== '' ? fetch_report($employeeId, $day, 'advance') : null;
    $dayActual = $day !== '' ? fetch_report($employeeId, $day, 'actual') : null;
    $dayOvertime = $day !== '' ? fetch_overtime_report($employeeId, $day) : null;
    $dayFlags = $day !== '' ? fetch_attendance_day_flags($employeeId, $day) : null;
    $qfLabels = qf_form_labels();

    $base = ['id' => $employeeId];
    render_header($emp['name'] . ' · Employees', $user);
    ?>
<div class="dash emp">
    <a class="dash-link emp-back" href="<?= e(emp_url([])) ?>">← All employees</a>

    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hello">
                <?= user_avatar($emp, 'h-20 w-20 text-2xl sm:h-24 sm:w-24') ?>
                <div class="min-w-0">
                    <p class="dash-kicker"><span class="dash-dot"></span>Employee profile · <?= e($monthLabel) ?></p>
                    <h1><?= e((string) $emp['name']) ?></h1>
                    <p class="dash-lede"><?= e(user_position($emp)) ?> · <?= e((string) ($emp['department_name'] ?? 'No department')) ?></p>
                    <div class="dash-pills">
                        <?= emp_today_pill($emp, $todayStatus, $today, $statusLabels) ?>
                        <?= (int) $emp['active'] ? emp_pill('ok', 'Active account') : emp_pill('bad', 'Inactive account') ?>
                        <?php if ($canManage && (int) $emp['must_change_password']): ?>
                            <?= emp_pill('warn', 'Temporary password not changed') ?>
                        <?php endif; ?>
                        <?php if (empty($emp['photo'])): ?>
                            <?= emp_pill('muted', 'No photo yet') ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Today</p>
                <p class="emp-hero-status"><?= emp_today_pill($emp, $todayStatus, $today, $statusLabels) ?></p>
                <p class="emp-hero-sub">DASW since <?= e(emp_when($joined, 'M j, Y')) ?> · <?= e(emp_tenure($hired !== '' ? $hired : $joined, $today)) ?></p>
            </aside>
        </div>
        <div class="dash-actions">
            <a class="dash-btn dash-btn-primary" href="<?= e(base_url('manager/reports.php?' . http_build_query(['employee' => $employeeId, 'from' => max($monthStart, $joined), 'to' => $rangeEnd]))) ?>">Full report</a>
            <a class="dash-btn dash-btn-line" href="<?= e(base_url('manager/attendance.php?' . http_build_query(['date' => $day !== '' ? $day : $today, 'q' => (string) $emp['username']]))) ?>">Attendance board</a>
            <?php if ($canManage): ?>
                <a class="dash-btn dash-btn-line" href="<?= e(base_url('manager/users.php?' . http_build_query(['q' => (string) $emp['username'], 'active' => 'all']))) ?>">Edit account</a>
                <?php if (!empty($emp['photo'])): ?>
                    <form method="post" class="emp-inline-form" onsubmit="return confirm('Remove this employee\'s photo?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_photo">
                        <input type="hidden" name="employee_id" value="<?= (int) $emp['id'] ?>">
                        <button class="dash-btn dash-btn-secondary" type="submit">Remove photo</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Account details</p>
                <h2>Profile</h2>
            </div>
        </div>
        <dl class="emp-meta">
            <div>
                <dt>Employee ID</dt>
                <dd><?= e((string) $emp['username']) ?></dd>
            </div>
            <div>
                <dt>Department</dt>
                <dd><?= e((string) ($emp['department_name'] ?? '—')) ?></dd>
            </div>
            <div>
                <dt>Hire date</dt>
                <dd class="<?= $hired !== '' ? '' : 'muted' ?>"><?= $hired !== '' ? e(emp_when($hired, 'M j, Y')) : 'Not set' ?></dd>
            </div>
            <div>
                <dt>Using DASW since</dt>
                <dd><?= e(emp_when($joined, 'M j, Y')) ?></dd>
            </div>
            <div>
                <dt>Time with company</dt>
                <dd><?= e(emp_tenure($hired !== '' ? $hired : $joined, $today)) ?></dd>
            </div>
            <div>
                <dt>Last Advance</dt>
                <dd><?= e(emp_when($lastAdvance)) ?></dd>
            </div>
            <div>
                <dt>Last sign-in</dt>
                <dd><?= e(emp_when($lastLogin)) ?></dd>
            </div>
        </dl>
    </section>

<section class="dash-panel">
    <div class="dash-panel-head">
        <div>
            <p class="dash-kicker"><span class="dash-dot"></span>Monthly attendance · <?= e($monthDt->format('M Y')) ?></p>
            <h2><?= e($monthLabel) ?></h2>
            <p class="dash-muted" style="margin:.25rem 0 0; font-size:.9rem;"><?= $expectedDays ?> working day<?= $expectedDays === 1 ? '' : 's' ?> counted so far (start date is a grace day).</p>
        </div>
        <div class="emp-month-nav">
            <a class="dash-btn dash-btn-secondary" href="<?= e(emp_url($base + ['month' => $prevMonth])) ?>">← Prev</a>
            <?php if ($hasNextMonth): ?>
                <a class="dash-btn dash-btn-secondary" href="<?= e(emp_url($base + ['month' => $nextMonth])) ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>

    <?php $tone = emp_rate_tone($stats['rate']); ?>
    <div class="dash-stats">
        <div class="dash-stat <?= e($tone['stat']) ?>">
            <span>Attendance rate</span>
            <strong><?= $stats['rate'] === null ? '—' : e((string) round($stats['rate'])) . '%' ?></strong>
        </div>
        <div class="dash-stat dash-stat--present">
            <span>Present</span>
            <strong><?= e(emp_num($stats['present'])) ?></strong>
        </div>
        <div class="dash-stat dash-stat--absent">
            <span>Absent</span>
            <strong><?= e(emp_num($stats['absent'])) ?></strong>
        </div>
        <div class="dash-stat">
            <span>Leave / Sick</span>
            <strong><?= (int) $stats['excused'] ?></strong>
        </div>
        <div class="dash-stat">
            <span>Accomplishment filed</span>
            <strong><?= $darCount ?><span class="emp-stat-sub"> / <?= $advCount ?> Advance</span></strong>
        </div>
        <div class="dash-stat dash-stat--warn">
            <span>Overtime</span>
            <strong><?= $otCounts['approved'] ?><span class="emp-stat-sub"> approved<?= $otCounts['pending'] ? ' · ' . $otCounts['pending'] . ' pending' : '' ?></span></strong>
        </div>
    </div>

    <div class="emp-cal">
        <div class="emp-cal-week" role="row">
            <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow): ?>
                <div><?= e($dow) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="emp-cal-grid" role="grid" aria-label="Attendance calendar for <?= e($monthLabel) ?>">
            <?php foreach ($cells as $cell): ?>
                <?php if ($cell === null): ?>
                    <div aria-hidden="true"></div>
                    <?php continue; ?>
                <?php endif; ?>
                <?php
                [$stateKey, $stateLabel, $stateShort] = $dayState($cell);
                $hasDar = isset($reportMap[$cell]['actual']);
                $otStatus = $otMap[$cell] ?? null;
                $title = emp_when($cell, 'D, M j') . ' · ' . $stateLabel
                    . ($hasDar ? ' · Accomplishment filed' : '')
                    . ($otStatus ? ' · Overtime ' . $otStatus : '');
                $clickable = $cell <= $rangeEnd && $cell >= $joined;
                $cls = 'emp-cal-cell ' . ($cellTone[$stateKey] ?? 'emp-cal-cell--off')
                    . ($cell === $day ? ' is-selected' : '')
                    . ($clickable ? ' is-clickable' : '');
                ?>
                <?php if ($clickable): ?>
                    <a class="<?= e($cls) ?>" href="<?= e(emp_url($base + ['month' => $monthParam, 'day' => $cell])) ?>#day" title="<?= e($title) ?>" aria-label="<?= e($title) ?>">
                <?php else: ?>
                    <div class="<?= e($cls) ?>" title="<?= e($title) ?>">
                <?php endif; ?>
                    <span><?= (int) substr($cell, 8, 2) ?></span>
                    <?php if ($stateShort !== ''): ?>
                        <small><?= e($stateShort) ?></small>
                    <?php endif; ?>
                    <?php if ($hasDar || $otStatus): ?>
                        <span class="emp-cal-dots" aria-hidden="true">
                            <?php if ($hasDar): ?><span class="emp-cal-dot emp-cal-dot--dar"></span><?php endif; ?>
                            <?php if ($otStatus): ?><span class="emp-cal-dot emp-cal-dot--ot"></span><?php endif; ?>
                        </span>
                    <?php endif; ?>
                <?php if ($clickable): ?>
                    </a>
                <?php else: ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="emp-cal-legend">
            <span><strong style="color:#15803d">P</strong> Present</span>
            <span><strong style="color:#b91c1c">A</strong> Absent</span>
            <span><strong style="color:#475569">L</strong> Leave</span>
            <span><strong style="color:#475569">S</strong> Sick</span>
            <span><strong style="color:#92400e">½</strong> Half-day</span>
            <span><span class="dot" style="background:#059669"></span> Accomplishment filed</span>
            <span><span class="dot" style="background:#d97706"></span> Overtime filed</span>
            <span>Dashed = off / future · Click a day to see its reports</span>
        </div>
    </div>
</section>

<?php if ($day !== ''): ?>
    <?php [$dk, $dLabel] = $dayState($day); ?>
<section class="dash-panel" id="day">
    <div class="dash-panel-head">
        <div>
            <p class="dash-kicker"><span class="dash-dot"></span>Day detail</p>
            <h2><?= e(emp_when($day, 'l, F j, Y')) ?></h2>
        </div>
        <div class="dash-pills">
            <?= emp_pill(isset($statusLabels[$dk]) ? emp_status_variant($dk) : ($dk === 'off' ? 'muted' : 'warn'), $dLabel) ?>
            <?php if (!empty($dayFlags['overtime'])): ?><?= emp_pill('warn', 'Overtime') ?><?php endif; ?>
            <?php if (!empty($dayFlags['undertime'])): ?><?= emp_pill('warn', 'Undertime') ?><?php endif; ?>
        </div>
    </div>
    <?php if (!empty($attMap[$day]['note'])): ?>
        <p class="emp-note"><?= e((string) $attMap[$day]['note']) ?></p>
    <?php endif; ?>

    <div class="emp-day-block">
        <div class="emp-day-head">
            <h3>Advance (planned work)</h3>
            <span class="emp-day-meta"><?= $dayAdvance ? 'Submitted ' . e(emp_when((string) $dayAdvance['submitted_at'], 'g:i A')) : 'Not submitted' ?></span>
        </div>
        <?= $dayAdvance ? emp_rows_table($dayAdvance['rows'] ?? [], $qfLabels) : '<p class="emp-empty">No Advance for this day.</p>' ?>
    </div>

    <div class="emp-day-block">
        <div class="emp-day-head">
            <h3>Daily Accomplishment Report</h3>
            <span class="emp-day-meta"><?= $dayActual ? 'Submitted ' . e(emp_when((string) $dayActual['submitted_at'], 'g:i A')) : 'Not submitted' ?></span>
        </div>
        <?= $dayActual ? emp_rows_table($dayActual['rows'] ?? [], $qfLabels) : '<p class="emp-empty">No accomplishment report for this day.</p>' ?>
    </div>

    <div class="emp-day-block">
        <div class="emp-day-head">
            <h3>Overtime</h3>
            <?php if ($dayOvertime): ?>
                <?= emp_pill(match ((string) $dayOvertime['status']) { 'approved' => 'ok', 'rejected' => 'bad', default => 'warn' }, ucfirst((string) $dayOvertime['status'])) ?>
            <?php else: ?>
                <span class="emp-day-meta">Not filed</span>
            <?php endif; ?>
        </div>
        <?php if ($dayOvertime): ?>
            <dl class="emp-meta">
                <div><dt>Project</dt><dd><?= e((string) ($dayOvertime['project'] ?: '—')) ?></dd></div>
                <div><dt>Time in / out</dt><dd><?= e(emp_when((string) ($dayOvertime['time_in'] ?? ''), 'g:i A')) ?> – <?= e(emp_when((string) ($dayOvertime['time_out'] ?? ''), 'g:i A')) ?></dd></div>
                <div><dt>Requested by</dt><dd><?= e((string) ($dayOvertime['requested_by'] ?: '—')) ?></dd></div>
                <div><dt>Reviewed by</dt><dd><?= e((string) ($dayOvertime['approved_name'] ?? '—')) ?></dd></div>
            </dl>
            <?php if (!empty($dayOvertime['manager_note'])): ?>
                <p class="emp-note">HR note: <?= e((string) $dayOvertime['manager_note']) ?></p>
            <?php endif; ?>
            <?= emp_rows_table($dayOvertime['rows'] ?? [], []) ?>
        <?php else: ?>
            <p class="emp-empty">No overtime report for this day.</p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
</div>

    <?php
    render_footer();
    exit;
}

/* ---------------------------------------------------------------- directory */
$q = search_query();
$departmentId = department_filter();
$show = (string) ($_GET['show'] ?? 'active');
if (!in_array($show, ['active', 'inactive', 'all'], true)) {
    $show = 'active';
}
$sort = (string) ($_GET['sort'] ?? 'name');
if (!in_array($sort, ['name', 'department', 'attendance'], true)) {
    $sort = 'name';
}

$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

$where = ["u.role = 'staff'"];
$params = [];
if ($show === 'active') {
    $where[] = 'u.active = 1';
} elseif ($show === 'inactive') {
    $where[] = 'u.active = 0';
}
if ($departmentId > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $departmentId;
}
[$searchSql, $searchParams] = people_search_sql($q);
if ($searchSql !== '') {
    $where[] = $searchSql;
    array_push($params, ...$searchParams);
}
$listStmt = db()->prepare(
    'SELECT u.id, u.name, u.username, u.position, u.photo, u.role, u.active,
            COALESCE(u.joined_on, DATE(u.created_at)) AS joined_on,
            u.department_id, d.name AS department_name
     FROM users u
     LEFT JOIN departments d ON d.id = u.department_id
     WHERE ' . implode(' AND ', $where)
);
$listStmt->execute($params);
$employees = $listStmt->fetchAll();
$ids = array_map(static fn($r) => (int) $r['id'], $employees);

$monthStats = emp_attendance_stats($ids, $monthStart, $rangeEnd);
$todayStatus = [];
if ($ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $tStmt = db()->prepare("SELECT user_id, status FROM attendance WHERE attendance_date = ? AND user_id IN ($ph)");
    $tStmt->execute(array_merge([$today], $ids));
    foreach ($tStmt->fetchAll() as $r) {
        $todayStatus[(int) $r['user_id']] = (string) $r['status'];
    }
}

usort($employees, static function (array $a, array $b) use ($sort, $monthStats): int {
    if ($sort === 'department') {
        $da = (string) ($a['department_name'] ?? '');
        $db = (string) ($b['department_name'] ?? '');
        if ($da !== $db) {
            return $da === '' ? 1 : ($db === '' ? -1 : strcasecmp($da, $db));
        }
    } elseif ($sort === 'attendance') {
        $ra = $monthStats[(int) $a['id']]['rate'] ?? null;
        $rb = $monthStats[(int) $b['id']]['rate'] ?? null;
        if ($ra !== $rb) {
            if ($ra === null) {
                return 1;
            }
            if ($rb === null) {
                return -1;
            }
            return $ra <=> $rb;
        }
    }
    return strcasecmp((string) $a['name'], (string) $b['name']);
});

$summary = ['staff' => 0, 'present' => 0.0, 'absent' => 0.0, 'excused' => 0, 'waiting' => 0];
$monthPresent = 0.0;
$monthAbsent = 0.0;
$workingToday = is_working_day($today);
foreach ($employees as $emp) {
    if (!(int) $emp['active']) {
        continue;
    }
    $summary['staff']++;
    $st = $todayStatus[(int) $emp['id']] ?? null;
    if ($st === 'present') {
        $summary['present']++;
    } elseif ($st === 'absent') {
        $summary['absent']++;
    } elseif ($st === 'half_day') {
        $summary['present'] += 0.5;
        $summary['absent'] += 0.5;
    } elseif ($st === 'leave' || $st === 'sick') {
        $summary['excused']++;
    } elseif ($workingToday && (string) $emp['joined_on'] <= $today) {
        $summary['waiting']++;
    }
    $monthPresent += $monthStats[(int) $emp['id']]['present'];
    $monthAbsent += $monthStats[(int) $emp['id']]['absent'];
}
$monthRate = ($monthPresent + $monthAbsent) > 0 ? $monthPresent / ($monthPresent + $monthAbsent) * 100 : null;

$pager = paginate(count($employees), 15);
$pageRows = array_slice($employees, $pager['offset'], $pager['per_page']);

$lastAdvance = [];
$lastLogin = [];
if ($pageRows) {
    $pageIds = array_map(static fn($r) => (int) $r['id'], $pageRows);
    $ph = implode(',', array_fill(0, count($pageIds), '?'));
    $aStmt = db()->prepare("SELECT user_id, MAX(submitted_at) AS last_at FROM reports WHERE type = 'advance' AND user_id IN ($ph) GROUP BY user_id");
    $aStmt->execute($pageIds);
    foreach ($aStmt->fetchAll() as $r) {
        $lastAdvance[(int) $r['user_id']] = (string) $r['last_at'];
    }
    $names = array_map(static fn($r) => (string) $r['username'], $pageRows);
    try {
        $ph = implode(',', array_fill(0, count($names), '?'));
        $lStmt = db()->prepare("SELECT username, MAX(attempted_at) AS last_at FROM login_attempts WHERE success = 1 AND username IN ($ph) GROUP BY username");
        $lStmt->execute($names);
        foreach ($lStmt->fetchAll() as $r) {
            $lastLogin[(string) $r['username']] = (string) $r['last_at'];
        }
    } catch (Throwable $e) {
        $lastLogin = [];
    }
}

$queryExtra = array_filter([
    'q' => $q !== '' ? $q : null,
    'department_id' => $departmentId > 0 ? $departmentId : null,
    'show' => $show !== 'active' ? $show : null,
    'sort' => $sort !== 'name' ? $sort : null,
    'month' => $monthParam !== substr($today, 0, 7) ? $monthParam : null,
], static fn($v) => $v !== null);

$activeFilters = [];
if ($q !== '') {
    $activeFilters['“' . $q . '”'] = 'q';
}
if ($departmentId > 0) {
    foreach ($departments as $dept) {
        if ((int) $dept['id'] === $departmentId) {
            $activeFilters[(string) $dept['name']] = 'department_id';
        }
    }
}
if ($show === 'inactive') {
    $activeFilters['inactive only'] = 'show';
}
$emptyHtml = ui_filtered_empty('employees', 'manager/employees.php', $queryExtra, $activeFilters, 'Add staff under Users to see them here.');

render_header('Employees', $user);
$monthTone = emp_rate_tone($monthRate);
?>
<div class="dash emp">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>HR directory<?= $canManage ? '' : ' · View only' ?> · <?= e($today) ?></p>
                <h1>Employees <em>directory</em></h1>
                <p class="dash-lede">Look up anyone’s details, today’s status, and attendance for <?= e($monthLabel) ?>. Open a profile to see their calendar and daily reports.</p>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Attendance · <?= e($monthDt->format('M')) ?></p>
                <strong><?= $monthRate === null ? '—' : e((string) round($monthRate)) . '%' ?></strong>
                <p><?= e(emp_num($summary['present'])) ?> present · <?= e(emp_num($summary['absent'])) ?> absent</p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Filters</p>
                <h2>Find employees</h2>
            </div>
        </div>
        <form method="get" class="emp-filters">
            <label class="<?= e(ui_label()) ?> sm:col-span-2 lg:col-span-1">Search
                <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, employee ID, or position">
            </label>
            <label class="<?= e(ui_label()) ?>">Department
                <select class="<?= e(ui_input()) ?>" name="department_id">
                    <option value="0">All departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= (int) $dept['id'] ?>" <?= $departmentId === (int) $dept['id'] ? 'selected' : '' ?>><?= e((string) $dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Month
                <input class="<?= e(ui_input()) ?>" type="month" name="month" value="<?= e($monthParam) ?>" max="<?= e(substr($today, 0, 7)) ?>">
            </label>
            <label class="<?= e(ui_label()) ?>">Sort by
                <select class="<?= e(ui_input()) ?>" name="sort">
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                    <option value="department" <?= $sort === 'department' ? 'selected' : '' ?>>Department</option>
                    <option value="attendance" <?= $sort === 'attendance' ? 'selected' : '' ?>>Lowest attendance first</option>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">Show
                <select class="<?= e(ui_input()) ?>" name="show">
                    <option value="active" <?= $show === 'active' ? 'selected' : '' ?>>Active employees</option>
                    <option value="inactive" <?= $show === 'inactive' ? 'selected' : '' ?>>Inactive employees</option>
                    <option value="all" <?= $show === 'all' ? 'selected' : '' ?>>Everyone</option>
                </select>
            </label>
            <div class="emp-filter-actions sm:col-span-2 lg:col-span-5">
                <button class="dash-btn dash-btn-primary" type="submit">Apply</button>
                <a class="dash-btn dash-btn-secondary" href="<?= e(emp_url([])) ?>">Reset</a>
            </div>
        </form>
    </section>

    <section class="dash-stats emp-stats" aria-label="Today summary">
        <div class="dash-stat">
            <span>Active employees</span>
            <strong><?= $summary['staff'] ?></strong>
        </div>
        <div class="dash-stat dash-stat--present">
            <span>Present today</span>
            <strong><?= e(emp_num($summary['present'])) ?></strong>
        </div>
        <div class="dash-stat dash-stat--absent">
            <span>Absent today</span>
            <strong><?= e(emp_num($summary['absent'])) ?></strong>
        </div>
        <div class="dash-stat">
            <span>Leave / Sick today</span>
            <strong><?= $summary['excused'] ?></strong>
        </div>
        <div class="dash-stat dash-stat--warn">
            <span>Not in yet</span>
            <strong><?= $summary['waiting'] ?></strong>
        </div>
        <div class="dash-stat <?= e($monthTone['stat']) ?>">
            <span>Attendance · <?= e($monthDt->format('M')) ?></span>
            <strong><?= $monthRate === null ? '—' : e((string) round($monthRate)) . '%' ?></strong>
        </div>
    </section>

    <section class="dash-panel">
        <?php if (!$pageRows): ?>
            <?= $emptyHtml ?>
        <?php else: ?>
        <div class="emp-list-mobile space-y-3">
            <?php foreach ($pageRows as $emp): ?>
                <?php $s = $monthStats[(int) $emp['id']]; ?>
                <a class="emp-list-card" href="<?= e(emp_url(['id' => (int) $emp['id'], 'month' => $queryExtra['month'] ?? null])) ?>">
                    <div class="emp-list-top">
                        <div class="flex items-start gap-3 min-w-0">
                            <?= user_avatar($emp, 'h-12 w-12 text-sm') ?>
                            <div class="min-w-0">
                                <div class="emp-list-name"><?= e((string) $emp['name']) ?></div>
                                <div class="emp-list-sub"><?= e(user_position($emp)) ?> · <?= e((string) ($emp['department_name'] ?? 'No department')) ?></div>
                            </div>
                        </div>
                        <?= emp_today_pill($emp, $todayStatus[(int) $emp['id']] ?? null, $today, $statusLabels) ?>
                    </div>
                    <div class="emp-list-bottom">
                        <span><?= e((string) $emp['username']) ?></span>
                        <?= emp_rate_bar($s['rate']) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="emp-table-wrap emp-directory-wrap">
            <table class="emp-table emp-directory">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Employee ID</th>
                        <th>Department</th>
                        <th>Today</th>
                        <th>Attendance · <?= e($monthDt->format('M')) ?></th>
                        <th>Absences</th>
                        <th>Last Advance</th>
                        <th>Last sign-in</th>
                        <th><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pageRows as $emp): ?>
                    <?php
                    $s = $monthStats[(int) $emp['id']];
                    $profileUrl = emp_url(['id' => (int) $emp['id'], 'month' => $queryExtra['month'] ?? null]);
                    ?>
                    <tr>
                        <td>
                            <a class="flex items-center gap-3" href="<?= e($profileUrl) ?>">
                                <?= user_avatar($emp, 'h-10 w-10 text-xs') ?>
                                <span class="min-w-0">
                                    <span class="block font-medium text-foreground hover:underline"><?= e((string) $emp['name']) ?></span>
                                    <span class="block text-xs text-muted-foreground"><?= e(user_position($emp)) ?></span>
                                </span>
                            </a>
                        </td>
                        <td class="font-mono text-xs"><?= e((string) $emp['username']) ?></td>
                        <td><?= e((string) ($emp['department_name'] ?? '—')) ?></td>
                        <td><?= emp_today_pill($emp, $todayStatus[(int) $emp['id']] ?? null, $today, $statusLabels) ?></td>
                        <td><?= emp_rate_bar($s['rate']) ?></td>
                        <td><span class="<?= $s['absent'] > 0 ? 'font-semibold text-destructive' : 'text-muted-foreground' ?>"><?= e(emp_num($s['absent'])) ?></span></td>
                        <td class="whitespace-nowrap"><span class="text-muted-foreground"><?= e(emp_when($lastAdvance[(int) $emp['id']] ?? null)) ?></span></td>
                        <td class="whitespace-nowrap"><span class="text-muted-foreground"><?= e(emp_when($lastLogin[(string) $emp['username']] ?? null)) ?></span></td>
                        <td class="text-right">
                            <a class="font-medium text-primary hover:underline" href="<?= e($profileUrl) ?>">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php render_pagination('manager/employees.php', $pager, $queryExtra, 'Employees pagination'); ?>
        <?php endif; ?>
    </section>
</div>
<?php render_footer(); ?>
