<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('manager/settings.php');
}

@set_time_limit(120);

$pdo = db();
$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
// Sign-in throttle rows are short-lived; restoring them would only re-lock accounts.
$structureOnly = ['login_attempts'];

$ident = static fn(string $name): string => '`' . str_replace('`', '``', $name) . '`';
$value = static fn($v): string => $v === null ? 'NULL' : $pdo->quote((string) $v);

$now = new DateTimeImmutable('now');
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="dasw-backup-' . $now->format('Ymd-Hi') . '.sql"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
while (ob_get_level() > 0) {
    ob_end_clean();
}

echo "-- DASW database backup\n";
echo '-- Created ' . $now->format('Y-m-d H:i T') . ' by ' . str_replace(["\r", "\n"], ' ', (string) $user['name']) . "\n";
echo "-- Restore: phpMyAdmin > select the DASW database > Import > choose this file.\n\n";
echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";

foreach ($tables as [$table]) {
    $create = $pdo->query('SHOW CREATE TABLE ' . $ident($table))->fetch(PDO::FETCH_NUM);
    echo "-- Table {$table}\n";
    echo 'DROP TABLE IF EXISTS ' . $ident($table) . ";\n";
    echo $create[1] . ";\n\n";

    if (in_array($table, $structureOnly, true)) {
        continue;
    }

    $rows = $pdo->query('SELECT * FROM ' . $ident($table));
    $batch = [];
    $columns = null;
    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        $columns ??= implode(', ', array_map($ident, array_keys($row)));
        $batch[] = '(' . implode(', ', array_map($value, array_values($row))) . ')';
        if (count($batch) === 100) {
            echo 'INSERT INTO ' . $ident($table) . " ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n";
            $batch = [];
        }
    }
    if ($batch) {
        echo 'INSERT INTO ' . $ident($table) . " ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n";
    }
    echo "\n";
}

echo "SET FOREIGN_KEY_CHECKS = 1;\n";
exit;
