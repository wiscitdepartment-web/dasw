<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $db->prepare('INSERT INTO accounting_entries (entry_date, account, type, description, amount, ref, created_by) VALUES (?,?,?,?,?,?,?)')
        ->execute([
            $_POST['entry_date'] ?: date('Y-m-d'),
            trim($_POST['account'] ?? ''),
            $_POST['type'] === 'credit' ? 'credit' : 'debit',
            trim($_POST['description'] ?? ''),
            (float) ($_POST['amount'] ?? 0),
            trim($_POST['ref'] ?? ''),
            $user['id'],
        ]);
    portal_log('Posted accounting entry', $_POST['ref'] ?? '');
    portal_flash('Entry posted.');
    header('Location: accounting.php');
    exit;
}

$entries = $db->query('SELECT e.*, u.name FROM accounting_entries e LEFT JOIN users u ON u.id = e.created_by ORDER BY e.id DESC')->fetchAll();
$debit = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM accounting_entries WHERE type='debit'")->fetchColumn();
$credit = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM accounting_entries WHERE type='credit'")->fetchColumn();
portal_header('Accounting', $user);
?>
<div class="page-head">
  <div>
    <p>Manual journal plus automatic posts from Sales, Purchase, Payroll, and Disbursement.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="accounts.php">Chart of accounts</a>
    <a class="btn ghost" href="reports.php">ERP reports</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Total debit</span><b><?= peso($debit) ?></b></article>
  <article class="metric"><span>Total credit</span><b><?= peso($credit) ?></b></article>
  <article class="metric"><span>Net movement</span><b><?= peso($debit - $credit) ?></b></article>
  <article class="metric"><span>Entries</span><b><?= count($entries) ?></b></article>
</div>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New entry</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <label>Date <input type="date" name="entry_date" value="<?= date('Y-m-d') ?>" required></label>
    <label>Type
      <select name="type"><option value="debit">Debit</option><option value="credit">Credit</option></select>
    </label>
    <label>Account <input name="account" required placeholder="Cash / AR / Expense"></label>
    <label>Amount <input name="amount" type="number" step="0.01" min="0" required></label>
    <label>Reference <input name="ref"></label>
    <label>Description <input name="description" required></label>
    <button class="btn" type="submit">Post</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Account</th><th>Type</th><th>Description</th><th>Amount</th><th>Ref</th><th>By</th></tr></thead>
    <tbody>
    <?php foreach ($entries as $row): ?>
      <tr>
        <td><?= h($row['entry_date']) ?></td>
        <td><?= h($row['account']) ?></td>
        <td><span class="badge <?= status_class($row['type']) ?>"><?= h($row['type']) ?></span></td>
        <td><?= h($row['description']) ?></td>
        <td><?= peso($row['amount']) ?></td>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($row['name']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
