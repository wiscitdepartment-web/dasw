<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/helpers.php';

// Reject POSTs without a valid CSRF token before any page logic runs.
csrf_protect();

try {
    $settings = get_settings();
    date_default_timezone_set($settings['timezone'] ?: 'Asia/Manila');
} catch (Throwable $e) {
    // Installer / first run before schema
}

function ui_panel(): string
{
    return 'rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-6 shadow-sm mb-4 sm:mb-5';
}

function ui_input(): string
{
    // text-base on mobile avoids iOS zoom on focus
    return 'mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base sm:text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-orange-200';
}

function ui_label(): string
{
    return 'block text-sm font-semibold text-slate-700';
}

/**
 * Password input with show/hide eye toggle.
 *
 * @param array{id?:string,required?:bool,minlength?:int,autocomplete?:string,placeholder?:string,value?:string} $opts
 */
function ui_password_field(string $name, array $opts = []): string
{
    static $seq = 0;
    $seq++;
    $id = (string) ($opts['id'] ?? ('pwd_' . $seq));
    $required = !empty($opts['required']) ? ' required' : '';
    $minlength = isset($opts['minlength']) ? ' minlength="' . (int) $opts['minlength'] . '"' : '';
    $autocomplete = e((string) ($opts['autocomplete'] ?? 'current-password'));
    $placeholder = isset($opts['placeholder']) ? ' placeholder="' . e((string) $opts['placeholder']) . '"' : '';
    $value = isset($opts['value']) ? ' value="' . e((string) $opts['value']) . '"' : '';
    $inputClass = e(str_replace('mt-1 ', '', ui_input()) . ' pr-12');

    $eye = '<svg data-eye class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
    $eyeOff = '<svg data-eye-off class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';

    return '<div class="relative mt-1">'
        . '<input class="' . $inputClass . '" type="password" name="' . e($name) . '" id="' . e($id) . '"'
        . $required . $minlength . $placeholder . $value
        . ' autocomplete="' . $autocomplete . '">'
        . '<button type="button" class="password-toggle absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-blue-800 focus:outline-none focus:text-blue-800"'
        . ' data-target="' . e($id) . '" aria-label="Show password" tabindex="-1">'
        . $eye . $eyeOff
        . '</button></div>';
}

function ui_btn(string $variant = 'primary'): string
{
    $base = 'inline-flex w-full sm:w-auto items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 min-h-[44px]';
    return match ($variant) {
        'secondary' => $base . ' border border-blue-200 bg-white text-blue-900 hover:bg-blue-50 focus:ring-blue-300',
        'danger' => $base . ' bg-rose-700 text-white hover:bg-rose-800 focus:ring-rose-300',
        'ghost' => $base . ' !w-auto border border-white/25 bg-transparent text-blue-50 hover:bg-white/10 focus:ring-orange-300',
        default => $base . ' bg-orange-600 text-white hover:bg-orange-700 focus:ring-orange-300',
    };
}

function ui_pill(string $variant, string $text): string
{
    $map = [
        'present' => 'bg-blue-100 text-blue-900',
        'submitted' => 'bg-orange-100 text-orange-900',
        'matched' => 'bg-blue-100 text-blue-900',
        'absent' => 'bg-rose-100 text-rose-800',
        'missing' => 'bg-rose-100 text-rose-800',
        'missing_actual' => 'bg-rose-100 text-rose-800',
        'due' => 'bg-orange-100 text-orange-900',
        'changed' => 'bg-orange-100 text-orange-900',
        'pending' => 'bg-orange-100 text-orange-900',
        'leave' => 'bg-violet-100 text-violet-800',
        'sick' => 'bg-amber-100 text-amber-900',
        'half_day' => 'bg-sky-100 text-sky-900',
        'no_advance' => 'bg-indigo-100 text-indigo-800',
        'noadv' => 'bg-indigo-100 text-indigo-800',
        'empty' => 'bg-slate-100 text-slate-600',
    ];
    $cls = $map[$variant] ?? 'bg-slate-100 text-slate-700';
    return '<span class="inline-flex max-w-full items-center rounded-full px-2.5 py-1 text-[11px] sm:text-xs font-bold uppercase tracking-wide ' . e($cls) . '">' . e($text) . '</span>';
}

function ui_th(): string
{
    return 'border border-slate-200 bg-blue-50 px-3 py-2 text-left text-xs font-bold uppercase tracking-wide text-blue-950';
}

function ui_td(): string
{
    return 'border border-slate-200 px-3 py-2 align-top text-sm text-slate-700';
}

function nav_svg(string $name): string
{
    $common = 'class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"';
    return match ($name) {
        'home' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3m10-11v10a1 1 0 01-1 1h-3m-4 0h4\"/></svg>",
        'advance' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4\"/></svg>",
        'sow' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z\"/></svg>",
        'late' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z\"/></svg>",
        'history' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z\"/><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M3 3v5h5\"/></svg>",
        'attendance' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z\"/></svg>",
        'compliance' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z\"/></svg>",
        'matches' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4\"/></svg>",
        'departments' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4\"/></svg>",
        'users' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z\"/></svg>",
        'settings' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z\"/><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M15 12a3 3 0 11-6 0 3 3 0 016 0z\"/></svg>",
        'password' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z\"/></svg>",
        'logout' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1\"/></svg>",
        default => "<svg $common><circle cx=\"12\" cy=\"12\" r=\"8\"/></svg>",
    };
}

/**
 * @return list<array{label:string,href:string,icon:string,badge?:int,match:string}>
 */
function nav_items_for_user(array $user): array
{
    $items = [
        ['label' => 'Home', 'href' => base_url('dashboard.php'), 'icon' => 'home', 'match' => 'dashboard.php'],
    ];

    if (($user['role'] ?? '') === 'staff') {
        $items[] = ['label' => 'Advance', 'href' => base_url('advance.php'), 'icon' => 'advance', 'match' => 'advance.php'];
        $items[] = ['label' => 'Daily SOW', 'href' => base_url('actual.php'), 'icon' => 'sow', 'match' => 'actual.php'];
        $items[] = ['label' => 'Late request', 'href' => base_url('late_request.php'), 'icon' => 'late', 'match' => 'late_request.php'];
        $items[] = ['label' => 'History', 'href' => base_url('history.php'), 'icon' => 'history', 'match' => 'history.php'];
        return $items;
    }

    $pendingLate = pending_late_request_count();
    $items[] = ['label' => 'Attendance', 'href' => base_url('manager/attendance.php'), 'icon' => 'attendance', 'match' => 'manager/attendance.php'];
    $items[] = ['label' => 'Compliance', 'href' => base_url('manager/compliance.php'), 'icon' => 'compliance', 'match' => 'manager/compliance.php'];
    $items[] = ['label' => 'Matches', 'href' => base_url('manager/matches.php'), 'icon' => 'matches', 'match' => 'manager/matches.php'];
    $items[] = [
        'label' => 'Late requests',
        'href' => base_url('manager/late_requests.php'),
        'icon' => 'late',
        'match' => 'manager/late_requests.php',
        'badge' => $pendingLate,
    ];
    $items[] = ['label' => 'Departments', 'href' => base_url('manager/departments.php'), 'icon' => 'departments', 'match' => 'manager/departments.php'];
    $items[] = ['label' => 'Users', 'href' => base_url('manager/users.php'), 'icon' => 'users', 'match' => 'manager/users.php'];
    $items[] = ['label' => 'Settings', 'href' => base_url('manager/settings.php'), 'icon' => 'settings', 'match' => 'manager/settings.php'];
    return $items;
}

function current_nav_path(): string
{
    $uri = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $base = rtrim((string) (app_config()['base_path'] ?? '/DASW'), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        return ltrim(substr($uri, strlen($base)), '/');
    }
    return ltrim($uri, '/');
}

function render_header(string $title, array $user = null): void
{
    $appName = app_config()['app_name'];
    $flash = take_flash();
    $GLOBALS['dasw_has_shell'] = $user !== null;
    $navItems = $user ? nav_items_for_user($user) : [];
    $currentPath = current_nav_path();
    ?>
<!DOCTYPE html>
<html lang="en" data-base="<?= e(rtrim((string) (app_config()['base_path'] ?? ''), '/')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1e3a8a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="DASW">
    <meta name="application-name" content="DASW">
    <meta name="description" content="Daily Advance Report, attendance, and Advance vs Daily SOW matching.">
    <link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url('assets/icons/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(base_url('assets/icons/icon-192.png')) ?>">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
    <style>
        #app-sidebar { transition: width .2s ease, transform .2s ease; }
        #app-shell { transition: padding-left .2s ease; }
        @media (min-width: 768px) {
            body.sidebar-collapsed #app-sidebar { width: 4.5rem; }
            body.sidebar-collapsed #app-shell { padding-left: 4.5rem; }
            body.sidebar-expanded #app-sidebar { width: 16rem; }
            body.sidebar-expanded #app-shell { padding-left: 16rem; }
            body.sidebar-collapsed .sidebar-label,
            body.sidebar-collapsed .sidebar-brand-text,
            body.sidebar-collapsed .sidebar-user-text { display: none; }
            body.sidebar-collapsed .sidebar-link { justify-content: center; padding-left: .75rem; padding-right: .75rem; }
            body.sidebar-collapsed .sidebar-badge { position: absolute; top: .35rem; right: .35rem; margin: 0; }
        }
        @media (max-width: 767px) {
            #app-shell { padding-left: 0 !important; }
            #app-sidebar {
                transform: translateX(-100%);
                width: 16rem !important;
            }
            body.sidebar-open #app-sidebar { transform: translateX(0); }
            body.sidebar-open #sidebar-backdrop { display: block; }
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-100 via-blue-50/50 to-orange-50/40 font-sans text-slate-800 antialiased<?= $user ? ' sidebar-expanded' : '' ?>">
<?php if ($user): ?>
<script>
(function () {
    try {
        var mode = localStorage.getItem('dasw-sidebar') || 'expanded';
        document.body.classList.remove('sidebar-expanded', 'sidebar-collapsed');
        document.body.classList.add(mode === 'collapsed' ? 'sidebar-collapsed' : 'sidebar-expanded');
    } catch (e) {}
})();
</script>
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-900/40 md:hidden" aria-hidden="true"></div>

<aside id="app-sidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-blue-950/40 bg-blue-950 text-blue-50 shadow-xl"
       aria-label="Main navigation">
    <div class="flex h-16 items-center gap-2 border-b border-white/10 px-3">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="flex min-w-0 items-center gap-2 overflow-hidden">
            <img src="<?= e(base_url('img/LOGO.png')) ?>"
                 alt="Warlen"
                 class="h-9 w-9 shrink-0 rounded-lg object-contain">
            <span class="sidebar-brand-text truncate text-base font-bold tracking-wide text-white"><?= e($appName) ?></span>
        </a>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-3">
        <?php foreach ($navItems as $item): ?>
            <?php
            $active = ($currentPath === $item['match']);
            $badge = (int) ($item['badge'] ?? 0);
            ?>
            <a href="<?= e($item['href']) ?>"
               title="<?= e($item['label']) ?>"
               class="sidebar-link relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                      <?= $active ? 'bg-orange-500 text-white shadow-sm' : 'text-blue-100/90 hover:bg-white/10 hover:text-white' ?>">
                <?= nav_svg($item['icon']) ?>
                <span class="sidebar-label truncate"><?= e($item['label']) ?></span>
                <?php if ($badge > 0): ?>
                    <span class="sidebar-badge ml-auto inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-orange-400 px-1.5 py-0.5 text-[10px] font-bold text-orange-950"><?= $badge ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="border-t border-white/10 p-2">
        <div class="sidebar-user-text mb-2 truncate px-2 text-xs text-blue-200/80" title="<?= e($user['name'] . ' · ' . ucfirst((string) $user['role'])) ?>">
            <?= e($user['name']) ?> · <?= e(ucfirst((string) $user['role'])) ?>
        </div>
        <a href="<?= e(base_url('change_password.php')) ?>"
           title="Change password"
           class="sidebar-link mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium <?= $currentPath === 'change_password.php' ? 'bg-orange-500 text-white shadow-sm' : 'text-blue-100/90 hover:bg-white/10 hover:text-white' ?>">
            <?= nav_svg('password') ?>
            <span class="sidebar-label">Password</span>
        </a>
        <a href="<?= e(base_url('logout.php')) ?>"
           title="Logout"
           class="sidebar-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-blue-100/90 hover:bg-white/10 hover:text-white">
            <?= nav_svg('logout') ?>
            <span class="sidebar-label">Logout</span>
        </a>
    </div>
</aside>

<div id="app-shell" class="flex min-h-screen flex-col">
    <header class="sticky top-0 z-30 border-b border-blue-950/20 bg-blue-950 text-blue-50 shadow-md">
        <div class="flex items-center gap-3 px-3 py-3 sm:px-4">
            <button type="button"
                    id="sidebar-toggle"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/20 text-white hover:bg-white/10"
                    aria-controls="app-sidebar"
                    aria-expanded="true"
                    aria-label="Toggle sidebar">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-semibold text-white sm:text-base"><?= e($title) ?></div>
                <div class="truncate text-xs text-blue-200/80 md:hidden"><?= e($appName) ?></div>
            </div>
            <span class="hidden max-w-[200px] truncate rounded-full bg-white/10 px-2.5 py-1 text-xs text-blue-50 sm:inline" title="<?= e($user['name'] . ' · ' . ucfirst((string) $user['role'])) ?>">
                <?= e($user['name']) ?>
            </span>
        </div>
    </header>

    <?php
    $reminders = active_reminders($user);
    if ($reminders):
    ?>
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-3 py-2 sm:px-4">
            <?php foreach ($reminders as $rem): ?>
                <?php
                $level = $rem['level'] ?? 'info';
                $box = match ($level) {
                    'urgent' => 'border-rose-300 bg-rose-50 text-rose-950',
                    'warn' => 'border-amber-300 bg-amber-50 text-amber-950',
                    default => 'border-sky-300 bg-sky-50 text-sky-950',
                };
                ?>
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3 py-2 text-sm <?= e($box) ?>">
                    <span class="font-medium"><?= e($rem['text']) ?></span>
                    <?php if (!empty($rem['href'])): ?>
                        <a class="inline-flex min-h-[36px] items-center font-semibold underline" href="<?= e($rem['href']) ?>">Open →</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <main class="mx-auto w-full max-w-6xl flex-1 px-3 py-4 sm:px-4 sm:py-8">
        <?php if ($flash): ?>
            <?php render_flash_modal($flash); ?>
        <?php endif; ?>
    <script>
    (function () {
        var btn = document.getElementById('sidebar-toggle');
        var backdrop = document.getElementById('sidebar-backdrop');
        if (!btn) return;

        function isMobile() {
            return window.matchMedia('(max-width: 767px)').matches;
        }

        function setDesktopMode(collapsed) {
            document.body.classList.toggle('sidebar-collapsed', collapsed);
            document.body.classList.toggle('sidebar-expanded', !collapsed);
            document.body.classList.remove('sidebar-open');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            try { localStorage.setItem('dasw-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
        }

        function setMobileOpen(open) {
            document.body.classList.toggle('sidebar-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (backdrop) backdrop.classList.toggle('hidden', !open);
        }

        // Init from storage (desktop)
        try {
            var saved = localStorage.getItem('dasw-sidebar') || 'expanded';
            if (!isMobile()) {
                setDesktopMode(saved === 'collapsed');
            } else {
                document.body.classList.add('sidebar-expanded');
                document.body.classList.remove('sidebar-collapsed');
                setMobileOpen(false);
            }
        } catch (e) {}

        btn.addEventListener('click', function () {
            if (isMobile()) {
                setMobileOpen(!document.body.classList.contains('sidebar-open'));
            } else {
                setDesktopMode(!document.body.classList.contains('sidebar-collapsed'));
            }
        });

        if (backdrop) {
            backdrop.addEventListener('click', function () { setMobileOpen(false); });
        }

        window.addEventListener('resize', function () {
            if (isMobile()) {
                document.body.classList.add('sidebar-expanded');
                document.body.classList.remove('sidebar-collapsed');
                setMobileOpen(false);
            } else {
                var saved = 'expanded';
                try { saved = localStorage.getItem('dasw-sidebar') || 'expanded'; } catch (e) {}
                setDesktopMode(saved === 'collapsed');
                if (backdrop) backdrop.classList.add('hidden');
            }
        });
    })();
    </script>
<?php else: ?>
<main class="mx-auto w-full max-w-6xl px-3 py-4 sm:px-4 sm:py-8">
    <?php if ($flash): ?>
        <?php render_flash_modal($flash); ?>
    <?php endif; ?>
<?php endif; ?>
<?php
}

function render_flash_modal(array $flash): void
{
    $type = $flash['type'] ?? 'info';
    $message = $flash['message'] ?? '';

    $styles = [
        'error' => [
            'icon_bg' => 'bg-rose-100',
            'icon_text' => 'text-rose-700',
            'title' => 'Notice',
            'btn' => 'bg-rose-700 hover:bg-rose-800 focus:ring-rose-300',
            'ring' => 'ring-rose-100',
        ],
        'success' => [
            'icon_bg' => 'bg-orange-100',
            'icon_text' => 'text-orange-700',
            'title' => 'Success',
            'btn' => 'bg-orange-600 hover:bg-orange-700 focus:ring-orange-300',
            'ring' => 'ring-orange-100',
        ],
        'info' => [
            'icon_bg' => 'bg-sky-100',
            'icon_text' => 'text-sky-700',
            'title' => 'Info',
            'btn' => 'bg-sky-700 hover:bg-sky-800 focus:ring-sky-300',
            'ring' => 'ring-sky-100',
        ],
    ];
    $s = $styles[$type] ?? $styles['info'];
    ?>
    <div id="flash-modal" class="fixed inset-0 z-[100] flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="flash-modal-title">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]" data-flash-close></div>
        <div class="relative w-full max-w-sm rounded-t-2xl bg-white shadow-2xl ring-1 sm:max-w-md sm:rounded-2xl <?= e($s['ring']) ?>">
            <button type="button" class="absolute right-3 top-3 rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600" data-flash-close aria-label="Close">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
            </button>
            <div class="px-6 pb-6 pt-8 text-center sm:px-8 sm:pb-8 sm:pt-10">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden"></div>
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full <?= e($s['icon_bg'] . ' ' . $s['icon_text']) ?>">
                    <?php if ($type === 'error'): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" /></svg>
                    <?php elseif ($type === 'success'): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <?php else: ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" /></svg>
                    <?php endif; ?>
                </div>
                <h2 id="flash-modal-title" class="mt-4 text-xl font-semibold text-slate-900"><?= e($s['title']) ?></h2>
                <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600"><?= e($message) ?></p>
                <div class="mt-6 flex justify-center">
                    <button type="button" class="inline-flex min-w-[120px] items-center justify-center rounded-xl px-8 py-2.5 text-sm font-semibold text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 <?= e($s['btn']) ?>" data-flash-close>OK</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var modal = document.getElementById('flash-modal');
            if (!modal) return;
            function closeModal() { modal.classList.add('hidden'); }
            modal.querySelectorAll('[data-flash-close]').forEach(function (el) { el.addEventListener('click', closeModal); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
        })();
    </script>
    <?php
}

function render_footer(): void
{
    ?>
</main>
<footer class="border-t border-slate-200/80 px-4 py-6 text-center text-xs text-slate-500 sm:text-sm">
    <p>Daily Advance &amp; Scope of Work · Attendance linked to Advance deadline</p>
    <button id="pwa-install-btn" type="button" class="hidden mt-3 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">
        Install DASW app
    </button>
    <p class="mt-2 text-[11px] text-slate-400 sm:text-xs">Tip: on phone use browser menu → <strong>Add to Home screen</strong> / Install app</p>
</footer>
<?php if (!empty($GLOBALS['dasw_has_shell'])): ?>
</div><!-- #app-shell -->
<?php endif; ?>
<script src="<?= e(base_url('assets/js/pwa.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/password-toggle.js')) ?>"></script>
</body>
</html>
<?php
}

/**
 * @param array{page:int,total:int,total_pages:int,from:int,to:int} $pager
 * @param array<string,scalar|null> $queryExtra query params to preserve (search, date, etc.)
 */
function render_pagination(string $path, array $pager, array $queryExtra = [], string $label = 'Pagination'): void
{
    $total = (int) $pager['total'];
    $page = (int) $pager['page'];
    $totalPages = (int) $pager['total_pages'];
    $from = (int) $pager['from'];
    $to = (int) $pager['to'];

    $buildUrl = static function (int $p) use ($path, $queryExtra): string {
        $params = $queryExtra;
        $params['page'] = $p;
        $qs = http_build_query($params);
        return base_url($path . ($qs !== '' ? '?' . $qs : ''));
    };
    ?>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-500">
        <span>
            <?php if ($total === 0): ?>
                No results.
            <?php else: ?>
                Showing <strong class="text-slate-700"><?= $from ?></strong>–<strong class="text-slate-700"><?= $to ?></strong>
                of <strong class="text-slate-700"><?= $total ?></strong>
            <?php endif; ?>
        </span>
        <span>Page <?= $page ?> of <?= $totalPages ?></span>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="mt-4 flex flex-wrap items-center justify-center gap-2" aria-label="<?= e($label) ?>">
            <?php if ($page > 1): ?>
                <a class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                   href="<?= e($buildUrl($page - 1)) ?>">Prev</a>
            <?php else: ?>
                <span class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-400">Prev</span>
            <?php endif; ?>

            <?php
            $window = 2;
            $start = max(1, $page - $window);
            $end = min($totalPages, $page + $window);
            if ($start > 1): ?>
                <a class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50"
                   href="<?= e($buildUrl(1)) ?>">1</a>
                <?php if ($start > 2): ?>
                    <span class="px-1 text-slate-400">…</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($p = $start; $p <= $end; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-orange-600 text-sm font-semibold text-white"><?= $p ?></span>
                <?php else: ?>
                    <a class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50"
                       href="<?= e($buildUrl($p)) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?>
                    <span class="px-1 text-slate-400">…</span>
                <?php endif; ?>
                <a class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50"
                   href="<?= e($buildUrl($totalPages)) ?>"><?= $totalPages ?></a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                   href="<?= e($buildUrl($page + 1)) ?>">Next</a>
            <?php else: ?>
                <span class="inline-flex min-h-[40px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-400">Next</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php
}

function render_qf_report_form(string $action, string $variant, string $date, array $rows, array $staff, bool $readonly = false, string $submitLabel = 'Submit'): void
{
    $slots = time_slots();
    $labels = qf_form_labels();
    $bySlot = [];
    foreach ($rows as $row) {
        $bySlot[(string) $row['time_slot']] = $row;
    }

    $morning = [];
    $afternoon = [];
    foreach ($slots as $i => $slot) {
        if ($i < 4) {
            $morning[$i] = $slot;
        } else {
            $afternoon[$i] = $slot;
        }
    }

    $isActual = $variant === 'actual';
    $title = $isActual ? 'DAILY ACCOMPLISHMENT REPORT' : 'PROJECTED DAILY ACTIVITY FORM';
    $subtitle = $isActual ? "(LOG YOUR TODAY'S ACCOMPLISHED SCOPE OF WORK)" : '(LOG YOUR SCOPE OF WORK FOR TOMORROW)';
    $scopeCol = $isActual ? 'ACCOMPLISHED SCOPE OF WORK' : 'TASK LIST';
    $note = qf_note($variant);
    $name = (string) ($staff['name'] ?? '');
    $dept = (string) ($staff['department_name'] ?? '');
    $position = user_position($staff);
    try {
        $dateFmt = (new DateTimeImmutable($date))->format('m/d/y');
    } catch (Throwable $e) {
        $dateFmt = $date;
    }

    // Renders one QF table (morning or afternoon). $set maps field-index => slot.
    $renderTable = static function (array $set, string $timeHeader) use ($labels, $bySlot, $scopeCol, $readonly): void {
        ?>
        <table class="form-table mt-3 w-full border-collapse">
            <thead>
                <tr>
                    <th class="slot-cell"><?= e($timeHeader) ?></th>
                    <th><?= e($scopeCol) ?></th>
                    <th class="qf-w-qty">QTY</th>
                    <th class="qf-w-pct">%</th>
                    <th class="qf-w-rem">REMARKS</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($set as $i => $slot): ?>
                <?php $row = $bySlot[$slot] ?? null; ?>
                <tr>
                    <td class="slot-cell"><?= e($labels[$slot] ?? $slot) ?></td>
                    <?php if ($readonly): ?>
                        <td class="task-cell"><?= nl2br(e($row['scope_of_work'] ?? '')) ?></td>
                        <td><?= e($row['qty'] ?? '') ?></td>
                        <td><?= e($row['percent'] ?? '') ?></td>
                        <td><?= nl2br(e($row['remarks'] ?? '')) ?></td>
                    <?php else: ?>
                        <td class="task-cell"><textarea name="scope[<?= $i ?>]" rows="2"><?= e($row['scope_of_work'] ?? '') ?></textarea></td>
                        <td><input type="text" name="qty[<?= $i ?>]" value="<?= e($row['qty'] ?? '') ?>"></td>
                        <td><input type="text" name="percent[<?= $i ?>]" value="<?= e($row['percent'] ?? '') ?>"></td>
                        <td><textarea name="remarks[<?= $i ?>]" rows="2"><?= e($row['remarks'] ?? '') ?></textarea></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    };

    // The full QF-HR-061 sheet: banner header, green title bar, meta, tables, note, footer.
    $renderSheet = static function () use ($renderTable, $morning, $afternoon, $title, $subtitle, $note, $name, $dept, $position, $dateFmt): void {
        ?>
        <div class="qf-sheet">
            <div class="qf-header">
                <div class="qf-emblem"><img src="<?= e(base_url('img/LOGO.png')) ?>" alt="Warlen Industrial Sales Corporation"></div>
                <div>
                    <div class="qf-company-name">WARLEN INDUSTRIAL SALES CORPORATION</div>
                    <div class="qf-company-tag">GENERAL ENGINEERING AND SPECIALTY CONTRACTOR</div>
                </div>
            </div>

            <div class="qf-titlebar">
                <div class="qf-title"><?= e($title) ?></div>
                <div class="qf-subtitle"><?= e($subtitle) ?></div>
            </div>

            <div class="qf-meta">
                <div class="qf-row"><strong>NAME:</strong><span class="qf-line"><?= e($name) ?></span></div>
                <div class="qf-row"><strong>DATE:</strong><span class="qf-line"><?= e($dateFmt) ?></span></div>
                <div class="qf-row"><strong>DEPARTMENT / PROJECT SITE:</strong><span class="qf-line"><?= e($dept !== '' ? $dept : '') ?></span></div>
                <div class="qf-row"><strong>POSITION:</strong><span class="qf-line"><?= e($position) ?></span></div>
            </div>

            <?php $renderTable($morning, 'TIME (MORNING)'); ?>
            <?php $renderTable($afternoon, 'TIME (AFTERNOON)'); ?>

            <p class="qf-note"><?= nl2br(e($note)) ?></p>
            <div class="qf-footer">
                <span>QF- HR-061</span>
                <span>Rev 02</span>
                <span>EFF: 02/10/2025</span>
            </div>
        </div>
        <?php
    };
    ?>
    <style>
        .qf-form .qf-sheet { background: #DCE6F7; border: 1px solid #b7c6e4; padding: 14px; }
        .qf-form .qf-header { display: flex; align-items: center; justify-content: center; gap: 12px; }
        .qf-form .qf-emblem { width: 64px; height: 50px; overflow: hidden; flex: none; }
        .qf-form .qf-emblem img { width: 64px; height: auto; display: block; }
        .qf-form .qf-company-name { color: #17458f; font-weight: 800; font-size: 20px; line-height: 1.05; letter-spacing: 0.02em; }
        .qf-form .qf-company-tag { color: #ef7d1a; font-weight: 800; font-size: 16px; line-height: 1.15; letter-spacing: 0.02em; }
        .qf-form .qf-titlebar { margin-top: 10px; background: #C6E0B4; padding: 6px 8px; text-align: center; }
        .qf-form .qf-title { color: #17458f; font-weight: 800; font-size: 15px; letter-spacing: 0.03em; }
        .qf-form .qf-subtitle { color: #17458f; font-weight: 700; font-size: 10px; letter-spacing: 0.02em; }
        .qf-form .qf-meta { margin-top: 10px; display: grid; grid-template-columns: 1fr; gap: 6px 28px; font-size: 11px; color: #17458f; }
        .qf-form .qf-row { display: flex; align-items: flex-end; gap: 6px; }
        .qf-form .qf-row strong { font-weight: 800; white-space: nowrap; }
        .qf-form .qf-line { flex: 1; border-bottom: 1px solid #17458f; min-height: 15px; color: #0f172a; font-weight: 600; }
        .qf-form .form-table { margin-top: 10px; width: 100%; border-collapse: collapse; background: #fff; }
        .qf-form .form-table th, .qf-form .form-table td { border: 1px solid #17458f; padding: 4px 6px; vertical-align: top; font-size: 12px; }
        .qf-form .form-table th { background: #FFF2CC; color: #17458f; font-weight: 800; text-align: center; }
        .qf-form .slot-cell { color: #17458f; font-weight: 800; text-align: center; white-space: nowrap; width: 7.5rem; }
        .qf-form .task-cell { min-height: 2.6rem; }
        .qf-form .qf-w-qty { width: 3.25rem; }
        .qf-form .qf-w-pct { width: 2.75rem; }
        .qf-form .qf-w-rem { width: 7rem; }
        .qf-form .qf-note { margin-top: 12px; border: 1.5px solid #17458f; background: #EAF0FB; color: #17458f; font-style: italic; font-size: 10px; line-height: 1.45; padding: 6px 8px; }
        .qf-form .qf-footer { margin-top: 8px; display: flex; justify-content: space-between; color: #17458f; font-style: italic; font-weight: 700; font-size: 10px; }
        .qf-form .form-table input, .qf-form .form-table textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px 6px; font-size: 12px; background: #fff; color: #0f172a; }
        .qf-form .form-table textarea { min-height: 44px; resize: vertical; }
        .qf-form .form-table input:focus, .qf-form .form-table textarea:focus { outline: 2px solid #f97316; outline-offset: 1px; border-color: #f97316; }
        @media (min-width: 640px) { .qf-form .qf-meta { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 480px) { .qf-form .qf-company-name { font-size: 15px; } .qf-form .qf-company-tag { font-size: 12px; } .qf-form .qf-emblem { width: 48px; height: 38px; } .qf-form .qf-emblem img { width: 48px; } }
    </style>
    <section class="<?= e(ui_panel()) ?> qf-form">
        <?php if ($readonly): ?>
            <!-- Mobile read cards -->
            <div class="space-y-3 sm:hidden">
                <?php foreach ($slots as $slot): ?>
                    <?php $row = $bySlot[$slot] ?? null; ?>
                    <article class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                        <div class="mb-2 text-sm font-bold text-orange-700"><?= e($labels[$slot] ?? $slot) ?></div>
                        <div class="text-xs font-semibold uppercase text-slate-500"><?= e($scopeCol) ?></div>
                        <div class="mt-1 text-sm text-slate-800"><?= nl2br(e($row['scope_of_work'] ?? '') ?: '—') ?></div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                            <div><span class="text-xs font-semibold text-slate-500">QTY</span><div><?= e($row['qty'] ?? '') ?: '—' ?></div></div>
                            <div><span class="text-xs font-semibold text-slate-500">%</span><div><?= e($row['percent'] ?? '') ?: '—' ?></div></div>
                        </div>
                        <?php if (($row['remarks'] ?? '') !== ''): ?>
                            <div class="mt-2 text-xs text-slate-500"><?= nl2br(e($row['remarks'])) ?></div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <!-- Desktop QF sheet (read-only) -->
            <div class="hidden sm:block">
                <?php $renderSheet(); ?>
            </div>
        <?php else: ?>
            <form method="post" action="<?= e($action) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="report_date" value="<?= e($date) ?>">

                <!-- Mobile editable cards -->
                <div id="qf-mobile-fields" class="space-y-3 sm:hidden">
                    <?php foreach ($slots as $i => $slot): ?>
                        <?php $row = $bySlot[$slot] ?? null; ?>
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="mb-3 rounded-lg bg-orange-50 px-3 py-2 text-sm font-bold text-blue-950"><?= e($labels[$slot] ?? $slot) ?></div>
                            <label class="<?= e(ui_label()) ?>"><?= e($scopeCol) ?>
                                <textarea class="<?= e(ui_input()) ?> min-h-[72px]" name="scope[<?= $i ?>]" rows="3"><?= e($row['scope_of_work'] ?? '') ?></textarea>
                            </label>
                            <div class="mt-3 grid grid-cols-2 gap-3">
                                <label class="<?= e(ui_label()) ?>">QTY
                                    <input class="<?= e(ui_input()) ?>" type="text" name="qty[<?= $i ?>]" value="<?= e($row['qty'] ?? '') ?>">
                                </label>
                                <label class="<?= e(ui_label()) ?>">%
                                    <input class="<?= e(ui_input()) ?>" type="text" name="percent[<?= $i ?>]" value="<?= e($row['percent'] ?? '') ?>">
                                </label>
                            </div>
                            <label class="<?= e(ui_label()) ?> mt-3">Remarks
                                <textarea class="<?= e(ui_input()) ?> min-h-[56px]" name="remarks[<?= $i ?>]" rows="2"><?= e($row['remarks'] ?? '') ?></textarea>
                            </label>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Desktop QF sheet (editable) -->
                <div id="qf-desktop-fields" class="hidden sm:block">
                    <?php $renderSheet(); ?>
                </div>

                <script>
                    (function () {
                        function syncQfFields() {
                            var desktop = window.matchMedia('(min-width: 640px)').matches;
                            document.querySelectorAll('#qf-mobile-fields input, #qf-mobile-fields textarea').forEach(function (el) {
                                el.disabled = desktop;
                            });
                            document.querySelectorAll('#qf-desktop-fields input, #qf-desktop-fields textarea').forEach(function (el) {
                                el.disabled = !desktop;
                            });
                        }
                        syncQfFields();
                        window.addEventListener('resize', syncQfFields);
                    })();
                </script>

                <div class="sticky bottom-0 z-20 -mx-4 mt-4 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                    <button type="submit" class="<?= e(ui_btn()) ?>"><?= e($submitLabel) ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <?php
}

function render_match_table(array $match): void
{
    $rowBg = [
        'matched' => 'bg-blue-50/50',
        'changed' => 'bg-amber-50',
        'missing_actual' => 'bg-rose-50',
        'no_advance' => 'bg-indigo-50',
        'empty' => 'bg-slate-50',
    ];
    $cardBorder = [
        'matched' => 'border-blue-200',
        'changed' => 'border-amber-200',
        'missing_actual' => 'border-rose-200',
        'no_advance' => 'border-indigo-200',
        'empty' => 'border-slate-200',
    ];
    ?>
    <div class="mb-4 flex flex-wrap gap-2">
        <?= ui_pill('matched', 'Matched: ' . (int) $match['counts']['matched']) ?>
        <?= ui_pill('changed', 'Changed: ' . (int) $match['counts']['changed']) ?>
        <?= ui_pill('missing', 'Missing actual: ' . (int) ($match['counts']['missing_actual'] ?? 0)) ?>
        <?= ui_pill('noadv', 'No advance: ' . (int) ($match['counts']['no_advance'] ?? 0)) ?>
    </div>

    <!-- Mobile match cards -->
    <div class="space-y-3 md:hidden">
        <?php foreach ($match['rows'] as $row): ?>
            <?php
            $a = $row['advance'];
            $b = $row['actual'];
            $bg = $rowBg[$row['status']] ?? 'bg-white';
            $border = $cardBorder[$row['status']] ?? 'border-slate-200';
            ?>
            <article class="rounded-xl border p-3 <?= e($bg . ' ' . $border) ?>">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-bold text-slate-900"><?= e($row['time_slot']) ?></div>
                    <?= ui_pill($row['status'], str_replace('_', ' ', $row['status'])) ?>
                </div>
                <div class="grid gap-3">
                    <div class="rounded-lg bg-white/70 p-2">
                        <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Advance</div>
                        <?php if ($a): ?>
                            <div class="mt-1 text-sm font-semibold text-slate-800"><?= e($a['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-slate-500">QTY: <?= e($a['qty'] ?: '—') ?> · %: <?= e($a['percent'] ?: '—') ?></div>
                        <?php else: ?>
                            <div class="mt-1 text-sm text-slate-400">—</div>
                        <?php endif; ?>
                    </div>
                    <div class="rounded-lg bg-white/70 p-2">
                        <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Daily SOW</div>
                        <?php if ($b): ?>
                            <div class="mt-1 text-sm font-semibold text-slate-800"><?= e($b['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-slate-500">QTY: <?= e($b['qty'] ?: '—') ?> · %: <?= e($b['percent'] ?: '—') ?></div>
                        <?php else: ?>
                            <div class="mt-1 text-sm text-slate-400">—</div>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Desktop match table -->
    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
        <table class="w-full min-w-[800px] border-collapse">
            <thead>
                <tr>
                    <th class="<?= e(ui_th()) ?>">TIME</th>
                    <th class="<?= e(ui_th()) ?>">STATUS</th>
                    <th class="<?= e(ui_th()) ?>">ADVANCE (Planned)</th>
                    <th class="<?= e(ui_th()) ?>">DAILY SOW (Actual)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($match['rows'] as $row): ?>
                <?php
                $a = $row['advance'];
                $b = $row['actual'];
                $bg = $rowBg[$row['status']] ?? 'bg-white';
                ?>
                <tr class="<?= e($bg) ?>">
                    <td class="<?= e(ui_td()) ?> whitespace-nowrap font-semibold"><?= e($row['time_slot']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= ui_pill($row['status'], str_replace('_', ' ', $row['status'])) ?></td>
                    <td class="<?= e(ui_td()) ?>">
                        <?php if ($a): ?>
                            <div class="font-semibold text-slate-800"><?= e($a['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-slate-500">QTY: <?= e($a['qty'] ?: '—') ?> · %: <?= e($a['percent'] ?: '—') ?></div>
                            <?php if ($a['remarks'] !== ''): ?><div class="mt-1 text-xs text-slate-500"><?= e($a['remarks']) ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="<?= e(ui_td()) ?>">
                        <?php if ($b): ?>
                            <div class="font-semibold text-slate-800"><?= e($b['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-slate-500">QTY: <?= e($b['qty'] ?: '—') ?> · %: <?= e($b['percent'] ?: '—') ?></div>
                            <?php if ($b['remarks'] !== ''): ?><div class="mt-1 text-xs text-slate-500"><?= e($b['remarks']) ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
