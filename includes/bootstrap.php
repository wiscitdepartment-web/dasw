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
    return 'rounded-lg border border-border bg-card text-card-foreground p-4 sm:p-6 shadow-soft mb-4 sm:mb-5';
}

function ui_card_header(): string
{
    return 'mb-4 flex flex-col gap-1';
}

function ui_card_title(): string
{
    return 'text-xl font-semibold tracking-tight text-foreground sm:text-2xl';
}

function ui_card_desc(): string
{
    return 'text-sm text-muted-foreground';
}

function ui_input(): string
{
    // text-base on mobile avoids iOS zoom on focus
    return 'mt-1 flex h-10 w-full rounded-md border border-input bg-card px-3 py-2 text-base sm:text-sm text-foreground shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-50';
}

function ui_label(): string
{
    return 'block text-sm font-medium leading-none text-foreground peer-disabled:cursor-not-allowed peer-disabled:opacity-70';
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

    $eye = '<svg data-eye class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
    $eyeOff = '<svg data-eye-off class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';

    return '<div class="relative mt-1">'
        . '<input class="' . $inputClass . '" type="password" name="' . e($name) . '" id="' . e($id) . '"'
        . $required . $minlength . $placeholder . $value
        . ' autocomplete="' . $autocomplete . '">'
        . '<button type="button" class="password-toggle absolute inset-y-0 right-0 flex items-center px-3 text-muted-foreground hover:text-foreground focus:outline-none focus-visible:text-foreground"'
        . ' data-target="' . e($id) . '" aria-label="Show password" tabindex="-1">'
        . $eye . $eyeOff
        . '</button></div>';
}

function ui_btn(string $variant = 'primary'): string
{
    $base = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 whitespace-nowrap rounded-md px-4 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:pointer-events-none disabled:opacity-50 min-h-[40px]';
    return match ($variant) {
        'secondary', 'outline' => $base . ' border border-input bg-card text-foreground shadow-sm hover:bg-muted hover:text-foreground',
        'danger', 'destructive' => $base . ' bg-destructive text-destructive-foreground shadow-sm hover:bg-destructive/90',
        'ghost' => $base . ' !w-auto bg-transparent text-sidebar-foreground hover:bg-white/10 hover:text-white',
        'link' => $base . ' !w-auto h-auto min-h-0 px-0 text-primary underline-offset-4 hover:underline shadow-none',
        // primary / default / accent CTA (orange)
        default => $base . ' bg-accent text-accent-foreground shadow-sm hover:bg-accent/90',
    };
}

function ui_pill(string $variant, string $text): string
{
    return ui_badge($variant, $text);
}

function ui_badge(string $variant, string $text): string
{
    $map = [
        'present' => 'border-transparent bg-primary/15 text-primary',
        'submitted' => 'border-transparent bg-accent/15 text-accent',
        'matched' => 'border-transparent bg-primary/15 text-primary',
        'absent' => 'border-transparent bg-destructive/15 text-destructive',
        'missing' => 'border-transparent bg-destructive/15 text-destructive',
        'missing_actual' => 'border-transparent bg-destructive/15 text-destructive',
        'due' => 'border-transparent bg-accent/15 text-orange-800',
        'changed' => 'border-transparent bg-amber-100 text-amber-900',
        'pending' => 'border-transparent bg-amber-100 text-amber-900',
        'leave' => 'border-transparent bg-violet-100 text-violet-800',
        'sick' => 'border-transparent bg-sky-100 text-sky-900',
        'half_day' => 'border-transparent bg-indigo-100 text-indigo-900',
        'no_advance' => 'border-transparent bg-indigo-100 text-indigo-800',
        'noadv' => 'border-transparent bg-indigo-100 text-indigo-800',
        'empty' => 'border-transparent bg-muted text-muted-foreground',
        'default' => 'border-transparent bg-primary text-primary-foreground',
        'secondary' => 'border-transparent bg-secondary text-secondary-foreground',
        'outline' => 'border-border text-foreground',
        'destructive' => 'border-transparent bg-destructive text-destructive-foreground',
    ];
    $cls = $map[$variant] ?? 'border-transparent bg-secondary text-secondary-foreground';
    return '<span class="inline-flex max-w-full items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold transition-colors ' . e($cls) . '">' . e($text) . '</span>';
}

/**
 * Alert banner (shadcn Alert style).
 *
 * @param 'default'|'destructive'|'warning'|'info' $variant
 */
function ui_alert(string $variant, string $title, string $body = '', string $extraClass = ''): string
{
    $styles = match ($variant) {
        'destructive' => 'border-destructive/40 bg-destructive/5 text-destructive',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-950',
        'info' => 'border-sky-300 bg-sky-50 text-sky-950',
        default => 'border-border bg-card text-foreground',
    };
    $html = '<div class="relative w-full rounded-lg border px-4 py-3 text-sm shadow-soft ' . e($styles) . ($extraClass !== '' ? ' ' . e($extraClass) : '') . '" role="alert">';
    if ($title !== '') {
        $html .= '<div class="mb-1 font-medium leading-none tracking-tight">' . e($title) . '</div>';
    }
    if ($body !== '') {
        $html .= '<div class="text-sm [&_p]:leading-relaxed opacity-90">' . $body . '</div>';
    }
    $html .= '</div>';
    return $html;
}

/** Round profile photo, or initials when the user has none. Pass 'photo' in $u to skip the lookup. */
function user_avatar(array $u, string $sizeClass = 'h-10 w-10 text-sm'): string
{
    $id = (int) ($u['id'] ?? 0);
    $file = array_key_exists('photo', $u) ? (((string) $u['photo']) ?: null) : user_photo_file($id);
    $name = (string) ($u['name'] ?? '');
    if ($file !== null && $id > 0) {
        return '<img src="' . e(user_photo_url($id, $file)) . '" alt="' . e($name) . '" loading="lazy" class="'
            . e($sizeClass) . ' shrink-0 rounded-full bg-muted object-cover ring-1 ring-border">';
    }
    return '<span class="' . e($sizeClass) . ' flex shrink-0 items-center justify-center rounded-full bg-primary/10 font-semibold text-primary" aria-hidden="true">'
        . e(user_initials($name)) . '</span>';
}

/**
 * Empty-result box that says why nothing is shown and offers one-click ways out.
 *
 * @param array<string,string> $actions label => URL
 */
function ui_empty_state(string $title, string $hint = '', array $actions = []): string
{
    $html = '<div class="rounded-lg border border-dashed border-border bg-muted/30 px-4 py-8 text-center" role="status">'
        . '<p class="font-medium text-foreground">' . e($title) . '</p>';
    if ($hint !== '') {
        $html .= '<p class="mt-1 text-sm text-muted-foreground">' . e($hint) . '</p>';
    }
    if ($actions) {
        $html .= '<div class="mt-4 flex flex-wrap justify-center gap-2">';
        foreach ($actions as $label => $url) {
            $html .= '<a class="' . e(ui_btn('secondary')) . ' !w-auto" href="' . e($url) . '">' . e($label) . '</a>';
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}

/**
 * Empty state for a filtered list: names the active filters and offers to remove each one.
 *
 * @param array<string,string> $active label shown to the user => query key to drop (e.g. ['“juan”' => 'q'])
 */
function ui_filtered_empty(string $noun, string $path, array $filters, array $active, string $unfilteredHint = ''): string
{
    if (!$active) {
        return ui_empty_state('No ' . $noun . ' yet.', $unfilteredHint);
    }
    $actions = [];
    foreach ($active as $label => $key) {
        $actions['Remove ' . $label] = filter_url($path, $filters, (array) $key);
    }
    if (count($active) > 1) {
        $actions['Clear all filters'] = filter_url($path, $filters, array_merge(...array_map(static fn($k) => (array) $k, array_values($active))));
    }
    return ui_empty_state('No ' . $noun . ' match ' . implode(' + ', array_keys($active)) . '.', 'Try fewer words, check the spelling, or remove a filter.', $actions);
}

function ui_th(): string
{
    return 'h-10 border-b border-border bg-muted/60 px-3 py-2 text-left align-middle text-xs font-medium uppercase tracking-wide text-muted-foreground';
}

function ui_td(): string
{
    return 'border-b border-border px-3 py-2.5 align-middle text-sm text-foreground';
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
        'employees' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2\"/></svg>",
        'award' => "<svg $common><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M8 21h8M12 17v4M7.5 4h9v4.5a4.5 4.5 0 01-9 0V4zM7.5 6H5.5a2 2 0 000 4H8M16.5 6H18.5a2 2 0 010 4H16\"/></svg>",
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
        $items[] = ['label' => 'Accomplishment', 'href' => base_url('actual.php'), 'icon' => 'sow', 'match' => 'actual.php'];
        $items[] = ['label' => 'Overtime', 'href' => base_url('overtime.php'), 'icon' => 'late', 'match' => 'overtime.php'];
        $items[] = ['label' => 'History', 'href' => base_url('history.php'), 'icon' => 'history', 'match' => 'history.php'];
        return $items;
    }

    $items[] = ['label' => 'Employees', 'href' => base_url('manager/employees.php'), 'icon' => 'employees', 'match' => 'manager/employees.php'];
    $items[] = ['label' => 'Attendance', 'href' => base_url('manager/attendance.php'), 'icon' => 'attendance', 'match' => 'manager/attendance.php'];
    $items[] = ['label' => 'Reports', 'href' => base_url('manager/reports.php'), 'icon' => 'compliance', 'match' => 'manager/reports.php'];
    $pendingOvertime = ($user['role'] ?? '') === 'manager' ? pending_overtime_count() : 0;
    $items[] = [
        'label' => 'Overtime',
        'href' => base_url('manager/overtime.php'),
        'icon' => 'late',
        'match' => 'manager/overtime.php',
        'badge' => $pendingOvertime,
    ];

    if (($user['role'] ?? '') === 'director') {
        return $items;
    }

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

/** Sets the saved (or system) light/dark theme before the page paints. */
function theme_head_script(): string
{
    return "<script>(function(){try{var t=localStorage.getItem('dasw-theme');"
        . "if(t!=='light'&&t!=='dark'){t=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}"
        . "if(t==='dark'){document.documentElement.classList.add('dark');}}catch(e){}})();</script>";
}

function theme_toggle_button(string $class = ''): string
{
    $sun = '<svg class="hidden h-5 w-5 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">'
        . '<circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>';
    $moon = '<svg class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">'
        . '<path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
    return '<button type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch to dark mode"'
        . ' class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-input bg-card text-foreground shadow-sm transition-colors hover:bg-muted ' . e($class) . '">'
        . $sun . $moon . '</button>';
}

function render_header(string $title, ?array $user = null): void
{
    $appName = app_config()['app_name'];
    $flash = take_flash();
    $GLOBALS['dasw_has_shell'] = $user !== null;
    $navItems = $user ? nav_items_for_user($user) : [];
    $currentPath = current_nav_path();

    // Staff: after Advance deadline with no submission → lock nav / CTAs behind deadline modal
    $advanceDeadlineLock = false;
    if ($user && ($user['role'] ?? '') === 'staff') {
        try {
            $today = today_date();
            $settings = get_settings();
            $open = advance_window($user, $today, $settings) !== 'closed';
            $hasAdvance = (bool) fetch_report((int) $user['id'], $today, 'advance');
            $advanceDeadlineLock = !$open && !$hasAdvance && advance_exemption($user, $today) === null;
        } catch (Throwable $e) {
            $advanceDeadlineLock = false;
        }
    }
    $GLOBALS['dasw_advance_deadline_lock'] = $advanceDeadlineLock;
    ?>
<!DOCTYPE html>
<html lang="en" data-base="<?= e(rtrim((string) (app_config()['base_path'] ?? ''), '/')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#05070c">
    <?= theme_head_script() ?>
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="DASW">
    <meta name="application-name" content="DASW">
    <meta name="description" content="Daily Advance Report and attendance tracking.">
    <link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url('assets/icons/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(base_url('assets/icons/icon-192.png')) ?>">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Oswald:wght@500;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/brand.css')) ?>">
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
<body class="min-h-screen bg-background font-sans text-foreground antialiased<?= $user ? ' sidebar-expanded' : '' ?>"<?= !empty($GLOBALS['dasw_show_deadline_modal']) ? ' data-show-deadline-modal="1"' : '' ?>>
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
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-foreground/40 md:hidden" aria-hidden="true"></div>

<aside id="app-sidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground shadow-soft"
       aria-label="Main navigation">
    <div class="flex h-14 items-center gap-2 border-b border-sidebar-border px-3">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="flex min-w-0 items-center gap-2 overflow-hidden">
            <img src="<?= e(base_url('img/LOGO.png')) ?>"
                 alt="Warlen"
                 class="h-8 w-8 shrink-0 rounded-md object-contain">
            <span class="sidebar-brand-text truncate text-sm font-semibold tracking-tight text-sidebar-foreground"><?= e($appName) ?><span class="sidebar-brand-sub">WARLEN · W.I.S.C.</span></span>
        </a>
    </div>

    <nav class="flex-1 space-y-0.5 overflow-y-auto px-2 py-3">
        <?php foreach ($navItems as $item): ?>
            <?php
            $active = ($currentPath === $item['match']);
            $badge = (int) ($item['badge'] ?? 0);
            $isAdvanceLock = $advanceDeadlineLock && (($item['match'] ?? '') === 'advance.php');
            ?>
            <a href="<?= e($isAdvanceLock ? '#' : $item['href']) ?>"
               title="<?= e($isAdvanceLock ? 'Advance deadline passed' : $item['label']) ?>"
               <?= $isAdvanceLock ? 'data-deadline-lock' : '' ?>
               class="sidebar-link relative flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors
                      <?= $active ? 'bg-accent text-accent-foreground shadow-sm' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-foreground' ?>">
                <?= nav_svg($item['icon']) ?>
                <span class="sidebar-label truncate"><?= e($item['label']) ?></span>
                <?php if ($badge > 0): ?>
                    <span class="sidebar-badge ml-auto inline-flex min-w-[1.25rem] items-center justify-center rounded-md bg-accent px-1.5 py-0.5 text-[10px] font-bold text-accent-foreground"><?= $badge ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="border-t border-sidebar-border p-2">
        <?php $sidebarPosition = user_position($user); ?>
        <a href="<?= e(base_url('profile.php')) ?>"
           title="My profile · <?= e($user['name'] . ' · ' . $sidebarPosition) ?>"
           class="sidebar-link mb-1 flex items-center gap-3 rounded-md px-2 py-2 transition-colors <?= $currentPath === 'profile.php' ? 'bg-accent text-accent-foreground shadow-sm' : 'text-sidebar-foreground hover:bg-sidebar-accent' ?>">
            <?= user_avatar($user, 'h-8 w-8 text-xs') ?>
            <span class="sidebar-user-text min-w-0">
                <span class="block truncate text-sm font-medium"><?= e($user['name']) ?></span>
                <span class="block truncate text-xs opacity-70"><?= e($sidebarPosition) ?></span>
            </span>
        </a>
        <a href="<?= e(base_url('change_password.php')) ?>"
           title="Change password"
           class="sidebar-link mb-0.5 flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors <?= $currentPath === 'change_password.php' ? 'bg-accent text-accent-foreground shadow-sm' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-foreground' ?>">
            <?= nav_svg('password') ?>
            <span class="sidebar-label">Password</span>
        </a>
        <a href="<?= e(base_url('logout.php')) ?>"
           id="logout-open"
           title="Logout"
           class="sidebar-link flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-sidebar-foreground/80 transition-colors hover:bg-sidebar-accent hover:text-sidebar-foreground">
            <?= nav_svg('logout') ?>
            <span class="sidebar-label">Logout</span>
        </a>
    </div>
</aside>

<div id="app-shell" class="flex min-h-screen flex-col">
    <div class="app-progress" aria-hidden="true"></div>
    <header class="app-topbar sticky top-0 z-30 border-b border-border bg-card/95 text-card-foreground shadow-sm backdrop-blur supports-[backdrop-filter]:bg-card/80">
        <div class="flex items-center gap-3 px-3 py-2.5 sm:px-4">
            <button type="button"
                    id="sidebar-toggle"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-input bg-card text-foreground shadow-sm hover:bg-muted"
                    aria-controls="app-sidebar"
                    aria-expanded="true"
                    aria-label="Toggle sidebar">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div class="min-w-0 flex-1">
                <div class="app-title truncate text-sm font-semibold tracking-tight text-foreground sm:text-base"><?= e($title) ?></div>
                <div class="truncate text-xs text-muted-foreground md:hidden"><?= e($appName) ?></div>
            </div>
            <span class="app-user-chip hidden max-w-[200px] truncate rounded-md border border-border bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground sm:inline" title="<?= e($user['name'] . ' · ' . ucfirst((string) $user['role'])) ?>">
                <?= e($user['name']) ?>
            </span>
            <?= theme_toggle_button() ?>
        </div>
    </header>

    <?php
    $reminders = active_reminders($user);
    if ($reminders):
    ?>
    <div class="border-b border-border bg-muted/40">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-3 py-2 sm:px-4">
            <?php foreach ($reminders as $rem): ?>
                <?php
                $level = $rem['level'] ?? 'info';
                $alertVariant = match ($level) {
                    'urgent' => 'destructive',
                    'warn' => 'warning',
                    default => 'info',
                };
                $body = '';
                if (!empty($rem['href'])) {
                    $body = '<a class="font-medium underline underline-offset-4" href="' . e($rem['href']) . '">Open →</a>';
                }
                echo ui_alert($alertVariant, (string) $rem['text'], $body);
                ?>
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

        var progress = document.querySelector('.app-progress');
        if (progress) {
            var updateProgress = function () {
                var max = document.documentElement.scrollHeight - window.innerHeight;
                progress.style.width = (max > 0 ? Math.min(window.scrollY / max, 1) * 100 : 0) + '%';
            };
            updateProgress();
            window.addEventListener('scroll', updateProgress, { passive: true });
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
            'icon_bg' => 'bg-destructive/10',
            'icon_text' => 'text-destructive',
            'title' => 'Notice',
            'btn' => ui_btn('destructive'),
        ],
        'success' => [
            'icon_bg' => 'bg-accent/15',
            'icon_text' => 'text-accent',
            'title' => 'Success',
            'btn' => ui_btn('primary'),
        ],
        'info' => [
            'icon_bg' => 'bg-sky-100',
            'icon_text' => 'text-sky-700',
            'title' => 'Info',
            'btn' => ui_btn('primary'),
        ],
    ];
    $s = $styles[$type] ?? $styles['info'];
    ?>
    <div id="flash-modal" class="fixed inset-0 z-[100] flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="flash-modal-title">
        <div class="absolute inset-0 bg-foreground/50 backdrop-blur-[2px]" data-flash-close></div>
        <div class="relative w-full max-w-sm rounded-t-lg border border-border bg-card text-card-foreground shadow-soft sm:max-w-md sm:rounded-lg">
            <button type="button" class="absolute right-3 top-3 rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" data-flash-close aria-label="Close">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
            </button>
            <div class="px-6 pb-6 pt-8 text-center sm:px-8 sm:pb-8 sm:pt-10">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-muted sm:hidden"></div>
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full <?= e($s['icon_bg'] . ' ' . $s['icon_text']) ?>">
                    <?php if ($type === 'error'): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" /></svg>
                    <?php elseif ($type === 'success'): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <?php else: ?>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" /></svg>
                    <?php endif; ?>
                </div>
                <h2 id="flash-modal-title" class="mt-4 text-lg font-semibold tracking-tight text-foreground"><?= e($s['title']) ?></h2>
                <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-muted-foreground"><?= e($message) ?></p>
                <div class="mt-6 flex justify-center">
                    <button type="button" class="<?= e($s['btn']) ?> min-w-[120px]" data-flash-close>OK</button>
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
<footer class="border-t border-border px-4 py-6 text-center text-xs text-muted-foreground sm:text-sm">
    <p>Daily Advance Report · Attendance linked to Advance deadline</p>
    <button id="pwa-install-btn" type="button" class="hidden mt-3 <?= e(ui_btn('primary')) ?>">
        Install DASW app
    </button>
    <p class="mt-2 text-[11px] text-muted-foreground/80 sm:text-xs">Tip: on phone use browser menu → <strong class="text-foreground">Add to Home screen</strong> / Install app</p>
</footer>
<?php if (!empty($GLOBALS['dasw_has_shell'])): ?>
</div><!-- #app-shell -->

<div id="logout-modal" class="fixed inset-0 z-[110] hidden" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title" hidden>
    <div class="absolute inset-0 bg-foreground/50 backdrop-blur-[2px]" data-logout-close aria-hidden="true"></div>
    <div class="absolute inset-0 flex items-end justify-center p-4 sm:items-center">
        <div class="relative z-10 flex w-full max-w-md max-h-[min(90dvh,32rem)] flex-col overflow-hidden rounded-lg border border-border bg-card text-card-foreground shadow-soft">
            <div class="shrink-0 space-y-2 px-5 pt-5 pb-2 text-center sm:text-left">
                <h2 id="logout-modal-title" class="text-lg font-semibold tracking-tight text-foreground">Log out?</h2>
                <p class="text-sm text-muted-foreground">You’ll need to sign in again to use DASW.</p>
            </div>
            <div class="mt-auto flex shrink-0 flex-col-reverse gap-2 border-t border-border bg-card px-5 py-4 sm:flex-row sm:justify-end">
                <button type="button" class="<?= e(ui_btn('secondary')) ?> w-full sm:w-auto" data-logout-close>Cancel</button>
                <a href="<?= e(base_url('logout.php')) ?>" class="<?= e(ui_btn('destructive')) ?> w-full sm:w-auto no-underline">Log out</a>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var openBtn = document.getElementById('logout-open');
    var modal = document.getElementById('logout-modal');
    if (!openBtn || !modal) return;

    function openModal(e) {
        if (e) e.preventDefault();
        modal.hidden = false;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        var cancel = modal.querySelector('[data-logout-close]');
        if (cancel) cancel.focus();
    }
    function closeModal() {
        modal.classList.add('hidden');
        modal.hidden = true;
        document.body.classList.remove('overflow-hidden');
        openBtn.focus();
    }

    openBtn.addEventListener('click', openModal);
    modal.querySelectorAll('[data-logout-close]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
})();
</script>

<?php
$deadlineHm = '08:00';
$deadlineLabel = '8:00 AM';
try {
    $deadlineHm = substr((string) (get_settings()['advance_deadline'] ?? '08:00:00'), 0, 5);
    $deadlineLabel = advance_deadline_label();
} catch (Throwable $e) {
}
?>
<div id="deadline-modal" class="fixed inset-0 z-[110] hidden" role="dialog" aria-modal="true" aria-labelledby="deadline-modal-title" hidden
     data-deadline="<?= e($deadlineHm) ?>">
    <div class="absolute inset-0 bg-foreground/50 backdrop-blur-[2px]" data-deadline-close aria-hidden="true"></div>
    <div class="absolute inset-0 flex items-end justify-center p-4 sm:items-center">
        <div class="relative z-10 flex w-full max-w-md flex-col overflow-hidden rounded-lg border border-border bg-card text-card-foreground shadow-soft">
            <div class="space-y-2 px-5 pt-5 pb-2 text-center sm:text-left">
                <h2 id="deadline-modal-title" class="text-lg font-semibold tracking-tight text-foreground">Deadline passed</h2>
                <p id="deadline-modal-body" class="text-sm text-muted-foreground">
                    Advance is open only from <strong class="text-foreground">12:00 AM</strong> to <strong class="text-foreground"><?= e($deadlineLabel) ?></strong> the same day.
                    You cannot submit now, and attendance is marked <strong class="text-foreground">Absent</strong>.
                </p>
            </div>
            <div class="mt-auto flex shrink-0 justify-center border-t border-border bg-card px-5 py-4">
                <button type="button" class="<?= e(ui_btn('primary')) ?> w-full sm:w-auto" data-deadline-close>OK</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('deadline-modal');
    if (!modal) return;

    function openDeadlineModal(e) {
        if (e) e.preventDefault();
        modal.hidden = false;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        var ok = modal.querySelector('[data-deadline-close]');
        if (ok) ok.focus();
    }
    function closeDeadlineModal() {
        modal.classList.add('hidden');
        modal.hidden = true;
        document.body.classList.remove('overflow-hidden');
    }

    document.querySelectorAll('[data-deadline-lock]').forEach(function (el) {
        el.addEventListener('click', openDeadlineModal);
    });
    modal.querySelectorAll('[data-deadline-close]').forEach(function (el) {
        el.addEventListener('click', closeDeadlineModal);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeDeadlineModal();
    });

    if (document.body.getAttribute('data-show-deadline-modal') === '1') {
        openDeadlineModal();
    }
})();
</script>
<?php endif; ?>
<?php
require_once __DIR__ . '/chatbot.php';
render_chat_widget();
?>
<script src="<?= e(base_url('assets/js/pwa.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/password-toggle.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/theme.js')) ?>"></script>
<script src="<?= e(asset_url('assets/js/dasw-chat.js')) ?>"></script>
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
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground">
        <span>
            <?php if ($total === 0): ?>
                No results.
            <?php else: ?>
                Showing <strong class="text-foreground"><?= $from ?></strong>–<strong class="text-foreground"><?= $to ?></strong>
                of <strong class="text-foreground"><?= $total ?></strong>
            <?php endif; ?>
        </span>
        <span>Page <?= $page ?> of <?= $totalPages ?></span>
    </div>
    <?php if ($totalPages > 1): ?>
        <?php
        $pageBtn = 'inline-flex min-h-[40px] items-center justify-center rounded-md border border-input bg-card px-3 py-2 text-sm font-medium text-foreground shadow-sm hover:bg-muted';
        $pageBtnDisabled = 'inline-flex min-h-[40px] items-center justify-center rounded-md border border-border bg-muted px-3 py-2 text-sm font-medium text-muted-foreground';
        $pageNum = 'inline-flex h-10 w-10 items-center justify-center rounded-md border border-input bg-card text-sm font-medium text-foreground shadow-sm hover:bg-muted';
        $pageNumActive = 'inline-flex h-10 w-10 items-center justify-center rounded-md bg-accent text-sm font-medium text-accent-foreground shadow-sm';
        ?>
        <nav class="mt-4 flex flex-wrap items-center justify-center gap-2" aria-label="<?= e($label) ?>">
            <?php if ($page > 1): ?>
                <a class="<?= e($pageBtn) ?>" href="<?= e($buildUrl($page - 1)) ?>">Prev</a>
            <?php else: ?>
                <span class="<?= e($pageBtnDisabled) ?>">Prev</span>
            <?php endif; ?>

            <?php
            $window = 2;
            $start = max(1, $page - $window);
            $end = min($totalPages, $page + $window);
            if ($start > 1): ?>
                <a class="<?= e($pageNum) ?>" href="<?= e($buildUrl(1)) ?>">1</a>
                <?php if ($start > 2): ?>
                    <span class="px-1 text-muted-foreground">…</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($p = $start; $p <= $end; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="<?= e($pageNumActive) ?>"><?= $p ?></span>
                <?php else: ?>
                    <a class="<?= e($pageNum) ?>" href="<?= e($buildUrl($p)) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?>
                    <span class="px-1 text-muted-foreground">…</span>
                <?php endif; ?>
                <a class="<?= e($pageNum) ?>" href="<?= e($buildUrl($totalPages)) ?>"><?= $totalPages ?></a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a class="<?= e($pageBtn) ?>" href="<?= e($buildUrl($page + 1)) ?>">Next</a>
            <?php else: ?>
                <span class="<?= e($pageBtnDisabled) ?>">Next</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php
}

function qf_sheet_styles(): void
{
    ?>
    <style>
        .qf-form {
            --qf-ink: #17458f;
            --qf-ink-body: #0f172a;
            --qf-sheet: #DCE6F7;
            --qf-paper: #ffffff;
            --qf-titlebar: #C6E0B4;
            --qf-head: #FFF2CC;
            --qf-note: #EAF0FB;
            --qf-tag: #ef7d1a;
            --qf-focus: #f97316;
            --qf-locked: #e5e7eb;
        }
        .dark .qf-form {
            --qf-ink: #8eb6ff;
            --qf-ink-body: hsl(var(--foreground));
            --qf-sheet: hsl(219 33% 14%);
            --qf-paper: hsl(var(--card));
            --qf-titlebar: hsl(142 25% 18%);
            --qf-head: hsl(45 40% 18%);
            --qf-note: hsl(219 28% 16%);
            --qf-tag: #ff7a38;
            --qf-focus: #ff7a38;
            --qf-locked: hsl(var(--muted));
        }
        .qf-form .qf-sheet { background: var(--qf-sheet); border: 1px solid var(--qf-ink); padding: 14px; }
        .qf-form .qf-header { display: flex; align-items: center; justify-content: center; gap: 12px; }
        .qf-form .qf-emblem { width: 64px; height: 50px; overflow: hidden; flex: none; }
        .qf-form .qf-emblem img { width: 64px; height: auto; display: block; }
        .qf-form .qf-company-name { color: var(--qf-ink); font-weight: 800; font-size: 20px; line-height: 1.05; letter-spacing: 0.02em; }
        .qf-form .qf-company-tag { color: var(--qf-tag); font-weight: 800; font-size: 16px; line-height: 1.15; letter-spacing: 0.02em; }
        .qf-form .qf-titlebar { margin-top: 10px; background: var(--qf-titlebar); padding: 6px 8px; text-align: center; border: 1px solid var(--qf-ink); }
        .qf-form .qf-title { color: var(--qf-ink); font-weight: 800; font-size: 15px; letter-spacing: 0.03em; }
        .qf-form .qf-subtitle { color: var(--qf-ink); font-weight: 700; font-size: 10px; letter-spacing: 0.02em; }
        .qf-form .qf-meta { margin-top: 10px; display: grid; grid-template-columns: 1fr; gap: 6px 28px; font-size: 11px; color: var(--qf-ink); }
        .qf-form .qf-row { display: flex; align-items: flex-end; gap: 6px; }
        .qf-form .qf-row strong { font-weight: 800; white-space: nowrap; }
        .qf-form .qf-line { flex: 1; border-bottom: 1px solid var(--qf-ink); min-height: 15px; color: var(--qf-ink-body); font-weight: 600; }
        .qf-form .qf-line input { width: 100%; border: 0; background: transparent; color: var(--qf-ink-body); font-weight: 600; font-size: 12px; padding: 0; }
        .qf-form .qf-line input:focus { outline: 2px solid var(--qf-focus); outline-offset: 1px; background: var(--qf-paper); }
        .qf-form .form-table { margin-top: 10px; width: 100%; table-layout: fixed; border-collapse: collapse; background: var(--qf-paper); border: 1px solid var(--qf-ink); }
        .qf-form .form-table th,
        .qf-form .form-table td { border: 1px solid var(--qf-ink); padding: 5px 6px; vertical-align: middle; font-size: 12px; color: var(--qf-ink-body); }
        .qf-form .form-table thead th,
        .qf-form .form-table tr.qf-section-head th { background: var(--qf-head); color: var(--qf-ink); font-weight: 800; text-align: center; }
        .qf-form .qf-col-time { width: 9.25rem; }
        .qf-form .qf-col-task { width: auto; }
        .qf-form .qf-col-qty { width: 3.25rem; }
        .qf-form .qf-col-pct { width: 2.75rem; }
        .qf-form .qf-col-rem { width: 7.5rem; }
        .qf-form .slot-cell { color: var(--qf-ink); font-weight: 800; text-align: center; white-space: nowrap; line-height: 1.25; }
        .qf-form .task-cell { min-height: 2.4rem; text-align: left; color: var(--qf-ink-body); }
        .qf-form .qty-cell,
        .qf-form .pct-cell { text-align: center; }
        .qf-form .rem-cell { text-align: left; }
        .qf-form .qf-note { margin-top: 12px; border: 1.5px solid var(--qf-ink); background: var(--qf-note); color: var(--qf-ink); font-style: italic; font-size: 10px; line-height: 1.45; padding: 6px 8px; }
        .qf-form .qf-footer { margin-top: 8px; display: flex; justify-content: space-between; color: var(--qf-ink); font-style: italic; font-weight: 700; font-size: 10px; }
        .qf-form .form-table input,
        .qf-form .form-table textarea {
            width: 100%;
            border: 0;
            border-radius: 0;
            padding: 2px 4px;
            font-size: 12px;
            background: transparent;
            color: var(--qf-ink-body);
            box-shadow: none;
        }
        .qf-form .form-table textarea { min-height: 40px; resize: vertical; }
        .qf-form .form-table input:focus,
        .qf-form .form-table textarea:focus { outline: 2px solid var(--qf-focus); outline-offset: -1px; background: var(--qf-paper); }
        .qf-form .form-table input.is-locked,
        .qf-form .form-table textarea.is-locked {
            background: var(--qf-locked);
            cursor: not-allowed;
            color: hsl(var(--muted-foreground));
        }
        @media (min-width: 640px) { .qf-form .qf-meta { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 480px) {
            .qf-form .qf-company-name { font-size: 15px; }
            .qf-form .qf-company-tag { font-size: 12px; }
            .qf-form .qf-emblem { width: 48px; height: 38px; }
            .qf-form .qf-emblem img { width: 48px; }
        }
    </style>
    <?php
}

/**
 * @param array{draft?:bool,can_submit?:bool,submit_opens_at?:int,submit_closes_at?:int,draft_saved_at?:string} $options
 *   draft: show "Save draft"; can_submit: false locks Submit until submit_opens_at (Unix time);
 *   submit_closes_at locks it again once the window ends.
 */
function render_qf_report_form(string $action, string $variant, string $date, array $rows, array $staff, bool $readonly = false, string $submitLabel = 'Submit', array $options = []): void
{
    $allowDraft = !empty($options['draft']);
    $canSubmit = $options['can_submit'] ?? true;
    $opensAt = (int) ($options['submit_opens_at'] ?? 0);
    $closesAt = (int) ($options['submit_closes_at'] ?? 0);
    $clockLabel = static fn(int $ts): string => (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone(app_timezone()))->format('g:i A');
    $draftSavedAt = (string) ($options['draft_saved_at'] ?? '');
    $slots = time_slots();
    $labels = qf_form_labels();
    $bySlot = [];
    foreach ($rows as $row) {
        $bySlot[(string) $row['time_slot']] = $row;
    }

    $isActual = $variant === 'actual';
    $title = $isActual ? 'DAILY ACCOMPLISHMENT REPORT' : 'DAILY ADVANCE SCOPE OF WORK';
    $subtitle = $isActual ? "(LOG YOUR TODAY'S ACCOMPLISHED SCOPE OF WORK)" : '(LOG YOUR SCOPE OF WORK FOR TOMORROW)';
    $scopeCol = $isActual ? 'ACCOMPLISHED SCOPE OF WORK' : 'TASK LIST';
    $note = qf_note($variant);
    $name = (string) ($staff['name'] ?? '');
    $dept = (string) ($staff['department_name'] ?? '');
    $position = user_position($staff);
    try {
        $dateFmt = (new DateTimeImmutable($date))->format($isActual ? 'F j, Y' : 'm/d/y');
    } catch (Throwable $e) {
        $dateFmt = $date;
    }

    // One continuous table like the Excel QF sheet (morning + afternoon share column widths).
    $renderSheet = static function () use ($slots, $labels, $bySlot, $scopeCol, $readonly, $title, $subtitle, $note, $name, $dept, $position, $dateFmt): void {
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

            <table class="form-table">
                <colgroup>
                    <col class="qf-col-time">
                    <col class="qf-col-task">
                    <col class="qf-col-qty">
                    <col class="qf-col-pct">
                    <col class="qf-col-rem">
                </colgroup>
                <thead>
                    <tr>
                        <th class="slot-cell">TIME (MORNING)</th>
                        <th><?= e($scopeCol) ?></th>
                        <th>QTY</th>
                        <th>%</th>
                        <th>REMARKS</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($slots as $i => $slot): ?>
                    <?php if ($i === 4): ?>
                        <tr class="qf-section-head">
                            <th class="slot-cell">TIME (AFTERNOON)</th>
                            <th><?= e($scopeCol) ?></th>
                            <th>QTY</th>
                            <th>%</th>
                            <th>REMARKS</th>
                        </tr>
                    <?php endif; ?>
                    <?php $row = $bySlot[$slot] ?? null; ?>
                    <tr>
                        <td class="slot-cell"><?= e($labels[$slot] ?? $slot) ?></td>
                        <?php if ($readonly): ?>
                            <td class="task-cell"><?= nl2br(e($row['scope_of_work'] ?? '')) ?></td>
                            <td class="qty-cell"><?= e($row['qty'] ?? '') ?></td>
                            <td class="pct-cell"><?= e($row['percent'] ?? '') ?></td>
                            <td class="rem-cell"><?= nl2br(e($row['remarks'] ?? '')) ?></td>
                        <?php else: ?>
                            <td class="task-cell"><textarea name="scope[<?= $i ?>]" maxlength="1000" rows="2"><?= e($row['scope_of_work'] ?? '') ?></textarea></td>
                            <td class="qty-cell"><input type="text" name="qty[<?= $i ?>]" maxlength="40" value="<?= e($row['qty'] ?? '') ?>"></td>
                            <td class="pct-cell"><input type="text" name="percent[<?= $i ?>]" maxlength="7" inputmode="decimal" pattern="\s*\d{1,3}(\.\d{1,2})?\s*%?\s*" title="A number from 0 to 100, e.g. 80 or 100%" value="<?= e($row['percent'] ?? '') ?>"></td>
                            <td class="rem-cell"><textarea name="remarks[<?= $i ?>]" maxlength="1000" rows="2"><?= e($row['remarks'] ?? '') ?></textarea></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <p class="qf-note"><?= nl2br(e($note)) ?></p>
            <div class="qf-footer">
                <span>QF-HR-061</span>
                <span>Rev 02</span>
                <span>EFF: 02/10/2025</span>
            </div>
        </div>
        <?php
    };
    qf_sheet_styles();
    ?>
    <section class="<?= e(ui_panel()) ?> qf-form">
        <?php if ($readonly): ?>
            <!-- Mobile read cards -->
            <div class="space-y-3 sm:hidden">
                <?php foreach ($slots as $slot): ?>
                    <?php $row = $bySlot[$slot] ?? null; ?>
                    <article class="rounded-xl border border-border bg-muted/40 p-3">
                        <div class="mb-2 text-sm font-bold text-accent"><?= e($labels[$slot] ?? $slot) ?></div>
                        <div class="text-xs font-semibold uppercase text-muted-foreground"><?= e($scopeCol) ?></div>
                        <div class="mt-1 text-sm text-foreground"><?= nl2br(e($row['scope_of_work'] ?? '') ?: '—') ?></div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-sm text-foreground">
                            <div><span class="text-xs font-semibold text-muted-foreground">QTY</span><div><?= e($row['qty'] ?? '') ?: '—' ?></div></div>
                            <div><span class="text-xs font-semibold text-muted-foreground">%</span><div><?= e($row['percent'] ?? '') ?: '—' ?></div></div>
                        </div>
                        <?php if (($row['remarks'] ?? '') !== ''): ?>
                            <div class="mt-2 text-xs text-muted-foreground"><?= nl2br(e($row['remarks'])) ?></div>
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
                        <article class="rounded-xl border border-border bg-card p-3 shadow-sm">
                            <div class="mb-3 rounded-lg bg-accent/15 px-3 py-2 text-sm font-bold text-foreground"><?= e($labels[$slot] ?? $slot) ?></div>
                            <label class="<?= e(ui_label()) ?>"><?= e($scopeCol) ?>
                                <textarea class="<?= e(ui_input()) ?> min-h-[72px]" name="scope[<?= $i ?>]" maxlength="1000" rows="3"><?= e($row['scope_of_work'] ?? '') ?></textarea>
                            </label>
                            <div class="mt-3 grid grid-cols-2 gap-3">
                                <label class="<?= e(ui_label()) ?>">QTY
                                    <input class="<?= e(ui_input()) ?>" type="text" name="qty[<?= $i ?>]" maxlength="40" value="<?= e($row['qty'] ?? '') ?>">
                                </label>
                                <label class="<?= e(ui_label()) ?>">%
                                    <input class="<?= e(ui_input()) ?>" type="text" name="percent[<?= $i ?>]" maxlength="7" inputmode="decimal" pattern="\s*\d{1,3}(\.\d{1,2})?\s*%?\s*" title="A number from 0 to 100, e.g. 80 or 100%" value="<?= e($row['percent'] ?? '') ?>">
                                </label>
                            </div>
                            <label class="<?= e(ui_label()) ?> mt-3">Remarks
                                <textarea class="<?= e(ui_input()) ?> min-h-[56px]" name="remarks[<?= $i ?>]" maxlength="1000" rows="2"><?= e($row['remarks'] ?? '') ?></textarea>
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

                <div class="sticky bottom-0 z-20 -mx-4 mt-4 flex flex-col items-center gap-2 border-t border-border bg-card/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                    <div class="flex flex-wrap justify-center gap-2">
                        <?php if ($allowDraft): ?>
                            <button type="submit" name="action" value="save_draft" formnovalidate class="<?= e(ui_btn('secondary')) ?>">Save draft</button>
                        <?php endif; ?>
                        <button type="submit" name="action" value="save" class="<?= e(ui_btn()) ?>" data-qf-submit
                            data-label="<?= e($submitLabel) ?>" data-server-now="<?= time() ?>"
                            <?php if ($closesAt): ?>data-close-at="<?= $closesAt ?>" data-close-label="<?= e('Closed at ' . $clockLabel($closesAt)) ?>"<?php endif; ?>
                            <?php if (!$canSubmit): ?>disabled data-open-at="<?= $opensAt ?>"<?php endif; ?>>
                            <?= e($canSubmit ? $submitLabel : $submitLabel . ' · opens ' . ($opensAt ? $clockLabel($opensAt) : 'later')) ?>
                        </button>
                    </div>
                    <?php if ($allowDraft): ?>
                        <p class="text-center text-xs text-muted-foreground" data-qf-draft-status>
                            <?= $draftSavedAt !== '' ? 'Draft saved ' . e($draftSavedAt) . '.' : 'Your work saves automatically as you type.' ?>
                        </p>
                    <?php endif; ?>
                </div>
                <script>
                    (function () {
                        var form = document.currentScript.closest('form');
                        var status = form.querySelector('[data-qf-draft-status]');
                        var autosave = status !== null;
                        var dirty = false;
                        var inflight = false;
                        var again = false;
                        var debounce = null;

                        function saveDraft() {
                            if (!autosave || !dirty) { return; }
                            if (inflight) { again = true; return; }
                            inflight = true;
                            dirty = false;
                            status.textContent = 'Saving draft…';
                            var body = new FormData(form);
                            body.set('action', 'save_draft');
                            body.set('autosave', '1');
                            fetch(form.getAttribute('action'), { method: 'POST', body: body, credentials: 'same-origin', keepalive: true })
                                .then(function (r) { return r.json(); })
                                .then(function (res) {
                                    if (res.ok) {
                                        status.textContent = 'Draft saved automatically at ' + res.saved_at + '.';
                                    } else {
                                        autosave = false;
                                        status.textContent = res.message || 'Could not save the draft.';
                                    }
                                })
                                .catch(function () {
                                    dirty = true;
                                    status.textContent = 'Could not save — check your connection or reload the page. Your text is still here.';
                                })
                                .then(function () {
                                    inflight = false;
                                    if (again) { again = false; saveDraft(); }
                                });
                        }

                        form.addEventListener('input', function () {
                            dirty = true;
                            if (autosave) {
                                clearTimeout(debounce);
                                debounce = setTimeout(saveDraft, 1500);
                            }
                        });
                        form.addEventListener('submit', function () { dirty = false; autosave = false; clearTimeout(debounce); });
                        document.addEventListener('visibilitychange', function () {
                            if (document.visibilityState === 'hidden') { saveDraft(); }
                        });
                        window.addEventListener('beforeunload', function (e) {
                            if (dirty || inflight) {
                                saveDraft();
                                e.preventDefault();
                                e.returnValue = '';
                            }
                        });

                        var btn = form.querySelector('[data-qf-submit]');
                        if (!btn || !(btn.hasAttribute('data-open-at') || btn.hasAttribute('data-close-at'))) { return; }
                        var openAt = parseInt(btn.getAttribute('data-open-at') || '0', 10) * 1000;
                        var closeAt = parseInt(btn.getAttribute('data-close-at') || '0', 10) * 1000;
                        var offset = parseInt(btn.getAttribute('data-server-now'), 10) * 1000 - Date.now();
                        var timer = setInterval(function () {
                            var now = Date.now() + offset;
                            if (closeAt && now > closeAt) {
                                form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
                                btn.textContent = btn.getAttribute('data-close-label');
                                dirty = false;
                                autosave = false;
                                clearInterval(timer);
                            } else if (openAt && now >= openAt && btn.disabled) {
                                btn.disabled = false;
                                btn.textContent = btn.getAttribute('data-label');
                            }
                        }, 5000);
                    })();
                </script>
            </form>
        <?php endif; ?>
    </section>
    <?php
}

/**
 * Paper form: Scope of Work / Overtime Accomplishment Report.
 *
 * @param array<string,mixed> $report existing row or empty header fields
 * @param list<array<string,mixed>> $rows
 */
function render_overtime_form(string $action, string $date, array $report, array $rows, array $staff, bool $readonly = false, string $submitLabel = 'Submit overtime'): void
{
    $slots = overtime_slots();
    $bySlot = [];
    foreach ($rows as $row) {
        $bySlot[(string) $row['time_slot']] = $row;
    }
    if ($readonly) {
        // Reports filed under older overtime hours keep showing their extra rows.
        $legacy = [];
        foreach ($rows as $row) {
            $slot = (string) $row['time_slot'];
            if (!in_array($slot, $slots, true) && trim((string) ($row['scope_of_work'] ?? '')) !== '') {
                $legacy[] = $slot;
            }
        }
        $slots = array_merge($legacy, $slots);
    }
    $window = overtime_window_label();
    $timeMin = sprintf('%02d:00', OVERTIME_START_HOUR);
    $timeMax = sprintf('%02d:00', OVERTIME_END_HOUR);
    $name = (string) ($staff['name'] ?? '');
    $position = user_position($staff);
    $dept = (string) ($staff['department_name'] ?? '');
    $project = (string) ($report['project'] ?? '');
    $requestedBy = (string) ($report['requested_by'] ?? '');
    $timeIn = substr((string) ($report['time_in'] ?? ''), 0, 5);
    $timeOut = substr((string) ($report['time_out'] ?? ''), 0, 5);
    $approvedName = trim((string) ($report['approved_name'] ?? ''));
    $status = (string) ($report['status'] ?? '');
    try {
        $dateFmt = (new DateTimeImmutable($date))->format('F j, Y');
    } catch (Throwable $e) {
        $dateFmt = $date;
    }
    $approvedLabel = $approvedName !== '' ? $approvedName : ($status === 'pending' ? 'Pending' : '');
    $sheet = static function (bool $editing) use ($slots, $bySlot, $name, $dept, $position, $dateFmt, $project, $requestedBy, $timeIn, $timeOut, $approvedLabel, $window, $timeMin, $timeMax): void {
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
                <div class="qf-title">SCOPE OF WORK / OVERTIME ACCOMPLISHMENT REPORT</div>
                <div class="qf-subtitle">(LOG YOUR OVERTIME SCOPE OF WORK · <?= e($window) ?>)</div>
            </div>
            <div class="qf-meta">
                <div class="qf-row"><strong>NAME:</strong><span class="qf-line"><?= e($name) ?></span></div>
                <div class="qf-row"><strong>DATE:</strong><span class="qf-line"><?= e($dateFmt) ?></span></div>
                <div class="qf-row"><strong>DEPARTMENT / PROJECT SITE:</strong><span class="qf-line"><?= e($dept) ?></span></div>
                <div class="qf-row"><strong>POSITION:</strong><span class="qf-line"><?= e($position) ?></span></div>
                <div class="qf-row"><strong>PROJECT:</strong><span class="qf-line"><?php if ($editing): ?><input type="text" name="project" value="<?= e($project) ?>" maxlength="160"><?php else: ?><?= e($project) ?><?php endif; ?></span></div>
                <div class="qf-row"><strong>REQUESTED BY:</strong><span class="qf-line"><?php if ($editing): ?><input type="text" name="requested_by" value="<?= e($requestedBy) ?>" maxlength="120" required><?php else: ?><?= e($requestedBy) ?><?php endif; ?></span></div>
            </div>
            <table class="form-table">
                <colgroup>
                    <col class="qf-col-time">
                    <col class="qf-col-task">
                    <col class="qf-col-qty">
                    <col class="qf-col-pct">
                    <col class="qf-col-rem">
                </colgroup>
                <thead>
                    <tr>
                        <th class="slot-cell">TIME (EVENING)</th>
                        <th>ACCOMPLISHED SCOPE OF WORK</th>
                        <th>QTY</th>
                        <th>%</th>
                        <th>REMARKS</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($slots as $i => $slot): ?>
                    <?php $row = $bySlot[$slot] ?? null; ?>
                    <tr>
                        <td class="slot-cell"><?= e($slot) ?></td>
                        <?php if ($editing): ?>
                            <td class="task-cell"><textarea name="scope[<?= $i ?>]" maxlength="1000" rows="2"><?= e((string) ($row['scope_of_work'] ?? '')) ?></textarea></td>
                            <td class="qty-cell"><input type="text" name="qty[<?= $i ?>]" maxlength="40" value="<?= e((string) ($row['qty'] ?? '')) ?>"></td>
                            <td class="pct-cell"><input type="text" name="percent[<?= $i ?>]" maxlength="7" inputmode="decimal" pattern="\s*\d{1,3}(\.\d{1,2})?\s*%?\s*" title="A number from 0 to 100, e.g. 80 or 100%" value="<?= e((string) ($row['percent'] ?? '')) ?>"></td>
                            <td class="rem-cell"><textarea name="remarks[<?= $i ?>]" maxlength="1000" rows="2"><?= e((string) ($row['remarks'] ?? '')) ?></textarea></td>
                        <?php else: ?>
                            <td class="task-cell"><?= nl2br(e((string) ($row['scope_of_work'] ?? ''))) ?></td>
                            <td class="qty-cell"><?= e((string) ($row['qty'] ?? '')) ?></td>
                            <td class="pct-cell"><?= e((string) ($row['percent'] ?? '')) ?></td>
                            <td class="rem-cell"><?= nl2br(e((string) ($row['remarks'] ?? ''))) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="qf-meta">
                <div class="qf-row"><strong>TIME-IN:</strong><span class="qf-line"><?php if ($editing): ?><input type="time" name="time_in" value="<?= e($timeIn) ?>" min="<?= e($timeMin) ?>" max="<?= e($timeMax) ?>" required><?php else: ?><?= e($timeIn) ?><?php endif; ?></span></div>
                <div class="qf-row"><strong>TIME-OUT:</strong><span class="qf-line"><?php if ($editing): ?><input type="time" name="time_out" value="<?= e($timeOut) ?>" min="<?= e($timeMin) ?>" max="<?= e($timeMax) ?>" required><?php else: ?><?= e($timeOut) ?><?php endif; ?></span></div>
                <div class="qf-row"><strong>APPLIED BY:</strong><span class="qf-line"><?= e($name) ?></span></div>
                <div class="qf-row"><strong>APPROVED BY:</strong><span class="qf-line"><?= e($approvedLabel) ?></span></div>
            </div>
            <p class="qf-note">NOTE: For each accomplished scope of work which is not 100%, write remarks as to why such work is not completely done. Brackets are NOT ALLOWED. Submit no later than 12nn the following day.</p>
            <div class="qf-footer">
                <span>OVERTIME</span>
                <span><?= e($window) ?></span>
                <span>DUE 12NN NEXT DAY</span>
            </div>
        </div>
        <?php
    };
    qf_sheet_styles();
    ?>
    <section class="<?= e(ui_panel()) ?> qf-form">
        <?php if ($readonly): ?>
            <div class="hidden overflow-x-auto sm:block">
                <?php $sheet(false); ?>
            </div>
            <div class="space-y-3 sm:hidden">
                <?php foreach ($slots as $slot): ?>
                    <?php $row = $bySlot[$slot] ?? null; ?>
                    <article class="rounded-xl border border-border bg-muted/40 p-3">
                        <div class="mb-2 text-sm font-bold text-accent"><?= e($slot) ?></div>
                        <div class="text-sm text-foreground"><?= nl2br(e((string) ($row['scope_of_work'] ?? '')) ?: '—') ?></div>
                        <div class="mt-2 grid grid-cols-2 gap-2 text-sm text-foreground">
                            <div><span class="text-xs font-semibold text-muted-foreground">QTY</span><div><?= e((string) ($row['qty'] ?? '')) ?: '—' ?></div></div>
                            <div><span class="text-xs font-semibold text-muted-foreground">%</span><div><?= e((string) ($row['percent'] ?? '')) ?: '—' ?></div></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <form method="post" action="<?= e($action) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="report_date" value="<?= e($date) ?>">
                <div class="overflow-x-auto">
                    <?php $sheet(true); ?>
                </div>
                <div class="sticky bottom-0 z-20 -mx-4 mt-4 flex justify-center border-t border-border bg-card/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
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
        'matched' => 'bg-primary/5',
        'changed' => 'bg-amber-50',
        'missing_actual' => 'bg-destructive/5',
        'no_advance' => 'bg-muted/50',
        'empty' => 'bg-muted/30',
    ];
    $cardBorder = [
        'matched' => 'border-primary/20',
        'changed' => 'border-amber-300',
        'missing_actual' => 'border-destructive/20',
        'no_advance' => 'border-border',
        'empty' => 'border-border',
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
            $bg = $rowBg[$row['status']] ?? 'bg-card';
            $border = $cardBorder[$row['status']] ?? 'border-border';
            ?>
            <article class="rounded-lg border p-3 <?= e($bg . ' ' . $border) ?>">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-semibold text-foreground"><?= e($row['time_slot']) ?></div>
                    <?= ui_pill($row['status'], str_replace('_', ' ', $row['status'])) ?>
                </div>
                <div class="grid gap-3">
                    <div class="rounded-md bg-card/70 p-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Advance</div>
                        <?php if ($a): ?>
                            <div class="mt-1 text-sm font-medium text-foreground"><?= e($a['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-muted-foreground">QTY: <?= e($a['qty'] ?: '—') ?> · %: <?= e($a['percent'] ?: '—') ?></div>
                        <?php else: ?>
                            <div class="mt-1 text-sm text-muted-foreground">—</div>
                        <?php endif; ?>
                    </div>
                    <div class="rounded-md bg-card/70 p-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Accomplishment</div>
                        <?php if ($b): ?>
                            <div class="mt-1 text-sm font-medium text-foreground"><?= e($b['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-muted-foreground">QTY: <?= e($b['qty'] ?: '—') ?> · %: <?= e($b['percent'] ?: '—') ?></div>
                        <?php else: ?>
                            <div class="mt-1 text-sm text-muted-foreground">—</div>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Desktop match table -->
    <div class="hidden overflow-x-auto rounded-lg border border-border md:block">
        <table class="w-full min-w-[800px] border-collapse">
            <thead>
                <tr>
                    <th class="<?= e(ui_th()) ?>">TIME</th>
                    <th class="<?= e(ui_th()) ?>">STATUS</th>
                    <th class="<?= e(ui_th()) ?>">ADVANCE (Planned)</th>
                    <th class="<?= e(ui_th()) ?>">ACCOMPLISHMENT</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($match['rows'] as $row): ?>
                <?php
                $a = $row['advance'];
                $b = $row['actual'];
                $bg = $rowBg[$row['status']] ?? 'bg-card';
                ?>
                <tr class="<?= e($bg) ?>">
                    <td class="<?= e(ui_td()) ?> whitespace-nowrap font-semibold"><?= e($row['time_slot']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= ui_pill($row['status'], str_replace('_', ' ', $row['status'])) ?></td>
                    <td class="<?= e(ui_td()) ?>">
                        <?php if ($a): ?>
                            <div class="font-medium text-foreground"><?= e($a['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-muted-foreground">QTY: <?= e($a['qty'] ?: '—') ?> · %: <?= e($a['percent'] ?: '—') ?></div>
                            <?php if ($a['remarks'] !== ''): ?><div class="mt-1 text-xs text-muted-foreground"><?= e($a['remarks']) ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted-foreground">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="<?= e(ui_td()) ?>">
                        <?php if ($b): ?>
                            <div class="font-medium text-foreground"><?= e($b['scope_of_work'] ?: '—') ?></div>
                            <div class="mt-1 text-xs text-muted-foreground">QTY: <?= e($b['qty'] ?: '—') ?> · %: <?= e($b['percent'] ?: '—') ?></div>
                            <?php if ($b['remarks'] !== ''): ?><div class="mt-1 text-xs text-muted-foreground"><?= e($b['remarks']) ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted-foreground">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
