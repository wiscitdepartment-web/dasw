<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_5.php
 * (or open in browser on the host)
 * Adds the login_attempts table used for login rate limiting / lockout.
 */
require_once __DIR__ . '/../includes/helpers.php';

if (!function_exists('table_exists')) {
    function table_exists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);
        return (int) $stmt->fetchColumn() > 0;
    }
}

$pdo = db();
$log = [];

try {
    if (!table_exists($pdo, 'login_attempts')) {
        $pdo->exec(
            'CREATE TABLE login_attempts (
              id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              username VARCHAR(80) NOT NULL DEFAULT \'\',
              ip_address VARCHAR(45) NOT NULL DEFAULT \'\',
              attempted_at DATETIME NOT NULL,
              success TINYINT(1) NOT NULL DEFAULT 0,
              INDEX idx_login_user_time (username, attempted_at),
              INDEX idx_login_ip_time (ip_address, attempted_at)
            ) ENGINE=InnoDB'
        );
        $log[] = 'Created login_attempts table';
    } else {
        $log[] = 'login_attempts table already exists';
    }

    $msg = "Migration v1.5 OK\n" . implode("\n", $log);
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration failed: ' . $e->getMessage();
    exit(1);
}
