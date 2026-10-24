<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('hr');
$db = portal_db();
$canManage = portal_is_admin_finance();

$mine = $db->prepare('SELECT * FROM employees WHERE user_id=?');
$mine->execute([$user['id']]);
$myEmployee = $mine->fetch() ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'employee' && $canManage) {
        $db->prepare('INSERT INTO employees (user_id, name, email, phone, job_title, department, salary, hire_date, status, branch_id) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $_POST['user_id'] ? (int) $_POST['user_id'] : null,
                trim($_POST['name'] ?? ''),
                trim($_POST['email'] ?? ''),
                preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? '')) ?: null,
                trim($_POST['job_title'] ?? ''),
                trim($_POST['department'] ?? ''),
                (float) ($_POST['salary'] ?? 0),
                $_POST['hire_date'] ?: null,
                'active',
                (int) ($_POST['branch_id'] ?? $user['branch_id']),
            ]);
        portal_log('Added employee', $_POST['name'] ?? '');
        portal_flash('Employee record saved.');
    } elseif ($action === 'leave' && $myEmployee) {
        $db->prepare('INSERT INTO leave_requests (employee_id, start_date, end_date, type, reason, status) VALUES (?,?,?,?,?,?)')
            ->execute([
                $myEmployee['id'],
                $_POST['start_date'] ?: date('Y-m-d'),
                $_POST['end_date'] ?: date('Y-m-d'),
                in_array($_POST['type'] ?? '', ['vacation', 'sick', 'emergency'], true) ? $_POST['type'] : 'vacation',
                trim($_POST['reason'] ?? ''),
                'pending',
            ]);
        portal_log('Filed leave request', $user['email']);
        portal_notify_finance(
            'Leave request from ' . $user['name'],
            ($myEmployee['name'] ?? $user['name']) . ' filed ' . ($_POST['type'] ?? 'leave') . '.',
            'hr.php',
            (int) $user['id']
        );
        portal_flash('Leave request submitted.');
    } elseif ($action === 'leave-status' && $canManage) {
        $status = $_POST['status'] === 'approved' ? 'approved' : 'rejected';
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT l.*, e.user_id, e.name FROM leave_requests l JOIN employees e ON e.id = l.employee_id WHERE l.id=?');
        $stmt->execute([$id]);
        $leave = $stmt->fetch();
        $db->prepare('UPDATE leave_requests SET status=? WHERE id=?')->execute([$status, $id]);
        if ($leave && !empty($leave['user_id'])) {
            portal_notify(
                (int) $leave['user_id'],
                'Leave ' . $status,
                'Your ' . $leave['type'] . ' request was ' . $status . '.',
                'hr.php',
                (int) $user['id']
            );
        }
        portal_flash('Leave ' . $status . '.');
    }
    header('Location: hr.php');
    exit;
}

$employees = $canManage
    ? $db->query('SELECT e.*, b.name AS branch_name FROM employees e LEFT JOIN branches b ON b.id = e.branch_id ORDER BY e.name')->fetchAll()
    : ($myEmployee ? [$myEmployee + ['branch_name' => $user['branch_name'] ?? '']] : []);
if ($canManage) {
    $leaves = $db->query('SELECT l.*, e.name FROM leave_requests l JOIN employees e ON e.id = l.employee_id ORDER BY l.id DESC')->fetchAll();
} elseif ($myEmployee) {
    $stmt = $db->prepare('SELECT l.*, e.name FROM leave_requests l JOIN employees e ON e.id = l.employee_id WHERE l.employee_id=? ORDER BY l.id DESC');
    $stmt->execute([$myEmployee['id']]);
    $leaves = $stmt->fetchAll();
} else {
    $leaves = [];
}
$users = $canManage ? $db->query('SELECT id, name, email FROM users ORDER BY name')->fetchAll() : [];
$branches = $canManage ? $db->query('SELECT * FROM branches ORDER BY id')->fetchAll() : [];
portal_header('Human Resource', $user);
?>
<div class="page-head">
  <div>
    <p>Employee records, departments, and leave requests.</p>
  </div>
  <div class="page-actions">
    <?php if ($canManage): ?><a class="btn ghost" href="payroll.php">Payroll</a><?php endif; ?>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Employees</span><b><?= $canManage ? (int) $db->query('SELECT COUNT(*) FROM employees')->fetchColumn() : ($myEmployee ? 1 : 0) ?></b></article>
  <article class="metric"><span>Active</span><b><?= $canManage ? (int) $db->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn() : ($myEmployee && $myEmployee['status'] === 'active' ? 1 : 0) ?></b></article>
  <article class="metric"><span>Pending leave</span><b><?= $canManage ? (int) $db->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn() : count(array_filter($leaves, fn($r) => $r['status'] === 'pending')) ?></b></article>
  <article class="metric"><span>Departments</span><b><?= $canManage ? (int) $db->query('SELECT COUNT(DISTINCT department) FROM employees WHERE department IS NOT NULL AND department<>""')->fetchColumn() : 1 ?></b></article>
</div>
<?php if ($canManage): ?>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New employee</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="employee">
    <label>Full name <input name="name" required></label>
    <label>Portal account
      <select name="user_id">
        <option value="">None</option>
        <?php foreach ($users as $account): ?>
          <option value="<?= (int) $account['id'] ?>"><?= h($account['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Email <input type="email" name="email"></label>
    <label>Mobile <input name="phone" maxlength="11" inputmode="numeric"></label>
    <label>Job title <input name="job_title"></label>
    <label>Department <input name="department" placeholder="Operations / Finance"></label>
    <label>Monthly salary <input name="salary" type="number" step="0.01" min="0"></label>
    <label>Hire date <input type="date" name="hire_date"></label>
    <label>Branch
      <select name="branch_id">
        <?php foreach ($branches as $branch): ?>
          <option value="<?= (int) $branch['id'] ?>"><?= h($branch['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">Save employee</button>
  </form>
</details>
<?php endif; ?>
<?php if ($myEmployee): ?>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> File leave</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="leave">
    <label>Type
      <select name="type">
        <option value="vacation">Vacation</option>
        <option value="sick">Sick</option>
        <option value="emergency">Emergency</option>
      </select>
    </label>
    <label>Start <input type="date" name="start_date" required></label>
    <label>End <input type="date" name="end_date" required></label>
    <label>Reason <input name="reason"></label>
    <button class="btn" type="submit">Submit leave</button>
  </form>
</details>
<?php endif; ?>
<section class="panel">
  <div class="panel-head"><h3>Employees</h3></div>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Title</th><th>Department</th><th>Branch</th><?php if ($canManage): ?><th>Salary</th><?php endif; ?><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$employees): ?><tr><td colspan="6" class="empty">No HR record is linked to your account yet.</td></tr><?php endif; ?>
    <?php foreach ($employees as $row): ?>
      <tr>
        <td><?= h($row['name']) ?></td>
        <td><?= h($row['job_title'] ?: '—') ?></td>
        <td><?= h($row['department'] ?: '—') ?></td>
        <td><?= h($row['branch_name'] ?? '—') ?></td>
        <?php if ($canManage): ?><td><?= peso($row['salary']) ?></td><?php endif; ?>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<section class="panel" style="margin-top:1rem">
  <div class="panel-head"><h3>Leave</h3></div>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php if (!$leaves): ?><tr><td colspan="6" class="empty">No leave requests.</td></tr><?php endif; ?>
    <?php foreach ($leaves as $row): ?>
      <tr>
        <td><?= h($row['name']) ?></td>
        <td><?= h($row['type']) ?></td>
        <td><?= h($row['start_date']) ?> – <?= h($row['end_date']) ?></td>
        <td><?= h($row['reason'] ?: '—') ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <?php if ($canManage && $row['status'] === 'pending'): ?>
          <td>
            <form method="post" class="row-actions">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="action" value="leave-status">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ok sm" name="status" value="approved" type="submit">Approve</button>
              <button class="btn bad sm" name="status" value="rejected" type="submit">Reject</button>
            </form>
          </td>
        <?php elseif ($canManage): ?>
          <td></td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
