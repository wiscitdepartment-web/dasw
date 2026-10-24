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
<div class="flex min-h-[calc(100vh-12rem)] items-center justify-center py-4">
<section class="<?= e(ui_panel()) ?> mb-0 w-full max-w-lg">
    <div class="<?= e(ui_card_header()) ?> text-center sm:items-center">
        <h1 class="<?= e(ui_card_title()) ?>">Change password</h1>
        <?php if ($forced): ?>
            <?= ui_alert('warning', '', 'You must set a new password before using DASW.', 'mt-2 text-left') ?>
        <?php else: ?>
            <p class="<?= e(ui_card_desc()) ?>">Choose a new password for your account.</p>
        <?php endif; ?>
    </div>

    <?php if ($error !== ''): ?>
        <?= ui_alert('destructive', '', e($error), 'mt-4 text-center') ?>
    <?php endif; ?>

    <form method="post" class="mt-5 space-y-4" autocomplete="off">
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
                'minlength' => 8,
                'autocomplete' => 'new-password',
                'id' => 'new_password',
            ]) ?>
            <span class="mt-1 block text-xs font-normal text-muted-foreground">At least 8 characters.</span>
        </label>
        <label class="<?= e(ui_label()) ?>">Confirm new password
            <?= ui_password_field('confirm_password', [
                'required' => true,
                'minlength' => 8,
                'autocomplete' => 'new-password',
                'id' => 'confirm_password',
            ]) ?>
        </label>
        <div class="flex justify-center pt-1">
            <button class="<?= e(ui_btn()) ?> min-w-[160px]" type="submit">Save password</button>
        </div>
    </form>
</section>
</div>
<?php render_footer(); ?>
