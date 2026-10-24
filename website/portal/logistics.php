<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();
$tab = ($_GET['tab'] ?? 'incoming') === 'outgoing' ? 'outgoing' : 'incoming';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $direction = $_POST['direction'] === 'outgoing' ? 'outgoing' : 'incoming';
        $ref = portal_ref($direction === 'incoming' ? 'IN' : 'OUT');
        $db->prepare('INSERT INTO logistics (direction, ref, vendor, destination, items, qty, total_cost, order_date, status, branch_id, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $direction,
                $ref,
                trim($_POST['vendor'] ?? '') ?: null,
                trim($_POST['destination'] ?? '') ?: null,
                trim($_POST['items'] ?? ''),
                (float) ($_POST['qty'] ?? 1),
                (float) ($_POST['total_cost'] ?? 0),
                $_POST['order_date'] ?: date('Y-m-d'),
                $direction === 'incoming' ? 'in-transit' : 'scheduled',
                $user['branch_id'],
                $user['id'],
            ]);
        portal_log('Created logistics ' . $direction, $ref);
        portal_flash($ref . ' created.');
        header('Location: logistics.php?tab=' . $direction);
        exit;
    }
    if ($action === 'receive') {
        $db->prepare("UPDATE logistics SET status='delivered' WHERE id=?")->execute([(int) $_POST['id']]);
        portal_log('Marked logistics delivered', (string) $_POST['id']);
        portal_flash('Marked as delivered.');
        header('Location: logistics.php?tab=' . $tab);
        exit;
    }
}

$rows = $db->prepare('SELECT l.*, u.name AS creator FROM logistics l LEFT JOIN users u ON u.id = l.created_by WHERE l.direction=? ORDER BY l.id DESC');
$rows->execute([$tab]);
$rows = $rows->fetchAll();
$fileMap = erp_files_map($db, 'logistics', array_column($rows, 'id'));
$returnTo = 'logistics.php?tab=' . $tab;
portal_header($tab === 'incoming' ? 'Logistics (Incoming)' : 'Logistics (Outgoing)', $user);
?>
<div class="page-head">
  <div>
    <p>Track incoming orders and outgoing site deliveries. Print a DR, or attach the signed paper copy.</p>
  </div>
  <nav class="seg">
    <a class="<?= $tab === 'incoming' ? 'is-on' : '' ?>" href="logistics.php?tab=incoming">Incoming</a>
    <a class="<?= $tab === 'outgoing' ? 'is-on' : '' ?>" href="logistics.php?tab=outgoing">Outgoing</a>
  </nav>
</div>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> New <?= $tab === 'incoming' ? 'order' : 'delivery' ?></summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="direction" value="<?= h($tab) ?>">
    <?php if ($tab === 'incoming'): ?>
      <label>Vendor <input name="vendor" required></label>
      <label>Qty <input name="qty" type="number" step="0.01" min="0" required></label>
      <label>Total cost <input name="total_cost" type="number" step="0.01" min="0" required></label>
    <?php else: ?>
      <label>Destination <input name="destination" required placeholder="Project / site"></label>
      <label>Qty <input name="qty" type="number" step="0.01" min="0" value="1"></label>
    <?php endif; ?>
    <label>Date <input name="order_date" type="date" value="<?= date('Y-m-d') ?>" required></label>
    <label style="grid-column:1/-1">Items <textarea name="items" rows="3" required></textarea></label>
    <button class="btn" type="submit">Save</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Ref</th>
        <th><?= $tab === 'incoming' ? 'Vendor' : 'Destination' ?></th>
        <th>Items</th>
        <th>Qty</th>
        <?php if ($tab === 'incoming'): ?><th>Cost</th><?php endif; ?>
        <th>Date</th>
        <th>Status</th>
        <th></th>
        <th>Docs</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="<?= $tab === 'incoming' ? 9 : 8 ?>" class="empty">No <?= h($tab) ?> records yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($tab === 'incoming' ? $row['vendor'] : $row['destination']) ?></td>
        <td><?= h($row['items']) ?></td>
        <td><?= h($row['qty']) ?></td>
        <?php if ($tab === 'incoming'): ?><td><?= peso($row['total_cost']) ?></td><?php endif; ?>
        <td><?= h($row['order_date']) ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <td>
          <?php if ($row['status'] !== 'delivered'): ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="action" value="receive">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ghost sm" type="submit">Mark delivered</button>
            </form>
          <?php endif; ?>
        </td>
        <td><?= erp_docs_cell('logistics', (int) $row['id'], $returnTo, $fileMap[(int) $row['id']] ?? []) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
