<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once (browser or CLI): php sql/migrate_v1_1.php
 * Adds weekend settings, holidays, late_requests, attendance.note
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

$pdo = db();
$log = [];

try {
    if (!column_exists($pdo, 'settings', 'weekend_sat_off')) {
        $pdo->exec('ALTER TABLE settings ADD COLUMN weekend_sat_off TINYINT(1) NOT NULL DEFAULT 1');
        $log[] = 'Added settings.weekend_sat_off';
    }
    if (!column_exists($pdo, 'settings', 'weekend_sun_off')) {
        $pdo->exec('ALTER TABLE settings ADD COLUMN weekend_sun_off TINYINT(1) NOT NULL DEFAULT 1');
        $log[] = 'Added settings.weekend_sun_off';
    }
    if (!column_exists($pdo, 'attendance', 'note')) {
        $pdo->exec('ALTER TABLE attendance ADD COLUMN note VARCHAR(255) NULL AFTER report_id');
        $log[] = 'Added attendance.note';
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS holidays (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          holiday_date DATE NOT NULL UNIQUE,
          name VARCHAR(160) NOT NULL DEFAULT \'\',
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );
    $log[] = 'Ensured holidays table';

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS late_requests (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          user_id INT UNSIGNED NOT NULL,
          request_date DATE NOT NULL,
          reason TEXT NOT NULL,
          status ENUM(\'pending\', \'approved\', \'rejected\') NOT NULL DEFAULT \'pending\',
          manager_note VARCHAR(255) NULL,
          reviewed_by INT UNSIGNED NULL,
          created_at DATETIME NOT NULL,
          reviewed_at DATETIME NULL,
          UNIQUE KEY uq_late_user_date (user_id, request_date),
          CONSTRAINT fk_late_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
          CONSTRAINT fk_late_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB'
    );
    $log[] = 'Ensured late_requests table';

    $msg = "Migration OK\n" . implode("\n", $log);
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
