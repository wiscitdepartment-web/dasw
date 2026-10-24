<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_14.php
 * (or open in browser on the host)
 * Adds the director role so Board of Directors can monitor DASW like HR.
 */
require_once __DIR__ . '/../includes/helpers.php';

$pdo = db();
$log = [];

try {
    $stmt = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute(['users', 'role']);
    $columnType = strtolower((string) $stmt->fetchColumn());

    if ($columnType === '') {
        throw new RuntimeException('users.role column was not found.');
    }

    if (!str_contains($columnType, 'director')) {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('manager', 'staff', 'director') NOT NULL DEFAULT 'staff'");
        $log[] = 'Added director to users.role';
    } else {
        $log[] = 'users.role already includes director';
    }

    $msg = "Migration v1.14 OK\n" . implode("\n", $log);
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.14 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
