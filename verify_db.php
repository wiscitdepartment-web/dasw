<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: text/plain');

echo "=== Database Verification ===\n\n";

try {
    $pdo = db();

    echo "Database Host: " . app_config()['db']['host'] . "\n";
    echo "Database Name: " . app_config()['db']['name'] . "\n";
    echo "Database User: " . app_config()['db']['user'] . "\n\n";

    echo "=== Recent Reports (Last 10) ===\n\n";

    $stmt = $pdo->query("SELECT report_date, submitted_at, type FROM reports ORDER BY submitted_at DESC LIMIT 10");
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($reports)) {
        echo "No reports found.\n";
    } else {
        foreach ($reports as $r) {
            echo "Date: {$r['report_date']} | Submitted: {$r['submitted_at']} | Type: {$r['type']}\n";
        }
    }

    echo "\n=== Table Statistics ===\n\n";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        echo "$table: $count rows\n";
    }

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
