<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// Migration: Add email column to users table
try {
    $stmt = db()->query("SHOW COLUMNS FROM users LIKE 'email'");
    if ($stmt->fetch() === false) {
        db()->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER position");
        echo "Migration successful: Added email column to users table\n";
    } else {
        echo "Migration skipped: email column already exists\n";
    }
} catch (Throwable $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
