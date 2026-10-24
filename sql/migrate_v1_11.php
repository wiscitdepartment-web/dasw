<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_11.php
 * Restores v1.1 features removed by migrate_v1_9 / v1_10:
 * - reports.type (advance|actual)
 * - settings.actual_deadline
 * - late_requests table
 * - match_notes table
 */
require_once __DIR__ . '/../includes/helpers.php';

function column_exists_v111(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function index_exists_v111(PDO $pdo, string $table, string $index): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $stmt->execute([$table, $index]);
    return (int) $stmt->fetchColumn() > 0;
}

function table_exists_v111(PDO $pdo, string $table): bool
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
    // 1. Restore reports.type
    if (!column_exists_v111($pdo, 'reports', 'type')) {
        $pdo->exec(
            "ALTER TABLE reports
             ADD COLUMN type ENUM('advance', 'actual') NOT NULL DEFAULT 'advance' AFTER report_date"
        );
        $log[] = 'Added reports.type (default advance for existing rows)';
    } else {
        $log[] = 'reports.type already present';
    }

    // Add typed unique key BEFORE dropping uq_user_date (FK needs a user_id-leading index).
    if (!index_exists_v111($pdo, 'reports', 'uq_user_date_type')) {
        $pdo->exec(
            'ALTER TABLE reports ADD UNIQUE KEY uq_user_date_type (user_id, report_date, type)'
        );
        $log[] = 'Added unique key uq_user_date_type';
    } else {
        $log[] = 'uq_user_date_type already present';
    }
    if (index_exists_v111($pdo, 'reports', 'uq_user_date')) {
        $pdo->exec('ALTER TABLE reports DROP INDEX uq_user_date');
        $log[] = 'Dropped unique key uq_user_date';
    }

    // 2. Restore settings.actual_deadline
    if (!column_exists_v111($pdo, 'settings', 'actual_deadline')) {
        $pdo->exec(
            "ALTER TABLE settings
             ADD COLUMN actual_deadline TIME NOT NULL DEFAULT '17:00:00' AFTER advance_deadline"
        );
        $log[] = 'Added settings.actual_deadline';
    } else {
        $log[] = 'settings.actual_deadline already present';
    }

    // 3. Restore late_requests
    if (!table_exists_v111($pdo, 'late_requests')) {
        $pdo->exec(
            "CREATE TABLE late_requests (
              id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              user_id INT UNSIGNED NOT NULL,
              request_date DATE NOT NULL,
              reason TEXT NOT NULL,
              status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
              manager_note VARCHAR(255) NULL,
              reviewed_by INT UNSIGNED NULL,
              created_at DATETIME NOT NULL,
              reviewed_at DATETIME NULL,
              UNIQUE KEY uq_late_user_date (user_id, request_date),
              CONSTRAINT fk_late_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
              CONSTRAINT fk_late_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB"
        );
        $log[] = 'Created late_requests table';
    } else {
        $log[] = 'late_requests table already present';
    }

    // 4. Restore match_notes
    if (!table_exists_v111($pdo, 'match_notes')) {
        $pdo->exec(
            "CREATE TABLE match_notes (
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
        $log[] = 'Created match_notes table';
    } else {
        $log[] = 'match_notes table already present';
    }

    // Ensure attendance.note exists (late approval notes)
    if (!column_exists_v111($pdo, 'attendance', 'note')) {
        $pdo->exec('ALTER TABLE attendance ADD COLUMN note VARCHAR(255) NULL AFTER report_id');
        $log[] = 'Added attendance.note';
    }

    $msg = "Migration v1.11 OK\n" . implode("\n", $log);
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
