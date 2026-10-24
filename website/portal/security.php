<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('security');
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    if (($_POST['action'] ?? '') === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id && $id !== (int) $user['id']) {
            $db->prepare('UPDATE users SET is_active = CASE WHEN is_active=1 THEN 0 ELSE 1 END WHERE id=?')->execute([$id]);
            portal_log('Toggled account access', (string) $id);
            portal_flash('Account access updated.');
        }
    }
    header('Location: security.php');
    exit;
}

$accounts = $db->query('SELECT u.*, b.name AS branch_name FROM users u LEFT JOIN branches b ON b.id = u.branch_id ORDER BY u.role, u.name')->fetchAll();
$perPage = 5;
$totalLogs = (int) $db->query('SELECT COUNT(*) FROM activity_log')->fetchColumn();
$pages = max(1, (int) ceil($totalLogs / $perPage));
$page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;
$logs = $db->query('SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset)->fetchAll();
$active = count(array_filter($accounts, fn($row) => $row['is_active']));
portal_header('Data Security', $user);
?>
<div class="metrics">
  <article class="metric"><span>Accounts</span><b><?= count($accounts) ?></b></article>
  <article class="metric"><span>Active</span><b><?= $active ?></b></article>
  <article class="metric"><span>Admins</span><b><?= count(array_filter($accounts, fn($row) => $row['role'] === 'admin')) ?></b></article>
  <article class="metric"><span>Log events</span><b><?= (int) $db->query('SELECT COUNT(*) FROM activity_log')->fetchColumn() ?></b></article>
</div>
<section class="panel">
  <div class="panel-head"><h3>Access</h3></div>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($accounts as $row): ?>
      <tr>
        <td><?= h($row['name']) ?></td>
        <td><?= h($row['email']) ?></td>
        <td><?= h($row['role']) ?></td>
        <td><?= h($row['branch_name'] ?: '—') ?></td>
        <td><span class="badge <?= $row['is_active'] ? 'ok' : 'bad' ?>"><?= $row['is_active'] ? 'active' : 'disabled' ?></span></td>
        <td>
          <?php if ((int) $row['id'] !== (int) $user['id']): ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ghost sm" type="submit"><?= $row['is_active'] ? 'Disable' : 'Enable' ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<section class="panel" style="margin-top:1rem" id="activity">
  <div class="panel-head">
    <h3>Recent activity</h3>
    <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
  </div>
  <div class="table-wrap">
  <table>
    <thead><tr><th>#</th><th>Action</th><th>Details</th><th>By</th></tr></thead>
    <tbody>
    <?php if (!$logs): ?><tr><td colspan="4" class="empty">No activity yet.</td></tr><?php endif; ?>
    <?php foreach ($logs as $i => $row): ?>
      <tr>
        <td class="ref"><?= $offset + $i + 1 ?></td>
        <td><?= h($row['action']) ?></td>
        <td><?= h($row['details'] ?: '—') ?></td>
        <td><?= h($row['name'] ?: 'System') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= portal_pager('security.php', $page, $pages, 'activity') ?>
</section>
<?php portal_footer(); ?>
