<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_13.php
 * (or open in browser on the host)
 * Manager DASW evaluations — color coding + grading for Advance submissions.
 */
require_once __DIR__ . '/../includes/helpers.php';

function table_exists_v113(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

$pdo = db();
$log = [];

try {
    if (!table_exists_v113($pdo, 'dasw_evaluations')) {
        $pdo->exec(
            "CREATE TABLE dasw_evaluations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                report_date DATE NOT NULL,
                report_id INT UNSIGNED NULL,
                color ENUM('red', 'yellow', 'green') NOT NULL DEFAULT 'yellow',
                grade TINYINT UNSIGNED NOT NULL DEFAULT 0,
                late_minutes INT NOT NULL DEFAULT 0,
                scope_ok TINYINT(1) NOT NULL DEFAULT 0,
                on_time TINYINT(1) NOT NULL DEFAULT 0,
                manager_notes TEXT NULL,
                evaluated_by INT UNSIGNED NOT NULL,
                evaluated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_dasw_eval_user_date (user_id, report_date),
                KEY idx_dasw_eval_date (report_date),
                CONSTRAINT fk_dasw_eval_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_dasw_eval_manager FOREIGN KEY (evaluated_by) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $log[] = 'Created dasw_evaluations table';
    } else {
        $log[] = 'dasw_evaluations table already present';
    }

    echo "Migration v1.13 OK\n" . implode("\n", $log) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.13 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
