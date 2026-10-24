<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();
$materials = $db->query("SELECT m.*, u.name AS requester FROM material_requests m JOIN users u ON u.id = m.requested_by WHERE m.status='pending' ORDER BY m.id DESC")->fetchAll();
$lineMap = erp_mr_lines_map($db, array_column($materials, 'id'));
$logistics = $db->query("SELECT * FROM logistics WHERE status IN ('pending','in-transit','scheduled') ORDER BY id DESC")->fetchAll();
portal_header('Incoming Requests', $user);
?>
<div class="page-head">
  <div>
    <p>Open work waiting for warehouse, purchasing, or delivery action.</p>
  </div>
</div>
<section class="panel">
  <div class="panel-head">
    <h3>Material requests</h3>
    <a class="link" href="material-request.php">Open module</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ref</th><th>By</th><th>Items</th><th>Priority</th><th>Cost</th></tr></thead>
      <tbody>
      <?php if (!$materials): ?><tr><td colspan="5" class="empty">No pending material requests.</td></tr><?php endif; ?>
      <?php foreach ($materials as $row): ?>
        <tr>
          <td class="ref"><?= h($row['ref']) ?></td>
          <td><?= h($row['requester']) ?></td>
          <td><?= erp_mr_lines_html($lineMap[(int) $row['id']] ?? [], (string) $row['items']) ?></td>
          <td><span class="badge <?= status_class($row['priority']) ?>"><?= h($row['priority']) ?></span></td>
          <td><?= peso($row['est_cost']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<section class="panel" style="margin-top:1rem">
  <div class="panel-head">
    <h3>In-flight logistics</h3>
    <a class="link" href="logistics.php">Open logistics</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ref</th><th>Direction</th><th>Items</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (!$logistics): ?><tr><td colspan="4" class="empty">No in-flight deliveries.</td></tr><?php endif; ?>
      <?php foreach ($logistics as $row): ?>
        <tr>
          <td class="ref"><?= h($row['ref']) ?></td>
          <td><?= h($row['direction']) ?></td>
          <td><?= h($row['items']) ?></td>
          <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php portal_footer(); ?>
