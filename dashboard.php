<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$settings = get_settings();
$today = today_date();
ensure_absent_backfill();

if (can_monitor($user)) {
    $isDirector = is_director($user);
    $deptCount = (int) db()->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    $staffCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND active = 1")->fetchColumn();

    $attStmt = db()->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN a.status = 'present' THEN 1 WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END), 0) AS present,
            COALESCE(SUM(CASE WHEN a.status = 'absent' THEN 1 WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END), 0) AS absent
         FROM attendance a
         JOIN users u ON u.id = a.user_id AND u.role = 'staff' AND u.active = 1
         WHERE a.attendance_date = ?"
    );
    $attStmt->execute([$today]);
    $att = $attStmt->fetch() ?: ['present' => 0, 'absent' => 0];

    render_header($isDirector ? 'Board monitoring' : 'Manager Dashboard', $user);
    ?>
    <section class="<?= e(ui_panel()) ?>">
        <div class="<?= e(ui_card_header()) ?>">
            <h1 class="<?= e(ui_card_title()) ?>"><?= $isDirector ? 'Board monitoring' : 'Manager dashboard' ?></h1>
            <p class="<?= e(ui_card_desc()) ?>">Today · <?= e($today) ?> · Advance deadline <?= e(advance_deadline_label($settings)) ?></p>
        </div>
        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-lg border border-border bg-muted/50 p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Departments</div>
                <div class="mt-1 text-2xl font-semibold text-foreground"><?= $deptCount ?></div>
            </div>
            <div class="rounded-lg border border-border bg-muted/50 p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Active staff</div>
                <div class="mt-1 text-2xl font-semibold text-foreground"><?= $staffCount ?></div>
            </div>
            <div class="rounded-lg border border-primary/20 bg-primary/5 p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-primary">Present today</div>
                <div class="mt-1 text-2xl font-semibold text-primary"><?= e(format_day_count((float) $att['present'])) ?></div>
            </div>
            <div class="rounded-lg border border-destructive/20 bg-destructive/5 p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-destructive">Absent today</div>
                <div class="mt-1 text-2xl font-semibold text-destructive"><?= e(format_day_count((float) $att['absent'])) ?></div>
            </div>
        </div>
        <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap">
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('manager/reports.php')) ?>">Employee reports</a>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/attendance.php')) ?>">Attendance board</a>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/employees.php')) ?>">Employees</a>
            <?php if (!$isDirector): ?>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/users.php')) ?>">Manage users</a>
            <?php endif; ?>
        </div>
    </section>
    <?php
    $digest = manager_daily_digest($today);
    $month = $digest['month'];
    ?>
    <section class="<?= e(ui_panel()) ?>">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold tracking-tight text-foreground">Daily digest · <?= e($today) ?></h2>
            <span class="text-xs font-medium uppercase tracking-wide text-muted-foreground"><?= (int) $staffCount ?> active staff</span>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
            <a href="<?= e(base_url('manager/attendance.php')) ?>" class="group rounded-lg border border-destructive/20 bg-destructive/5 p-4 hover:bg-destructive/10">
                <div class="text-xs font-medium uppercase tracking-wide text-destructive">Absent today</div>
                <div class="mt-1 text-2xl font-semibold text-destructive"><?= e(format_day_count($digest['absent'])) ?></div>
            </a>
            <a href="<?= e(base_url('manager/attendance.php')) ?>" class="group rounded-lg border border-border bg-muted/50 p-4 hover:bg-muted">
                <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">On leave / sick</div>
                <div class="mt-1 text-2xl font-semibold text-foreground"><?= (int) $digest['excused'] ?></div>
            </a>
            <a href="<?= e(base_url('manager/attendance.php?status=pending')) ?>" class="group rounded-lg border border-amber-300 bg-amber-50 p-4 hover:bg-amber-100">
                <div class="text-xs font-medium uppercase tracking-wide text-amber-800">Not in yet</div>
                <div class="mt-1 text-2xl font-semibold text-amber-950"><?= (int) $digest['not_in'] ?></div>
            </a>
        </div>
        <div class="mt-5 rounded-lg border border-border bg-muted/50 px-4 py-3">
            <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Month to date · <?= e(substr($today, 0, 7)) ?></div>
            <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-foreground">
                <span><strong class="text-primary"><?= e(format_day_count($month['present'])) ?></strong> days present</span>
                <span><strong class="text-destructive"><?= e(format_day_count($month['absent'])) ?></strong> absent</span>
                <span><strong><?= (int) $month['excused'] ?></strong> excused</span>
                <span><strong><?= e(format_day_count($month['totalDays'])) ?></strong> total</span>
            </div>
        </div>
    </section>
    <section class="<?= e(ui_panel()) ?>">
        <div class="<?= e(ui_card_header()) ?>">
            <h2 class="text-lg font-semibold tracking-tight text-foreground">Policy announcement</h2>
        </div>
        <?= ui_alert('warning', '', '<div class="whitespace-pre-wrap leading-relaxed">' . e($settings['announcement']) . '</div>') ?>
    </section>
    <?php
    render_footer();
    exit;
}

$advance = fetch_report((int) $user['id'], $today, 'advance');
$joinGrace = has_join_day_grace($user, $today);

// Clear stale auto-absent if today is their first-day grace
if ($joinGrace) {
    try {
        db()->prepare(
            "DELETE FROM attendance
             WHERE user_id = ? AND attendance_date = ? AND status = 'absent'"
        )->execute([(int) $user['id'], $today]);
    } catch (Throwable $e) {
        // ignore
    }
}

$attStmt = db()->prepare('SELECT status FROM attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
$attStmt->execute([(int) $user['id'], $today]);
$attendance = $attStmt->fetchColumn() ?: null;

$advanceOpen = is_submission_open($user, $today, $settings['advance_deadline']);
$advanceSecondsLeft = seconds_until_deadline($today, $settings['advance_deadline']);
$workingDay = is_working_day($today);

// This-week summary for the staff panel
$weekSummary = staff_weekly_summary((int) $user['id'], $today);

// Only auto-absent after deadline when NOT on join-day grace
if (!$joinGrace && !$advance && !is_before_deadline($today, $settings['advance_deadline']) && !$attendance) {
    ensure_absent_for_date($today);
    $attStmt->execute([(int) $user['id'], $today]);
    $attendance = $attStmt->fetchColumn() ?: null;
}

$exempt = $advance ? null : advance_exemption($user, $today);
$exemptCopy = $exempt !== null ? advance_exemption_copy($exempt, $user) : null;
$advanceWindow = advance_window($user, $today, $settings);
$afternoonOpen = $advanceWindow === 'afternoon';
$afternoonCutoff = format_clock(afternoon_advance_cutoff());
$afternoonSecondsLeft = seconds_until_deadline($today, afternoon_advance_cutoff());

render_header('Dashboard', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <div class="<?= e(ui_card_header()) ?> !flex-row items-center gap-3">
        <a href="<?= e(base_url('profile.php')) ?>" title="My profile"><?= user_avatar($user, 'h-12 w-12 text-sm') ?></a>
        <div>
            <h1 class="<?= e(ui_card_title()) ?>">Hello, <?= e($user['name']) ?></h1>
            <p class="<?= e(ui_card_desc()) ?>"><?= e($user['department_name'] ?? 'No department') ?> · Today <?= e($today) ?></p>
        </div>
    </div>
    <?php if (user_photo_file((int) $user['id']) === null): ?>
        <?= ui_alert('info', 'Add your photo', 'Upload a clear photo of your face so HR and the Board can recognize you. <a class="font-medium underline" href="' . e(base_url('profile.php')) . '">Go to My profile</a>', 'mt-2') ?>
    <?php endif; ?>

    <?php if (!$workingDay): ?>
        <?= ui_alert('default', '', 'Today is a <strong>non-working day</strong> (weekend/holiday). Attendance is not required.', 'mt-4') ?>
    <?php endif; ?>

    <?php if ($joinGrace): ?>
        <?= ui_alert('info', 'First-day grace', 'You are not marked Absent today. Advance is only open from 12:00 AM to ' . e(advance_deadline_label($settings)) . ' the same day.', 'mt-4') ?>
    <?php elseif ($exemptCopy !== null && $exempt !== 'day_off'): ?>
        <?= ui_alert('info', 'No Advance needed today', e($exemptCopy['text']), 'mt-4') ?>
    <?php elseif ($workingDay && !$advance && $advanceOpen): ?>
        <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-amber-950"
             data-countdown-seconds="<?= (int) $advanceSecondsLeft ?>">
            <div class="text-xs font-medium uppercase tracking-wide text-amber-800">Advance deadline countdown</div>
            <div class="mt-1 flex flex-wrap items-baseline gap-2">
                <span class="text-2xl font-semibold" data-countdown-display><?= e(format_countdown($advanceSecondsLeft)) ?></span>
                <span class="text-sm text-amber-800">· due by <?= e(advance_deadline_label($settings)) ?></span>
            </div>
            <p class="mt-1 text-xs text-amber-800">Advance is open from 12:00 AM until the deadline today. Submit it to mark attendance Present.</p>
        </div>
    <?php elseif ($afternoonOpen && !$advance): ?>
        <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-amber-950"
             data-countdown-seconds="<?= (int) $afternoonSecondsLeft ?>">
            <div class="text-xs font-medium uppercase tracking-wide text-amber-800">Missed the <?= e(advance_deadline_label($settings)) ?> cut-off · Half-day still possible</div>
            <div class="mt-1 flex flex-wrap items-baseline gap-2">
                <span class="text-2xl font-semibold" data-countdown-display><?= e(format_countdown($afternoonSecondsLeft)) ?></span>
                <span class="text-sm text-amber-800">· afternoon Advance due by <?= e($afternoonCutoff) ?></span>
            </div>
            <p class="mt-1 text-xs text-amber-800">Submit your plan for 1:00 – 5:00 PM before <?= e($afternoonCutoff) ?> and today is recorded as a Half-day instead of Absent.</p>
        </div>
    <?php elseif ($workingDay && !$advance && !$advanceOpen && $exempt === null): ?>
        <?= ui_alert('destructive', 'Advance deadline', 'Deadline passed — attendance marked Absent if not submitted.', 'mt-4') ?>
    <?php endif; ?>

    <div class="mt-4 flex flex-wrap gap-2">
        <?php
        $attLabels = attendance_status_labels();
        if ($attendance !== null && isset($attLabels[$attendance])):
        ?>
            <?= ui_pill($attendance, 'Attendance: ' . $attLabels[$attendance]) ?>
        <?php elseif ($joinGrace): ?>
            <?= ui_pill('due', 'Attendance: First-day grace') ?>
        <?php elseif ($exempt === 'not_started'): ?>
            <?= ui_pill('empty', 'Attendance: Starts ' . date('M j', strtotime(user_joined_on($user)))) ?>
        <?php elseif ($exempt === 'day_off'): ?>
            <?= ui_pill('empty', 'Attendance: Day off') ?>
        <?php else: ?>
            <?= ui_pill('due', 'Attendance: Pending Advance') ?>
        <?php endif; ?>

        <?php if ($advance && $afternoonOpen): ?>
            <?= ui_pill('submitted', 'Advance: Afternoon (half-day)') ?>
        <?php elseif ($advance): ?>
            <?= ui_pill('submitted', 'Advance: Submitted') ?>
        <?php elseif ($afternoonOpen): ?>
            <?= ui_pill('due', 'Advance: Afternoon open · due by ' . $afternoonCutoff) ?>
        <?php elseif ($advanceOpen && in_array($exempt, [null, 'first_day'], true)): ?>
            <?= ui_pill('due', 'Advance: Open' . ($joinGrace ? ' (grace)' : ' · due by ' . advance_deadline_label($settings))) ?>
        <?php elseif ($exemptCopy !== null): ?>
            <?= ui_pill('empty', 'Advance: ' . $exemptCopy['pill']) ?>
        <?php else: ?>
            <?= ui_pill('absent', 'Advance: Missed') ?>
        <?php endif; ?>
    </div>
    <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap">
        <?php if ($advance && ($advanceOpen || $afternoonOpen)): ?>
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('advance.php')) ?>">View / Update Advance</a>
        <?php elseif ($afternoonOpen): ?>
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('advance.php')) ?>">Submit afternoon Advance</a>
        <?php elseif ($advance): ?>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('advance.php')) ?>">View Advance</a>
        <?php elseif ($advanceOpen && in_array($exempt, [null, 'first_day'], true)): ?>
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('advance.php')) ?>">Submit Advance</a>
        <?php elseif ($exempt !== null): ?>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('advance.php')) ?>">Advance</a>
        <?php else: ?>
            <button type="button" class="<?= e(ui_btn()) ?>" data-deadline-lock>
                Submit Advance
            </button>
        <?php endif; ?>
        <?php
        $accomplishment = accomplishment_context($settings);
        $accomplishmentReport = fetch_report((int) $user['id'], $accomplishment['date'], 'actual');
        ?>
        <?php if ($accomplishment['open'] && !$accomplishmentReport): ?>
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('actual.php')) ?>">Submit Accomplishment</a>
        <?php elseif ($accomplishment['open']): ?>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('actual.php')) ?>">Update Accomplishment</a>
        <?php else: ?>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('actual.php')) ?>">Accomplishment</a>
        <?php endif; ?>
        <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('overtime.php')) ?>">Overtime</a>
        <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('history.php')) ?>">History</a>
    </div>
</section>
<section class="<?= e(ui_panel()) ?>">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold tracking-tight text-foreground">This week</h2>
        <a class="<?= e(ui_btn('link')) ?>" href="<?= e(base_url('history.php')) ?>">View history →</a>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <?php
        $stateStyles = [
            'present' => 'border-primary/20 bg-primary/10 text-primary',
            'absent' => 'border-destructive/20 bg-destructive/10 text-destructive',
            'leave' => 'border-border bg-muted text-foreground',
            'sick' => 'border-border bg-muted text-foreground',
            'half_day' => 'border-border bg-muted text-foreground',
            'pending' => 'border-amber-300 bg-amber-50 text-amber-950',
            'closed' => 'border-border bg-muted text-muted-foreground',
        ];
        $stateTitles = [
            'present' => 'Present',
            'absent' => 'Absent',
            'leave' => 'On leave',
            'sick' => 'Sick',
            'half_day' => 'Half-day',
            'pending' => 'Pending advance',
            'closed' => 'Advance not submitted',
        ];
        foreach ($weekSummary['days'] as $d):
            $cls = $stateStyles[$d['state']] ?? 'border-border bg-muted text-muted-foreground';
        ?>
        <div class="relative rounded-lg border px-3 py-2 text-center <?= e($cls) ?><?= $d['date'] === $today ? ' ring-2 ring-ring/60' : '' ?>"
             title="<?= e($d['date'] . ' · ' . ($stateTitles[$d['state']] ?? $d['state'])) ?>">
            <div class="text-[10px] font-semibold uppercase tracking-wide"><?= e(substr($d['label'], 0, 2)) ?></div>
            <div class="mt-0.5 text-sm font-semibold"><?= e(substr($d['date'], 8, 2)) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-4 grid grid-cols-3 gap-3 text-sm">
        <div class="rounded-lg border border-primary/20 bg-primary/5 px-3 py-2">
            <div class="text-xs font-medium uppercase tracking-wide text-primary">Present</div>
            <div class="mt-0.5 text-xl font-semibold text-primary"><?= e(format_day_count($weekSummary['counts']['present'])) ?></div>
        </div>
        <div class="rounded-lg border border-border bg-muted/50 px-3 py-2">
            <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Excused</div>
            <div class="mt-0.5 text-xl font-semibold text-foreground"><?= (int) $weekSummary['counts']['excused'] ?></div>
        </div>
        <div class="rounded-lg border border-accent/30 bg-accent/10 px-3 py-2">
            <div class="text-xs font-medium uppercase tracking-wide text-accent">Missed</div>
            <div class="mt-0.5 text-xl font-semibold text-accent"><?= e(format_day_count($weekSummary['counts']['missed'])) ?></div>
        </div>
    </div>
    <?php if ((int) $weekSummary['counts']['pending'] > 0): ?>
        <p class="mt-3 text-xs text-muted-foreground"><?= (int) $weekSummary['counts']['pending'] ?> day<?= $weekSummary['counts']['pending'] === 1 ? '' : 's' ?> still pending this week.</p>
    <?php endif; ?>
</section>
<section class="<?= e(ui_panel()) ?>">
    <div class="<?= e(ui_card_header()) ?>">
        <h2 class="text-lg font-semibold tracking-tight text-foreground">Mandatory notice</h2>
    </div>
    <?= ui_alert('warning', '', '<div class="whitespace-pre-wrap leading-relaxed">' . e($settings['announcement']) . '</div>') ?>
</section>
<script>
(function () {
    var blocks = document.querySelectorAll('[data-countdown-seconds]');
    if (!blocks.length) return;
    function fmt(sec) {
        if (sec <= 0) return 'Deadline passed';
        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        if (h > 0) return h + 'h ' + m + 'm left';
        if (m > 0) return m + 'm ' + s + 's left';
        return s + 's left';
    }
    blocks.forEach(function (el) {
        var remaining = parseInt(el.getAttribute('data-countdown-seconds') || '0', 10);
        var display = el.querySelector('[data-countdown-display]');
        if (!display) return;
        function tick() {
            display.textContent = fmt(remaining);
            if (remaining <= 0) {
                el.className = 'mt-4 rounded-lg border border-destructive/40 bg-destructive/5 px-4 py-3 text-destructive';
                return;
            }
            remaining -= 1;
            setTimeout(tick, 1000);
        }
        tick();
    });
})();
</script>
<?php render_footer(); ?>
