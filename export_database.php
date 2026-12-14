<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="dasw_backup_' . date('Y-m-d_H-i-s') . '.sql"');

$dbConfig = app_config()['db'];
echo "-- DASW Database Export\n";
echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
echo "-- Database: " . $dbConfig['name'] . "\n";
echo "-- Host: " . $dbConfig['host'] . "\n\n";

try {
    $pdo = db();

    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        echo "--\n-- Table: $table\n--\n";

        // Get CREATE TABLE statement
        $createStmt = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        if ($createStmt) {
            echo $createStmt['Create Table'] . ";\n\n";
        }

        // Get INSERT statements
        $dataStmt = $pdo->query("SELECT * FROM `$table`");
        $rowCount = 0;

        while ($row = $dataStmt->fetch(PDO::FETCH_ASSOC)) {
            $values = [];
            foreach ($row as $col => $val) {
                if ($val === null) {
                    $values[] = "NULL";
                } elseif (is_int($val) || is_float($val)) {
                    $values[] = $val;
                } else {
                    $values[] = "'" . addslashes($val) . "'";
                }
            }
            echo "INSERT INTO `$table` VALUES (" . implode(", ", $values) . ");\n";
            $rowCount++;
        }

        echo "\n";
    }

    echo "-- Export completed\n";

} catch (Throwable $e) {
    echo "-- ERROR: " . $e->getMessage() . "\n";
}
