<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('production');
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $ref = portal_ref('WO');
        $db->prepare('INSERT INTO work_orders (ref, project_id, title, crew, status, due_date, created_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([
                $ref,
                $_POST['project_id'] ? (int) $_POST['project_id'] : null,
                trim($_POST['title'] ?? ''),
                trim($_POST['crew'] ?? ''),
                'queued',
                $_POST['due_date'] ?: null,
                $user['id'],
            ]);
        portal_log('Created work order', $ref);
        portal_flash('Work order ' . $ref . ' created.');
    } elseif ($action === 'status') {
        $status = in_array($_POST['status'], ['queued', 'in-progress', 'completed', 'cancelled'], true) ? $_POST['status'] : 'queued';
        $db->prepare('UPDATE work_orders SET status=? WHERE id=?')->execute([$status, (int) $_POST['id']]);
        portal_flash('Work order updated.');
    } elseif ($action === 'issue') {
        try {
            $wo = $db->prepare('SELECT ref FROM work_orders WHERE id=?');
            $wo->execute([(int) $_POST['work_order_id']]);
            $ref = (string) $wo->fetchColumn();
            erp_issue_stock($db, (int) $_POST['warehouse_id'], (float) ($_POST['qty'] ?? 0), $ref ?: portal_ref('WO'), trim($_POST['notes'] ?? 'Issued to job'), $user);
            portal_flash('Materials issued to the job. Inventory and COGS posted.');
        } catch (Throwable $e) {
            portal_flash($e->getMessage(), 'bad');
        }
    }
    header('Location: production.php');
    exit;
}

$projects = $db->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$rows = $db->query('SELECT w.*, p.name AS project_name, u.name AS creator FROM work_orders w LEFT JOIN projects p ON p.id = w.project_id LEFT JOIN users u ON u.id = w.created_by ORDER BY w.id DESC')->fetchAll();
$stock = $db->query('SELECT id, sku, item_name, qty, unit FROM warehouse ORDER BY item_name')->fetchAll();
portal_header('Production', $user);
?>
<div class="page-head">
  <div>
    <p>Issue warehouse materials to a job. That writes the stock ledger and posts COGS.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="projects.php">Projects</a>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Work orders</span><b><?= count($rows) ?></b></article>
  <article class="metric"><span>Queued</span><b><?= (int) $db->query("SELECT COUNT(*) FROM work_orders WHERE status='queued'")->fetchColumn() ?></b></article>
  <article class="metric"><span>In progress</span><b><?= (int) $db->query("SELECT COUNT(*) FROM work_orders WHERE status='in-progress'")->fetchColumn() ?></b></article>
  <article class="metric"><span>Completed</span><b><?= (int) $db->query("SELECT COUNT(*) FROM work_orders WHERE status='completed'")->fetchColumn() ?></b></article>
</div>
<details class="sheet" style="margin-top:1rem">
  <summary><?= portal_icon('plus') ?> New work order</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>Job title <input name="title" required placeholder="Install VRF / fabricate hood"></label>
    <label>Project
      <select name="project_id">
        <option value="">—</option>
        <?php foreach ($projects as $project): ?>
          <option value="<?= (int) $project['id'] ?>"><?= h($project['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Crew <input name="crew" placeholder="Juan / Fab shop"></label>
    <label>Due date <input type="date" name="due_date"></label>
    <button class="btn" type="submit">Create work order</button>
  </form>
</details>
<?php if ($stock && $rows): ?>
<details class="sheet">
  <summary><?= portal_icon('box') ?> Issue materials to job</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="issue">
    <label>Work order
      <select name="work_order_id" required>
        <?php foreach ($rows as $job): ?>
          <option value="<?= (int) $job['id'] ?>"><?= h($job['ref'] . ' — ' . $job['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Stock item
      <select name="warehouse_id" required>
        <?php foreach ($stock as $item): ?>
          <option value="<?= (int) $item['id'] ?>"><?= h($item['sku'] . ' · ' . $item['item_name'] . ' (' . $item['qty'] . ' ' . $item['unit'] . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Qty <input name="qty" type="number" step="0.01" min="0.01" required></label>
    <label>Notes <input name="notes" placeholder="Used on site"></label>
    <button class="btn" type="submit">Issue to job</button>
  </form>
</details>
<?php endif; ?>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Ref</th><th>Job</th><th>Project</th><th>Crew</th><th>Due</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">No work orders yet.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($row['title']) ?></td>
        <td><?= h($row['project_name'] ?: '—') ?></td>
        <td><?= h($row['crew'] ?: '—') ?></td>
        <td><?= h($row['due_date'] ?: '—') ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <td>
          <form method="post" class="row-actions">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <select name="status">
              <?php foreach (['queued', 'in-progress', 'completed', 'cancelled'] as $status): ?>
                <option value="<?= $status ?>" <?= $row['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn ghost sm" type="submit">Update</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
