<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
$date = request_date('date');
[$rangeFrom, $rangeTo] = request_date_range(31);
if (!isset($_GET['from']) && !isset($_GET['to'])) {
    $rangeFrom = $date;
    $rangeTo = $date;
}
$departmentId = (int) ($_GET['department_id'] ?? 0);
$userId = (int) ($_GET['user_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));

$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

if ($userId > 0) {
    $stmt = db()->prepare(
        "SELECT u.id, u.name, d.name AS department_name
         FROM users u
         LEFT JOIN departments d ON d.id = u.department_id
         WHERE u.id = ? AND u.role = 'staff' LIMIT 1"
    );
    $stmt->execute([$userId]);
    $staff = $stmt->fetch();
    if (!$staff) {
        flash('error', 'Staff not found.');
        redirect('manager/matches.php');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_notes') {
        $overall = (string) ($_POST['overall_note'] ?? '');
        $slotNotes = $_POST['slot_note'] ?? [];
        if (!is_array($slotNotes)) {
            $slotNotes = [];
        }
        try {
            save_match_notes($userId, $date, $overall, $slotNotes, (int) $user['id']);
            flash('success', 'Match notes saved.');
        } catch (Throwable $e) {
            flash('error', 'Could not save notes. Run sql/migrate_v1_2.php once.');
        }
        redirect('manager/matches.php?' . http_build_query(array_filter([
            'date' => $date,
            'user_id' => $userId,
            'from' => $rangeFrom !== $date || $rangeTo !== $date ? $rangeFrom : null,
            'to' => $rangeFrom !== $date || $rangeTo !== $date ? $rangeTo : null,
            'department_id' => $departmentId > 0 ? $departmentId : null,
            'q' => $q !== '' ? $q : null,
        ], static fn($v) => $v !== null)));
    }

    $advance = fetch_report($userId, $date, 'advance');
    $actual = fetch_report($userId, $date, 'actual');
    $match = match_rows($advance, $actual);
    $notes = fetch_match_notes($userId, $date);

    $backQs = http_build_query(array_filter([
        'date' => $date,
        'from' => $rangeFrom !== $date || $rangeTo !== $date ? $rangeFrom : null,
        'to' => $rangeFrom !== $date || $rangeTo !== $date ? $rangeTo : null,
        'department_id' => $departmentId > 0 ? $departmentId : null,
        'q' => $q !== '' ? $q : null,
        'page' => (int) ($_GET['page'] ?? 0) ?: null,
    ], static fn($v) => $v !== null));

    $staffReportQs = array_filter([
        'from' => $rangeFrom,
        'to' => $rangeTo,
        'user_id' => $userId,
    ], static fn($v) => $v !== null);

    render_header('Match detail', $user);
    ?>
    <section class="<?= e(ui_panel()) ?>">
        <h1 class="text-2xl font-bold text-slate-900"><?= e($staff['name']) ?> · <?= e($date) ?></h1>
        <p class="mt-1 text-sm text-slate-500"><?= e($staff['department_name'] ?? 'No department') ?></p>
        <div class="mt-4 flex flex-wrap gap-2">
            <a class="<?= e(ui_btn('secondary')) ?>" href="<?= e(base_url('manager/matches.php' . ($backQs !== '' ? '?' . $backQs : ''))) ?>">Back</a>
            <a class="<?= e(ui_btn()) ?>"
               href="<?= e(base_url('manager/print_matches.php?' . http_build_query($staffReportQs))) ?>">View / Print report</a>
            <a class="<?= e(ui_btn('secondary')) ?>"
               href="<?= e(base_url('manager/export_matches.php?' . http_build_query($staffReportQs))) ?>">Excel</a>
        </div>
    </section>
    <section class="<?= e(ui_panel()) ?>">
        <?php render_match_table($match); ?>
    </section>
    <section class="<?= e(ui_panel()) ?>">
        <h2 class="text-lg font-bold text-slate-900">Manager notes</h2>
        <p class="mt-1 text-sm text-slate-500">Explain mismatches — notes appear on Print and Excel.</p>
        <form method="post" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_notes">
            <label class="<?= e(ui_label()) ?>">Overall note for this day
                <textarea class="<?= e(ui_input()) ?>" name="overall_note" rows="3" placeholder="e.g. Client visit changed afternoon plan"><?= e($notes['overall']) ?></textarea>
            </label>
            <div class="space-y-3">
                <?php foreach ($match['rows'] as $row): ?>
                    <?php
                    if (!in_array($row['status'], ['changed', 'missing_actual', 'no_advance'], true)) {
                        continue;
                    }
                    $slot = $row['time_slot'];
                    ?>
                    <label class="<?= e(ui_label()) ?>">
                        Note · <?= e($slot) ?>
                        <span class="ml-2 font-normal normal-case text-slate-500">(<?= e(str_replace('_', ' ', $row['status'])) ?>)</span>
                        <textarea class="<?= e(ui_input()) ?>" name="slot_note[<?= e($slot) ?>]" rows="2"
                                  placeholder="Why this slot differs"><?= e($notes['slots'][$slot] ?? '') ?></textarea>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php
            $hasMismatch = false;
            foreach ($match['rows'] as $row) {
                if (in_array($row['status'], ['changed', 'missing_actual', 'no_advance'], true)) {
                    $hasMismatch = true;
                    break;
                }
            }
            if (!$hasMismatch):
            ?>
                <p class="text-sm text-slate-500">No mismatch slots today — overall note only.</p>
            <?php endif; ?>
            <button class="<?= e(ui_btn()) ?>" type="submit">Save notes</button>
        </form>
    </section>
    <?php
    render_footer();
    exit;
}

$where = ["u.role = 'staff'", 'u.active = 1'];
$params = [$date, $date];
if ($departmentId > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $departmentId;
}
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

$countSql = "SELECT COUNT(*)
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN reports ra ON ra.user_id = u.id AND ra.report_date = ? AND ra.type = 'advance'
             LEFT JOIN reports rx ON rx.user_id = u.id AND rx.report_date = ? AND rx.type = 'actual'
             WHERE $whereSql";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, 15);

$listSql = "SELECT u.id, u.name, d.name AS department_name,
                   ra.id AS advance_id, rx.id AS actual_id
            FROM users u
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN reports ra ON ra.user_id = u.id AND ra.report_date = ? AND ra.type = 'advance'
            LEFT JOIN reports rx ON rx.user_id = u.id AND rx.report_date = ? AND rx.type = 'actual'
            WHERE $whereSql
            ORDER BY d.name IS NULL, d.name, u.name
            LIMIT ? OFFSET ?";
$listStmt = db()->prepare($listSql);
$i = 1;
foreach ($params as $p) {
    $listStmt->bindValue($i++, $p);
}
$listStmt->bindValue($i++, $pager['per_page'], PDO::PARAM_INT);
$listStmt->bindValue($i, $pager['offset'], PDO::PARAM_INT);
$listStmt->execute();
$staffRows = $listStmt->fetchAll();

$board = [];
$totals = ['matched' => 0, 'changed' => 0, 'missing_actual' => 0, 'no_advance' => 0, 'empty' => 0];
foreach ($staffRows as $row) {
    $advance = $row['advance_id'] ? fetch_report((int) $row['id'], $date, 'advance') : null;
    $actual = $row['actual_id'] ? fetch_report((int) $row['id'], $date, 'actual') : null;
    $match = match_rows($advance, $actual);
    foreach ($match['counts'] as $k => $v) {
        $totals[$k] = ($totals[$k] ?? 0) + $v;
    }
    $board[] = [
        'user' => $row,
        'counts' => $match['counts'],
        'has_advance' => (bool) $advance,
        'has_actual' => (bool) $actual,
    ];
}

$queryExtra = array_filter([
    'date' => $date,
    'from' => $rangeFrom !== $date || $rangeTo !== $date ? $rangeFrom : null,
    'to' => $rangeFrom !== $date || $rangeTo !== $date ? $rangeTo : null,
    'department_id' => $departmentId > 0 ? $departmentId : null,
    'q' => $q !== '' ? $q : null,
], static fn($v) => $v !== null);

$reportQs = array_filter([
    'from' => $rangeFrom,
    'to' => $rangeTo,
    'department_id' => $departmentId > 0 ? $departmentId : null,
    'q' => $q !== '' ? $q : null,
], static fn($v) => $v !== null);

render_header('Matches', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Match board</h1>
    <p class="mt-1 text-sm text-slate-500">Simple field compare · Advance vs Daily SOW (no AI). Print/Excel can cover a date range (max 31 days).</p>
    <form method="get" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 xl:items-end">
        <label class="<?= e(ui_label()) ?>">Board date
            <input class="<?= e(ui_input()) ?>" type="date" name="date" value="<?= e($date) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">Report from
            <input class="<?= e(ui_input()) ?>" type="date" name="from" value="<?= e($rangeFrom) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">Report to
            <input class="<?= e(ui_input()) ?>" type="date" name="to" value="<?= e($rangeTo) ?>">
        </label>
        <label class="<?= e(ui_label()) ?>">Department
            <select class="<?= e(ui_input()) ?>" name="department_id">
                <option value="0">All departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= (int) $dept['id'] ?>" <?= $departmentId === (int) $dept['id'] ? 'selected' : '' ?>>
                        <?= e($dept['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="<?= e(ui_label()) ?>">Search
            <input class="<?= e(ui_input()) ?>" type="search" name="q" value="<?= e($q) ?>" placeholder="Staff name">
        </label>
        <div class="xl:col-span-5">
            <button class="<?= e(ui_btn()) ?>" type="submit">Filter</button>
        </div>
    </form>
    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
        <a class="<?= e(ui_btn()) ?>"
           href="<?= e(base_url('manager/print_matches.php?' . http_build_query($reportQs))) ?>">View / Print report</a>
        <a class="<?= e(ui_btn('secondary')) ?>"
           href="<?= e(base_url('manager/export_matches.php?' . http_build_query($reportQs))) ?>">Download Excel</a>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <?= ui_pill('matched', 'Matched slots: ' . (int) $totals['matched']) ?>
        <?= ui_pill('changed', 'Changed slots: ' . (int) $totals['changed']) ?>
        <?= ui_pill('missing', 'Missing actual slots: ' . (int) $totals['missing_actual']) ?>
        <?= ui_pill('noadv', 'No advance slots: ' . (int) $totals['no_advance']) ?>
    </div>
    <p class="mt-2 text-xs text-slate-500">
        Board shows <strong><?= e($date) ?></strong>.
        Print/Excel uses <strong><?= e($rangeFrom === $rangeTo ? $rangeFrom : $rangeFrom . ' → ' . $rangeTo) ?></strong>.
        Use View / Print to preview, then Print or Save as PDF.
    </p>
</section>
<section class="<?= e(ui_panel()) ?>">
    <div class="space-y-3 md:hidden">
        <?php if (!$board): ?>
            <p class="text-sm text-slate-500">No staff found.</p>
        <?php endif; ?>
        <?php foreach ($board as $item): ?>
            <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                <div class="font-semibold text-slate-900"><?= e($item['user']['name']) ?></div>
                <div class="text-xs text-slate-500"><?= e($item['user']['department_name'] ?? '—') ?></div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                    <div>Advance: <strong><?= $item['has_advance'] ? 'Yes' : 'No' ?></strong></div>
                    <div>Daily SOW: <strong><?= $item['has_actual'] ? 'Yes' : 'No' ?></strong></div>
                    <div>Matched: <strong><?= (int) $item['counts']['matched'] ?></strong></div>
                    <div>Changed: <strong><?= (int) $item['counts']['changed'] ?></strong></div>
                </div>
                <div class="mt-3 flex flex-wrap gap-3">
                    <a class="inline-flex min-h-[40px] items-center font-semibold text-blue-700" href="<?= e(base_url('manager/matches.php?' . http_build_query(array_merge($queryExtra, ['user_id' => (int) $item['user']['id'], 'page' => $pager['page']])))) ?>">Open →</a>
                    <a class="inline-flex min-h-[40px] items-center font-semibold text-slate-700" href="<?= e(base_url('manager/print_matches.php?' . http_build_query(['from' => $rangeFrom, 'to' => $rangeTo, 'user_id' => (int) $item['user']['id']]))) ?>">Print</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
        <table class="w-full min-w-[900px] border-collapse">
            <thead>
                <tr>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Staff</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Department</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Advance</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Daily SOW</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Matched</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Changed</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Missing</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0"></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$board): ?>
                <tr><td class="<?= e(ui_td()) ?> text-slate-400" colspan="8">No staff found.</td></tr>
            <?php endif; ?>
            <?php foreach ($board as $item): ?>
                <tr class="odd:bg-white even:bg-slate-50/60">
                    <td class="<?= e(ui_td()) ?> font-medium"><?= e($item['user']['name']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= e($item['user']['department_name'] ?? '—') ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= $item['has_advance'] ? 'Yes' : 'No' ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= $item['has_actual'] ? 'Yes' : 'No' ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= (int) $item['counts']['matched'] ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= (int) $item['counts']['changed'] ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= (int) $item['counts']['missing_actual'] ?></td>
                    <td class="<?= e(ui_td()) ?> whitespace-nowrap">
                        <a class="font-semibold text-blue-700 hover:text-blue-900" href="<?= e(base_url('manager/matches.php?' . http_build_query(array_merge($queryExtra, ['user_id' => (int) $item['user']['id'], 'page' => $pager['page']])))) ?>">Open</a>
                        <span class="mx-1 text-slate-300">·</span>
                        <a class="font-semibold text-slate-700 hover:text-slate-900" href="<?= e(base_url('manager/print_matches.php?' . http_build_query(['from' => $rangeFrom, 'to' => $rangeTo, 'user_id' => (int) $item['user']['id']]))) ?>">Print</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination('manager/matches.php', $pager, $queryExtra, 'Matches pagination'); ?>
</section>
<?php render_footer(); ?>
