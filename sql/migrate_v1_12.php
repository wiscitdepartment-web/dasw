<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard(true);

/**
 * Run once: php sql/migrate_v1_12.php
 * (or open in browser on the host)
 * Advance-only mode — drops late_requests table if present.
 */
require_once __DIR__ . '/../includes/helpers.php';

function table_exists_v112(PDO $pdo, string $table): bool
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
    if (table_exists_v112($pdo, 'late_requests')) {
        $pdo->exec('DROP TABLE IF EXISTS late_requests');
        $log[] = 'Dropped late_requests table';
    } else {
        $log[] = 'late_requests table already absent';
    }

    $msg = "Migration v1.12 OK\n" . implode("\n", $log);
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
