<?php
$page = 'contact';
require __DIR__ . '/site/includes/header.php';
$offices = [
  ['city' => 'Bacolod', 'address' => 'Warlen Building, Greenplains Alijis National Road, Bacolod City 6100, Negros Occidental', 'phone' => '0919-991-0946'],
  ['city' => 'Iloilo', 'address' => 'Corner El 98 St. & Aquino Drive, Taft North Mandurriao, Iloilo City', 'phone' => '0998-553-2788'],
  ['city' => 'Palawan', 'address' => 'Door A, Plaza Feliz, National Highway, San Pedro, Puerto Princessa, Palawan', 'phone' => '0920-739-2275'],
  ['city' => 'Makati', 'address' => 'Gen. G. Del Pilar St, Makati City, Metro Manila', 'phone' => '0917-3100-745'],
];
?>
<main id="main">
  <section class="page-hero">
    <div class="container">
      <p class="section-label">Reach Out</p>
      <h1>Get In Touch</h1>
      <p>Have a project in mind or need a quote? Fill out the form below and we will get back to you as soon as possible.</p>
    </div>
  </section>
  <div class="hero-stripe"></div>

  <section class="section">
    <div class="container contact-grid">
      <div class="contact-copy">
        <p class="section-label">Contact Information</p>
        <h2>We're Here to Help</h2>
        <span class="accent-bar"></span>
        <p>Reach us through any of the channels below, or use the form to send us a message directly.</p>
        <div class="contact-links">
          <a href="mailto:deka_bcd.sservice@yahoo.com">
            <span class="icon-box"><?= icon('mail') ?></span>
            <span>
              <small style="display:block;font-size:0.75rem;letter-spacing:.05em;text-transform:uppercase;color:#9ca3af;font-weight:700">Email</small>
              deka_bcd.sservice@yahoo.com
            </span>
          </a>
          <a href="https://facebook.com/dekasalesofficialpage" target="_blank" rel="noreferrer">
            <span class="icon-box"><?= icon('facebook') ?></span>
            <span>
              <small style="display:block;font-size:0.75rem;letter-spacing:.05em;text-transform:uppercase;color:#9ca3af;font-weight:700">Facebook</small>
              @dekasalesofficialpage
            </span>
          </a>
        </div>
      </div>

      <div class="reveal">
        <form class="contact-form" id="quote-form" action="send.php" method="post" novalidate>
          <div class="field-row">
            <label>
              First Name <span>*</span>
              <input type="text" name="first_name" required autocomplete="given-name" placeholder="Juan">
            </label>
            <label>
              Last Name <span>*</span>
              <input type="text" name="last_name" required autocomplete="family-name" placeholder="Dela Cruz">
            </label>
          </div>
          <label>
            Email Address <span>*</span>
            <input type="email" name="email" required autocomplete="email" placeholder="juan@company.com">
          </label>
          <div class="field-row">
            <label>
              Company
              <input type="text" name="company" autocomplete="organization" placeholder="Company name">
            </label>
            <label>
              Phone
              <input id="contact-phone" type="tel" name="phone" autocomplete="tel" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" placeholder="09XXXXXXXXX">
            </label>
          </div>
          <label>
            Service
            <select name="service">
              <option value="Website inquiry">Select a service</option>
              <option>Air Conditioning</option>
              <option>Fire Protection</option>
              <option>Ventilation</option>
              <option>Electrical Works</option>
              <option>Civil Works</option>
              <option>Stainless Fabrication</option>
              <option>Kitchen Equipment</option>
              <option>Refrigeration</option>
              <option>Other</option>
            </select>
          </label>
          <label>
            Message <span>*</span>
            <textarea name="message" rows="6" required placeholder="Tell us about your project."></textarea>
          </label>
          <button class="btn-primary" type="submit"><?= icon('send') ?> Send Message</button>
          <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
        </form>
      </div>
    </div>
  </section>

  <section class="section muted">
    <div class="container">
      <div class="section-head center">
        <p class="section-label">Our Locations</p>
        <h2 class="section-title">Find an Office</h2>
      </div>
      <div class="office-grid reveal">
        <?php foreach ($offices as $office): ?>
          <article class="card office-card">
            <div class="icon-box sm"><?= icon('map') ?></div>
            <h3><?= htmlspecialchars($office['city']) ?></h3>
            <p><?= htmlspecialchars($office['address']) ?></p>
            <p class="phone"><?= icon('phone') ?> <?= htmlspecialchars($office['phone']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>
<div class="sent-modal" id="form-success" hidden>
  <div class="sent-modal-backdrop" data-close-sent></div>
  <div class="sent-modal-card" role="dialog" aria-modal="true" aria-labelledby="sent-modal-title">
    <button class="login-modal-close" type="button" data-close-sent aria-label="Close"><?= icon('close') ?></button>
    <img src="site/images/wisc-mark.png?v=6" alt="Deka Sales" width="52" height="52">
    <span class="sent-modal-check"><?= icon('check') ?></span>
    <h2 id="sent-modal-title">Message Sent!</h2>
    <p>Thank you. We will get back to you shortly.</p>
    <button class="btn-primary" type="button" id="send-another">Okay</button>
  </div>
</div>
<?php require __DIR__ . '/site/includes/footer.php'; ?>
