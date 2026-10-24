<?php
$page = 'careers';
require __DIR__ . '/site/includes/header.php';
$benefits = [
  ['icon' => '💼', 'title' => 'Competitive Salary', 'desc' => 'Industry-competitive pay with performance bonuses'],
  ['icon' => '🏥', 'title' => 'Health Coverage', 'desc' => 'HMO coverage for you and your dependents'],
  ['icon' => '📈', 'title' => 'Career Growth', 'desc' => 'Training programs and opportunities to grow within'],
  ['icon' => '🌍', 'title' => 'Nationwide Work', 'desc' => 'Exposure across multiple regions in the Philippines'],
];
$jobs = [
  ['title' => 'HVAC Technician', 'location' => 'Bacolod / Iloilo', 'type' => 'Full-time', 'dept' => 'Technical'],
  ['title' => 'Fire Protection Engineer', 'location' => 'Bacolod', 'type' => 'Full-time', 'dept' => 'Engineering'],
  ['title' => 'Stainless Fabricator', 'location' => 'Nationwide', 'type' => 'Full-time', 'dept' => 'Fabrication'],
  ['title' => 'Electrical Engineer', 'location' => 'Iloilo / Makati', 'type' => 'Full-time', 'dept' => 'Engineering'],
  ['title' => 'Project Manager', 'location' => 'Bacolod', 'type' => 'Full-time', 'dept' => 'Management'],
  ['title' => 'Sales Representative', 'location' => 'Nationwide', 'type' => 'Full-time', 'dept' => 'Sales'],
];
?>
<main id="main">
  <section class="page-hero">
    <div class="container">
      <p class="section-label">Join the Team</p>
      <h1>Careers at Deka</h1>
      <p>We are looking for skilled, passionate, and dedicated individuals to be part of a company that builds the Philippines.</p>
    </div>
  </section>
  <div class="hero-stripe"></div>

  <section class="section">
    <div class="container">
      <div class="section-head center">
        <p class="section-label">Why Work With Us</p>
        <h2 class="section-title">The Deka Advantage</h2>
        <span class="accent-bar center"></span>
      </div>
      <div class="benefit-grid reveal">
        <?php foreach ($benefits as $benefit): ?>
          <article class="card benefit-card">
            <div class="emoji"><?= $benefit['icon'] ?></div>
            <h3><?= htmlspecialchars($benefit['title']) ?></h3>
            <p><?= htmlspecialchars($benefit['desc']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section muted">
    <div class="container">
      <p class="section-label">Now Hiring</p>
      <h2 class="section-title" style="font-size:clamp(2rem,4vw,3rem);margin:0.75rem 0 3rem">Open Positions</h2>
      <div class="reveal" style="display:grid;gap:1rem">
        <?php foreach ($jobs as $job): ?>
          <article class="card job-card">
            <div class="job-main">
              <div class="icon-box"><?= icon('briefcase') ?></div>
              <div>
                <h3 class="section-title" style="font-size:1.5rem"><?= htmlspecialchars($job['title']) ?></h3>
                <div class="job-meta">
                  <span><?= icon('map') ?> <?= htmlspecialchars($job['location']) ?></span>
                  <span class="chip navy"><?= htmlspecialchars($job['type']) ?></span>
                  <span class="chip orange"><?= htmlspecialchars($job['dept']) ?></span>
                </div>
              </div>
            </div>
            <a class="btn-primary" href="contact.php">Apply Now <?= icon('arrow') ?></a>
          </article>
        <?php endforeach; ?>
      </div>
      <p style="text-align:center;margin-top:2.5rem;color:#6b7280">Don't see a matching position? <a href="mailto:deka_bcd.sservice@yahoo.com" style="color:#e85d04;font-weight:600">Send us your resume</a></p>
    </div>
  </section>
</main>
<?php require __DIR__ . '/site/includes/footer.php'; ?>
