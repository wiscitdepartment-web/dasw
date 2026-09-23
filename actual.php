<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$settings = get_settings();
$today = today_date();
$advance = fetch_report((int) $user['id'], $today, 'advance');
$existing = fetch_report((int) $user['id'], $today, 'actual');
$open = is_submission_open($user, $today, $settings['actual_deadline']);
$joinGrace = has_join_day_grace($user, $today);

if (!$advance) {
    flash('error', 'Submit your Advance first before filing Daily SOW.');
    redirect('advance.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$open && $existing) {
        flash('error', 'Daily SOW deadline has passed. Editing is locked.');
        redirect('actual.php');
    }
    if (!$open && !$existing) {
        flash('error', 'Daily SOW deadline has passed.');
        redirect('dashboard.php');
    }

    $rows = rows_from_post($_POST);
    $error = validate_report_rows($rows);
    if ($error) {
        flash('error', $error);
        redirect('actual.php');
    }

    save_report((int) $user['id'], $today, 'actual', $rows, now_dt());
    flash('success', 'Daily SOW submitted. You can review Advance vs Actual in History.');
    redirect('history.php?date=' . urlencode($today));
}

if ($existing) {
    $rows = $existing['rows'];
} else {
    $rows = $advance['rows'];
}
$readonly = $existing && !$open;

render_header('Daily SOW', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <p class="text-sm text-slate-600">
        Accomplished scope of work (what you really did). Prefills from your Advance — edit what changed.
        Deadline: <strong class="text-slate-900"><?= e(substr($settings['actual_deadline'], 0, 5)) ?></strong>
    </p>
    <?php if ($joinGrace): ?>
        <div class="mt-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
            <strong>First-day grace:</strong> you can still submit Daily SOW until midnight today
            (even after <?= e(substr($settings['actual_deadline'], 0, 5)) ?>).
        </div>
    <?php endif; ?>
</section>
<?php
render_qf_report_form(
    base_url('actual.php'),
    'actual',
    $today,
    $rows,
    $user,
    (bool) $readonly,
    $existing ? 'Update Daily SOW' : 'Submit Daily SOW'
);
render_footer();
