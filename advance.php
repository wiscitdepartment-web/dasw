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
$window = advance_window($user, $today, $settings);
$open = $window !== 'closed';
$afternoon = $window === 'afternoon';
$afternoonCutoff = format_clock(afternoon_advance_cutoff());
$morningSlots = array_slice(time_slots(), 0, 4);
$joinGrace = has_join_day_grace($user, $today);
$exempt = $existing ? null : advance_exemption($user, $today);
// After deadline (and not on join-day grace), form is always locked — even if nothing was submitted.
$readonly = !$open;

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
        $copied = sanitize_copied_rows($prevAdvance['rows']);
        if ($afternoon) {
            foreach ($copied as $i => $row) {
                if (in_array((string) $row['time_slot'], $morningSlots, true)) {
                    $copied[$i] = array_merge($row, ['scope_of_work' => '', 'qty' => '', 'percent' => '', 'remarks' => '']);
                }
            }
        }
        $_SESSION['advance_draft_rows'] = $copied;
        flash('success', 'Copied Advance from ' . $prevDay . '. Review and submit.');
        redirect('advance.php');
    }

    if ($action === 'discard_draft') {
        unset($_SESSION['advance_draft_rows']);
        flash('success', 'Draft discarded.');
        redirect('advance.php');
    }

    // Hard lock: never accept create/update after deadline (except join-day grace via $open).
    if (!$open) {
        if ($existing) {
            flash('error', 'Advance deadline has passed. Editing is locked.');
            redirect('advance.php');
        }
        if ($exempt !== null) {
            flash('info', 'Advance is closed for today. ' . advance_exemption_copy($exempt, $user)['text']);
            redirect('dashboard.php');
        }
        flash('error', 'Advance deadline has passed. You are marked absent for today.');
        ensure_absent_for_date($today);
        redirect('dashboard.php');
    }

    $rows = rows_from_post($_POST);
    if ($afternoon) {
        foreach ($rows as $row) {
            if (in_array($row['time_slot'], $morningSlots, true)
                && ($row['scope_of_work'] !== '' || $row['qty'] !== '' || $row['percent'] !== '' || $row['remarks'] !== '')) {
                flash('error', 'An afternoon Advance covers 1:00 – 5:00 PM only. Clear the morning time slots.');
                redirect('advance.php');
            }
        }
    }
    $error = validate_report_rows($rows);
    if ($error) {
        flash('error', $error);
        redirect('advance.php');
    }

    unset($_SESSION['advance_draft_rows']);
    $now = now_dt();
    $reportId = save_report((int) $user['id'], $today, 'advance', $rows, $now);
    if ($afternoon) {
        mark_half_day((int) $user['id'], $today, $reportId, $now);
        flash('success', 'Afternoon Advance submitted. Today is recorded as a Half-day. You can update it until ' . $afternoonCutoff . '.');
    } else {
        mark_present((int) $user['id'], $today, $reportId, $now);
        flash('success', 'Advance submitted. Attendance marked Present.');
    }
    redirect('dashboard.php');
}

if (!$readonly && !empty($_SESSION['advance_draft_rows']) && is_array($_SESSION['advance_draft_rows'])) {
    $rows = $_SESSION['advance_draft_rows'];
} else {
    $rows = $existing['rows'] ?? empty_rows();
}

// Popup if they land on Advance after deadline with nothing submitted
if ($readonly && !$existing && $exempt === null) {
    $GLOBALS['dasw_show_deadline_modal'] = true;
}

render_header('Advance Report', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <p class="<?= e(ui_card_desc()) ?>">
        Planned scope of work for today. Submit from
        <strong class="text-foreground">12:00 AM</strong>
        to
        <strong class="text-foreground"><?= e(advance_deadline_label($settings)) ?></strong>
        the same day to mark attendance Present.
    </p>
    <?php if ($afternoon): ?>
        <?= ui_alert('warning', 'Afternoon Advance · Half-day', 'You missed the ' . e(advance_deadline_label($settings)) . ' cut-off. Fill in only the <strong>1:00 – 5:00 PM</strong> slots and submit before <strong>' . e($afternoonCutoff) . '</strong>. Today is then recorded as a <strong>Half-day</strong> instead of Absent.', 'mt-3') ?>
    <?php elseif ($joinGrace && $open): ?>
        <?= ui_alert('info', 'First-day grace', 'You won’t be auto-marked Absent today. Advance is still only open from 12:00 AM to ' . e(advance_deadline_label($settings)) . '.', 'mt-3') ?>
    <?php elseif ($joinGrace && $readonly && !$existing): ?>
        <?= ui_alert('info', 'First-day grace', 'You are not marked Absent today. Advance closed at ' . e(advance_deadline_label($settings)) . ' and can no longer be submitted.', 'mt-3') ?>
    <?php elseif ($readonly && !$existing && $exempt !== null): ?>
        <?= ui_alert('info', 'Advance not needed today', e(advance_exemption_copy($exempt, $user)['text']), 'mt-3') ?>
    <?php elseif ($readonly && !$existing): ?>
        <?= ui_alert('destructive', 'Advance locked', 'Deadline passed (' . e(advance_deadline_label($settings)) . '). You cannot submit Advance today and attendance is Absent.', 'mt-3') ?>
    <?php elseif ($readonly && $existing): ?>
        <?= ui_alert('warning', 'Advance locked', 'Deadline passed. You can view today’s Advance but cannot edit it.', 'mt-3') ?>
    <?php endif; ?>
    <?php if (!$readonly && $prevAdvance): ?>
        <form method="post" action="<?= e(base_url('advance.php')) ?>" class="mt-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="copy_previous">
            <button class="<?= e(ui_btn('secondary')) ?>" type="submit">
                Copy previous Advance (<?= e($prevDay) ?>)
            </button>
            <p class="mt-2 text-xs text-muted-foreground">Fills today’s form from your last working-day Advance. Review, then submit.</p>
        </form>
    <?php elseif (!$readonly && $prevDay && !$prevAdvance): ?>
        <p class="mt-3 text-xs text-muted-foreground">No Advance found for previous working day (<?= e($prevDay) ?>).</p>
    <?php endif; ?>
    <?php if (!$readonly && !empty($_SESSION['advance_draft_rows'])): ?>
        <form method="post" action="<?= e(base_url('advance.php')) ?>" class="mt-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="discard_draft">
            <button class="<?= e(ui_btn('link')) ?>" type="submit">Discard copied draft</button>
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
    $afternoon ? ($existing ? 'Update afternoon Advance' : 'Submit afternoon Advance') : ($existing ? 'Update Advance' : 'Submit Advance')
);
if ($afternoon):
?>
<script>
(function () {
    // Morning slots (index 0-3) are not part of an afternoon Advance.
    [0, 1, 2, 3].forEach(function (i) {
        ['scope', 'qty', 'percent', 'remarks'].forEach(function (field) {
            document.querySelectorAll('[name="' + field + '[' + i + ']"]').forEach(function (el) {
                el.value = '';
                el.readOnly = true;
                el.tabIndex = -1;
                el.placeholder = 'Morning — not part of a half-day';
                el.style.background = '#e5e7eb';
                el.style.cursor = 'not-allowed';
            });
        });
    });
})();
</script>
<?php
endif;
render_footer();
