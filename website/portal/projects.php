<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();
$manage = isset($_GET['manage']) && portal_is_admin_finance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_require_role(['admin', 'accounting']);
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $db->prepare('INSERT INTO projects (name, client, location, status, start_date, budget) VALUES (?,?,?,?,?,?)')
            ->execute([
                trim($_POST['name'] ?? ''),
                trim($_POST['client'] ?? ''),
                trim($_POST['location'] ?? ''),
                in_array($_POST['status'], ['planning', 'ongoing', 'completed'], true) ? $_POST['status'] : 'planning',
                $_POST['start_date'] ?: null,
                (float) ($_POST['budget'] ?? 0),
            ]);
        portal_log('Created project', $_POST['name'] ?? '');
        portal_flash('Project saved.');
    } elseif ($action === 'status') {
        $status = in_array($_POST['status'], ['planning', 'ongoing', 'completed'], true) ? $_POST['status'] : 'ongoing';
        $db->prepare('UPDATE projects SET status=? WHERE id=?')->execute([$status, (int) $_POST['id']]);
        portal_flash('Project updated.');
    }
    header('Location: projects.php?manage=1');
    exit;
}

$rows = $db->query('SELECT * FROM projects ORDER BY id DESC')->fetchAll();
portal_header($manage ? 'Project Management' : 'Project Overview', $user);
?>
<div class="page-head">
  <div>
    <p>Jobs across hospitals, malls, commercial, and industrial sites.</p>
  </div>
</div>
<?php if ($manage): ?>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> New project</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>Project name <input name="name" required></label>
    <label>Client <input name="client" required></label>
    <label>Location <input name="location"></label>
    <label>Budget <input name="budget" type="number" step="0.01" min="0"></label>
    <label>Start date <input type="date" name="start_date"></label>
    <label>Status
      <select name="status">
        <option value="planning">Planning</option>
        <option value="ongoing">Ongoing</option>
        <option value="completed">Completed</option>
      </select>
    </label>
    <button class="btn" type="submit">Save</button>
  </form>
</details>
<?php endif; ?>
<div class="jobs">
  <?php if (!$rows): ?><p class="empty" style="grid-column:1/-1">No projects yet.</p><?php endif; ?>
  <?php foreach ($rows as $row): ?>
    <article class="job">
      <span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span>
      <h3><?= h($row['name']) ?></h3>
      <p class="muted"><?= h($row['client']) ?> · <?= h($row['location']) ?></p>
      <p class="amt"><?= peso($row['budget']) ?></p>
      <p class="muted">Started <?= h($row['start_date'] ?: '—') ?></p>
      <?php if ($manage): ?>
        <form method="post" style="margin-top:0.75rem">
          <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
          <input type="hidden" name="action" value="status">
          <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
          <select name="status" onchange="this.form.submit()">
            <?php foreach (['planning', 'ongoing', 'completed'] as $st): ?>
              <option value="<?= $st ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php portal_footer(); ?>
