<?php
$page = 'products';
require __DIR__ . '/site/includes/header.php';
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
?>
<main id="main">
  <section class="page-hero">
    <div class="container">
      <p class="section-label">What We Offer</p>
      <h1>Products &amp; Services</h1>
      <p>We do Mechanical, Electrical, Plumbing, and Civil Works — supplying and installing industry-grade products across the Philippines.</p>
    </div>
  </section>
  <div class="hero-stripe"></div>

  <section class="section" style="padding:0">
    <?php foreach ($categories as $i => $cat): ?>
      <article class="product-block reveal">
        <div class="container product-layout <?= $i % 2 ? 'alt' : '' ?>">
          <div class="product-copy">
            <div class="product-kicker">
              <span class="num"><?= $cat['num'] ?></span>
              <span class="rule"></span>
              <p class="section-label"><?= htmlspecialchars($cat['title']) ?></p>
            </div>
            <h2 class="section-title"><?= htmlspecialchars($cat['title']) ?></h2>
            <span class="accent-bar"></span>
            <p><?= htmlspecialchars($cat['desc']) ?></p>
            <ul class="product-list">
              <?php foreach ($cat['products'] as $item): ?>
                <li><?= icon('plus') ?> <?= htmlspecialchars($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="media">
            <img src="<?= htmlspecialchars($cat['image']) ?>" alt="<?= htmlspecialchars($cat['title']) ?>" width="1200" height="900"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> decoding="async">
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <section class="section muted">
    <div class="container">
      <div class="section-head center">
        <p class="section-label">Find Us</p>
        <h2 class="section-title">Our Offices</h2>
      </div>
      <div class="office-grid">
        <?php foreach ($offices as $office): ?>
          <article class="card office-card">
            <div class="icon-box sm"><?= icon('map') ?></div>
            <h3><?= htmlspecialchars($office['city']) ?></h3>
            <p><?= htmlspecialchars($office['address']) ?></p>
            <p class="phone"><?= icon('phone') ?> <?= htmlspecialchars($office['phone']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="center-cta" style="display:flex;flex-wrap:wrap;justify-content:center;gap:1.5rem;color:#6b7280">
        <a href="mailto:deka_bcd.sservice@yahoo.com"><?= icon('mail') ?> deka_bcd.sservice@yahoo.com</a>
        <a href="https://facebook.com/dekasalesofficialpage" target="_blank" rel="noreferrer"><?= icon('facebook') ?> @dekasalesofficialpage</a>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/site/includes/footer.php'; ?>
