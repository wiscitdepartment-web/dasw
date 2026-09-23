<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();

[$from, $to, $dates] = request_date_range(31);
$departmentId = (int) ($_GET['department_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$singleUserId = (int) ($_GET['user_id'] ?? 0);

$where = ["u.role = 'staff'", 'u.active = 1'];
$params = [];
if ($singleUserId > 0) {
    $where[] = 'u.id = ?';
    $params[] = $singleUserId;
}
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

$sql = "SELECT u.id, u.name, u.position, d.name AS department_name
        FROM users u
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE $whereSql
        ORDER BY d.name IS NULL, d.name, u.name";
try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $staffRows = $stmt->fetchAll();
} catch (PDOException $e) {
    $sql = "SELECT u.id, u.name, d.name AS department_name
            FROM users u
            LEFT JOIN departments d ON d.id = u.department_id
            WHERE $whereSql
            ORDER BY d.name IS NULL, d.name, u.name";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $staffRows = $stmt->fetchAll();
}

$deptName = 'All departments';
if ($departmentId > 0) {
    $d = db()->prepare('SELECT name FROM departments WHERE id = ?');
    $d->execute([$departmentId]);
    $deptName = (string) ($d->fetchColumn() ?: 'Department');
}

$dateLabel = $from === $to ? $from : $from . ' → ' . $to;

$query = array_filter([
    'from' => $from,
    'to' => $to,
    'department_id' => $departmentId > 0 ? $departmentId : null,
    'q' => $q !== '' ? $q : null,
    'user_id' => $singleUserId > 0 ? $singleUserId : null,
], static fn($v) => $v !== null);

$backQs = http_build_query(array_filter([
    'date' => $to,
    'from' => $from,
    'to' => $to,
    'department_id' => $departmentId > 0 ? $departmentId : null,
    'q' => $q !== '' ? $q : null,
], static fn($v) => $v !== null));

$formLabels = qf_form_labels();
$morningSlots = array_slice(array_keys($formLabels), 0, 4, true);
$afternoonSlots = array_slice(array_keys($formLabels), 4, 4, true);

$sections = [];
foreach ($dates as $date) {
    foreach ($staffRows as $staff) {
        $advance = fetch_report((int) $staff['id'], $date, 'advance');
        $actual = fetch_report((int) $staff['id'], $date, 'actual');
        $advMap = [];
        $actMap = [];
        if ($advance) {
            foreach ($advance['rows'] as $row) {
                $advMap[(string) $row['time_slot']] = $row;
            }
        }
        if ($actual) {
            foreach ($actual['rows'] as $row) {
                $actMap[(string) $row['time_slot']] = $row;
            }
        }
        $sections[] = [
            'date' => $date,
            'staff' => $staff,
            'adv' => $advMap,
            'act' => $actMap,
        ];
    }
}

$noteLeft = qf_note('advance');
$noteRight = qf_note('actual');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QF-HR-061 · <?= e($dateLabel) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .form-page {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 8mm !important;
                page-break-after: always;
            }
            .form-page:last-child { page-break-after: auto; }
        }
        @page { size: landscape; margin: 8mm; }
        .form-table th, .form-table td {
            border: 1px solid #64748b;
            padding: 4px 6px;
            vertical-align: top;
            font-size: 11px;
        }
        .form-table th { background: #FFF2CC; font-weight: 700; text-align: left; }
        .slot-cell { font-weight: 700; white-space: nowrap; width: 7.5rem; }
        .meta-bar { background: #CFE2F3; }
        .note-bar { background: #CFE2F3; font-size: 9px; line-height: 1.35; }
        .task-cell { min-height: 2.6rem; }
    </style>
</head>
<body class="bg-stone-100 font-sans text-slate-800 antialiased">
<div class="no-print sticky top-0 z-40 border-b border-slate-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur">
    <div class="mx-auto flex max-w-[1400px] flex-wrap items-center gap-2">
        <a class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
           href="<?= e(base_url('manager/matches.php' . ($backQs !== '' ? '?' . $backQs : ''))) ?>">← Back</a>
        <button type="button" onclick="window.print()"
                class="inline-flex min-h-[40px] items-center rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
            Print / Save as PDF
        </button>
        <a class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
           href="<?= e(base_url('manager/export_matches.php?' . http_build_query($query))) ?>">Download Excel</a>
        <span class="text-xs text-slate-500 sm:ml-auto">Original layout · QF-HR-061 · <?= e($deptName) ?></span>
    </div>
</div>

<main class="mx-auto max-w-[1400px] px-3 py-6 sm:px-4">
    <?php if (!$sections): ?>
        <p class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">No staff found for this filter.</p>
    <?php endif; ?>

    <?php foreach ($sections as $section): ?>
        <?php
        $staff = $section['staff'];
        $adv = $section['adv'];
        $act = $section['act'];
        $sectionDate = $section['date'];
        $dept = (string) ($staff['department_name'] ?? '');
        ?>
        <article class="form-page mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <!-- LEFT: Projected -->
                <section>
                    <div class="mb-2 flex justify-center">
                        <img src="<?= e(base_url('img/LOGO.png')) ?>" alt="Warlen" class="h-16 w-auto object-contain">
                    </div>
                    <h2 class="text-center text-base font-bold tracking-wide text-slate-900 sm:text-lg">PROJECTED DAILY ACTIVITY FORM</h2>
                    <p class="text-center text-xs font-semibold text-slate-600">(LOG YOUR SCOPE OF WORK FOR TOMORROW)</p>

                    <div class="meta-bar mt-3 grid grid-cols-2 gap-x-3 gap-y-1 rounded border border-slate-400 px-2 py-1.5 text-xs">
                        <div><strong>NAME:</strong> <?= e($staff['name']) ?></div>
                        <div><strong>DATE:</strong> <?= e($sectionDate) ?></div>
                        <div><strong>DEPARTMENT / PROJECT SITE:</strong> <?= e($dept !== '' ? $dept : '—') ?></div>
                        <div><strong>POSITION:</strong> <?= e(user_position($staff)) ?></div>
                    </div>

                    <table class="form-table mt-3 w-full border-collapse">
                        <thead>
                            <tr>
                                <th class="slot-cell">TIME (MORNING)</th>
                                <th>TASK LIST</th>
                                <th class="w-12">QTY</th>
                                <th class="w-10">%</th>
                                <th class="w-24">REMARKS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($morningSlots as $slot): ?>
                            <?php $row = $adv[$slot] ?? null; ?>
                            <tr>
                                <td class="slot-cell"><?= e($formLabels[$slot]) ?></td>
                                <td class="task-cell"><?= e($row['scope_of_work'] ?? '') ?></td>
                                <td><?= e($row['qty'] ?? '') ?></td>
                                <td><?= e($row['percent'] ?? '') ?></td>
                                <td><?= e($row['remarks'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <table class="form-table mt-3 w-full border-collapse">
                        <thead>
                            <tr>
                                <th class="slot-cell">TIME (AFTERNOON)</th>
                                <th>TASK LIST</th>
                                <th class="w-12">QTY</th>
                                <th class="w-10">%</th>
                                <th class="w-24">REMARKS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($afternoonSlots as $slot): ?>
                            <?php $row = $adv[$slot] ?? null; ?>
                            <tr>
                                <td class="slot-cell"><?= e($formLabels[$slot]) ?></td>
                                <td class="task-cell"><?= e($row['scope_of_work'] ?? '') ?></td>
                                <td><?= e($row['qty'] ?? '') ?></td>
                                <td><?= e($row['percent'] ?? '') ?></td>
                                <td><?= e($row['remarks'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <p class="note-bar mt-3 rounded border border-slate-400 px-2 py-2 text-slate-800"><?= e($noteLeft) ?></p>
                    <p class="meta-bar mt-2 rounded border border-slate-400 px-2 py-1 text-[10px] font-bold text-slate-800">
                        QF- HR-061 &nbsp;&nbsp; Rev 02 &nbsp;&nbsp; EFF: 02/10/2025
                    </p>
                </section>

                <!-- RIGHT: Accomplishment -->
                <section>
                    <div class="mb-2 flex justify-center">
                        <img src="<?= e(base_url('img/LOGO.png')) ?>" alt="Warlen" class="h-16 w-auto object-contain">
                    </div>
                    <h2 class="text-center text-base font-bold tracking-wide text-slate-900 sm:text-lg">DAILY ACCOMPLISHMENT REPORT</h2>
                    <p class="text-center text-xs font-semibold text-slate-600">(LOG YOUR TODAY'S ACCOMPLISHED SCOPE OF WORK)</p>

                    <div class="meta-bar mt-3 grid grid-cols-2 gap-x-3 gap-y-1 rounded border border-slate-400 px-2 py-1.5 text-xs">
                        <div><strong>NAME:</strong> <?= e($staff['name']) ?></div>
                        <div><strong>DATE:</strong> <?= e($sectionDate) ?></div>
                        <div><strong>DEPARTMENT / PROJECT SITE:</strong> <?= e($dept !== '' ? $dept : '—') ?></div>
                        <div><strong>POSITION:</strong> <?= e(user_position($staff)) ?></div>
                    </div>

                    <table class="form-table mt-3 w-full border-collapse">
                        <thead>
                            <tr>
                                <th class="slot-cell">TIME (MORNING)</th>
                                <th>ACCOMPLISHED SCOPE OF WORK</th>
                                <th class="w-12">QTY</th>
                                <th class="w-10">%</th>
                                <th class="w-24">REMARKS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($morningSlots as $slot): ?>
                            <?php $row = $act[$slot] ?? null; ?>
                            <tr>
                                <td class="slot-cell"><?= e($formLabels[$slot]) ?></td>
                                <td class="task-cell"><?= e($row['scope_of_work'] ?? '') ?></td>
                                <td><?= e($row['qty'] ?? '') ?></td>
                                <td><?= e($row['percent'] ?? '') ?></td>
                                <td><?= e($row['remarks'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <table class="form-table mt-3 w-full border-collapse">
                        <thead>
                            <tr>
                                <th class="slot-cell">TIME (AFTERNOON)</th>
                                <th>ACCOMPLISHED SCOPE OF WORK</th>
                                <th class="w-12">QTY</th>
                                <th class="w-10">%</th>
                                <th class="w-24">REMARKS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($afternoonSlots as $slot): ?>
                            <?php $row = $act[$slot] ?? null; ?>
                            <tr>
                                <td class="slot-cell"><?= e($formLabels[$slot]) ?></td>
                                <td class="task-cell"><?= e($row['scope_of_work'] ?? '') ?></td>
                                <td><?= e($row['qty'] ?? '') ?></td>
                                <td><?= e($row['percent'] ?? '') ?></td>
                                <td><?= e($row['remarks'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <p class="note-bar mt-3 rounded border border-slate-400 px-2 py-2 text-slate-800"><?= e($noteRight) ?></p>
                    <p class="meta-bar mt-2 rounded border border-slate-400 px-2 py-1 text-[10px] font-bold text-slate-800">
                        QF- HR-061 &nbsp;&nbsp; Rev 02 &nbsp;&nbsp; EFF: 02/10/2025
                    </p>
                </section>
            </div>
        </article>
    <?php endforeach; ?>
</main>
</body>
</html>
