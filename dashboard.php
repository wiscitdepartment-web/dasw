<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

function dash_pill(string $variant, string $text): string
{
    $variant = in_array($variant, ['ok', 'warn', 'bad', 'muted'], true) ? $variant : 'muted';
    return '<span class="dash-pill dash-pill--' . $variant . '">' . e($text) . '</span>';
}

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
    $digest = manager_daily_digest($today);
    $month = $digest['month'];

    render_header($isDirector ? 'Board monitoring' : 'Manager Dashboard', $user);
    ?>
<div class="dash">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span><?= $isDirector ? 'Board of Directors · View only' : 'HR Command Center' ?> · <?= e($today) ?></p>
                <h1><?= $isDirector ? 'Board <em>monitoring</em>' : 'Manager <em>dashboard</em>' ?></h1>
                <p class="dash-lede">Live attendance and daily operations — <?= e(format_day_count((float) $att['present'])) ?> present and <?= e(format_day_count((float) $att['absent'])) ?> absent today.</p>
                <div class="dash-actions">
                    <a class="dash-btn dash-btn-primary" href="<?= e(base_url('manager/reports.php')) ?>">Employee reports</a>
                    <a class="dash-btn dash-btn-line" href="<?= e(base_url('manager/attendance.php')) ?>">Attendance board</a>
                    <a class="dash-btn dash-btn-line" href="<?= e(base_url('manager/employees.php')) ?>">Employees</a>
                    <?php if (!$isDirector): ?>
                        <a class="dash-btn dash-btn-line" href="<?= e(base_url('manager/users.php')) ?>">Manage users</a>
                    <?php endif; ?>
                </div>
            </div>
            <aside class="dash-hero-card" aria-label="Today at a glance">
                <p class="dash-hero-card-label">Advance deadline</p>
                <strong><?= e(advance_deadline_label($settings)) ?></strong>
                <p>On-time Advance submission marks staff Present for the day.</p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard" aria-hidden="true"></div>

    <section class="dash-stats" aria-label="Today's totals">
        <article class="dash-stat">
            <span>Departments</span>
            <strong><?= $deptCount ?></strong>
            <small>Active org units</small>
        </article>
        <article class="dash-stat">
            <span>Active staff</span>
            <strong><?= $staffCount ?></strong>
            <small>Role: staff</small>
        </article>
        <article class="dash-stat dash-stat--present">
            <span>Present today</span>
            <strong><?= e(format_day_count((float) $att['present'])) ?></strong>
            <small>Full + half days</small>
        </article>
        <article class="dash-stat dash-stat--absent">
            <span>Absent today</span>
            <strong><?= e(format_day_count((float) $att['absent'])) ?></strong>
            <small>Full + half days</small>
        </article>
    </section>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker">Daily digest</p>
                <h2><?= e($today) ?></h2>
            </div>
            <span class="dash-chip"><?= (int) $staffCount ?> active staff</span>
        </div>
        <div class="dash-digest-grid">
            <a class="dash-digest" href="<?= e(base_url('manager/attendance.php')) ?>">
                <span>Absent today</span>
                <strong><?= e(format_day_count($digest['absent'])) ?></strong>
                <small>Needs follow-up</small>
            </a>
            <a class="dash-digest" href="<?= e(base_url('manager/attendance.php')) ?>">
                <span>On leave / sick</span>
                <strong><?= (int) $digest['excused'] ?></strong>
                <small>Excused days</small>
            </a>
            <a class="dash-digest" href="<?= e(base_url('manager/attendance.php?status=pending')) ?>">
                <span>Not in yet</span>
                <strong><?= (int) $digest['not_in'] ?></strong>
                <small>Still pending</small>
            </a>
        </div>
        <div class="dash-month">
            <span>Month to date · <?= e(substr($today, 0, 7)) ?></span>
            <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-foreground">
                <span><strong class="text-primary"><?= e(format_day_count($month['present'])) ?></strong> days present</span>
                <span><strong class="text-destructive"><?= e(format_day_count($month['absent'])) ?></strong> absent</span>
                <span><strong><?= (int) $month['excused'] ?></strong> excused</span>
                <span><strong><?= e(format_day_count($month['totalDays'])) ?></strong> total</span>
            </div>
        </div>
    </section>

    <section class="dash-panel dash-panel-dark">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker">Policy announcement</p>
                <h2>Mandatory notice</h2>
            </div>
        </div>
        <div class="dash-prose"><?= e($settings['announcement']) ?></div>
    </section>
</div>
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

$attLabels = attendance_status_labels();
$stateTitles = [
    'present' => 'Present',
    'absent' => 'Absent',
    'leave' => 'On leave',
    'sick' => 'Sick',
    'half_day' => 'Half-day',
    'pending' => 'Pending advance',
    'closed' => 'Advance not submitted',
];

$attendanceLabel = $attendance !== null && isset($attLabels[$attendance])
    ? $attLabels[$attendance]
    : ($joinGrace ? 'First-day grace' : ($exempt === 'not_started' ? 'Starts ' . date('M j', strtotime(user_joined_on($user))) : ($exempt === 'day_off' ? 'Day off' : 'Pending Advance')));
$attendanceVariant = $attendance === 'present' ? 'ok' : ($attendance === 'absent' ? 'bad' : ($attendance === 'half_day' ? 'warn' : 'muted'));

$advanceStatusText = $advance
    ? ($afternoonOpen ? 'Afternoon Advance · half-day' : 'Advance submitted')
    : ($afternoonOpen
        ? 'Afternoon window open'
        : ($advanceOpen && in_array($exempt, [null, 'first_day'], true)
            ? 'Advance open'
            : ($exemptCopy !== null ? $exemptCopy['pill'] : 'Advance missed')));
$advanceVariant = $advance ? ($afternoonOpen ? 'warn' : 'ok') : ($afternoonOpen || ($advanceOpen && in_array($exempt, [null, 'first_day'], true)) ? 'warn' : ($exemptCopy !== null ? 'muted' : 'bad'));

render_header('Dashboard', $user);
?>
<div class="dash">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hello">
                <a class="dash-avatar" href="<?= e(base_url('profile.php')) ?>" title="My profile"><?= user_avatar($user, 'h-16 w-16 text-base') ?></a>
                <div>
                    <p class="dash-kicker"><span class="dash-dot"></span>Staff dashboard · <?= e($today) ?></p>
                    <h1>Hello, <?= e($user['name']) ?></h1>
                    <p class="dash-lede"><?= e($user['department_name'] ?? 'No department') ?> · Today <?= e($today) ?></p>
                </div>
            </div>
            <aside class="dash-hero-card" aria-label="Today status">
                <p class="dash-hero-card-label">Attendance</p>
                <strong><?= e($attendanceLabel) ?></strong>
                <p><?= dash_pill($advanceVariant, 'Advance: ' . $advanceStatusText) ?></p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard" aria-hidden="true"></div>

    <?php if (user_photo_file((int) $user['id']) === null): ?>
        <div class="dash-alert dash-alert--info">
            <strong>Add your photo</strong>
            <p>Upload a clear photo of your face so HR and the Board can recognize you. <a href="<?= e(base_url('profile.php')) ?>">Go to My profile</a></p>
        </div>
    <?php endif; ?>

    <?php if (!$workingDay): ?>
        <div class="dash-alert">
            <strong>Non-working day</strong>
            <p>Today is a non-working day (weekend/holiday). Attendance is not required.</p>
        </div>
    <?php endif; ?>

    <?php if ($joinGrace): ?>
        <div class="dash-alert dash-alert--info">
            <strong>First-day grace</strong>
            <p>You are not marked Absent today. Advance is only open from 12:00 AM to <?= e(advance_deadline_label($settings)) ?> the same day.</p>
        </div>
    <?php elseif ($exemptCopy !== null && $exempt !== 'day_off'): ?>
        <div class="dash-alert dash-alert--info">
            <strong>No Advance needed today</strong>
            <p><?= e($exemptCopy['text']) ?></p>
        </div>
    <?php elseif ($workingDay && !$advance && $advanceOpen): ?>
        <div class="dash-alert" data-countdown-seconds="<?= (int) $advanceSecondsLeft ?>">
            <strong>Advance deadline countdown</strong>
            <div class="dash-countdown">
                <strong data-countdown-display><?= e(format_countdown($advanceSecondsLeft)) ?></strong>
                <span>· due by <?= e(advance_deadline_label($settings)) ?></span>
            </div>
            <p>Advance is open from 12:00 AM until the deadline today. Submit it to mark attendance Present.</p>
        </div>
    <?php elseif ($afternoonOpen && !$advance): ?>
        <div class="dash-alert" data-countdown-seconds="<?= (int) $afternoonSecondsLeft ?>">
            <strong>Missed the <?= e(advance_deadline_label($settings)) ?> cut-off · Half-day still possible</strong>
            <div class="dash-countdown">
                <strong data-countdown-display><?= e(format_countdown($afternoonSecondsLeft)) ?></strong>
                <span>· afternoon Advance due by <?= e($afternoonCutoff) ?></span>
            </div>
            <p>Submit your plan for 1:00 – 5:00 PM before <?= e($afternoonCutoff) ?> and today is recorded as a Half-day instead of Absent.</p>
        </div>
    <?php elseif ($workingDay && !$advance && !$advanceOpen && $exempt === null): ?>
        <div class="dash-alert dash-alert--bad">
            <strong>Advance deadline</strong>
            <p>Deadline passed — attendance marked Absent if not submitted.</p>
        </div>
    <?php endif; ?>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker">Today</p>
                <h2>Actions</h2>
            </div>
        </div>
        <div class="dash-pills">
            <?php if ($attendance !== null && isset($attLabels[$attendance])): ?>
                <?= dash_pill($attendanceVariant, 'Attendance: ' . $attLabels[$attendance]) ?>
            <?php elseif ($joinGrace): ?>
                <?= dash_pill('warn', 'Attendance: First-day grace') ?>
            <?php elseif ($exempt === 'not_started'): ?>
                <?= dash_pill('muted', 'Attendance: Starts ' . date('M j', strtotime(user_joined_on($user)))) ?>
            <?php elseif ($exempt === 'day_off'): ?>
                <?= dash_pill('muted', 'Attendance: Day off') ?>
            <?php else: ?>
                <?= dash_pill('warn', 'Attendance: Pending Advance') ?>
            <?php endif; ?>

            <?php if ($advance && $afternoonOpen): ?>
                <?= dash_pill('warn', 'Advance: Afternoon (half-day)') ?>
            <?php elseif ($advance): ?>
                <?= dash_pill('ok', 'Advance: Submitted') ?>
            <?php elseif ($afternoonOpen): ?>
                <?= dash_pill('warn', 'Advance: Afternoon open · due by ' . $afternoonCutoff) ?>
            <?php elseif ($advanceOpen && in_array($exempt, [null, 'first_day'], true)): ?>
                <?= dash_pill('warn', 'Advance: Open' . ($joinGrace ? ' (grace)' : ' · due by ' . advance_deadline_label($settings))) ?>
            <?php elseif ($exemptCopy !== null): ?>
                <?= dash_pill('muted', 'Advance: ' . $exemptCopy['pill']) ?>
            <?php else: ?>
                <?= dash_pill('bad', 'Advance: Missed') ?>
            <?php endif; ?>
        </div>
        <div class="dash-actions">
            <?php if ($advance && ($advanceOpen || $afternoonOpen)): ?>
                <a class="dash-btn dash-btn-primary" href="<?= e(base_url('advance.php')) ?>">View / Update Advance</a>
            <?php elseif ($afternoonOpen): ?>
                <a class="dash-btn dash-btn-primary" href="<?= e(base_url('advance.php')) ?>">Submit afternoon Advance</a>
            <?php elseif ($advance): ?>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('advance.php')) ?>">View Advance</a>
            <?php elseif ($advanceOpen && in_array($exempt, [null, 'first_day'], true)): ?>
                <a class="dash-btn dash-btn-primary" href="<?= e(base_url('advance.php')) ?>">Submit Advance</a>
            <?php elseif ($exempt !== null): ?>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('advance.php')) ?>">Advance</a>
            <?php else: ?>
                <button type="button" class="dash-btn dash-btn-primary" data-deadline-lock>Submit Advance</button>
            <?php endif; ?>
            <?php
            $accomplishment = accomplishment_context($settings);
            $accomplishmentReport = fetch_report((int) $user['id'], $accomplishment['date'], 'actual');
            ?>
            <?php if ($accomplishment['open'] && !$accomplishmentReport): ?>
                <a class="dash-btn dash-btn-primary" href="<?= e(base_url('actual.php')) ?>">Submit Accomplishment</a>
            <?php elseif ($accomplishment['open']): ?>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('actual.php')) ?>">Update Accomplishment</a>
            <?php else: ?>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('actual.php')) ?>">Accomplishment</a>
            <?php endif; ?>
            <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('overtime.php')) ?>">Overtime</a>
            <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('history.php')) ?>">History</a>
        </div>
    </section>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker">This week</p>
                <h2>Weekly pulse</h2>
            </div>
            <a class="dash-link" href="<?= e(base_url('history.php')) ?>">View history →</a>
        </div>
        <div class="dash-week">
            <?php foreach ($weekSummary['days'] as $d):
                $dayState = (string) $d['state'];
                $dayClass = 'dash-day dash-day--' . preg_replace('/[^a-z_]/', '', $dayState) . ($d['date'] === $today ? ' dash-day--today' : '');
                $dayTitle = $d['date'] . ' · ' . ($stateTitles[$dayState] ?? $dayState);
            ?>
            <div class="<?= e($dayClass) ?>" title="<?= e($dayTitle) ?>">
                <small><?= e(substr($d['label'], 0, 2)) ?></small>
                <strong><?= e(substr($d['date'], 8, 2)) ?></strong>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="dash-week-stats">
            <div class="dash-week-stat">
                <span>Present</span>
                <strong><?= e(format_day_count($weekSummary['counts']['present'])) ?></strong>
            </div>
            <div class="dash-week-stat">
                <span>Excused</span>
                <strong><?= (int) $weekSummary['counts']['excused'] ?></strong>
            </div>
            <div class="dash-week-stat">
                <span>Missed</span>
                <strong><?= e(format_day_count($weekSummary['counts']['missed'])) ?></strong>
            </div>
        </div>
        <?php if ((int) $weekSummary['counts']['pending'] > 0): ?>
            <p class="mt-3 text-xs text-muted-foreground"><?= (int) $weekSummary['counts']['pending'] ?> day<?= $weekSummary['counts']['pending'] === 1 ? '' : 's' ?> still pending this week.</p>
        <?php endif; ?>
    </section>

    <section class="dash-panel dash-panel-dark">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker">Mandatory notice</p>
                <h2>Policy announcement</h2>
            </div>
        </div>
        <div class="dash-prose"><?= e($settings['announcement']) ?></div>
    </section>
</div>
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
                el.classList.add('is-expired');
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
