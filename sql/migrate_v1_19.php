<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_19.php
 * Indexes for date- and status-based lookups (dashboards, overtime badge, evaluation board, cleanups).
 */
require_once __DIR__ . '/../includes/helpers.php';

$pdo = db();
$log = [];
$indexes = [
    ['attendance', 'idx_att_date_status', '(attendance_date, status)'],
    ['reports', 'idx_reports_date_type', '(report_date, type)'],
    ['overtime_reports', 'idx_ot_status_date', '(status, report_date)'],
    ['users', 'idx_users_role_active', '(role, active)'],
];

try {
    $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    foreach ($indexes as [$table, $name, $cols]) {
        $exists->execute([$table, $name]);
        if ((int) $exists->fetchColumn() > 0) {
            $log[] = "$table.$name already present";
            continue;
        }
        $pdo->exec("ALTER TABLE `$table` ADD INDEX `$name` $cols");
        $log[] = "Added $table.$name $cols";
    }
    $msg = "Migration v1.19 OK\n" . implode("\n", $log);
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.19 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
