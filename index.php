<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$page = 'home';
require __DIR__ . '/site/includes/header.php';
$services = [
  ['icon' => 'wind', 'label' => 'Air Conditioning', 'desc' => 'Supply, installation, repair, and maintenance of VRF, split, and chiller systems.'],
  ['icon' => 'flame', 'label' => 'Fire Protection', 'desc' => 'Sprinkler systems, fire hose cabinets, jockey pumps, and full fire-safety fit-outs.'],
  ['icon' => 'wind', 'label' => 'Ventilation', 'desc' => 'Kitchen exhaust, fresh-air systems, toilet exhausts, and building ventilation.'],
  ['icon' => 'zap', 'label' => 'Electrical Works', 'desc' => 'Panel boards, circuit breakers, outdoor LED lighting, and complete electrical setups.'],
  ['icon' => 'building', 'label' => 'Civil Works', 'desc' => 'Formworks, precast installation, cementitious decks, and general concreting.'],
  ['icon' => 'wrench', 'label' => 'Stainless Fabrication', 'desc' => 'Custom stainless design, fabrication, supply, installation, and maintenance.'],
];
$process = [
  ['num' => '01', 'title' => 'Survey', 'desc' => 'Site inspection, load study, and coordination with your operations team.'],
  ['num' => '02', 'title' => 'Engineer', 'desc' => 'Drawings, specifications, and method statements before any work starts.'],
  ['num' => '03', 'title' => 'Install', 'desc' => 'Disciplined installation, testing, and commissioning on an agreed program.'],
  ['num' => '04', 'title' => 'Maintain', 'desc' => 'After-sales support and preventive maintenance so systems stay in service.'],
];
$sectors = ['Hospitals', 'Retail & malls', 'Food service', 'Civic works', 'Industrial plants'];
$projects = [
  ['img' => 'site/images/laguna.jpg', 'title' => 'Wilcon Depot — Pila, Laguna', 'desc' => 'Civil works, groundbreaking and inauguration', 'tag' => 'Civil'],
  ['img' => 'site/images/mayamot-wilcon.jpg', 'title' => 'Wilcon Depot Mayamot', 'desc' => 'Air conditioning and civil works', 'tag' => 'MEP'],
  ['img' => 'site/images/civil-works.jpg', 'title' => 'Cadiz City Public Market', 'desc' => 'MEP, fire protection and fabrication', 'tag' => 'MEP / Fire'],
];
?>
<main id="main">
  <section class="hero hero-home">
    <div class="hero-photo-wrap">
      <img class="hero-photo" src="site/images/home.jpeg" alt="Deka Sales field installation">
    </div>
    <div class="hero-overlay"></div>
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="container">
      <div class="hero-copy">
        <p class="section-label animate-fade-up">Warlen Industrial Sales Corporation</p>
        <h1 class="animate-fade-up">Building the Philippines Since the 1990s</h1>
        <p class="lede animate-fade-up">We provide reliable mechanical, electrical, plumbing, fire protection, and civil works services across the Philippines.</p>
        <div class="hero-actions animate-fade-up">
          <a class="btn-primary" href="products.php">Our Services <?= icon('arrow') ?></a>
          <a class="btn-secondary" href="contact.php">Contact Us</a>
        </div>
        <p class="hero-meta animate-fade-up">Bacolod · Iloilo · Palawan · Makati</p>
      </div>
    </div>
    <a class="hero-scroll" href="#capabilities" aria-label="Scroll to capabilities">
      <span></span>
    </a>
  </section>

  <section class="stats">
    <div class="container stats-grid reveal" data-count-group>
      <div>
        <strong data-count="30" data-suffix="+">30+</strong>
        <span>Years in operation</span>
      </div>
      <div>
        <strong data-count="100" data-suffix="+">100+</strong>
        <span>Projects delivered</span>
      </div>
      <div>
        <strong data-count="4">4</strong>
        <span>Offices nationwide</span>
      </div>
      <div>
        <strong data-count="6">6</strong>
        <span>Core disciplines</span>
      </div>
    </div>
  </section>

  <section class="discipline-bar" id="capabilities">
    <div class="container discipline-track reveal-stagger">
      <span>HVAC</span>
      <span>Fire protection</span>
      <span>Ventilation</span>
      <span>Electrical</span>
      <span>Civil works</span>
      <span>Fabrication</span>
    </div>
  </section>

  <section class="section muted">
    <div class="container">
      <div class="section-head reveal">
        <p class="section-label">Capabilities</p>
        <h2 class="section-title">What we specify and install</h2>
        <span class="accent-bar"></span>
      </div>
      <div class="service-grid reveal-stagger">
        <?php foreach ($services as $i => $service): ?>
          <article class="card service-card">
            <div class="svc-top">
              <div class="icon-box"><?= icon($service['icon']) ?></div>
              <span class="svc-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            </div>
            <div>
              <h3 class="section-title"><?= htmlspecialchars($service['label']) ?></h3>
              <p><?= htmlspecialchars($service['desc']) ?></p>
            </div>
            <a class="learn-more" href="products.php">Learn more <?= icon('arrow') ?></a>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="center-cta reveal">
        <a class="btn-navy" href="products.php">All products &amp; services <?= icon('arrow') ?></a>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section-head center reveal">
        <p class="section-label">Delivery</p>
        <h2 class="section-title">How a Deka project runs</h2>
        <span class="accent-bar center"></span>
      </div>
      <ol class="process-rail reveal-stagger">
        <?php foreach ($process as $step): ?>
          <li>
            <span><?= htmlspecialchars($step['num']) ?></span>
            <h3><?= htmlspecialchars($step['title']) ?></h3>
            <p><?= htmlspecialchars($step['desc']) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <section class="section muted">
    <div class="container split">
      <div class="reveal">
        <p class="section-label">Why Deka</p>
        <h2 class="section-title">Standards first. Then the install.</h2>
        <span class="accent-bar"></span>
        <p class="mission-copy">To provide <strong>excellent service</strong> all the time by promoting excellent standards in every stage of operations — from drawing to commissioning.</p>
        <ul class="check-list">
          <li><span class="dot"></span>Documented method statements on every job</li>
          <li><span class="dot"></span>Programmed delivery you can schedule around</li>
          <li><span class="dot"></span>Safe site practice, no shortcuts</li>
          <li><span class="dot"></span>Direct coordination with owners and GCs</li>
        </ul>
        <a class="btn-primary" href="about.php">About the company <?= icon('arrow') ?></a>
      </div>
      <div class="media reveal">
        <img src="site/images/civil-works.jpg" alt="Deka Sales civil and MEP works">
        <div class="years-badge">
          <strong>30+</strong>
          <span>Years of service</span>
        </div>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section-head center reveal">
        <p class="section-label">Sectors</p>
        <h2 class="section-title">Built for working facilities</h2>
        <span class="accent-bar center"></span>
      </div>
      <ul class="sector-row reveal-stagger">
        <?php foreach ($sectors as $sector): ?>
          <li><?= htmlspecialchars($sector) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section class="section muted">
    <div class="container">
      <div class="section-head center reveal">
        <p class="section-label">Selected work</p>
        <h2 class="section-title">Featured projects</h2>
        <span class="accent-bar center"></span>
      </div>
      <div class="project-grid featured reveal-stagger">
        <?php foreach ($projects as $project): ?>
          <article class="card project-card">
            <div class="thumb">
              <img src="<?= htmlspecialchars($project['img']) ?>" alt="<?= htmlspecialchars($project['title']) ?>">
              <span class="proj-tag"><?= htmlspecialchars($project['tag']) ?></span>
            </div>
            <div class="body">
              <h3><?= htmlspecialchars($project['title']) ?></h3>
              <p><?= htmlspecialchars($project['desc']) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="center-cta reveal">
        <a class="btn-navy" href="projects.php">View all projects <?= icon('arrow') ?></a>
      </div>
    </div>
  </section>

  <section class="band">
    <div class="container band-inner reveal">
      <div>
        <h2>Need a contractor who can coordinate the trades?</h2>
        <p>Tell us the site, the system, and the program. We will respond from the nearest office.</p>
      </div>
      <a class="btn-primary" href="contact.php">Start a project <?= icon('arrow') ?></a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/site/includes/footer.php'; ?>
