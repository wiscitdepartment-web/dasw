<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$timeline = [
  ['year' => '1990', 'text' => 'Founded in Bacolod as Bacolod Satellite System.'],
  ['year' => '1993', 'text' => 'Became Deka Sales Repair and Contracting Services — refrigeration and air-conditioning.'],
  ['year' => '1996–97', 'text' => 'Authorized installer and service center for Koppel, York, and Trane.'],
  ['year' => '1998', 'text' => 'Opened the Iloilo branch and expanded Visayas coverage.'],
  ['year' => '2010', 'text' => 'Incorporated as Warlen Industrial Sales Corporation.'],
  ['year' => '2021', 'text' => 'Expanded into civil engineering works alongside core MEPF.'],
];
$services = [
  ['img' => 'site/images/product-hvac.jpg', 'title' => 'Air Conditioning', 'desc' => 'Split type, VRF, DX centralized, and large-capacity ducted chilled-water systems for commercial and industrial facilities.'],
  ['img' => 'site/images/product-fridge.jpg', 'title' => 'Refrigeration', 'desc' => 'Installation, repair, and maintenance of refrigeration equipment for kitchens, cold storage, and industrial process cooling.'],
  ['img' => 'site/images/product-fire.jpg', 'title' => 'Fire Protection', 'desc' => 'Fire protection equipment and systems designed to mitigate risk and meet building safety requirements.'],
  ['img' => 'site/images/product-duct.jpg', 'title' => 'Ventilation', 'desc' => 'Mechanical ventilation and smoke-control systems that move clean air in and stale air out — on purpose, not by chance.'],
  ['img' => 'site/images/wilcon-ormoc.jpg', 'title' => 'Electrical', 'desc' => 'Installation and maintenance of electrical components and systems that support mechanical plant and building operations.'],
  ['img' => 'site/images/wilcon-ilocos.jpg', 'title' => 'Civil Works', 'desc' => 'Formworks, precast installation, cementitious decks, and general concreting alongside our MEPF scope.'],
  ['img' => 'site/images/product-oven.jpg', 'title' => 'Kitchen Equipment', 'desc' => 'Supply and installation of commercial kitchen equipment for hotels, restaurants, and institutional food service.'],
  ['img' => 'site/images/product-hood.jpg', 'title' => 'Stainless Fabrication', 'desc' => 'Custom fabrication from raw and semi-finished materials — built for the job, not assembled from leftover parts.'],
];
$brands = ['Trane', 'Daikin', 'Carrier', 'Koppel', 'LG', 'Gree', 'Hitachi', 'Panasonic', 'Mitsubishi', 'York', 'Everest'];
$projects = [
  ['img' => 'site/images/riverside.jpg', 'title' => 'Riverside Medical Center', 'scope' => 'Hospitals & Pharmacies'],
  ['img' => 'site/images/mayamot-wilcon.jpg', 'title' => 'Wilcon Depot — Mayamot', 'scope' => 'Air Conditioning · Civil Works'],
  ['img' => 'site/images/mercury-dumaguete.JPG', 'title' => 'Mercury Drug Dumaguete', 'scope' => 'Hospitals & Pharmacies'],
  ['img' => 'site/images/medical-ilo.png', 'title' => 'Medical Center Iloilo', 'scope' => 'Hospitals & Pharmacies'],
  ['img' => 'site/images/adventist.png', 'title' => 'Adventist Hospital', 'scope' => 'Hospitals & Pharmacies'],
];
$offices = [
  ['name' => 'Bacolod', 'note' => 'Main office · Negros Occidental'],
  ['name' => 'Iloilo', 'note' => 'Satellite office · Panay'],
  ['name' => 'Boracay', 'note' => 'Satellite office · Aklan'],
  ['name' => 'Palawan', 'note' => 'Satellite office'],
  ['name' => 'Makati', 'note' => 'Satellite office · Metro Manila'],
  ['name' => 'Cebu', 'note' => 'Satellite office'],
];
$serviceOptions = ['Air Conditioning', 'Refrigeration', 'Fire Protection', 'Ventilation', 'Electrical', 'Civil Works', 'Kitchen Equipment', 'Stainless Fabrication', 'Full MEPF package'];
$landingPage = 'home';
$pageTitle = 'Warlen Industrial Sales Corporation | MEPF Contractor Philippines';
$pageDescription = 'Warlen Industrial Sales Corporation (Deka Sales) is a PCAB-accredited MEPF contractor based in Bacolod. Air-conditioning, refrigeration, fire protection, ventilation, electrical, kitchen equipment, and stainless fabrication nationwide.';
require __DIR__ . '/site/includes/landing-header.php';
?>

  <main id="main">
    <section class="hero">
      <div class="hero-media">
        <img src="site/images/home.jpeg" alt="Deka Sales technicians on an installation site">
      </div>
      <div class="hero-overlay"></div>
      <div class="hero-grid" aria-hidden="true"></div>
      <div class="hero-scan" aria-hidden="true"></div>
      <div class="hero-frame" aria-hidden="true">
        <span></span><span></span><span></span><span></span>
      </div>
      <ul class="hero-telemetry" aria-hidden="true">
        <li>LAT 10.6760° N</li>
        <li>LON 122.9500° E</li>
        <li>HQ · BACOLOD</li>
        <li class="live">SYS · ONLINE</li>
      </ul>
      <div class="container hero-content">
        <p class="eyebrow hero-fade">General Engineering · Specialty Contractor · Est. 1990</p>
        <h1 data-split>Industrial systems that keep buildings running.</h1>
        <p class="lede hero-fade" style="--d: 0.7s">Warlen Industrial Sales Corporation designs, installs, and maintains air-conditioning, refrigeration, fire protection, and electro-mechanical systems for commercial and industrial facilities across the Philippines.</p>
        <div class="hero-actions hero-fade" style="--d: 0.9s">
          <a class="btn btn-primary" href="#contact">Request a project quote</a>
          <a class="btn btn-ghost" href="tel:+63344351578">Call +63 34 435 1578</a>
        </div>
      </div>
      <a class="hero-scroll" href="#about">
        <span>Scroll</span>
        <i></i>
      </a>
    </section>

    <section class="stats" aria-label="Company highlights">
      <div class="container stats-grid" data-stagger>
        <article>
          <strong data-count="30" data-suffix="+">30+</strong>
          <span>Years in service</span>
        </article>
        <article>
          <strong data-count="85" data-suffix="%">85%</strong>
          <span>Western Visayas share in large chilled-water AC</span>
        </article>
        <article>
          <strong data-count="6">6</strong>
          <span>Offices nationwide</span>
        </article>
        <article>
          <strong>PCAB</strong>
          <span>Accredited contractor</span>
        </article>
      </div>
    </section>

    <section class="about section" id="about">
      <div class="container about-grid">
        <div class="about-copy" data-reveal>
          <p class="eyebrow">About Warlen</p>
          <h2>From a Bacolod workshop to a nationwide MEPF contractor.</h2>
          <p>Founded by Warlito S. Dato-on and incorporated in 2010, Warlen grew out of Deka Sales Repair and Contracting Services. The company now delivers mechanical, electrical, plumbing, and fire protection work — plus civil engineering — with persistent focus on the customer’s interest.</p>
          <p>We are an authorized dealer and service center for major air-conditioning brands, and we build, install, and maintain systems that have to perform in hotels, hospitals, commercial buildings, and industrial plants.</p>
          <ul class="check-list">
            <li>PCAB-accredited MEPF contractor</li>
            <li>Authorized dealer and service center</li>
            <li>Main office in Bacolod, with satellite branches nationwide</li>
          </ul>
        </div>
        <div class="about-media" data-reveal style="--d: 0.16s">
          <div class="photo-frame">
            <img src="site/images/laguna.jpg" alt="Deka Sales project team at the Wilcon Depot Pila groundbreaking" loading="lazy">
          </div>
          <aside class="about-card">
            <p>Also known as</p>
            <strong><span class="deka">DEKA</span> Sales Repair &amp; Contracting Services</strong>
          </aside>
        </div>
      </div>
    </section>

    <section class="timeline section-tight">
      <div class="container">
        <div data-reveal>
          <p class="eyebrow">Company history</p>
          <h2>Built over decades, not campaigns.</h2>
        </div>
        <ol class="timeline-track" data-stagger>
          <?php foreach ($timeline as $item): ?>
            <li><span><?= htmlspecialchars($item['year']) ?></span><p><?= htmlspecialchars($item['text']) ?></p></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>

    <section class="services section" id="services">
      <div class="container">
        <div class="section-head" data-reveal>
          <p class="eyebrow">What we do</p>
          <h2>Electro-mechanical work, from chillers to fire pumps.</h2>
          <p>One contractor for the systems that make a building livable, safe, and efficient.</p>
        </div>
        <div class="service-grid" data-stagger>
          <?php foreach ($services as $service): ?>
            <article class="service-card">
              <div class="service-photo">
                <img src="<?= htmlspecialchars($service['img']) ?>" alt="<?= htmlspecialchars($service['title']) ?>" loading="lazy">
              </div>
              <div class="service-body">
                <h3><?= htmlspecialchars($service['title']) ?></h3>
                <p><?= htmlspecialchars($service['desc']) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <div class="section-foot" data-reveal>
          <a class="btn btn-outline" href="products.php">All products &amp; services</a>
        </div>
      </div>
    </section>

    <section class="brands section-tight" id="brands">
      <div class="container">
        <div class="section-head" data-reveal>
          <p class="eyebrow">Authorized dealer &amp; service</p>
          <h2>World brands. Local installation and after-sales.</h2>
        </div>
        <div class="brand-ticker" data-ticker>
          <ul class="brand-list">
            <?php foreach ($brands as $brand): ?>
              <li><?= htmlspecialchars($brand) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </section>

    <section class="projects section" id="projects">
      <div class="container">
        <div class="section-head" data-reveal>
          <p class="eyebrow">Selected work</p>
          <h2>Projects across hospitals, commercial, and industrial sites.</h2>
        </div>
        <div class="project-grid" data-stagger>
          <?php foreach ($projects as $i => $project): ?>
            <figure class="project-card<?= $i === 0 ? ' project-wide' : '' ?>">
              <img src="<?= htmlspecialchars($project['img']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" loading="lazy">
              <figcaption>
                <span><?= htmlspecialchars($project['title']) ?></span>
                <small><?= htmlspecialchars($project['scope']) ?></small>
              </figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
        <div class="section-foot" data-reveal>
          <a class="btn btn-outline" href="projects.php">View all projects</a>
        </div>
      </div>
    </section>

    <section class="coverage section" id="coverage">
      <div class="container coverage-grid">
        <div data-reveal>
          <p class="eyebrow">Where we work</p>
          <h2>Bacolod headquarters, national reach.</h2>
          <p>Warlen operates nationwide from Western Visayas, with satellite offices supporting projects in Panay, Luzon, Palawan, and Cebu.</p>
        </div>
        <ul class="office-list" data-stagger>
          <?php foreach ($offices as $office): ?>
            <li>
              <strong><?= htmlspecialchars($office['name']) ?></strong>
              <span><?= htmlspecialchars($office['note']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="contact section" id="contact">
      <div class="container contact-grid">
        <div class="contact-copy" data-reveal>
          <p class="eyebrow">Start a project</p>
          <h2>Tell us the building. We’ll handle the systems.</h2>
          <p>Share the site, the scope, and the timeline. The Bacolod team will follow up with a quote or a site assessment.</p>
          <address>
            <p><strong>Warlen Industrial Sales Corporation</strong></p>
            <p>Alijis Road, Lot 20 Block 2, Lacson Extension<br>Greenplains, Bacolod City, Negros Occidental 6100</p>
            <p>
              <a href="tel:+63344351578">+63 34 435 1578</a><br>
              <a href="tel:+63344323497">+63 34 432 3497</a>
            </p>
            <p><a href="mailto:deka_bcd@yahoo.com">deka_bcd@yahoo.com</a></p>
          </address>
        </div>
        <form class="contact-form" id="quote-form" action="send.php" method="post" novalidate data-reveal style="--d: 0.12s">
          <div class="field-row">
            <label>
              Full name
              <input type="text" name="name" required autocomplete="name">
            </label>
            <label>
              Company
              <input type="text" name="company" autocomplete="organization">
            </label>
          </div>
          <div class="field-row">
            <label>
              Email
              <input type="email" name="email" required autocomplete="email">
            </label>
            <label>
              Phone
              <input type="tel" name="phone" required autocomplete="tel" inputmode="numeric" maxlength="11" placeholder="09XXXXXXXXX">
            </label>
          </div>
          <label>
            Service needed
            <select name="service">
              <?php foreach ($serviceOptions as $option): ?>
                <option value="<?= htmlspecialchars($option) ?>"><?= htmlspecialchars($option) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Project details
            <textarea name="message" rows="5" required placeholder="Location, building type, and what you need installed or serviced."></textarea>
          </label>
          <button class="btn btn-primary" type="submit">Send inquiry</button>
          <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
        </form>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/site/includes/landing-footer.php'; ?>
