<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $no = portal_ref('INV');
        $db->prepare('INSERT INTO invoices (invoice_no, client, project_id, amount, status, due_date, created_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([
                $no,
                trim($_POST['client'] ?? ''),
                $_POST['project_id'] ? (int) $_POST['project_id'] : null,
                (float) ($_POST['amount'] ?? 0),
                'unpaid',
                $_POST['due_date'] ?: null,
                $user['id'],
            ]);
        erp_post($db, (int) $user['id'], date('Y-m-d'), 'Accounts Receivable', 'debit', 'Manual invoice ' . $no, (float) ($_POST['amount'] ?? 0), $no);
        erp_post($db, (int) $user['id'], date('Y-m-d'), 'Sales Revenue', 'credit', 'Manual invoice ' . $no, (float) ($_POST['amount'] ?? 0), $no);
        $db->prepare('UPDATE invoices SET posted_ar=1 WHERE invoice_no=?')->execute([$no]);
        portal_log('Created invoice', $no);
        portal_flash('Invoice ' . $no . ' created and posted to AR.');
    } elseif ($action === 'status') {
        $status = in_array($_POST['status'], ['unpaid', 'partial', 'paid'], true) ? $_POST['status'] : 'unpaid';
        if ($status === 'paid') {
            erp_collect_invoice($db, (int) $_POST['id'], $user);
            portal_flash('Invoice collected. Cash and AR posted.');
        } else {
            $db->prepare('UPDATE invoices SET status=? WHERE id=?')->execute([$status, (int) $_POST['id']]);
            portal_log('Updated invoice', $status);
            portal_flash('Invoice updated.');
        }
    }
    header('Location: billing.php');
    exit;
}

$projects = $db->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$rows = $db->query('SELECT i.*, p.name AS project_name FROM invoices i LEFT JOIN projects p ON p.id = i.project_id ORDER BY i.id DESC')->fetchAll();
$fileMap = erp_files_map($db, 'invoice', array_column($rows, 'id'));
$open = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status!='paid'")->fetchColumn();
portal_header('Billing', $user);
?>
<div class="page-head">
  <div>
    <p>Collections post Cash and clear Accounts Receivable. Print an invoice PDF, or attach the SI / OR / DR scan.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="sales.php">Sales</a>
    <a class="btn ghost" href="accounting.php">Ledger</a>
    <a class="btn ghost" href="reports.php">Reports</a>
  </div>
</div>
<div class="metrics two">
  <article class="metric"><span>Invoices</span><b><?= count($rows) ?></b></article>
  <article class="metric"><span>Outstanding</span><b><?= peso($open) ?></b></article>
</div>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New invoice</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>Client <input name="client" required></label>
    <label>Project
      <select name="project_id">
        <option value="">—</option>
        <?php foreach ($projects as $project): ?>
          <option value="<?= (int) $project['id'] ?>"><?= h($project['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Amount <input name="amount" type="number" step="0.01" min="0" required></label>
    <label>Due date <input type="date" name="due_date"></label>
    <button class="btn" type="submit">Create</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Invoice</th><th>Client</th><th>Project</th><th>Amount</th><th>Due</th><th>Status</th><th></th><th>Docs</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">No invoices yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td class="ref"><?= h($row['invoice_no']) ?></td>
        <td><?= h($row['client']) ?></td>
        <td><?= h($row['project_name'] ?: '—') ?></td>
        <td><?= peso($row['amount']) ?></td>
        <td><?= h($row['due_date'] ?: '—') ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <td>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <select name="status" onchange="this.form.submit()">
              <?php foreach (['unpaid', 'partial', 'paid'] as $st): ?>
                <option value="<?= $st ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </td>
        <td><?= erp_docs_cell('invoice', (int) $row['id'], 'billing.php', $fileMap[(int) $row['id']] ?? []) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
