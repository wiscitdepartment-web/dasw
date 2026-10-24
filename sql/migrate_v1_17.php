<?php
declare(strict_types=1);

require_once __DIR__ . '/_migration_guard.php';
migration_guard();

/**
 * Run once: php sql/migrate_v1_17.php
 * Adds users.photo for employee profile photos.
 */
require_once __DIR__ . '/../includes/helpers.php';

try {
    $pdo = db();
    $log = [];
    if ($pdo->query("SHOW COLUMNS FROM users LIKE 'photo'")->fetch()) {
        $log[] = 'users.photo already present';
    } else {
        $after = $pdo->query("SHOW COLUMNS FROM users LIKE 'position'")->fetch() ? ' AFTER position' : '';
        $pdo->exec('ALTER TABLE users ADD COLUMN photo VARCHAR(120) NULL' . $after);
        $log[] = 'Added users.photo';
    }
    $dir = dirname(__DIR__) . '/uploads/photos';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        $log[] = 'Could not create uploads/photos — create that folder by hand and make it writable.';
    } elseif (!is_writable($dir)) {
        $log[] = 'uploads/photos is not writable — set its permission to 755 or 775 so photos can be saved.';
    } else {
        $log[] = 'Photos are stored in uploads/photos';
    }
    $msg = "Migration v1.17 OK\n" . implode("\n", $log);
    if (PHP_SAPI === 'cli') {
        echo $msg . PHP_EOL;
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration v1.17 failed: ' . $e->getMessage() . "\n";
    exit(1);
}
