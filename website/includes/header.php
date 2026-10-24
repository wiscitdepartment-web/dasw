<?php
$page = $page ?? 'home';
$titles = [
  'home' => 'Deka Sales | Repair & Contracting Services',
  'products' => 'Products & Services | Deka Sales',
  'projects' => 'Past Projects | Deka Sales',
  'about' => 'About Us | Deka Sales',
  'careers' => 'Careers | Deka Sales',
  'contact' => 'Contact | Deka Sales',
];
$descriptions = [
  'home' => 'Deka Sales Repair & Contracting Services - Warlen Industrial Sales Corporation. Mechanical, Electrical, Plumbing, Fire Protection, and Civil Works across the Philippines.',
  'products' => 'Air conditioning, fire protection, ventilation, stainless fabrication, kitchen equipment, and refrigeration from Deka Sales.',
  'projects' => 'Completed Deka Sales projects across hospitals, malls, commercial buildings, and food service sites in the Philippines.',
  'about' => 'Warlen Industrial Sales Corporation — a trusted Filipino company delivering MEP and civil works since the 1990s.',
  'careers' => 'Join Deka Sales. Open roles in HVAC, fire protection, fabrication, electrical, project management, and sales.',
  'contact' => 'Request a quote or reach a Deka Sales office in Bacolod, Iloilo, Palawan, or Makati.',
];
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$portalLoggedIn = !empty($_SESSION['portal_user']);
$portalHome = 'portal/erp.php';

function nav_class($page, $id) {
  return $page === $id ? 'is-active' : '';
}
function icon($name) {
  $icons = [
    'arrow' => '<polyline points="9 18 15 12 9 6"></polyline>',
    'menu' => '<line x1="4" x2="20" y1="6" y2="6"></line><line x1="4" x2="20" y1="12" y2="12"></line><line x1="4" x2="20" y1="18" y2="18"></line>',
    'close' => '<line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>',
    'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line>',
    'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>',
    'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>',
    'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>',
    'map' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle>',
    'check' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>',
    'wind' => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"></path><path d="M9.6 4.6A2 2 0 1 1 11 8H2"></path><path d="M12.6 19.4A2 2 0 1 0 14 16H2"></path>',
    'flame' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path>',
    'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"></path>',
    'building' => '<rect x="4" y="2" width="16" height="20" rx="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path>',
    'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>',
    'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>',
    'send' => '<path d="m22 2-7 20-4-9-9-4Z"></path><path d="M22 2 11 13"></path>',
    'plus' => '<polyline points="20 6 9 17 4 12"></polyline>',
    'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle>',
    'eyeoff' => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path><path d="M6.61 6.61 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path><line x1="2" x2="22" y1="2" y2="22"></line>',
  ];
  $path = $icons[$name] ?? '';
  return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $path . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0a1f44">
  <title><?= htmlspecialchars($titles[$page]) ?></title>
  <meta name="description" content="<?= htmlspecialchars($descriptions[$page]) ?>">
  <link rel="icon" type="image/png" href="images/wisc-mark.png?v=4">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700;900&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=11">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header">
    <div class="header-accent"></div>
    <div class="container header-inner">
      <a class="brand" href="index.php" aria-label="Deka Sales home">
        <img src="images/wisc-mark.png?v=4" alt="" width="52" height="52">
        <span class="brand-text">
          <strong>Deka Sales</strong>
          <small>Warlen Industrial Sales</small>
        </span>
      </a>
      <nav class="site-nav" aria-label="Primary">
        <a href="products.php" class="<?= nav_class($page, 'products') ?>">Products &amp; Services</a>
        <a href="projects.php" class="<?= nav_class($page, 'projects') ?>">Projects</a>
        <a href="about.php" class="<?= nav_class($page, 'about') ?>">About Us</a>
        <a href="careers.php" class="<?= nav_class($page, 'careers') ?>">Careers</a>
        <a href="contact.php" class="<?= nav_class($page, 'contact') ?>">Contact</a>
      </nav>
      <div class="header-actions">
        <?php if ($portalLoggedIn): ?>
          <a class="btn-login" href="<?= htmlspecialchars($portalHome) ?>"><?= icon('login') ?> Open Portal</a>
        <?php else: ?>
          <button class="btn-login" type="button" data-open-login><?= icon('login') ?> Employee Login</button>
        <?php endif; ?>
      </div>
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav" aria-label="Open menu">
        <?= icon('menu') ?>
      </button>
    </div>
    <div class="mobile-nav" id="mobile-nav">
      <a href="products.php" class="<?= nav_class($page, 'products') ?>">Products &amp; Services</a>
      <a href="projects.php" class="<?= nav_class($page, 'projects') ?>">Projects</a>
      <a href="about.php" class="<?= nav_class($page, 'about') ?>">About Us</a>
      <a href="careers.php" class="<?= nav_class($page, 'careers') ?>">Careers</a>
      <a href="contact.php" class="<?= nav_class($page, 'contact') ?>">Contact</a>
      <?php if ($portalLoggedIn): ?>
        <a class="btn-login" href="<?= htmlspecialchars($portalHome) ?>"><?= icon('login') ?> Open Portal</a>
      <?php else: ?>
        <button class="btn-login" type="button" data-open-login><?= icon('login') ?> Employee Login</button>
      <?php endif; ?>
    </div>
  </header>
