<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$window = overtime_context();
$opensLabel = format_clock($window['opens']);
$reportDate = $window['date'];
$existing = fetch_overtime_report((int) $user['id'], $reportDate);
$approved = $existing && (string) $existing['status'] === 'approved';
$open = $window['open'] && !$approved;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$open) {
        flash('error', $approved
            ? 'This overtime report is already approved.'
            : 'The overtime report opens at ' . $opensLabel . ' and must be submitted by 12:00 noon the next day.');
        redirect('overtime.php');
    }
    $postedDate = (string) ($_POST['report_date'] ?? '');
    if ($postedDate !== $reportDate) {
        flash('error', 'This overtime report is for ' . $reportDate . ' only.');
        redirect('overtime.php');
    }

    $field = static fn(string $key): string => is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    $header = [
        'project' => $field('project'),
        'time_in' => $field('time_in'),
        'time_out' => $field('time_out'),
        'requested_by' => $field('requested_by'),
    ];
    $rows = overtime_rows_from_post($_POST);
    $error = validate_overtime($header, $rows);
    if ($error) {
        flash('error', $error);
        redirect('overtime.php');
    }

    try {
        save_overtime_report((int) $user['id'], $reportDate, $header, $rows, now_dt());
        flash('success', 'Overtime accomplishment report submitted for ' . $reportDate . '. It is waiting for the manager.');
    } catch (Throwable $e) {
        flash('error', 'Could not save the overtime report.');
    }
    redirect('overtime.php');
}

$report = $existing ?: [
    'project' => '',
    'time_in' => '',
    'time_out' => '',
    'requested_by' => '',
    'status' => '',
    'approved_name' => '',
];
$rows = $existing['rows'] ?? [];

render_header('Overtime', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <p class="<?= e(ui_card_desc()) ?>">
        Scope of work for overtime, <?= e(str_replace('–', 'to', overtime_window_label())) ?>. Submit no later than
        <strong class="text-foreground">12:00 noon</strong> the following day.
    </p>
    <?php if ($approved): ?>
        <?= ui_alert('info', 'Approved', 'The manager approved this overtime report' . (!empty($existing['approved_name']) ? ' (' . e((string) $existing['approved_name']) . ')' : '') . '.', 'mt-3') ?>
    <?php elseif ($window['status'] === 'open_today'): ?>
        <?= ui_alert('info', 'Open for today', 'File today’s overtime from ' . e($opensLabel) . '. You can update it until 12:00 noon tomorrow.', 'mt-3') ?>
    <?php elseif ($window['status'] === 'open_previous'): ?>
        <?= ui_alert('warning', 'Due by noon', 'Yesterday’s overtime report (' . e($reportDate) . ') must be submitted before 12:00 noon today.', 'mt-3') ?>
    <?php else: ?>
        <?= ui_alert('warning', 'Not open yet', 'Today’s overtime report opens at ' . e($opensLabel) . '. You can review the form below, then come back to submit.', 'mt-3') ?>
    <?php endif; ?>
    <?php if ($existing && !$approved): ?>
        <p class="mt-3 text-xs text-muted-foreground">Submitted <?= e((string) ($existing['submitted_at'] ?? '')) ?> · <?= e(ucfirst((string) $existing['status'])) ?>.</p>
    <?php endif; ?>
</section>
<?php
render_overtime_form(
    base_url('overtime.php'),
    $reportDate,
    $report,
    $rows,
    $user,
    !$open,
    $existing ? 'Update overtime' : 'Submit overtime'
);
render_footer();
