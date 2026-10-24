<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();
$accounts = $db->query('SELECT * FROM gl_accounts ORDER BY code')->fetchAll();
$balances = $db->query("SELECT account,
    COALESCE(SUM(CASE WHEN type='debit' THEN amount ELSE 0 END),0) AS debit,
    COALESCE(SUM(CASE WHEN type='credit' THEN amount ELSE 0 END),0) AS credit
  FROM accounting_entries GROUP BY account")->fetchAll(PDO::FETCH_UNIQUE);
portal_header('Chart of Accounts', $user);
?>
<div class="page-head">
  <div>
    <p>Standard GL used when Sales, Purchase, Payroll, and Disbursement post automatically.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="accounting.php">Journal</a>
    <a class="btn ghost" href="reports.php">Reports</a>
  </div>
</div>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
    <tbody>
    <?php foreach ($accounts as $row): ?>
      <?php
        $move = $balances[$row['name']] ?? ['debit' => 0, 'credit' => 0];
        $debit = (float) $move['debit'];
        $credit = (float) $move['credit'];
        $normal = in_array($row['type'], ['asset', 'expense'], true) ? $debit - $credit : $credit - $debit;
      ?>
      <tr>
        <td class="ref"><?= h($row['code']) ?></td>
        <td><?= h($row['name']) ?></td>
        <td><span class="badge muted"><?= h($row['type']) ?></span></td>
        <td><?= peso($debit) ?></td>
        <td><?= peso($credit) ?></td>
        <td><?= peso($normal) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
