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
    $password = trim((string) ($_POST['password'] ?? ''));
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
$heroVideo = base_url('img/login-bg.mp4');
$logoImg = base_url('img/LOGO.png');

$headlineLines = ['Your daily advance.', 'Your attendance.', 'One place.'];
$wordIndex = 0;
?>
<!DOCTYPE html>
<html lang="en" data-base="<?= e(rtrim((string) (app_config()['base_path'] ?? ''), '/')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#111418">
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
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@400;500;600;700&family=Oswald:wght@500;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
    <style>
        .login-page {
            --lg-navy: #111418;
            --lg-navy-2: #1a1f25;
            --lg-copper: #ffb300;      /* safety yellow (name kept for the markup) */
            --lg-copper-2: #ffc933;
            --lg-copper-d: #b87d00;    /* yellow for text on light backgrounds */
            --lg-paper: #f7f8f9;
            --lg-card: #ffffff;
            --lg-ink: #1c2128;
            --lg-muted: #5b6672;
            --lg-line: rgba(17, 20, 24, 0.16);
            --lg-field: #f7f8f9;
            --lg-grid: rgba(17, 20, 24, 0.05);
            --lg-shadow: 14px 14px 0 rgba(17, 20, 24, 0.08);
            --lg-head: "Barlow Condensed", "Oswald", "Arial Narrow", Impact, sans-serif;
            min-height: 100dvh;
            margin: 0;
            font-family: "Barlow", ui-sans-serif, system-ui, sans-serif;
            background: var(--lg-paper);
            color: var(--lg-ink);
        }
        .dark .login-page {
            --lg-paper: #12161a;
            --lg-card: #1c2228;
            --lg-ink: #e8ebee;
            --lg-muted: #9aa5b0;
            --lg-copper-d: #ffb300;
            --lg-line: rgba(255, 255, 255, 0.16);
            --lg-field: #12161a;
            --lg-grid: rgba(255, 255, 255, 0.035);
            --lg-shadow: 14px 14px 0 rgba(0, 0, 0, 0.35);
        }
        .login-shell {
            display: grid;
            min-height: 100dvh;
            grid-template-columns: 1fr;
        }
        @media (min-width: 960px) {
            .login-shell { grid-template-columns: 1.1fr 0.9fr; }
        }

        /* ---------- Brand panel ---------- */
        .login-brand {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            min-height: 46dvh;
            overflow: hidden;
            color: #fff;
            background: var(--lg-navy);
        }
        @media (min-width: 960px) {
            .login-brand { min-height: 100dvh; }
        }
        /* hazard stripe: bottom edge on mobile, right edge on desktop */
        .login-brand::after {
            content: "";
            position: absolute;
            z-index: 6;
            left: 0;
            right: 0;
            bottom: 0;
            height: 12px;
            background: repeating-linear-gradient(-45deg, #111418 0 14px, #ffb300 14px 28px);
            pointer-events: none;
        }
        @media (min-width: 960px) {
            .login-brand::after { left: auto; top: 0; width: 12px; height: auto; }
        }
        .login-brand-photo,
        .login-brand-video {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .login-brand-photo {
            transform: scale(1.08);
            animation: lg-kenburns 22s ease-out forwards;
        }
        .login-brand-video {
            z-index: 0;
            transform: scale(1.04);
            pointer-events: none;
        }
        .login-brand.has-video .login-brand-photo {
            animation: none;
        }
        .login-brand-overlay {
            position: absolute;
            inset: 0;
            z-index: 1;
            background:
                linear-gradient(100deg, rgba(10, 12, 15, 0.92) 12%, rgba(10, 12, 15, 0.62) 60%, rgba(10, 12, 15, 0.45)),
                linear-gradient(180deg, transparent 40%, rgba(10, 12, 15, 0.88));
        }
        .login-brand-grid {
            position: absolute;
            inset: 0;
            z-index: 1;
            background-image:
                linear-gradient(rgba(255, 179, 0, 0.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 179, 0, 0.07) 1px, transparent 1px);
            background-size: 56px 56px;
            mask-image: linear-gradient(180deg, transparent, #000 25%, #000 75%, transparent);
            pointer-events: none;
        }
        .login-brand-scan {
            position: absolute;
            left: 0;
            right: 0;
            top: -20%;
            height: 22%;
            z-index: 2;
            background: linear-gradient(180deg, transparent, rgba(255, 179, 0, 0.12), transparent);
            animation: lg-scan 5.5s linear infinite;
            pointer-events: none;
        }
        .login-brand-frame {
            position: absolute;
            inset: 24px;
            z-index: 3;
            pointer-events: none;
        }
        .login-brand-frame span {
            position: absolute;
            width: 44px;
            height: 44px;
            border: 5px solid var(--lg-copper);
        }
        .login-brand-frame span:nth-child(1) { top: 0; left: 0; border-right: 0; border-bottom: 0; }
        .login-brand-frame span:nth-child(2) { top: 0; right: 0; border-left: 0; border-bottom: 0; }
        .login-brand-frame span:nth-child(3) { bottom: 0; left: 0; border-right: 0; border-top: 0; }
        .login-brand-frame span:nth-child(4) { bottom: 0; right: 0; border-left: 0; border-top: 0; }
        .login-telemetry {
            position: absolute;
            top: 44px;
            right: 52px;
            z-index: 3;
            display: grid;
            gap: 6px;
            margin: 0;
            padding: 0;
            list-style: none;
            font-family: var(--lg-head);
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.2em;
            color: rgba(255, 255, 255, 0.72);
            text-align: right;
        }
        .login-telemetry .live { color: var(--lg-copper); }
        .login-telemetry .live::before {
            content: "";
            display: inline-block;
            width: 8px;
            height: 8px;
            margin-right: 8px;
            border-radius: 50%;
            background: var(--lg-copper);
            animation: lg-pulse 1.8s ease-out infinite;
        }
        .login-brand-inner {
            position: relative;
            z-index: 4;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            padding: 1.75rem 1.5rem 2.25rem;
        }
        @media (min-width: 960px) {
            .login-brand-inner {
                height: 100%;
                justify-content: space-between;
                padding: 3.25rem 3.75rem 3.5rem;
            }
        }
        .login-brand-top {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            color: #fff;
            text-decoration: none;
        }
        .login-brand-top img {
            width: 54px;
            height: 54px;
            object-fit: contain;
        }
        .login-brand-top strong {
            display: block;
            font-family: var(--lg-head);
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: 0.14em;
        }
        .login-brand-top span {
            display: block;
            margin-top: 4px;
            font-size: 0.76rem;
            color: rgba(255, 255, 255, 0.7);
        }
        .login-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin: 0 0 16px;
            font-family: var(--lg-head);
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--lg-copper);
        }
        .login-eyebrow::before {
            content: "";
            width: 36px;
            height: 4px;
            background: var(--lg-copper);
        }
        .login-headline {
            margin: 0;
            font-family: var(--lg-head);
            font-size: clamp(2.7rem, 5.6vw, 4.9rem);
            font-weight: 800;
            line-height: 1.02;
            letter-spacing: 0.01em;
            text-transform: uppercase;
        }
        .login-headline .line { display: block; }
        .login-headline .line:last-child { color: var(--lg-copper); }
        .login-headline .word {
            display: inline-block;
            overflow: hidden;
            vertical-align: bottom;
            padding-bottom: 0.06em;
        }
        .login-headline .word > span {
            display: inline-block;
            opacity: 0;
            transform: translateY(105%);
            animation: lg-rise 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            animation-delay: var(--d, 0.15s);
        }
        .lg-fade {
            opacity: 0;
            transform: translateY(24px);
            animation: lg-rise 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            animation-delay: var(--d, 0.2s);
        }
        .login-lede {
            max-width: 34rem;
            margin: 1.1rem 0 0;
            font-size: 1.05rem;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.84);
        }
        .login-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1.4rem;
        }
        .login-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 38px;
            padding: 0 14px 0 6px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 0;
            background: rgba(255, 255, 255, 0.05);
            font-family: var(--lg-head);
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            transition: border-color 0.25s, background 0.25s, transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .login-pill:hover {
            border-color: var(--lg-copper);
            background: rgba(255, 179, 0, 0.12);
            transform: translateY(-2px);
        }
        .login-pill span {
            display: inline-grid;
            place-items: center;
            width: 26px;
            height: 26px;
            border-radius: 0;
            background: var(--lg-copper);
            color: #111418;
            font-family: var(--lg-head);
            font-size: 0.85rem;
            font-weight: 800;
            letter-spacing: 0;
        }
        .login-deadline {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1.6rem;
            padding: 0.95rem 1.2rem;
            max-width: 27rem;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-left: 6px solid var(--lg-copper);
            border-radius: 0;
            background: rgba(10, 12, 15, 0.6);
            backdrop-filter: blur(6px);
        }
        .login-deadline small {
            display: block;
            font-family: var(--lg-head);
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.2em;
            white-space: nowrap;
            color: rgba(255, 255, 255, 0.62);
        }
        .login-deadline strong {
            display: block;
            font-family: var(--lg-head);
            font-size: 2.1rem;
            font-weight: 800;
            line-height: 1.05;
            color: var(--lg-copper);
        }
        .login-deadline p {
            margin: 0;
            font-size: 0.85rem;
            line-height: 1.45;
            color: rgba(255, 255, 255, 0.78);
        }

        /* ---------- Form panel ---------- */
        .login-panel {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem 2.5rem;
            background-color: var(--lg-paper);
            background-image:
                linear-gradient(var(--lg-grid) 1px, transparent 1px),
                linear-gradient(90deg, var(--lg-grid) 1px, transparent 1px);
            background-size: 48px 48px, 48px 48px;
        }
        @media (min-width: 960px) {
            .login-panel { padding: 3rem; }
        }
        .login-theme-toggle {
            position: absolute;
            top: 1.25rem;
            right: 1.25rem;
            width: 44px !important;
            height: 44px !important;
            border-radius: 0 !important;
            border: 2px solid var(--lg-ink) !important;
            background: var(--lg-card) !important;
            color: var(--lg-ink) !important;
            transition: background 0.25s, color 0.25s, border-color 0.25s, transform 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .login-theme-toggle:hover {
            border-color: var(--lg-copper) !important;
            background: var(--lg-copper) !important;
            color: #111418 !important;
            transform: rotate(18deg);
        }
        .login-card-wrap {
            width: 100%;
            max-width: 27.5rem;
        }
        .login-card {
            position: relative;
            padding: 2.1rem 1.6rem 1.75rem;
            border: 1px solid var(--lg-line);
            border-top: 8px solid var(--lg-copper);
            border-radius: 0;
            background: var(--lg-card);
            color: var(--lg-ink);
            box-shadow: var(--lg-shadow);
        }
        @media (min-width: 640px) {
            .login-card { padding: 2.4rem 2.1rem 2.1rem; }
        }
        .login-card-header { margin-bottom: 1.6rem; }
        .login-card-header .login-eyebrow { margin-bottom: 12px; color: var(--lg-copper-d); }
        .login-card-header .login-eyebrow::before { background: var(--lg-copper); }
        .login-card-header h1 {
            margin: 0;
            font-family: var(--lg-head);
            font-size: 2.35rem;
            font-weight: 800;
            line-height: 1.02;
            letter-spacing: 0.01em;
            text-transform: uppercase;
            color: var(--lg-ink);
        }
        .login-card-header p {
            margin: 0.55rem 0 0;
            font-size: 0.98rem;
            color: var(--lg-muted);
        }
        .login-card-header .login-eyebrow { margin: 0 0 12px; font-size: 0.88rem; color: var(--lg-copper-d); }
        .login-card label {
            font-family: var(--lg-head);
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--lg-ink);
        }
        .login-card input[type="text"],
        .login-card input[type="password"] {
            height: 50px;
            margin-top: 0.45rem;
            padding-left: 14px;
            border: 2px solid var(--lg-line);
            border-radius: 0;
            background: var(--lg-field);
            color: var(--lg-ink);
            font-family: "Barlow", sans-serif;
            font-size: 1rem;
            letter-spacing: 0;
            text-transform: none;
            box-shadow: none;
            transition: border-color 0.25s, box-shadow 0.25s, background 0.25s;
        }
        .login-card .relative > input[type="password"],
        .login-card .relative > input[type="text"] { margin-top: 0; }
        .login-card .relative { margin-top: 0.45rem; }
        .login-card input:focus,
        .login-card input:focus-visible {
            outline: none;
            border-color: var(--lg-ink);
            background: var(--lg-card);
            box-shadow: 4px 4px 0 var(--lg-copper) !important;
        }
        .login-card .password-toggle { color: var(--lg-muted); }
        .login-card .password-toggle:hover { color: var(--lg-copper-d); }
        .login-submit {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            width: 100%;
            min-height: 54px;
            margin-top: 0.4rem;
            border: 0;
            border-radius: 0;
            background: var(--lg-copper);
            color: #111418;
            font: 800 1.1rem/1 var(--lg-head);
            letter-spacing: 0.16em;
            text-transform: uppercase;
            cursor: pointer;
            overflow: hidden;
            isolation: isolate;
            clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 14px, 100% 100%, 14px 100%, 0 calc(100% - 14px));
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), background 0.25s;
        }
        .login-submit::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(110deg, transparent 20%, rgba(255, 255, 255, 0.5) 50%, transparent 80%);
            transform: translateX(-130%);
            transition: transform 0.7s ease;
        }
        .login-submit:hover { background: var(--lg-copper-2); transform: translateY(-2px); }
        .login-submit:hover::after { transform: translateX(130%); }
        .login-submit:disabled { opacity: 0.75; cursor: progress; transform: none; }
        .login-submit svg { width: 20px; height: 20px; transition: transform 0.3s; }
        .login-submit:hover svg { transform: translateX(4px); }
        .login-footnote {
            display: flex;
            gap: 0.7rem;
            margin: 1.35rem 0 0;
            padding: 0.85rem 1rem;
            border-left: 4px solid var(--lg-copper);
            border-radius: 0;
            background: rgba(255, 179, 0, 0.12);
            font-size: 0.86rem;
            line-height: 1.5;
            color: var(--lg-muted);
        }
        .login-footnote strong { color: var(--lg-ink); }
        .login-footnote::before {
            content: "";
            flex: 0 0 9px;
            height: 9px;
            margin-top: 0.4rem;
            background: var(--lg-copper);
            transform: rotate(45deg);
        }
        .login-links {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.6rem 1rem;
            margin-top: 1.4rem;
            font-size: 0.88rem;
        }
        .login-links a {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-family: var(--lg-head);
            font-size: 0.98rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--lg-muted);
            text-decoration: none;
            transition: color 0.2s;
        }
        .login-links a:hover { color: var(--lg-copper-d); }
        .login-copy {
            margin: 0;
            font-size: 0.78rem;
            color: var(--lg-muted);
        }
        .login-card-wrap > * {
            opacity: 0;
            transform: translateY(24px);
            animation: lg-rise 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .login-card-wrap > :nth-child(2) { animation-delay: 0.15s; }

        @media (max-width: 959px) {
            .login-panel { padding-top: 4.75rem; }
            .login-brand-overlay {
                background:
                    linear-gradient(180deg, rgba(10, 12, 15, 0.6), rgba(10, 12, 15, 0.93) 55%);
            }
            .login-telemetry { top: 24px; right: 24px; font-size: 0.74rem; }
            .login-brand-frame { inset: 14px; }
            .login-brand-frame span { width: 28px; height: 28px; border-width: 4px; }
            .login-brand-inner > div:last-child .login-pill-row,
            .login-lede { display: none; }
        }
        @media (max-width: 520px) {
            .login-telemetry { display: none; }
            .login-deadline { margin-top: 1.1rem; }
        }

        @keyframes lg-kenburns { to { transform: scale(1.2) translate(-2.4%, -1.6%); } }
        @keyframes lg-scan { to { top: 110%; } }
        @keyframes lg-rise { to { opacity: 1; transform: none; } }
        @keyframes lg-pulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 179, 0, 0.7); }
            70% { box-shadow: 0 0 0 8px rgba(255, 179, 0, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 179, 0, 0); }
        }
        @media (prefers-reduced-motion: reduce) {
            .login-page *,
            .login-page *::before,
            .login-page *::after { animation: none !important; transition: none !important; }
            .login-headline .word > span,
            .lg-fade,
            .login-card-wrap > * { opacity: 1; transform: none; }
            .login-brand-photo { transform: none; }
            .login-brand-video { display: none; }
        }
    </style>
</head>
<body class="login-page antialiased">
<div class="login-shell">
    <aside class="login-brand has-video" aria-label="<?= e($appName) ?>">
        <img class="login-brand-photo" src="<?= e($heroImg) ?>" alt="" fetchpriority="high">
        <video
            class="login-brand-video"
            autoplay
            muted
            loop
            playsinline
            preload="metadata"
            poster="<?= e($heroImg) ?>"
            aria-hidden="true"
        >
            <source src="<?= e($heroVideo) ?>" type="video/mp4">
        </video>
        <div class="login-brand-overlay" aria-hidden="true"></div>
        <div class="login-brand-grid" aria-hidden="true"></div>
        <div class="login-brand-scan" aria-hidden="true"></div>
        <div class="login-brand-frame" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <ul class="login-telemetry" aria-hidden="true">
            <li>HQ · BACOLOD</li>
            <li>PHT <span data-clock>--:--:--</span></li>
            <li>CUT-OFF <?= e(strtoupper($deadline)) ?></li>
            <li class="live">SYS · ONLINE</li>
        </ul>
        <div class="login-brand-inner">
            <a class="login-brand-top lg-fade" style="--d: 0.05s" href="<?= e(base_url('index.php')) ?>">
                <img src="<?= e($logoImg) ?>" alt="">
                <span>
                    <strong><?= e($appName) ?></strong>
                    <span>Daily Advance &amp; Scope of Work</span>
                </span>
            </a>
            <div>
                <p class="login-eyebrow lg-fade" style="--d: 0.1s">Warlen Industrial Sales Corporation</p>
                <h2 class="login-headline" aria-label="<?= e(implode(' ', $headlineLines)) ?>">
                    <?php foreach ($headlineLines as $line): ?>
                        <span class="line" aria-hidden="true">
                            <?php foreach (explode(' ', $line) as $word): ?>
                                <span class="word"><span style="--d: <?= number_format(0.2 + $wordIndex++ * 0.07, 2) ?>s"><?= e($word) ?></span></span>
                            <?php endforeach; ?>
                        </span>
                    <?php endforeach; ?>
                </h2>
                <p class="login-lede lg-fade" style="--d: 0.75s">Submit your Advance from 12:00 AM to <?= e($deadline) ?>, file your accomplishment from <?= e(dar_opens_label()) ?> to <?= e(dar_closes_label()) ?>, and log overtime the same evening.</p>
                <div class="login-pill-row lg-fade" style="--d: 0.9s" aria-label="DASW modules">
                    <span class="login-pill"><span>01</span>Advance</span>
                    <span class="login-pill"><span>02</span>Accomplishment</span>
                    <span class="login-pill"><span>03</span>Overtime</span>
                    <span class="login-pill"><span>04</span>Attendance</span>
                </div>
                <div class="login-deadline lg-fade" style="--d: 1s">
                    <div>
                        <small>TODAY’S CUT-OFF</small>
                        <strong><?= e($deadline) ?></strong>
                    </div>
                    <p>Staff, HR &amp; Board portal · Warlen Industrial Sales Corp.</p>
                </div>
            </div>
        </div>
    </aside>

    <main class="login-panel">
        <?= theme_toggle_button('login-theme-toggle') ?>
        <div class="login-card-wrap">
            <section class="login-card">
                <div class="login-card-header">
                    <p class="login-eyebrow">Employee portal</p>
                    <h1>Sign in to <?= e($appName) ?></h1>
                    <p>Use your employee ID or username</p>
                </div>

                <?php $loginFlash = take_flash(); ?>
                <?php if ($error): ?>
                    <?= ui_alert('destructive', 'Access denied', '<p>' . e($error) . '</p>', 'mb-4') ?>
                <?php elseif ($loginFlash): ?>
                    <?= ui_alert(($loginFlash['type'] ?? '') === 'error' ? 'destructive' : 'info', '', '<p>' . e((string) ($loginFlash['message'] ?? '')) . '</p>', 'mb-4') ?>
                <?php endif; ?>

                <form method="post" action="<?= e(base_url('login.php')) ?>" class="space-y-4" data-login-form>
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
                    <button class="login-submit" type="submit">
                        Sign in
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="login-footnote">
                    <span>Advance from 12:00 AM to <strong><?= e($deadline) ?></strong> = Present. No Advance by then = Absent.</span>
                </p>
            </section>

            <div class="login-links">
                <a href="<?= e(base_url('index.php')) ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                    Back to website
                </a>
                <p class="login-copy">© Warlen Industrial Sales Corp. · <?= e($appName) ?></p>
            </div>
        </div>
    </main>
</div>
<script>
(function () {
    var clock = document.querySelector('[data-clock]');
    if (clock && window.Intl) {
        var fmt = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Manila', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        var tick = function () { clock.textContent = fmt.format(new Date()); };
        tick();
        setInterval(tick, 1000);
    }
    var form = document.querySelector('[data-login-form]');
    if (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('.login-submit');
            if (btn && form.checkValidity()) {
                btn.disabled = true;
                btn.firstChild.textContent = 'Signing in… ';
            }
        });
    }
})();
</script>
<script src="<?= e(base_url('assets/js/pwa.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/password-toggle.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/theme.js')) ?>"></script>
</body>
</html>