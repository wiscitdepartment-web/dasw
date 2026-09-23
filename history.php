<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$date = (string) ($_GET['date'] ?? today_date());
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = today_date();
}

$advance = fetch_report((int) $user['id'], $date, 'advance');
$actual = fetch_report((int) $user['id'], $date, 'actual');
$match = match_rows($advance, $actual);

$listStmt = db()->prepare(
    "SELECT report_date, type, submitted_at
     FROM reports
     WHERE user_id = ?
     ORDER BY report_date DESC, type ASC
     LIMIT 60"
);
$listStmt->execute([(int) $user['id']]);
$history = $listStmt->fetchAll();

$dates = [];
foreach ($history as $row) {
    $dates[$row['report_date']] = true;
}

render_header('History & Match', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">My history</h1>
    <p class="mt-1 text-sm text-slate-500">Open a date to compare Advance vs Daily SOW.</p>
    <form method="get" class="mt-4 grid gap-3 sm:flex sm:flex-wrap sm:items-end">
        <label class="<?= e(ui_label()) ?> sm:min-w-[180px]">Date
            <input class="<?= e(ui_input()) ?>" type="date" name="date" value="<?= e($date) ?>">
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">View match</button>
    </form>
    <?php if ($dates): ?>
        <div class="mt-4 flex flex-wrap gap-2">
            <?php foreach (array_keys($dates) as $d): ?>
                <a href="<?= e(base_url('history.php?date=' . urlencode($d))) ?>">
                    <?= ui_pill($d === $date ? 'submitted' : 'due', $d) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="mb-4 text-lg font-bold text-slate-900">Match · <?= e($date) ?></h2>
    <?php if (!$advance && !$actual): ?>
        <p class="text-sm text-slate-500">No reports for this date.</p>
    <?php else: ?>
        <?php render_match_table($match); ?>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
