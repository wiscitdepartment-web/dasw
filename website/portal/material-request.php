<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        try {
            $type = ($_POST['request_type'] ?? 'stock') === 'purchase' ? 'purchase' : 'stock';
            $lines = erp_mr_collect_lines($db, $_POST);
            $ref = portal_ref('MR');
            $db->beginTransaction();
            $db->prepare('INSERT INTO material_requests (ref, request_type, requested_by, dept, items, est_cost, priority, status, branch_id) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $ref,
                    $type,
                    $user['id'],
                    trim($_POST['dept'] ?? ''),
                    erp_mr_summary($lines),
                    erp_mr_cost($lines),
                    $_POST['priority'] ?? 'medium',
                    'pending',
                    $user['branch_id'],
                ]);
            erp_mr_save_lines($db, (int) $db->lastInsertId(), $lines);
            $db->commit();
            portal_log('Created material request', $ref);
            portal_notify_finance(
                $ref . ' needs review',
                $user['name'] . ' submitted a material request.',
                'material-request.php',
                (int) $user['id']
            );
            portal_flash('Request ' . $ref . ' submitted.');
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            portal_flash($e->getMessage(), 'bad');
        }
    } elseif ($action === 'status' && portal_is_admin_finance()) {
        try {
            $status = $_POST['status'] === 'approved' ? 'approved' : 'rejected';
            erp_mr_set_status($db, (int) ($_POST['id'] ?? 0), $status, $user);
            portal_flash($status === 'approved' ? 'Request approved. Warehouse stock reserved.' : 'Request rejected.');
        } catch (Throwable $e) {
            portal_flash($e->getMessage(), 'bad');
        }
    } elseif ($action === 'issue' && portal_is_admin_finance()) {
        try {
            erp_mr_issue($db, (int) ($_POST['id'] ?? 0), $user);
            portal_flash('Stock issued. On-hand deducted and reservation cleared.');
        } catch (Throwable $e) {
            portal_flash($e->getMessage(), 'bad');
        }
    }
    header('Location: material-request.php');
    exit;
}

$stock = $db->query('SELECT id, sku, item_name, qty, reserved_qty, unit, unit_cost FROM warehouse ORDER BY item_name')->fetchAll();
$rows = $db->query('SELECT m.*, u.name AS requester, b.name AS branch_name FROM material_requests m JOIN users u ON u.id = m.requested_by LEFT JOIN branches b ON b.id = m.branch_id ORDER BY m.id DESC')->fetchAll();
$lineMap = erp_mr_lines_map($db, array_column($rows, 'id'));
$skuOptions = '';
foreach ($stock as $item) {
    $avail = erp_wh_available($item);
    $skuOptions .= '<option value="' . (int) $item['id'] . '"'
        . ' data-name="' . h($item['item_name']) . '"'
        . ' data-unit="' . h($item['unit'] ?: 'pc') . '"'
        . ' data-cost="' . h($item['unit_cost'] ?? 0) . '"'
        . ' data-avail="' . h(erp_qty_label($avail)) . '">'
        . h($item['sku'] . ' — ' . $item['item_name'] . ' (' . erp_qty_label($avail) . ' ' . ($item['unit'] ?: 'pc') . ' avail)')
        . '</option>';
}
$finance = portal_is_admin_finance();
portal_header('Material Request', $user);
?>
<div class="page-head">
  <div>
    <p>Pick warehouse SKUs as line items. Approval reserves quantity; Issue deducts on-hand stock.</p>
  </div>
  <?php if ($finance): ?>
  <div class="page-actions">
    <a class="btn ghost" href="warehouse.php">Warehouse</a>
  </div>
  <?php endif; ?>
</div>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> New request</summary>
  <form method="post" class="form-grid two" id="mr-form">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="est_cost" id="mr-est-cost" value="0">
    <label>Type
      <select name="request_type">
        <option value="stock">Stock</option>
        <option value="purchase">Purchase</option>
      </select>
    </label>
    <label>Dept / Route
      <input name="dept" required placeholder="MEP / Site">
    </label>
    <label>Priority
      <select name="priority">
        <option value="low">Low</option>
        <option value="medium" selected>Medium</option>
        <option value="high">High</option>
        <option value="urgent">Urgent</option>
      </select>
    </label>
    <p class="muted" id="mr-hint">Stock requests reserve warehouse SKUs when approved, then deduct when issued.</p>
    <div class="mr-lines-block">
      <div class="mr-lines-head">
        <strong>Line items</strong>
        <button class="btn ghost sm" type="button" data-add-line>Add line</button>
      </div>
      <div id="mr-lines">
        <div class="mr-line">
          <label>Warehouse SKU
            <select name="line_sku[]">
              <option value="">Custom item</option>
              <?= $skuOptions ?>
            </select>
          </label>
          <label>Item name
            <input name="line_name[]" placeholder="Name if custom">
          </label>
          <label>Qty
            <input name="line_qty[]" type="number" step="0.01" min="0.01" value="1">
          </label>
          <label>Unit
            <input name="line_unit[]" value="pc">
          </label>
          <div class="mr-line-side">
            <p class="mr-line-meta"></p>
            <button class="btn ghost sm" type="button" data-remove-line>Remove</button>
          </div>
        </div>
      </div>
      <p class="mr-total">Est. cost <strong id="mr-est-label">₱0.00</strong> <span class="muted">from warehouse unit cost</span></p>
    </div>
    <button class="btn" type="submit">Submit request</button>
  </form>
</details>
<template id="mr-line-template">
  <div class="mr-line">
    <label>Warehouse SKU
      <select name="line_sku[]">
        <option value="">Custom item</option>
        <?= $skuOptions ?>
      </select>
    </label>
    <label>Item name
      <input name="line_name[]" placeholder="Name if custom">
    </label>
    <label>Qty
      <input name="line_qty[]" type="number" step="0.01" min="0.01" value="1">
    </label>
    <label>Unit
      <input name="line_unit[]" value="pc">
    </label>
    <div class="mr-line-side">
      <p class="mr-line-meta"></p>
      <button class="btn ghost sm" type="button" data-remove-line>Remove</button>
    </div>
  </div>
</template>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Ref #</th><th>Type</th><th>Requested By</th><th>Dept / Route</th><th>Items</th><th>Est. Cost</th><th>Priority</th><th>Status</th><?php if ($finance): ?><th>Actions</th><?php endif; ?></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="<?= $finance ? 9 : 8 ?>" class="empty">No requests found.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <?php $lines = $lineMap[(int) $row['id']] ?? []; ?>
      <tr>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($row['request_type']) ?></td>
        <td><?= h($row['requester']) ?><br><span class="muted"><?= h($row['branch_name']) ?></span></td>
        <td><?= h($row['dept']) ?></td>
        <td><?= erp_mr_lines_html($lines, (string) $row['items']) ?></td>
        <td><?= peso($row['est_cost']) ?></td>
        <td><span class="badge <?= status_class($row['priority']) ?>"><?= h($row['priority']) ?></span></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <?php if ($finance): ?>
          <td>
            <?php if ($row['status'] === 'pending'): ?>
              <form method="post" class="row-actions">
                <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button class="btn ok sm" name="status" value="approved">Approve</button>
                <button class="btn bad sm" name="status" value="rejected">Reject</button>
              </form>
            <?php elseif ($row['status'] === 'approved' && ($row['request_type'] ?? '') === 'stock' && erp_mr_has_stock_lines($lines)): ?>
              <form method="post" class="row-actions">
                <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
                <input type="hidden" name="action" value="issue">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button class="btn sm" type="submit">Issue</button>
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
