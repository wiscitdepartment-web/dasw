<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard(true);

/**
 * Run once: php sql/migrate_v1_9.php
 * (or open in browser on the host)
 * Tier 3 — removes the Daily SOW ("actual") report type and match features.
 *
 * 1. Deletes all 'actual' reports (and their rows).
 * 2. Drops the match_notes table.
 * 3. Reports: drops the type column (Advance is implicit), unique key per user+date.
 * 4. Settings: drops the actual_deadline column.
 */
require_once __DIR__ . '/../includes/helpers.php';

function column_exists_v19(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function index_exists_v19(PDO $pdo, string $table, string $index): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $stmt->execute([$table, $index]);
    return (int) $stmt->fetchColumn() > 0;
}

function table_exists_v19(PDO $pdo, string $table): bool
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
    // 1. Delete all 'actual' reports + rows.
    if (column_exists_v19($pdo, 'reports', 'type')) {
        $pdo->exec(
            "DELETE rr FROM report_rows rr
             JOIN reports r ON r.id = rr.report_id
             WHERE r.type = 'actual'"
        );
        $pdo->exec("DELETE FROM reports WHERE type = 'actual'");
        $log[] = "Deleted 'actual' (Daily SOW) reports and rows";
    } else {
        $log[] = 'reports.type already removed — no actual data to delete';
    }

    // 2. Drop match_notes.
    if (table_exists_v19($pdo, 'match_notes')) {
        $pdo->exec('DROP TABLE IF EXISTS match_notes');
        $log[] = 'Dropped match_notes table';
    } else {
        $log[] = 'match_notes table already absent';
    }

    // 3. Reports: replace uq_user_date_type with uq_user_date, drop type.
    // fk_reports_user needs an index led by user_id, so the new key must exist
    // before the old one can be dropped.
    if (!index_exists_v19($pdo, 'reports', 'uq_user_date')) {
        $pdo->exec(
            'ALTER TABLE reports ADD UNIQUE KEY uq_user_date (user_id, report_date)'
        );
        $log[] = 'Added unique key uq_user_date (user_id, report_date)';
    } else {
        $log[] = 'uq_user_date already present';
    }
    if (column_exists_v19($pdo, 'reports', 'type')) {
        if (index_exists_v19($pdo, 'reports', 'uq_user_date_type')) {
            $pdo->exec('ALTER TABLE reports DROP INDEX uq_user_date_type');
        }
        $pdo->exec('ALTER TABLE reports DROP COLUMN type');
        $log[] = 'Dropped reports.type column';
    }

    // 4. Settings: drop actual_deadline.
    if (column_exists_v19($pdo, 'settings', 'actual_deadline')) {
        $pdo->exec('ALTER TABLE settings DROP COLUMN actual_deadline');
        $log[] = 'Dropped settings.actual_deadline column';
    } else {
        $log[] = 'settings.actual_deadline already absent';
    }

    $msg = "Migration v1.9 OK\n" . implode("\n", $log);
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
