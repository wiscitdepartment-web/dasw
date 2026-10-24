<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('purchase');
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'vendor') {
        $db->prepare('INSERT INTO vendors (name, contact, phone, category) VALUES (?,?,?,?)')
            ->execute([
                trim($_POST['name'] ?? ''),
                trim($_POST['contact'] ?? ''),
                trim($_POST['phone'] ?? ''),
                trim($_POST['category'] ?? ''),
            ]);
        portal_log('Added vendor', $_POST['name'] ?? '');
        portal_flash('Vendor saved.');
    } elseif ($action === 'order') {
        $ref = portal_ref('PO');
        $db->prepare('INSERT INTO purchase_orders (ref, vendor_id, items, amount, status, order_date, branch_id, created_by, sku, qty, unit) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $ref,
                (int) ($_POST['vendor_id'] ?? 0),
                trim($_POST['items'] ?? ''),
                (float) ($_POST['amount'] ?? 0),
                'draft',
                $_POST['order_date'] ?: date('Y-m-d'),
                $user['branch_id'] ?: null,
                $user['id'],
                trim($_POST['sku'] ?? '') ?: null,
                (float) ($_POST['qty'] ?? 1),
                trim($_POST['unit'] ?? 'pc') ?: 'pc',
            ]);
        portal_log('Created purchase order', $ref);
        portal_notify_finance(
            $ref . ' created',
            $user['name'] . ' opened a purchase order.',
            'purchase.php',
            (int) $user['id']
        );
        portal_flash('Purchase order ' . $ref . ' created.');
    } elseif ($action === 'status' && portal_is_admin_finance()) {
        $status = in_array($_POST['status'], ['draft', 'ordered', 'received', 'cancelled'], true) ? $_POST['status'] : 'draft';
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM purchase_orders WHERE id=?');
        $stmt->execute([$id]);
        $po = $stmt->fetch();
        if ($status === 'received') {
            erp_receive_po($db, $id, $user);
            portal_flash('PO received. Inventory, AP, and the stock ledger were updated.');
        } else {
            $db->prepare('UPDATE purchase_orders SET status=? WHERE id=?')->execute([$status, $id]);
            portal_flash('Purchase order updated.');
        }
        if ($po && in_array($status, ['ordered', 'received', 'cancelled'], true)) {
            portal_notify(
                (int) $po['created_by'],
                $po['ref'] . ' ' . $status,
                'Purchase order is now ' . $status . '.',
                'purchase.php',
                (int) $user['id']
            );
        }
    }
    header('Location: purchase.php');
    exit;
}

$vendors = $db->query('SELECT * FROM vendors ORDER BY name')->fetchAll();
$orders = $db->query('SELECT p.*, v.name AS vendor_name, u.name AS buyer FROM purchase_orders p JOIN vendors v ON v.id = p.vendor_id LEFT JOIN users u ON u.id = p.created_by ORDER BY p.id DESC')->fetchAll();
$fileMap = erp_files_map($db, 'purchase_order', array_column($orders, 'id'));
$open = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM purchase_orders WHERE status IN ('draft','ordered')")->fetchColumn();
portal_header('Purchase', $user);
?>
<div class="page-head">
  <div>
    <p>Receive a PO to raise inventory. Print the PO, and attach the vendor DR or SI when it arrives.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="material-request.php">Material requests</a>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Vendors</span><b><?= count($vendors) ?></b></article>
  <article class="metric"><span>POs</span><b><?= count($orders) ?></b></article>
  <article class="metric"><span>Open value</span><b><?= peso($open) ?></b></article>
  <article class="metric"><span>Received</span><b><?= (int) $db->query("SELECT COUNT(*) FROM purchase_orders WHERE status='received'")->fetchColumn() ?></b></article>
</div>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New vendor</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="vendor">
    <label>Vendor <input name="name" required></label>
    <label>Category <input name="category" placeholder="HVAC / Steel / Fire"></label>
    <label>Contact <input name="contact"></label>
    <label>Phone <input name="phone"></label>
    <button class="btn" type="submit">Save vendor</button>
  </form>
</details>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> New purchase order</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="order">
    <label>Vendor
      <select name="vendor_id" required>
        <option value="">—</option>
        <?php foreach ($vendors as $vendor): ?>
          <option value="<?= (int) $vendor['id'] ?>"><?= h($vendor['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Amount <input name="amount" type="number" step="0.01" min="0" required></label>
    <label>Date <input type="date" name="order_date" value="<?= date('Y-m-d') ?>"></label>
    <label>SKU <input name="sku" placeholder="AC-VRF-01"></label>
    <label>Qty <input name="qty" type="number" step="0.01" min="0.01" value="1"></label>
    <label>Unit <input name="unit" value="pc"></label>
    <label style="grid-column:1/-1">Items <textarea name="items" required placeholder="Item list"></textarea></label>
    <button class="btn" type="submit">Create PO</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Ref</th><th>Vendor</th><th>Items</th><th>Amount</th><th>By</th><th>Status</th><?php if (portal_is_admin_finance()): ?><th></th><?php endif; ?><th>Docs</th></tr></thead>
    <tbody>
    <?php if (!$orders): ?><tr><td colspan="<?= portal_is_admin_finance() ? 8 : 7 ?>" class="empty">No purchase orders yet.</td></tr><?php endif; ?>
    <?php foreach ($orders as $row): ?>
      <tr>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($row['vendor_name']) ?></td>
        <td><?= h($row['items']) ?></td>
        <td><?= peso($row['amount']) ?></td>
        <td><?= h($row['buyer'] ?: '—') ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <?php if (portal_is_admin_finance()): ?>
          <td>
            <form method="post" class="row-actions">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <select name="status">
                <?php foreach (['draft', 'ordered', 'received', 'cancelled'] as $status): ?>
                  <option value="<?= $status ?>" <?= $row['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn ghost sm" type="submit">Update</button>
            </form>
          </td>
        <?php endif; ?>
        <td><?= erp_docs_cell('purchase_order', (int) $row['id'], 'purchase.php', $fileMap[(int) $row['id']] ?? []) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
