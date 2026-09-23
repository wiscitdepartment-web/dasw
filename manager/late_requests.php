<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $managerNote = trim((string) ($_POST['manager_note'] ?? ''));

    $stmt = db()->prepare(
        'SELECT lr.*, u.name AS staff_name
         FROM late_requests lr
         JOIN users u ON u.id = lr.user_id
         WHERE lr.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $req = $stmt->fetch();
    if (!$req || $req['status'] !== 'pending') {
        flash('error', 'Request not found or already reviewed.');
        redirect('manager/late_requests.php');
    }

    $now = now_dt();
    if ($action === 'approve') {
        $upd = db()->prepare(
            'UPDATE late_requests
             SET status = \'approved\', manager_note = ?, reviewed_by = ?, reviewed_at = ?
             WHERE id = ?'
        );
        $upd->execute([
            $managerNote !== '' ? $managerNote : 'Approved late Advance request',
            (int) $user['id'],
            $now->format('Y-m-d H:i:s'),
            $id,
        ]);
        mark_present(
            (int) $req['user_id'],
            $req['request_date'],
            null,
            $now,
            $managerNote !== '' ? $managerNote : 'Late request approved'
        );
        flash('success', 'Approved — ' . $req['staff_name'] . ' marked Present.');
    } elseif ($action === 'reject') {
        $upd = db()->prepare(
            'UPDATE late_requests
             SET status = \'rejected\', manager_note = ?, reviewed_by = ?, reviewed_at = ?
             WHERE id = ?'
        );
        $upd->execute([
            $managerNote !== '' ? $managerNote : 'Rejected',
            (int) $user['id'],
            $now->format('Y-m-d H:i:s'),
            $id,
        ]);
        flash('success', 'Rejected late request for ' . $req['staff_name'] . '.');
    }
    redirect('manager/late_requests.php');
}

$status = (string) ($_GET['status'] ?? 'pending');
if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
    $status = 'pending';
}

$sql = 'SELECT lr.*, u.name AS staff_name, d.name AS department_name
        FROM late_requests lr
        JOIN users u ON u.id = lr.user_id
        LEFT JOIN departments d ON d.id = u.department_id';
$params = [];
if ($status !== 'all') {
    $sql .= ' WHERE lr.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY lr.created_at DESC LIMIT 100';
$stmt = db()->prepare($sql);
try {
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    $rows = [];
    flash('error', 'Late requests table missing. Open sql/migrate_v1_1.php once.');
}

render_header('Late requests', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Late Advance requests</h1>
    <p class="mt-1 text-sm text-slate-500">Approve to mark Present with a note (policy: notify before deadline).</p>
    <form method="get" class="mt-4 flex flex-wrap gap-2">
        <?php foreach (['pending', 'approved', 'rejected', 'all'] as $s): ?>
            <a class="<?= e(ui_btn($status === $s ? 'primary' : 'secondary')) ?>"
               href="<?= e(base_url('manager/late_requests.php?status=' . $s)) ?>"><?= e(ucfirst($s)) ?></a>
        <?php endforeach; ?>
    </form>
</section>

<section class="<?= e(ui_panel()) ?>">
    <?php if (!$rows): ?>
        <p class="text-sm text-slate-500">No requests in this filter.</p>
    <?php endif; ?>
    <div class="space-y-3">
        <?php foreach ($rows as $r): ?>
            <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-900"><?= e($r['staff_name']) ?></div>
                        <div class="text-xs text-slate-500"><?= e($r['department_name'] ?? '—') ?> · <?= e($r['request_date']) ?></div>
                    </div>
                    <?= ui_pill($r['status'] === 'approved' ? 'present' : ($r['status'] === 'rejected' ? 'absent' : 'due'), $r['status']) ?>
                </div>
                <p class="mt-3 text-sm text-slate-700"><?= e($r['reason']) ?></p>
                <p class="mt-1 text-xs text-slate-500">Submitted <?= e($r['created_at']) ?></p>
                <?php if ($r['status'] === 'pending'): ?>
                    <form method="post" class="mt-3 grid gap-3 sm:grid-cols-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <label class="<?= e(ui_label()) ?> sm:col-span-2">Manager note
                            <input class="<?= e(ui_input()) ?>" type="text" name="manager_note" placeholder="Optional note">
                        </label>
                        <button class="<?= e(ui_btn()) ?>" type="submit" name="action" value="approve">Approve → Present</button>
                        <button class="<?= e(ui_btn('danger')) ?>" type="submit" name="action" value="reject">Reject</button>
                    </form>
                <?php elseif (!empty($r['manager_note'])): ?>
                    <p class="mt-2 text-sm text-slate-600"><strong>Note:</strong> <?= e($r['manager_note']) ?></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php render_footer(); ?>
