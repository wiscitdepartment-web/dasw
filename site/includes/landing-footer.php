  <footer class="site-footer">
    <div class="container footer-inner">
      <a class="brand" href="<?= $isHome ? '#top' : 'index.php' ?>">
        <img class="brand-lockup" src="site/images/wisc-logo.png" alt="Warlen Industrial Sales Corporation" width="220" height="220" loading="lazy">
      </a>
      <nav class="footer-links" aria-label="Site pages">
        <a href="products.php">Products &amp; Services</a>
        <a href="projects.php">Projects</a>
        <a href="about.php">About Us</a>
        <a href="careers.php">Careers</a>
        <a href="contact.php">Contact</a>
        <a href="login.php">Employee Portal</a>
      </nav>
      <p>© <?= date('Y') ?> Warlen Industrial Sales Corporation. All rights reserved.</p>
    </div>
  </footer>

  <link rel="stylesheet" href="<?= landing_asset('assets/css/brand.css') ?>">
  <?php
  require_once __DIR__ . '/../../includes/helpers.php';
  require_once __DIR__ . '/../../includes/chatbot.php';
  render_chat_widget([
    'api_url' => (function_exists('base_url') ? base_url('chat_api.php') : 'chat_api.php'),
    'csrf' => function_exists('csrf_token') ? csrf_token() : '',
  ]);
  ?>
  <script src="<?= landing_asset('site/assets/js/landing.js') ?>"></script>
  <script src="<?= landing_asset('assets/js/theme.js') ?>"></script>
  <script src="<?= landing_asset('assets/js/dasw-chat.js') ?>"></script>
</body>
</html>
