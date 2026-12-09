<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

// Check if email column exists
$stmt = db()->query("SHOW COLUMNS FROM users LIKE 'email'");
$hasEmail = $stmt->fetch() !== false;

// Check recent users with email
$recent = db()->query("SELECT id, name, username, email, created_at FROM users ORDER BY id DESC LIMIT 5")->fetchAll();

echo "Email column exists: " . ($hasEmail ? "YES" : "NO") . "\n\n";
echo "Recent users:\n";
foreach ($recent as $u) {
    echo "- ID {$u['id']}: {$u['name']} ({$u['username']})";
    echo " | Email: " . ($u['email'] ?: "(none)");
    echo " | Created: {$u['created_at']}\n";
}
