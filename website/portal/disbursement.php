<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $ref = portal_ref('DF');
        $db->prepare('INSERT INTO disbursements (ref, payee, purpose, amount, account_name, account_number, status, requested_by, branch_id) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([
                $ref,
                trim($_POST['payee'] ?? ''),
                trim($_POST['purpose'] ?? ''),
                (float) ($_POST['amount'] ?? 0),
                trim($_POST['account_name'] ?? ''),
                trim($_POST['account_number'] ?? ''),
                'pending',
                $user['id'],
                $user['branch_id'],
            ]);
        portal_log('Created disbursement', $ref);
        portal_notify_finance(
            $ref . ' needs release',
            $user['name'] . ' requested ' . peso((float) ($_POST['amount'] ?? 0)) . '.',
            'disbursement.php',
            (int) $user['id']
        );
        portal_flash('Disbursement ' . $ref . ' submitted.');
    } elseif ($action === 'release' && portal_is_admin_finance()) {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM disbursements WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        erp_post_disbursement($db, $id, $user);
        if ($row) {
            portal_notify(
                (int) $row['requested_by'],
                $row['ref'] . ' released',
                'Funds for ' . $row['payee'] . ' were released.',
                'disbursement.php',
                (int) $user['id']
            );
        }
        portal_flash('Funds released. Operating expense and cash posted.');
    }
    header('Location: disbursement.php');
    exit;
}

$rows = $db->query('SELECT d.*, u.name AS requester FROM disbursements d JOIN users u ON u.id = d.requested_by ORDER BY d.id DESC')->fetchAll();
portal_header('Disbursement Fund', $user);
?>
<div class="page-head">
  <div>
    <p>Request and release site, vendor, and petty-cash payments.</p>
  </div>
</div>
<details class="sheet">
  <summary><?= portal_icon('plus') ?> New disbursement</summary>
  <form method="post" class="form-grid two">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <label>Payee <input name="payee" required></label>
    <label>Amount <input name="amount" type="number" step="0.01" min="0" required></label>
    <label>Account name <input name="account_name"></label>
    <label>Account number <input name="account_number"></label>
    <label style="grid-column:1/-1">Purpose <textarea name="purpose" rows="3" required></textarea></label>
    <button class="btn" type="submit">Submit</button>
  </form>
</details>
<section class="panel">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Ref</th><th>Payee</th><th>Purpose</th><th>Amount</th><th>Account</th><th>Status</th><th>Date</th><?php if (portal_is_admin_finance()): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td class="ref"><?= h($row['ref']) ?></td>
        <td><?= h($row['payee']) ?><br><span class="muted"><?= h($row['requester']) ?></span></td>
        <td><?= h($row['purpose']) ?></td>
        <td><?= peso($row['amount']) ?></td>
        <td><?= h(trim($row['account_name'] . ' ' . $row['account_number'])) ?></td>
        <td><span class="badge <?= status_class($row['status']) ?>"><?= h($row['status']) ?></span></td>
        <td><?= h($row['date_disbursed'] ?: '—') ?></td>
        <?php if (portal_is_admin_finance() && $row['status'] === 'pending'): ?>
          <td>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
              <input type="hidden" name="action" value="release">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn ok sm" type="submit">Release</button>
            </form>
          </td>
        <?php elseif (portal_is_admin_finance()): ?><td></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php portal_footer(); ?>
