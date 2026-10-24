<?php
$page = 'projects';
require __DIR__ . '/site/includes/header.php';
$latest = [
  ['img' => 'site/images/wilcon-ilocos.jpg', 'title' => 'Wilcon Depot — Ilocos', 'services' => ['Civil Works', 'Security Setup']],
  ['img' => 'site/images/wilcon-ormoc.jpg', 'title' => 'Wilcon Depot — Ormoc', 'services' => ['MEP Works', 'Civil Works']],
  ['img' => 'site/images/mayamot-wilcon.jpg', 'title' => 'Wilcon Depot — Mayamot', 'services' => ['Air Conditioning', 'Civil Works']],
  ['img' => 'site/images/laguna.jpg', 'title' => 'Wilcon Depot — Pila, Laguna', 'services' => ['Civil Works', 'Ground Breaking']],
];
$groups = [
  'hospitals' => [
    'label' => 'Hospitals & Pharmacies',
    'clients' => [
      ['img' => 'site/images/riverside.jpg', 'name' => 'Riverside Medical Center'],
      ['img' => 'site/images/cancer-center.png', 'name' => 'Cancer Center'],
      ['img' => 'site/images/adventist.png', 'name' => 'Adventist Hospital'],
      ['img' => 'site/images/medical-ilo.png', 'name' => 'Medical Center Iloilo'],
      ['img' => 'site/images/mercury-dumaguete.JPG', 'name' => 'Mercury Drug Dumaguete'],
    ],
  ],
  'malls' => [
    'label' => 'Malls & Supermarkets',
    'clients' => [
      ['img' => 'site/images/mayamot-wilcon.jpg', 'name' => 'Wilcon Depot Mayamot'],
      ['img' => 'site/images/wilcon-ilocos.jpg', 'name' => 'Wilcon Depot Ilocos'],
      ['img' => 'site/images/wilcon-ormoc.jpg', 'name' => 'Wilcon Depot Ormoc'],
      ['img' => 'site/images/laguna.jpg', 'name' => 'Wilcon Depot Laguna'],
    ],
  ],
  'commercial' => [
    'label' => 'Commercial Buildings',
    'clients' => [
      ['img' => 'site/images/civil-works.jpg', 'name' => 'Cadiz City Public Market'],
    ],
  ],
  'food' => [
    'label' => 'Food Industry',
    'clients' => [
      ['img' => 'site/images/home.jpeg', 'name' => 'Iloilo Bread Basket'],
    ],
  ],
];
?>
<main id="main">
  <section class="page-hero">
    <div class="container">
      <p class="section-label">Our Portfolio</p>
      <h1>Past Projects</h1>
      <p>Browse our portfolio of completed projects across hospitals, malls, commercial buildings, and more throughout the Philippines.</p>
    </div>
  </section>
  <div class="hero-stripe"></div>

  <section class="section">
    <div class="container">
      <p class="section-label">Most Recent</p>
      <h2 class="section-title" style="font-size:clamp(2rem,4vw,3rem);margin:0.75rem 0 3rem">Latest Projects</h2>
      <div class="project-grid latest reveal">
        <?php foreach ($latest as $project): ?>
          <article class="card project-card">
            <div class="thumb"><img src="<?= htmlspecialchars($project['img']) ?>" alt="<?= htmlspecialchars($project['title']) ?>"></div>
            <div class="body">
              <h3><?= htmlspecialchars($project['title']) ?></h3>
              <div class="chips">
                <?php foreach ($project['services'] as $service): ?>
                  <span class="chip"><?= htmlspecialchars($service) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section muted">
    <div class="container">
      <div class="section-head center">
        <p class="section-label">Who We've Worked With</p>
        <h2 class="section-title">Previous Clients</h2>
        <span class="accent-bar center"></span>
      </div>
      <div class="filter-row reveal" data-filter-group>
        <?php $first = true; foreach ($groups as $id => $group): ?>
          <button class="filter-btn <?= $first ? 'is-active' : '' ?>" type="button" data-filter="<?= htmlspecialchars($id) ?>"><?= htmlspecialchars($group['label']) ?></button>
        <?php $first = false; endforeach; ?>
      </div>
      <div class="client-grid reveal">
        <?php foreach ($groups as $id => $group): foreach ($group['clients'] as $client): ?>
          <figure class="card client-card" data-category="<?= htmlspecialchars($id) ?>" <?= $id === 'hospitals' ? '' : 'hidden' ?>>
            <img src="<?= htmlspecialchars($client['img']) ?>" alt="<?= htmlspecialchars($client['name']) ?>">
            <span><?= htmlspecialchars($client['name']) ?></span>
          </figure>
        <?php endforeach; endforeach; ?>
      </div>
    </div>
  </section>

  <section class="band">
    <div class="container band-inner">
      <div>
        <h2>Want to work with us?</h2>
        <p>Let's discuss your next project.</p>
      </div>
      <a class="btn-primary" href="contact.php">Contact Us <?= icon('arrow') ?></a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/site/includes/footer.php'; ?>
