<?php
$categories = [
  ['id' => 'aircon', 'num' => '01', 'title' => 'Air Conditioning', 'desc' => 'We supply, install, repair, and maintain all types of airconditioning systems for commercial and industrial use.', 'products' => ['Window Type', 'Ceiling Mounted', 'Wall Mounted', 'Floor Mounted', 'VRF System', 'Chiller Air Conditioning'], 'image' => 'site/images/product-hvac.jpg'],
  ['id' => 'fabrication', 'num' => '02', 'title' => 'Stainless Fabrication', 'desc' => 'Custom stainless steel fabrication for food service, healthcare, and commercial kitchens.', 'products' => ['Preparation Table', 'Working Table', 'Stainless Cabinet', 'Exhaust Hood', 'Food Trolley'], 'image' => 'site/images/product-hood.jpg'],
  ['id' => 'fire', 'num' => '03', 'title' => 'Fire Protection', 'desc' => 'Complete fire safety solutions including sprinkler systems, cabinets, and pumps for all building types.', 'products' => ['Fire Sprinkler System', 'Fire Hose Cabinet', 'Jockey Pump', 'Sprinkler Head'], 'image' => 'site/images/product-fire.jpg'],
  ['id' => 'ventilation', 'num' => '04', 'title' => 'Ventilation', 'desc' => 'Kitchen exhaust, fresh air systems, and full building ventilation design and installation.', 'products' => ['Aircon Duct', 'Kitchen Exhaust Duct', 'Kitchen Fresh Air Duct', 'Building Ventilation'], 'image' => 'site/images/product-duct.jpg'],
  ['id' => 'kitchen', 'num' => '05', 'title' => 'Kitchen Equipment', 'desc' => 'Commercial kitchen equipment supply for restaurants, hotels, and food service businesses.', 'products' => ['Ovens', 'Griddles', 'Toasters', 'Mixers', 'Slicers', 'Steamers'], 'image' => 'site/images/product-oven.jpg'],
  ['id' => 'refrigeration', 'num' => '06', 'title' => 'Refrigeration', 'desc' => 'Display chillers, freezers, and food warmers for retail and food service establishments.', 'products' => ['Display Chillers (1–4 Door)', 'Food Warmers', 'Glass Door Merchandiser', 'Counter Top Ref', 'Showcase Freezer'], 'image' => 'site/images/product-fridge.jpg'],
];
$offices = [
  ['city' => 'Bacolod', 'address' => 'Warlen Building, Greenplains Alijis National Road, Bacolod City 6100, Negros Occidental', 'phone' => '0919-991-0946'],
  ['city' => 'Iloilo', 'address' => 'Corner El 98 St. & Aquino Drive, Taft North Mandurriao, Iloilo City', 'phone' => '0998-553-2788'],
  ['city' => 'Palawan', 'address' => 'Door A, Plaza Feliz, National Highway, San Pedro, Puerto Princessa, Palawan', 'phone' => '0920-739-2275'],
  ['city' => 'Makati', 'address' => 'Warlen Building, Greenplains Alijis National Road, Bacolod City 6100', 'phone' => '0917-3100-745'],
];
$pinIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>';
$phoneIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"></path></svg>';

$landingPage = 'products';
$pageTitle = 'Products & Services | Warlen Industrial Sales Corporation';
$pageDescription = 'Air conditioning, stainless fabrication, fire protection, ventilation, kitchen equipment, and refrigeration — supplied and installed by Warlen Industrial Sales Corporation (Deka Sales) across the Philippines.';
require __DIR__ . '/site/includes/landing-header.php';
?>

  <main id="main">
    <section class="hero page-hero">
      <div class="hero-media">
        <img src="site/images/mayamot-wilcon.jpg" alt="Wilcon Depot Mayamot interior with installed lighting and air-conditioning">
      </div>
      <div class="hero-overlay"></div>
      <div class="hero-grid" aria-hidden="true"></div>
      <div class="hero-scan" aria-hidden="true"></div>
      <div class="hero-frame" aria-hidden="true">
        <span></span><span></span><span></span><span></span>
      </div>
      <div class="container hero-content">
        <p class="eyebrow hero-fade">What we offer</p>
        <h1 data-split>Products &amp; Services</h1>
        <p class="lede hero-fade" style="--d: 0.5s">We do Mechanical, Electrical, Plumbing, and Civil Works — supplying and installing industry-grade products across the Philippines.</p>
        <div class="hero-actions hero-fade" style="--d: 0.7s">
          <a class="btn btn-primary" href="index.php#contact">Request a quote</a>
          <a class="btn btn-ghost" href="#offices">Find an office</a>
        </div>
      </div>
    </section>

    <nav class="category-strip" aria-label="Product categories">
      <div class="container category-links" data-stagger>
        <?php foreach ($categories as $cat): ?>
          <a href="#<?= htmlspecialchars($cat['id']) ?>"><span><?= $cat['num'] ?></span><?= htmlspecialchars($cat['title']) ?></a>
        <?php endforeach; ?>
      </div>
    </nav>

    <?php foreach ($categories as $i => $cat): ?>
      <section class="product-block" id="<?= htmlspecialchars($cat['id']) ?>">
        <div class="container product-layout<?= $i % 2 ? ' alt' : '' ?>">
          <div class="product-copy" data-reveal>
            <p class="eyebrow"><?= $cat['num'] ?> · Category</p>
            <h2><?= htmlspecialchars($cat['title']) ?></h2>
            <p><?= htmlspecialchars($cat['desc']) ?></p>
            <ul class="product-list" data-stagger>
              <?php foreach ($cat['products'] as $item): ?>
                <li><?= htmlspecialchars($item) ?></li>
              <?php endforeach; ?>
            </ul>
            <a class="btn btn-outline" href="index.php#contact">Ask about <?= htmlspecialchars($cat['title']) ?></a>
          </div>
          <div class="product-media" data-reveal style="--d: 0.12s">
            <div class="photo-frame">
              <img src="<?= htmlspecialchars($cat['image']) ?>" alt="<?= htmlspecialchars($cat['title']) ?>" width="1200" height="900"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> decoding="async">
            </div>
            <span class="product-num" aria-hidden="true"><?= $cat['num'] ?></span>
          </div>
        </div>
      </section>
    <?php endforeach; ?>

    <section class="section offices" id="offices">
      <div class="container">
        <div class="section-head" data-reveal>
          <p class="eyebrow">Find us</p>
          <h2>Our offices</h2>
          <p>Call the branch nearest your site for supply, installation, and after-sales service.</p>
        </div>
        <div class="office-grid" data-stagger>
          <?php foreach ($offices as $office): ?>
            <article class="office-card">
              <span class="office-icon"><?= $pinIcon ?></span>
              <h3><?= htmlspecialchars($office['city']) ?></h3>
              <p><?= htmlspecialchars($office['address']) ?></p>
              <a class="office-phone" href="tel:<?= preg_replace('/\D+/', '', $office['phone']) ?>"><?= $phoneIcon ?> <?= htmlspecialchars($office['phone']) ?></a>
            </article>
          <?php endforeach; ?>
        </div>
        <div class="office-links" data-reveal>
          <a href="mailto:deka_bcd.sservice@yahoo.com">deka_bcd.sservice@yahoo.com</a>
          <a href="https://facebook.com/dekasalesofficialpage" target="_blank" rel="noreferrer">facebook.com/dekasalesofficialpage</a>
        </div>
      </div>
    </section>

    <section class="cta-band">
      <div class="hero-grid" aria-hidden="true"></div>
      <div class="container cta-inner" data-reveal>
        <div>
          <p class="eyebrow">Start a project</p>
          <h2>Need equipment supplied and installed?</h2>
          <p>Tell us the site and the system. The nearest branch will send a quote.</p>
        </div>
        <div class="hero-actions">
          <a class="btn btn-primary" href="index.php#contact">Request a project quote</a>
          <a class="btn btn-ghost" href="projects.php">See our projects</a>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/site/includes/landing-footer.php'; ?>
