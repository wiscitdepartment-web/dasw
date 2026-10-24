<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_login();
$user = current_user_row();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    if (($_POST['action'] ?? '') === 'read_all') {
        portal_mark_all_read((int) $user['id']);
        portal_flash('All notifications marked read.');
    }
    $back = trim((string) ($_POST['back'] ?? 'notifications.php'));
    header('Location: ' . portal_notice_href($back));
    exit;
}

$open = (int) ($_GET['open'] ?? 0);
if ($open) {
    $row = portal_mark_read((int) $user['id'], $open);
    header('Location: ' . portal_notice_href((string) ($row['href'] ?? 'erp.php')));
    exit;
}

$notices = portal_notifications((int) $user['id'], 50);
$unread = portal_unread_count((int) $user['id']);
portal_header('Notifications', $user);
?>
<div class="page-head">
  <div>
    <p>Approvals and status changes on requests, leave, disbursements, and purchase orders.</p>
  </div>
  <?php if ($unread): ?>
  <div class="page-actions">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
      <input type="hidden" name="action" value="read_all">
      <button class="btn ghost" type="submit">Mark all read</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<section class="panel">
  <div class="panel-head">
    <h3>Inbox</h3>
    <?php if ($unread): ?><span class="badge warn"><?= $unread ?> unread</span><?php endif; ?>
  </div>
  <?php if (!$notices): ?>
    <p class="empty">No notifications yet. Approve a request or file leave and the other person will see it here.</p>
  <?php else: ?>
    <div class="notice-list">
      <?php foreach ($notices as $notice): ?>
        <a class="notice-row<?= empty($notice['is_read']) ? ' is-unread' : '' ?>" href="notifications.php?open=<?= (int) $notice['id'] ?>">
          <span>
            <b><?= h($notice['title']) ?></b>
            <?= h($notice['body'] ?: '') ?>
          </span>
          <time><?= h(portal_when($notice['created_at'])) ?></time>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php portal_footer(); ?>
