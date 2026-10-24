<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard(true);

/**
 * Run once: php sql/migrate_v1_10.php
 * (or open in browser on the host)
 * Removes late Advance requests feature — drops late_requests table.
 */
require_once __DIR__ . '/../includes/helpers.php';

function table_exists_v110(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

$pdo = db();
$log = [];

try {
    if (table_exists_v110($pdo, 'late_requests')) {
        $pdo->exec('DROP TABLE IF EXISTS late_requests');
        $log[] = 'Dropped late_requests table';
    } else {
        $log[] = 'late_requests table already absent';
    }

    $msg = "Migration v1.10 OK\n" . implode("\n", $log);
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
