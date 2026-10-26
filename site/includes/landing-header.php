<?php
// Shared head + header for the landing-style pages. Set $landingPage, $pageTitle, $pageDescription before including.
$landingPage = $landingPage ?? 'home';
$isHome = $landingPage === 'home';
$homeLink = $isHome ? '' : 'index.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$daswLoggedIn = !empty($_SESSION['user']);

if (!function_exists('landing_asset')) {
    function landing_asset(string $path): string
    {
        return $path . '?v=' . (int) @filemtime(__DIR__ . '/../../' . $path);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#05070c">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
  <link rel="icon" type="image/png" href="site/images/wisc-mark.png?v=4">
  <script>(function(){var d=document.documentElement;d.classList.add('js');try{var t=localStorage.getItem('dasw-theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}if(t==='dark'){d.classList.add('dark');}}catch(e){}})();</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Oswald:wght@500;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= landing_asset('site/assets/css/landing.css') ?>">
</head>
<body class="landing is-loading">
  <div class="scroll-progress" aria-hidden="true"></div>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header" id="top">
    <div class="container header-inner">
      <a class="brand" href="<?= $isHome ? '#top' : 'index.php' ?>" aria-label="Warlen Industrial Sales Corporation home">
        <img class="brand-mark" src="site/images/wisc-mark.png?v=4" alt="" width="56" height="56">
        <span class="brand-text">
          <strong>WARLEN</strong>
          <small>W.I.S.C. · Specialty Contractor</small>
        </span>
      </a>
      <div class="header-tools">
        <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch to dark mode">
          <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path></svg>
          <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        </button>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu">
          <span></span><span></span><span></span>
        </button>
      </div>
      <nav class="site-nav" id="site-nav" aria-label="Primary">
        <a href="<?= $homeLink ?>#about">About</a>
        <a href="<?= $isHome ? '#services' : 'products.php' ?>"<?= $landingPage === 'products' ? ' class="is-active" aria-current="page"' : '' ?>>Services</a>
        <a href="<?= $isHome ? '#projects' : 'projects.php' ?>"<?= $landingPage === 'projects' ? ' class="is-active" aria-current="page"' : '' ?>>Projects</a>
        <a href="<?= $homeLink ?>#coverage">Coverage</a>
        <?php if ($daswLoggedIn): ?>
          <a href="dashboard.php" class="nav-login">Open Dashboard</a>
        <?php else: ?>
          <a href="login.php" class="nav-login">Employee Login</a>
        <?php endif; ?>
        <a href="<?= $homeLink ?>#contact" class="nav-cta">Get a Quote</a>
      </nav>
    </div>
  </header>
