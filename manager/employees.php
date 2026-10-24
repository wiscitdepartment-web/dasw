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

/** @return array{text:string,bar:string} */
function emp_rate_tone(?float $rate): array
{
    if ($rate === null) {
        return ['text' => 'text-muted-foreground', 'bar' => 'bg-muted'];
    }
    if ($rate >= 90) {
        return ['text' => 'text-primary', 'bar' => 'bg-primary'];
    }
    if ($rate >= 75) {
        return ['text' => 'text-amber-700', 'bar' => 'bg-amber-500'];
    }
    return ['text' => 'text-destructive', 'bar' => 'bg-destructive'];
}

function emp_rate_bar(?float $rate): string
{
    $tone = emp_rate_tone($rate);
    $width = $rate === null ? 0 : max(2, min(100, (int) round($rate)));
    return '<div class="flex items-center gap-2">'
        . '<div class="h-2 w-20 overflow-hidden rounded-full bg-muted" aria-hidden="true"><div class="h-full rounded-full ' . e($tone['bar']) . '" style="width:' . $width . '%"></div></div>'
        . '<span class="text-sm font-semibold ' . e($tone['text']) . '">' . ($rate === null ? '—' : e((string) round($rate)) . '%') . '</span>'
        . '</div>';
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
        return '<p class="text-sm text-muted-foreground">No tasks entered.</p>';
    }
    $html = '<div class="overflow-x-auto rounded-lg border border-border"><table class="w-full min-w-[560px] border-collapse"><thead><tr>'
        . '<th class="' . e(ui_th()) . ' w-36">Time</th>'
        . '<th class="' . e(ui_th()) . '">Scope of work</th>'
        . '<th class="' . e(ui_th()) . ' w-16">QTY</th>'
        . '<th class="' . e(ui_th()) . ' w-16">%</th>'
        . '<th class="' . e(ui_th()) . '">Remarks</th>'
        . '</tr></thead><tbody>';
    foreach ($filled as $r) {
        $slot = (string) ($r['time_slot'] ?? '');
        $html .= '<tr class="odd:bg-white even:bg-muted/40">'
            . '<td class="' . e(ui_td()) . ' whitespace-nowrap"><span class="text-muted-foreground">' . e($labels[$slot] ?? $slot) . '</span></td>'
            . '<td class="' . e(ui_td()) . '">' . nl2br(e((string) ($r['scope_of_work'] ?? ''))) . '</td>'
            . '<td class="' . e(ui_td()) . '">' . e((string) ($r['qty'] ?? '')) . '</td>'
            . '<td class="' . e(ui_td()) . '">' . e((string) ($r['percent'] ?? '')) . '</td>'
            . '<td class="' . e(ui_td()) . '"><span class="text-muted-foreground">' . nl2br(e((string) ($r['remarks'] ?? ''))) . '</span></td>'
            . '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function emp_today_pill(array $emp, ?string $status, string $today, array $statusLabels): string
{
    if (!(int) $emp['active']) {
        return ui_pill('empty', 'Inactive');
    }
    if ($status !== null) {
        return ui_pill($status, $statusLabels[$status] ?? $status);
    }
    if ((string) $emp['joined_on'] > $today) {
        return ui_pill('empty', 'Not started');
    }
    if (!is_working_day($today)) {
        return ui_pill('empty', 'Day off');
    }
    if ((string) $emp['joined_on'] === $today) {
        return ui_pill('due', 'First day');
    }
    return ui_pill('due', 'Not in yet');
}

$statCard = 'rounded-lg border p-3 sm:p-4';
$statLabel = 'text-[10px] font-medium uppercase tracking-wide sm:text-xs';
$statValue = 'mt-1 text-xl font-semibold sm:text-2xl';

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
        'present' => 'border-primary/30 bg-primary/10 text-primary',
        'absent' => 'border-destructive/30 bg-destructive/10 text-destructive',
        'leave' => 'border-violet-200 bg-violet-50 text-violet-800',
        'sick' => 'border-sky-200 bg-sky-50 text-sky-900',
        'half_day' => 'border-indigo-200 bg-indigo-50 text-indigo-900',
        'pending' => 'border-amber-300 bg-amber-50 text-amber-900',
        'start' => 'border-amber-300 bg-amber-50 text-amber-900',
        'off' => 'border-border bg-muted/60 text-muted-foreground',
        'future' => 'border-dashed border-border bg-card text-muted-foreground/60',
        'before' => 'border-dashed border-border bg-card text-muted-foreground/60',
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
<div class="mb-3">
    <a class="<?= e(ui_btn('link')) ?>" href="<?= e(emp_url([])) ?>">← All employees</a>
</div>

<section class="<?= e(ui_panel()) ?>">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-center gap-4">
            <?= user_avatar($emp, 'h-20 w-20 text-2xl sm:h-24 sm:w-24') ?>
            <div class="min-w-0">
                <h1 class="text-xl font-semibold tracking-tight text-foreground sm:text-2xl"><?= e((string) $emp['name']) ?></h1>
                <p class="text-sm text-muted-foreground"><?= e(user_position($emp)) ?> · <?= e((string) ($emp['department_name'] ?? 'No department')) ?></p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <?= emp_today_pill($emp, $todayStatus, $today, $statusLabels) ?>
                    <?= (int) $emp['active'] ? ui_pill('present', 'Active account') : ui_pill('absent', 'Inactive account') ?>
                    <?php if ($canManage && (int) $emp['must_change_password']): ?>
                        <?= ui_pill('pending', 'Temporary password not changed') ?>
                    <?php endif; ?>
                    <?php if (empty($emp['photo'])): ?>
                        <?= ui_pill('empty', 'No photo yet') ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:justify-end">
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('manager/reports.php?' . http_build_query(['employee' => $employeeId, 'from' => max($monthStart, $joined), 'to' => $rangeEnd]))) ?>">Full report</a>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/attendance.php?' . http_build_query(['date' => $day !== '' ? $day : $today, 'q' => (string) $emp['username']]))) ?>">Attendance board</a>
            <?php if ($canManage): ?>
                <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/users.php?' . http_build_query(['q' => (string) $emp['username'], 'active' => 'all']))) ?>">Edit account</a>
                <?php if (!empty($emp['photo'])): ?>
                    <form method="post" class="col-span-2 sm:col-span-1" onsubmit="return confirm('Remove this employee\'s photo?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_photo">
                        <input type="hidden" name="employee_id" value="<?= (int) $emp['id'] ?>">
                        <button class="<?= e(ui_btn('secondary')) ?> text-destructive" type="submit">Remove photo</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-border pt-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
        <div>
            <dt class="text-xs text-muted-foreground">Employee ID</dt>
            <dd class="mt-0.5 font-mono font-medium text-foreground"><?= e((string) $emp['username']) ?></dd>
        </div>
        <div>
            <dt class="text-xs text-muted-foreground">Department</dt>
            <dd class="mt-0.5 font-medium text-foreground"><?= e((string) ($emp['department_name'] ?? '—')) ?></dd>
        </div>
        <div>
            <dt class="text-xs text-muted-foreground">Hire date</dt>
            <dd class="mt-0.5 font-medium text-foreground"><?= $hired !== '' ? e(emp_when($hired, 'M j, Y')) : '<span class="text-muted-foreground">Not set</span>' ?></dd>
        </div>
        <div>
            <dt class="text-xs text-muted-foreground">Using DASW since</dt>
            <dd class="mt-0.5 font-medium text-foreground"><?= e(emp_when($joined, 'M j, Y')) ?></dd>
        </div>
        <div>
            <dt class="text-xs text-muted-foreground">Time with company</dt>
            <dd class="mt-0.5 font-medium text-foreground"><?= e(emp_tenure($hired !== '' ? $hired : $joined, $today)) ?></dd>
        </div>
        <div>
            <dt class="text-xs text-muted-foreground">Last Advance</dt>
            <dd class="mt-0.5 font-medium text-foreground"><?= e(emp_when($lastAdvance)) ?></dd>
        </div>
        <div>
            <dt class="text-xs text-muted-foreground">Last sign-in</dt>
            <dd class="mt-0.5 font-medium text-foreground"><?= e(emp_when($lastLogin)) ?></dd>
        </div>
    </dl>
</section>

<section class="<?= e(ui_panel()) ?>">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-foreground"><?= e($monthLabel) ?></h2>
            <p class="text-sm text-muted-foreground"><?= $expectedDays ?> working day<?= $expectedDays === 1 ? '' : 's' ?> counted so far (start date is a grace day).</p>
        </div>
        <div class="flex gap-2">
            <a class="<?= e(ui_btn('secondary')) ?> !w-auto" href="<?= e(emp_url($base + ['month' => $prevMonth])) ?>">← Prev</a>
            <?php if ($hasNextMonth): ?>
                <a class="<?= e(ui_btn('secondary')) ?> !w-auto" href="<?= e(emp_url($base + ['month' => $nextMonth])) ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>

    <?php $tone = emp_rate_tone($stats['rate']); ?>
    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-6">
        <div class="<?= e($statCard) ?> border-border bg-card">
            <div class="<?= e($statLabel) ?> text-muted-foreground">Attendance rate</div>
            <div class="<?= e($statValue) ?> <?= e($tone['text']) ?>"><?= $stats['rate'] === null ? '—' : e((string) round($stats['rate'])) . '%' ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-primary/20 bg-primary/5">
            <div class="<?= e($statLabel) ?> text-primary">Present</div>
            <div class="<?= e($statValue) ?> text-primary"><?= e(emp_num($stats['present'])) ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-destructive/20 bg-destructive/5">
            <div class="<?= e($statLabel) ?> text-destructive">Absent</div>
            <div class="<?= e($statValue) ?> text-destructive"><?= e(emp_num($stats['absent'])) ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-border bg-muted/50">
            <div class="<?= e($statLabel) ?> text-muted-foreground">Leave / Sick</div>
            <div class="<?= e($statValue) ?> text-foreground"><?= (int) $stats['excused'] ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-border bg-card">
            <div class="<?= e($statLabel) ?> text-muted-foreground">Accomplishment filed</div>
            <div class="<?= e($statValue) ?> text-foreground"><?= $darCount ?><span class="text-sm font-normal text-muted-foreground"> / <?= $advCount ?> Advance</span></div>
        </div>
        <div class="<?= e($statCard) ?> border-amber-300 bg-amber-50">
            <div class="<?= e($statLabel) ?> text-amber-800">Overtime</div>
            <div class="<?= e($statValue) ?> text-amber-950"><?= $otCounts['approved'] ?><span class="text-sm font-normal text-amber-800"> approved<?= $otCounts['pending'] ? ' · ' . $otCounts['pending'] . ' pending' : '' ?></span></div>
        </div>
    </div>

    <div class="mt-5">
        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-medium uppercase tracking-wide text-muted-foreground sm:text-xs">
            <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow): ?>
                <div class="py-1"><?= e($dow) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="grid grid-cols-7 gap-1" role="grid" aria-label="Attendance calendar for <?= e($monthLabel) ?>">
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
                $cls = 'relative flex min-h-[52px] flex-col items-center justify-center rounded-md border text-xs font-semibold transition-colors sm:min-h-[64px] '
                    . ($cellTone[$stateKey] ?? $cellTone['off'])
                    . ($cell === $day ? ' ring-2 ring-accent ring-offset-1' : '');
                $clickable = $cell <= $rangeEnd && $cell >= $joined;
                ?>
                <?php if ($clickable): ?>
                    <a class="<?= e($cls) ?> hover:brightness-95" href="<?= e(emp_url($base + ['month' => $monthParam, 'day' => $cell])) ?>#day" title="<?= e($title) ?>" aria-label="<?= e($title) ?>">
                <?php else: ?>
                    <div class="<?= e($cls) ?>" title="<?= e($title) ?>">
                <?php endif; ?>
                        <span class="text-sm sm:text-base"><?= (int) substr($cell, 8, 2) ?></span>
                        <?php if ($stateShort !== ''): ?>
                            <span class="text-[10px] font-medium leading-none"><?= e($stateShort) ?></span>
                        <?php endif; ?>
                        <?php if ($hasDar || $otStatus): ?>
                            <span class="absolute right-1 top-1 flex gap-0.5" aria-hidden="true">
                                <?php if ($hasDar): ?><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span><?php endif; ?>
                                <?php if ($otStatus): ?><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span><?php endif; ?>
                            </span>
                        <?php endif; ?>
                <?php if ($clickable): ?>
                    </a>
                <?php else: ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
            <span><strong class="text-primary">P</strong> Present</span>
            <span><strong class="text-destructive">A</strong> Absent</span>
            <span><strong class="text-violet-800">L</strong> Leave</span>
            <span><strong class="text-sky-900">S</strong> Sick</span>
            <span><strong class="text-indigo-900">½</strong> Half-day</span>
            <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span> Accomplishment filed</span>
            <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Overtime filed</span>
            <span>Gray = day off · Click a day to see its reports</span>
        </div>
    </div>
</section>

<?php if ($day !== ''): ?>
    <?php [$dk, $dLabel] = $dayState($day); ?>
<section class="<?= e(ui_panel()) ?>" id="day">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold tracking-tight text-foreground"><?= e(emp_when($day, 'l, F j, Y')) ?></h2>
        <div class="flex flex-wrap gap-2">
            <?= ui_pill(isset($statusLabels[$dk]) ? $dk : ($dk === 'off' ? 'empty' : 'due'), $dLabel) ?>
            <?php if (!empty($dayFlags['overtime'])): ?><?= ui_pill('pending', 'Overtime') ?><?php endif; ?>
            <?php if (!empty($dayFlags['undertime'])): ?><?= ui_pill('pending', 'Undertime') ?><?php endif; ?>
        </div>
    </div>
    <?php if (!empty($attMap[$day]['note'])): ?>
        <p class="mt-1 text-sm italic text-muted-foreground"><?= e((string) $attMap[$day]['note']) ?></p>
    <?php endif; ?>

    <div class="mt-5 space-y-6">
        <div>
            <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-semibold text-foreground">Advance (planned work)</h3>
                <span class="text-xs text-muted-foreground"><?= $dayAdvance ? 'Submitted ' . e(emp_when((string) $dayAdvance['submitted_at'], 'g:i A')) : 'Not submitted' ?></span>
            </div>
            <?= $dayAdvance ? emp_rows_table($dayAdvance['rows'] ?? [], $qfLabels) : '<p class="text-sm text-muted-foreground">No Advance for this day.</p>' ?>
        </div>
        <div>
            <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-semibold text-foreground">Daily Accomplishment Report</h3>
                <span class="text-xs text-muted-foreground"><?= $dayActual ? 'Submitted ' . e(emp_when((string) $dayActual['submitted_at'], 'g:i A')) : 'Not submitted' ?></span>
            </div>
            <?= $dayActual ? emp_rows_table($dayActual['rows'] ?? [], $qfLabels) : '<p class="text-sm text-muted-foreground">No accomplishment report for this day.</p>' ?>
        </div>
        <div>
            <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-semibold text-foreground">Overtime</h3>
                <?php if ($dayOvertime): ?>
                    <?= ui_pill(match ((string) $dayOvertime['status']) { 'approved' => 'present', 'rejected' => 'absent', default => 'pending' }, ucfirst((string) $dayOvertime['status'])) ?>
                <?php else: ?>
                    <span class="text-xs text-muted-foreground">Not filed</span>
                <?php endif; ?>
            </div>
            <?php if ($dayOvertime): ?>
                <dl class="mb-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-muted-foreground">Project</dt><dd class="font-medium"><?= e((string) ($dayOvertime['project'] ?: '—')) ?></dd></div>
                    <div><dt class="text-xs text-muted-foreground">Time in / out</dt><dd class="font-medium"><?= e(emp_when((string) ($dayOvertime['time_in'] ?? ''), 'g:i A')) ?> – <?= e(emp_when((string) ($dayOvertime['time_out'] ?? ''), 'g:i A')) ?></dd></div>
                    <div><dt class="text-xs text-muted-foreground">Requested by</dt><dd class="font-medium"><?= e((string) ($dayOvertime['requested_by'] ?: '—')) ?></dd></div>
                    <div><dt class="text-xs text-muted-foreground">Reviewed by</dt><dd class="font-medium"><?= e((string) ($dayOvertime['approved_name'] ?? '—')) ?></dd></div>
                </dl>
                <?php if (!empty($dayOvertime['manager_note'])): ?>
                    <p class="mb-3 text-sm italic text-muted-foreground">HR note: <?= e((string) $dayOvertime['manager_note']) ?></p>
                <?php endif; ?>
                <?= emp_rows_table($dayOvertime['rows'] ?? [], []) ?>
            <?php else: ?>
                <p class="text-sm text-muted-foreground">No overtime report for this day.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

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
<section class="<?= e(ui_panel()) ?>">
    <div class="<?= e(ui_card_header()) ?>">
        <h1 class="<?= e(ui_card_title()) ?>">Employees</h1>
        <p class="<?= e(ui_card_desc()) ?>">Look up anyone’s details, today’s status, and attendance for <?= e($monthLabel) ?>. Open a profile to see their calendar and daily reports.<?= $canManage ? '' : ' View only.' ?></p>
    </div>

    <form method="get" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <label class="<?= e(ui_label()) ?> lg:col-span-2">Search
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
        <div class="grid grid-cols-2 gap-2 sm:col-span-2 lg:col-span-4 lg:max-w-xs">
            <button class="<?= e(ui_btn()) ?>" type="submit">Apply</button>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(emp_url([])) ?>">Reset</a>
        </div>
    </form>

    <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-6">
        <div class="<?= e($statCard) ?> border-border bg-card">
            <div class="<?= e($statLabel) ?> text-muted-foreground">Active employees</div>
            <div class="<?= e($statValue) ?> text-foreground"><?= $summary['staff'] ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-primary/20 bg-primary/5">
            <div class="<?= e($statLabel) ?> text-primary">Present today</div>
            <div class="<?= e($statValue) ?> text-primary"><?= e(emp_num($summary['present'])) ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-destructive/20 bg-destructive/5">
            <div class="<?= e($statLabel) ?> text-destructive">Absent today</div>
            <div class="<?= e($statValue) ?> text-destructive"><?= e(emp_num($summary['absent'])) ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-border bg-muted/50">
            <div class="<?= e($statLabel) ?> text-muted-foreground">Leave / Sick today</div>
            <div class="<?= e($statValue) ?> text-foreground"><?= $summary['excused'] ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-amber-300 bg-amber-50">
            <div class="<?= e($statLabel) ?> text-amber-800">Not in yet</div>
            <div class="<?= e($statValue) ?> text-amber-950"><?= $summary['waiting'] ?></div>
        </div>
        <div class="<?= e($statCard) ?> border-border bg-card">
            <div class="<?= e($statLabel) ?> text-muted-foreground">Attendance · <?= e($monthDt->format('M')) ?></div>
            <div class="<?= e($statValue) ?> <?= e($monthTone['text']) ?>"><?= $monthRate === null ? '—' : e((string) round($monthRate)) . '%' ?></div>
        </div>
    </div>
</section>

<section class="<?= e(ui_panel()) ?>">
    <?php if (!$pageRows): ?>
        <?= $emptyHtml ?>
    <?php else: ?>
    <div class="space-y-3 md:hidden">
        <?php foreach ($pageRows as $emp): ?>
            <?php $s = $monthStats[(int) $emp['id']]; ?>
            <a class="block rounded-lg border border-border bg-muted/40 p-3 hover:bg-muted" href="<?= e(emp_url(['id' => (int) $emp['id'], 'month' => $queryExtra['month'] ?? null])) ?>">
                <div class="flex items-start gap-3">
                    <?= user_avatar($emp, 'h-12 w-12 text-sm') ?>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-foreground"><?= e((string) $emp['name']) ?></div>
                                <div class="truncate text-xs text-muted-foreground"><?= e(user_position($emp)) ?> · <?= e((string) ($emp['department_name'] ?? 'No department')) ?></div>
                            </div>
                            <?= emp_today_pill($emp, $todayStatus[(int) $emp['id']] ?? null, $today, $statusLabels) ?>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span class="font-mono"><?= e((string) $emp['username']) ?></span>
                            <?= emp_rate_bar($s['rate']) ?>
                        </div>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="hidden overflow-x-auto rounded-lg border border-border md:block">
        <table class="w-full min-w-[900px] border-collapse">
            <thead>
                <tr>
                    <th class="<?= e(ui_th()) ?>">Employee</th>
                    <th class="<?= e(ui_th()) ?>">Employee ID</th>
                    <th class="<?= e(ui_th()) ?>">Department</th>
                    <th class="<?= e(ui_th()) ?>">Today</th>
                    <th class="<?= e(ui_th()) ?>">Attendance · <?= e($monthDt->format('M')) ?></th>
                    <th class="<?= e(ui_th()) ?>">Absences</th>
                    <th class="<?= e(ui_th()) ?>">Last Advance</th>
                    <th class="<?= e(ui_th()) ?>">Last sign-in</th>
                    <th class="<?= e(ui_th()) ?>"><span class="sr-only">Open</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pageRows as $emp): ?>
                <?php
                $s = $monthStats[(int) $emp['id']];
                $profileUrl = emp_url(['id' => (int) $emp['id'], 'month' => $queryExtra['month'] ?? null]);
                ?>
                <tr class="odd:bg-white even:bg-muted/40 hover:bg-muted">
                    <td class="<?= e(ui_td()) ?>">
                        <a class="flex items-center gap-3" href="<?= e($profileUrl) ?>">
                            <?= user_avatar($emp, 'h-10 w-10 text-xs') ?>
                            <span class="min-w-0">
                                <span class="block font-medium text-foreground hover:underline"><?= e((string) $emp['name']) ?></span>
                                <span class="block text-xs text-muted-foreground"><?= e(user_position($emp)) ?></span>
                            </span>
                        </a>
                    </td>
                    <td class="<?= e(ui_td()) ?> font-mono text-xs"><?= e((string) $emp['username']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= e((string) ($emp['department_name'] ?? '—')) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= emp_today_pill($emp, $todayStatus[(int) $emp['id']] ?? null, $today, $statusLabels) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= emp_rate_bar($s['rate']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><span class="<?= $s['absent'] > 0 ? 'font-semibold text-destructive' : 'text-muted-foreground' ?>"><?= e(emp_num($s['absent'])) ?></span></td>
                    <td class="<?= e(ui_td()) ?> whitespace-nowrap"><span class="text-muted-foreground"><?= e(emp_when($lastAdvance[(int) $emp['id']] ?? null)) ?></span></td>
                    <td class="<?= e(ui_td()) ?> whitespace-nowrap"><span class="text-muted-foreground"><?= e(emp_when($lastLogin[(string) $emp['username']] ?? null)) ?></span></td>
                    <td class="<?= e(ui_td()) ?> text-right">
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
<?php render_footer(); ?>
