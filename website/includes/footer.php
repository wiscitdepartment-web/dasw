  <footer class="site-footer">
    <div class="header-accent"></div>
    <div class="container footer-grid">
      <div>
        <a class="footer-brand" href="index.php">
          <img src="images/wisc-mark.png?v=4" alt="" width="48" height="48">
          <span>
            <strong>Deka Sales</strong>
            <small>Warlen Industrial Sales</small>
          </span>
        </a>
        <p>Warlen Industrial Sales Corporation — trusted partner for MEP and civil works across the Philippines.</p>
        <div class="socials">
          <a href="https://facebook.com/dekasalesofficialpage" target="_blank" rel="noreferrer" aria-label="Facebook"><?= icon('facebook') ?></a>
          <a href="contact.php" aria-label="Email us"><?= icon('mail') ?></a>
        </div>
      </div>
      <div>
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="index.php"><?= icon('arrow') ?> Home</a></li>
          <li><a href="products.php"><?= icon('arrow') ?> Products &amp; Services</a></li>
          <li><a href="projects.php"><?= icon('arrow') ?> Projects</a></li>
          <li><a href="about.php"><?= icon('arrow') ?> About Us</a></li>
          <li><a href="careers.php"><?= icon('arrow') ?> Careers</a></li>
          <li><a href="contact.php"><?= icon('arrow') ?> Contact</a></li>
        </ul>
      </div>
      <div>
        <h4>Our Services</h4>
        <ul class="footer-services">
          <li>Air Conditioning</li>
          <li>Fire Protection</li>
          <li>Ventilation</li>
          <li>Electrical Works</li>
          <li>Civil Works</li>
          <li>Stainless Fabrication</li>
          <li>Kitchen Equipment</li>
          <li>Refrigeration</li>
        </ul>
      </div>
      <div>
        <h4>Contact Us</h4>
        <div class="footer-contact">
          <a href="mailto:deka_bcd.sservice@yahoo.com"><?= icon('mail') ?> deka_bcd.sservice@yahoo.com</a>
          <a href="https://facebook.com/dekasalesofficialpage" target="_blank" rel="noreferrer"><?= icon('facebook') ?> @dekasalesofficialpage</a>
          <div><?= icon('phone') ?> <strong>Bacolod:</strong>&nbsp;<span>0919-991-0946</span></div>
          <div><?= icon('phone') ?> <strong>Iloilo:</strong>&nbsp;<span>0998-553-2788</span></div>
          <div><?= icon('phone') ?> <strong>Palawan:</strong>&nbsp;<span>0920-739-2275</span></div>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <div class="container band-inner">
        <p>© <span id="year"></span> Warlen Industrial Sales Co. All Rights Reserved.</p>
        <?php if (!empty($portalLoggedIn)): ?>
          <a href="<?= htmlspecialchars($portalHome) ?>">Employee Portal</a>
        <?php else: ?>
          <button class="footer-login" type="button" data-open-login>Employee Portal</button>
        <?php endif; ?>
      </div>
    </div>
  </footer>

  <div class="login-modal" id="login-modal" hidden>
    <div class="login-modal-backdrop" data-close-login></div>
    <div class="login-modal-card" role="dialog" aria-modal="true" aria-labelledby="login-modal-title">
      <button class="login-modal-close" type="button" data-close-login aria-label="Close login"><?= icon('close') ?></button>
      <div class="login-modal-brand">
        <img src="images/wisc-mark.png?v=6" alt="Deka Sales" width="52" height="52">
        <div>
          <strong>DekaConnect</strong>
          <span>Warlen Industrial Sales</span>
        </div>
      </div>
      <h2 id="login-modal-title">Welcome back</h2>
      <p>Sign in with your work email to continue.</p>
      <div class="login-modal-error" id="login-modal-error" hidden></div>
      <form id="login-modal-form" action="login.php" method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <input type="hidden" name="modal" value="1">
        <label>
          Email
          <input type="email" name="email" autocomplete="username" placeholder="you@dekasales.com" required>
        </label>
        <label>
          Password
          <span class="pw-wrap">
            <input id="login-modal-password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
            <button type="button" class="pw-toggle" data-toggle-password="login-modal-password" aria-label="Show password">
              <span class="pw-eye"><?= icon('eye') ?></span>
              <span class="pw-eyeoff" hidden><?= icon('eyeoff') ?></span>
            </button>
          </span>
        </label>
        <button class="btn-primary" type="submit">Sign in</button>
      </form>
      <p class="login-modal-hint">Employee accounts are managed by your administrator.</p>
    </div>
  </div>
  <?php
  $daswHelpers = dirname(__DIR__, 2) . '/includes/helpers.php';
  $daswChatbot = dirname(__DIR__, 2) . '/includes/chatbot.php';
  if (is_file($daswHelpers) && is_file($daswChatbot)) {
      require_once $daswHelpers;
      require_once $daswChatbot;
      echo '<link rel="stylesheet" href="../assets/css/brand.css?v=' . (int) @filemtime(dirname(__DIR__, 2) . '/assets/css/brand.css') . '">';
      render_chat_widget([
          'api_url' => '../chat_api.php',
          'csrf' => function_exists('csrf_token') ? csrf_token() : '',
      ]);
      echo '<script src="../assets/js/dasw-chat.js?v=' . (int) @filemtime(dirname(__DIR__, 2) . '/assets/js/dasw-chat.js') . '"></script>';
  }
  ?>
  <script src="assets/js/main.js?v=4"></script>
</body>
</html>
