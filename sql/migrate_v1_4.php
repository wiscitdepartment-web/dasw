<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_4.php
 * (or open in browser on the host)
 * Adds users.must_change_password for first-login / reset force-change.
 */
require_once __DIR__ . '/../includes/helpers.php';

if (!function_exists('column_exists')) {
    function column_exists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }
}

$pdo = db();
$log = [];

try {
    if (!column_exists($pdo, 'users', 'must_change_password')) {
        $pdo->exec(
            'ALTER TABLE users
             ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER active'
        );
        $log[] = 'Added users.must_change_password';
    } else {
        $log[] = 'users.must_change_password already exists';
    }

    $msg = "Migration v1.4 OK\n" . implode("\n", $log);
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
