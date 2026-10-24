<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin']);
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $type = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($type === 'material' && in_array($status, ['approved', 'rejected'], true)) {
        try {
            erp_mr_set_status($db, $id, $status, $user);
            portal_flash($status === 'approved' ? 'Request approved. Warehouse stock reserved.' : 'Request rejected.');
        } catch (Throwable $e) {
            portal_flash($e->getMessage(), 'bad');
        }
        header('Location: approvals.php');
        exit;
    }
    if ($type === 'disbursement' && $status === 'released') {
        $stmt = $db->prepare('SELECT * FROM disbursements WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $db->prepare("UPDATE disbursements SET status='released', date_disbursed=? WHERE id=?")->execute([date('Y-m-d'), $id]);
        portal_log('Approval: disbursement', 'released');
        if ($row) {
            portal_notify(
                (int) $row['requested_by'],
                $row['ref'] . ' released',
                'Funds for ' . $row['payee'] . ' were released.',
                'disbursement.php',
                (int) $user['id']
            );
        }
    }
    portal_flash('Record updated.');
    header('Location: approvals.php');
    exit;
}

$materials = $db->query("SELECT m.*, u.name AS requester FROM material_requests m JOIN users u ON u.id = m.requested_by WHERE m.status='pending' ORDER BY m.id DESC")->fetchAll();
$lineMap = erp_mr_lines_map($db, array_column($materials, 'id'));
$funds = $db->query("SELECT d.*, u.name AS requester FROM disbursements d JOIN users u ON u.id = d.requested_by WHERE d.status='pending' ORDER BY d.id DESC")->fetchAll();
portal_header('Edit Approvals', $user);
?>
<div class="page-head">
  <div>
    <p>Review pending operational and finance requests.</p>
  </div>
</div>
<section class="panel">
  <div class="panel-head">
    <h3>Pending material requests</h3>
    <span class="badge warn"><?= count($materials) ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ref</th><th>By</th><th>Items</th><th>Cost</th><th></th></tr></thead>
      <tbody>
      <?php if (!$materials): ?><tr><td colspan="5" class="empty">Nothing pending.</td></tr><?php endif; ?>
      <?php foreach ($materials as $row): ?>
        <tr>
          <td class="ref"><?= h($row['ref']) ?></td>
          <td><?= h($row['requester']) ?></td>
          <td><?= erp_mr_lines_html($lineMap[(int) $row['id']] ?? [], (string) $row['items']) ?></td>
          <td><?= peso($row['est_cost']) ?></td>
          <td>
            <form method="post" class="row-actions">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="type" value="material">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ok sm" name="status" value="approved">Approve</button>
              <button class="btn bad sm" name="status" value="rejected">Reject</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<section class="panel" style="margin-top:1rem">
  <div class="panel-head">
    <h3>Pending disbursements</h3>
    <span class="badge warn"><?= count($funds) ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ref</th><th>Payee</th><th>Purpose</th><th>Amount</th><th></th></tr></thead>
      <tbody>
      <?php if (!$funds): ?><tr><td colspan="5" class="empty">Nothing pending.</td></tr><?php endif; ?>
      <?php foreach ($funds as $row): ?>
        <tr>
          <td class="ref"><?= h($row['ref']) ?></td>
          <td><?= h($row['payee']) ?></td>
          <td><?= h($row['purpose']) ?></td>
          <td><?= peso($row['amount']) ?></td>
          <td>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="type" value="disbursement">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ok sm" name="status" value="released">Release</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php portal_footer(); ?>
