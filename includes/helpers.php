<?php
declare(strict_types=1);

function detect_app_env(): string
{
    $forced = getenv('DASW_ENV');
    if ($forced === 'local' || $forced === 'live') {
        return $forced;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || PHP_SAPI === 'cli') {
        return 'local';
    }
    // Drop :port so "192.168.1.10:80" still counts as this PC.
    $hostname = preg_replace('/:\d+$/', '', $host) ?? $host;
    if (
        str_contains($hostname, 'localhost')
        || $hostname === '::1'
        || str_starts_with($hostname, '127.')
        || str_ends_with($hostname, '.local')
        || is_private_lan_host($hostname)
    ) {
        return 'local';
    }

    return 'live';
}

/** True for office/home addresses (10.x, 172.16–31.x, 192.168.x), so a laptop on the LAN still uses the local database. */
function is_private_lan_host(string $hostname): bool
{
    if (filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
        return false;
    }
    return filter_var(
        $hostname,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) === false;
}

function app_config(): array
{
    static $config;
    if ($config === null) {
        $base = require __DIR__ . '/../config/app.php';
        $localFile = __DIR__ . '/../config/app.local.php';
        $override = [];
        if (is_file($localFile)) {
            $loaded = require $localFile;
            if (is_array($loaded)) {
                $override = $loaded;
            }
        }

        $env = detect_app_env();
        $envSetting = $override['env'] ?? 'auto';
        if ($envSetting === 'local' || $envSetting === 'live') {
            $env = $envSetting;
        }

        // Dual-env shape: local + live blocks
        if (isset($override['local']) || isset($override['live'])) {
            $block = $override[$env] ?? $override['local'] ?? [];
            $config = array_replace_recursive($base, is_array($block) ? $block : []);
        } elseif ($override !== []) {
            // Legacy flat app.local.php: apply only on live so XAMPP keeps local defaults
            $config = $env === 'live'
                ? array_replace_recursive($base, $override)
                : $base;
        } else {
            $config = $base;
        }

        $config['resolved_env'] = $env;
    }
    return $config;
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) (app_config()['base_path'] ?? '/DASW'), '/');
    $path = ltrim($path, '/');
    if ($path === '') {
        return $base . '/';
    }
    return $base . '/' . $path;
}

/** Cache-busted URL for a local static asset (appends ?v=<file mtime>). */
function asset_url(string $rel): string
{
    $rel = ltrim($rel, '/');
    $mtime = @filemtime(dirname(__DIR__) . '/' . $rel);
    return base_url($rel) . ($mtime ? '?v=' . $mtime : '');
}

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config()['db'];
    $host = (string) ($cfg['host'] ?? '127.0.0.1');
    $name = (string) ($cfg['name'] ?? '');
    $user = (string) ($cfg['user'] ?? '');
    $pass = (string) ($cfg['pass'] ?? '');
    $charset = (string) ($cfg['charset'] ?? 'utf8mb4');
    $port = (int) ($cfg['port'] ?? 3306);
    $sslMode = (string) ($cfg['ssl_mode'] ?? '');
    $sslCa = (string) ($cfg['ssl_ca'] ?? '');
    $sslCert = (string) ($cfg['ssl_cert'] ?? '');
    $sslKey = (string) ($cfg['ssl_key'] ?? '');

    // InfinityFree: never use localhost — use sql###.infinityfree.com from the panel
    if ($host === 'localhost' || $host === '127.0.0.1') {
        if (isset($_SERVER['HTTP_HOST']) && str_contains((string) $_SERVER['HTTP_HOST'], 'infinityfree')) {
            throw new RuntimeException(
                'InfinityFree requires the MySQL hostname from Client Area → MySQL Databases (e.g. sql201.infinityfree.com), not localhost.'
            );
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $host,
        $port,
        $name,
        $charset
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // true = more compatible on shared hosts / MariaDB
        PDO::ATTR_EMULATE_PREPARES => true,
    ];

    // Aiven and other SSL-required databases
    if ($sslMode === 'REQUIRED' || $sslCa !== '') {
        if ($sslCa !== '' && is_file($sslCa)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        }
        if ($sslCert !== '' && is_file($sslCert)) {
            $options[PDO::MYSQL_ATTR_SSL_CERT] = $sslCert;
        }
        if ($sslKey !== '' && is_file($sslKey)) {
            $options[PDO::MYSQL_ATTR_SSL_KEY] = $sslKey;
        }
        // If no CA cert provided, use REQUIRE without verification (less secure but works for testing)
        if ($sslCa === '') {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        throw new RuntimeException(
            'MySQL connect failed (' . $host . ' / ' . $name . '): ' . $e->getMessage(),
            (int) $e->getCode(),
            $e
        );
    }

    return $pdo;
}

function time_slots(): array
{
    return [
        '8:00 - 9:00am',
        '9:00 - 10:00am',
        '10:00 - 11am',
        '11:00 - 12:00nn',
        '1:00 - 2:00pm',
        '2:00 - 3:00pm',
        '3:00 - 4:00pm',
        '4:00 - 5:00pm',
    ];
}

/** Display labels for the QF-HR-061 form, keyed by the canonical time slot. */
function qf_form_labels(): array
{
    return [
        '8:00 - 9:00am' => '8:00 - 9:00 AM',
        '9:00 - 10:00am' => '9:00 - 10:00 AM',
        '10:00 - 11am' => '10:00 - 11:00 AM',
        '11:00 - 12:00nn' => '11:00 - 12:00 NN',
        '1:00 - 2:00pm' => '1:00 - 2:00 PM',
        '2:00 - 3:00pm' => '2:00 - 3:00 PM',
        '3:00 - 4:00pm' => '3:00 - 4:00 PM',
        '4:00 - 5:00pm' => '4:00 - 5:00 PM',
    ];
}

/** The fixed NOTE text printed at the bottom of each half of QF-HR-061. */
function qf_note(string $variant): string
{
    if ($variant === 'actual') {
        return "NOTE: Upon completing your assigned objectives, please document and update your scope of work report to ensure transparency and project alignment. Accurately reporting completed tasks assists management in tracking project milestones, assessing resource allocation, and maintaining professional accountability. Please submit your Daily Accomplishment Report the same day, from " . dar_opens_label() . ' to ' . dar_closes_label() . ' only. After ' . dar_closes_label() . ' it can no longer be submitted.';
    }
    return "NOTE: Utilizing a daily to-do list report optimizes time management, minimizes operational stress, and ensures effective task tracking across key responsibilities. Documenting objectives fosters greater prioritization and professional accountability throughout the workday.\nPlease submit your Advance the same day only, from 12:00 AM to 8:00 AM. After 8:00 AM it can no longer be submitted.";
}

/** Settings row, read once per request (pass $refresh after saving to re-read). */
function get_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    $row = db()->query('SELECT * FROM settings WHERE id = 1')->fetch();
    if (!$row) {
        throw new RuntimeException('Settings row missing. Run sql/schema.sql.');
    }
    if (!isset($row['actual_deadline'])) {
        $row['actual_deadline'] = '17:00:00';
    }
    if (!isset($row['weekend_sat_off'])) {
        $row['weekend_sat_off'] = 1;
    }
    if (!isset($row['weekend_sun_off'])) {
        $row['weekend_sun_off'] = 1;
    }
    return $cache = $row;
}

function app_timezone(): string
{
    return get_settings()['timezone'] ?: 'Asia/Manila';
}

function now_dt(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone(app_timezone()));
}

function today_date(): string
{
    return now_dt()->format('Y-m-d');
}

/** Valid Y-m-d from request, else $default (today if null). */
function request_date(string $key = 'date', ?string $default = null): string
{
    $fallback = $default ?? today_date();
    $v = (string) ($_GET[$key] ?? $_POST[$key] ?? $fallback);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        return $fallback;
    }
    return $v;
}

/**
 * Inclusive from/to range for exports. Accepts from+to, or falls back to date.
 * Caps length so Excel/print stay usable (default 31 days).
 *
 * @return array{0: string, 1: string, 2: list<string>} [from, to, dates]
 */
function request_date_range(int $maxDays = 31): array
{
    $today = today_date();
    $single = request_date('date', $today);
    $from = request_date('from', $single);
    $to = request_date('to', $single);
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }

    $tz = new DateTimeZone(app_timezone());
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $from, $tz);
    $end = DateTimeImmutable::createFromFormat('Y-m-d', $to, $tz);
    if (!$start || !$end) {
        return [$today, $today, [$today]];
    }

    if ((int) $start->diff($end)->days > $maxDays) {
        $end = $start->modify('+' . $maxDays . ' days');
        $to = $end->format('Y-m-d');
    }

    $dates = [];
    for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $dates[] = $d->format('Y-m-d');
    }

    return [$from, $to, $dates];
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
        exit;
    }
    header('Location: ' . base_url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Per-session CSRF token, generated on first use. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to drop into every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Enforce CSRF on the current request. Called globally from bootstrap for POSTs.
 * On mismatch, bounce back to a safe page with an explanatory flash.
 */
function csrf_protect(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    $sent = (string) ($_POST['csrf_token'] ?? '');
    if ($sent !== '' && hash_equals(csrf_token(), $sent)) {
        return;
    }
    if (!headers_sent()) {
        http_response_code(419);
    }
    flash('error', 'Your session expired or the form was invalid. Please try again.');
    redirect(current_user() ? 'dashboard.php' : 'login.php');
}

/** Best-effort client IP (shared hosts often set REMOTE_ADDR only). */
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/**
 * Seconds the caller must still wait before another login attempt, or null if allowed.
 * Fails open if the login_attempts table is missing (fresh, un-migrated install).
 */
function login_lockout_remaining(string $username, string $ip): ?int
{
    $max = 5;
    $windowMinutes = 15;
    // Compute the cutoff in app timezone: attempted_at is written by PHP (now_dt),
    // so comparing against SQL NOW() would skew on hosts whose DB runs in another tz.
    $cutoff = now_dt()->modify('-' . $windowMinutes . ' minutes')->format('Y-m-d H:i:s');
    try {
        $stmt = db()->prepare(
            'SELECT attempted_at FROM login_attempts
             WHERE success = 0 AND (username = ? OR ip_address = ?)
               AND attempted_at >= ?
             ORDER BY attempted_at DESC'
        );
        $stmt->execute([$username, $ip, $cutoff]);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        return null;
    }
    if (count($rows) < $max) {
        return null;
    }
    // Locked from the most recent failure for $windowMinutes.
    $tz = new DateTimeZone(app_timezone());
    $last = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $rows[0]['attempted_at'], $tz);
    if (!$last) {
        return $windowMinutes * 60;
    }
    $unlockAt = $last->modify('+' . $windowMinutes . ' minutes');
    $remaining = $unlockAt->getTimestamp() - now_dt()->getTimestamp();
    return $remaining > 0 ? $remaining : null;
}

/** Record a login attempt. Silently no-ops if the table is missing. */
function record_login_attempt(string $username, string $ip, bool $success): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO login_attempts (username, ip_address, attempted_at, success)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            substr($username, 0, 80),
            $ip,
            now_dt()->format('Y-m-d H:i:s'),
            $success ? 1 : 0,
        ]);
    } catch (Throwable $e) {
        // table not migrated yet — skip throttling rather than block login
    }
}

/** Clear failed attempts after a successful login. */
function clear_login_failures(string $username, string $ip): void
{
    try {
        db()->prepare(
            'DELETE FROM login_attempts WHERE success = 0 AND (username = ? OR ip_address = ?)'
        )->execute([$username, $ip]);
    } catch (Throwable $e) {
        // ignore
    }
}

/** Temporary password: 3 capital letters then 3 digits (e.g. KMP472). */
function generate_temp_password(): string
{
    // Skip O/I/0/1 to avoid mix-ups when reading aloud.
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $digits = '23456789';
    $out = '';
    for ($i = 0; $i < 3; $i++) {
        $out .= $letters[random_int(0, strlen($letters) - 1)];
    }
    for ($i = 0; $i < 3; $i++) {
        $out .= $digits[random_int(0, strlen($digits) - 1)];
    }
    return $out;
}

/** True when password is 3 A–Z letters + 3 digits (temp-password format). */
function is_temp_password_format(string $password): bool
{
    return (bool) preg_match('/^[A-Z]{3}[0-9]{3}$/', $password);
}

/**
 * Normalize / validate Warlen employee ID as username: WISC-000000
 * Accepts "WISC-000123", "wisc-123", or "123" → "WISC-000123"
 */
function normalize_staff_username(string $raw): ?string
{
    $raw = strtoupper(trim($raw));
    if ($raw === '') {
        return null;
    }
    if (preg_match('/^WISC-(\d{1,6})$/', $raw, $m)) {
        return 'WISC-' . str_pad($m[1], 6, '0', STR_PAD_LEFT);
    }
    if (preg_match('/^(\d{1,6})$/', $raw, $m)) {
        return 'WISC-' . str_pad($m[1], 6, '0', STR_PAD_LEFT);
    }
    return null;
}

/**
 * Next Warlen staff username (WISC-000001, WISC-000002, …).
 */
function generate_staff_username(): string
{
    $next = 1;
    try {
        $rows = db()->query(
            "SELECT username FROM users WHERE username LIKE 'WISC-%'"
        )->fetchAll(PDO::FETCH_COLUMN);
        $max = 0;
        foreach ($rows as $u) {
            if (preg_match('/^WISC-(\d{6})$/i', (string) $u, $m)) {
                $n = (int) $m[1];
                if ($n > $max) {
                    $max = $n;
                }
            }
        }
        $next = $max + 1;
    } catch (Throwable $e) {
        $next = 1;
    }

    if ($next < 1) {
        $next = 1;
    }
    if ($next > 999999) {
        $next = 999999;
    }

    for ($i = 0; $i < 50; $i++) {
        $candidate = 'WISC-' . str_pad((string) ($next + $i), 6, '0', STR_PAD_LEFT);
        $chk = db()->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $chk->execute([$candidate]);
        if (!$chk->fetchColumn()) {
            return $candidate;
        }
    }

    return 'WISC-' . str_pad((string) (time() % 1000000), 6, '0', STR_PAD_LEFT);
}

function normalize_text(string $value): string
{
    $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
    return mb_strtolower($value, 'UTF-8');
}

function reminder_lead_minutes(): int
{
    $m = (int) (get_settings()['reminder_lead_minutes'] ?? 60);
    if ($m < 5) {
        $m = 60;
    }
    return min(480, $m);
}

/**
 * @return list<array{level:string,text:string,href:?string}>
 */
function active_reminders(array $user): array
{
    $out = [];
    $today = today_date();
    $settings = get_settings();
    $lead = reminder_lead_minutes() * 60;

    if (($user['role'] ?? '') === 'manager') {
        return $out;
    }

    if (($user['role'] ?? '') !== 'staff') {
        return $out;
    }

    $accomplishment = accomplishment_context($settings);
    if ($accomplishment['open']) {
        $filed = fetch_report((int) $user['id'], $accomplishment['date'], 'actual');
        if (!$filed) {
            $out[] = [
                'level' => 'info',
                'text' => 'Daily Accomplishment Report is open for ' . $accomplishment['date']
                    . '. Submit it between ' . dar_opens_label() . ' and ' . dar_closes_label() . ' today. After ' . dar_closes_label() . ' it can no longer be submitted.',
                'href' => base_url('actual.php'),
            ];
        }
    }

    $overtime = overtime_context();
    if ($overtime['open']) {
        $filedOt = fetch_overtime_report((int) $user['id'], $overtime['date']);
        if (!$filedOt) {
            $out[] = [
                'level' => 'info',
                'text' => 'Overtime accomplishment report is open for ' . $overtime['date']
                    . '. Submit it no later than 12:00 noon the following day.',
                'href' => base_url('overtime.php'),
            ];
        }
    }

    if (!is_working_day($today)) {
        return $out;
    }

    $uid = (int) $user['id'];
    $advance = fetch_report($uid, $today, 'advance');
    $advanceOpen = is_before_deadline($today, $settings['advance_deadline']);

    if (!$advance && $advanceOpen) {
        $left = seconds_until_deadline($today, $settings['advance_deadline']);
        if ($left <= $lead) {
            $out[] = [
                'level' => 'urgent',
                'text' => 'Advance deadline soon (' . format_countdown($left) . '). Submit from 12:00 AM to '
                    . advance_deadline_label($settings) . ' today to mark Present.',
                'href' => base_url('advance.php'),
            ];
        }
    }

    if (!$advance && !$advanceOpen && advance_window($user, $today, $settings) === 'afternoon') {
        $out[] = [
            'level' => 'urgent',
            'text' => 'You missed the ' . advance_deadline_label($settings) . ' cut-off. Submit an afternoon Advance for 1:00 – 5:00 PM by '
                . format_clock(afternoon_advance_cutoff()) . ' to be recorded as Half-day instead of Absent.',
            'href' => base_url('advance.php'),
        ];
    }

    return $out;
}

function pending_late_request_count(): int
{
    try {
        return (int) db()->query(
            "SELECT COUNT(*) FROM late_requests WHERE status = 'pending'"
        )->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * @return array{overall:string,slots:array<string,string>}
 */
function fetch_match_notes(int $userId, string $date): array
{
    $result = ['overall' => '', 'slots' => []];
    try {
        $stmt = db()->prepare(
            'SELECT time_slot, note FROM match_notes WHERE user_id = ? AND note_date = ?'
        );
        $stmt->execute([$userId, $date]);
        foreach ($stmt->fetchAll() as $row) {
            $slot = (string) $row['time_slot'];
            $note = (string) $row['note'];
            if ($slot === '') {
                $result['overall'] = $note;
            } else {
                $result['slots'][$slot] = $note;
            }
        }
    } catch (Throwable $e) {
        // not migrated yet
    }
    return $result;
}

/**
 * @param array<string,string> $slotNotes
 */
function save_match_notes(int $userId, string $date, string $overall, array $slotNotes, int $managerId): void
{
    $pdo = db();
    $now = now_dt()->format('Y-m-d H:i:s');
    $upsert = $pdo->prepare(
        'INSERT INTO match_notes (user_id, note_date, time_slot, note, created_by, updated_at)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE note = VALUES(note), created_by = VALUES(created_by), updated_at = VALUES(updated_at)'
    );
    $delete = $pdo->prepare(
        'DELETE FROM match_notes WHERE user_id = ? AND note_date = ? AND time_slot = ?'
    );

    $overall = trim($overall);
    if ($overall === '') {
        $delete->execute([$userId, $date, '']);
    } else {
        $upsert->execute([$userId, $date, '', $overall, $managerId, $now]);
    }

    foreach ($slotNotes as $slot => $note) {
        $slot = (string) $slot;
        $note = trim((string) $note);
        if ($note === '') {
            $delete->execute([$userId, $date, $slot]);
        } else {
            $upsert->execute([$userId, $date, $slot, $note, $managerId, $now]);
        }
    }
}

function empty_rows(): array
{
    $rows = [];
    foreach (time_slots() as $i => $slot) {
        $rows[] = [
            'time_slot' => $slot,
            'scope_of_work' => '',
            'qty' => '',
            'percent' => '',
            'remarks' => '',
            'sort_order' => $i,
        ];
    }
    return $rows;
}

function fetch_report(int $userId, string $date, string $type): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM reports WHERE user_id = ? AND report_date = ? AND type = ? LIMIT 1'
    );
    $stmt->execute([$userId, $date, $type]);
    $report = $stmt->fetch();
    if (!$report) {
        return null;
    }

    $rowsStmt = db()->prepare(
        'SELECT * FROM report_rows WHERE report_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $rowsStmt->execute([(int) $report['id']]);
    $report['rows'] = $rowsStmt->fetchAll();
    return $report;
}

/** Search text from the query string: one line, spaces collapsed, at most 80 characters. */
function search_query(string $key = 'q'): string
{
    $v = $_GET[$key] ?? '';
    return is_scalar($v) ? mb_substr(clean_line((string) $v), 0, 80) : '';
}

/** Escape LIKE wildcards so typed % and _ are matched literally. */
function like_escape(string $value): string
{
    return addcslashes($value, '\\%_');
}

/**
 * WHERE fragment for a people search. Every word must appear in the name, username, or position
 * (so "juan cruz" finds "Juan Dela Cruz"), and a badge number like "1620" or "wisc 1620" also
 * matches that exact employee ID. Matching ignores case and accents ("pena" finds "Peña").
 *
 * @return array{0:string,1:list<string>} SQL (empty when there is no search) and its parameters
 */
function people_search_sql(string $q, string $alias = 'u'): array
{
    $words = array_slice(array_values(array_filter(preg_split('/\s+/u', $q) ?: [], static fn($w) => $w !== '')), 0, 6);
    if (!$words) {
        return ['', []];
    }
    $parts = [];
    $params = [];
    foreach ($words as $w) {
        $like = '%' . like_escape($w) . '%';
        $parts[] = "($alias.name LIKE ? OR $alias.username LIKE ? OR $alias.position LIKE ?)";
        array_push($params, $like, $like, $like);
    }
    $sql = '(' . implode(' AND ', $parts) . ')';
    $badge = normalize_staff_username(preg_replace('/^wisc[\s-]*/i', '', $q) ?? '');
    if ($badge !== null) {
        $sql = "($sql OR $alias.username = ?)";
        $params[] = $badge;
    }
    return [$sql, $params];
}

/** A department id from the query string, or 0 when missing or not a real department. */
function department_filter(string $key = 'department_id'): int
{
    $id = (int) (is_scalar($_GET[$key] ?? null) ? $_GET[$key] : 0);
    if ($id <= 0) {
        return 0;
    }
    $stmt = db()->prepare('SELECT 1 FROM departments WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ? $id : 0;
}

/**
 * URL for $path with the current filters, minus the ones listed in $drop (page always resets).
 * A drop entry like "status=all" replaces the value instead of removing it.
 */
function filter_url(string $path, array $filters, array $drop = []): string
{
    $set = [];
    $remove = ['page'];
    foreach ($drop as $d) {
        if (str_contains($d, '=')) {
            [$k, $v] = explode('=', $d, 2);
            $set[$k] = $v;
        } else {
            $remove[] = $d;
        }
    }
    $keep = array_filter(
        array_merge(array_diff_key($filters, array_flip($remove)), $set),
        static fn($v) => $v !== null && $v !== '' && $v !== 0 && $v !== '0'
    );
    return base_url($path . ($keep ? '?' . http_build_query($keep) : ''));
}

/** A posted single value as a trimmed string; arrays and other non-scalars become blank. */
function posted_text(array $post, string $key): string
{
    $v = $post[$key] ?? '';
    return is_scalar($v) ? trim((string) $v) : '';
}

/** Single-line text with runs of spaces, tabs, or newlines collapsed to one space. */
function clean_line(string $value): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $value));
}

/** True for a real calendar date in Y-m-d form (rejects 2026-13-45, 2026-02-30). */
function valid_ymd(string $date): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/** Error for a person's full name, or null when it looks valid. */
function person_name_error(string $name): ?string
{
    if ($name === '') {
        return 'Full name is required.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        return 'Full name must be 2 to 120 characters.';
    }
    if (!preg_match("/^\\p{L}[\\p{L}\\p{M} .,'\\-]*$/u", $name)) {
        return 'Full name can only contain letters, spaces, periods, commas, apostrophes, and hyphens.';
    }
    return null;
}

/** How far back HR may set a DASW start date; older dates belong in the hire date. */
const DASW_START_BACKDATE_DAYS = 30;

/** users.hired_on: the company hire date, kept for records only (attendance starts at joined_on). */
function ensure_user_hired_column(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        if (!db()->query("SHOW COLUMNS FROM users LIKE 'hired_on'")->fetch()) {
            db()->exec('ALTER TABLE users ADD COLUMN hired_on DATE NULL AFTER joined_on');
        }
        $ok = true;
    } catch (Throwable $e) {
        $ok = false;
    }
    return $ok;
}

/**
 * Validate HR-entered staff fields (name, department, position, hire date, DASW start date).
 * $currentJoinedOn is the saved start date when editing; keeping it unchanged is always allowed.
 *
 * @return array{0: array{name:string,department_id:int,position:string,joined_on:string,hired_on:?string}, 1: ?string}
 */
function validate_staff_input(array $post, ?string $currentJoinedOn = null): array
{
    $hired = posted_text($post, 'hired_on');
    $clean = [
        'name' => clean_line(posted_text($post, 'name')),
        'department_id' => (int) posted_text($post, 'department_id'),
        'position' => clean_line(posted_text($post, 'position')),
        'joined_on' => posted_text($post, 'joined_on'),
        'hired_on' => $hired === '' ? null : $hired,
        'email' => clean_line(posted_text($post, 'email')),
    ];
    $error = person_name_error($clean['name']);
    if ($error === null) {
        $dept = db()->prepare('SELECT 1 FROM departments WHERE id = ? LIMIT 1');
        $dept->execute([$clean['department_id']]);
        if ($clean['department_id'] <= 0 || !$dept->fetchColumn()) {
            $error = 'Choose a department. Create one under Departments first if needed.';
        }
    }
    if ($error === null && ($clean['position'] === '' || mb_strlen($clean['position']) > 80)) {
        $error = $clean['position'] === '' ? 'Position is required (it prints on the QF forms).' : 'Position must be 80 characters or fewer.';
    }
    if ($error === null && $clean['email'] !== '' && !filter_var($clean['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address, or leave it blank.';
    }
    if ($error === null && $clean['hired_on'] !== null) {
        if (!valid_ymd($clean['hired_on'])) {
            $error = 'Enter a valid hire date, or leave it blank.';
        } elseif ($clean['hired_on'] < '1970-01-01' || $clean['hired_on'] > today_date()) {
            $error = 'Hire date must be between 1970-01-01 and today.';
        }
    }
    if ($error === null) {
        $latest = now_dt()->modify('+90 days')->format('Y-m-d');
        $earliest = now_dt()->modify('-' . DASW_START_BACKDATE_DAYS . ' days')->format('Y-m-d');
        if (!valid_ymd($clean['joined_on'])) {
            $error = 'Enter a valid DASW start date.';
        } elseif ($clean['joined_on'] > $latest) {
            $error = 'DASW start date cannot be later than ' . $latest . '.';
        } elseif ($clean['joined_on'] < $earliest && $clean['joined_on'] !== $currentJoinedOn) {
            $error = 'DASW start date cannot be earlier than ' . $earliest
                . '. It is the day the employee starts using DASW (attendance counts from then). '
                . 'Put an older hiring date such as 2024 or 2025 in Hire date instead.';
        }
    }
    return [$clean, $error];
}

/**
 * Remove automatic Absents (no Advance, not set by HR) that fall on days that are no longer
 * working days — after a holiday is added or a weekend day is turned off.
 */
function cleanup_auto_absent_on_days_off(int $days = 120): int
{
    holiday_dates(true);
    get_settings(true);
    $from = now_dt()->modify('-' . $days . ' days')->format('Y-m-d');
    $stmt = db()->prepare(
        "SELECT DISTINCT attendance_date FROM attendance
         WHERE status = 'absent' AND marked_by IS NULL AND report_id IS NULL AND attendance_date >= ?"
    );
    $stmt->execute([$from]);
    $removed = 0;
    $del = db()->prepare("DELETE FROM attendance WHERE attendance_date = ? AND status = 'absent' AND marked_by IS NULL AND report_id IS NULL");
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $date) {
        if (!is_working_day((string) $date)) {
            $del->execute([$date]);
            $removed += $del->rowCount();
        }
    }
    return $removed;
}

/** A posted list field as trimmed strings; anything that is not a list of scalars becomes blank. */
function posted_list(array $post, string $key): array
{
    $value = $post[$key] ?? [];
    if (!is_array($value)) {
        return [];
    }
    return array_map(static fn($v) => is_scalar($v) ? trim((string) $v) : '', $value);
}

/** Rows for the given time slots from posted scope/qty/percent/remarks lists. */
function report_rows_from_post(array $post, array $slots): array
{
    $scopes = posted_list($post, 'scope');
    $qtys = posted_list($post, 'qty');
    $percents = posted_list($post, 'percent');
    $remarks = posted_list($post, 'remarks');

    $rows = [];
    foreach (array_values($slots) as $i => $slot) {
        $rows[] = [
            'time_slot' => $slot,
            'scope_of_work' => $scopes[$i] ?? '',
            'qty' => $qtys[$i] ?? '',
            'percent' => $percents[$i] ?? '',
            'remarks' => $remarks[$i] ?? '',
            'sort_order' => $i,
        ];
    }
    return $rows;
}

/**
 * Reports of one type for many users on one date, with their rows — two queries instead of two per user.
 *
 * @param list<int> $userIds
 * @return array<int,array> user_id => report (with 'rows')
 */
function fetch_reports_for_users(array $userIds, string $date, string $type): array
{
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    if (!$userIds) {
        return [];
    }
    $ph = implode(',', array_fill(0, count($userIds), '?'));
    $stmt = db()->prepare("SELECT * FROM reports WHERE report_date = ? AND type = ? AND user_id IN ($ph)");
    $stmt->execute(array_merge([$date, $type], $userIds));
    $reports = [];
    $byId = [];
    foreach ($stmt->fetchAll() as $r) {
        $r['rows'] = [];
        $reports[(int) $r['user_id']] = $r;
        $byId[(int) $r['id']] = (int) $r['user_id'];
    }
    if ($byId) {
        $ph = implode(',', array_fill(0, count($byId), '?'));
        $rows = db()->prepare("SELECT * FROM report_rows WHERE report_id IN ($ph) ORDER BY report_id, sort_order, id");
        $rows->execute(array_keys($byId));
        foreach ($rows->fetchAll() as $row) {
            $reports[$byId[(int) $row['report_id']]]['rows'][] = $row;
        }
    }
    return $reports;
}

function rows_from_post(array $post): array
{
    return report_rows_from_post($post, time_slots());
}

/** Percent as a number, or null unless it is 0–100 (accepts "85", "85.5", "85%"). */
function parse_percent(string $value): ?float
{
    $v = trim(rtrim(trim($value), '%'));
    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $v)) {
        return null;
    }
    $n = (float) $v;
    return $n <= 100 ? $n : null;
}

/** Per-row checks shared by the QF forms: no orphan fields, length limits, and a valid %. */
function validate_row_fields(array $row): ?string
{
    $slot = (string) $row['time_slot'];
    $scope = (string) $row['scope_of_work'];
    $qty = (string) $row['qty'];
    $percent = (string) $row['percent'];
    $remarks = (string) $row['remarks'];

    if ($scope === '' && ($qty !== '' || $percent !== '' || $remarks !== '')) {
        return 'Add the scope of work for ' . $slot . ', or clear that row.';
    }
    if (mb_strlen($scope) > 1000) {
        return 'Scope of work for ' . $slot . ' is too long (1000 characters max).';
    }
    if (mb_strlen($qty) > 40) {
        return 'QTY for ' . $slot . ' is too long (40 characters max).';
    }
    if ($percent !== '' && parse_percent($percent) === null) {
        return 'Enter % for ' . $slot . ' as a number from 0 to 100.';
    }
    if (mb_strlen($remarks) > 1000) {
        return 'Remarks for ' . $slot . ' are too long (1000 characters max).';
    }
    return null;
}

/**
 * Make copied rows pass the current row checks: drop invalid %, trim over-long text,
 * and clear qty/%/remarks on rows with no scope of work.
 */
function sanitize_copied_rows(array $rows): array
{
    foreach ($rows as $i => $row) {
        $scope = mb_substr(trim((string) ($row['scope_of_work'] ?? '')), 0, 1000);
        $percent = trim((string) ($row['percent'] ?? ''));
        $rows[$i]['scope_of_work'] = $scope;
        $rows[$i]['qty'] = $scope === '' ? '' : mb_substr(trim((string) ($row['qty'] ?? '')), 0, 40);
        $rows[$i]['percent'] = $scope === '' || ($percent !== '' && parse_percent($percent) === null) ? '' : $percent;
        $rows[$i]['remarks'] = $scope === '' ? '' : mb_substr(trim((string) ($row['remarks'] ?? '')), 0, 1000);
    }
    return $rows;
}

function validate_report_rows(array $rows): ?string
{
    $filled = 0;
    foreach ($rows as $row) {
        $error = validate_row_fields($row);
        if ($error !== null) {
            return $error;
        }
        if ($row['scope_of_work'] !== '') {
            $filled++;
        }
    }
    if ($filled === 0) {
        return 'Enter at least one scope of work for a time slot.';
    }
    return null;
}

function save_report(int $userId, string $date, string $type, array $rows, DateTimeImmutable $submittedAt): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $existing = fetch_report($userId, $date, $type);
        if ($existing) {
            $reportId = (int) $existing['id'];
            $upd = $pdo->prepare('UPDATE reports SET submitted_at = ? WHERE id = ?');
            $upd->execute([$submittedAt->format('Y-m-d H:i:s'), $reportId]);
            $pdo->prepare('DELETE FROM report_rows WHERE report_id = ?')->execute([$reportId]);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO reports (user_id, report_date, type, submitted_at) VALUES (?, ?, ?, ?)'
            );
            $ins->execute([$userId, $date, $type, $submittedAt->format('Y-m-d H:i:s')]);
            $reportId = (int) $pdo->lastInsertId();
        }

        $rowIns = $pdo->prepare(
            'INSERT INTO report_rows (report_id, time_slot, scope_of_work, qty, percent, remarks, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rows as $row) {
            $rowIns->execute([
                $reportId,
                $row['time_slot'],
                $row['scope_of_work'],
                $row['qty'],
                $row['percent'],
                $row['remarks'],
                $row['sort_order'],
            ]);
        }

        $pdo->commit();
        return $reportId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Saved-but-not-submitted report rows, so staff can write during the day and submit later. */
function ensure_report_drafts_table(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS report_drafts (
            user_id INT UNSIGNED NOT NULL,
            report_date DATE NOT NULL,
            type VARCHAR(10) NOT NULL,
            rows_json MEDIUMTEXT NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (user_id, report_date, type),
            CONSTRAINT fk_report_drafts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/** Keep everything the employee typed, only capped to the column limits. */
function draft_rows(array $rows): array
{
    $bySlot = [];
    foreach ($rows as $row) {
        $bySlot[(string) ($row['time_slot'] ?? '')] = $row;
    }
    $out = empty_rows();
    foreach ($out as $i => $row) {
        $src = $bySlot[$row['time_slot']] ?? [];
        $out[$i]['scope_of_work'] = mb_substr(trim((string) ($src['scope_of_work'] ?? '')), 0, 1000);
        $out[$i]['qty'] = mb_substr(trim((string) ($src['qty'] ?? '')), 0, 40);
        $out[$i]['percent'] = mb_substr(trim((string) ($src['percent'] ?? '')), 0, 7);
        $out[$i]['remarks'] = mb_substr(trim((string) ($src['remarks'] ?? '')), 0, 1000);
    }
    return $out;
}

/** @return array{rows:list<array<string,mixed>>,updated_at:string}|null */
function fetch_report_draft(int $userId, string $date, string $type): ?array
{
    ensure_report_drafts_table();
    $stmt = db()->prepare('SELECT rows_json, updated_at FROM report_drafts WHERE user_id = ? AND report_date = ? AND type = ?');
    $stmt->execute([$userId, $date, $type]);
    $draft = $stmt->fetch();
    if (!$draft) {
        return null;
    }
    $rows = json_decode((string) $draft['rows_json'], true);
    return ['rows' => draft_rows(is_array($rows) ? $rows : []), 'updated_at' => (string) $draft['updated_at']];
}

function save_report_draft(int $userId, string $date, string $type, array $rows): void
{
    ensure_report_drafts_table();
    $json = json_encode(draft_rows($rows), JSON_UNESCAPED_UNICODE);
    db()->prepare(
        'INSERT INTO report_drafts (user_id, report_date, type, rows_json, updated_at) VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rows_json = VALUES(rows_json), updated_at = VALUES(updated_at)'
    )->execute([$userId, $date, $type, $json, now_dt()->format('Y-m-d H:i:s')]);
}

function delete_report_draft(int $userId, string $date, string $type): void
{
    ensure_report_drafts_table();
    db()->prepare('DELETE FROM report_drafts WHERE user_id = ? AND report_date = ? AND type = ?')
        ->execute([$userId, $date, $type]);
}

function mark_present(int $userId, string $date, ?int $reportId, DateTimeImmutable $at, ?string $note = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO attendance (user_id, attendance_date, status, report_id, note, marked_at)
         VALUES (?, ?, \'present\', ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = \'present\', report_id = VALUES(report_id),
           note = COALESCE(VALUES(note), note), marked_at = VALUES(marked_at)'
    );
    $stmt->execute([
        $userId,
        $date,
        $reportId,
        $note,
        $at->format('Y-m-d H:i:s'),
    ]);
}

/** All attendance states a manager can set, key => display label. */
function attendance_status_labels(): array
{
    return [
        'present' => 'Present',
        'absent' => 'Absent',
        'leave' => 'Leave',
        'sick' => 'Sick',
        'half_day' => 'Half-day',
    ];
}

/** Manager override: upserts an attendance row with the chosen state and audit fields. */
function set_attendance_status(int $userId, string $date, string $status, int $markedBy, ?string $note, DateTimeImmutable $at): void
{
    $stmt = db()->prepare(
        'INSERT INTO attendance (user_id, attendance_date, status, marked_by, note, marked_at)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by),
           note = VALUES(note), marked_at = VALUES(marked_at)'
    );
    $stmt->execute([
        $userId,
        $date,
        $status,
        $markedBy,
        $note !== null && trim($note) !== '' ? trim($note) : null,
        $at->format('Y-m-d H:i:s'),
    ]);
}

/** Clears a manager override so the day returns to pending (auto-absent re-applies after deadline). */
function clear_attendance_status(int $userId, string $date): void
{
    $stmt = db()->prepare(
        'DELETE FROM attendance WHERE user_id = ? AND attendance_date = ? AND report_id IS NULL'
    );
    $stmt->execute([$userId, $date]);
}

function is_working_day(string $date): bool
{
    $settings = get_settings();
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone($settings['timezone'] ?: 'Asia/Manila'));
    if (!$dt) {
        return true;
    }

    $dow = (int) $dt->format('N'); // 6=Sat, 7=Sun
    $satOff = (int) ($settings['weekend_sat_off'] ?? 1) === 1;
    $sunOff = (int) ($settings['weekend_sun_off'] ?? 1) === 1;
    if ($dow === 6 && $satOff) {
        return false;
    }
    if ($dow === 7 && $sunOff) {
        return false;
    }

    return !isset(holiday_dates()[$date]);
}

/** All holiday dates as a set, read once per request (pass $refresh after adding or removing one). */
function holiday_dates(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        try {
            $cache = array_fill_keys(db()->query('SELECT holiday_date FROM holidays')->fetchAll(PDO::FETCH_COLUMN), true);
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache;
}

/** @return list<string> Y-m-d working days inclusive */
function working_dates_between(string $from, string $to): array
{
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
    $tz = new DateTimeZone(app_timezone());
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $from, $tz);
    $end = DateTimeImmutable::createFromFormat('Y-m-d', $to, $tz);
    if (!$start || !$end) {
        return [];
    }
    $dates = [];
    for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $ymd = $d->format('Y-m-d');
        if (is_working_day($ymd)) {
            $dates[] = $ymd;
        }
    }
    return $dates;
}

function previous_working_day(string $fromDate): ?string
{
    $tz = new DateTimeZone(app_timezone());
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $fromDate, $tz);
    if (!$d) {
        return null;
    }
    for ($i = 0; $i < 21; $i++) {
        $d = $d->modify('-1 day');
        $ymd = $d->format('Y-m-d');
        if (is_working_day($ymd)) {
            return $ymd;
        }
    }
    return null;
}

function ensure_absent_for_date(string $date): void
{
    if (!is_working_day($date)) {
        return;
    }

    $settings = get_settings();
    $tz = new DateTimeZone($settings['timezone']);
    $now = new DateTimeImmutable('now', $tz);
    $deadline = DateTimeImmutable::createFromFormat(
        'Y-m-d H:i:s',
        $date . ' ' . $settings['advance_deadline'],
        $tz
    );
    if (!$deadline || $now < $deadline) {
        return;
    }

    // Skip staff who have not started yet, and skip join-day grace (first day).
    $sql = 'SELECT u.id
            FROM users u
            WHERE u.role = \'staff\' AND u.active = 1
              AND COALESCE(u.joined_on, DATE(u.created_at)) < ?
              AND NOT EXISTS (
                SELECT 1 FROM attendance a
                WHERE a.user_id = u.id AND a.attendance_date = ?
              )';
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([$date, $date]);
    } catch (Throwable $e) {
        // Fallback if joined_on not migrated yet
        $stmt = db()->prepare(
            'SELECT u.id
             FROM users u
             WHERE u.role = \'staff\' AND u.active = 1
               AND NOT EXISTS (
                 SELECT 1 FROM attendance a
                 WHERE a.user_id = u.id AND a.attendance_date = ?
               )'
        );
        $stmt->execute([$date]);
    }
    $users = $stmt->fetchAll();

    $ins = db()->prepare(
        'INSERT INTO attendance (user_id, attendance_date, status, report_id, marked_at)
         VALUES (?, ?, \'absent\', NULL, ?)'
    );
    $markedAt = $now->format('Y-m-d H:i:s');
    foreach ($users as $user) {
        $ins->execute([(int) $user['id'], $date, $markedAt]);
    }
}

/**
 * Record Absent for every past working day (after the deadline) that has no attendance row,
 * so days nobody opened the app still count. Runs at most once per request, and again only
 * when the day or the active staff list changes.
 */
function ensure_absent_backfill(int $maxDays = 120): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $row = db()->query(
            "SELECT MIN(COALESCE(joined_on, DATE(created_at))) AS earliest,
                    COUNT(*) AS c,
                    COALESCE(SUM(id * 31 + TO_DAYS(COALESCE(joined_on, DATE(created_at)))), 0) AS sig
             FROM users WHERE role = 'staff' AND active = 1"
        )->fetch();
    } catch (Throwable $e) {
        return;
    }
    if (!$row || empty($row['earliest'])) {
        return;
    }

    $today = today_date();
    $past = !is_before_deadline($today, (string) get_settings()['advance_deadline']);
    $signature = $today . '|' . ($past ? '1' : '0') . '|' . $row['c'] . '|' . $row['sig'];
    if (session_status() === PHP_SESSION_ACTIVE && ($_SESSION['absent_backfill_sig'] ?? '') === $signature) {
        return;
    }

    $floor = now_dt()->modify('-' . $maxDays . ' days')->format('Y-m-d');
    $from = max((string) $row['earliest'], $floor);
    foreach (working_dates_between($from, $today) as $day) {
        ensure_absent_for_date($day);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['absent_backfill_sig'] = $signature;
    }
}

function user_joined_on(array $user): string
{
    if (!empty($user['joined_on'])) {
        return (string) $user['joined_on'];
    }
    try {
        $stmt = db()->prepare('SELECT joined_on, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $row = $stmt->fetch();
        if ($row && !empty($row['joined_on'])) {
            return (string) $row['joined_on'];
        }
        if ($row && !empty($row['created_at'])) {
            return substr((string) $row['created_at'], 0, 10);
        }
    } catch (Throwable $e) {
        // column may be missing
    }
    return today_date();
}

/** Last moment to file an afternoon (half-day) Advance after missing the morning cut-off. */
function afternoon_advance_cutoff(): string
{
    return '13:00:00';
}

/** The 1:00–5:00 PM slots an afternoon Advance covers. */
function afternoon_slots(): array
{
    return array_slice(time_slots(), 4);
}

/** True when today's Advance $reportId was filed as an afternoon half-day. */
function is_afternoon_advance(int $userId, string $date, int $reportId): bool
{
    $stmt = db()->prepare("SELECT 1 FROM attendance WHERE user_id = ? AND attendance_date = ? AND status = 'half_day' AND report_id = ? LIMIT 1");
    $stmt->execute([$userId, $date, $reportId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Which Advance window is open for this user on $date:
 * 'full' (12:00 AM to the cut-off), 'afternoon' (cut-off to 1:00 PM, recorded as Half-day), or 'closed'.
 */
function advance_window(array $user, string $date, ?array $settings = null): string
{
    static $memo = [];
    $key = (int) $user['id'] . '|' . $date;
    return $memo[$key] ??= advance_window_uncached($user, $date, $settings ?? get_settings());
}

function advance_window_uncached(array $user, string $date, array $settings): string
{
    if (is_submission_open($user, $date, (string) $settings['advance_deadline'])) {
        return 'full';
    }
    if ($date !== today_date() || !is_before_deadline($date, afternoon_advance_cutoff())) {
        return 'closed';
    }
    $userId = (int) $user['id'];
    $report = fetch_report($userId, $date, 'advance');
    if ($report) {
        return is_afternoon_advance($userId, $date, (int) $report['id']) ? 'afternoon' : 'closed';
    }
    if (advance_exemption($user, $date) !== null) {
        return 'closed';
    }
    $stmt = db()->prepare("SELECT marked_by FROM attendance WHERE user_id = ? AND attendance_date = ? AND status = 'absent' LIMIT 1");
    $stmt->execute([$userId, $date]);
    $hrAbsent = $stmt->fetch();
    return ($hrAbsent && $hrAbsent['marked_by'] !== null) ? 'closed' : 'afternoon';
}

/** Afternoon Advance accepted: the day becomes a Half-day linked to that Advance. */
function mark_half_day(int $userId, string $date, int $reportId, DateTimeImmutable $at): void
{
    db()->prepare(
        "INSERT INTO attendance (user_id, attendance_date, status, report_id, marked_by, note, marked_at)
         VALUES (?, ?, 'half_day', ?, NULL, ?, ?)
         ON DUPLICATE KEY UPDATE status = 'half_day', report_id = VALUES(report_id), marked_by = NULL,
           note = VALUES(note), marked_at = VALUES(marked_at)"
    )->execute([$userId, $date, $reportId, 'Afternoon Advance (missed the morning cut-off)', $at->format('Y-m-d H:i:s')]);
}

/**
 * Why this user's Advance is not required on $date, or null when it is.
 * One of: day_off, not_started, first_day, leave, sick, half_day, present (marked by HR).
 */
function advance_exemption(array $user, string $date): ?string
{
    static $memo = [];
    $key = (int) $user['id'] . '|' . $date;
    if (!array_key_exists($key, $memo)) {
        $memo[$key] = advance_exemption_uncached($user, $date);
    }
    return $memo[$key];
}

function advance_exemption_uncached(array $user, string $date): ?string
{
    if (!is_working_day($date)) {
        return 'day_off';
    }
    $joined = user_joined_on($user);
    if ($joined > $date) {
        return 'not_started';
    }
    if ($joined === $date) {
        return 'first_day';
    }
    $stmt = db()->prepare('SELECT status, report_id FROM attendance WHERE user_id = ? AND attendance_date = ? LIMIT 1');
    $stmt->execute([(int) $user['id'], $date]);
    $row = $stmt->fetch();
    if ($row && in_array($row['status'], ['leave', 'sick', 'half_day'], true)) {
        return (string) $row['status'];
    }
    if ($row && $row['status'] === 'present' && $row['report_id'] === null) {
        return 'present';
    }
    return null;
}

/** @return array{pill:string,text:string} Short pill label and a sentence for an advance_exemption() reason. */
function advance_exemption_copy(string $reason, array $user): array
{
    $start = date('M j, Y', strtotime(user_joined_on($user)));
    return match ($reason) {
        'day_off' => ['pill' => 'Not needed (day off)', 'text' => 'Today is a day off, so no Advance is needed.'],
        'not_started' => ['pill' => 'Not needed yet', 'text' => 'Your start date is ' . $start . '. Attendance and Advance start that day.'],
        'first_day' => ['pill' => 'Not needed (first day)', 'text' => 'It is your first day, so you are not marked Absent today.'],
        'leave' => ['pill' => 'Not needed (on leave)', 'text' => 'HR marked you on leave today, so no Advance is needed.'],
        'sick' => ['pill' => 'Not needed (sick)', 'text' => 'HR marked you sick today, so no Advance is needed.'],
        'half_day' => ['pill' => 'Not needed (half-day)', 'text' => 'HR recorded today as a half-day, so no Advance is needed.'],
        'present' => ['pill' => 'Not needed (marked Present)', 'text' => 'HR marked you Present today.'],
        default => ['pill' => 'Not needed', 'text' => 'No Advance is needed today.'],
    };
}

/** First calendar day on the job: not auto-marked Absent. Advance still closes at 8:00 AM. */
function has_join_day_grace(array $user, string $date): bool
{
    return user_joined_on($user) === $date;
}

/** Advance is open only from 12:00 AM to the deadline (default 8:00 AM) on that same day. */
function is_submission_open(array $user, string $date, string $deadlineTime): bool
{
    unset($user);
    $tz = new DateTimeZone(app_timezone());
    $now = now_dt();
    if ($date !== $now->format('Y-m-d')) {
        return false;
    }
    $opens = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' 00:00:00', $tz);
    $deadline = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . clock_hms($deadlineTime), $tz);
    if (!$opens || !$deadline) {
        return false;
    }
    return $now >= $opens && $now <= $deadline;
}

function fetch_late_request(int $userId, string $date): ?array
{
    try {
        $stmt = db()->prepare(
            'SELECT * FROM late_requests WHERE user_id = ? AND request_date = ? LIMIT 1'
        );
        $stmt->execute([$userId, $date]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function is_before_deadline(string $date, string $deadlineTime): bool
{
    $tz = new DateTimeZone(app_timezone());
    $now = new DateTimeImmutable('now', $tz);
    $deadline = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . $deadlineTime, $tz);
    if (!$deadline) {
        return false;
    }
    return $now <= $deadline;
}

/** "08:00:00" or "17:30" → "8:00 AM" / "5:30 PM" for display. */
function format_clock(string $time): string
{
    $dt = DateTimeImmutable::createFromFormat('H:i:s', clock_hms($time));
    return $dt ? $dt->format('g:i A') : $time;
}

/** The Advance cut-off from settings, formatted for display (e.g. "8:00 AM"). */
function advance_deadline_label(?array $settings = null): string
{
    $settings = $settings ?? get_settings();
    return format_clock((string) ($settings['advance_deadline'] ?? '08:00:00'));
}

function clock_hms(string $time): string
{
    $time = trim($time);
    if (preg_match('/^\d{2}:\d{2}$/', $time)) {
        return $time . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
        return $time;
    }
    return '17:00:00';
}

/** Daily Accomplishment Report submit window (24-hour "HH:MM"); drafts can be saved earlier in the day. */
const DAR_OPENS = '17:00';
const DAR_CLOSES = '17:30';

/** "5:00 PM" */
function dar_opens_label(): string
{
    return format_clock(DAR_OPENS);
}

/** "5:30 PM" */
function dar_closes_label(): string
{
    return format_clock(DAR_CLOSES);
}

/**
 * Daily Accomplishment Report can be submitted only from DAR_OPENS to DAR_CLOSES the same day.
 * After DAR_CLOSES the employee can no longer submit it.
 *
 * @return array{date:string,open:bool,status:string,opens:string,closes:string}
 */
function accomplishment_context(?array $settings = null): array
{
    $settings = $settings ?? get_settings();
    $tz = new DateTimeZone(app_timezone());
    $now = now_dt();
    $today = $now->format('Y-m-d');
    $opens = DAR_OPENS;
    $closes = DAR_CLOSES;
    $eveningOpen = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $today . ' ' . $opens . ':00', $tz);
    $eveningClose = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $today . ' ' . $closes . ':00', $tz);

    if (is_working_day($today) && $eveningOpen && $eveningClose && $now >= $eveningOpen && $now <= $eveningClose) {
        return [
            'date' => $today,
            'open' => true,
            'status' => 'open_today',
            'opens' => $opens,
            'closes' => $closes,
        ];
    }
    if (is_working_day($today) && $eveningOpen && $now < $eveningOpen) {
        return [
            'date' => $today,
            'open' => false,
            'status' => 'before_open',
            'opens' => $opens,
            'closes' => $closes,
        ];
    }
    if (is_working_day($today)) {
        return [
            'date' => $today,
            'open' => false,
            'status' => 'after_close',
            'opens' => $opens,
            'closes' => $closes,
        ];
    }

    return [
        'date' => $today,
        'open' => false,
        'status' => 'closed',
        'opens' => $opens,
        'closes' => $closes,
    ];
}

/** Overtime hours (24-hour clock): work runs from the start hour to the end hour. */
const OVERTIME_START_HOUR = 18;
const OVERTIME_END_HOUR = 22;

/** "6:00 PM – 10:00 PM" */
function overtime_window_label(): string
{
    return format_clock(sprintf('%02d:00', OVERTIME_START_HOUR)) . ' – ' . format_clock(sprintf('%02d:00', OVERTIME_END_HOUR));
}

/** Evening slots on the Scope of Work / Overtime Accomplishment Report, e.g. "6:00pm - 7:00pm". */
function overtime_slots(): array
{
    $label = static fn(int $h): string => ($h > 12 ? $h - 12 : $h) . ':00' . ($h >= 12 ? 'pm' : 'am');
    $slots = [];
    for ($h = OVERTIME_START_HOUR; $h < OVERTIME_END_HOUR; $h++) {
        $slots[] = $label($h) . ' - ' . $label($h + 1);
    }
    return $slots;
}

/**
 * Overtime report is open from the overtime start (6:00 PM) on the work date until 12:00 noon the next day.
 *
 * @return array{date:string,open:bool,status:string,opens:string,closes:string}
 */
function overtime_context(): array
{
    $tz = new DateTimeZone(app_timezone());
    $now = now_dt();
    $today = $now->format('Y-m-d');
    $yesterday = $now->modify('-1 day')->format('Y-m-d');
    $opens = sprintf('%02d:00', OVERTIME_START_HOUR);
    $noon = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $today . ' 12:00:00', $tz);
    $evening = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $today . ' ' . $opens . ':00', $tz);

    if ($noon && $now <= $noon) {
        return [
            'date' => $yesterday,
            'open' => true,
            'status' => 'open_previous',
            'opens' => $opens,
            'closes' => '12:00',
        ];
    }
    if ($evening && $now >= $evening) {
        return [
            'date' => $today,
            'open' => true,
            'status' => 'open_today',
            'opens' => $opens,
            'closes' => '12:00',
        ];
    }

    return [
        'date' => $today,
        'open' => false,
        'status' => 'before_open',
        'opens' => $opens,
        'closes' => '12:00',
    ];
}

function ensure_overtime_tables(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS overtime_reports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            report_date DATE NOT NULL,
            project VARCHAR(160) NOT NULL DEFAULT '',
            time_in TIME NULL,
            time_out TIME NULL,
            requested_by VARCHAR(120) NOT NULL DEFAULT '',
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            manager_note VARCHAR(255) NULL,
            approved_by INT UNSIGNED NULL,
            approved_at DATETIME NULL,
            submitted_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_overtime_user_date (user_id, report_date),
            KEY idx_ot_status_date (status, report_date),
            CONSTRAINT fk_overtime_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_overtime_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    db()->exec(
        "CREATE TABLE IF NOT EXISTS overtime_rows (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            overtime_id INT UNSIGNED NOT NULL,
            time_slot VARCHAR(40) NOT NULL,
            scope_of_work TEXT NOT NULL,
            qty VARCHAR(40) NOT NULL DEFAULT '',
            percent VARCHAR(20) NOT NULL DEFAULT '',
            remarks TEXT NOT NULL,
            sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_overtime_rows (overtime_id),
            CONSTRAINT fk_overtime_rows FOREIGN KEY (overtime_id) REFERENCES overtime_reports(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function overtime_text_has_brackets(string $value): bool
{
    return (bool) preg_match('/[\[\]\(\)\{\}]/u', $value);
}

function overtime_percent_complete(string $percent): bool
{
    return parse_percent($percent) === 100.0;
}

/** Minutes after midnight for "HH:MM" or "HH:MM:SS", or null when not a valid clock time. */
function clock_minutes(string $time): ?int
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', trim($time), $m)) {
        return null;
    }
    return (int) $m[1] * 60 + (int) $m[2];
}

/** @param array<string,mixed> $header @param list<array<string,mixed>> $rows */
function validate_overtime(array $header, array $rows): ?string
{
    $texts = [
        (string) ($header['project'] ?? ''),
        (string) ($header['requested_by'] ?? ''),
    ];
    foreach ($rows as $row) {
        $texts[] = (string) ($row['scope_of_work'] ?? '');
        $texts[] = (string) ($row['qty'] ?? '');
        $texts[] = (string) ($row['percent'] ?? '');
        $texts[] = (string) ($row['remarks'] ?? '');
    }
    foreach ($texts as $text) {
        if (overtime_text_has_brackets($text)) {
            return 'Brackets are not allowed. Remove ( ) [ ] { } from the form.';
        }
    }

    $filled = [];
    foreach ($rows as $row) {
        $error = validate_row_fields($row);
        if ($error !== null) {
            return $error;
        }
        if (trim((string) ($row['scope_of_work'] ?? '')) === '') {
            continue;
        }
        $filled[] = $row;
        if (!overtime_percent_complete((string) ($row['percent'] ?? '')) && trim((string) ($row['remarks'] ?? '')) === '') {
            return 'Write remarks for ' . $row['time_slot'] . ' because that work is not 100%.';
        }
    }
    if (!$filled) {
        return 'Enter at least one accomplished scope of work.';
    }
    if (mb_strlen((string) ($header['project'] ?? '')) > 160) {
        return 'Project is too long (160 characters max).';
    }
    $requestedBy = trim((string) ($header['requested_by'] ?? ''));
    if ($requestedBy === '') {
        return 'Requested by is required.';
    }
    if (mb_strlen($requestedBy) > 120) {
        return 'Requested by is too long (120 characters max).';
    }
    $timeIn = trim((string) ($header['time_in'] ?? ''));
    $timeOut = trim((string) ($header['time_out'] ?? ''));
    if ($timeIn === '' || $timeOut === '') {
        return 'Time-in and time-out are required.';
    }
    $inMin = clock_minutes($timeIn);
    $outMin = clock_minutes($timeOut);
    if ($inMin === null || $outMin === null) {
        return 'Enter time-in and time-out as valid times.';
    }
    if ($outMin <= $inMin) {
        return 'Time-out must be later than time-in.';
    }
    if ($inMin < OVERTIME_START_HOUR * 60 || $outMin > OVERTIME_END_HOUR * 60) {
        return 'Overtime time-in and time-out must be between ' . str_replace('–', 'and', overtime_window_label()) . '.';
    }
    foreach ($filled as $row) {
        $slotStart = (OVERTIME_START_HOUR + (int) $row['sort_order']) * 60;
        if ($slotStart >= $outMin || $slotStart + 60 <= $inMin) {
            return 'You logged work for ' . $row['time_slot'] . ', but that is outside your time-in and time-out.';
        }
    }
    return null;
}

function overtime_rows_from_post(array $post): array
{
    return report_rows_from_post($post, overtime_slots());
}

function fetch_overtime_report(int $userId, string $date): ?array
{
    try {
        ensure_overtime_tables();
        $stmt = db()->prepare(
            'SELECT o.*, approver.name AS approved_name
             FROM overtime_reports o
             LEFT JOIN users approver ON approver.id = o.approved_by
             WHERE o.user_id = ? AND o.report_date = ?
             LIMIT 1'
        );
        $stmt->execute([$userId, $date]);
        $report = $stmt->fetch();
    } catch (Throwable $e) {
        return null;
    }
    if (!$report) {
        return null;
    }
    $rowsStmt = db()->prepare(
        'SELECT * FROM overtime_rows WHERE overtime_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $rowsStmt->execute([(int) $report['id']]);
    $report['rows'] = $rowsStmt->fetchAll();
    return $report;
}

function save_overtime_report(int $userId, string $date, array $header, array $rows, DateTimeImmutable $submittedAt): int
{
    ensure_overtime_tables();
    $timeIn = trim((string) $header['time_in']);
    $timeOut = trim((string) $header['time_out']);
    if (strlen($timeIn) === 5) {
        $timeIn .= ':00';
    }
    if (strlen($timeOut) === 5) {
        $timeOut .= ':00';
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $existing = fetch_overtime_report($userId, $date);
        if ($existing && (string) $existing['status'] === 'approved') {
            throw new RuntimeException('This overtime report is already approved.');
        }
        if ($existing) {
            $id = (int) $existing['id'];
            $pdo->prepare(
                'UPDATE overtime_reports
                 SET project = ?, time_in = ?, time_out = ?, requested_by = ?, status = \'pending\',
                     manager_note = NULL, approved_by = NULL, approved_at = NULL, submitted_at = ?
                 WHERE id = ?'
            )->execute([
                (string) $header['project'],
                $timeIn,
                $timeOut,
                (string) $header['requested_by'],
                $submittedAt->format('Y-m-d H:i:s'),
                $id,
            ]);
            $pdo->prepare('DELETE FROM overtime_rows WHERE overtime_id = ?')->execute([$id]);
        } else {
            $pdo->prepare(
                'INSERT INTO overtime_reports
                    (user_id, report_date, project, time_in, time_out, requested_by, status, submitted_at)
                 VALUES (?, ?, ?, ?, ?, ?, \'pending\', ?)'
            )->execute([
                $userId,
                $date,
                (string) $header['project'],
                $timeIn,
                $timeOut,
                (string) $header['requested_by'],
                $submittedAt->format('Y-m-d H:i:s'),
            ]);
            $id = (int) $pdo->lastInsertId();
        }

        $ins = $pdo->prepare(
            'INSERT INTO overtime_rows (overtime_id, time_slot, scope_of_work, qty, percent, remarks, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rows as $row) {
            $ins->execute([
                $id,
                $row['time_slot'],
                $row['scope_of_work'],
                $row['qty'],
                $row['percent'],
                $row['remarks'],
                $row['sort_order'],
            ]);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function pending_overtime_count(): int
{
    try {
        ensure_overtime_tables();
        return (int) db()->query("SELECT COUNT(*) FROM overtime_reports WHERE status = 'pending'")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/** @return list<array<string,mixed>> */
/**
 * WHERE fragment for overtime filters: q (people search), department_id, from, to (report dates).
 *
 * @param array{q?:string,department_id?:int,from?:string,to?:string} $filters
 * @return array{0:string,1:list<mixed>}
 */
function overtime_filter_sql(array $filters): array
{
    $where = [];
    $params = [];
    [$searchSql, $searchParams] = people_search_sql((string) ($filters['q'] ?? ''));
    if ($searchSql !== '') {
        $where[] = $searchSql;
        array_push($params, ...$searchParams);
    }
    if (!empty($filters['department_id'])) {
        $where[] = 'u.department_id = ?';
        $params[] = (int) $filters['department_id'];
    }
    if (!empty($filters['from'])) {
        $where[] = 'o.report_date >= ?';
        $params[] = (string) $filters['from'];
    }
    if (!empty($filters['to'])) {
        $where[] = 'o.report_date <= ?';
        $params[] = (string) $filters['to'];
    }
    return [$where ? implode(' AND ', $where) : '1 = 1', $params];
}

/** @return array{pending:int,approved:int,rejected:int,all:int} */
function count_overtime_reports(array $filters = []): array
{
    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'all' => 0];
    try {
        ensure_overtime_tables();
        [$whereSql, $params] = overtime_filter_sql($filters);
        $stmt = db()->prepare("SELECT o.status, COUNT(*) AS c FROM overtime_reports o JOIN users u ON u.id = o.user_id WHERE $whereSql GROUP BY o.status");
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $r) {
            if (isset($counts[$r['status']])) {
                $counts[$r['status']] = (int) $r['c'];
                $counts['all'] += (int) $r['c'];
            }
        }
    } catch (Throwable $e) {
        // table missing: all zero
    }
    return $counts;
}

function list_overtime_reports(string $status = 'pending', int $limit = 40, int $offset = 0, array $filters = []): array
{
    try {
        ensure_overtime_tables();
        [$whereSql, $params] = overtime_filter_sql($filters);
        $sql = 'SELECT o.id, o.user_id, o.report_date, o.project, o.time_in, o.time_out, o.status, o.submitted_at,
                       u.name, u.position, d.name AS department_name
                FROM overtime_reports o
                JOIN users u ON u.id = o.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE ' . $whereSql;
        if ($status !== 'all') {
            $sql .= ' AND o.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY o.report_date DESC, o.submitted_at DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function match_rows(?array $advance, ?array $actual): array
{
    $slots = time_slots();
    $advMap = [];
    $actMap = [];

    if ($advance) {
        foreach ($advance['rows'] as $row) {
            $advMap[$row['time_slot']] = $row;
        }
    }
    if ($actual) {
        foreach ($actual['rows'] as $row) {
            $actMap[$row['time_slot']] = $row;
        }
    }

    $results = [];
    $counts = ['matched' => 0, 'changed' => 0, 'missing_actual' => 0, 'no_advance' => 0, 'empty' => 0];

    if (!$advance && !$actual) {
        foreach ($slots as $slot) {
            $results[] = [
                'time_slot' => $slot,
                'status' => 'empty',
                'advance' => null,
                'actual' => null,
            ];
            $counts['empty']++;
        }
        return ['rows' => $results, 'counts' => $counts];
    }

    foreach ($slots as $slot) {
        $a = $advMap[$slot] ?? null;
        $b = $actMap[$slot] ?? null;

        if ($a && !$actual) {
            $status = 'missing_actual';
            $counts['missing_actual']++;
        } elseif (!$advance && $b) {
            $status = 'no_advance';
            $counts['no_advance']++;
        } elseif (!$a && !$b) {
            $status = 'matched';
            $counts['matched']++;
        } else {
            $same =
                normalize_text((string) ($a['scope_of_work'] ?? '')) === normalize_text((string) ($b['scope_of_work'] ?? ''))
                && normalize_text((string) ($a['qty'] ?? '')) === normalize_text((string) ($b['qty'] ?? ''))
                && normalize_text((string) ($a['percent'] ?? '')) === normalize_text((string) ($b['percent'] ?? ''))
                && normalize_text((string) ($a['remarks'] ?? '')) === normalize_text((string) ($b['remarks'] ?? ''));
            $status = $same ? 'matched' : 'changed';
            $counts[$status]++;
        }

        $results[] = [
            'time_slot' => $slot,
            'status' => $status,
            'advance' => $a,
            'actual' => $b,
        ];
    }

    return ['rows' => $results, 'counts' => $counts];
}

function require_login(): array
{
    static $checked = null;
    if (empty($_SESSION['user'])) {
        redirect('login.php');
    }

    // Re-read the account each request so deactivation, deletion, role changes,
    // and HR password resets take effect immediately instead of at next sign-in.
    if ($checked === null) {
        $checked = refresh_session_user((int) ($_SESSION['user']['id'] ?? 0));
        if ($checked === null) {
            unset($_SESSION['user']);
            session_regenerate_id(true);
            flash('error', 'Your account is no longer active. Please contact HR.');
            redirect('login.php');
        }
    }

    $user = $_SESSION['user'];
    if (!empty($user['must_change_password'])) {
        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (!in_array($script, ['change_password.php', 'logout.php'], true)) {
            flash('error', 'Please set a new password before continuing.');
            redirect('change_password.php');
        }
    }

    return $user;
}

function is_manager(array $user): bool
{
    return ($user['role'] ?? '') === 'manager';
}

function is_director(array $user): bool
{
    return ($user['role'] ?? '') === 'director';
}

/** HR (manager) and Board of Directors can open the monitoring boards. */
function can_monitor(array $user): bool
{
    return is_manager($user) || is_director($user);
}

function require_manager(): array
{
    $user = require_login();
    if (!is_manager($user)) {
        flash('error', 'Manager access required.');
        redirect('dashboard.php');
    }
    return $user;
}

/** Monitoring pages (employees, attendance, reports, overtime) — view for directors, full access for HR. */
function require_monitor(): array
{
    $user = require_login();
    if (!can_monitor($user)) {
        flash('error', 'Monitoring access required.');
        redirect('dashboard.php');
    }
    return $user;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** @return string|null Error message, or null if OK */
function validate_new_password(string $password, string $confirm): ?string
{
    if ($password !== $confirm) {
        return 'New password and confirmation do not match.';
    }
    if (is_temp_password_format($password)) {
        return null;
    }
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters, or 3 capital letters + 3 numbers (e.g. KMP472).';
    }
    if (strlen($password) > 72) {
        return 'Password must be 72 characters or fewer.';
    }
    return null;
}

/** Reload the signed-in account into the session; returns it, or null when it no longer exists or is inactive. */
function refresh_session_user(int $userId): ?array
{
    try {
        $stmt = db()->prepare(
            'SELECT u.id, u.name, u.username, u.role, u.department_id, u.position, u.active, u.joined_on, u.must_change_password, d.name AS department_name
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        try {
            $stmt = db()->prepare(
                'SELECT u.id, u.name, u.username, u.role, u.department_id, u.active, u.joined_on, d.name AS department_name
                 FROM users u
                 LEFT JOIN departments d ON d.id = u.department_id
                 WHERE u.id = ? LIMIT 1'
            );
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
        } catch (Throwable $e2) {
            $stmt = db()->prepare(
                'SELECT u.id, u.name, u.username, u.role, u.department_id, u.active, d.name AS department_name
                 FROM users u
                 LEFT JOIN departments d ON d.id = u.department_id
                 WHERE u.id = ? LIMIT 1'
            );
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
        }
    }
    if ($user && (int) $user['active'] === 1) {
        if (!array_key_exists('must_change_password', $user)) {
            $user['must_change_password'] = 0;
        }
        if (!array_key_exists('position', $user)) {
            $user['position'] = '';
        }
        $_SESSION['user'] = $user;
        return $user;
    }
    return null;
}

/** POSITION line for the QF-HR-061 form; falls back by role when unset. */
function user_position(array $user): string
{
    $position = trim((string) ($user['position'] ?? ''));
    if ($position !== '') {
        return $position;
    }
    return match ($user['role'] ?? '') {
        'director' => 'Board of Director',
        'manager' => 'HR',
        default => 'Staff',
    };
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

function ensure_user_photo_column(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        add_user_photo_column();
    } catch (Throwable $e) {
        // Leave photos disabled if the column cannot be added.
    }
}

/** Add users.photo if missing (after position when that column exists). Throws the real error on failure. */
function add_user_photo_column(): void
{
    if (db()->query("SHOW COLUMNS FROM users LIKE 'photo'")->fetch()) {
        return;
    }
    $after = db()->query("SHOW COLUMNS FROM users LIKE 'position'")->fetch() ? ' AFTER position' : '';
    db()->exec('ALTER TABLE users ADD COLUMN photo VARCHAR(120) NULL' . $after);
}

function user_photo_dir(): string
{
    return dirname(__DIR__) . '/uploads/photos';
}

/** Stored photo filename for a user, or null. */
function user_photo_file(int $userId): ?string
{
    static $cache = [];
    if ($userId <= 0) {
        return null;
    }
    if (!array_key_exists($userId, $cache)) {
        ensure_user_photo_column();
        try {
            $stmt = db()->prepare('SELECT photo FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $cache[$userId] = ((string) ($stmt->fetchColumn() ?: '')) ?: null;
        } catch (Throwable $e) {
            $cache[$userId] = null;
        }
    }
    return $cache[$userId];
}

function user_photo_url(int $userId, string $file): string
{
    return base_url('photo.php?id=' . $userId . '&v=' . substr(md5($file), 0, 8));
}

/** EXIF orientation (1–8) from raw JPEG bytes; 1 when absent. Works without the exif extension. */
function jpeg_exif_orientation(string $data): int
{
    if (strncmp($data, "\xFF\xD8", 2) !== 0) {
        return 1;
    }
    $len = strlen($data);
    $pos = 2;
    while ($pos + 4 <= $len) {
        if ($data[$pos] !== "\xFF") {
            return 1;
        }
        $marker = ord($data[$pos + 1]);
        $size = unpack('n', substr($data, $pos + 2, 2))[1];
        if ($marker === 0xE1 && substr($data, $pos + 4, 6) === "Exif\0\0") {
            $tiff = $pos + 10;
            $le = substr($data, $tiff, 2) === 'II';
            $u16 = static fn(int $o): int => unpack($le ? 'v' : 'n', substr($data, $o, 2))[1];
            $u32 = static fn(int $o): int => unpack($le ? 'V' : 'N', substr($data, $o, 4))[1];
            $ifd = $tiff + $u32($tiff + 4);
            if ($ifd + 2 > $len) {
                return 1;
            }
            $count = $u16($ifd);
            for ($i = 0; $i < $count; $i++) {
                $entry = $ifd + 2 + $i * 12;
                if ($entry + 12 > $len) {
                    break;
                }
                if ($u16($entry) === 0x0112) {
                    $value = $u16($entry + 8);
                    return $value >= 1 && $value <= 8 ? $value : 1;
                }
            }
            return 1;
        }
        if ($marker === 0xDA || $size < 2) {
            return 1;
        }
        $pos += 2 + $size;
    }
    return 1;
}

/**
 * Validate an uploaded image, crop it square, resize to 400px, and store it as JPEG.
 *
 * @return string|null Error message, or null on success.
 */
function save_user_photo(int $userId, array $upload): ?string
{
    $err = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return 'Choose a photo to upload.';
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int) ($upload['size'] ?? 0) > 5 * 1024 * 1024) {
        return 'The photo is too large. Use an image up to 5 MB.';
    }
    $tmp = (string) ($upload['tmp_name'] ?? '');
    if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
        return 'The upload did not finish. Please try again.';
    }
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return 'Use a JPG, PNG, or WebP image.';
    }
    $info = @getimagesize($tmp);
    if (!$info || $info[0] < 64 || $info[1] < 64) {
        return 'The photo is too small. Use an image at least 64 × 64 pixels.';
    }
    if ($info[0] * $info[1] > 30000000) {
        return 'The photo is too large. Use an image under 30 megapixels.';
    }

    $data = (string) file_get_contents($tmp);
    $src = @imagecreatefromstring($data);
    if (!$src) {
        return 'This image could not be read. Try a different photo.';
    }
    if ($mime === 'image/jpeg') {
        $rotated = match (jpeg_exif_orientation($data)) {
            3 => imagerotate($src, 180, 0),
            6 => imagerotate($src, -90, 0),
            8 => imagerotate($src, 90, 0),
            default => null,
        };
        if ($rotated) {
            imagedestroy($src);
            $src = $rotated;
        }
    }

    $w = imagesx($src);
    $h = imagesy($src);
    $side = min($w, $h);
    $target = min(400, $side);
    $dst = imagecreatetruecolor($target, $target);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $target, $target, $side, $side);
    imagedestroy($src);

    $dir = user_photo_dir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($dst);
        return 'Photo storage is not available. Contact the administrator.';
    }
    $file = 'u' . $userId . '_' . bin2hex(random_bytes(6)) . '.jpg';
    $ok = imagejpeg($dst, $dir . '/' . $file, 85);
    imagedestroy($dst);
    if (!$ok) {
        return 'The photo could not be saved. Please try again.';
    }

    ensure_user_photo_column();
    $old = user_photo_file($userId);
    db()->prepare('UPDATE users SET photo = ? WHERE id = ?')->execute([$file, $userId]);
    if ($old !== null && $old !== $file) {
        @unlink($dir . '/' . basename($old));
    }
    return null;
}

function delete_user_photo(int $userId): void
{
    $old = user_photo_file($userId);
    db()->prepare('UPDATE users SET photo = NULL WHERE id = ?')->execute([$userId]);
    if ($old !== null) {
        @unlink(user_photo_dir() . '/' . basename($old));
    }
}

/**
 * @return array{page:int,per_page:int,total:int,total_pages:int,offset:int,from:int,to:int}
 */
function paginate(int $total, int $perPage = 10, ?int $page = null): array
{
    $perPage = max(1, $perPage);
    $total = max(0, $total);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = $page ?? (int) ($_GET['page'] ?? 1);
    $page = max(1, $page);
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;
    $from = $total === 0 ? 0 : $offset + 1;
    $to = min($offset + $perPage, $total);

    return [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'from' => $from,
        'to' => $to,
    ];
}

function pager_query(array $extra = []): string
{
    $params = array_merge($_GET, $extra);
    unset($params['page']);
    return http_build_query($params);
}

function seconds_until_deadline(string $date, string $deadlineTime): int
{
    $tz = new DateTimeZone(app_timezone());
    $now = new DateTimeImmutable('now', $tz);
    $deadline = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . $deadlineTime, $tz);
    if (!$deadline) {
        return 0;
    }
    return (int) ($deadline->getTimestamp() - $now->getTimestamp());
}

function format_countdown(int $seconds): string
{
    if ($seconds <= 0) {
        return 'Deadline passed';
    }
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h > 0) {
        return sprintf('%dh %dm left', $h, $m);
    }
    if ($m > 0) {
        return sprintf('%dm %ds left', $m, $s);
    }
    return sprintf('%ds left', $s);
}

/**
 * Rolling weekly summary for a staff member: the most recent up-to-5 working
 * days ending at $to, with per-day state and rolled-up counts.
 *
 * Per-day state is one of:
 *   present / absent / leave / sick / half_day   (from the attendance row)
 *   'pending'  — working day, no attendance row yet (advance may still be open)
 *   'closed'   — working day, no attendance row and advance not submitted
 *
 * @return array{
 *     days: list<array{date:string,label:string,state:string}>,
 *     counts: array{present:int,excused:int,missed:int,pending:int}
 * }
 */
function staff_weekly_summary(int $userId, string $to): array
{
    $tz = new DateTimeZone(app_timezone());
    $toDt = DateTimeImmutable::createFromFormat('Y-m-d', $to, $tz);
    $week = [];
    if ($toDt) {
        $monday = $toDt->modify('-' . ((int) $toDt->format('N') - 1) . ' days')->format('Y-m-d');
        $week = working_dates_between($monday, $to);
    }

    $att = [];
    try {
        $stmt = db()->prepare(
            'SELECT attendance_date, status FROM attendance WHERE user_id = ? AND attendance_date IN (' .
            implode(',', array_fill(0, count($week), '?')) . ')'
        );
        $stmt->execute(array_merge([$userId], $week));
        foreach ($stmt->fetchAll() as $row) {
            $att[(string) $row['attendance_date']] = (string) $row['status'];
        }
    } catch (Throwable $e) {
        // ignore; days fall through to pending/closed below
    }

    $advanceDates = [];
    if ($week) {
        try {
            $stmt = db()->prepare(
                'SELECT report_date FROM reports WHERE user_id = ? AND type = "advance" AND report_date IN (' .
                implode(',', array_fill(0, count($week), '?')) . ')'
            );
            $stmt->execute(array_merge([$userId], $week));
            foreach ($stmt->fetchAll() as $row) {
                $advanceDates[(string) $row['report_date']] = true;
            }
        } catch (Throwable $e) {
            // ignore
        }
    }

    $counts = ['present' => 0, 'excused' => 0, 'missed' => 0, 'pending' => 0];
    $days = [];
    foreach ($week as $ymd) {
        $state = $att[$ymd] ?? null;
        if ($state === null) {
            $state = isset($advanceDates[$ymd]) ? 'present' : (is_before_deadline($ymd, (string) (get_settings()['advance_deadline'] ?? '08:00:00')) ? 'pending' : 'closed');
        }
        if ($state === 'present') {
            $counts['present']++;
        } elseif ($state === 'half_day') {
            $counts['present'] += 0.5;
            $counts['missed'] += 0.5;
        } elseif (in_array($state, ['leave', 'sick'], true)) {
            $counts['excused']++;
        } elseif ($state === 'absent' || $state === 'closed') {
            $counts['missed']++;
        } else {
            $counts['pending']++;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $ymd, $tz);
        $days[] = [
            'date' => $ymd,
            'label' => $dt ? $dt->format('D') : $ymd,
            'state' => $state,
        ];
    }

    return ['days' => $days, 'counts' => $counts];
}

/**
 * Manager "daily digest" — actionable numbers for one date, each drill-down
 * links to the page that shows the detail.
 *
 * @return array{
 *     absent:int, excused:int, pendingLate:int, missingSow:int,
 *     month: array{present:int,absent:int,excused:int,totalDays:int}
 * }
 */
function manager_daily_digest(string $date): array
{
    $totals = static function (string $from, string $to): array {
        $stmt = db()->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN a.status = 'present' THEN 1 WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END), 0) AS present,
                COALESCE(SUM(CASE WHEN a.status = 'absent' THEN 1 WHEN a.status = 'half_day' THEN 0.5 ELSE 0 END), 0) AS absent,
                COALESCE(SUM(CASE WHEN a.status IN ('leave', 'sick') THEN 1 ELSE 0 END), 0) AS excused
             FROM attendance a
             JOIN users u ON u.id = a.user_id AND u.role = 'staff' AND u.active = 1
             WHERE a.attendance_date BETWEEN ? AND ?"
        );
        $stmt->execute([$from, $to]);
        $row = $stmt->fetch() ?: [];
        return [(float) ($row['present'] ?? 0), (float) ($row['absent'] ?? 0), (int) ($row['excused'] ?? 0)];
    };

    $day = [0.0, 0.0, 0];
    $month = ['present' => 0.0, 'absent' => 0.0, 'excused' => 0, 'totalDays' => 0.0];
    $notIn = 0;
    try {
        $day = $totals($date, $date);
        [$p, $a, $x] = $totals(substr($date, 0, 8) . '01', $date);
        $month = ['present' => $p, 'absent' => $a, 'excused' => $x, 'totalDays' => $p + $a + $x];
        if (is_working_day($date)) {
            $stmt = db()->prepare(
                "SELECT COUNT(*) FROM users u
                 WHERE u.role = 'staff' AND u.active = 1 AND COALESCE(u.joined_on, DATE(u.created_at)) <= ?
                   AND NOT EXISTS (SELECT 1 FROM attendance a WHERE a.user_id = u.id AND a.attendance_date = ?)"
            );
            $stmt->execute([$date, $date]);
            $notIn = (int) $stmt->fetchColumn();
        }
    } catch (Throwable $e) {
        // ignore
    }

    return [
        'absent' => $day[1],
        'excused' => $day[2],
        'not_in' => $notIn,
        'pendingLate' => 0,
        'missingSow' => 0,
        'month' => $month,
    ];
}

/** Day totals can include half-days: "6.5", or "6" when whole. */
function format_day_count(float|int $n): string
{
    $n = (float) $n;
    return floor($n) === $n ? (string) (int) $n : rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
}

/**
 * Upsert the overtime/undertime flags for one user on one day.
 * Inserts a row when none exists, otherwise updates flags + note in place.
 * Passing false for both flags still writes the row (records the mark).
 */
function set_overtime_flag(int $userId, string $date, bool $overtime, bool $undertime, int $managerId, ?string $note, DateTimeImmutable $at): void
{
    $pdo = db();
    $pdo->prepare(
        'INSERT INTO attendance_days (user_id, attendance_date, overtime, undertime, note, marked_by, marked_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
             overtime = VALUES(overtime),
             undertime = VALUES(undertime),
             note = VALUES(note),
             marked_by = VALUES(marked_by),
             marked_at = VALUES(marked_at)'
    )->execute([$userId, $date, $overtime ? 1 : 0, $undertime ? 1 : 0, $note, $managerId, $at->format('Y-m-d H:i:s')]);
}

/**
 * Overtime/undertime flags for one user on one date, or null when no row.
 *
 * @return array{overtime:bool,undertime:bool,note:?string,marked_by:?int,marked_at:?string}|null
 */
function fetch_attendance_day_flags(int $userId, string $date): ?array
{
    try {
        $stmt = db()->prepare(
            'SELECT overtime, undertime, note, marked_by, marked_at
             FROM attendance_days WHERE user_id = ? AND attendance_date = ? LIMIT 1'
        );
        $stmt->execute([$userId, $date]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        return null;
    }
    if (!$row) {
        return null;
    }
    return [
        'overtime' => (bool) $row['overtime'],
        'undertime' => (bool) $row['undertime'],
        'note' => $row['note'] !== null ? (string) $row['note'] : null,
        'marked_by' => $row['marked_by'] !== null ? (int) $row['marked_by'] : null,
        'marked_at' => $row['marked_at'] !== null ? (string) $row['marked_at'] : null,
    ];
}

function ensure_weekly_award_table(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS weekly_award_reports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            week_start DATE NOT NULL,
            week_end DATE NOT NULL,
            headline VARCHAR(180) NOT NULL,
            narrative TEXT NOT NULL,
            award_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            staff_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            payload MEDIUMTEXT NOT NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_weekly_award_week (week_start),
            CONSTRAINT fk_weekly_award_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

