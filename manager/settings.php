<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
$settings = get_settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save_settings');

    if ($action === 'add_holiday') {
        $hDate = posted_text($_POST, 'holiday_date');
        $hName = clean_line(posted_text($_POST, 'holiday_name'));
        $taken = db()->prepare('SELECT name FROM holidays WHERE holiday_date = ? LIMIT 1');
        $taken->execute([$hDate]);
        $takenName = $taken->fetchColumn();
        if (!valid_ymd($hDate)) {
            flash('error', 'Enter a valid holiday date.');
        } elseif ($hName === '' || mb_strlen($hName) > 160) {
            flash('error', $hName === '' ? 'Holiday name is required.' : 'Holiday name must be 160 characters or fewer.');
        } elseif ($takenName !== false) {
            flash('error', $hDate . ' is already a holiday (' . ($takenName ?: 'unnamed') . ').');
        } else {
            db()->prepare('INSERT INTO holidays (holiday_date, name) VALUES (?, ?)')->execute([$hDate, $hName]);
            $cleared = cleanup_auto_absent_on_days_off();
            flash('success', 'Holiday added.' . ($cleared > 0 ? ' Removed ' . $cleared . ' automatic Absent record(s) on that day.' : ''));
        }
        redirect('manager/settings.php');
    }

    if ($action === 'delete_holiday') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM holidays WHERE id = ?')->execute([$id]);
        flash('success', 'Holiday removed.');
        redirect('manager/settings.php');
    }

    $advance = substr(posted_text($_POST, 'advance_deadline'), 0, 5);
    // actual_deadline kept in DB but unused (Advance-only mode)
    $actual = substr((string) ($settings['actual_deadline'] ?? '17:00:00'), 0, 5);
    $reminderLead = (int) posted_text($_POST, 'reminder_lead_minutes');
    $timezone = posted_text($_POST, 'timezone') ?: 'Asia/Manila';
    $announcement = str_replace("\r\n", "\n", posted_text($_POST, 'announcement'));
    $satOff = isset($_POST['weekend_sat_off']) ? 1 : 0;
    $sunOff = isset($_POST['weekend_sun_off']) ? 1 : 0;

    $advanceMin = clock_minutes($advance);
    $settingsError = null;
    if ($advanceMin === null) {
        $settingsError = 'Enter the Advance cut-off as a valid time.';
    } elseif ($advanceMin < 5 * 60 || $advanceMin > 12 * 60) {
        $settingsError = 'The Advance cut-off must be between 5:00 AM and 12:00 PM, so it stays before the 1:00 PM afternoon (half-day) cut-off.';
    } elseif ($reminderLead < 5 || $reminderLead > 480) {
        $settingsError = 'Reminder lead must be between 5 and 480 minutes.';
    } elseif (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
        $settingsError = 'Choose a valid time zone, for example Asia/Manila.';
    } elseif (mb_strlen($announcement) > 5000) {
        $settingsError = 'The announcement must be 5000 characters or fewer.';
    }
    if ($settingsError !== null) {
        flash('error', $settingsError);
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
        $cleared = cleanup_auto_absent_on_days_off();
        flash('success', 'Settings saved.' . ($cleared > 0 ? ' Removed ' . $cleared . ' automatic Absent record(s) on days that are now days off.' : ''));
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
    <h1 class="text-2xl font-semibold tracking-tight text-foreground">Settings</h1>
    <p class="mt-1 text-sm text-muted-foreground">Deadlines, working days, and announcement.</p>
    <form method="post" class="mt-5 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="<?= e(ui_label()) ?>">Advance deadline
                <input class="<?= e(ui_input()) ?>" type="time" name="advance_deadline" value="<?= e(substr($settings['advance_deadline'], 0, 5)) ?>" min="05:00" max="12:00" required>
            </label>
            <label class="<?= e(ui_label()) ?>">Reminder lead (minutes)
                <input class="<?= e(ui_input()) ?>" type="number" name="reminder_lead_minutes" min="5" max="480"
                       value="<?= (int) ($settings['reminder_lead_minutes'] ?? 60) ?>" required>
                <span class="mt-1 block text-xs font-normal text-muted-foreground">Show in-app banner this many minutes before the Advance deadline.</span>
            </label>
        </div>
        <label class="<?= e(ui_label()) ?>">Timezone
            <input class="<?= e(ui_input()) ?>" type="text" name="timezone" value="<?= e($settings['timezone']) ?>" list="timezone-list" required>
            <datalist id="timezone-list">
                <?php foreach (DateTimeZone::listIdentifiers() as $tz): ?>
                    <option value="<?= e($tz) ?>">
                <?php endforeach; ?>
            </datalist>
        </label>
        <div class="rounded-lg border border-border bg-muted/50 p-4">
            <p class="text-sm font-semibold text-foreground">Non-working days</p>
            <p class="mt-1 text-xs text-muted-foreground">Staff are not auto-marked Absent on these days.</p>
            <div class="mt-3 flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground">
                    <input type="checkbox" name="weekend_sat_off" class="h-4 w-4 rounded border-input text-primary" <?= $satOff ? 'checked' : '' ?>>
                    Saturday off
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground">
                    <input type="checkbox" name="weekend_sun_off" class="h-4 w-4 rounded border-input text-primary" <?= $sunOff ? 'checked' : '' ?>>
                    Sunday off
                </label>
            </div>
        </div>
        <label class="<?= e(ui_label()) ?>">Announcement
            <textarea class="<?= e(ui_input()) ?>" name="announcement" rows="10" maxlength="5000"><?= e($settings['announcement']) ?></textarea>
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">Save settings</button>
    </form>
</section>

<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-semibold tracking-tight text-foreground">Holidays</h2>
    <p class="mt-1 text-sm text-muted-foreground">Add official holidays (no auto-Absent).</p>
    <form method="post" class="mt-4 grid gap-3 sm:grid-cols-3 sm:items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_holiday">
        <label class="<?= e(ui_label()) ?>">Date
            <input class="<?= e(ui_input()) ?>" type="date" name="holiday_date" required>
        </label>
        <label class="<?= e(ui_label()) ?>">Name
            <input class="<?= e(ui_input()) ?>" type="text" name="holiday_name" placeholder="e.g. Independence Day" required maxlength="160">
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">Add holiday</button>
    </form>

    <div class="mt-4 space-y-2">
        <?php if (!$holidays): ?>
            <p class="text-sm text-muted-foreground">No holidays yet. If add fails, open <a class="font-medium text-primary" href="<?= e(base_url('sql/migrate_v1_1.php')) ?>">sql/migrate_v1_1.php</a> once.</p>
        <?php endif; ?>
        <?php foreach ($holidays as $h): ?>
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-muted/50 px-3 py-2">
                <div>
                    <span class="font-semibold text-foreground"><?= e($h['holiday_date']) ?></span>
                    <span class="text-sm text-muted-foreground"><?= e($h['name'] ?: '') ?></span>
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

<section class="<?= e(ui_panel()) ?>">
    <h2 class="text-lg font-semibold tracking-tight text-foreground">Database backup</h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Download a full copy of the DASW database (employees, attendance, reports, overtime, and settings) as a .sql file.
        Do this at least once a week and keep the file somewhere safe outside the server.
    </p>
    <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-muted-foreground">
        <li>To restore: phpMyAdmin → select the DASW database → Import → choose the file.</li>
        <li>The file contains password hashes and personal data. Do not share it.</li>
        <li>Profile photos are files on the server and are not included.</li>
    </ul>
    <form method="post" action="<?= e(base_url('manager/backup.php')) ?>" class="mt-4">
        <?= csrf_field() ?>
        <button class="<?= e(ui_btn()) ?>" type="submit">Download backup</button>
    </form>
</section>
<?php render_footer(); ?>
