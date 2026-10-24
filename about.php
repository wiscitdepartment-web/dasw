<?php
$page = 'about';
require __DIR__ . '/site/includes/header.php';
$values = [
  ['title' => 'Excellence', 'desc' => 'We set and uphold the highest standards in every project we undertake.'],
  ['title' => 'Integrity', 'desc' => 'Honest dealings and transparent communication with every client we serve.'],
  ['title' => 'Innovation', 'desc' => 'We embrace better methods and technologies to improve project outcomes.'],
  ['title' => 'Safety', 'desc' => 'A safe worksite is non-negotiable — for our team and for our clients.'],
];
$milestones = [
  ['year' => '1990s', 'event' => 'Founded in Bacolod City, Negros Occidental', 'class' => 'orange'],
  ['year' => '2000s', 'event' => 'Expanded services to Iloilo and Palawan regions', 'class' => 'red'],
  ['year' => '2010s', 'event' => 'Completed major hospital and mall installations across the Visayas', 'class' => 'white'],
  ['year' => '2020+', 'event' => 'Nationwide operations with 4 offices and continuously growing', 'class' => 'orange'],
];
?>
<main id="main">
  <section class="page-hero">
    <div class="container">
      <p class="section-label">Who We Are</p>
      <h1>About Deka Sales</h1>
      <p>Warlen Industrial Sales Corporation — a trusted Filipino company delivering world-class mechanical, electrical, and civil works since the 1990s.</p>
    </div>
  </section>
  <div class="hero-stripe"></div>

  <section class="section">
    <div class="container split reveal">
      <div>
        <p class="section-label">Our Story</p>
        <h2 class="section-title">Continuously Growing</h2>
        <span class="accent-bar"></span>
        <p style="font-size:1.125rem;margin:2rem 0 1.25rem">Deka Sales Repair &amp; Contracting Services is a division of Warlen Industrial Sales Corporation — built on decades of hands-on experience serving businesses across the Philippines.</p>
        <p>We specialize in airconditioning, fire protection, ventilation, electrical works, civil works, stainless fabrication, kitchen equipment, and refrigeration — serving hospitals, malls, commercial buildings, and more.</p>
        <ul class="story-list">
          <li><?= icon('check') ?> Highly trained technicians and engineers</li>
          <li><?= icon('check') ?> End-to-end project management</li>
          <li><?= icon('check') ?> Multi-disciplinary MEP capabilities</li>
          <li><?= icon('check') ?> Offices in Bacolod, Iloilo, Palawan, and Makati</li>
        </ul>
      </div>
      <div class="media">
        <img src="site/images/civil-works.jpg" alt="Our work">
      </div>
    </div>
  </section>

  <section class="section muted">
    <div class="container mv-grid reveal">
      <article class="mv-card navy">
        <p class="section-label">What Drives Us</p>
        <h2>Our Mission</h2>
        <div class="bar-short"></div>
        <p>“To provide excellent service all the time by promoting excellent standards in all aspects of operations.”</p>
      </article>
      <article class="mv-card red">
        <p class="section-label" style="color:rgb(255 255 255 / 0.7)">Where We're Headed</p>
        <h2>Our Vision</h2>
        <div class="bar-short"></div>
        <p>“To be the leading MEP contractor in the Philippines, recognized for quality, reliability, and innovation in every project.”</p>
      </article>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section-head center">
        <p class="section-label">What We Stand For</p>
        <h2 class="section-title">Our Core Values</h2>
        <span class="accent-bar center"></span>
      </div>
      <div class="value-grid reveal">
        <?php foreach ($values as $i => $value): ?>
          <article class="card value-card">
            <div class="icon-box round"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></div>
            <h3><?= htmlspecialchars($value['title']) ?></h3>
            <p><?= htmlspecialchars($value['desc']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section muted">
    <div class="container" style="max-width:56rem">
      <div class="section-head center">
        <p class="section-label">Our Journey</p>
        <h2 class="section-title">Company Milestones</h2>
        <span class="accent-bar center"></span>
      </div>
      <div class="reveal" style="display:grid;gap:1.5rem">
        <?php foreach ($milestones as $item): ?>
          <div class="milestone">
            <span class="year-pill <?= $item['class'] ?>"><?= htmlspecialchars($item['year']) ?></span>
            <p><?= htmlspecialchars($item['event']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="band orange">
    <div class="container band-inner">
      <div>
        <h2>Ready to start your project?</h2>
        <p style="color:rgb(255 255 255 / 0.8)">Get in touch with our team today.</p>
      </div>
      <a class="btn-white" href="contact.php">Contact Us <?= icon('arrow') ?></a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/site/includes/footer.php'; ?>
