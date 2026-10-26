<?php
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
$clientCount = array_sum(array_map(fn ($group) => count($group['clients']), $groups));
$firstGroup = array_key_first($groups);

$landingPage = 'projects';
$pageTitle = 'Projects | Warlen Industrial Sales Corporation';
$pageDescription = 'Completed MEPF and civil works projects by Warlen Industrial Sales Corporation (Deka Sales) across hospitals, malls, commercial buildings, and food industry sites in the Philippines.';
require __DIR__ . '/site/includes/landing-header.php';
?>

  <main id="main">
    <section class="hero page-hero">
      <div class="hero-media">
        <img src="site/images/wilcon-ilocos.jpg" alt="Wilcon Depot Ilocos under construction at night">
      </div>
      <div class="hero-overlay"></div>
      <div class="hero-grid" aria-hidden="true"></div>
      <div class="hero-scan" aria-hidden="true"></div>
      <div class="hero-frame" aria-hidden="true">
        <span></span><span></span><span></span><span></span>
      </div>
      <div class="container hero-content">
        <p class="eyebrow hero-fade">Our portfolio</p>
        <h1 data-split>Past projects</h1>
        <p class="lede hero-fade" style="--d: 0.5s">Browse our portfolio of completed projects across hospitals, malls, commercial buildings, and more throughout the Philippines.</p>
        <div class="hero-actions hero-fade" style="--d: 0.7s">
          <a class="btn btn-primary" href="#latest">Latest projects</a>
          <a class="btn btn-ghost" href="#clients">Previous clients</a>
        </div>
      </div>
    </section>

    <section class="stats" aria-label="Portfolio highlights">
      <div class="container stats-grid" data-stagger>
        <article>
          <strong data-count="<?= count($latest) ?>"><?= count($latest) ?></strong>
          <span>Latest projects</span>
        </article>
        <article>
          <strong data-count="<?= $clientCount ?>"><?= $clientCount ?></strong>
          <span>Clients featured</span>
        </article>
        <article>
          <strong data-count="<?= count($groups) ?>"><?= count($groups) ?></strong>
          <span>Sectors served</span>
        </article>
        <article>
          <strong data-count="30" data-suffix="+">30+</strong>
          <span>Years in service</span>
        </article>
      </div>
    </section>

    <section class="section" id="latest">
      <div class="container">
        <div class="section-head" data-reveal>
          <p class="eyebrow">Most recent</p>
          <h2>Latest projects</h2>
          <p>Recent Wilcon Depot builds where our team delivered civil, MEP, and air-conditioning works.</p>
        </div>
        <div class="project-grid project-grid-latest" data-stagger>
          <?php foreach ($latest as $i => $project): ?>
            <figure class="project-card<?= $i === 0 ? ' project-wide' : '' ?>">
              <img src="<?= htmlspecialchars($project['img']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" loading="lazy">
              <figcaption>
                <span><?= htmlspecialchars($project['title']) ?></span>
                <span class="chips">
                  <?php foreach ($project['services'] as $service): ?>
                    <small class="chip"><?= htmlspecialchars($service) ?></small>
                  <?php endforeach; ?>
                </span>
              </figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section clients" id="clients">
      <div class="container">
        <div class="section-head" data-reveal>
          <p class="eyebrow">Who we’ve worked with</p>
          <h2>Previous clients</h2>
          <p>Filter by sector to see the facilities we have built, fitted out, and maintained.</p>
        </div>
        <div class="filter-row" role="group" aria-label="Filter clients by sector" data-filter-group data-reveal>
          <?php foreach ($groups as $id => $group): ?>
            <button class="filter-btn<?= $id === $firstGroup ? ' is-active' : '' ?>" type="button" data-filter="<?= htmlspecialchars($id) ?>" aria-pressed="<?= $id === $firstGroup ? 'true' : 'false' ?>">
              <?= htmlspecialchars($group['label']) ?>
              <span><?= count($group['clients']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <div class="client-grid" data-reveal>
          <?php foreach ($groups as $id => $group): foreach ($group['clients'] as $client): ?>
            <figure class="project-card client-card" data-category="<?= htmlspecialchars($id) ?>"<?= $id === $firstGroup ? '' : ' hidden' ?>>
              <img src="<?= htmlspecialchars($client['img']) ?>" alt="<?= htmlspecialchars($client['name']) ?>" loading="lazy">
              <figcaption>
                <span><?= htmlspecialchars($client['name']) ?></span>
                <small><?= htmlspecialchars($group['label']) ?></small>
              </figcaption>
            </figure>
          <?php endforeach; endforeach; ?>
        </div>
      </div>
    </section>

    <section class="cta-band">
      <div class="hero-grid" aria-hidden="true"></div>
      <div class="container cta-inner" data-reveal>
        <div>
          <p class="eyebrow">Start a project</p>
          <h2>Want to work with us?</h2>
          <p>Let’s discuss your next project — site, scope, and timeline.</p>
        </div>
        <div class="hero-actions">
          <a class="btn btn-primary" href="index.php#contact">Request a project quote</a>
          <a class="btn btn-ghost" href="contact.php">Contact us</a>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/site/includes/landing-footer.php'; ?>
