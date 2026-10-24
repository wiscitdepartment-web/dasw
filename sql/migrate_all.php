<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Runs every active migration in order, stopping at the first failure.
 * Command line: php sql/migrate_all.php
 * Browser: sign in as HR, open /sql/migrate_all.php, press "Run migration".
 * Retired migrations that delete data (v1_9, v1_10, v1_12) are never run.
 */
define('DASW_MIGRATE_ALL', true);

const DASW_MIGRATIONS = [
    'migrate_v1_1.php', 'migrate_v1_2.php', 'migrate_v1_3.php', 'migrate_v1_4.php',
    'migrate_v1_5.php', 'migrate_v1_6.php', 'migrate_v1_7.php', 'migrate_v1_8.php',
    'migrate_v1_11.php',
    'migrate_v1_13.php', 'migrate_v1_14.php', 'migrate_v1_15.php', 'migrate_v1_16.php',
    'migrate_v1_17.php', 'migrate_v1_18.php', 'migrate_v1_19.php', 'migrate_v1_20.php', 'migrate_v1_21.php',
];

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    @set_time_limit(300);
}
ob_start();

$GLOBALS['dasw_migration_current'] = null;
$GLOBALS['dasw_migration_done'] = 0;

register_shutdown_function(static function (): void {
    $current = $GLOBALS['dasw_migration_current'];
    if ($current !== null) {
        echo "\n\nSTOPPED at {$current}. Fix the error above, then run migrate_all.php again"
            . " (finished migrations are skipped safely).\n";
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(500);
        }
    }
});

$runMigration = static function (string $file): void {
    require __DIR__ . '/' . $file;
};

foreach (DASW_MIGRATIONS as $file) {
    $GLOBALS['dasw_migration_current'] = $file;
    echo "=== {$file} ===\n";
    $runMigration($file);
    echo "\n\n";
    $GLOBALS['dasw_migration_done']++;
}
$GLOBALS['dasw_migration_current'] = null;

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    http_response_code(200);
}
echo 'ALL DONE: ' . $GLOBALS['dasw_migration_done'] . ' migrations ran successfully. The database is up to date.' . "\n";
