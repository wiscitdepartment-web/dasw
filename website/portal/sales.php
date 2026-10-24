<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('sales');
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'customer') {
        $db->prepare('INSERT INTO customers (name, contact, email, phone, city) VALUES (?,?,?,?,?)')
            ->execute([
                trim($_POST['name'] ?? ''),
                trim($_POST['contact'] ?? ''),
                trim($_POST['email'] ?? ''),
                trim($_POST['phone'] ?? ''),
                trim($_POST['city'] ?? ''),
            ]);
        portal_log('Added customer', $_POST['name'] ?? '');
        portal_flash('Customer saved.');
    } elseif ($action === 'order') {
        $ref = portal_ref('SO');
        $db->prepare('INSERT INTO sales_orders (ref, customer_id, project_id, title, amount, status, order_date, created_by) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([
                $ref,
                (int) ($_POST['customer_id'] ?? 0),
                $_POST['project_id'] ? (int) $_POST['project_id'] : null,
                trim($_POST['title'] ?? ''),
                (float) ($_POST['amount'] ?? 0),
                in_array($_POST['status'] ?? '', ['quotation', 'confirmed'], true) ? $_POST['status'] : 'quotation',
                $_POST['order_date'] ?: date('Y-m-d'),
                $user['id'],
            ]);
        portal_log('Created sales order', $ref);
        portal_flash('Sales order ' . $ref . ' created.');
    } elseif ($action === 'status') {
        $status = in_array($_POST['status'], ['quotation', 'confirmed', 'invoiced', 'cancelled'], true) ? $_POST['status'] : 'quotation';
        $db->prepare('UPDATE sales_orders SET status=? WHERE id=?')->execute([$status, (int) $_POST['id']]);
        portal_flash('Sales order updated.');
    } elseif ($action === 'invoice') {
        try {
            $no = erp_invoice_from_sales($db, (int) $_POST['id'], $user);
            portal_flash('Invoiced as ' . $no . '. AR, revenue, and 12% VAT posted to the ledger.');
        } catch (Throwable $e) {
            portal_flash($e->getMessage(), 'bad');
        }
    }
    header('Location: sales.php');
    exit;
}

$customers = $db->query('SELECT * FROM customers ORDER BY name')->fetchAll();
$projects = $db->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$orders = $db->query('SELECT s.*, c.name AS customer_name, p.name AS project_name, i.ref AS lead_ref FROM sales_orders s JOIN customers c ON c.id = s.customer_id LEFT JOIN projects p ON p.id = s.project_id LEFT JOIN website_inquiries i ON i.sales_order_id = s.id ORDER BY s.id DESC')->fetchAll();
$fileMap = erp_files_map($db, 'sales_order', array_column($orders, 'id'));
$pipeline = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM sales_orders WHERE status IN ('quotation','confirmed')")->fetchColumn();
portal_header('Sales', $user);
?>
<div class="page-head">
  <div>
    <p>Quote → confirm → invoice. Print a quotation PDF, or attach a signed copy. Billing posts AR, sales revenue, and 12% output VAT.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="leads.php">Website leads</a>
    <a class="btn ghost" href="billing.php">Billing</a>
    <a class="btn ghost" href="reports.php">Reports</a>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Customers</span><b><?= count($customers) ?></b></article>
  <article class="metric"><span>Orders</span><b><?= count($orders) ?></b></article>
  <article class="metric"><span>Open pipeline</span><b><?= peso($pipeline) ?></b></article>
  <article class="metric"><span>Invoiced</span><b><?= (int) $db->query("SELECT COUNT(*) FROM sales_orders WHERE status='invoiced'")->fetchColumn() ?></b></article>
</div>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New customer</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="customer">
    <label>Company <input name="name" required></label>
    <label>Contact <input name="contact"></label>
    <label>Email <input type="email" name="email"></label>
    <label>Phone <input name="phone"></label>
    <label>City <input name="city"></label>
    <button class="btn" type="submit">Save customer</button>
  </form>
</details>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> New sales order</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="order">
    <label>Customer
      <select name="customer_id" required>
        <option value="">—</option>
        <?php foreach ($customers as $customer): ?>
          <option value="<?= (int) $customer['id'] ?>"><?= h($customer['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Project
      <select name="project_id">
        <option value="">—</option>
        <?php foreach ($projects as $project): ?>
          <option value="<?= (int) $project['id'] ?>"><?= h($project['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Title <input name="title" required placeholder="HVAC package / electrical works"></label>
    <label>Amount <input name="amount" type="number" step="0.01" min="0" required></label>
    <label>Date <input type="date" name="order_date" value="<?= date('Y-m-d') ?>"></label>
    <label>Status
      <select name="status">
        <option value="quotation">Quotation</option>
        <option value="confirmed">Confirmed</option>
      </select>
    </label>
    <button class="btn" type="submit">Create order</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Ref</th><th>Customer</th><th>Title</th><th>Project</th><th>Amount</th><th>Status</th><th></th><th>Docs</th></tr></thead>
    <tbody>
    <?php if (!$orders): ?><tr><td colspan="8" class="empty">No sales orders yet.</td></tr><?php endif; ?>
    <?php foreach ($orders as $row): ?>
      <tr>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($row['customer_name']) ?></td>
        <td><?= h($row['title']) ?><?php if (!empty($row['lead_ref'])): ?><br><span class="muted">From <?= h($row['lead_ref']) ?></span><?php endif; ?></td>
        <td><?= h($row['project_name'] ?: '—') ?></td>
        <td><?= peso($row['amount']) ?><?php if ((float) ($row['vat_amount'] ?? 0) > 0): ?><br><span class="muted">+ VAT <?= peso($row['vat_amount']) ?></span><?php endif; ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <td>
          <form method="post" class="row-actions">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <?php if (empty($row['invoice_id']) && $row['status'] !== 'cancelled'): ?>
              <button class="btn sm" name="action" value="invoice" type="submit">Convert to invoice</button>
            <?php elseif (!empty($row['invoice_id'])): ?>
              <a class="link" href="billing.php">Invoiced</a>
            <?php endif; ?>
            <select name="status">
              <?php foreach (['quotation', 'confirmed', 'invoiced', 'cancelled'] as $status): ?>
                <option value="<?= $status ?>" <?= $row['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn ghost sm" name="action" value="status" type="submit">Update</button>
          </form>
        </td>
        <td><?= erp_docs_cell('sales_order', (int) $row['id'], 'sales.php', $fileMap[(int) $row['id']] ?? []) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
