<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$today = today_date();
$settings = get_settings();
$existing = fetch_late_request((int) $user['id'], $today);
$advance = fetch_report((int) $user['id'], $today, 'advance');
$beforeDeadline = is_before_deadline($today, $settings['advance_deadline']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($advance) {
        flash('error', 'Advance already submitted. Late request not needed.');
        redirect('dashboard.php');
    }
    if (!$beforeDeadline) {
        flash('error', 'Late requests must be filed before the Advance deadline.');
        redirect('late_request.php');
    }
    if ($existing) {
        flash('error', 'You already submitted a late request for today.');
        redirect('late_request.php');
    }
    if (!is_working_day($today)) {
        flash('error', 'Today is a non-working day.');
        redirect('dashboard.php');
    }

    $reason = trim((string) ($_POST['reason'] ?? ''));
    if ($reason === '') {
        flash('error', 'Please enter a reason.');
        redirect('late_request.php');
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO late_requests (user_id, request_date, reason, status, created_at)
             VALUES (?, ?, ?, \'pending\', ?)'
        );
        $stmt->execute([(int) $user['id'], $today, $reason, now_dt()->format('Y-m-d H:i:s')]);
        flash('success', 'Late request submitted. Waiting for Manager review.');
    } catch (Throwable $e) {
        flash('error', 'Could not save request. Ask Manager to run sql/migrate_v1_1.php');
    }
    redirect('late_request.php');
}

render_header('Late Advance request', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Late Advance request</h1>
    <p class="mt-1 text-sm text-slate-500">
        Notify Manager before the Advance deadline (<?= e(substr($settings['advance_deadline'], 0, 5)) ?>)
        if you cannot submit on time. Manager may mark you Present with a note.
    </p>

    <?php if ($advance): ?>
        <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            Advance already submitted for today. No late request needed.
        </div>
    <?php elseif ($existing): ?>
        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <div class="mb-2"><?= ui_pill($existing['status'] === 'approved' ? 'present' : ($existing['status'] === 'rejected' ? 'absent' : 'due'), $existing['status']) ?></div>
            <p class="text-sm text-slate-700"><strong>Your reason:</strong> <?= e($existing['reason']) ?></p>
            <?php if (!empty($existing['manager_note'])): ?>
                <p class="mt-2 text-sm text-slate-600"><strong>Manager note:</strong> <?= e($existing['manager_note']) ?></p>
            <?php endif; ?>
            <p class="mt-2 text-xs text-slate-500">Submitted <?= e($existing['created_at']) ?></p>
        </div>
    <?php elseif (!$beforeDeadline): ?>
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            Advance deadline has passed. Late requests can only be filed before <?= e(substr($settings['advance_deadline'], 0, 5)) ?>.
        </div>
    <?php else: ?>
        <form method="post" class="mt-5 space-y-4">
            <?= csrf_field() ?>
            <label class="<?= e(ui_label()) ?>">Reason
                <textarea class="<?= e(ui_input()) ?>" name="reason" rows="4" required placeholder="Briefly explain why Advance will be late..."></textarea>
            </label>
            <button class="<?= e(ui_btn()) ?>" type="submit">Submit late request</button>
        </form>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
