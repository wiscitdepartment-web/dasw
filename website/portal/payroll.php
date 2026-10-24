<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('payroll');
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $basic = (float) ($_POST['basic_pay'] ?? 0);
        $deduct = (float) ($_POST['deductions'] ?? 0);
        $db->prepare('INSERT INTO payroll_entries (employee_id, period, basic_pay, deductions, net_pay, status, created_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([
                (int) ($_POST['employee_id'] ?? 0),
                trim($_POST['period'] ?? date('Y-m')),
                $basic,
                $deduct,
                max(0, $basic - $deduct),
                'draft',
                $user['id'],
            ]);
        portal_log('Created payroll entry', $_POST['period'] ?? '');
        portal_flash('Payroll entry created.');
    } elseif ($action === 'pay') {
        erp_pay_payroll($db, (int) $_POST['id'], $user);
        portal_flash('Payroll paid. Expense and cash posted to the ledger.');
    }
    header('Location: payroll.php');
    exit;
}

$employees = $db->query("SELECT * FROM employees WHERE status='active' ORDER BY name")->fetchAll();
$rows = $db->query('SELECT p.*, e.name FROM payroll_entries p JOIN employees e ON e.id = p.employee_id ORDER BY p.id DESC')->fetchAll();
$fileMap = erp_files_map($db, 'payroll', array_column($rows, 'id'));
$draft = (float) $db->query("SELECT COALESCE(SUM(net_pay),0) FROM payroll_entries WHERE status='draft'")->fetchColumn();
$paid = (float) $db->query("SELECT COALESCE(SUM(net_pay),0) FROM payroll_entries WHERE status='paid'")->fetchColumn();
portal_header('Payroll', $user);
?>
<div class="page-head">
  <div>
    <p>Mark paid to post Payroll Expense and Cash. Print a payslip PDF, or attach a signed copy.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="hr.php">HR</a>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Entries</span><b><?= count($rows) ?></b></article>
  <article class="metric"><span>Draft net</span><b><?= peso($draft) ?></b></article>
  <article class="metric"><span>Paid net</span><b><?= peso($paid) ?></b></article>
  <article class="metric"><span>Staff on file</span><b><?= count($employees) ?></b></article>
</div>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New payroll entry</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>Employee
      <select name="employee_id" required>
        <?php foreach ($employees as $employee): ?>
          <option value="<?= (int) $employee['id'] ?>"><?= h($employee['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Period <input name="period" value="<?= date('Y-m') ?>" required placeholder="2026-09"></label>
    <label>Basic pay <input name="basic_pay" type="number" step="0.01" min="0" required></label>
    <label>Deductions <input name="deductions" type="number" step="0.01" min="0" value="0"></label>
    <button class="btn" type="submit">Save draft</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Employee</th><th>Period</th><th>Basic</th><th>Deductions</th><th>Net</th><th>Status</th><th></th><th>Docs</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">No payroll entries yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= h($row['name']) ?></td>
        <td><?= h($row['period']) ?></td>
        <td><?= peso($row['basic_pay']) ?></td>
        <td><?= peso($row['deductions']) ?></td>
        <td><?= peso($row['net_pay']) ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <td>
          <?php if ($row['status'] !== 'paid'): ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="action" value="pay">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ok sm" type="submit">Mark paid</button>
            </form>
          <?php else: ?>
            <?= h($row['paid_at'] ?: '') ?>
          <?php endif; ?>
        </td>
        <td><?= erp_docs_cell('payroll', (int) $row['id'], 'payroll.php', $fileMap[(int) $row['id']] ?? []) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
