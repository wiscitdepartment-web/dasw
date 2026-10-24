<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$date = (string) ($_GET['date'] ?? today_date());
if (!valid_ymd($date) || $date > today_date()) {
    $date = today_date();
}

$advance = fetch_report((int) $user['id'], $date, 'advance');
$actual = fetch_report((int) $user['id'], $date, 'actual');
$overtime = fetch_overtime_report((int) $user['id'], $date);

$month = (string) ($_GET['month'] ?? substr($date, 0, 7));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = substr($date, 0, 7);
}
$typeLabels = ['all' => 'All documents', 'advance' => 'Advance', 'actual' => 'Accomplishment', 'overtime' => 'Overtime'];
$type = (string) ($_GET['type'] ?? 'all');
if (!isset($typeLabels[$type])) {
    $type = 'all';
}
$monthStart = $month . '-01';
$monthEnd = (new DateTimeImmutable($monthStart))->format('Y-m-t');

// Every document this employee filed in the month: date => [advance, actual, overtime status]
$docs = [];
$listStmt = db()->prepare("SELECT report_date, type FROM reports WHERE user_id = ? AND report_date BETWEEN ? AND ?");
$listStmt->execute([(int) $user['id'], $monthStart, $monthEnd]);
foreach ($listStmt->fetchAll() as $row) {
    $docs[(string) $row['report_date']][(string) $row['type']] = true;
}
try {
    ensure_overtime_tables();
    $otStmt = db()->prepare('SELECT report_date, status FROM overtime_reports WHERE user_id = ? AND report_date BETWEEN ? AND ?');
    $otStmt->execute([(int) $user['id'], $monthStart, $monthEnd]);
    foreach ($otStmt->fetchAll() as $row) {
        $docs[(string) $row['report_date']]['overtime'] = (string) $row['status'];
    }
} catch (Throwable $e) {
    // overtime tables missing
}
if ($type !== 'all') {
    $docs = array_filter($docs, static fn(array $d): bool => isset($d[$type]));
}
krsort($docs);
$historyFilters = ['month' => $month, 'type' => $type !== 'all' ? $type : null];

render_header('History', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <div class="<?= e(ui_card_header()) ?>">
        <h1 class="<?= e(ui_card_title()) ?>">My history</h1>
        <p class="<?= e(ui_card_desc()) ?>">Open a date to review your Advance, accomplishment, and overtime reports.</p>
    </div>
    <form method="get" class="mt-4 grid gap-3 sm:flex sm:flex-wrap sm:items-end">
        <label class="<?= e(ui_label()) ?> sm:min-w-[160px]">Month
            <input class="<?= e(ui_input()) ?>" type="month" name="month" value="<?= e($month) ?>" max="<?= e(substr(today_date(), 0, 7)) ?>">
        </label>
        <label class="<?= e(ui_label()) ?> sm:min-w-[180px]">Document
            <select class="<?= e(ui_input()) ?>" name="type">
                <?php foreach ($typeLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">Show</button>
    </form>
    <div class="mt-4">
        <?php if (!$docs): ?>
            <?= ui_empty_state(
                'No ' . ($type === 'all' ? 'documents' : strtolower($typeLabels[$type]) . ' reports') . ' filed in ' . date('F Y', strtotime($monthStart)) . '.',
                'Pick another month' . ($type !== 'all' ? ' or show all documents' : '') . '.',
                $type !== 'all' ? ['Show all documents' => filter_url('history.php', $historyFilters, ['type'])] : []
            ) ?>
        <?php else: ?>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($docs as $d => $kinds): ?>
                    <a href="<?= e(base_url('history.php?' . http_build_query(array_filter(['date' => $d] + $historyFilters)))) ?>"
                       class="rounded-lg border px-3 py-2 text-sm hover:bg-muted <?= $d === $date ? 'border-accent ring-1 ring-accent' : 'border-border' ?>">
                        <span class="block font-medium text-foreground"><?= e(date('D, M j', strtotime($d))) ?></span>
                        <span class="mt-0.5 block text-xs text-muted-foreground">
                            <?= e(implode(' · ', array_filter([
                                isset($kinds['advance']) ? 'Advance' : null,
                                isset($kinds['actual']) ? 'Accomplishment' : null,
                                isset($kinds['overtime']) ? 'Overtime (' . $kinds['overtime'] . ')' : null,
                            ]))) ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="mb-4 text-lg font-semibold tracking-tight text-foreground">Advance · <?= e($date) ?></h2>
    <?php if (!$advance): ?>
        <p class="text-sm text-muted-foreground">No Advance submitted for this date.</p>
    <?php else: ?>
        <p class="mb-3 text-xs text-muted-foreground">Submitted <?= e((string) ($advance['submitted_at'] ?? '')) ?></p>
        <div class="overflow-x-auto rounded-lg border border-border">
            <table class="w-full min-w-[640px] border-collapse">
                <thead>
                    <tr>
                        <th class="<?= e(ui_th()) ?>">Time</th>
                        <th class="<?= e(ui_th()) ?>">Scope of work</th>
                        <th class="<?= e(ui_th()) ?>">QTY</th>
                        <th class="<?= e(ui_th()) ?>">%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($advance['rows'] as $row): ?>
                        <tr>
                            <td class="<?= e(ui_td()) ?>"><?= e($row['time_slot'] ?? '') ?></td>
                            <td class="<?= e(ui_td()) ?>"><?= e($row['scope_of_work'] ?? '') ?></td>
                            <td class="<?= e(ui_td()) ?>"><?= e($row['qty'] ?? '') ?></td>
                            <td class="<?= e(ui_td()) ?>"><?= e($row['percent'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php if (!$actual): ?>
<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-semibold tracking-tight text-foreground">Daily Accomplishment Report · <?= e($date) ?></h2>
    <p class="mt-2 text-sm text-muted-foreground">No Daily Accomplishment Report submitted for this date.</p>
</section>
<?php else: ?>
<p class="mb-3 text-xs text-muted-foreground">Accomplishment submitted <?= e((string) ($actual['submitted_at'] ?? '')) ?></p>
<?php
render_qf_report_form(
    base_url('history.php'),
    'actual',
    $date,
    $actual['rows'] ?? [],
    $user,
    true
);
endif;
if ($overtime) {
    echo '<p class="mb-3 text-xs text-muted-foreground">Overtime submitted ' . e((string) ($overtime['submitted_at'] ?? '')) . ' · ' . e(ucfirst((string) $overtime['status'])) . '</p>';
    render_overtime_form(base_url('history.php'), $date, $overtime, $overtime['rows'] ?? [], $user, true);
} else {
    echo '<section class="' . e(ui_panel()) . '"><h2 class="text-lg font-semibold tracking-tight text-foreground">Overtime · ' . e($date) . '</h2><p class="mt-2 text-sm text-muted-foreground">No overtime report for this date.</p></section>';
}
render_footer();
