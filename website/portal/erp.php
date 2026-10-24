<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();
$modules = portal_erp_modules($user);
$finance = portal_is_admin_finance();

$openSales = (int) $db->query("SELECT COUNT(*) FROM sales_orders WHERE status IN ('quotation','confirmed')")->fetchColumn();
$unpaidInv = (int) $db->query("SELECT COUNT(*) FROM invoices WHERE status!='paid'")->fetchColumn();
$openPos = (int) $db->query("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('draft','ordered')")->fetchColumn();
$newLeads = (int) $db->query("SELECT COUNT(*) FROM website_inquiries WHERE status='new'")->fetchColumn();
$activeJobs = (int) $db->query("SELECT COUNT(*) FROM work_orders WHERE status IN ('queued','in-progress')")->fetchColumn();
$pendingLeave = (int) $db->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
$draftPay = (int) $db->query("SELECT COUNT(*) FROM payroll_entries WHERE status='draft'")->fetchColumn();

$stats = [
    'accounting' => $unpaidInv ? $unpaidInv . ' unpaid invoices' : 'Ledger is current',
    'sales' => $openSales ? $openSales . ' open orders' : 'No open orders',
    'production' => $activeJobs ? $activeJobs . ' active jobs' : 'No active jobs',
    'collaboration' => 'Team channels',
    'payroll' => $draftPay ? $draftPay . ' drafts to pay' : 'No payroll drafts',
    'hr' => $pendingLeave ? $pendingLeave . ' leave to review' : 'No pending leave',
    'purchase' => $openPos ? $openPos . ' open POs' : 'No open POs',
];
$busy = [
    'accounting' => $unpaidInv > 0,
    'sales' => $openSales > 0,
    'production' => $activeJobs > 0,
    'payroll' => $draftPay > 0,
    'hr' => $pendingLeave > 0,
    'purchase' => $openPos > 0,
];

$queue = [];
if ($finance && $newLeads) {
    $queue[] = ['Website leads', $newLeads . ' new contact-form ' . ($newLeads === 1 ? 'inquiry' : 'inquiries'), 'leads.php'];
}
if ($finance && $openSales) {
    $queue[] = ['Sales', $openSales . ' quotes / orders still open', 'sales.php'];
}
if ($finance && $unpaidInv) {
    $queue[] = ['Billing', $unpaidInv . ' invoices waiting for collection', 'billing.php'];
}
if ($openPos) {
    $queue[] = ['Purchase', $openPos . ' POs to order or receive', 'purchase.php'];
}
if ($activeJobs) {
    $queue[] = ['Production', $activeJobs . ' jobs queued or in progress', 'production.php'];
}
if ($pendingLeave) {
    $queue[] = ['HR', $pendingLeave . ' leave requests to review', 'hr.php'];
}
if ($finance && $draftPay) {
    $queue[] = ['Payroll', $draftPay . ' drafts still unpaid', 'payroll.php'];
}

portal_header('ERP Overview', $user);
?>
<div class="page-head">
  <div>
    <p>Open work across the modules you can use. Totals and journals stay in Reports.</p>
  </div>
  <?php if ($finance): ?>
  <div class="page-actions">
    <a class="btn" href="reports.php">Financial reports</a>
    <a class="btn ghost" href="accounts.php">Chart of accounts</a>
  </div>
  <?php endif; ?>
</div>

<div class="erp-orbit" style="--n: <?= count($modules) ?>">
  <div class="erp-core">
    <img src="<?= h(portal_asset('images/wisc-mark.png')) ?>?v=4" alt="Deka Sales">
  </div>
  <?php foreach ($modules as $i => $module): ?>
    <?php $allowed = in_array($user['role'], $module['roles'], true); ?>
    <a class="erp-mod<?= $allowed ? '' : ' is-locked' ?><?= $allowed && !empty($busy[$module['key']]) ? ' is-busy' : '' ?>" style="--i: <?= $i ?>" href="<?= $allowed ? h($module['href']) : '#' ?>" <?= $allowed ? '' : 'aria-disabled="true"' ?>>
      <span class="erp-ico"><?= portal_icon($module['icon']) ?></span>
      <b><?= h($module['title']) ?></b>
      <small><?= $allowed ? h($stats[$module['key']] ?? $module['desc']) : 'No access for your role' ?></small>
    </a>
  <?php endforeach; ?>
</div>

<section class="panel">
  <div class="panel-head"><h3>Needs action</h3></div>
  <?php if (!$queue): ?>
    <p class="empty" style="padding:1rem 1.15rem">Nothing waiting. New quotes, POs, jobs, and leave will show up here.</p>
  <?php else: ?>
    <div class="erp-queue">
      <?php foreach ($queue as $item): ?>
        <a class="erp-task" href="<?= h($item[2]) ?>">
          <span>
            <b><?= h($item[0]) ?></b>
            <?= h($item[1]) ?>
          </span>
          <em>Open</em>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php portal_footer(); ?>
