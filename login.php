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
$deadline = $settings ? substr((string) $settings['advance_deadline'], 0, 5) : '08:00';
?>
<!DOCTYPE html>
<html lang="en" data-base="<?= e(rtrim((string) (app_config()['base_path'] ?? ''), '/')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b1220">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="DASW">
    <link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url('assets/icons/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(base_url('assets/icons/icon-192.png')) ?>">
    <title>Access Portal · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
    <style>
        /* =========================================================
           ENGINEERING BLUEPRINT THEME — REAL CSS, NO ARBITRARY CLASSES
           ========================================================= */

        /* --- Base page background (DARK, guaranteed) --- */
        .page-bg {
            margin: 0;
            background-color: #0b1220 !important;
            color: #e2e8f0 !important;
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
        }

        /* --- Blueprint grid — MADE MORE VISIBLE (3x alpha) --- */
        .eng-grid {
            background-image:
                linear-gradient(rgba(56,189,248,0.22) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56,189,248,0.22) 1px, transparent 1px),
                linear-gradient(rgba(56,189,248,0.12) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56,189,248,0.12) 1px, transparent 1px);
            background-size: 80px 80px, 80px 80px, 16px 16px, 16px 16px;
        }

        /* --- Radial vignette lighting layer --- */
        .vignette-layer {
            background:
                radial-gradient(ellipse at top left, rgba(37,99,235,0.35), transparent 55%),
                radial-gradient(ellipse at bottom right, rgba(14,165,233,0.30), transparent 50%),
                radial-gradient(ellipse at center, rgba(249,115,22,0.12), transparent 70%);
        }

        /* --- Diagonal industrial accent stripes --- */
        .stripe-layer {
            position: absolute;
            left: -10%;
            top: 0;
            height: 140%;
            width: 60%;
            opacity: 0.10;
            background: repeating-linear-gradient(110deg, #38bdf8 0px, #38bdf8 2px, transparent 2px, transparent 80px);
        }

        /* --- Left brand panel dark gradient --- */
        .brand-panel-bg {
            background: linear-gradient(135deg, #0a0f1c 0%, #0d1526 50%, #0f1a2e 100%);
        }

        /* --- Brand ruler (left ticks) --- */
        .ruler-wrap {
            position: absolute;
            left: 8px;
            top: 0;
            height: 100%;
            width: 32px;
            opacity: 0.75;
        }
        .ruler-major {
            position: absolute;
            left: 0;
            width: 20px;
            height: 1px;
            background: #38bdf8;
        }
        .ruler-minor {
            position: absolute;
            left: 0;
            width: 12px;
            height: 1px;
            background: #7dd3fc;
        }

        /* --- Corner brackets — BIGGER, THICKER, BRIGHTER --- */
        .corner-brackets::before,
        .corner-brackets::after {
            content: '';
            position: absolute;
            width: 38px;
            height: 38px;
            border: 3px solid rgba(56,189,248,0.85);
            box-sizing: border-box;
        }
        .corner-brackets::before { top: -2px; left: -2px; border-right: none; border-bottom: none; }
        .corner-brackets::after  { bottom: -2px; right: -2px; border-left: none; border-top: none; }

        /* --- Logo badge frame (transparent bg) --- */
        .logo-badge {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            border: 2px solid rgba(56,189,248,0.55);
            background: transparent !important;
            padding: 4px;
            box-shadow:
                0 0 50px -10px rgba(56,189,248,0.70),
                inset 0 0 0 1px rgba(56,189,248,0.15);
        }

        /* --- Pill / status chip --- */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 9999px;
            border: 1px solid rgba(56,189,248,0.35);
            background: rgba(56,189,248,0.10);
            padding: 6px 14px;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #38bdf8;
            box-shadow: 0 0 12px rgba(56,189,248,0.95);
        }
        .status-dot-green {
            width: 10px;
            height: 10px;
            border-radius: 9999px;
            background: #34d399;
            box-shadow: 0 0 14px rgba(52,211,153,0.95);
        }

        /* --- Text sizes (explicit, no arbitrary classes) --- */
        .txt-xxs { font-size: 10px; line-height: 1.4; }
        .txt-xs  { font-size: 12px; line-height: 1.5; }
        .txt-sm  { font-size: 14px; line-height: 1.6; }
        .txt-md  { font-size: 16px; line-height: 1.6; }

        /* --- Tracking / uppercase helpers --- */
        .track-ultra { letter-spacing: 0.32em; }
        .track-wide  { letter-spacing: 0.18em; }
        .track-med   { letter-spacing: 0.10em; }
        .ucase { text-transform: uppercase; }

        /* --- Gradient text for hero title --- */
        .grad-text-cyan {
            background: linear-gradient(90deg, #7dd3fc 0%, #22d3ee 50%, #60a5fa 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .grad-text-orange {
            background: linear-gradient(90deg, #fdba74 0%, #fbbf24 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        /* --- 4 spec/feature cards --- */
        .spec-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border-radius: 12px;
            border: 1px solid rgba(71,85,105,0.85);
            background: rgba(15,23,42,0.95);
            padding: 16px;
        }
        .spec-icon {
            margin-top: 2px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
        }
        .spec-icon-sky    { background: rgba(56,189,248,0.15); color: #38bdf8; box-shadow: inset 0 0 0 1px rgba(56,189,248,0.35); }
        .spec-icon-orange { background: rgba(249,115,22,0.15); color: #fb923c; box-shadow: inset 0 0 0 1px rgba(249,115,22,0.35); }
        .spec-icon-emerald{ background: rgba(52,211,153,0.15); color: #34d399; box-shadow: inset 0 0 0 1px rgba(52,211,153,0.35); }
        .spec-icon-violet { background: rgba(167,139,250,0.15); color: #a78bfa; box-shadow: inset 0 0 0 1px rgba(167,139,250,0.35); }

        /* --- Policy / SOP card --- */
        .policy-card {
            position: relative;
            border-radius: 12px;
            border: 1px solid rgba(245,158,11,0.55);
            background:
                linear-gradient(135deg, rgba(245,158,11,0.14) 0%, rgba(249,115,22,0.08) 50%, transparent 100%),
                rgba(15,23,42,0.98);
            padding: 22px;
        }
        .policy-tag {
            position: absolute;
            top: 14px;
            right: 14px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 4px;
            background: rgba(245,158,11,0.22);
            padding: 4px 10px;
            box-shadow: inset 0 0 0 1px rgba(245,158,11,0.45);
        }
        .progress-track {
            display: flex;
            width: 100%;
            height: 8px;
            overflow: hidden;
            border-radius: 9999px;
            background: #1e293b;
        }
        .progress-open {
            width: 33.33%;
            height: 100%;
            background: linear-gradient(90deg, #0ea5e9 0%, #22d3ee 50%, #10b981 100%);
        }
        .progress-lock {
            flex: 1;
            height: 100%;
            background: linear-gradient(90deg, #f97316 0%, #f43f5e 100%);
            opacity: 0.85;
        }

        /* --- Steel login card --- */
        .steel-card {
            position: relative;
            overflow: hidden;
            border-radius: 20px;
            border: 1px solid rgba(71,85,105,0.95);
            background: linear-gradient(180deg, #0f172a 0%, #020617 100%);
            padding: 28px;
            box-shadow:
                0 30px 80px -20px rgba(0,0,0,0.90),
                inset 0 0 0 1px rgba(56,189,248,0.12);
            backdrop-filter: blur(10px);
        }
        @media (min-width: 640px) {
            .steel-card { padding: 36px; }
        }

        /* --- Status bar on card top --- */
        .card-status-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }
        .status-online {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mono-tag {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: #94a3b8;
        }

        /* --- Auth form labels + inputs --- */
        .steel-label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #cbd5e1 !important;
        }
        .steel-input-wrap { position: relative; }
        .steel-input {
            display: block;
            width: 100%;
            box-sizing: border-box;
            border-radius: 12px !important;
            border: 2px solid rgba(100,116,139,0.9) !important;
            background: #0b1324 !important;
            padding: 12px 14px !important;
            font-size: 15px !important;
            line-height: 1.5 !important;
            color: #f1f5f9 !important;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.04) !important;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .steel-input::placeholder { color: #64748b !important; opacity: 1; }
        .steel-input:focus {
            border-color: #38bdf8 !important;
            box-shadow:
                0 0 0 4px rgba(56,189,248,0.25),
                inset 0 1px 0 rgba(255,255,255,0.06) !important;
            outline: none !important;
        }
        .steel-input-has-suffix { padding-right: 78px !important; }
        .input-suffix-tag {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #94a3b8;
            pointer-events: none;
        }
        .input-eye-btn {
            position: absolute;
            top: 0; right: 0; bottom: 0;
            display: flex;
            align-items: center;
            padding: 0 14px;
            background: transparent;
            border: 0;
            cursor: pointer;
            color: #94a3b8;
        }
        .input-eye-btn:hover, .input-eye-btn:focus { color: #38bdf8; outline: none; }

        /* --- Eye icon (explicit sizing for dark theme) --- */
        .eye-icon, .eye-off-icon {
            width: 22px;
            height: 22px;
            display: block;
        }

        /* --- Error panel --- */
        .error-panel {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid rgba(244,63,94,0.55);
            background: rgba(244,63,94,0.14);
            padding: 12px 16px;
            margin-top: 18px;
        }
        .error-side {
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, #fb7185 0%, #e11d48 100%);
        }

        /* --- Authenticate button --- */
        .auth-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            overflow: hidden;
            border-radius: 12px;
            border: 0;
            padding: 14px 20px;
            min-height: 48px;
            font-size: 14px;
            font-weight: 900;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #ffffff;
            background: linear-gradient(90deg, #0284c7 0%, #0891b2 50%, #1d4ed8 100%);
            box-shadow: 0 10px 30px -10px rgba(14,165,233,0.75);
            cursor: pointer;
            transition: all 0.20s ease;
        }
        .auth-btn:hover {
            background: linear-gradient(90deg, #0ea5e9 0%, #06b6d4 50%, #2563eb 100%);
            box-shadow: 0 14px 40px -10px rgba(14,165,233,0.90);
            transform: translateY(-1px);
        }
        .auth-btn:active { transform: translateY(0) scale(0.98); }
        .auth-btn:focus {
            outline: none;
            box-shadow:
                0 10px 30px -10px rgba(14,165,233,0.75),
                0 0 0 3px #020617,
                0 0 0 5px #38bdf8;
        }
        .auth-btn-sweep {
            position: absolute;
            inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
            transition: transform 0.70s ease;
            pointer-events: none;
        }
        .auth-btn:hover .auth-btn-sweep { transform: translateX(100%); }

        /* --- Divider with label --- */
        .divider-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0;
        }
        .divider-line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, #475569, transparent);
        }
        .divider-label {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.35em;
            text-transform: uppercase;
            color: #64748b;
        }

        /* --- Layout helpers --- */
        .full-wrap {
            position: relative;
            min-height: 100vh;
            overflow: hidden;
        }
        .two-col {
            position: relative;
            display: grid;
            min-height: 100vh;
        }
        @media (min-width: 1024px) {
            .two-col { grid-template-columns: 1fr 1fr; }
        }
        .brand-panel {
            position: relative;
            display: none;
            overflow: hidden;
            padding: 40px;
            flex-direction: column;
            justify-content: space-between;
        }
        @media (min-width: 1024px) {
            .brand-panel { display: flex; }
        }
        @media (min-width: 1280px) {
            .brand-panel { padding: 56px; }
        }
        .auth-col {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 40px 16px;
        }
        @media (min-width: 640px) {
            .auth-col { padding: 40px 32px; }
        }
        .auth-inner {
            width: 100%;
            max-width: 460px;
            margin: 0 auto;
        }

        /* --- Mobile header --- */
        .mobile-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 32px;
        }
        @media (min-width: 1024px) {
            .mobile-header { display: none; }
        }
        .desktop-logo-row {
            display: none;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        @media (min-width: 1024px) {
            .desktop-logo-row { display: flex; }
        }

        /* --- Footer strip --- */
        .footer-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 24px;
            font-size: 11px;
            color: #64748b;
        }
        .spec-2col {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-top: 40px;
        }
        @media (min-width: 640px) {
            .spec-2col { grid-template-columns: 1fr 1fr; }
        }
        .hero-h1 {
            font-weight: 900;
            line-height: 1.02;
            letter-spacing: -0.01em;
            color: #f8fafc;
            font-size: 44px;
            max-width: 640px;
            margin-top: 20px;
        }
        @media (min-width: 1280px) {
            .hero-h1 { font-size: 60px; }
        }
        .brand-divider-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid rgba(71,85,105,0.7);
            padding-top: 16px;
            margin-top: 16px;
        }
    </style>
</head>
<body class="page-bg">

<div class="full-wrap">
    <!-- Base engineering grid background -->
    <div class="absolute inset-0 eng-grid"></div>
    <!-- Vignette lighting layer -->
    <div class="absolute inset-0 pointer-events-none vignette-layer"></div>
    <!-- Diagonal industrial accent stripes -->
    <div class="stripe-layer pointer-events-none"></div>

    <div class="two-col">

        <!-- ===============================================
             LEFT: Engineering blueprint brand panel
             =============================================== -->
        <aside class="brand-panel brand-panel-bg">
            <div class="absolute inset-0 pointer-events-none eng-grid"></div>
            <!-- Vertical technical ruler ticks -->
            <div class="ruler-wrap pointer-events-none">
                <div style="position:relative;width:100%;height:100%;">
                    <?php for ($i = 0; $i < 30; $i++): ?>
                        <div class="ruler-minor" style="top: <?= ($i * 3.33) ?>%"></div>
                        <div class="ruler-major" style="top: <?= ($i * 3.33 + 1.66) ?>%"></div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="relative">
                <!-- Logo + company tag row -->
                <div style="display:flex;align-items:center;gap:18px;">
                    <div class="logo-badge corner-brackets" style="padding:0;background:transparent !important;">
                        <img src="<?= e(base_url('img/LOGO.png')) ?>"
                             alt="Warlen Industrial Sales Corporation"
                             style="height:104px;width:104px;object-fit:contain;display:block;border-radius:9999px;background:transparent !important;">
                    </div>
                    <div>
                        <p class="txt-xs ucase track-wide" style="color:rgba(56,189,248,0.98);font-weight:900;">WARLEN INDUSTRIAL SALES CORP.</p>
                        <p class="txt-xs" style="color:#fbbf24;font-weight:700;margin-top:4px;letter-spacing:0.05em;text-transform:uppercase;">General Engineering and Specialty Contractor</p>
                    </div>
                </div>

                <!-- Hero title block -->
                <div style="margin-top:56px;">
                    <div class="status-pill">
                        <span class="status-dot"></span>
                        <span class="txt-xxs ucase track-ultra" style="color:#7dd3fc;font-weight:800;">Secure Access Point · <?= e($appName) ?></span>
                    </div>
                    <h1 class="hero-h1">
                        Daily <span class="grad-text-cyan">Advance</span><br>
                        Scope of <span class="grad-text-orange">Work</span>
                    </h1>
                    <p class="txt-md" style="color:#94a3b8;max-width:520px;margin-top:20px;line-height:1.65;">
                        Precision-engineered workforce reporting for <span style="color:#cbd5e1;font-weight:600;">Warlen Industrial Sales Corporation</span> — track attendance, plan daily scope, and reconcile executed work across the engineering floor.
                    </p>
                </div>

                <!-- 4 spec / feature cards -->
                <div class="spec-2col">
                    <div class="spec-card">
                        <div class="spec-icon spec-icon-sky">
                            <svg style="width:18px;height:18px;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div style="min-width:0;">
                            <p class="txt-xs ucase track-med" style="color:#e2e8f0;font-weight:700;">Deadline Locked</p>
                            <p class="txt-xs" style="color:#94a3b8;margin-top:2px;">Attendance tied to <span style="color:#7dd3fc;font-weight:700;"><?= e($deadline) ?></span> submission</p>
                        </div>
                    </div>
                    <div class="spec-card">
                        <div class="spec-icon spec-icon-orange">
                            <svg style="width:18px;height:18px;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </div>
                        <div style="min-width:0;">
                            <p class="txt-xs ucase track-med" style="color:#e2e8f0;font-weight:700;">Plan ↔ Execute</p>
                            <p class="txt-xs" style="color:#94a3b8;margin-top:2px;">Advance vs Daily SOW side-by-side match</p>
                        </div>
                    </div>
                    <div class="spec-card">
                        <div class="spec-icon spec-icon-emerald">
                            <svg style="width:18px;height:18px;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div style="min-width:0;">
                            <p class="txt-xs ucase track-med" style="color:#e2e8f0;font-weight:700;">Compliance Audit</p>
                            <p class="txt-xs" style="color:#94a3b8;margin-top:2px;">Weekly &amp; monthly engineering reports</p>
                        </div>
                    </div>
                    <div class="spec-card">
                        <div class="spec-icon spec-icon-violet">
                            <svg style="width:18px;height:18px;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"/></svg>
                        </div>
                        <div style="min-width:0;">
                            <p class="txt-xs ucase track-med" style="color:#e2e8f0;font-weight:700;">Hardened Access</p>
                            <p class="txt-xs" style="color:#94a3b8;margin-top:2px;">CSRF, rate-limited auth, PWA-ready</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom: Policy plate + company footer -->
            <div class="relative" style="margin-top:24px;">
                <div class="policy-card corner-brackets">
                    <div class="policy-tag">
                        <span style="font-weight:900;">⚠</span>
                        <span class="txt-xxs ucase track-ultra" style="color:#fde68a;font-weight:900;">SOP Notice</span>
                    </div>
                    <p class="txt-xxs ucase track-ultra" style="color:#fcd34d;font-weight:900;">Attendance Enforcement Protocol</p>
                    <p class="txt-sm" style="color:#cbd5e1;margin-top:12px;line-height:1.65;">
                        Advance submitted <strong style="color:#7dd3fc;">before <?= e($deadline) ?></strong> = Present on the floor.
                        Miss the cut-off = marked <strong style="color:#fda4af;">Absent</strong>, regardless of physical presence.
                    </p>
                    <div class="progress-track" style="margin-top:18px;">
                        <div class="progress-open"></div>
                        <div class="progress-lock"></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;margin-top:6px;">
                        <span class="txt-xxs ucase track-wide" style="color:#94a3b8;font-weight:800;">OPEN · submit now</span>
                        <span class="txt-xxs ucase track-wide" style="color:#94a3b8;font-weight:800;"><?= e($deadline) ?> · LOCK</span>
                    </div>
                </div>

                <div class="brand-divider-row">
                    <p class="txt-xs" style="color:#94a3b8;">
                        <span style="color:#cbd5e1;font-weight:700;">QF-HR-061</span> · Rev 02 · EFF 02/10/2025
                    </p>
                    <p class="txt-xs" style="color:#64748b;">© WARLEN · Engineering Systems</p>
                </div>
            </div>
        </aside>

        <!-- ===============================================
             RIGHT: Login auth column
             =============================================== -->
        <main class="auth-col">
            <!-- Mobile-only brand header -->
            <div class="mobile-header">
                <div class="logo-badge corner-brackets" style="padding:0;background:transparent !important;">
                    <img src="<?= e(base_url('img/LOGO.png')) ?>"
                         alt="Warlen Industrial Sales Corporation"
                         style="height:112px;width:112px;object-fit:contain;display:block;border-radius:9999px;background:transparent !important;">
                </div>
                <p class="txt-xs ucase track-ultra" style="color:#38bdf8;font-weight:800;margin-top:20px;"><?= e($appName) ?> · Secure Portal</p>
                <h1 style="font-size:24px;font-weight:900;color:#f8fafc;margin-top:8px;">Daily Advance Scope of Work</h1>
                <p class="txt-sm" style="color:#94a3b8;margin-top:8px;">Engineered attendance &amp; scope tracking · Deadline <span style="color:#7dd3fc;font-weight:700;"><?= e($deadline) ?></span></p>
            </div>

            <div class="auth-inner">
                <!-- ========= Steel login card ========= -->
                <section class="steel-card dark-eyes">
                    <div class="corner-brackets pointer-events-none"></div>

                    <!-- Top status bar -->
                    <div class="card-status-bar">
                        <div class="status-online">
                            <span class="status-dot-green"></span>
                            <span class="txt-xxs ucase track-wide" style="color:#6ee7b7;font-weight:800;">System Online</span>
                        </div>
                        <span class="mono-tag txt-xxs ucase" style="font-weight:700;">v1.8 · SEC</span>
                    </div>

                    <!-- Desktop-only logo row -->
                    <div class="desktop-logo-row">
                        <img src="<?= e(base_url('img/LOGO.png')) ?>"
                             alt="Warlen Industrial Sales Corporation"
                             style="height:84px;width:84px;object-fit:contain;display:block;border-radius:9999px;background:transparent !important;">
                    </div>

                    <div style="text-align:center;">
                        <p class="txt-xs ucase track-ultra" style="color:#38bdf8;font-weight:800;">Credential Authentication</p>
                        <h2 style="font-size:32px;font-weight:900;letter-spacing:-0.01em;color:#f8fafc;margin-top:8px;">Sign In</h2>
                        <p class="txt-sm" style="color:#94a3b8;margin-top:6px;">Manager and field-engineer access</p>
                    </div>

                    <!-- Error panel -->
                    <?php if ($error): ?>
                        <div class="error-panel">
                            <div class="error-side"></div>
                            <div style="display:flex;align-items:flex-start;gap:12px;padding-left:4px;">
                                <svg style="margin-top:2px;width:20px;height:20px;flex-shrink:0;color:#fb7185;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z"/></svg>
                                <div>
                                    <p class="txt-xs ucase track-wide" style="color:#fecaca;font-weight:800;">Access Denied</p>
                                    <p class="txt-sm" style="color:#fecdd3;margin-top:2px;word-break:break-word;"><?= e($error) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Form -->
                    <form method="post" action="<?= e(base_url('login.php')) ?>" style="margin-top:28px;display:flex;flex-direction:column;gap:20px;">
                        <?= csrf_field() ?>

                        <!-- Username -->
                        <div>
                            <label class="steel-label">
                                <span style="display:inline-flex;align-items:center;gap:6px;">
                                    <svg style="width:14px;height:14px;color:#38bdf8;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    Username
                                </span>
                            </label>
                            <div class="steel-input-wrap">
                                <input class="steel-input steel-input-has-suffix"
                                       type="text"
                                       name="username"
                                       required
                                       autofocus
                                       autocomplete="username"
                                       placeholder="Enter assigned ID">
                                <span class="input-suffix-tag">UID</span>
                            </div>
                        </div>

                        <!-- Password -->
                        <div>
                            <label class="steel-label">
                                <span style="display:inline-flex;align-items:center;gap:6px;">
                                    <svg style="width:14px;height:14px;color:#38bdf8;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    Access Key
                                </span>
                            </label>
                            <?php
                            $pid = 'login_password';
                            $eyeSvg = '<svg class="eye-icon" data-eye fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
                            $eyeOffSvg = '<svg class="eye-off-icon" data-eye-off style="display:none;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';
                            ?>
                            <div class="steel-input-wrap">
                                <input class="steel-input"
                                       type="password"
                                       name="password"
                                       id="<?= e($pid) ?>"
                                       required
                                       autocomplete="current-password"
                                       placeholder="••••••••••••"
                                       style="padding-right:56px !important;">
                                <button type="button"
                                        class="input-eye-btn password-toggle"
                                        data-target="<?= e($pid) ?>"
                                        aria-label="Show access key"
                                        tabindex="-1">
                                    <?= $eyeSvg . $eyeOffSvg ?>
                                </button>
                            </div>
                        </div>

                        <!-- Security note row -->
                        <div style="display:flex;align-items:center;justify-content:space-between;">
                            <div style="display:flex;align-items:center;gap:6px;">
                                <svg style="width:14px;height:14px;color:#34d399;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span class="txt-xs" style="color:#94a3b8;">End-to-end session encryption</span>
                            </div>
                        </div>

                        <!-- Submit button -->
                        <div>
                            <button class="auth-btn" type="submit">
                                <span class="auth-btn-sweep"></span>
                                <svg style="margin-right:10px;width:18px;height:18px;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                                Authenticate
                            </button>
                        </div>
                    </form>

                    <!-- Divider with label -->
                    <div class="divider-row">
                        <div class="divider-line"></div>
                        <span class="divider-label">Warlen IDP</span>
                        <div class="divider-line"></div>
                    </div>

                    <!-- Helper text -->
                    <p class="txt-xs" style="text-align:center;color:#94a3b8;line-height:1.6;">
                        Access issued by Engineering HR. Credentials not working?
                        <br><span style="color:#38bdf8;font-weight:700;">Contact your department head or floor manager.</span>
                    </p>
                </section>

                <!-- Footer strip -->
                <div class="footer-strip">
                    <span>© 2025 Warlen Industrial Sales Corp.</span>
                    <span style="display:inline-flex;align-items:center;gap:6px;">
                        <span style="width:6px;height:6px;border-radius:9999px;background:#0ea5e9;display:block;"></span>
                        Install as app · Chrome → <span style="font-weight:700;color:#94a3b8;">Install DASW</span>
                    </span>
                </div>
            </div>
        </main>

    </div>
</div>

<script src="<?= e(base_url('assets/js/pwa.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/password-toggle.js')) ?>"></script>
</body>
</html>
