<?php
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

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

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@400;500;600&display=swap">
  <style>
/* Warlen — construction-firm landing page. All rules are scoped to .cx or cx-* classes. */

.cx {
  --ink: #111418;
  --steel: #1a1f25;
  --steel-2: #262d35;
  --line-d: rgba(255, 255, 255, .14);
  --line-l: rgba(17, 20, 24, .14);
  --yellow: #ffb300;
  --yellow-d: #e09a00;
  --concrete: #e9ecef;
  --paper: #f7f8f9;
  --text: #1c2128;
  --muted: #5b6672;
  --muted-d: #aab3bd;
  --card: #ffffff;
  --edge: #111418;
  --line-f: #cfd5db;
  --dbtn-bg: #111418;
  --dbtn-fg: #ffffff;
  --head: "Barlow Condensed", "Oswald", "Arial Narrow", Impact, sans-serif;
  --body: "Barlow", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
  font-family: var(--body);
  color: var(--text);
  background: var(--paper);
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
}
.cx *, .cx *::before, .cx *::after { box-sizing: border-box; }
/* Base resets use :where() so they have zero specificity and never override component classes */
.cx :where(img) { display: block; max-width: 100%; }
.cx :where(a) { color: inherit; }
.cx :where(h1, h2, h3) { font-family: var(--head); line-height: 1.05; letter-spacing: .01em; margin: 0; text-transform: uppercase; }
.cx :where(p) { margin: 0 0 1em; }
.cx :where(ul, ol) { list-style: none; margin: 0; padding: 0; }
.cx-wrap { width: min(1200px, 100% - 40px); margin-inline: auto; }

/* Reveal (only hidden when JS is running) */
.cx-js .cx-reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s ease, transform .7s ease; transition-delay: var(--d, 0s); }
.cx-js .cx-reveal.in { opacity: 1; transform: none; }

/* Buttons */
.cx-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5em; padding: 15px 28px; font: 700 15px/1 var(--head); letter-spacing: .12em; text-transform: uppercase; text-decoration: none; border: 2px solid transparent; cursor: pointer; transition: transform .2s, background .2s, color .2s, border-color .2s; clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 12px, 100% 100%, 12px 100%, 0 calc(100% - 12px)); }
.cx-btn-primary { background: var(--yellow); color: var(--ink); }
.cx-btn-primary:hover { background: #fff; transform: translateY(-2px); }
.cx-btn-line { background: transparent; color: #fff; border-color: rgba(255, 255, 255, .55); clip-path: none; }
.cx-btn-line:hover { border-color: var(--yellow); color: var(--yellow); }
.cx-btn-dark { background: var(--dbtn-bg); color: var(--dbtn-fg); }
.cx-btn-dark:hover { background: var(--yellow); color: var(--ink); transform: translateY(-2px); }

/* Section scaffolding */
.cx-sec { padding: clamp(64px, 9vw, 120px) 0; background: var(--paper); }
.cx-sec-tight { padding: clamp(48px, 6vw, 80px) 0; }
.cx-sec-concrete { background: var(--concrete); }
.cx-sec-dark { background: var(--steel); color: #fff; background-image: linear-gradient(var(--line-d) 1px, transparent 1px), linear-gradient(90deg, var(--line-d) 1px, transparent 1px); background-size: 64px 64px; background-position: -1px -1px; background-blend-mode: soft-light; }
.cx-head { max-width: 760px; margin-bottom: 40px; }
.cx-head h2, .cx-about-copy h2, .cx-cred-copy h2, .cx-contact-copy h2 { font-size: clamp(34px, 5vw, 58px); font-weight: 800; }
.cx-head p:last-child { color: var(--muted); margin-top: 16px; margin-bottom: 0; font-size: 18px; }
.cx-sec-dark .cx-head p:last-child { color: var(--muted-d); }
.cx-kicker { display: inline-flex; align-items: center; gap: 12px; font: 700 14px/1 var(--head); letter-spacing: .22em; text-transform: uppercase; color: var(--yellow-d); margin-bottom: 18px !important; }
.cx-kicker::before { content: ""; width: 36px; height: 4px; background: var(--yellow); }
.cx-sec-dark .cx-kicker { color: var(--yellow); }
.cx-foot { margin-top: 40px; text-align: center; }
.cx-link { display: inline-flex; gap: 8px; font: 700 15px/1 var(--head); letter-spacing: .14em; text-transform: uppercase; text-decoration: none; border-bottom: 3px solid var(--yellow); padding-bottom: 6px; }
.cx-link:hover { color: var(--yellow-d); }

/* HERO */
.cx-hero { position: relative; min-height: min(100vh, 880px); display: flex; align-items: center; color: #fff; background: var(--ink); overflow: hidden; padding: 120px 0 90px; }
.cx-hero-media { position: absolute; inset: 0; }
.cx-hero-media img { width: 100%; height: 100%; object-fit: cover; animation: cx-zoom 24s ease-out both; }
@keyframes cx-zoom { from { transform: scale(1.08); } to { transform: scale(1); } }
.cx-hero-shade { position: absolute; inset: 0; background: linear-gradient(100deg, rgba(10, 12, 15, .94) 18%, rgba(10, 12, 15, .7) 55%, rgba(10, 12, 15, .45)); }
.cx-blueprint { position: absolute; inset: 0; background-image: linear-gradient(rgba(255, 179, 0, .07) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 179, 0, .07) 1px, transparent 1px); background-size: 56px 56px; mask-image: linear-gradient(to bottom, transparent, #000 25%, #000 75%, transparent); }
.cx-hero-grid { position: relative; display: grid; grid-template-columns: 1.4fr .8fr; gap: 56px; align-items: center; }
.cx-tag { display: inline-flex; align-items: center; gap: 10px; font: 600 13px/1 var(--head); letter-spacing: .2em; text-transform: uppercase; color: var(--yellow); border: 1px solid rgba(255, 179, 0, .5); padding: 9px 14px; margin-bottom: 26px !important; }
.cx-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--yellow); animation: cx-pulse 1.8s infinite; }
@keyframes cx-pulse { 50% { opacity: .25; } }
.cx-hero h1 { font-size: clamp(46px, 7.4vw, 104px); font-weight: 800; }
.cx-hero h1 em { font-style: normal; color: var(--yellow); }
.cx-lede { max-width: 620px; font-size: 19px; color: #d7dce1; margin: 26px 0 32px; }
.cx-actions { display: flex; flex-wrap: wrap; gap: 14px; }
.cx-hero-call { margin-top: 22px; font-size: 15px; color: var(--muted-d); }
.cx-hero-call a { color: #fff; font-weight: 600; text-decoration: none; border-bottom: 1px solid var(--yellow); }

.cx-scope { background: rgba(17, 20, 24, .82); backdrop-filter: blur(6px); border: 1px solid var(--line-d); border-top: 5px solid var(--yellow); padding: 26px; }
.cx-scope-head { font: 700 20px/1.2 var(--head) !important; letter-spacing: .1em; text-transform: uppercase; margin-bottom: 18px !important; }
.cx-scope-head span { display: block; font: 500 13px var(--body); letter-spacing: 0; text-transform: none; color: var(--muted-d); margin-top: 4px; }
.cx-scope li { display: flex; gap: 16px; align-items: center; padding: 13px 0; border-top: 1px solid var(--line-d); }
.cx-scope b { flex: none; width: 44px; height: 44px; display: grid; place-items: center; background: var(--yellow); color: var(--ink); font: 800 24px var(--head); }
.cx-scope li.alt b { background: #fff; }
.cx-scope span { font: 700 18px/1.2 var(--head); letter-spacing: .06em; text-transform: uppercase; }
.cx-scope small { display: block; font: 400 13px var(--body); letter-spacing: 0; text-transform: none; color: var(--muted-d); margin-top: 2px; }
.cx-scroll { position: absolute; left: 50%; bottom: 26px; width: 26px; height: 44px; border: 2px solid rgba(255, 255, 255, .5); border-radius: 14px; transform: translateX(-50%); }
.cx-scroll i { position: absolute; left: 50%; top: 8px; width: 4px; height: 8px; margin-left: -2px; background: var(--yellow); border-radius: 2px; animation: cx-wheel 1.6s infinite; }
@keyframes cx-wheel { to { transform: translateY(16px); opacity: 0; } }

/* Hazard strip */
.cx-strip { background: var(--yellow); color: var(--ink); overflow: hidden; border-block: 6px solid transparent; border-image: repeating-linear-gradient(-45deg, var(--ink) 0 14px, var(--yellow) 14px 28px) 6; }
.cx-strip-track { display: flex; width: max-content; animation: cx-marquee 36s linear infinite; }
.cx-strip span { font: 800 26px/1 var(--head); letter-spacing: .24em; text-transform: uppercase; padding: 16px 32px; white-space: nowrap; }
.cx-strip span::after { content: "◆"; margin-left: 64px; font-size: 14px; vertical-align: middle; }
@keyframes cx-marquee { to { transform: translateX(-50%); } }

/* Stats */
.cx-stats { background: var(--ink); color: #fff; }
.cx-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); }
.cx-stats article { padding: 40px 28px; border-left: 1px solid var(--line-d); }
.cx-stats article:first-child { border-left: 0; }
.cx-stats strong { display: block; font: 800 clamp(44px, 5.4vw, 70px)/1 var(--head); color: var(--yellow); }
.cx-stats span { display: block; margin-top: 10px; color: var(--muted-d); font-size: 15px; }

/* About */
.cx-about { display: grid; grid-template-columns: 1.05fr 1fr; gap: clamp(32px, 6vw, 84px); align-items: center; }
.cx-about-copy p { color: var(--muted); font-size: 17px; }
.cx-about-copy h2 { margin-bottom: 24px; }
.cx-about-media { position: relative; padding: 0 0 36px 36px; }
.cx-photo { position: relative; aspect-ratio: 4 / 3.2; background: var(--steel); }
.cx-photo img { width: 100%; height: 100%; object-fit: cover; }
.cx-corner { position: absolute; width: 70px; height: 70px; border: 6px solid var(--yellow); }
.cx-corner.tl { top: -14px; left: -14px; border-right: 0; border-bottom: 0; }
.cx-corner.br { bottom: -14px; right: -14px; border-left: 0; border-top: 0; }
.cx-aka { position: absolute; left: 0; bottom: 0; max-width: 300px; background: var(--ink); color: #fff; padding: 20px 24px; border-left: 6px solid var(--yellow); }
.cx-aka p { font: 600 12px var(--head); letter-spacing: .22em; text-transform: uppercase; color: var(--muted-d); margin: 0 0 6px; }
.cx-aka strong { font: 700 20px/1.2 var(--head); letter-spacing: .04em; text-transform: uppercase; }
.cx-aka strong span { color: var(--yellow); }

/* Tabs / filters */
.cx-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 32px; }
.cx-tabs button { font: 700 15px/1 var(--head); letter-spacing: .12em; text-transform: uppercase; padding: 13px 20px; background: transparent; color: inherit; border: 2px solid currentColor; opacity: .75; cursor: pointer; transition: all .2s; }
.cx-tabs button:hover { opacity: 1; }
.cx-tabs button.is-on { background: var(--yellow); border-color: var(--yellow); color: var(--ink); opacity: 1; }

/* Capabilities */
.cx-cap-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 2px; background: var(--line-d); border: 2px solid var(--line-d); }
.cx-cap { position: relative; min-height: 380px; overflow: hidden; background: var(--ink); }
.cx-cap img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: .5; transition: transform .6s ease, opacity .3s; }
.cx-cap::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, rgba(10, 12, 15, .95) 30%, rgba(10, 12, 15, .15)); }
.cx-cap-body { position: absolute; inset: auto 0 0 0; z-index: 1; padding: 24px; }
.cx-num { font: 800 15px var(--head); letter-spacing: .2em; color: var(--yellow); }
.cx-cap h3 { font-size: 28px; font-weight: 700; margin: 6px 0 10px; }
.cx-cap p { font-size: 14px; color: #cfd5db; margin: 0; max-height: 0; opacity: 0; overflow: hidden; transition: max-height .45s ease, opacity .35s; }
.cx-cap:hover img, .cx-cap:focus-within img { transform: scale(1.07); opacity: .7; }
.cx-cap:hover p, .cx-cap:focus-within p { max-height: 200px; opacity: 1; }
.cx-cap::before { content: ""; position: absolute; left: 0; bottom: 0; height: 5px; width: 0; background: var(--yellow); z-index: 2; transition: width .4s; }
.cx-cap:hover::before { width: 100%; }
.cx-hide { display: none !important; }

/* Process */
.cx-steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; counter-reset: s; }
.cx-step { position: relative; background: var(--card); border: 1px solid var(--line-l); border-top: 5px solid var(--edge); padding: 28px; transition: transform .25s, border-color .25s, box-shadow .25s; }
.cx-step:hover { transform: translateY(-6px); border-top-color: var(--yellow); box-shadow: 0 18px 40px -20px rgba(17, 20, 24, .35); }
.cx-step-n { display: block; font: 800 64px/1 var(--head); color: var(--concrete); -webkit-text-stroke: 2px var(--edge); margin-bottom: 14px; }
.cx-step h3 { font-size: 25px; font-weight: 700; margin-bottom: 10px; }
.cx-step p { margin: 0; color: var(--muted); font-size: 15.5px; }

/* Projects */
.cx-proj-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.cx-proj { position: relative; margin: 0; min-height: 300px; overflow: hidden; background: var(--ink); }
.cx-proj-wide { grid-column: span 2; min-height: 420px; }
.cx-proj img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .7s ease; }
.cx-proj::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, rgba(10, 12, 15, .92), transparent 62%); }
.cx-proj:hover img { transform: scale(1.06); }
.cx-proj figcaption { position: absolute; z-index: 1; inset: auto 0 0 0; padding: 22px 24px; color: #fff; border-left: 6px solid var(--yellow); }
.cx-proj figcaption small { display: block; font-size: 13px; color: var(--yellow); letter-spacing: .06em; margin-bottom: 4px; }
.cx-proj figcaption span { font: 700 26px/1.1 var(--head); text-transform: uppercase; letter-spacing: .03em; }

/* Credentials */
.cx-cred { display: grid; grid-template-columns: 1.1fr 1fr; gap: clamp(32px, 6vw, 84px); align-items: start; }
.cx-cred-copy h2 { margin-bottom: 20px; }
.cx-cred-copy p { color: var(--muted-d); font-size: 17px; }
.cx-badges { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 28px; }
.cx-badges li { border: 1px solid var(--line-d); padding: 20px 16px; background: rgba(255, 255, 255, .04); }
.cx-badges b { display: block; font: 800 34px/1 var(--head); color: var(--yellow); margin-bottom: 10px; }
.cx-badges span { font-size: 13px; color: var(--muted-d); line-height: 1.5; }
.cx-ind { background: var(--yellow); color: var(--ink); padding: 32px; clip-path: polygon(0 0, calc(100% - 28px) 0, 100% 28px, 100% 100%, 0 100%); }
.cx-ind h3 { font-size: 30px; font-weight: 800; margin-bottom: 14px; }
.cx-ind li { padding: 13px 0 13px 34px; border-top: 2px solid rgba(17, 20, 24, .85); font: 700 20px/1.2 var(--head); letter-spacing: .05em; text-transform: uppercase; position: relative; }
.cx-ind li::before { content: ""; position: absolute; left: 4px; top: 50%; width: 12px; height: 12px; background: var(--ink); transform: translateY(-50%) rotate(45deg); }

/* Brands (reuses existing ticker JS on [data-ticker]; fallback layout if not animated) */
.cx-brands { border-block: 2px solid var(--edge); padding: 26px 0; overflow: hidden; }
.cx-brands .brand-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px 52px; }
.cx-brands .brand-list li { font: 800 30px/1 var(--head); letter-spacing: .12em; text-transform: uppercase; color: #8a949e; transition: color .2s; }
.cx-brands .brand-list li:hover { color: var(--edge); }

/* Timeline */
.cx-timeline { display: grid; grid-template-columns: repeat(6, 1fr); position: relative; padding-top: 34px; }
.cx-timeline::before { content: ""; position: absolute; left: 0; right: 0; top: 12px; height: 4px; background: var(--edge); }
.cx-timeline li { position: relative; padding-right: 20px; }
.cx-timeline li::before { content: ""; position: absolute; top: -29px; left: 0; width: 18px; height: 18px; background: var(--yellow); border: 4px solid var(--edge); transform: rotate(45deg); }
.cx-timeline time { display: block; font: 800 38px/1 var(--head); margin-bottom: 8px; }
.cx-timeline p { font-size: 14.5px; color: var(--muted); margin: 0; }

/* Offices */
.cx-offices { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
.cx-offices li { background: var(--card); color: var(--text); border: 1px solid var(--line-l); border-left: 6px solid var(--yellow); padding: 28px; display: flex; flex-direction: column; gap: 6px; }
.cx-offices small { font: 700 12px var(--head); letter-spacing: .22em; text-transform: uppercase; color: var(--yellow-d); }
.cx-offices strong { font: 800 36px/1 var(--head); text-transform: uppercase; color: var(--text); }
.cx-offices span { color: var(--muted); font-size: 15px; }
.cx-offices a { margin-top: 8px; font: 700 18px var(--head); letter-spacing: .06em; text-decoration: none; color: var(--text); }
.cx-offices a:hover { color: var(--yellow-d); }

/* Contact */
.cx-contact-grid { display: grid; grid-template-columns: .9fr 1.1fr; gap: clamp(32px, 6vw, 84px); align-items: start; }
.cx-contact-copy h2 { margin-bottom: 22px; }
.cx-contact-copy p, .cx-contact-copy address { color: var(--muted-d); font-style: normal; font-size: 17px; }
.cx-contact-copy address { margin-top: 28px; padding-top: 24px; border-top: 1px solid var(--line-d); }
.cx-contact-copy address strong { color: #fff; }
.cx-contact-copy address a { color: var(--yellow); text-decoration: none; }
.cx-form { background: var(--card); color: var(--text); padding: clamp(22px, 3vw, 40px); border-top: 6px solid var(--yellow); display: grid; gap: 18px; }
.cx-form label { display: grid; gap: 7px; font: 700 14px var(--head); letter-spacing: .12em; text-transform: uppercase; }
.cx-form input, .cx-form select, .cx-form textarea { width: 100%; font: 400 16px var(--body); letter-spacing: 0; text-transform: none; padding: 13px 14px; border: 2px solid var(--line-f); background: var(--paper); color: var(--text); border-radius: 0; }
.cx-form input:focus, .cx-form select:focus, .cx-form textarea:focus { outline: none; border-color: var(--edge); box-shadow: 4px 4px 0 var(--yellow); }
.cx-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.cx-brief { border: 0; padding: 0; margin: 0; min-width: 0; }
.cx-brief legend { font: 700 14px var(--head); letter-spacing: .12em; text-transform: uppercase; padding: 0; margin-bottom: 10px; }
.cx-brief legend small { font: 400 13px var(--body); letter-spacing: 0; text-transform: none; color: var(--muted); margin-left: 6px; }
.cx-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.cx-chip { font: 600 14px var(--body); padding: 9px 14px; border: 2px solid var(--edge); background: var(--card); color: var(--text); cursor: pointer; transition: all .15s; }
.cx-chip:hover { background: var(--concrete); }
.cx-chip[aria-pressed="true"] { background: var(--ink); color: var(--yellow); }
.cx-form .form-status { margin: 0; min-height: 1.2em; font-size: 15px; }

/* Mobile action bar */
.cx-mobilebar { display: none; }

/* Responsive */
@media (max-width: 1040px) {
  .cx-hero-grid { grid-template-columns: 1fr; }
  .cx-scope { max-width: 520px; }
  .cx-cap-grid { grid-template-columns: repeat(2, 1fr); }
  .cx-steps { grid-template-columns: repeat(2, 1fr); }
  .cx-timeline { grid-template-columns: repeat(3, 1fr); row-gap: 48px; }
  .cx-timeline::before { display: none; }
  .cx-timeline li::before { top: -26px; }
}
@media (max-width: 820px) {
  .cx-stats-grid { grid-template-columns: 1fr 1fr; }
  .cx-stats article:nth-child(3) { border-left: 0; }
  .cx-stats article:nth-child(n+3) { border-top: 1px solid var(--line-d); }
  .cx-about, .cx-cred, .cx-contact-grid { grid-template-columns: 1fr; }
  .cx-proj-grid { grid-template-columns: 1fr 1fr; }
  .cx-offices { grid-template-columns: 1fr; }
}
@media (max-width: 600px) {
  .cx-hero { padding: 100px 0 80px; }
  .cx-cap-grid, .cx-steps, .cx-proj-grid, .cx-row, .cx-badges { grid-template-columns: 1fr; }
  .cx-proj-wide { grid-column: auto; min-height: 300px; }
  .cx-timeline { grid-template-columns: 1fr 1fr; }
  .cx-cap { min-height: 320px; }
  .cx-cap p { max-height: 200px; opacity: 1; }
  .cx-about-media { padding: 0 0 24px 0; }
  .cx-aka { position: relative; margin-top: -24px; max-width: none; }
  .cx-mobilebar { position: fixed; inset: auto 0 0 0; z-index: 60; display: grid; grid-template-columns: 1fr 2fr; background: var(--ink); border-top: 3px solid var(--yellow); }
  .cx-mobilebar a { padding: 15px; text-align: center; color: #fff; text-decoration: none; font: 800 17px var(--head); letter-spacing: .12em; text-transform: uppercase; }
  .cx-mobilebar a.go { background: var(--yellow); color: var(--ink); }
  .cx { padding-bottom: 54px; }
}
@media (prefers-reduced-motion: reduce) {
  .cx *, .cx *::before, .cx *::after { animation: none !important; transition: none !important; }
  .cx-js .cx-reveal { opacity: 1; transform: none; }
}


/* ---------- Products page additions ---------- */
.cx-hero-sm { min-height: auto; padding: 150px 0 96px; }
.cx-hero-grid.one { grid-template-columns: 1fr; }
.cx-hero-sm h1 { font-size: clamp(44px, 6.6vw, 92px); }

.cx-catbar { background: var(--ink); border-bottom: 4px solid var(--yellow); }
.cx-catbar .cx-wrap { display: grid; grid-template-columns: repeat(6, 1fr); }
.cx-catbar a { display: flex; flex-direction: column; gap: 4px; padding: 20px 18px; text-decoration: none; color: #fff; border-left: 1px solid var(--line-d); font: 700 18px/1.15 var(--head); letter-spacing: .08em; text-transform: uppercase; transition: background .2s, color .2s; }
.cx-catbar a:last-child { border-right: 1px solid var(--line-d); }
.cx-catbar a span { font-size: 13px; letter-spacing: .2em; color: var(--yellow); transition: color .2s; }
.cx-catbar a:hover, .cx-catbar a:focus-visible { background: var(--yellow); color: var(--ink); }
.cx-catbar a:hover span, .cx-catbar a:focus-visible span { color: var(--ink); }

.cx-pblock { padding: clamp(64px, 8vw, 112px) 0; background: var(--paper); scroll-margin-top: 70px; }
.cx-pblock.alt { background: var(--concrete); }
.cx-play { display: grid; grid-template-columns: 1.05fr 1fr; gap: clamp(32px, 6vw, 88px); align-items: center; }
.cx-play.rev .cx-pmedia { order: -1; }
.cx-pcopy h2 { font-size: clamp(36px, 5vw, 62px); font-weight: 800; margin-bottom: 18px; }
.cx-pcopy > p { color: var(--muted); font-size: 18px; max-width: 540px; }
.cx-plist { display: grid; grid-template-columns: 1fr 1fr; gap: 0 28px; margin: 26px 0 34px; }
.cx-plist li { position: relative; padding: 13px 0 13px 28px; border-top: 2px solid var(--edge); font: 700 18px/1.2 var(--head); letter-spacing: .05em; text-transform: uppercase; }
.cx-plist li::before { content: ""; position: absolute; left: 3px; top: 50%; width: 10px; height: 10px; background: var(--yellow); border: 2px solid var(--edge); transform: translateY(-50%) rotate(45deg); }
.cx-pmedia { position: relative; padding-bottom: 38px; }
.cx-pmedia .cx-photo { aspect-ratio: 4 / 3; }
.cx-pnum { position: absolute; right: 14px; bottom: -6px; z-index: 2; font: 800 clamp(96px, 12vw, 160px)/1 var(--head); color: var(--yellow); -webkit-text-stroke: 3px var(--edge); paint-order: stroke fill; pointer-events: none; }

.cx-offices.four { grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); }
.cx-offices small { display: flex; align-items: center; gap: 8px; }
.cx-offices svg { width: 18px; height: 18px; flex: none; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.cx-offices a { display: inline-flex; align-items: center; gap: 8px; }
.cx-links { display: flex; flex-wrap: wrap; gap: 12px 36px; margin-top: 36px; }
.cx-links a { font-weight: 600; text-decoration: none; border-bottom: 3px solid var(--yellow); padding-bottom: 4px; }
.cx-links a:hover { color: var(--yellow-d); }

.cx-cta { position: relative; background: var(--yellow); color: var(--ink); padding: clamp(56px, 7vw, 92px) 0; overflow: hidden; }
.cx-cta::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 12px; background: repeating-linear-gradient(-45deg, var(--ink) 0 14px, var(--yellow) 14px 28px); }
.cx-cta-inner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 32px; }
.cx-cta h2 { font-size: clamp(34px, 5vw, 60px); font-weight: 800; margin-bottom: 12px; }
.cx-cta p { margin: 0; font-size: 18px; }
.cx-cta .cx-kicker { color: var(--ink); }
.cx-cta .cx-kicker::before { background: var(--ink); }
.cx-cta .cx-btn-primary { background: var(--ink); color: #fff; }
.cx-cta .cx-btn-primary:hover { background: #fff; color: var(--ink); }
.cx-cta .cx-btn-line { color: var(--ink); border-color: var(--ink); }
.cx-cta .cx-btn-line:hover { background: var(--ink); color: var(--yellow); border-color: var(--ink); }

@media (max-width: 1040px) {
  .cx-catbar .cx-wrap { grid-template-columns: repeat(3, 1fr); }
  .cx-catbar a:nth-child(3n + 1) { border-left: 0; }
  .cx-catbar a:nth-child(n + 4) { border-top: 1px solid var(--line-d); }
}
@media (max-width: 820px) {
  .cx-play { grid-template-columns: 1fr; }
  .cx-play.rev .cx-pmedia { order: 0; }
}
@media (max-width: 600px) {
  .cx-hero-sm { padding: 110px 0 72px; }
  .cx-catbar .cx-wrap { grid-template-columns: 1fr 1fr; }
  .cx-catbar a:nth-child(3n + 1) { border-left: 1px solid var(--line-d); }
  .cx-catbar a:nth-child(odd) { border-left: 0; }
  .cx-catbar a:nth-child(n + 3) { border-top: 1px solid var(--line-d); }
  .cx-plist { grid-template-columns: 1fr; }
  .cx-pnum { right: 8px; }
}

/* ---------- Projects page additions ---------- */
.cx-proj-grid.latest { grid-template-columns: repeat(2, 1fr); }
.cx-proj-grid.latest .cx-proj { min-height: 380px; }
.cx-ptags { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
.cx-ptag { font: 700 12px/1 var(--head); font-style: normal; letter-spacing: .14em; text-transform: uppercase; background: var(--yellow); color: var(--ink); padding: 6px 9px; }
.cx-tabs button b { margin-left: 8px; padding: 2px 7px; font: 800 12px/1.4 var(--head); letter-spacing: .04em; background: var(--ink); color: var(--yellow); }
.cx-client-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }
.cx-client-grid .cx-proj { min-height: 290px; }
@media (max-width: 600px) {
  .cx-proj-grid.latest { grid-template-columns: 1fr; }
  .cx-proj-grid.latest .cx-proj { min-height: 300px; }
}
/* ---------- Light / dark theme (switched by JS via data-cx-theme) ---------- */
.cx { transition: background-color .3s ease, color .3s ease; }
.cx[data-cx-theme="dark"] {
  --paper: #12161a; --concrete: #181d22; --text: #e8ebee; --muted: #9aa5b0;
  --card: #1c2228; --edge: #e8ebee; --line-l: rgba(255, 255, 255, .14); --line-f: #3b4650;
  --dbtn-bg: var(--yellow); --dbtn-fg: #111418;
  color-scheme: dark;
}
.cx[data-cx-theme="dark"] .cx-btn-dark:hover { background: #fff; color: #111418; }
.cx[data-cx-theme="dark"] .cx-chip[aria-pressed="true"] { background: var(--yellow); border-color: var(--yellow); color: #111418; }
.cx[data-cx-theme="dark"] .cx-chip:hover { background: var(--steel-2); }
.cx[data-cx-theme="dark"] .cx-step:hover { box-shadow: 0 18px 40px -20px rgba(0, 0, 0, .7); }
.cx[data-cx-theme="dark"] .cx-form input::placeholder,
.cx[data-cx-theme="dark"] .cx-form textarea::placeholder { color: #6f7b86; }
.cx[data-cx-theme="dark"] .cx-brands .brand-list li { color: #77828d; }

  </style>

  <script>document.documentElement.classList.add('cx-js');</script>

  <main id="main" class="cx">

    <!-- PAGE HERO -->
    <section class="cx-hero cx-hero-sm">
      <div class="cx-hero-media">
        <img src="site/images/wilcon-ilocos.jpg" alt="Wilcon Depot Ilocos under construction at night">
      </div>
      <div class="cx-hero-shade" aria-hidden="true"></div>
      <div class="cx-blueprint" aria-hidden="true"></div>
      <div class="cx-wrap cx-hero-grid one">
        <div class="cx-hero-copy">
          <p class="cx-tag"><span class="cx-dot"></span> Our portfolio</p>
          <h1>Past <em>projects.</em></h1>
          <p class="cx-lede">Browse our portfolio of completed projects across hospitals, malls, commercial buildings, and more throughout the Philippines.</p>
          <div class="cx-actions">
            <a class="cx-btn cx-btn-primary" href="#latest">Latest projects</a>
            <a class="cx-btn cx-btn-line" href="#clients">Previous clients</a>
          </div>
        </div>
      </div>
    </section>

    <!-- HAZARD MARQUEE -->
    <div class="cx-strip" aria-hidden="true">
      <div class="cx-strip-track">
        <span>Design</span><span>Build</span><span>Supply</span><span>Install</span><span>Maintain</span>
        <span>Design</span><span>Build</span><span>Supply</span><span>Install</span><span>Maintain</span>
        <span>Design</span><span>Build</span><span>Supply</span><span>Install</span><span>Maintain</span>
        <span>Design</span><span>Build</span><span>Supply</span><span>Install</span><span>Maintain</span>
      </div>
    </div>

    <!-- STATS -->
    <section class="cx-stats" aria-label="Portfolio highlights">
      <div class="cx-wrap cx-stats-grid">
        <article class="cx-reveal">
          <strong data-count="<?= count($latest) ?>"><?= count($latest) ?></strong>
          <span>Latest projects</span>
        </article>
        <article class="cx-reveal">
          <strong data-count="<?= $clientCount ?>"><?= $clientCount ?></strong>
          <span>Clients featured</span>
        </article>
        <article class="cx-reveal">
          <strong data-count="<?= count($groups) ?>"><?= count($groups) ?></strong>
          <span>Sectors served</span>
        </article>
        <article class="cx-reveal">
          <strong data-count="35" data-suffix="+">35+</strong>
          <span>Years in service</span>
        </article>
      </div>
    </section>

    <!-- LATEST PROJECTS -->
    <section class="cx-sec" id="latest">
      <div class="cx-wrap">
        <div class="cx-head cx-reveal">
          <p class="cx-kicker">Most recent</p>
          <h2>Latest projects</h2>
          <p>Recent Wilcon Depot builds where our team delivered civil, MEP, and air-conditioning works.</p>
        </div>
        <div class="cx-proj-grid latest">
          <?php foreach ($latest as $i => $project): ?>
            <figure class="cx-proj cx-reveal" style="--d: <?= number_format(($i % 2) * 0.08, 2) ?>s">
              <img src="<?= $h($project['img']) ?>" alt="<?= $h($project['title']) ?>" loading="lazy">
              <figcaption>
                <div class="cx-ptags">
                  <?php foreach ($project['services'] as $service): ?>
                    <i class="cx-ptag"><?= $h($service) ?></i>
                  <?php endforeach; ?>
                </div>
                <span><?= $h($project['title']) ?></span>
              </figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- PREVIOUS CLIENTS -->
    <section class="cx-sec cx-sec-concrete" id="clients">
      <div class="cx-wrap">
        <div class="cx-head cx-reveal">
          <p class="cx-kicker">Who we’ve worked with</p>
          <h2>Previous clients</h2>
          <p>Filter by sector to see the facilities we have built, fitted out, and maintained.</p>
        </div>

        <div class="cx-tabs cx-reveal" role="tablist" aria-label="Filter clients by sector" data-filter-group="clients">
          <?php foreach ($groups as $id => $group): ?>
            <button type="button" role="tab" class="<?= $id === $firstGroup ? 'is-on' : '' ?>" aria-selected="<?= $id === $firstGroup ? 'true' : 'false' ?>" data-filter="<?= $h($id) ?>">
              <?= $h($group['label']) ?> <b><?= count($group['clients']) ?></b>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="cx-client-grid" data-filter-target="clients">
          <?php foreach ($groups as $id => $group): foreach ($group['clients'] as $client): ?>
            <figure class="cx-proj<?= $id === $firstGroup ? ' cx-reveal' : ' cx-hide' ?>" data-tags="<?= $h($id) ?>">
              <img src="<?= $h($client['img']) ?>" alt="<?= $h($client['name']) ?>" loading="lazy">
              <figcaption>
                <small><?= $h($group['label']) ?></small>
                <span><?= $h($client['name']) ?></span>
              </figcaption>
            </figure>
          <?php endforeach; endforeach; ?>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="cx-cta">
      <div class="cx-wrap cx-cta-inner cx-reveal">
        <div>
          <p class="cx-kicker">Start a project</p>
          <h2>Want to work with us?</h2>
          <p>Let’s discuss your next project — site, scope, and timeline.</p>
        </div>
        <div class="cx-actions">
          <a class="cx-btn cx-btn-primary" href="index.php#contact">Request a project quote</a>
          <a class="cx-btn cx-btn-line" href="contact.php">Contact us</a>
        </div>
      </div>
    </section>
  </main>

  <!-- Mobile quick-action bar -->
  <div class="cx-mobilebar" aria-label="Quick actions">
    <a href="tel:+63344351573">Call</a>
    <a class="go" href="index.php#contact">Request a quote</a>
  </div>

  <script>
/* Warlen landing page enhancements. Everything degrades gracefully if this file fails to load. */
(function () {
  'use strict';

  /* 0. Light / dark: follow whatever the site's own theme toggle does */
  var cxRoot = document.querySelector('.cx');
  function themeFromEl(el) {
    if (!el) return null;
    var names = ['data-theme', 'data-bs-theme', 'data-color-scheme', 'data-mode'];
    for (var i = 0; i < names.length; i++) {
      var v = (el.getAttribute(names[i]) || '').toLowerCase();
      if (v.indexOf('dark') !== -1) return 'dark';
      if (v.indexOf('light') !== -1) return 'light';
    }
    var c = ' ' + String(typeof el.className === 'string' ? el.className : '').toLowerCase() + ' ';
    if (/(^|[\s_-])dark([\s_-]|$)/.test(c)) return 'dark';
    if (/(^|[\s_-])light([\s_-]|$)/.test(c)) return 'light';
    return null;
  }
  function luminance(css) {
    var m = css && css.match(/rgba?\(([^)]+)\)/);
    if (!m) return null;
    var p = m[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat);
    if (p.length > 3 && p[3] === 0) return null;
    return (0.2126 * p[0] + 0.7152 * p[1] + 0.0722 * p[2]) / 255;
  }
  function detectTheme() {
    var a = themeFromEl(document.documentElement), b = themeFromEl(document.body), t = null;
    if (a && b && a !== b) t = null; else t = a || b;
    if (!t) {
      var cs = getComputedStyle(document.documentElement).colorScheme;
      if (cs === 'dark' || cs === 'light') t = cs;
    }
    if (!t) {
      var l = luminance(getComputedStyle(document.body).backgroundColor);
      if (l === null) l = luminance(getComputedStyle(document.documentElement).backgroundColor);
      if (l !== null) t = l < 0.45 ? 'dark' : 'light';
    }
    if (!t) t = (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
    if (cxRoot) cxRoot.setAttribute('data-cx-theme', t);
  }
  detectTheme();
  if (window.MutationObserver) {
    var themeObs = new MutationObserver(detectTheme);
    var themeOpts = { attributes: true, attributeFilter: ['class', 'style', 'data-theme', 'data-bs-theme', 'data-color-scheme', 'data-mode'] };
    themeObs.observe(document.documentElement, themeOpts);
    if (document.body) themeObs.observe(document.body, themeOpts);
  }
  if (window.matchMedia) {
    var themeMq = matchMedia('(prefers-color-scheme: dark)');
    if (themeMq.addEventListener) themeMq.addEventListener('change', detectTheme); else if (themeMq.addListener) themeMq.addListener(detectTheme);
  }
  document.addEventListener('click', function () { setTimeout(detectTheme, 80); setTimeout(detectTheme, 450); });
  window.addEventListener('storage', detectTheme);
  window.addEventListener('load', detectTheme);

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 1. Scroll reveal */
  var reveals = document.querySelectorAll('.cx-reveal');
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* 2. Filter tabs (capabilities + projects) */
  document.querySelectorAll('[data-filter-group]').forEach(function (bar) {
    var target = document.querySelector('[data-filter-target="' + bar.getAttribute('data-filter-group') + '"]');
    if (!target) return;
    var items = target.children;
    bar.addEventListener('click', function (ev) {
      var btn = ev.target.closest('button[data-filter]');
      if (!btn) return;
      var f = btn.getAttribute('data-filter');
      bar.querySelectorAll('button').forEach(function (b) {
        var on = b === btn;
        b.classList.toggle('is-on', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      Array.prototype.forEach.call(items, function (el) {
        var tags = (el.getAttribute('data-tags') || '').split(/\s+/);
        var show = f === 'all' || tags.indexOf(f) !== -1;
        el.classList.toggle('cx-hide', !show);
        if (show) el.classList.add('in');
      });
      // keep the first visible project as the wide feature card
      if (target.classList.contains('cx-proj-grid')) {
        var first = true;
        Array.prototype.forEach.call(items, function (el) {
          if (el.classList.contains('cx-hide')) return;
          el.classList.toggle('cx-proj-wide', first && f === 'all' ? el === items[0] : first);
          first = false;
        });
      }
    });
  });

  /* 3. Brief builder chips -> service select + message */
  var chipsBox = document.getElementById('brief-chips');
  var select = document.getElementById('service-select');
  var message = document.getElementById('message-field');
  var form = document.getElementById('quote-form');

  function picked() {
    if (!chipsBox) return [];
    return Array.prototype.map.call(chipsBox.querySelectorAll('.cx-chip[aria-pressed="true"]'), function (c) {
      return c.getAttribute('data-chip');
    });
  }
  function hasOption(v) {
    return select && Array.prototype.some.call(select.options, function (o) { return o.value === v; });
  }
  if (chipsBox && select) {
    chipsBox.addEventListener('click', function (ev) {
      var chip = ev.target.closest('.cx-chip');
      if (!chip) return;
      chip.setAttribute('aria-pressed', chip.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
      var sel = picked();
      if (sel.length === 1 && hasOption(sel[0])) select.value = sel[0];
      else if (sel.length > 1 && hasOption('Full MEPF package')) select.value = 'Full MEPF package';
    });
  }
  if (form && message) {
    // Append the chosen scope to the message so nothing is lost, even with several services selected.
    form.addEventListener('submit', function () {
      var sel = picked();
      if (!sel.length) return;
      var line = 'Scope selected: ' + sel.join(', ');
      if (message.value.indexOf(line) === -1) message.value = line + '\n' + message.value;
    }, true);
  }

  /* 4. Phone field: digits only (matches the 09XXXXXXXXX format) */
  var phone = form && form.querySelector('input[name="phone"]');
  if (phone) {
    phone.addEventListener('input', function () { phone.value = phone.value.replace(/\D+/g, '').slice(0, 11); });
  }

  /* 5. Offset anchor jumps for a fixed header */
  document.querySelectorAll('.cx a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      var id = a.getAttribute('href');
      if (id.length < 2) return;
      var el = document.querySelector(id);
      if (!el) return;
      ev.preventDefault();
      var y = el.getBoundingClientRect().top + window.pageYOffset - 70;
      window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
      history.replaceState(null, '', id);
    });
  });
})();

  </script>

<?php require __DIR__ . '/site/includes/landing-footer.php'; ?>