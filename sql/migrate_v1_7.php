<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_7.php
 * (or open in browser on the host)
 * Attendance states: widens attendance.status ENUM with leave/sick/half_day
 * and adds attendance.marked_by for manager-override auditing.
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

if (!function_exists('enum_has_value')) {
    function enum_has_value(PDO $pdo, string $table, string $column, string $value): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        $type = (string) $stmt->fetchColumn();
        return str_contains($type, "'" . $value . "'");
    }
}

$pdo = db();
$log = [];

try {
    if (!enum_has_value($pdo, 'attendance', 'status', 'leave')) {
        $pdo->exec(
            "ALTER TABLE attendance
             MODIFY status ENUM('present', 'absent', 'leave', 'sick', 'half_day') NOT NULL"
        );
        $log[] = 'Widened attendance.status ENUM (present, absent, leave, sick, half_day)';
    } else {
        $log[] = 'attendance.status ENUM already widened';
    }

    if (!column_exists($pdo, 'attendance', 'marked_by')) {
        $pdo->exec(
            'ALTER TABLE attendance ADD COLUMN marked_by INT UNSIGNED NULL AFTER report_id'
        );
        $log[] = 'Added attendance.marked_by column';
    } else {
        $log[] = 'attendance.marked_by column already exists';
    }

    $msg = "Migration v1.7 OK\n" . implode("\n", $log);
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
