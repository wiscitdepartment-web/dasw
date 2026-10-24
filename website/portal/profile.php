<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'details') {
        $name = trim($_POST['name'] ?? '');
        $phone = preg_replace('/\D+/', '', trim($_POST['phone'] ?? ''));
        $title = trim($_POST['job_title'] ?? '');
        if ($name === '') {
            portal_flash('Enter your full name.', 'bad');
        } elseif (strlen($name) > 120 || strlen($title) > 120) {
            portal_flash('One of the fields is too long.', 'bad');
        } elseif ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) {
            portal_flash('Mobile number must be exactly 11 digits.', 'bad');
        } else {
            $db->prepare('UPDATE users SET name=?, phone=?, job_title=? WHERE id=?')
                ->execute([$name, $phone !== '' ? $phone : null, $title !== '' ? $title : null, $user['id']]);
            portal_log('Updated profile', $user['email']);
            portal_flash('Profile saved.');
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id=?');
        $stmt->execute([$user['id']]);
        $hash = (string) $stmt->fetchColumn();
        if ($current === '' || !password_verify($current, $hash)) {
            portal_flash('Current password is incorrect.', 'bad');
        } elseif (!portal_password_strong($new)) {
            portal_flash('Use a strong password: 8+ characters with upper, lower, number, and symbol.', 'bad');
        } elseif ($new !== $confirm) {
            portal_flash('New passwords do not match.', 'bad');
        } else {
            $db->prepare('UPDATE users SET password_hash=? WHERE id=?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            portal_log('Changed password', $user['email']);
            portal_flash('Password updated.');
        }
    }

    header('Location: profile.php');
    exit;
}

$row = $db->prepare('SELECT u.*, b.name AS branch_name, b.city FROM users u LEFT JOIN branches b ON b.id = u.branch_id WHERE u.id=?');
$row->execute([$user['id']]);
$row = $row->fetch();
$parts = preg_split('/\s+/', trim((string) $row['name'])) ?: [];
$initials = count($parts) >= 2
    ? strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1))
    : strtoupper(substr((string) $row['name'], 0, 2));
$roleLabel = ucfirst((string) $row['role']);
portal_header('My Profile', $user);
?>
<div class="page-head">
  <div>
    <p>Update your contact details and change the password you use to sign in.</p>
  </div>
</div>

<div class="profile-layout">
<section class="card settings">
  <div class="who">
    <span class="avatar"><?= h($initials) ?></span>
    <div>
      <strong><?= h($row['name']) ?></strong>
      <span><?= h($row['email']) ?> · <?= h($roleLabel) ?><?= $row['branch_name'] ? ' · ' . h($row['branch_name']) : '' ?></span>
    </div>
  </div>
  <dl class="profile-facts">
    <div>
      <dt>Email</dt>
      <dd><?= h($row['email']) ?></dd>
    </div>
    <div>
      <dt>Role</dt>
      <dd><?= h($roleLabel) ?></dd>
    </div>
    <div>
      <dt>Branch</dt>
      <dd><?= h($row['branch_name'] ?: 'Unassigned') ?><?= !empty($row['city']) ? ' · ' . h($row['city']) : '' ?></dd>
    </div>
    <div>
      <dt>Member since</dt>
      <dd><?= h($row['created_at'] ? date('M j, Y', strtotime($row['created_at'])) : '—') ?></dd>
    </div>
  </dl>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="details">
    <label>Full name <input name="name" value="<?= h($row['name']) ?>" maxlength="120" required></label>
    <label>Job title <input name="job_title" value="<?= h((string) ($row['job_title'] ?? '')) ?>" maxlength="120" placeholder="e.g. Field technician"></label>
    <label>Mobile number <input id="profile-phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" value="<?= h(preg_replace('/\D+/', '', (string) ($row['phone'] ?? ''))) ?>" placeholder="09xxxxxxxxx"></label>
    <div class="form-actions">
      <button class="btn" type="submit">Save profile</button>
    </div>
  </form>
</section>

<section class="card settings">
  <h3 class="profile-sub">Change password</h3>
  <p class="profile-hint">Use a strong password with 8+ characters, upper and lower case, a number, and a symbol.</p>
  <form method="post" class="form-grid" id="password-form">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="password">
    <div>
      <label for="current_password">Current password</label>
      <div class="pw-wrap">
        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
        <button type="button" class="pw-toggle" data-toggle-password="current_password" aria-label="Show password">
          <span class="pw-eye"><?= portal_icon('eye') ?></span>
          <span class="pw-eyeoff" hidden><?= portal_icon('eyeoff') ?></span>
        </button>
      </div>
    </div>
    <div>
      <label for="new_password">New password</label>
      <div class="pw-wrap">
        <input id="new_password" type="password" name="new_password" autocomplete="new-password" minlength="8" required>
        <button type="button" class="pw-toggle" data-toggle-password="new_password" aria-label="Show password">
          <span class="pw-eye"><?= portal_icon('eye') ?></span>
          <span class="pw-eyeoff" hidden><?= portal_icon('eyeoff') ?></span>
        </button>
      </div>
      <div class="pw-meter" aria-hidden="true"><span id="pw-meter-bar"></span></div>
      <ul class="pw-rules" id="pw-rules">
        <li data-rule="length">At least 8 characters</li>
        <li data-rule="upper">One uppercase letter</li>
        <li data-rule="lower">One lowercase letter</li>
        <li data-rule="number">One number</li>
        <li data-rule="special">One symbol (!@#$%)</li>
      </ul>
    </div>
    <div>
      <label for="confirm_password">Confirm new password</label>
      <div class="pw-wrap">
        <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" minlength="8" required>
        <button type="button" class="pw-toggle" data-toggle-password="confirm_password" aria-label="Show password">
          <span class="pw-eye"><?= portal_icon('eye') ?></span>
          <span class="pw-eyeoff" hidden><?= portal_icon('eyeoff') ?></span>
        </button>
      </div>
    </div>
    <button class="btn" type="submit">Update password</button>
  </form>
</section>
</div>
<?php portal_footer(); ?>
