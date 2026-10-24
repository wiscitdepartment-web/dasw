<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $db->prepare('INSERT INTO warehouse (sku, item_name, qty, unit, location, branch_id) VALUES (?,?,?,?,?,?)')
            ->execute([
                trim($_POST['sku'] ?? ''),
                trim($_POST['item_name'] ?? ''),
                (float) ($_POST['qty'] ?? 0),
                trim($_POST['unit'] ?? 'pc'),
                trim($_POST['location'] ?? ''),
                (int) ($_POST['branch_id'] ?? $user['branch_id']),
            ]);
        portal_log('Added warehouse item', $_POST['sku'] ?? '');
        portal_flash('Stock item added.');
    } elseif ($action === 'adjust') {
        $old = $db->prepare('SELECT * FROM warehouse WHERE id=?');
        $old->execute([(int) $_POST['id']]);
        $item = $old->fetch();
        $qty = (float) ($_POST['qty'] ?? 0);
        $reserved = $item ? (float) ($item['reserved_qty'] ?? 0) : 0;
        if ($item && $qty + 0.0001 < $reserved) {
            portal_flash('On-hand cannot go below reserved (' . erp_qty_label($reserved) . ').', 'bad');
            header('Location: warehouse.php');
            exit;
        }
        $db->prepare('UPDATE warehouse SET qty=? WHERE id=?')->execute([$qty, (int) $_POST['id']]);
        if ($item) {
            $delta = $qty - (float) $item['qty'];
            $db->prepare('INSERT INTO stock_movements (warehouse_id, sku, item_name, qty, unit_cost, movement, ref, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$item['id'], $item['sku'], $item['item_name'], abs($delta), $item['unit_cost'] ?? 0, $delta >= 0 ? 'adjust-in' : 'adjust-out', 'ADJ', 'Manual stock count', $user['id']]);
        }
        portal_flash('Quantity updated and logged in the stock ledger.');
    }
    header('Location: warehouse.php');
    exit;
}

$branches = $db->query('SELECT * FROM branches ORDER BY id')->fetchAll();
$rows = $db->query('SELECT w.*, b.name AS branch_name FROM warehouse w LEFT JOIN branches b ON b.id = w.branch_id ORDER BY w.item_name')->fetchAll();
$moves = $db->query('SELECT m.*, u.name FROM stock_movements m LEFT JOIN users u ON u.id = m.created_by ORDER BY m.id DESC LIMIT 20')->fetchAll();
$value = (float) $db->query('SELECT COALESCE(SUM(qty * unit_cost),0) FROM warehouse')->fetchColumn();
portal_header('Warehouse Stock', $user);
?>
<div class="page-head">
  <div>
    <p>On-hand, reserved, and available stock. Material requests reserve on approve and deduct on issue.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="purchase.php">Purchases</a>
    <a class="btn ghost" href="reports.php">Reports</a>
  </div>
</div>
<div class="metrics two">
  <article class="metric"><span>SKUs</span><b><?= count($rows) ?></b></article>
  <article class="metric"><span>Inventory value</span><b><?= peso($value) ?></b></article>
</div>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> Add item</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>SKU <input name="sku" required></label>
    <label>Item name <input name="item_name" required></label>
    <label>Qty <input name="qty" type="number" step="0.01" required></label>
    <label>Unit <input name="unit" value="pc"></label>
    <label>Location <input name="location"></label>
    <label>Branch
      <select name="branch_id">
        <?php foreach ($branches as $branch): ?>
          <option value="<?= (int) $branch['id'] ?>"><?= h($branch['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">Save</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>SKU</th><th>Item</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Unit cost</th><th>Value</th><th>Location</th><th>Branch</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <?php $avail = erp_wh_available($row); ?>
      <tr>
        <td class="ref"><?= h($row['sku']) ?></td>
        <td><?= h($row['item_name']) ?></td>
        <td>
          <form method="post" class="row-actions">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="action" value="adjust">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <input name="qty" type="number" step="0.01" value="<?= h($row['qty']) ?>" style="width:7rem">
            <button class="btn ghost sm" type="submit">Update</button>
          </form>
        </td>
        <td><?= h(erp_qty_label((float) ($row['reserved_qty'] ?? 0))) ?></td>
        <td><?= h(erp_qty_label($avail)) ?> <?= h($row['unit']) ?></td>
        <td><?= peso($row['unit_cost'] ?? 0) ?></td>
        <td><?= peso(((float) $row['qty']) * ((float) ($row['unit_cost'] ?? 0))) ?></td>
        <td><?= h($row['location']) ?></td>
        <td><?= h($row['branch_name']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<section class="panel" style="margin-top:1rem">
  <div class="panel-head"><h3>Stock ledger</h3></div>
  <div class="table-wrap">
  <table>
    <thead><tr><th>When</th><th>Move</th><th>SKU</th><th>Item</th><th>Qty</th><th>Ref</th><th>By</th></tr></thead>
    <tbody>
    <?php if (!$moves): ?><tr><td colspan="7" class="empty">No movements yet.</td></tr><?php endif; ?>
    <?php foreach ($moves as $row): ?>
      <tr>
        <td><?= h(portal_when($row['created_at'])) ?></td>
        <td><span class="badge <?= in_array($row['movement'], ['out', 'adjust-out'], true) ? 'warn' : ($row['movement'] === 'reserve' ? 'info' : 'ok') ?>"><?= h($row['movement']) ?></span></td>
        <td class="ref"><?= h($row['sku'] ?: '—') ?></td>
        <td><?= h($row['item_name']) ?></td>
        <td><?= h($row['qty']) ?></td>
        <td><?= h($row['ref'] ?: '—') ?></td>
        <td><?= h($row['name'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
