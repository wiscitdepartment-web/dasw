<?php
require __DIR__ . '/portal/bootstrap.php';

if (portal_user()) {
    $target = 'portal/erp.php';
    header('Location: ' . $target);
    exit;
}

$error = '';
$email = '';

function portal_wants_json(): bool {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return ($_POST['modal'] ?? '') === '1' || str_contains($accept, 'application/json');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = portal_db()->prepare('SELECT u.*, b.name AS branch_name FROM users u LEFT JOIN branches b ON b.id = u.branch_id WHERE u.email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !$user['is_active'] || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid email or password.';
        if (portal_wants_json()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => $error]);
            exit;
        }
    } else {
        $_SESSION['portal_user'] = [
            'id' => (int) $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'role' => $user['role'],
            'branch_id' => $user['branch_id'],
            'branch_name' => $user['branch_name'],
        ];
        portal_log('Signed in', $user['email']);
        $redirect = 'portal/erp.php';
        if (portal_wants_json()) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'redirect' => $redirect]);
            exit;
        }
        header('Location: ' . $redirect);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in | DekaConnect</title>
  <link rel="icon" type="image/png" href="images/wisc-mark.png?v=4">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/portal.css?v=6">
</head>
<body class="login-page">
  <section class="login-hero">
    <div class="brand">
      <img src="images/wisc-logo.png?v=4" alt="Deka Sales">
    </div>
    <div>
      <h1>Operations, logistics, and finance — in one place.</h1>
      <p>Track material requests, deliveries, billing, and disbursements across every Deka branch.</p>
      <div class="pills">
        <span>Requests</span><span>Logistics</span><span>Accounting</span>
        <span>Billing</span><span>Warehouse</span>
      </div>
    </div>
    <p class="login-copy">© <?= date('Y') ?> Deka Sales. All rights reserved.</p>
  </section>
  <section class="login-panel">
    <div class="login-card">
      <div class="brand">
        <img src="images/wisc-mark.png?v=4" alt="Deka Sales">
        <div>
          <b>DekaConnect</b>
          <small>Employee sign in</small>
        </div>
      </div>
      <h2>Welcome back</h2>
      <p class="sub">Use your work email to continue.</p>
      <?php if ($error): ?>
        <div class="error"><?= portal_icon('alert') ?> <?= h($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" autocomplete="email" autofocus placeholder="you@dekasales.com" value="<?= h($email) ?>" required>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
            <button type="button" id="toggle-password" class="pw-toggle" data-toggle-password="password" tabindex="-1" aria-label="Show password">
              <span class="pw-eye"><?= portal_icon('eye') ?></span>
              <span class="pw-eyeoff" hidden><?= portal_icon('eyeoff') ?></span>
            </button>
          </div>
        </div>
        <button class="btn full" type="submit">Sign in</button>
      </form>
      <p class="hint">Accounts are issued by your administrator.</p>
      <div class="demo">
        <strong>Local demo accounts</strong>
        admin@dekasales.com / dekaadmin<br>
        accounting@dekasales.com / dekaaccount<br>
        juan.delacruz@dekasales.com / deka123
      </div>
    </div>
  </section>
  <script src="assets/js/portal.js"></script>
</body>
</html>
