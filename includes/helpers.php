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
    if (
        str_contains($host, 'localhost')
        || str_starts_with($host, '127.0.0.1')
        || str_ends_with($host, '.local')
    ) {
        return 'local';
    }

    return 'live';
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

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // true = more compatible on shared hosts / MariaDB
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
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
        return "NOTE: Upon completing your assigned objectives, please document and update your scope of work report to ensure transparency and project alignment. Accurately reporting completed tasks assists management in tracking project milestones, assessing resource allocation, and maintaining professional accountability. Please submit your accomplished scope of work report either on the day of (after 5:00 PM) or the next day, no later than 8:00 AM to your immediate Department Head or Team Leader.";
    }
    return "NOTE: Utilizing a daily to-do list report optimizes time management, minimizes operational stress, and ensures effective task tracking across key responsibilities. Documenting objectives fosters greater prioritization and professional accountability throughout the workday.\nPlease submit your to-do list either the day before or on the day of, no later than 8:00 AM to your immediate Department Head or Team Leader.";
}

function get_settings(): array
{
    $row = db()->query('SELECT * FROM settings WHERE id = 1')->fetch();
    if (!$row) {
        throw new RuntimeException('Settings row missing. Run sql/schema.sql.');
    }
    return $row;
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

/** URL-safe-ish random temporary password (12 chars, no ambiguous glyphs). */
function generate_temp_password(): string
{
    $alphabet = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < 12; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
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
        try {
            $pending = (int) db()->query(
                "SELECT COUNT(*) FROM late_requests WHERE status = 'pending'"
            )->fetchColumn();
        } catch (Throwable $e) {
            $pending = 0;
        }
        if ($pending > 0) {
            $out[] = [
                'level' => 'warn',
                'text' => $pending === 1
                    ? '1 late Advance request waiting for review.'
                    : $pending . ' late Advance requests waiting for review.',
                'href' => base_url('manager/late_requests.php'),
            ];
        }
        return $out;
    }

    if (($user['role'] ?? '') !== 'staff' || !is_working_day($today)) {
        return $out;
    }

    $uid = (int) $user['id'];
    $advance = fetch_report($uid, $today, 'advance');
    $actual = fetch_report($uid, $today, 'actual');
    $advanceOpen = is_before_deadline($today, $settings['advance_deadline']);
    $actualOpen = is_before_deadline($today, $settings['actual_deadline']);

    if (!$advance && $advanceOpen) {
        $left = seconds_until_deadline($today, $settings['advance_deadline']);
        if ($left <= $lead) {
            $out[] = [
                'level' => 'urgent',
                'text' => 'Advance deadline soon (' . format_countdown($left) . '). Submit before '
                    . substr($settings['advance_deadline'], 0, 5) . ' to mark Present.',
                'href' => base_url('advance.php'),
            ];
        }
    }

    if ($advance && !$actual && $actualOpen) {
        $left = seconds_until_deadline($today, $settings['actual_deadline']);
        if ($left <= $lead) {
            $out[] = [
                'level' => 'warn',
                'text' => 'Daily SOW due soon (' . format_countdown($left) . '). Submit by '
                    . substr($settings['actual_deadline'], 0, 5) . '.',
                'href' => base_url('actual.php'),
            ];
        }
    }

    try {
        $lateStmt = db()->prepare(
            "SELECT status FROM late_requests WHERE user_id = ? AND request_date = ? LIMIT 1"
        );
        $lateStmt->execute([$uid, $today]);
        $lateStatus = $lateStmt->fetchColumn();
        if ($lateStatus === 'pending') {
            $out[] = [
                'level' => 'info',
                'text' => 'Your late Advance request is pending manager review.',
                'href' => base_url('late_request.php'),
            ];
        }
    } catch (Throwable $e) {
        // table may be missing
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

function rows_from_post(array $post): array
{
    $slots = time_slots();
    $scopes = $post['scope'] ?? [];
    $qtys = $post['qty'] ?? [];
    $percents = $post['percent'] ?? [];
    $remarks = $post['remarks'] ?? [];

    $rows = [];
    foreach ($slots as $i => $slot) {
        $rows[] = [
            'time_slot' => $slot,
            'scope_of_work' => trim((string) ($scopes[$i] ?? '')),
            'qty' => trim((string) ($qtys[$i] ?? '')),
            'percent' => trim((string) ($percents[$i] ?? '')),
            'remarks' => trim((string) ($remarks[$i] ?? '')),
            'sort_order' => $i,
        ];
    }
    return $rows;
}

function validate_report_rows(array $rows): ?string
{
    $filled = 0;
    foreach ($rows as $row) {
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

    try {
        $stmt = db()->prepare('SELECT 1 FROM holidays WHERE holiday_date = ? LIMIT 1');
        $stmt->execute([$date]);
        if ($stmt->fetchColumn()) {
            return false;
        }
    } catch (Throwable $e) {
        // holidays table may not exist until migration
    }

    return true;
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

/** First calendar day on the job: no auto-absent; can still submit after deadlines until midnight. */
function has_join_day_grace(array $user, string $date): bool
{
    return user_joined_on($user) === $date;
}

function is_submission_open(array $user, string $date, string $deadlineTime): bool
{
    if (is_before_deadline($date, $deadlineTime)) {
        return true;
    }
    if (!has_join_day_grace($user, $date)) {
        return false;
    }
    $tz = new DateTimeZone(app_timezone());
    $end = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' 23:59:59', $tz);
    if (!$end) {
        return false;
    }
    return now_dt() <= $end;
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
    if (empty($_SESSION['user'])) {
        redirect('login.php');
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

function require_manager(): array
{
    $user = require_login();
    if ($user['role'] !== 'manager') {
        flash('error', 'Manager access required.');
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
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        return 'New password and confirmation do not match.';
    }
    return null;
}

function refresh_session_user(int $userId): void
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
    }
}

/** POSITION line for the QF-HR-061 form; falls back to "Staff" when unset. */
function user_position(array $user): string
{
    $position = trim((string) ($user['position'] ?? ''));
    return $position !== '' ? $position : 'Staff';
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
        for ($i = 0; $i < 5; $i++) {
            $ymd = $toDt->format('Y-m-d');
            if (is_working_day($ymd)) {
                $week[] = $ymd;
            }
            $toDt = $toDt->modify('-1 day');
        }
    }
    $week = array_reverse($week);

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
        } elseif (in_array($state, ['leave', 'sick', 'half_day'], true)) {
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
    $att = ['present' => 0, 'absent' => 0, 'leave' => 0, 'sick' => 0, 'half_day' => 0];
    try {
        $stmt = db()->prepare('SELECT status, COUNT(*) AS c FROM attendance WHERE attendance_date = ? GROUP BY status');
        $stmt->execute([$date]);
        foreach ($stmt->fetchAll() as $row) {
            if (isset($att[$row['status']])) {
                $att[$row['status']] = (int) $row['c'];
            }
        }
    } catch (Throwable $e) {
        // ignore
    }

    // Missing Daily SOW = has Advance but no Actual report yet today
    $missingSow = 0;
    try {
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM reports r
             WHERE r.type = 'advance' AND r.report_date = ?
               AND NOT EXISTS (
                   SELECT 1 FROM reports a WHERE a.user_id = r.user_id
                     AND a.type = 'actual' AND a.report_date = r.report_date
               )"
        );
        $stmt->execute([$date]);
        $missingSow = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        // ignore
    }

    // Month-to-date rollup across all active staff
    $month = ['present' => 0, 'absent' => 0, 'excused' => 0, 'totalDays' => 0];
    try {
        $mStart = substr($date, 0, 8) . '01';
        $stmt = db()->prepare(
            "SELECT status, COUNT(*) AS c FROM attendance
             WHERE attendance_date >= ? AND attendance_date <= ? GROUP BY status"
        );
        $stmt->execute([$mStart, $date]);
        foreach ($stmt->fetchAll() as $row) {
            $s = (string) $row['status'];
            if ($s === 'present' || $s === 'absent') {
                $month[$s] += (int) $row['c'];
                $month['totalDays'] += (int) $row['c'];
            } elseif (in_array($s, ['leave', 'sick', 'half_day'], true)) {
                $month['excused'] += (int) $row['c'];
                $month['totalDays'] += (int) $row['c'];
            }
        }
    } catch (Throwable $e) {
        // ignore
    }

    $excused = $att['leave'] + $att['sick'] + $att['half_day'];

    return [
        'absent' => $att['absent'],
        'excused' => $excused,
        'pendingLate' => pending_late_request_count(),
        'missingSow' => $missingSow,
        'month' => $month,
    ];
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
