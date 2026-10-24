<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once (browser or CLI): php sql/migrate_v1_2.php
 * Adds reminder lead minutes + match_notes for mismatch comments.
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
    if (!column_exists($pdo, 'settings', 'reminder_lead_minutes')) {
        $pdo->exec(
            'ALTER TABLE settings
             ADD COLUMN reminder_lead_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60
             AFTER actual_deadline'
        );
        $log[] = 'Added settings.reminder_lead_minutes';
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS match_notes (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          user_id INT UNSIGNED NOT NULL,
          note_date DATE NOT NULL,
          time_slot VARCHAR(40) NOT NULL DEFAULT '',
          note TEXT NOT NULL,
          created_by INT UNSIGNED NOT NULL,
          updated_at DATETIME NOT NULL,
          UNIQUE KEY uq_match_note (user_id, note_date, time_slot),
          CONSTRAINT fk_match_notes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
          CONSTRAINT fk_match_notes_manager FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB"
    );
    $log[] = 'Ensured match_notes table';

    $msg = "Migration v1.2 OK\n" . implode("\n", $log ?: ['Nothing new to apply']);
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
