<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_21.php
 * Adds users.hired_on (company hire date, records only). users.joined_on stays the DASW start date
 * that attendance counts from, so employees hired before DASW are not marked Absent for old days.
 */
require_once __DIR__ . '/../includes/helpers.php';

try {
    $pdo = db();
    if ($pdo->query("SHOW COLUMNS FROM users LIKE 'hired_on'")->fetch()) {
        $line = 'users.hired_on already present';
    } else {
        $after = $pdo->query("SHOW COLUMNS FROM users LIKE 'joined_on'")->fetch() ? ' AFTER joined_on' : '';
        $pdo->exec('ALTER TABLE users ADD COLUMN hired_on DATE NULL' . $after);
        $line = 'Added users.hired_on';
    }
    $msg = "Migration v1.21 OK\n" . $line;
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.21 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
