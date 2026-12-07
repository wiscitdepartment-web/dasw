<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_monitor();
$canApprove = is_manager($user);
ensure_overtime_tables();
$status = (string) ($_GET['status'] ?? 'pending');
if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
    $status = 'pending';
}
$viewId = (int) ($_GET['id'] ?? 0);

if ($canApprove && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = is_scalar($_POST['action'] ?? null) ? (string) $_POST['action'] : '';
    $note = is_scalar($_POST['manager_note'] ?? null) ? trim((string) $_POST['manager_note']) : '';
    $stmt = db()->prepare('SELECT * FROM overtime_reports WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('error', 'Overtime report not found.');
    } elseif ((string) $row['status'] !== 'pending') {
        flash('error', 'This overtime report was already ' . $row['status'] . '.');
    } elseif (mb_strlen($note) > 255) {
        flash('error', 'The note is too long (255 characters max).');
    } elseif ($action === 'approve') {
        db()->prepare(
            'UPDATE overtime_reports
             SET status = \'approved\', manager_note = ?, approved_by = ?, approved_at = ?
             WHERE id = ?'
        )->execute([$note !== '' ? $note : null, (int) $user['id'], now_dt()->format('Y-m-d H:i:s'), $id]);
        $flags = fetch_attendance_day_flags((int) $row['user_id'], (string) $row['report_date']);
        try {
            set_overtime_flag(
                (int) $row['user_id'],
                (string) $row['report_date'],
                true,
                (bool) ($flags['undertime'] ?? false),
                (int) $user['id'],
                $note !== '' ? $note : 'Overtime accomplishment approved',
                now_dt()
            );
        } catch (Throwable $e) {
            // Attendance flag table may be missing; the approval itself is saved.
        }
        flash('success', 'Overtime report approved.');
    } elseif ($action === 'reject') {
        db()->prepare(
            'UPDATE overtime_reports
             SET status = \'rejected\', manager_note = ?, approved_by = ?, approved_at = ?
             WHERE id = ?'
        )->execute([$note !== '' ? $note : null, (int) $user['id'], now_dt()->format('Y-m-d H:i:s'), $id]);
        flash('success', 'Overtime report rejected.');
    }
    redirect('manager/overtime.php?status=' . urlencode($status) . ($id > 0 ? '&id=' . $id : ''));
}

$q = search_query();
$deptFilter = department_filter();
$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');
$from = valid_ymd($from) ? $from : '';
$to = valid_ymd($to) ? $to : '';
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}
$filters = ['q' => $q, 'department_id' => $deptFilter, 'from' => $from, 'to' => $to];
$otCounts = count_overtime_reports($filters);
$pager = paginate($otCounts[$status] ?? 0, 20);
$reports = list_overtime_reports($status, $pager['per_page'], $pager['offset'], $filters);
$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$listQuery = array_filter($filters + ['status' => $status], static fn($v) => $v !== '' && $v !== 0);

$activeFilters = [];
if ($q !== '') {
    $activeFilters['“' . $q . '”'] = 'q';
}
foreach ($departments as $dept) {
    if ((int) $dept['id'] === $deptFilter) {
        $activeFilters[(string) $dept['name']] = 'department_id';
    }
}
if ($from !== '' || $to !== '') {
    $activeFilters['dates ' . ($from ?: '…') . ' to ' . ($to ?: '…')] = ['from', 'to'];
}
if ($status !== 'all') {
    $activeFilters['status ' . ucfirst($status)] = 'status=all';
}
$detail = null;
if ($viewId > 0) {
    $owner = db()->prepare('SELECT user_id, report_date FROM overtime_reports WHERE id = ? LIMIT 1');
    $owner->execute([$viewId]);
    $ownerRow = $owner->fetch();
    if ($ownerRow) {
        $detail = fetch_overtime_report((int) $ownerRow['user_id'], (string) $ownerRow['report_date']);
        if ($detail) {
            $staffStmt = db()->prepare(
                'SELECT u.name, u.position, u.role, d.name AS department_name
                 FROM users u
                 LEFT JOIN departments d ON d.id = u.department_id
                 WHERE u.id = ? LIMIT 1'
            );
            $staffStmt->execute([(int) $detail['user_id']]);
            $detail['staff'] = $staffStmt->fetch() ?: ['name' => '', 'position' => '', 'department_name' => ''];
        }
    }
}

function ot_pill(string $variant, string $text): string
{
    return '<span class="dash-pill dash-pill-' . e($variant) . '">' . e($text) . '</span>';
}

function ot_status_variant(string $status): string
{
    return match ($status) {
        'approved' => 'ok',
        'rejected' => 'bad',
        'pending' => 'warn',
        default => 'muted',
    };
}

render_header('Overtime', $user);
?>
<div class="dash ot">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span><?= $canApprove ? 'HR overtime' : 'View only' ?></p>
                <h1>Overtime <em>accomplishment</em></h1>
                <p class="dash-lede">Staff file the evening scope of work. <?= $canApprove ? 'Approve it here so the day is marked overtime.' : 'View only.' ?></p>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Pending review</p>
                <strong><?= (int) ($otCounts['pending'] ?? 0) ?></strong>
                <p><?= (int) ($otCounts['approved'] ?? 0) ?> approved · <?= (int) ($otCounts['rejected'] ?? 0) ?> rejected</p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Queue</p>
                <h2>Overtime reports</h2>
            </div>
        </div>
        <div class="ot-tabs">
            <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
                <a class="ot-tab<?= $status === $key ? ' is-active' : '' ?>" href="<?= e(filter_url('manager/overtime.php', ['status' => $key] + $listQuery, [])) ?>">
                    <span><?= e($label) ?></span><span class="ot-tab-count"><?= (int) ($otCounts[$key] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <form method="get" class="ot-filters">
            <input type="hidden" name="status" value="<?= e($status) ?>">
            <label class="<?= e(ui_label()) ?>">Search
                <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Name, employee ID, or position">
            </label>
            <label class="<?= e(ui_label()) ?>">Department
                <select class="<?= e(ui_input()) ?>" name="department_id">
                    <option value="0">All departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= (int) $dept['id'] ?>" <?= $deptFilter === (int) $dept['id'] ? 'selected' : '' ?>><?= e((string) $dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="<?= e(ui_label()) ?>">From
                <input class="<?= e(ui_input()) ?>" type="date" name="from" value="<?= e($from) ?>">
            </label>
            <label class="<?= e(ui_label()) ?>">To
                <input class="<?= e(ui_input()) ?>" type="date" name="to" value="<?= e($to) ?>">
            </label>
            <div class="ot-filter-actions">
                <button class="dash-btn dash-btn-primary" type="submit">Apply</button>
                <a class="dash-btn dash-btn-secondary" href="<?= e(base_url('manager/overtime.php?status=' . $status)) ?>">Reset</a>
            </div>
        </form>
    </section>

<?php if ($detail): ?>
    <?php $staff = $detail['staff']; ?>
    <section class="dash-panel">
        <div class="ot-detail-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Detail</p>
                <h2 class="ot-detail-name"><?= e((string) $staff['name']) ?></h2>
                <p class="ot-detail-meta"><?= e((string) $detail['report_date']) ?> · <?= e(ucfirst((string) $detail['status'])) ?></p>
            </div>
            <div class="dash-pills" style="margin-top:0;">
                <?= ot_pill(ot_status_variant((string) $detail['status']), ucfirst((string) $detail['status'])) ?>
                <a class="dash-link" href="<?= e(base_url('manager/overtime.php?status=' . urlencode($status))) ?>">← Back</a>
            </div>
        </div>
        <?php if (!empty($detail['manager_note'])): ?>
            <p class="ot-note">Note: <?= e((string) $detail['manager_note']) ?></p>
        <?php endif; ?>
    </section>
    <?php
    render_overtime_form(
        base_url('manager/overtime.php'),
        (string) $detail['report_date'],
        $detail,
        $detail['rows'] ?? [],
        $staff,
        true
    );
    ?>
    <?php if ($canApprove && (string) $detail['status'] === 'pending'): ?>
    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Decision</p>
                <h2>Approve or reject</h2>
            </div>
        </div>
        <form method="post" class="ot-decision">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
            <label class="ot-decision-note <?= e(ui_label()) ?>">Note
                <input class="<?= e(ui_input()) ?>" type="text" name="manager_note" maxlength="255" placeholder="Optional">
            </label>
            <button class="dash-btn dash-btn-primary" type="submit" name="action" value="approve">Approve</button>
            <button class="dash-btn dash-btn-secondary ot-btn-reject" type="submit" name="action" value="reject">Reject</button>
        </form>
    </section>
    <?php endif; ?>
<?php endif; ?>

<section class="dash-panel">
    <div class="dash-panel-head">
        <div>
            <p class="dash-kicker"><span class="dash-dot"></span>List</p>
            <h2>Reports</h2>
        </div>
        <span class="dash-chip"><?= count($reports) ?> shown</span>
    </div>
    <?php if (!$reports): ?>
        <?= ui_filtered_empty('overtime reports', 'manager/overtime.php', $listQuery, $activeFilters, 'Overtime reports appear here once staff file them.') ?>
    <?php else: ?>
        <div class="emp-table-wrap">
            <table class="emp-table ot-table">
                <thead>
                    <tr>
                        <th class="<?= e(ui_th()) ?>">Employee</th>
                        <th class="<?= e(ui_th()) ?>">Date</th>
                        <th class="<?= e(ui_th()) ?>">Time</th>
                        <th class="<?= e(ui_th()) ?>">Status</th>
                        <th class="<?= e(ui_th()) ?>"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $row): ?>
                    <tr>
                        <td class="<?= e(ui_td()) ?>">
                            <span class="ot-name"><?= e((string) $row['name']) ?></span>
                            <span class="ot-dept"><?= e((string) ($row['department_name'] ?? '')) ?></span>
                        </td>
                        <td class="<?= e(ui_td()) ?>"><?= e((string) $row['report_date']) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= e(substr((string) $row['time_in'], 0, 5)) ?>–<?= e(substr((string) $row['time_out'], 0, 5)) ?></td>
                        <td class="<?= e(ui_td()) ?>"><?= ot_pill(ot_status_variant((string) $row['status']), ucfirst((string) $row['status'])) ?></td>
                        <td class="<?= e(ui_td()) ?>">
                            <a class="ot-open" href="<?= e(base_url('manager/overtime.php?' . http_build_query($listQuery + ['id' => (int) $row['id']]))) ?>">Open</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($reports) {
        render_pagination('manager/overtime.php', $pager, $listQuery, 'Overtime pagination');
    } ?>
</section>
</div>
<?php render_footer(); ?>
