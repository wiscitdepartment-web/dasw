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

  <script src="<?= landing_asset('site/assets/js/landing.js') ?>"></script>
  <script src="<?= landing_asset('assets/js/theme.js') ?>"></script>
</body>
</html>
