<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_16.php
 * Stores Scope of Work / Overtime Accomplishment Reports.
 */
require_once __DIR__ . '/../includes/helpers.php';

try {
    ensure_overtime_tables();
    $msg = "Migration v1.16 OK\novertime_reports and overtime_rows are ready";
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.16 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
