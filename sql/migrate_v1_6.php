<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_6.php
 * (or open in browser on the host)
 * Adds users.position — the POSITION line printed on the QF-HR-061 form.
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
    if (!column_exists($pdo, 'users', 'position')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN position VARCHAR(80) NOT NULL DEFAULT '' AFTER department_id");
        $log[] = 'Added users.position column';
    } else {
        $log[] = 'users.position column already exists';
    }

    $msg = "Migration v1.6 OK\n" . implode("\n", $log);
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
