<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$settings = get_settings();
$today = today_date();
$existing = fetch_report((int) $user['id'], $today, 'advance');
$open = is_submission_open($user, $today, $settings['advance_deadline']);
$joinGrace = has_join_day_grace($user, $today);
$readonly = (bool) ($existing && !$open);

$prevDay = previous_working_day($today);
$prevAdvance = $prevDay ? fetch_report((int) $user['id'], $prevDay, 'advance') : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'copy_previous') {
        if ($readonly) {
            flash('error', 'Advance is locked after the deadline.');
            redirect('advance.php');
        }
        if (!$prevAdvance) {
            flash('error', 'No previous working-day Advance to copy.');
            redirect('advance.php');
        }
        $_SESSION['advance_draft_rows'] = $prevAdvance['rows'];
        flash('success', 'Copied Advance from ' . $prevDay . '. Review and submit.');
        redirect('advance.php');
    }

    if ($action === 'discard_draft') {
        unset($_SESSION['advance_draft_rows']);
        flash('success', 'Draft discarded.');
        redirect('advance.php');
    }

    if (!$open && $existing) {
        flash('error', 'Advance deadline has passed. Editing is locked.');
        redirect('advance.php');
    }
    if (!$open && !$existing) {
        flash('error', 'Advance deadline has passed. You are marked absent for today.');
        ensure_absent_for_date($today);
        redirect('dashboard.php');
    }

    $rows = rows_from_post($_POST);
    $error = validate_report_rows($rows);
    if ($error) {
        flash('error', $error);
        redirect('advance.php');
    }

    unset($_SESSION['advance_draft_rows']);
    $now = now_dt();
    $reportId = save_report((int) $user['id'], $today, 'advance', $rows, $now);
    mark_present((int) $user['id'], $today, $reportId, $now);
    flash('success', 'Advance submitted. Attendance marked Present.');
    redirect('dashboard.php');
}

if (!$readonly && !empty($_SESSION['advance_draft_rows']) && is_array($_SESSION['advance_draft_rows'])) {
    $rows = $_SESSION['advance_draft_rows'];
} else {
    $rows = $existing['rows'] ?? empty_rows();
}

render_header('Advance Report', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <p class="text-sm text-slate-600">
        Planned scope of work for today. Submit before
        <strong class="text-slate-900"><?= e(substr($settings['advance_deadline'], 0, 5)) ?></strong>
        to mark attendance Present.
    </p>
    <?php if ($joinGrace): ?>
        <div class="mt-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-950">
            <strong>First-day grace:</strong> you won’t be auto-marked Absent today. You can still submit Advance
            (and Daily SOW) until midnight — including after <?= e(substr($settings['actual_deadline'], 0, 5)) ?>.
        </div>
    <?php endif; ?>
    <?php if (!$readonly && $prevAdvance): ?>
        <form method="post" action="<?= e(base_url('advance.php')) ?>" class="mt-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="copy_previous">
            <button class="<?= e(ui_btn('secondary')) ?>" type="submit">
                Copy previous Advance (<?= e($prevDay) ?>)
            </button>
            <p class="mt-2 text-xs text-slate-500">Fills today’s form from your last working-day Advance. Review, then submit.</p>
        </form>
    <?php elseif (!$readonly && $prevDay && !$prevAdvance): ?>
        <p class="mt-3 text-xs text-slate-500">No Advance found for previous working day (<?= e($prevDay) ?>).</p>
    <?php endif; ?>
    <?php if (!$readonly && !empty($_SESSION['advance_draft_rows'])): ?>
        <form method="post" action="<?= e(base_url('advance.php')) ?>" class="mt-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="discard_draft">
            <button class="text-sm font-semibold text-slate-600 underline hover:text-slate-900" type="submit">Discard copied draft</button>
        </form>
    <?php endif; ?>
</section>
<?php
render_qf_report_form(
    base_url('advance.php'),
    'advance',
    $today,
    $rows,
    $user,
    $readonly,
    $existing ? 'Update Advance' : 'Submit Advance'
);
render_footer();
