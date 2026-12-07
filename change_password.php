<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$forced = !empty($user['must_change_password']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    $ruleError = validate_new_password($new, $confirm);
    if ($ruleError !== null) {
        $error = $ruleError;
    } else {
        try {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $user['id']]);
            $hash = (string) ($stmt->fetchColumn() ?: '');

            if ($hash === '' || (!$forced && !password_verify($current, $hash))) {
                $error = 'Current password is incorrect.';
            } elseif (password_verify($new, $hash)) {
                $error = 'New password must be different from the current password.';
            } else {
                try {
                    $upd = db()->prepare(
                        'UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?'
                    );
                    $upd->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
                } catch (Throwable $e) {
                    $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $upd->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
                }
                refresh_session_user((int) $user['id']);
                flash('success', 'Password updated.');
                redirect('dashboard.php');
            }
        } catch (Throwable $e) {
            $error = 'Could not update password. Run sql/migrate_v1_4.php once if this is a new install.';
        }
    }
}

render_header('Change password', $user);
?>
<div class="dash cp">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>Account</p>
                <h1>Change <em>password</em></h1>
                <p class="dash-lede">Update your DASW account password.</p>
            </div>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <div class="cp-wrap">
        <section class="dash-panel">
            <div class="dash-panel-head">
                <div>
                    <p class="dash-kicker"><span class="dash-dot"></span>Security</p>
                    <h2>Password</h2>
                </div>
            </div>

            <?php if ($forced): ?>
                <div class="dash-alert dash-alert--info" style="margin-bottom:1rem">You must set a new password before using DASW.</div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="dash-alert dash-alert--bad" style="margin-bottom:1rem"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="space-y-4" autocomplete="off">
                <?= csrf_field() ?>
                <?php if (!$forced): ?>
                    <label class="<?= e(ui_label()) ?>">Current password
                        <?= ui_password_field('current_password', [
                            'required' => true,
                            'autocomplete' => 'current-password',
                            'id' => 'current_password',
                        ]) ?>
                    </label>
                <?php endif; ?>
                <label class="<?= e(ui_label()) ?>">New password
                    <?= ui_password_field('new_password', [
                        'required' => true,
                        'minlength' => 6,
                        'autocomplete' => 'new-password',
                        'id' => 'new_password',
                    ]) ?>
                    <span class="usr-hint">8+ characters, or 3 capital letters + 3 numbers (e.g. KMP472).</span>
                </label>
                <label class="<?= e(ui_label()) ?>">Confirm new password
                    <?= ui_password_field('confirm_password', [
                        'required' => true,
                        'minlength' => 6,
                        'autocomplete' => 'new-password',
                        'id' => 'confirm_password',
                    ]) ?>
                </label>
                <button class="dash-btn dash-btn-primary" type="submit">Save password</button>
            </form>
        </section>
    </div>
</div>
<?php render_footer(); ?>
