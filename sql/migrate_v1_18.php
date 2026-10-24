<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_18.php
 * Tightens relationships:
 * - Same collation (utf8mb4_unicode_ci) on every table.
 * - Deleting an HR account no longer deletes the evaluations it graded (SET NULL).
 * - Foreign keys for "who did this" columns and dasw_evaluations.report_id (SET NULL).
 */
require_once __DIR__ . '/../includes/helpers.php';

$pdo = db();
$log = [];

$fkExists = static function (string $table, string $name) use ($pdo): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    );
    $stmt->execute([$table, $name]);
    return (int) $stmt->fetchColumn() > 0;
};
$tableExists = static function (string $table) use ($pdo): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
};

try {
    $odd = $pdo->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND TABLE_COLLATION <> 'utf8mb4_unicode_ci'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($odd as $table) {
        $pdo->exec("ALTER TABLE `$table` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $log[] = "Converted $table to utf8mb4_unicode_ci";
    }

    if ($tableExists('dasw_evaluations')) {
        if ($fkExists('dasw_evaluations', 'fk_dasw_eval_manager')) {
            $pdo->exec('ALTER TABLE dasw_evaluations DROP FOREIGN KEY fk_dasw_eval_manager');
        }
        $pdo->exec('ALTER TABLE dasw_evaluations MODIFY evaluated_by INT UNSIGNED NULL');
        $pdo->exec('UPDATE dasw_evaluations SET evaluated_by = NULL WHERE evaluated_by IS NOT NULL AND evaluated_by NOT IN (SELECT id FROM users)');
        $pdo->exec('ALTER TABLE dasw_evaluations ADD CONSTRAINT fk_dasw_eval_manager FOREIGN KEY (evaluated_by) REFERENCES users(id) ON DELETE SET NULL');
        $log[] = 'dasw_evaluations.evaluated_by now ON DELETE SET NULL';
        if (!$fkExists('dasw_evaluations', 'fk_dasw_eval_report')) {
            $pdo->exec('UPDATE dasw_evaluations SET report_id = NULL WHERE report_id IS NOT NULL AND report_id NOT IN (SELECT id FROM reports)');
            $pdo->exec('ALTER TABLE dasw_evaluations ADD CONSTRAINT fk_dasw_eval_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL');
            $log[] = 'Added dasw_evaluations.report_id -> reports';
        }
    }

    $refs = [
        ['attendance', 'marked_by', 'fk_att_marked_by'],
        ['attendance_days', 'marked_by', 'fk_ad_marked_by'],
        ['overtime_reports', 'approved_by', 'fk_overtime_approved_by'],
        ['departments', 'created_by', 'fk_departments_created_by'],
        ['weekly_award_reports', 'created_by', 'fk_weekly_award_created_by'],
    ];
    foreach ($refs as [$table, $col, $name]) {
        if (!$tableExists($table) || $fkExists($table, $name)) {
            continue;
        }
        if ($table === 'weekly_award_reports') {
            $pdo->exec('ALTER TABLE weekly_award_reports MODIFY created_by INT UNSIGNED NULL');
        }
        $pdo->exec("UPDATE `$table` SET `$col` = NULL WHERE `$col` IS NOT NULL AND `$col` NOT IN (SELECT id FROM users)");
        $pdo->exec("ALTER TABLE `$table` ADD CONSTRAINT `$name` FOREIGN KEY (`$col`) REFERENCES users(id) ON DELETE SET NULL");
        $log[] = "Added $table.$col -> users";
    }

    $msg = "Migration v1.18 OK\n" . ($log ? implode("\n", $log) : 'Nothing to change');
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.18 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
