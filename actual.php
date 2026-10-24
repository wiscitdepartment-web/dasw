<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if ($user['role'] !== 'staff') {
    redirect('dashboard.php');
}

$settings = get_settings();
$window = accomplishment_context($settings);
$reportDate = $window['date'];
$open = $window['open'];
$userId = (int) $user['id'];
$existing = fetch_report($userId, $reportDate, 'actual');
$advance = fetch_report($userId, $reportDate, 'advance');
$openL = dar_opens_label();
$closeL = dar_closes_label();
// Staff may write and save a draft any time on a working day until the window closes; submitting is DAR_OPENS–DAR_CLOSES only.
$canDraft = in_array($window['status'], ['before_open', 'open_today'], true);
$readonly = !$canDraft;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['autosave'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$canDraft || ($_POST['report_date'] ?? '') !== $reportDate) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'The Daily Accomplishment Report is closed.']);
        exit;
    }
    save_report_draft($userId, $reportDate, 'actual', rows_from_post($_POST));
    echo json_encode(['ok' => true, 'saved_at' => format_clock(now_dt()->format('H:i'))]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canDraft) {
        flash('error', 'The Daily Accomplishment Report can only be submitted from ' . $openL . ' to ' . $closeL . '. After ' . $closeL . ' it can no longer be submitted.');
        redirect('actual.php');
    }

    $postedDate = (string) ($_POST['report_date'] ?? '');
    if ($postedDate !== $reportDate) {
        flash('error', 'This accomplishment report is for ' . $reportDate . ' only.');
        redirect('actual.php');
    }

    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'copy_advance') {
        if (!$advance) {
            flash('error', 'No Advance was submitted for ' . $reportDate . '.');
            redirect('actual.php');
        }
        save_report_draft($userId, $reportDate, 'actual', sanitize_copied_rows($advance['rows']));
        flash('success', 'Copied your Advance into a draft. Update what you actually finished, then submit between ' . $openL . ' and ' . $closeL . '.');
        redirect('actual.php');
    }

    if ($action === 'discard_draft') {
        delete_report_draft($userId, $reportDate, 'actual');
        flash('success', 'Draft discarded.');
        redirect('actual.php');
    }

    $rows = rows_from_post($_POST);

    if ($action === 'save_draft' || !$open) {
        save_report_draft($userId, $reportDate, 'actual', $rows);
        flash('success', $open
            ? 'Draft saved. Press Submit before ' . $closeL . ' to file it.'
            : 'Draft saved. You can keep editing; Submit opens at ' . $openL . '.');
        redirect('actual.php');
    }

    $error = validate_report_rows($rows);
    if ($error) {
        save_report_draft($userId, $reportDate, 'actual', $rows);
        flash('error', $error . ' Your entries were kept as a draft.');
        redirect('actual.php');
    }

    save_report($userId, $reportDate, 'actual', $rows, now_dt());
    delete_report_draft($userId, $reportDate, 'actual');
    flash('success', 'Daily Accomplishment Report submitted for ' . $reportDate . '.');
    redirect('actual.php');
}

$draft = $canDraft ? fetch_report_draft($userId, $reportDate, 'actual') : null;
$hasDraft = $draft !== null;
$rows = $draft['rows'] ?? ($existing['rows'] ?? empty_rows());
$draftSavedAt = $hasDraft ? format_clock(substr($draft['updated_at'], 11, 5)) : '';
$tz = new DateTimeZone(app_timezone());
$opensAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $reportDate . ' ' . DAR_OPENS . ':00', $tz);
$closesAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $reportDate . ' ' . DAR_CLOSES . ':00', $tz);

render_header('Daily Accomplishment Report', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <p class="<?= e(ui_card_desc()) ?>">
        Log what you finished today. You can write and save a draft during working hours, then submit from
        <strong class="text-foreground"><?= e($openL) ?></strong>
        to
        <strong class="text-foreground"><?= e($closeL) ?></strong>
        only. After <?= e($closeL) ?> it can no longer be submitted.
    </p>
    <?php if ($window['status'] === 'open_today'): ?>
        <?= ui_alert('info', 'Open now · closes ' . e($closeL), 'This form is for ' . e($reportDate) . '. You can submit or update it until ' . e($closeL) . ' today.', 'mt-3') ?>
    <?php elseif ($window['status'] === 'before_open'): ?>
        <?= ui_alert('warning', 'Write now, submit at ' . e($openL), 'Fill in what you finish as the day goes and press <strong>Save draft</strong>. The <strong>Submit</strong> button unlocks at ' . e($openL) . ' and stays open only until ' . e($closeL) . '.', 'mt-3') ?>
    <?php elseif ($window['status'] === 'after_close'): ?>
        <?= ui_alert('default', 'Closed', 'Today’s Daily Accomplishment Report closed at ' . e($closeL) . '. It can no longer be submitted.', 'mt-3') ?>
    <?php else: ?>
        <?= ui_alert('default', 'Closed', 'There is no accomplishment report to file right now. It opens from ' . e($openL) . ' to ' . e($closeL) . ' on the next working day.', 'mt-3') ?>
    <?php endif; ?>
    <?php if ($existing): ?>
        <p class="mt-3 text-xs text-muted-foreground">Last submitted <?= e((string) ($existing['submitted_at'] ?? '')) ?>.</p>
    <?php endif; ?>
    <?php if (!$readonly && $advance): ?>
        <form method="post" action="<?= e(base_url('actual.php')) ?>" class="mt-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="copy_advance">
            <input type="hidden" name="report_date" value="<?= e($reportDate) ?>">
            <button class="<?= e(ui_btn('secondary')) ?>" type="submit"<?= $hasDraft ? ' onclick="return confirm(\'Replace your saved draft with your Advance?\')"' : '' ?>>Copy Advance for <?= e($reportDate) ?></button>
            <p class="mt-2 text-xs text-muted-foreground">Fills the form from that day’s planned tasks. Change them to what you actually finished, then submit.</p>
        </form>
    <?php endif; ?>
    <?php if ($hasDraft): ?>
        <form method="post" action="<?= e(base_url('actual.php')) ?>" class="mt-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="discard_draft">
            <input type="hidden" name="report_date" value="<?= e($reportDate) ?>">
            <button class="<?= e(ui_btn('link')) ?>" type="submit" onclick="return confirm('Discard your saved draft?')">Discard draft</button>
        </form>
    <?php endif; ?>
</section>
<?php
if (!in_array($window['status'], ['closed', 'after_close'], true) || $existing) {
    render_qf_report_form(
        base_url('actual.php'),
        'actual',
        $reportDate,
        $rows,
        $user,
        $readonly,
        $existing ? 'Update accomplishment' : 'Submit accomplishment',
        [
            'draft' => $canDraft,
            'can_submit' => $open,
            'submit_opens_at' => $opensAt ? $opensAt->getTimestamp() : 0,
            'submit_closes_at' => $closesAt ? $closesAt->getTimestamp() : 0,
            'draft_saved_at' => $draftSavedAt,
        ]
    );
}
render_footer();
