<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
$settings = get_settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save_settings');

    if ($action === 'add_holiday') {
        $hDate = (string) ($_POST['holiday_date'] ?? '');
        $hName = trim((string) ($_POST['holiday_name'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hDate)) {
            flash('error', 'Invalid holiday date.');
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO holidays (holiday_date, name) VALUES (?, ?)');
                $stmt->execute([$hDate, $hName]);
                flash('success', 'Holiday added.');
            } catch (PDOException $e) {
                flash('error', 'Holiday already exists or table missing. Run sql/migrate_v1_1.php');
            }
        }
        redirect('manager/settings.php');
    }

    if ($action === 'delete_holiday') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM holidays WHERE id = ?')->execute([$id]);
        flash('success', 'Holiday removed.');
        redirect('manager/settings.php');
    }

    $advance = trim((string) ($_POST['advance_deadline'] ?? '08:00'));
    $actual = trim((string) ($_POST['actual_deadline'] ?? '17:00'));
    $reminderLead = (int) ($_POST['reminder_lead_minutes'] ?? 60);
    $timezone = trim((string) ($_POST['timezone'] ?? 'Asia/Manila'));
    $announcement = trim((string) ($_POST['announcement'] ?? ''));
    $satOff = isset($_POST['weekend_sat_off']) ? 1 : 0;
    $sunOff = isset($_POST['weekend_sun_off']) ? 1 : 0;

    if (!preg_match('/^\d{2}:\d{2}$/', $advance) || !preg_match('/^\d{2}:\d{2}$/', $actual)) {
        flash('error', 'Use HH:MM for deadlines.');
        redirect('manager/settings.php');
    }
    if ($reminderLead < 5 || $reminderLead > 480) {
        flash('error', 'Reminder lead must be between 5 and 480 minutes.');
        redirect('manager/settings.php');
    }

    try {
        $stmt = db()->prepare(
            'UPDATE settings
             SET advance_deadline = ?, actual_deadline = ?, reminder_lead_minutes = ?, timezone = ?, announcement = ?,
                 weekend_sat_off = ?, weekend_sun_off = ?
             WHERE id = 1'
        );
        $stmt->execute([
            $advance . ':00',
            $actual . ':00',
            $reminderLead,
            $timezone !== '' ? $timezone : 'Asia/Manila',
            $announcement,
            $satOff,
            $sunOff,
        ]);
        flash('success', 'Settings saved.');
    } catch (PDOException $e) {
        // Fallback if newer columns not migrated yet
        try {
            $stmt = db()->prepare(
                'UPDATE settings
                 SET advance_deadline = ?, actual_deadline = ?, timezone = ?, announcement = ?,
                     weekend_sat_off = ?, weekend_sun_off = ?
                 WHERE id = 1'
            );
            $stmt->execute([
                $advance . ':00',
                $actual . ':00',
                $timezone !== '' ? $timezone : 'Asia/Manila',
                $announcement,
                $satOff,
                $sunOff,
            ]);
            flash('error', 'Saved basic settings. Run /DASW/sql/migrate_v1_2.php for reminders.');
        } catch (PDOException $e2) {
            $stmt = db()->prepare(
                'UPDATE settings
                 SET advance_deadline = ?, actual_deadline = ?, timezone = ?, announcement = ?
                 WHERE id = 1'
            );
            $stmt->execute([
                $advance . ':00',
                $actual . ':00',
                $timezone !== '' ? $timezone : 'Asia/Manila',
                $announcement,
            ]);
            flash('error', 'Saved deadlines. Run migrate_v1_1.php and migrate_v1_2.php.');
        }
    }
    redirect('manager/settings.php');
}

$holidays = [];
try {
    $holidays = db()->query('SELECT * FROM holidays ORDER BY holiday_date ASC')->fetchAll();
} catch (Throwable $e) {
    // not migrated yet
}

$satOff = (int) ($settings['weekend_sat_off'] ?? 1) === 1;
$sunOff = (int) ($settings['weekend_sun_off'] ?? 1) === 1;

render_header('Settings', $user);
?>
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-bold text-slate-900">Settings</h1>
    <p class="mt-1 text-sm text-slate-500">Deadlines, working days, and announcement.</p>
    <form method="post" class="mt-5 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="<?= e(ui_label()) ?>">Advance deadline
                <input class="<?= e(ui_input()) ?>" type="time" name="advance_deadline" value="<?= e(substr($settings['advance_deadline'], 0, 5)) ?>" required>
            </label>
            <label class="<?= e(ui_label()) ?>">Daily SOW deadline
                <input class="<?= e(ui_input()) ?>" type="time" name="actual_deadline" value="<?= e(substr($settings['actual_deadline'], 0, 5)) ?>" required>
            </label>
            <label class="<?= e(ui_label()) ?>">Reminder lead (minutes)
                <input class="<?= e(ui_input()) ?>" type="number" name="reminder_lead_minutes" min="5" max="480"
                       value="<?= (int) ($settings['reminder_lead_minutes'] ?? 60) ?>" required>
                <span class="mt-1 block text-xs font-normal text-slate-500">Show in-app banner this many minutes before each deadline.</span>
            </label>
        </div>
        <label class="<?= e(ui_label()) ?>">Timezone
            <input class="<?= e(ui_input()) ?>" type="text" name="timezone" value="<?= e($settings['timezone']) ?>" required>
        </label>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-sm font-semibold text-slate-800">Non-working days</p>
            <p class="mt-1 text-xs text-slate-500">Staff are not auto-marked Absent on these days.</p>
            <div class="mt-3 flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="weekend_sat_off" class="h-4 w-4 rounded border-slate-300 text-blue-700" <?= $satOff ? 'checked' : '' ?>>
                    Saturday off
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="weekend_sun_off" class="h-4 w-4 rounded border-slate-300 text-blue-700" <?= $sunOff ? 'checked' : '' ?>>
                    Sunday off
                </label>
            </div>
        </div>
        <label class="<?= e(ui_label()) ?>">Announcement
            <textarea class="<?= e(ui_input()) ?>" name="announcement" rows="10"><?= e($settings['announcement']) ?></textarea>
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">Save settings</button>
    </form>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-bold text-slate-900">Holidays</h2>
    <p class="mt-1 text-sm text-slate-500">Add official holidays (no auto-Absent).</p>
    <form method="post" class="mt-4 grid gap-3 sm:grid-cols-3 sm:items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_holiday">
        <label class="<?= e(ui_label()) ?>">Date
            <input class="<?= e(ui_input()) ?>" type="date" name="holiday_date" required>
        </label>
        <label class="<?= e(ui_label()) ?>">Name
            <input class="<?= e(ui_input()) ?>" type="text" name="holiday_name" placeholder="e.g. Independence Day">
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">Add holiday</button>
    </form>

    <div class="mt-4 space-y-2">
        <?php if (!$holidays): ?>
            <p class="text-sm text-slate-500">No holidays yet. If add fails, open <a class="font-semibold text-blue-700" href="<?= e(base_url('sql/migrate_v1_1.php')) ?>">sql/migrate_v1_1.php</a> once.</p>
        <?php endif; ?>
        <?php foreach ($holidays as $h): ?>
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                <div>
                    <span class="font-semibold text-slate-900"><?= e($h['holiday_date']) ?></span>
                    <span class="text-sm text-slate-600"><?= e($h['name'] ?: '') ?></span>
                </div>
                <form method="post" onsubmit="return confirm('Remove this holiday?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_holiday">
                    <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                    <button class="<?= e(ui_btn('danger')) ?>" type="submit">Remove</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php render_footer(); ?>
