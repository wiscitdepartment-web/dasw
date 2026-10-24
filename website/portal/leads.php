<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_module('sales');
$db = portal_db();

$statuses = ['new', 'assigned', 'quoted', 'converted', 'closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $back = 'leads.php' . ($id ? ('?id=' . $id) : '');

    try {
        if (!$id) {
            throw new RuntimeException('Missing inquiry.');
        }
        $row = $db->prepare('SELECT * FROM website_inquiries WHERE id = ?');
        $row->execute([$id]);
        $inquiry = $row->fetch();
        if (!$inquiry) {
            throw new RuntimeException('Inquiry not found.');
        }

        if ($action === 'assign') {
            $branchId = (int) ($_POST['branch_id'] ?? 0);
            if ($branchId < 1) {
                throw new RuntimeException('Choose a branch.');
            }
            $status = in_array($inquiry['status'], ['new', 'assigned'], true) ? 'assigned' : $inquiry['status'];
            $db->prepare('UPDATE website_inquiries SET branch_id=?, assigned_to=?, status=?, notes=?, updated_at=NOW() WHERE id=?')
                ->execute([
                    $branchId,
                    $user['id'],
                    $status,
                    trim((string) ($_POST['notes'] ?? '')) ?: ($inquiry['notes'] ?? null),
                    $id,
                ]);
            portal_log('Assigned website inquiry', $inquiry['ref']);
            portal_flash('Lead assigned to a branch.');
        } elseif ($action === 'quote') {
            $amount = (float) ($_POST['amount'] ?? 0);
            if ($amount <= 0) {
                throw new RuntimeException('Enter a quote amount.');
            }
            if ($inquiry['status'] === 'converted' || $inquiry['status'] === 'closed') {
                throw new RuntimeException('This inquiry can no longer be quoted.');
            }
            $db->prepare('UPDATE website_inquiries SET quote_amount=?, notes=?, status=?, assigned_to=?, updated_at=NOW() WHERE id=?')
                ->execute([
                    $amount,
                    trim((string) ($_POST['notes'] ?? '')) ?: ($inquiry['notes'] ?? null),
                    'quoted',
                    $user['id'],
                    $id,
                ]);
            portal_log('Quoted website inquiry', $inquiry['ref']);
            portal_flash('Quote saved on ' . $inquiry['ref'] . '.');
        } elseif ($action === 'convert') {
            $ref = erp_convert_inquiry($db, $id, $user, $_POST);
            portal_log('Converted website inquiry', $inquiry['ref'] . ' → ' . $ref);
            portal_flash('Converted to sales quotation ' . $ref . '.');
            $back = 'sales.php';
        } elseif ($action === 'close') {
            if ($inquiry['status'] === 'converted') {
                throw new RuntimeException('Converted inquiries stay in sales. Do not close them here.');
            }
            $db->prepare('UPDATE website_inquiries SET status=?, assigned_to=?, notes=?, updated_at=NOW() WHERE id=?')
                ->execute([
                    'closed',
                    $user['id'],
                    trim((string) ($_POST['notes'] ?? '')) ?: ($inquiry['notes'] ?? null),
                    $id,
                ]);
            portal_log('Closed website inquiry', $inquiry['ref']);
            portal_flash('Inquiry closed.');
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (Throwable $e) {
        portal_flash($e->getMessage(), 'bad');
    }
    header('Location: ' . $back);
    exit;
}

$filter = strtolower(trim((string) ($_GET['status'] ?? 'open')));
$id = (int) ($_GET['id'] ?? 0);
$detail = null;
if ($id) {
    $stmt = $db->prepare(
        'SELECT i.*, b.name AS branch_name, u.name AS assignee, s.ref AS sales_ref, c.name AS customer_name
         FROM website_inquiries i
         LEFT JOIN branches b ON b.id = i.branch_id
         LEFT JOIN users u ON u.id = i.assigned_to
         LEFT JOIN sales_orders s ON s.id = i.sales_order_id
         LEFT JOIN customers c ON c.id = i.customer_id
         WHERE i.id = ?'
    );
    $stmt->execute([$id]);
    $detail = $stmt->fetch();
}

$where = '';
$params = [];
if ($filter === 'open') {
    $where = "WHERE i.status IN ('new','assigned','quoted')";
} elseif (in_array($filter, $statuses, true)) {
    $where = 'WHERE i.status = ?';
    $params[] = $filter;
}

$listStmt = $db->prepare(
    "SELECT i.*, b.name AS branch_name
     FROM website_inquiries i
     LEFT JOIN branches b ON b.id = i.branch_id
     $where
     ORDER BY FIELD(i.status,'new','assigned','quoted','converted','closed'), i.id DESC"
);
$listStmt->execute($params);
$rows = $listStmt->fetchAll();

$counts = [
    'new' => (int) $db->query("SELECT COUNT(*) FROM website_inquiries WHERE status='new'")->fetchColumn(),
    'open' => (int) $db->query("SELECT COUNT(*) FROM website_inquiries WHERE status IN ('new','assigned','quoted')")->fetchColumn(),
    'converted' => (int) $db->query("SELECT COUNT(*) FROM website_inquiries WHERE status='converted'")->fetchColumn(),
    'all' => (int) $db->query('SELECT COUNT(*) FROM website_inquiries')->fetchColumn(),
];
$branches = $db->query('SELECT id, name, city FROM branches ORDER BY id')->fetchAll();
$projects = $db->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
portal_header('Website Leads', $user);
?>
<div class="page-head">
  <div>
    <p>Contact-form inquiries land here. Assign a branch, save a quote, then convert to a sales order.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="sales.php">Sales</a>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>New</span><b><?= $counts['new'] ?></b></article>
  <article class="metric"><span>Open pipeline</span><b><?= $counts['open'] ?></b></article>
  <article class="metric"><span>Converted</span><b><?= $counts['converted'] ?></b></article>
  <article class="metric"><span>All leads</span><b><?= $counts['all'] ?></b></article>
</div>

<?php if ($detail): ?>
  <p style="margin:1rem 0 0.6rem"><a class="link" href="leads.php?status=<?= h($filter) ?>">← All leads</a></p>
  <div class="two-col" style="margin-top:0.4rem">
    <section class="panel">
      <div class="panel-head">
        <h3><?= h($detail['ref']) ?></h3>
        <span class="badge <?= status_class($detail['status']) ?>"><?= h($detail['status']) ?></span>
      </div>
      <div class="lead-detail">
        <dl class="lead-meta">
          <div><dt>Name</dt><dd><?= h($detail['name']) ?></dd></div>
          <div><dt>Company</dt><dd><?= h($detail['company'] ?: '—') ?></dd></div>
          <div><dt>Email</dt><dd><a class="link" href="mailto:<?= h($detail['email']) ?>"><?= h($detail['email']) ?></a></dd></div>
          <div><dt>Phone</dt><dd><?= h($detail['phone'] ?: '—') ?></dd></div>
          <div><dt>Service</dt><dd><?= h($detail['service'] ?: '—') ?></dd></div>
          <div><dt>Branch</dt><dd><?= h($detail['branch_name'] ?: 'Unassigned') ?></dd></div>
          <div><dt>Owner</dt><dd><?= h($detail['assignee'] ?: '—') ?></dd></div>
          <div><dt>Quote</dt><dd><?= $detail['quote_amount'] !== null && $detail['quote_amount'] !== '' ? peso($detail['quote_amount']) : '—' ?></dd></div>
          <div><dt>Received</dt><dd><?= h(portal_when($detail['created_at'])) ?></dd></div>
          <?php if ($detail['sales_ref']): ?>
            <div><dt>Sales order</dt><dd><a class="link" href="sales.php"><?= h($detail['sales_ref']) ?></a><?= $detail['customer_name'] ? ' · ' . h($detail['customer_name']) : '' ?></dd></div>
          <?php endif; ?>
        </dl>
        <div class="lead-body"><?= nl2br(h($detail['message'])) ?></div>
        <?php if (!empty($detail['notes'])): ?>
          <p class="muted" style="margin-top:0.85rem"><strong>Internal notes:</strong> <?= h($detail['notes']) ?></p>
        <?php endif; ?>
      </div>
    </section>

    <div class="stack">
      <?php if ($detail['status'] !== 'converted' && $detail['status'] !== 'closed'): ?>
        <details class="sheet" <?= empty($detail['branch_id']) ? 'open' : '' ?>>
          <summary>Assign branch</summary>
          <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="action" value="assign">
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
            <label>Office
              <select name="branch_id" required>
                <option value="">—</option>
                <?php foreach ($branches as $branch): ?>
                  <option value="<?= (int) $branch['id'] ?>" <?= (int) $detail['branch_id'] === (int) $branch['id'] ? 'selected' : '' ?>>
                    <?= h($branch['name']) ?> · <?= h($branch['city']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Notes <textarea name="notes" rows="2" placeholder="Who should follow up"><?= h((string) $detail['notes']) ?></textarea></label>
            <button class="btn" type="submit">Save assignment</button>
          </form>
        </details>

        <details class="sheet" <?= $detail['status'] === 'assigned' ? 'open' : '' ?>>
          <summary>Save quote</summary>
          <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="action" value="quote">
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
            <label>Amount
              <input name="amount" type="number" step="0.01" min="0" required value="<?= h((string) ($detail['quote_amount'] ?? '')) ?>">
            </label>
            <label>Notes <textarea name="notes" rows="2"><?= h((string) $detail['notes']) ?></textarea></label>
            <button class="btn" type="submit">Save quote</button>
          </form>
        </details>

        <details class="sheet" <?= $detail['status'] === 'quoted' ? 'open' : '' ?>>
          <summary>Convert to sales order</summary>
          <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
            <input type="hidden" name="action" value="convert">
            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
            <label>Title <input name="title" required value="<?= h($detail['service'] ?: 'Website inquiry') ?>"></label>
            <label>Amount
              <input name="amount" type="number" step="0.01" min="0" required value="<?= h((string) ($detail['quote_amount'] ?? '')) ?>">
            </label>
            <label>Project
              <select name="project_id">
                <option value="">— none yet —</option>
                <?php foreach ($projects as $project): ?>
                  <option value="<?= (int) $project['id'] ?>"><?= h($project['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Notes <textarea name="notes" rows="2"><?= h((string) $detail['notes']) ?></textarea></label>
            <button class="btn" type="submit">Create quotation</button>
          </form>
        </details>

        <form method="post">
          <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
          <input type="hidden" name="action" value="close">
          <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
          <button class="btn ghost" type="submit">Close without converting</button>
        </form>
      <?php elseif ($detail['status'] === 'converted'): ?>
        <section class="panel">
          <div class="panel-head"><h3>In sales</h3></div>
          <p style="padding:1rem 1.15rem">This lead is quotation <?= h($detail['sales_ref'] ?: '') ?>. Continue in <a class="link" href="sales.php">Sales</a>.</p>
        </section>
      <?php else: ?>
        <section class="panel">
          <div class="panel-head"><h3>Closed</h3></div>
          <p style="padding:1rem 1.15rem">No further sales action on this inquiry.</p>
        </section>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="seg" style="margin:1rem 0">
    <?php foreach (['open' => 'Open', 'new' => 'New', 'assigned' => 'Assigned', 'quoted' => 'Quoted', 'converted' => 'Converted', 'closed' => 'Closed', 'all' => 'All'] as $key => $label): ?>
      <a class="<?= $filter === $key ? 'is-on' : '' ?>" href="leads.php?status=<?= h($key) ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
  </div>
  <section class="panel">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ref</th><th>From</th><th>Service</th><th>Branch</th><th>Received</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="empty">No website inquiries yet. New contact-form messages will show up here.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td class="ref"><a class="link" href="leads.php?id=<?= (int) $row['id'] ?>&status=<?= h($filter) ?>"><?= h($row['ref']) ?></a></td>
            <td>
              <strong><?= h($row['name']) ?></strong>
              <div class="muted"><?= h($row['company'] ?: $row['email']) ?></div>
            </td>
            <td><?= h($row['service'] ?: '—') ?></td>
            <td><?= h($row['branch_name'] ?: '—') ?></td>
            <td><?= h(portal_when($row['created_at'])) ?></td>
            <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>
<?php portal_footer(); ?>
