<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_20.php
 * Adds report_drafts so staff can write the Daily Accomplishment Report during the day
 * and submit it in the evening window.
 */
require_once __DIR__ . '/../includes/helpers.php';

try {
    $pdo = db();
    $existed = (bool) $pdo->query("SHOW TABLES LIKE 'report_drafts'")->fetch();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS report_drafts (
            user_id INT UNSIGNED NOT NULL,
            report_date DATE NOT NULL,
            type VARCHAR(10) NOT NULL,
            rows_json MEDIUMTEXT NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (user_id, report_date, type),
            CONSTRAINT fk_report_drafts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $msg = "Migration v1.20 OK\n" . ($existed ? 'report_drafts table already present' : 'Created report_drafts table');
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.20 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
