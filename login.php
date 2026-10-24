<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$settings = null;
try {
    $settings = get_settings();
} catch (Throwable $e) {
    // Schema / DB may not be ready yet
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    // Allow badge shortcuts: 1620 / wisc-001620 → WISC-001620
    $normalizedLogin = normalize_staff_username($username);
    if ($normalizedLogin !== null) {
        $username = $normalizedLogin;
    }
    $password = (string) ($_POST['password'] ?? '');
    $ip = client_ip();

    $lockSeconds = login_lockout_remaining($username, $ip);
    if ($lockSeconds !== null) {
        $mins = (int) ceil($lockSeconds / 60);
        $error = 'Too many failed attempts. Try again in ' . $mins . ' minute' . ($mins === 1 ? '' : 's') . '.';
    } else {
        try {
            try {
                $stmt = db()->prepare(
                    'SELECT u.id, u.name, u.username, u.role, u.department_id, u.position, u.active, u.joined_on, u.must_change_password, u.password_hash, d.name AS department_name
                     FROM users u
                     LEFT JOIN departments d ON d.id = u.department_id
                     WHERE u.username = ? LIMIT 1'
                );
                $stmt->execute([$username]);
                $user = $stmt->fetch();
            } catch (Throwable $e) {
                try {
                    $stmt = db()->prepare(
                        'SELECT u.id, u.name, u.username, u.role, u.department_id, u.active, u.joined_on, u.password_hash, d.name AS department_name
                         FROM users u
                         LEFT JOIN departments d ON d.id = u.department_id
                         WHERE u.username = ? LIMIT 1'
                    );
                    $stmt->execute([$username]);
                    $user = $stmt->fetch();
                } catch (Throwable $e2) {
                    $stmt = db()->prepare(
                        'SELECT u.id, u.name, u.username, u.role, u.department_id, u.active, u.password_hash, d.name AS department_name
                         FROM users u
                         LEFT JOIN departments d ON d.id = u.department_id
                         WHERE u.username = ? LIMIT 1'
                    );
                    $stmt->execute([$username]);
                    $user = $stmt->fetch();
                }
            }

            if (!$user || !(int) $user['active'] || !password_verify($password, $user['password_hash'])) {
                record_login_attempt($username, $ip, false);
                $error = 'Invalid username or password.';
            } else {
                record_login_attempt($username, $ip, true);
                clear_login_failures($username, $ip);
                unset($user['password_hash']);
                if (!array_key_exists('must_change_password', $user)) {
                    $user['must_change_password'] = 0;
                }
                if (!array_key_exists('position', $user)) {
                    $user['position'] = '';
                }
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                if (!empty($user['must_change_password'])) {
                    redirect('change_password.php');
                }
                redirect('dashboard.php');
            }
        } catch (Throwable $e) {
            $error = 'Database connection failed. Please try again or contact the administrator.';
        }
    }
}

$appName = app_config()['app_name'];
$deadline = $settings ? advance_deadline_label($settings) : '8:00 AM';
$heroImg = base_url('img/login-bg.jpg');
$logoImg = base_url('img/LOGO.png');
?>
<!DOCTYPE html>
<html lang="en" data-base="<?= e(rtrim((string) (app_config()['base_path'] ?? ''), '/')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a1f44">
    <?= theme_head_script() ?>
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="DASW">
    <link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url('assets/icons/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(base_url('assets/icons/icon-192.png')) ?>">
    <title>Sign in · <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700;900&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
    <style>
        .login-page {
            --login-navy: #0a1f44;
            --login-navy-2: #1a3a6e;
            --login-orange: #e85d04;
            min-height: 100dvh;
            font-family: "Source Sans 3", ui-sans-serif, system-ui, sans-serif;
            background: hsl(var(--background));
            color: hsl(var(--foreground));
        }
        .login-shell {
            display: grid;
            min-height: 100dvh;
            grid-template-columns: 1fr;
        }
        @media (min-width: 960px) {
            .login-shell { grid-template-columns: 1.05fr 0.95fr; }
        }
        .login-brand {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            min-height: 38dvh;
            overflow: hidden;
            color: #fff;
            background: var(--login-navy);
        }
        @media (min-width: 960px) {
            .login-brand { min-height: 100dvh; justify-content: space-between; padding: 2.5rem; }
        }
        .login-brand-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scale(1.04);
            animation: login-ken 18s ease-in-out infinite alternate;
        }
        .login-brand-overlay {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(180deg, rgba(10, 31, 68, 0.55) 0%, rgba(10, 31, 68, 0.82) 45%, rgba(10, 31, 68, 0.96) 100%),
                linear-gradient(90deg, rgba(10, 31, 68, 0.65) 0%, transparent 60%);
        }
        .login-brand-grid {
            position: absolute;
            inset: 0;
            opacity: 0.1;
            background-image:
                linear-gradient(rgba(255,255,255,.18) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.18) 1px, transparent 1px);
            background-size: 48px 48px;
            pointer-events: none;
        }
        .login-brand-inner {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            padding: 1.5rem 1.25rem 1.75rem;
        }
        @media (min-width: 960px) {
            .login-brand-inner { padding: 0; max-width: 34rem; height: 100%; justify-content: space-between; }
        }
        .login-brand-top {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .login-brand-top img {
            width: 52px;
            height: 52px;
            border-radius: 0.5rem;
            background: rgba(255,255,255,.1);
            object-fit: contain;
            padding: 0.2rem;
        }
        .login-brand-top strong {
            display: block;
            font-family: Merriweather, Georgia, serif;
            font-size: 1.35rem;
            font-weight: 900;
            letter-spacing: -0.02em;
        }
        .login-brand-top span {
            display: block;
            margin-top: 0.1rem;
            font-size: 0.78rem;
            color: rgba(255,255,255,.72);
        }
        .login-eyebrow {
            margin: 0 0 0.65rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--login-orange);
        }
        .login-headline {
            margin: 0;
            font-family: Merriweather, Georgia, serif;
            font-size: clamp(1.55rem, 2.4vw, 2.25rem);
            font-weight: 900;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }
        .login-lede {
            margin: 0.85rem 0 0;
            max-width: 28rem;
            font-size: 0.98rem;
            line-height: 1.65;
            color: rgba(255,255,255,.82);
        }
        .login-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 1.15rem;
        }
        .login-pill {
            display: inline-flex;
            align-items: center;
            border: 1px solid rgba(255,255,255,.22);
            border-radius: 999px;
            padding: 0.28rem 0.7rem;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: rgba(255,255,255,.9);
            background: rgba(255,255,255,.08);
        }
        .login-deadline {
            margin-top: 1.15rem;
            display: inline-flex;
            align-items: baseline;
            gap: 0.45rem;
            border-left: 3px solid var(--login-orange);
            padding-left: 0.75rem;
            font-size: 0.88rem;
            color: rgba(255,255,255,.88);
        }
        .login-deadline strong {
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
        }
        .login-meta {
            margin: 1rem 0 0;
            font-size: 0.78rem;
            color: rgba(255,255,255,.55);
        }
        .login-accent {
            display: block;
            width: 2.5rem;
            height: 3px;
            margin-top: 1rem;
            border-radius: 999px;
            background: var(--login-orange);
        }
        .login-panel {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1.15rem 2rem;
            background:
                radial-gradient(ellipse 80% 50% at 100% 0%, hsl(25 95% 53% / 0.06), transparent 55%),
                radial-gradient(ellipse 60% 40% at 0% 100%, hsl(221 83% 33% / 0.06), transparent 50%),
                hsl(var(--background));
        }
        @media (min-width: 960px) {
            .login-panel { padding: 2.5rem; }
        }
        .login-card-wrap {
            width: 100%;
            max-width: 26rem;
            animation: login-rise 0.55s ease-out both;
        }
        .login-card {
            border: 1px solid hsl(var(--border));
            border-radius: var(--radius);
            background: hsl(var(--card));
            color: hsl(var(--card-foreground));
            box-shadow: 0 1px 2px rgb(0 0 0 / 0.04), 0 8px 24px rgb(10 31 68 / 0.06);
            padding: 1.5rem;
        }
        @media (min-width: 640px) {
            .login-card { padding: 1.75rem; }
        }
        .login-card-header {
            margin-bottom: 1.35rem;
        }
        .login-card-header h1 {
            margin: 0;
            font-family: Merriweather, Georgia, serif;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--login-navy);
        }
        .login-card-header p {
            margin: 0.4rem 0 0;
            font-size: 0.9rem;
            color: hsl(var(--muted-foreground));
        }
        .login-card .login-submit {
            width: 100%;
            background: var(--login-orange);
            color: #fff;
            border: none;
        }
        .login-card .login-submit:hover {
            background: #c44b00;
        }
        .login-footnote {
            margin-top: 1.15rem;
            font-size: 0.78rem;
            line-height: 1.5;
            color: hsl(var(--muted-foreground));
            text-align: center;
        }
        .login-links {
            margin-top: 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.875rem;
        }
        .login-links a {
            color: hsl(var(--muted-foreground));
            text-decoration: none;
        }
        .login-links a:hover {
            color: var(--login-navy);
            text-decoration: underline;
            text-underline-offset: 3px;
        }
        .login-copy {
            font-size: 0.75rem;
            color: hsl(var(--muted-foreground));
            text-align: center;
        }
        .login-theme-toggle {
            position: absolute;
            top: 1rem;
            right: 1rem;
        }
        .dark .login-card-header h1,
        .dark .login-links a:hover {
            color: hsl(var(--foreground));
        }
        .dark .login-card {
            box-shadow: 0 1px 2px rgb(0 0 0 / 0.3), 0 8px 24px rgb(0 0 0 / 0.35);
        }
        @keyframes login-rise {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes login-ken {
            from { transform: scale(1.04) translate3d(0, 0, 0); }
            to { transform: scale(1.1) translate3d(-1.5%, -1%, 0); }
        }
        @media (prefers-reduced-motion: reduce) {
            .login-brand-photo,
            .login-card-wrap { animation: none; }
        }
    </style>
</head>
<body class="login-page antialiased">
<div class="login-shell">
    <aside class="login-brand" aria-label="<?= e($appName) ?>">
        <img class="login-brand-photo" src="<?= e($heroImg) ?>" alt="" fetchpriority="high">
        <div class="login-brand-overlay" aria-hidden="true"></div>
        <div class="login-brand-grid" aria-hidden="true"></div>
        <div class="login-brand-inner">
            <div class="login-brand-top">
                <img src="<?= e($logoImg) ?>" alt="">
                <div>
                    <strong><?= e($appName) ?></strong>
                    <span>Daily Advance &amp; Scope of Work</span>
                </div>
            </div>
            <div>
                <p class="login-eyebrow">Warlen Industrial Sales Corporation</p>
                <h2 class="login-headline">Your daily advance.<br>Your attendance. One place.</h2>
                <p class="login-lede">Submit your Advance from 12:00 AM to <?= e($deadline) ?>, file your accomplishment from <?= e(dar_opens_label()) ?> to <?= e(dar_closes_label()) ?>, and log overtime the same evening.</p>
                <span class="login-accent" aria-hidden="true"></span>
                <div class="login-pill-row" aria-label="DASW modules">
                    <span class="login-pill">Advance</span>
                    <span class="login-pill">Accomplishment</span>
                    <span class="login-pill">Overtime</span>
                    <span class="login-pill">Attendance</span>
                </div>
                <p class="login-deadline">Today’s cut-off <strong><?= e($deadline) ?></strong></p>
                <p class="login-meta">Staff, HR &amp; Board portal · Warlen Industrial Sales Corp.</p>
            </div>
        </div>
    </aside>

    <main class="login-panel">
        <?= theme_toggle_button('login-theme-toggle') ?>
        <div class="login-card-wrap">
            <section class="login-card">
                <div class="login-card-header">
                    <h1>Sign in to <?= e($appName) ?></h1>
                    <p>Use your employee ID or username</p>
                </div>

                <?php $loginFlash = take_flash(); ?>
                <?php if ($error): ?>
                    <?= ui_alert('destructive', 'Access denied', '<p>' . e($error) . '</p>', 'mb-4') ?>
                <?php elseif ($loginFlash): ?>
                    <?= ui_alert(($loginFlash['type'] ?? '') === 'error' ? 'destructive' : 'info', '', '<p>' . e((string) ($loginFlash['message'] ?? '')) . '</p>', 'mb-4') ?>
                <?php endif; ?>

                <form method="post" action="<?= e(base_url('login.php')) ?>" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="<?= e(ui_label()) ?>" for="username">Username</label>
                        <input class="<?= e(ui_input()) ?>"
                               type="text"
                               name="username"
                               id="username"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="WISC-000000 or username">
                    </div>
                    <div>
                        <label class="<?= e(ui_label()) ?>" for="login_password">Password</label>
                        <?= ui_password_field('password', [
                            'id' => 'login_password',
                            'required' => true,
                            'autocomplete' => 'current-password',
                            'placeholder' => '••••••••',
                        ]) ?>
                    </div>
                    <button class="<?= e(ui_btn('primary')) ?> login-submit" type="submit">Sign in</button>
                </form>

                <p class="login-footnote">
                    Advance from 12:00 AM to <strong class="text-foreground"><?= e($deadline) ?></strong> = Present.
                    No Advance by then = Absent.
                </p>
            </section>

            <div class="login-links">
                <a href="<?= e(base_url('index.php')) ?>">← Back to website</a>
                <p class="login-copy">© Warlen Industrial Sales Corp. · <?= e($appName) ?></p>
            </div>
        </div>
    </main>
</div>
<script src="<?= e(base_url('assets/js/pwa.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/password-toggle.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/theme.js')) ?>"></script>
</body>
</html>
