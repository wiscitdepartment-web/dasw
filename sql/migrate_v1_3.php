<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_3.php
 * Adds users.joined_on for first-day grace (no auto-absent; submit after deadlines).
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
    if (!column_exists($pdo, 'users', 'joined_on')) {
        $pdo->exec(
            'ALTER TABLE users
             ADD COLUMN joined_on DATE NULL AFTER active'
        );
        $log[] = 'Added users.joined_on';
        $pdo->exec(
            'UPDATE users
             SET joined_on = DATE(created_at)
             WHERE joined_on IS NULL'
        );
        $log[] = 'Backfilled joined_on from created_at';
        $pdo->exec(
            'ALTER TABLE users
             MODIFY COLUMN joined_on DATE NOT NULL'
        );
        $log[] = 'Set joined_on NOT NULL';
    } else {
        $log[] = 'users.joined_on already exists';
    }

    $msg = "Migration v1.3 OK\n" . implode("\n", $log);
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
