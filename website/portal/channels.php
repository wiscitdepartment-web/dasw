<?php
require __DIR__ . '/bootstrap.php';
$user = current_user_row();
$db = portal_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $body = trim($_POST['body'] ?? '');
    if ($body !== '') {
        $db->prepare('INSERT INTO messages (user_id, body) VALUES (?,?)')->execute([$user['id'], $body]);
        portal_log('Posted in channels', substr($body, 0, 80));
        portal_flash('Message posted.');
    }
    header('Location: channels.php');
    exit;
}

$rows = $db->query('SELECT m.*, u.name, u.role FROM messages m JOIN users u ON u.id = m.user_id ORDER BY m.id DESC LIMIT 50')->fetchAll();
portal_header('Channels', $user);
?>
<div class="page-head">
  <div>
    <p>Company-wide updates between operations, accounting, and admin.</p>
  </div>
</div>
<section class="card" style="margin-bottom:1rem">
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
    <label>New message
      <textarea name="body" rows="3" required placeholder="Share an update with the team"></textarea>
    </label>
    <button class="btn" type="submit" style="margin-top:0.75rem">Post</button>
  </form>
</section>
<div class="thread">
  <?php if (!$rows): ?>
    <p class="empty">No messages yet.</p>
  <?php endif; ?>
  <?php foreach ($rows as $row): ?>
    <article class="post">
      <div class="post-head">
        <span class="avatar"><?= h(strtoupper(substr($row['name'], 0, 2))) ?></span>
        <b><?= h($row['name']) ?></b>
        <span class="badge muted"><?= h($row['role']) ?></span>
      </div>
      <p><?= nl2br(h($row['body'])) ?></p>
      <time><?= h(portal_when($row['created_at'])) ?></time>
    </article>
  <?php endforeach; ?>
</div>
<?php portal_footer(); ?>
