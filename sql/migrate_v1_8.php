<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_8.php
 * (or open in browser on the host)
 * Tier 3 — adds the attendance_days table for overtime/undertime flags.
 */
require_once __DIR__ . '/../includes/helpers.php';

function column_exists_v18(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

$pdo = db();
$log = [];

try {
    if (!column_exists_v18($pdo, 'attendance_days', 'id')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS attendance_days (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                attendance_date DATE NOT NULL,
                overtime TINYINT(1) NOT NULL DEFAULT 0,
                undertime TINYINT(1) NOT NULL DEFAULT 0,
                note VARCHAR(255) NULL,
                marked_by INT UNSIGNED NULL,
                marked_at DATETIME NOT NULL,
                UNIQUE KEY uq_user_date (user_id, attendance_date),
                CONSTRAINT fk_ad_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );
        $log[] = 'Created attendance_days table (overtime/undertime flags)';
    } else {
        $log[] = 'attendance_days table already exists';
    }

    $msg = "Migration v1.8 OK\n" . implode("\n", $log);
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
