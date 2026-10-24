<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();
$perPage = 15;
$total = (int) $db->query('SELECT COUNT(*) FROM activity_log')->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;
$rows = $db->query('SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset)->fetchAll();
portal_header('All History', $user);
?>
<div class="page-head">
  <div>
    <p>Audit trail of sign-ins, requests, billing, and approvals.</p>
  </div>
</div>
<section class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="4" class="empty">No activity yet.</td></tr><?php endif; ?>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= h(portal_when($row['created_at'])) ?></td>
          <td><?= h($row['name'] ?: 'System') ?></td>
          <td><?= h($row['action']) ?></td>
          <td><?= h($row['details']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= portal_pager('history.php', $page, $pages) ?>
</section>
<?php portal_footer(); ?>
