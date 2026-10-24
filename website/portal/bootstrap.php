<?php
define('PORTAL_ROOT', dirname(__DIR__));
define('PORTAL_DIR', __DIR__);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/erp-lib.php';

function portal_config(): array {
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $file = PORTAL_ROOT . '/data/config.php';
    $config = is_file($file) ? require $file : [];
    return $config + [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'deka_connect',
        'user' => 'root',
        'pass' => '',
    ];
}

function portal_db(): PDO {
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $cfg = portal_config();
    $host = $cfg['host'];
    $port = (int) $cfg['port'];
    $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $cfg['name']) ?: 'deka_connect';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ];
    $base = 'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4';
    try {
        $pdo = new PDO($base . ';dbname=' . $name, $cfg['user'], $cfg['pass'], $options);
    } catch (PDOException $e) {
        $server = new PDO($base, $cfg['user'], $cfg['pass'], $options);
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = new PDO($base . ';dbname=' . $name, $cfg['user'], $cfg['pass'], $options);
    }
    portal_migrate($pdo);
    portal_seed($pdo);
    portal_seed_erp($pdo);
    portal_seed_enterprise($pdo);
    return $pdo;
}

function portal_migrate(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS branches (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        city VARCHAR(120) NOT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        email VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        name VARCHAR(120) NOT NULL,
        role ENUM('admin','accounting','employee') NOT NULL DEFAULT 'employee',
        branch_id INT UNSIGNED DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_users_email (email),
        KEY idx_users_branch (branch_id),
        CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    portal_ensure_column($pdo, 'users', 'phone', 'VARCHAR(40) DEFAULT NULL');
    portal_ensure_column($pdo, 'users', 'job_title', 'VARCHAR(120) DEFAULT NULL');

    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(190) NOT NULL,
        client VARCHAR(190) NOT NULL,
        location VARCHAR(190) DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'ongoing',
        start_date DATE DEFAULT NULL,
        budget DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS material_requests (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        ref VARCHAR(40) NOT NULL,
        request_type VARCHAR(32) NOT NULL DEFAULT 'stock',
        requested_by INT UNSIGNED NOT NULL,
        dept VARCHAR(120) NOT NULL,
        items TEXT NOT NULL,
        est_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        priority VARCHAR(32) NOT NULL DEFAULT 'medium',
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        branch_id INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_mr_ref (ref),
        CONSTRAINT fk_mr_user FOREIGN KEY (requested_by) REFERENCES users (id),
        CONSTRAINT fk_mr_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS logistics (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        direction VARCHAR(16) NOT NULL,
        ref VARCHAR(40) NOT NULL,
        vendor VARCHAR(190) DEFAULT NULL,
        destination VARCHAR(190) DEFAULT NULL,
        items TEXT NOT NULL,
        qty DECIMAL(12,2) NOT NULL DEFAULT 1.00,
        total_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        order_date DATE DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        branch_id INT UNSIGNED DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_logistics_ref (ref),
        CONSTRAINT fk_logistics_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
        CONSTRAINT fk_logistics_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS disbursements (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        ref VARCHAR(40) NOT NULL,
        payee VARCHAR(190) NOT NULL,
        purpose TEXT NOT NULL,
        amount DECIMAL(14,2) NOT NULL,
        account_name VARCHAR(190) DEFAULT NULL,
        account_number VARCHAR(64) DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        requested_by INT UNSIGNED NOT NULL,
        branch_id INT UNSIGNED DEFAULT NULL,
        date_disbursed DATE DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_df_ref (ref),
        CONSTRAINT fk_df_user FOREIGN KEY (requested_by) REFERENCES users (id),
        CONSTRAINT fk_df_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        invoice_no VARCHAR(40) NOT NULL,
        client VARCHAR(190) NOT NULL,
        project_id INT UNSIGNED DEFAULT NULL,
        amount DECIMAL(14,2) NOT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'unpaid',
        due_date DATE DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_invoice_no (invoice_no),
        CONSTRAINT fk_inv_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL,
        CONSTRAINT fk_inv_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS accounting_entries (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        entry_date DATE NOT NULL,
        account VARCHAR(120) NOT NULL,
        type VARCHAR(16) NOT NULL,
        description VARCHAR(255) NOT NULL,
        amount DECIMAL(14,2) NOT NULL,
        ref VARCHAR(40) DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        CONSTRAINT fk_acct_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS warehouse (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        sku VARCHAR(64) NOT NULL,
        item_name VARCHAR(190) NOT NULL,
        qty DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        unit VARCHAR(24) NOT NULL DEFAULT 'pc',
        location VARCHAR(190) DEFAULT NULL,
        branch_id INT UNSIGNED DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_warehouse_sku (sku),
        CONSTRAINT fk_wh_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        body TEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        CONSTRAINT fk_msg_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED DEFAULT NULL,
        action VARCHAR(190) NOT NULL,
        details VARCHAR(255) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        title VARCHAR(190) NOT NULL,
        body VARCHAR(255) DEFAULT NULL,
        href VARCHAR(190) DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_notice_user (user_id, is_read, id),
        CONSTRAINT fk_notice_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    portal_migrate_erp($pdo);
}

function portal_ensure_column(PDO $pdo, string $table, string $column, string $definition): void {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    if ((int) $stmt->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
    }
}

function portal_seed(PDO $pdo): void {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $pdo->exec("INSERT INTO branches (name, city) VALUES
        ('Bacolod HQ', 'Bacolod'),
        ('Iloilo', 'Iloilo'),
        ('Palawan', 'Puerto Princesa'),
        ('Makati', 'Makati')
    ");

    $users = [
        ['admin@dekasales.com', 'dekaadmin', 'Maria Santos', 'admin', 1],
        ['accounting@dekasales.com', 'dekaaccount', 'Rico Villanueva', 'accounting', 1],
        ['juan.delacruz@dekasales.com', 'deka123', 'Juan Dela Cruz', 'employee', 1],
        ['ana.reyes@dekasales.com', 'deka123', 'Ana Reyes', 'employee', 2],
    ];
    $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, name, role, branch_id) VALUES (?,?,?,?,?)');
    foreach ($users as $user) {
        $stmt->execute([$user[0], password_hash($user[1], PASSWORD_DEFAULT), $user[2], $user[3], $user[4]]);
    }

    $pdo->exec("INSERT INTO projects (name, client, location, status, start_date, budget) VALUES
        ('Wilcon Depot — Pila, Laguna', 'Wilcon Depot', 'Pila, Laguna', 'completed', '2025-06-12', 4200000),
        ('Wilcon Depot Mayamot', 'Wilcon Depot', 'Antipolo', 'ongoing', '2026-01-18', 3800000),
        ('Cadiz City Public Market', 'LGU Cadiz', 'Cadiz City', 'ongoing', '2026-03-02', 2500000),
        ('Riverside Medical Center HVAC', 'Riverside Medical Center', 'Bacolod', 'planning', '2026-09-01', 6100000)
    ");

    $pdo->exec("INSERT INTO warehouse (sku, item_name, qty, unit, location, branch_id) VALUES
        ('AC-VRF-01', 'VRF Outdoor Unit 10HP', 6, 'unit', 'Bacolod warehouse', 1),
        ('FP-SPR-20', 'Sprinkler Head 1/2\"', 240, 'pc', 'Bacolod warehouse', 1),
        ('SS-HOOD-03', 'Stainless Exhaust Hood 8ft', 4, 'unit', 'Iloilo warehouse', 2),
        ('EL-CB-60', '60A Circuit Breaker', 38, 'pc', 'Makati warehouse', 4),
        ('DU-GI-12', 'GI Duct 12\"', 80, 'm', 'Bacolod warehouse', 1)
    ");

    $pdo->exec("INSERT INTO material_requests (ref, request_type, requested_by, dept, items, est_cost, priority, status, branch_id) VALUES
        ('MR-2026-014', 'purchase', 3, 'MEP / Site', '2x VRF 10HP, copper pipes, insulation', 185000, 'high', 'pending', 1),
        ('MR-2026-013', 'stock', 4, 'Warehouse', 'Sprinkler heads, jockey pump gasket', 24000, 'medium', 'approved', 2),
        ('MR-2026-012', 'purchase', 3, 'Kitchen fab', 'Stainless sheets 304, 4x8, 1.5mm', 67000, 'urgent', 'pending', 1)
    ");

    $pdo->exec("INSERT INTO logistics (direction, ref, vendor, destination, items, qty, total_cost, order_date, status, branch_id, created_by) VALUES
        ('incoming', 'IN-088', 'Koppel PH', NULL, 'VRF outdoor units', 2, 162000, '2026-09-02', 'in-transit', 1, 3),
        ('incoming', 'IN-087', 'Local steel', NULL, 'GI sheets for ducting', 40, 28000, '2026-08-28', 'delivered', 1, 3),
        ('outgoing', 'OUT-054', NULL, 'Wilcon Mayamot', 'Exhaust hood + fire hose cabinets', 1, 0, '2026-09-04', 'scheduled', 1, 3),
        ('outgoing', 'OUT-053', NULL, 'Cadiz Public Market', 'Panel boards and breakers', 1, 0, '2026-08-30', 'delivered', 1, 3)
    ");

    $pdo->exec("INSERT INTO disbursements (ref, payee, purpose, amount, account_name, account_number, status, requested_by, branch_id, date_disbursed) VALUES
        ('DF-041', 'Metro Steel Trading', 'GI sheets for Cadiz ducts', 28000, 'Metro Steel Trading', '0012-3344-89', 'pending', 3, 1, NULL),
        ('DF-040', 'Juan Dela Cruz', 'Site petty cash — Mayamot', 8000, 'Juan Dela Cruz', '0919-991-0946', 'released', 3, 1, '2026-09-01')
    ");

    $pdo->exec("INSERT INTO invoices (invoice_no, client, project_id, amount, status, due_date, created_by) VALUES
        ('INV-2026-018', 'Wilcon Depot', 2, 950000, 'unpaid', '2026-09-30', 2),
        ('INV-2026-017', 'LGU Cadiz', 3, 420000, 'partial', '2026-09-15', 2),
        ('INV-2026-016', 'Wilcon Depot', 1, 1100000, 'paid', '2026-08-20', 2)
    ");

    $pdo->exec("INSERT INTO accounting_entries (entry_date, account, type, description, amount, ref, created_by) VALUES
        ('2026-09-01', 'Accounts Receivable', 'debit', 'Progress billing Mayamot', 950000, 'INV-2026-018', 2),
        ('2026-08-20', 'Cash', 'debit', 'Collection Wilcon Laguna', 1100000, 'INV-2026-016', 2),
        ('2026-08-20', 'Accounts Receivable', 'credit', 'Collection Wilcon Laguna', 1100000, 'INV-2026-016', 2),
        ('2026-09-01', 'Petty Cash', 'credit', 'Site petty cash release', 8000, 'DF-040', 2)
    ");

    $pdo->exec("INSERT INTO messages (user_id, body) VALUES
        (1, 'Reminder: submit material requests before Thursday for weekend deliveries.'),
        (2, 'INV-2026-018 is waiting for client confirmation.'),
        (3, 'Mayamot site needs the VRF units by Friday.')
    ");

    $pdo->exec("INSERT INTO activity_log (user_id, action, details) VALUES
        (1, 'System seeded', 'Local DekaConnect database initialized'),
        (3, 'Created material request', 'MR-2026-014'),
        (2, 'Created invoice', 'INV-2026-018')
    ");
}

function portal_user(): ?array {
    return $_SESSION['portal_user'] ?? null;
}

function portal_require_login(): array {
    $user = portal_user();
    if (!$user) {
        header('Location: ' . portal_url('login.php'));
        exit;
    }
    return $user;
}

function portal_require_role(array $roles): array {
    $user = portal_require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'You do not have access to this module.';
        exit;
    }
    return $user;
}

function portal_is_admin_finance(): bool {
    $user = portal_user();
    return $user && in_array($user['role'], ['admin', 'accounting'], true);
}

function portal_url(string $path): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $inPortal = str_contains($script, '/portal/');
    if (str_starts_with($path, 'login.php') || $path === 'logout.php') {
        return $inPortal ? '../' . $path : $path;
    }
    if ($inPortal) {
        return $path;
    }
    return 'portal/' . ltrim($path, '/');
}

function portal_asset(string $path): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return str_contains($script, '/portal/') ? '../' . ltrim($path, '/') : $path;
}

function portal_csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function portal_verify_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(400);
        echo 'Invalid session token. Refresh and try again.';
        exit;
    }
}

function portal_password_strong(string $password): bool {
    return strlen($password) >= 8
        && (bool) preg_match('/[A-Z]/', $password)
        && (bool) preg_match('/[a-z]/', $password)
        && (bool) preg_match('/[0-9]/', $password)
        && (bool) preg_match('/[^A-Za-z0-9]/', $password);
}

function portal_flash(?string $message = null, string $type = 'ok'): ?array {
    if ($message !== null) {
        $_SESSION['flash'] = ['text' => $message, 'type' => $type];
        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function portal_log(string $action, string $details = ''): void {
    $user = portal_user();
    portal_db()->prepare('INSERT INTO activity_log (user_id, action, details) VALUES (?,?,?)')
        ->execute([$user['id'] ?? null, $action, $details]);
}

function portal_notify(int $userId, string $title, string $body = '', string $href = '', ?int $exceptUserId = null): void {
    if ($userId < 1 || ($exceptUserId !== null && $userId === $exceptUserId)) {
        return;
    }
    portal_db()->prepare('INSERT INTO notifications (user_id, title, body, href) VALUES (?,?,?,?)')
        ->execute([$userId, $title, $body, $href]);
}

function portal_notify_roles(array $roles, string $title, string $body = '', string $href = '', ?int $exceptUserId = null): void {
    if (!$roles) {
        return;
    }
    $placeholders = implode(',', array_fill(0, count($roles), '?'));
    $stmt = portal_db()->prepare('SELECT id FROM users WHERE is_active = 1 AND role IN (' . $placeholders . ')');
    $stmt->execute(array_values($roles));
    foreach ($stmt->fetchAll() as $row) {
        portal_notify((int) $row['id'], $title, $body, $href, $exceptUserId);
    }
}

function portal_notify_finance(string $title, string $body = '', string $href = '', ?int $exceptUserId = null): void {
    portal_notify_roles(['admin', 'accounting'], $title, $body, $href, $exceptUserId);
}

function portal_notifications(int $userId, int $limit = 8): array {
    $limit = max(1, min(50, $limit));
    $stmt = portal_db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function portal_unread_count(int $userId): int {
    $stmt = portal_db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function portal_mark_read(int $userId, int $id): ?array {
    $stmt = portal_db()->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if (empty($row['is_read'])) {
        portal_db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
    }
    return $row;
}

function portal_mark_all_read(int $userId): void {
    portal_db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$userId]);
}

function portal_notice_href(string $href): string {
    $href = trim($href);
    if ($href === '' || preg_match('#^(https?:)?//#i', $href) || str_starts_with($href, '/') || str_contains($href, '..')) {
        return 'erp.php';
    }
    return $href;
}

function portal_ago(?string $dt): string {
    $time = strtotime((string) $dt);
    if (!$time) {
        return '';
    }
    $diff = time() - $time;
    if ($diff < 45) {
        return 'just now';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . 'd ago';
    }
    return date('M j', $time);
}

function portal_ref(string $prefix): string {
    return erp_next_ref(portal_db(), $prefix);
}

function peso($amount): string {
    return '₱' . number_format((float) $amount, 2);
}

function h($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function portal_icon(string $name): string {
    $icons = [
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline>',
        'box' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path>',
        'truck' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"></path><path d="M15 18H9"></path><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"></path><circle cx="17" cy="18" r="2"></circle><circle cx="7" cy="18" r="2"></circle>',
        'layers' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"></path><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"></path><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"></path>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>',
        'bank' => '<line x1="3" x2="21" y1="22" y2="22"></line><line x1="6" x2="6" y1="18" y2="11"></line><line x1="10" x2="10" y1="18" y2="11"></line><line x1="14" x2="14" y1="18" y2="11"></line><line x1="18" x2="18" y1="18" y2="11"></line><polygon points="12 2 20 7 4 7"></polygon>',
        'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>',
        'inbox' => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>',
        'check' => '<polyline points="20 6 9 17 4 12"></polyline>',
        'warehouse' => '<path d="M22 8.35V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8.35A2 2 0 0 1 3.26 6.5l8-3.2a2 2 0 0 1 1.48 0l8 3.2A2 2 0 0 1 22 8.35Z"></path><path d="M6 18h12"></path><path d="M6 14h12"></path><rect x="6" y="10" width="12" height="12"></rect>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>',
        'clock' => '<circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" x2="9" y1="12" y2="12"></line>',
        'menu' => '<line x1="4" x2="20" y1="6" y2="6"></line><line x1="4" x2="20" y1="12" y2="12"></line><line x1="4" x2="20" y1="18" y2="18"></line>',
        'close' => '<line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>',
        'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle>',
        'eyeoff' => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path><path d="M6.61 6.61 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path><line x1="2" x2="22" y1="2" y2="22"></line>',
        'plus' => '<line x1="12" x2="12" y1="5" y2="19"></line><line x1="5" x2="19" y1="12" y2="12"></line>',
        'alert' => '<circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line>',
        'arrow' => '<polyline points="9 18 15 12 9 6"></polyline>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M8 10h.01"></path><path d="M16 10h.01"></path><path d="M8 14h.01"></path><path d="M16 14h.01"></path>',
        'factory' => '<path d="M2 20h20"></path><path d="M5 20V10l5 4V10l5 4V8h5v12"></path>',
        'handshake' => '<path d="m11 17 2 2a1 1 0 1 0 3-3"></path><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"></path><path d="m21 3 1 11h-2"></path><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"></path><path d="M3 4h8"></path>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>',
        'cart' => '<circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>',
    ];
    $path = $icons[$name] ?? $icons['box'];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
}

function portal_nav(array $user): array {
    $admin = $user['role'] === 'admin';
    $finance = in_array($user['role'], ['admin', 'accounting'], true);
    $nav = [
        'Operations' => [
            ['dashboard.php', 'Dashboard', 'home'],
            ['material-request.php', 'Material Request', 'box'],
            ['projects.php', 'Project Overview', 'briefcase'],
            ['logistics.php', 'Logistics', 'truck'],
            ['channels.php', 'Channels', 'message'],
        ],
        'Finance' => $finance
            ? [
                ['leads.php', 'Website Leads', 'inbox'],
                ['accounting.php', 'Accounting', 'bank'],
                ['billing.php', 'Billing', 'file'],
                ['disbursement.php', 'Disbursement Fund', 'wallet'],
            ]
            : [
                ['disbursement.php', 'Disbursement Fund', 'wallet'],
            ],
    ];
    if ($finance) {
        $adminItems = [
            ['incoming-requests.php', 'Incoming Requests', 'inbox'],
            ['users.php', 'Account Management', 'users'],
        ];
        if ($admin) {
            $adminItems[] = ['approvals.php', 'Edit Approvals', 'check'];
        }
        $adminItems[] = ['warehouse.php', 'Warehouse Stock', 'warehouse'];
        $adminItems[] = ['projects.php?manage=1', 'Project Management', 'layers'];
        $nav['Admin'] = $adminItems;
        $nav['History'] = [
            ['history.php', 'All History', 'clock'],
        ];
    }
    $erpNav = [['erp.php', 'ERP Overview', 'layers']];
    foreach (['sales', 'purchase', 'production', 'hr', 'payroll'] as $key) {
        foreach (portal_erp_modules($user) as $module) {
            if ($module['key'] === $key && in_array($user['role'], $module['roles'], true)) {
                $erpNav[] = [$module['href'], $module['title'], $module['icon']];
                if ($key === 'sales') {
                    $erpNav[] = ['leads.php', 'Website Leads', 'inbox'];
                }
            }
        }
    }
    if ($admin) {
        $erpNav[] = ['security.php', 'Data Security', 'shield'];
    }
    return ['ERP' => $erpNav] + $nav;
}

function status_class(string $status): string {
    $map = [
        'new' => 'warn',
        'assigned' => 'info',
        'quoted' => 'ok',
        'converted' => 'ok',
        'closed' => 'muted',
        'pending' => 'warn',
        'in-transit' => 'warn',
        'scheduled' => 'warn',
        'approved' => 'ok',
        'released' => 'ok',
        'delivered' => 'ok',
        'paid' => 'ok',
        'completed' => 'ok',
        'active' => 'ok',
        'rejected' => 'bad',
        'unpaid' => 'bad',
        'inactive' => 'bad',
        'partial' => 'info',
        'ongoing' => 'info',
        'planning' => 'info',
        'high' => 'warn',
        'urgent' => 'bad',
        'medium' => 'info',
        'low' => 'ok',
        'debit' => 'info',
        'credit' => 'ok',
        'quotation' => 'info',
        'confirmed' => 'ok',
        'invoiced' => 'ok',
        'cancelled' => 'bad',
        'draft' => 'muted',
        'ordered' => 'warn',
        'received' => 'ok',
        'queued' => 'info',
        'in-progress' => 'warn',
        'issued' => 'ok',
        'vacation' => 'info',
        'sick' => 'warn',
    ];
    return $map[$status] ?? 'muted';
}

function portal_pager(string $base, int $page, int $pages, string $hash = ''): string {
    if ($pages <= 1) {
        return '';
    }
    $suffix = $hash !== '' ? '#' . $hash : '';
    $html = '<nav class="pager" aria-label="Pagination">';
    if ($page > 1) {
        $html .= '<a class="pager-link" href="' . h($base) . '?page=' . ($page - 1) . $suffix . '">Prev</a>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        $html .= '<a class="pager-link' . ($i === $page ? ' is-active' : '') . '" href="' . h($base) . '?page=' . $i . $suffix . '">' . $i . '</a>';
    }
    if ($page < $pages) {
        $html .= '<a class="pager-link" href="' . h($base) . '?page=' . ($page + 1) . $suffix . '">Next</a>';
    }
    $html .= '</nav>';
    return $html;
}

function portal_when(?string $dt): string {
    if (!$dt) {
        return '—';
    }
    $time = strtotime($dt);
    return $time ? date('M j, Y g:i A', $time) : $dt;
}

function portal_header(string $title, array $user): void {
    $flash = portal_flash();
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $initials = strtoupper(substr($user['name'], 0, 2));
    $notices = portal_notifications((int) $user['id'], 8);
    $unread = portal_unread_count((int) $user['id']);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($title) ?> | DekaConnect</title>
  <link rel="icon" type="image/png" href="<?= h(portal_asset('images/wisc-mark.png')) ?>?v=4">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= h(portal_asset('assets/css/portal.css')) ?>?v=12">
</head>
<body class="portal<?= $flash ? ' flash-open' : '' ?>">
  <?php if ($flash): ?>
  <?php $flashOk = ($flash['type'] ?? 'ok') !== 'bad'; ?>
  <div class="flash-modal" id="flash-modal" role="dialog" aria-modal="true" aria-labelledby="flash-modal-title">
    <div class="flash-modal-backdrop" data-close-flash></div>
    <div class="flash-modal-card">
      <button class="flash-modal-close" type="button" data-close-flash aria-label="Close"><?= portal_icon('close') ?></button>
      <img src="<?= h(portal_asset('images/wisc-mark.png')) ?>?v=4" alt="Deka Sales" width="52" height="52">
      <span class="flash-modal-ico <?= $flashOk ? 'ok' : 'bad' ?>"><?= portal_icon($flashOk ? 'check' : 'alert') ?></span>
      <h2 id="flash-modal-title"><?= $flashOk ? 'Done' : 'Couldn’t complete that' ?></h2>
      <p><?= h($flash['text']) ?></p>
      <button class="btn full" type="button" data-close-flash autofocus>Okay</button>
    </div>
  </div>
  <?php endif; ?>
  <div class="overlay" id="sidebar-overlay"></div>
  <div class="app">
    <aside class="sidebar" id="sidebar">
      <div class="side-brand">
        <img src="<?= h(portal_asset('images/wisc-mark.png')) ?>?v=4" alt="Deka Sales">
        <div>
          <strong>DekaConnect</strong>
          <small>Employee portal</small>
        </div>
        <button class="icon-btn side-close" type="button" id="sidebar-close" aria-label="Close menu"><?= portal_icon('close') ?></button>
      </div>
      <nav>
        <?php foreach (portal_nav($user) as $group => $links): ?>
          <?php
            $groupOpen = false;
            foreach ($links as [$href]) {
                $file = explode('?', $href)[0];
                $manageHref = str_contains($href, 'manage=1');
                if ($script === $file && ($file !== 'projects.php' || $manageHref === isset($_GET['manage']))) {
                    $groupOpen = true;
                    break;
                }
            }
          ?>
          <details class="nav-group" <?= $groupOpen ? 'open' : '' ?>>
            <summary class="nav-label"><?= h($group) ?></summary>
            <?php foreach ($links as [$href, $label, $icon]): ?>
              <?php
                $file = explode('?', $href)[0];
                $manageHref = str_contains($href, 'manage=1');
                $active = $script === $file && ($file !== 'projects.php' || $manageHref === isset($_GET['manage']));
              ?>
              <a class="<?= $active ? 'is-active' : '' ?>" href="<?= h($href) ?>"><?= portal_icon($icon) ?> <?= h($label) ?></a>
            <?php endforeach; ?>
          </details>
        <?php endforeach; ?>
      </nav>
    </aside>
    <div class="main">
      <header class="topbar">
        <button class="icon-btn" type="button" id="sidebar-toggle" aria-label="Open menu"><?= portal_icon('menu') ?></button>
        <h1><?= h($title) ?></h1>
        <div class="top-user">
          <?php if (!empty($user['branch_name'])): ?>
            <span class="chip"><?= h($user['branch_name']) ?></span>
          <?php endif; ?>
          <details class="notice-menu">
            <summary class="icon-btn notice-bell" aria-label="<?= $unread ? $unread . ' unread notifications' : 'Notifications' ?>">
              <?= portal_icon('bell') ?>
              <?php if ($unread): ?>
                <span class="notice-dot"><?= $unread > 9 ? '9+' : $unread ?></span>
              <?php endif; ?>
            </summary>
            <div class="menu notice-panel">
              <div class="notice-head">
                <strong>Notifications</strong>
                <?php if ($unread): ?>
                  <form method="post" action="notifications.php">
                    <input type="hidden" name="csrf" value="<?= h(portal_csrf_token()) ?>">
                    <input type="hidden" name="action" value="read_all">
                    <button class="link" type="submit">Mark all read</button>
                  </form>
                <?php endif; ?>
              </div>
              <?php if (!$notices): ?>
                <p class="notice-empty">You're all caught up.</p>
              <?php endif; ?>
              <?php foreach ($notices as $notice): ?>
                <a class="notice-item<?= empty($notice['is_read']) ? ' is-unread' : '' ?>" href="notifications.php?open=<?= (int) $notice['id'] ?>">
                  <b><?= h($notice['title']) ?></b>
                  <?php if (!empty($notice['body'])): ?><span><?= h($notice['body']) ?></span><?php endif; ?>
                  <time><?= h(portal_ago($notice['created_at'])) ?></time>
                </a>
              <?php endforeach; ?>
              <a class="notice-all" href="notifications.php">See all</a>
            </div>
          </details>
          <details class="user-menu">
            <summary><span class="avatar"><?= h($initials) ?></span> <span><?= h($user['name']) ?></span></summary>
            <div class="menu">
              <a href="profile.php"><?= portal_icon('user') ?> My Profile</a>
              <a href="<?= h(portal_url('logout.php')) ?>"><?= portal_icon('logout') ?> Sign out</a>
            </div>
          </details>
        </div>
      </header>
      <div class="content">
    <?php
}

function portal_footer(): void {
    ?>
      </div>
    </div>
  </div>
  <script src="<?= h(portal_asset('assets/js/portal.js')) ?>?v=10"></script>
</body>
</html>
    <?php
}

function current_user_row(): array {
    $user = portal_require_login();
    $row = portal_db()->prepare('SELECT u.*, b.name AS branch_name, b.city AS branch_city FROM users u LEFT JOIN branches b ON b.id = u.branch_id WHERE u.id = ?');
    $row->execute([$user['id']]);
    $full = $row->fetch();
    if (!$full || !$full['is_active']) {
        $_SESSION = [];
        header('Location: ' . portal_url('login.php'));
        exit;
    }
    $_SESSION['portal_user'] = [
        'id' => (int) $full['id'],
        'email' => $full['email'],
        'name' => $full['name'],
        'role' => $full['role'],
        'branch_id' => $full['branch_id'],
        'branch_name' => $full['branch_name'],
    ];
    return $_SESSION['portal_user'];
}
