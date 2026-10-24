<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_15.php
 * (or open in browser on the host)
 * Stores manager weekly on-time award reports.
 */
require_once __DIR__ . '/../includes/helpers.php';

try {
    ensure_weekly_award_table();
    $msg = "Migration v1.15 OK\nweekly_award_reports table is ready";
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.15 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
