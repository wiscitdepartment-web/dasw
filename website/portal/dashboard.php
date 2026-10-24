<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();

$pendingMr = (int) $db->query("SELECT COUNT(*) FROM material_requests WHERE status='pending'")->fetchColumn();
$openProjects = (int) $db->query("SELECT COUNT(*) FROM projects WHERE status IN ('ongoing','planning')")->fetchColumn();
$inTransit = (int) $db->query("SELECT COUNT(*) FROM logistics WHERE status IN ('pending','in-transit','scheduled')")->fetchColumn();
$unpaid = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status!='paid'")->fetchColumn();
$recentMr = $db->query('SELECT m.*, u.name AS requester FROM material_requests m JOIN users u ON u.id = m.requested_by ORDER BY m.id DESC LIMIT 5')->fetchAll();
$recentLog = $db->query('SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 6')->fetchAll();

portal_header('Dashboard', $user);
?>
<div class="page-head">
  <div>
    <p>Live counts for <?= h($user['branch_name'] ?? 'all branches') ?> — requests, jobs, and collections that still need action.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="erp.php">ERP</a>
    <a class="btn ghost" href="logistics.php">Logistics</a>
    <a class="btn" href="material-request.php"><?= portal_icon('plus') ?> New request</a>
  </div>
</div>

<div class="metrics">
  <article class="metric"><span>Pending requests</span><b><?= $pendingMr ?></b></article>
  <article class="metric"><span>Open projects</span><b><?= $openProjects ?></b></article>
  <article class="metric"><span>Active logistics</span><b><?= $inTransit ?></b></article>
  <article class="metric"><span>Outstanding billing</span><b><?= peso($unpaid) ?></b></article>
</div>

<div class="two-col" style="margin-top:1rem">
  <section class="panel">
    <div class="panel-head">
      <h3>Recent material requests</h3>
      <a class="link" href="material-request.php">View all</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ref</th><th>Requested by</th><th>Priority</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$recentMr): ?>
          <tr><td colspan="4" class="empty">No requests yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentMr as $row): ?>
          <tr>
            <td class="ref"><?= h($row['ref']) ?></td>
            <td><?= h($row['requester']) ?></td>
            <td><span class="badge <?= status_class($row['priority']) ?>"><?= h($row['priority']) ?></span></td>
            <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="panel">
    <div class="panel-head">
      <h3>Activity</h3>
      <?php if (portal_is_admin_finance()): ?>
        <a class="link" href="history.php">History</a>
      <?php endif; ?>
    </div>
    <div class="feed">
      <?php if (!$recentLog): ?><p class="empty">No activity yet.</p><?php endif; ?>
      <?php foreach ($recentLog as $row): ?>
        <div class="feed-item">
          <b><?= h($row['action']) ?></b>
          <span><?= h($row['details']) ?></span>
          <time><?= h($row['name'] ?: 'System') ?> · <?= h(portal_when($row['created_at'])) ?></time>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php portal_footer(); ?>
