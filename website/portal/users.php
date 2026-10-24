<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();
$canManage = $user['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $db->prepare('INSERT INTO users (email, password_hash, name, role, branch_id, is_active) VALUES (?,?,?,?,?,1)')
            ->execute([
                trim($_POST['email'] ?? ''),
                password_hash($_POST['password'] ?? 'deka123', PASSWORD_DEFAULT),
                trim($_POST['name'] ?? ''),
                in_array($_POST['role'], ['admin', 'accounting', 'employee'], true) ? $_POST['role'] : 'employee',
                (int) ($_POST['branch_id'] ?? 1),
            ]);
        portal_log('Created user', $_POST['email'] ?? '');
        portal_flash('User created.');
    } elseif ($action === 'toggle') {
        $db->prepare('UPDATE users SET is_active = CASE WHEN is_active=1 THEN 0 ELSE 1 END WHERE id=? AND id<>?')
            ->execute([(int) $_POST['id'], $user['id']]);
        portal_flash('Account status updated.');
    }
    header('Location: users.php');
    exit;
}

$users = $db->query('SELECT u.*, b.name AS branch_name FROM users u LEFT JOIN branches b ON b.id = u.branch_id ORDER BY u.id')->fetchAll();
$branches = $db->query('SELECT * FROM branches ORDER BY id')->fetchAll();
$active = count(array_filter($users, fn($u) => $u['is_active']));
portal_header('Account Management', $user);
?>
<div class="page-head">
  <div>
    <p>Manage employee accounts, roles, and branch access.</p>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Total users</span><b><?= count($users) ?></b></article>
  <article class="metric"><span>Active</span><b><?= $active ?></b></article>
  <article class="metric"><span>Inactive</span><b><?= count($users) - $active ?></b></article>
  <article class="metric"><span>Branches</span><b><?= count($branches) ?></b></article>
</div>
<?php if ($canManage): ?>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New user</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>Full name <input name="name" required></label>
    <label>Email <input type="email" name="email" required></label>
    <label>Password <input name="password" value="deka123" required></label>
    <label>Role
      <select name="role">
        <option value="employee">Employee</option>
        <option value="accounting">Accounting</option>
        <option value="admin">Admin</option>
      </select>
    </label>
    <label>Branch
      <select name="branch_id">
        <?php foreach ($branches as $branch): ?>
          <option value="<?= (int) $branch['id'] ?>"><?= h($branch['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">Create account</button>
  </form>
</details>
<?php endif; ?>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>Status</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($users as $row): ?>
      <tr>
        <td><?= h($row['name']) ?></td>
        <td><?= h($row['email']) ?></td>
        <td><?= h($row['role']) ?></td>
        <td><?= h($row['branch_name']) ?></td>
        <td><span class="badge <?= $row['is_active'] ? 'ok' : 'bad' ?>"><?= $row['is_active'] ? 'active' : 'inactive' ?></span></td>
        <?php if ($canManage): ?>
          <td>
            <?php if ((int) $row['id'] !== (int) $user['id']): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button class="btn ghost sm" type="submit"><?= $row['is_active'] ? 'Deactivate' : 'Activate' ?></button>
              </form>
            <?php endif; ?>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
