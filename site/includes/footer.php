  <footer class="site-footer">
    <div class="header-accent"></div>
    <div class="container footer-grid">
      <div>
        <a class="footer-brand" href="index.php">
          <img src="<?= htmlspecialchars($siteBase) ?>/images/wisc-mark.png?v=4" alt="" width="48" height="48">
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
        <?php if ($daswLoggedIn): ?>
          <a href="dashboard.php">Employee Portal</a>
        <?php else: ?>
          <a class="footer-login" href="login.php">Employee Portal</a>
        <?php endif; ?>
      </div>
    </div>
  </footer>

  <link rel="stylesheet" href="assets/css/brand.css?v=<?= (int) @filemtime(__DIR__ . '/../../assets/css/brand.css') ?>">
  <?php
  require_once __DIR__ . '/../../includes/helpers.php';
  require_once __DIR__ . '/../../includes/chatbot.php';
  render_chat_widget([
    'api_url' => base_url('chat_api.php'),
    'csrf' => csrf_token(),
  ]);
  ?>
  <script src="<?= htmlspecialchars($siteBase) ?>/assets/js/main.js?v=5"></script>
  <script src="assets/js/dasw-chat.js?v=<?= (int) @filemtime(__DIR__ . '/../../assets/js/dasw-chat.js') ?>"></script>
</body>
</html>
