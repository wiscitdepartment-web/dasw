<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$settings = get_settings();
$today = today_date();
ensure_absent_for_date($today);

if ($user['role'] === 'manager') {
    $deptCount = (int) db()->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    $staffCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND active = 1")->fetchColumn();

    $attStmt = db()->prepare(
        "SELECT status, COUNT(*) AS c FROM attendance WHERE attendance_date = ? GROUP BY status"
    );
    $attStmt->execute([$today]);
    $att = ['present' => 0, 'absent' => 0];
    foreach ($attStmt->fetchAll() as $row) {
        $att[$row['status']] = (int) $row['c'];
    }
    $pendingLate = pending_late_request_count();

    render_header('Manager Dashboard', $user);
    ?>
    <section class="<?= e(ui_panel()) ?>">
        <h1 class="text-2xl font-bold text-slate-900">Manager dashboard</h1>
        <p class="mt-1 text-sm text-slate-500">Today · <?= e($today) ?> · Advance deadline <?= e(substr($settings['advance_deadline'], 0, 5)) ?></p>
        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Departments</div>
                <div class="mt-1 text-2xl font-bold text-slate-900"><?= $deptCount ?></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active staff</div>
                <div class="mt-1 text-2xl font-bold text-slate-900"><?= $staffCount ?></div>
            </div>
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-blue-700">Present today</div>
                <div class="mt-1 text-2xl font-bold text-blue-900"><?= $att['present'] ?></div>
            </div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Absent today</div>
                <div class="mt-1 text-2xl font-bold text-rose-900"><?= $att['absent'] ?></div>
            </div>
        </div>
        <?php if ($pendingLate > 0): ?>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                <span class="font-semibold"><?= (int) $pendingLate ?> late Advance request<?= $pendingLate === 1 ? '' : 's' ?> pending review.</span>
                <a class="font-semibold underline" href="<?= e(base_url('manager/late_requests.php')) ?>">Review →</a>
            </div>
        <?php endif; ?>
        <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap">
            <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('manager/compliance.php')) ?>">Compliance overview</a>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/attendance.php')) ?>">Attendance board</a>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/matches.php')) ?>">Match board</a>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/users.php')) ?>">Manage users</a>
        </div>
    </section>
    <?php
    $digest = manager_daily_digest($today);
    $month = $digest['month'];
    ?>
    <section class="<?= e(ui_panel()) ?>">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-slate-900">Daily digest · <?= e($today) ?></h2>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-400"><?= (int) $staffCount ?> active staff</span>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <a href="<?= e(base_url('manager/attendance.php')) ?>" class="group rounded-xl border border-rose-200 bg-rose-50 p-4 hover:bg-rose-100">
                <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Absent today</div>
                <div class="mt-1 text-2xl font-bold text-rose-900"><?= (int) $digest['absent'] ?></div>
            </a>
            <a href="<?= e(base_url('manager/attendance.php')) ?>" class="group rounded-xl border border-violet-200 bg-violet-50 p-4 hover:bg-violet-100">
                <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">On leave / sick</div>
                <div class="mt-1 text-2xl font-bold text-violet-900"><?= (int) $digest['excused'] ?></div>
            </a>
            <a href="<?= e(base_url('manager/late_requests.php')) ?>" class="group rounded-xl border border-amber-200 bg-amber-50 p-4 hover:bg-amber-100">
                <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Late requests</div>
                <div class="mt-1 text-2xl font-bold text-amber-900"><?= (int) $digest['pendingLate'] ?></div>
            </a>
            <a href="<?= e(base_url('manager/compliance.php')) ?>" class="group rounded-xl border border-sky-200 bg-sky-50 p-4 hover:bg-sky-100">
                <div class="text-xs font-semibold uppercase tracking-wide text-sky-700">Missing Daily SOW</div>
                <div class="mt-1 text-2xl font-bold text-sky-900"><?= (int) $digest['missingSow'] ?></div>
            </a>
        </div>
        <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Month to date · <?= e(substr($today, 0, 7)) ?></div>
            <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-slate-700">
                <span><strong class="text-blue-900"><?= (int) $month['present'] ?></strong> days present</span>
                <span><strong class="text-rose-900"><?= (int) $month['absent'] ?></strong> absent</span>
                <span><strong class="text-violet-900"><?= (int) $month['excused'] ?></strong> excused</span>
                <span><strong class="text-slate-900"><?= (int) $month['totalDays'] ?></strong> total</span>
            </div>
        </div>
    </section>
    <section class="<?= e(ui_panel()) ?>">
        <h2 class="text-lg font-bold text-slate-900">Policy announcement</h2>
        <div class="mt-3 whitespace-pre-wrap rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-950"><?= e($settings['announcement']) ?></div>
    </section>
    <?php
    render_footer();
    exit;
}

$advance = fetch_report((int) $user['id'], $today, 'advance');
$actual = fetch_report((int) $user['id'], $today, 'actual');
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
$actualOpen = is_submission_open($user, $today, $settings['actual_deadline']);
$advanceSecondsLeft = seconds_until_deadline($today, $settings['advance_deadline']);
$actualSecondsLeft = seconds_until_deadline($today, $settings['actual_deadline']);
$workingDay = is_working_day($today);

// This-week summary for the staff panel
$weekSummary = staff_weekly_summary((int) $user['id'], $today);

// Only auto-absent after deadline when NOT on join-day grace
if (!$joinGrace && !$advance && !is_before_deadline($today, $settings['advance_deadline']) && !$attendance) {
    ensure_absent_for_date($today);
    $attStmt->execute([(int) $user['id'], $today]);
    $attendance = $attStmt->fetchColumn() ?: null;
}

render_header('Dashboard', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Hello, <?= e($user['name']) ?></h1>
    <p class="mt-1 text-sm text-slate-500"><?= e($user['department_name'] ?? 'No department') ?> · Today <?= e($today) ?></p>

    <?php if (!$workingDay): ?>
        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Today is a <strong>non-working day</strong> (weekend/holiday). Attendance is not required.
        </div>
    <?php endif; ?>

    <?php if ($joinGrace): ?>
        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
            <strong>First-day grace:</strong> you are not marked Absent today. Submit Advance &amp; Daily SOW anytime until midnight
            (including after <?= e(substr($settings['actual_deadline'], 0, 5)) ?>).
        </div>
    <?php elseif ($workingDay && !$advance && $advanceOpen): ?>
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3"
             data-countdown-seconds="<?= (int) $advanceSecondsLeft ?>">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-800">Advance deadline countdown</div>
            <div class="mt-1 flex flex-wrap items-baseline gap-2">
                <span class="text-2xl font-bold text-amber-950" data-countdown-display><?= e(format_countdown($advanceSecondsLeft)) ?></span>
                <span class="text-sm text-amber-800">· due by <?= e(substr($settings['advance_deadline'], 0, 5)) ?></span>
            </div>
            <p class="mt-1 text-xs text-amber-800">Submit Advance before the deadline to mark attendance Present.</p>
        </div>
    <?php elseif ($workingDay && !$advance && !$advanceOpen): ?>
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
            <div class="text-xs font-semibold uppercase tracking-wide text-rose-800">Advance deadline</div>
            <p class="mt-1 text-sm font-semibold text-rose-900">Deadline passed — attendance marked Absent if not submitted.</p>
        </div>
    <?php endif; ?>

    <?php if ($advance && !$actual && $actualOpen): ?>
        <div class="mt-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3"
             data-countdown-seconds="<?= (int) max(0, $actualSecondsLeft) ?>">
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-800">Daily SOW countdown</div>
            <div class="mt-1 flex flex-wrap items-baseline gap-2">
                <span class="text-xl font-bold text-sky-950" data-countdown-display><?= e(format_countdown(max(0, $actualSecondsLeft))) ?></span>
                <span class="text-sm text-sky-800">· due by <?= e(substr($settings['actual_deadline'], 0, 5)) ?><?= $joinGrace ? ' (grace until midnight)' : '' ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="mt-4 flex flex-wrap gap-2">
        <?php
        $attLabels = attendance_status_labels();
        if ($attendance !== null && isset($attLabels[$attendance])):
        ?>
            <?= ui_pill($attendance, 'Attendance: ' . $attLabels[$attendance]) ?>
        <?php elseif ($joinGrace): ?>
            <?= ui_pill('due', 'Attendance: First-day grace') ?>
        <?php else: ?>
            <?= ui_pill('due', 'Attendance: Pending Advance') ?>
        <?php endif; ?>

        <?php if ($advance): ?>
            <?= ui_pill('submitted', 'Advance: Submitted') ?>
        <?php elseif ($advanceOpen): ?>
            <?= ui_pill('due', 'Advance: Open' . ($joinGrace ? ' (grace)' : ' · due by ' . substr($settings['advance_deadline'], 0, 5))) ?>
        <?php else: ?>
            <?= ui_pill('absent', 'Advance: Missed') ?>
        <?php endif; ?>

        <?php if ($actual): ?>
            <?= ui_pill('submitted', 'Daily SOW: Submitted') ?>
        <?php elseif ($actualOpen): ?>
            <?= ui_pill('due', 'Daily SOW: Open' . ($joinGrace ? ' (grace)' : ' · due by ' . substr($settings['actual_deadline'], 0, 5))) ?>
        <?php else: ?>
            <?= ui_pill('missing', 'Daily SOW: Missing') ?>
        <?php endif; ?>
    </div>
    <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap">
        <a class="<?= e(ui_btn()) ?>" href="<?= e(base_url('advance.php')) ?>"><?= $advance ? 'View / Update Advance' : 'Submit Advance' ?></a>
        <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('actual.php')) ?>"><?= $actual ? 'View / Update Daily SOW' : 'Submit Daily SOW' ?></a>
        <?php if (!$advance && $advanceOpen && is_working_day($today) && !$joinGrace): ?>
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('late_request.php')) ?>">Late Advance request</a>
        <?php endif; ?>
        <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('history.php')) ?>">History &amp; match</a>
    </div>
</section>
<section class="<?= e(ui_panel()) ?>">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-slate-900">This week</h2>
        <a class="text-sm font-semibold text-blue-800 underline hover:text-blue-900" href="<?= e(base_url('history.php')) ?>">View history →</a>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <?php
        $stateStyles = [
            'present' => 'border-blue-200 bg-blue-100 text-blue-900',
            'absent' => 'border-rose-200 bg-rose-100 text-rose-900',
            'leave' => 'border-violet-200 bg-violet-100 text-violet-900',
            'sick' => 'border-sky-200 bg-sky-100 text-sky-900',
            'half_day' => 'border-indigo-200 bg-indigo-100 text-indigo-900',
            'pending' => 'border-orange-200 bg-orange-100 text-orange-900',
            'closed' => 'border-slate-200 bg-slate-100 text-slate-600',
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
            $cls = $stateStyles[$d['state']] ?? 'border-slate-200 bg-slate-100 text-slate-600';
        ?>
        <div class="relative rounded-xl border px-3 py-2 text-center <?= e($cls) ?><?= $d['date'] === $today ? ' ring-2 ring-blue-400/60' : '' ?>"
             title="<?= e($d['date'] . ' · ' . ($stateTitles[$d['state']] ?? $d['state'])) ?>">
            <div class="text-[10px] font-bold uppercase tracking-wide"><?= e(substr($d['label'], 0, 2)) ?></div>
            <div class="mt-0.5 text-sm font-bold"><?= e(substr($d['date'], 8, 2)) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-4 grid grid-cols-3 gap-3 text-sm">
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-3 py-2">
            <div class="text-xs font-semibold uppercase tracking-wide text-blue-700">Present</div>
            <div class="mt-0.5 text-xl font-bold text-blue-900"><?= (int) $weekSummary['counts']['present'] ?></div>
        </div>
        <div class="rounded-xl border border-violet-200 bg-violet-50 px-3 py-2">
            <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Excused</div>
            <div class="mt-0.5 text-xl font-bold text-violet-900"><?= (int) $weekSummary['counts']['excused'] ?></div>
        </div>
        <div class="rounded-xl border border-orange-200 bg-orange-50 px-3 py-2">
            <div class="text-xs font-semibold uppercase tracking-wide text-orange-700">Missed</div>
            <div class="mt-0.5 text-xl font-bold text-orange-900"><?= (int) $weekSummary['counts']['missed'] ?></div>
        </div>
    </div>
    <?php if ((int) $weekSummary['counts']['pending'] > 0): ?>
        <p class="mt-3 text-xs text-slate-500"><?= (int) $weekSummary['counts']['pending'] ?> day<?= $weekSummary['counts']['pending'] === 1 ? '' : 's' ?> still pending this week.</p>
    <?php endif; ?>
</section>
<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-bold text-slate-900">Mandatory notice</h2>
    <div class="mt-3 whitespace-pre-wrap rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-950"><?= e($settings['announcement']) ?></div>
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
                el.classList.remove('border-amber-200', 'bg-amber-50', 'border-sky-200', 'bg-sky-50');
                el.classList.add('border-rose-200', 'bg-rose-50');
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
