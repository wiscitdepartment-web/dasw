<?php
declare(strict_types=1);

/**
 * Reset any user's password from the command line — including a locked-out manager.
 *
 *   php tools/reset_password.php <username> [new_password]
 *
 * If no new password is given, a temporary one is generated and printed once.
 * The account is forced to change its password on next login.
 * CLI only: this script refuses to run over the web.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This tool can only be run from the command line.');
}

require_once __DIR__ . '/../includes/helpers.php';

$username = $argv[1] ?? '';
if ($username === '') {
    fwrite(STDERR, "Usage: php tools/reset_password.php <username> [new_password]\n");
    exit(1);
}

$generated = false;
$password = $argv[2] ?? '';
if ($password === '') {
    $password = generate_temp_password();
    $generated = true;
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

$pdo = db();
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('SELECT id, name, role FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();
if (!$user) {
    fwrite(STDERR, "No user with username '$username'.\n");
    exit(1);
}

try {
    $upd = $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?');
    $upd->execute([$hash, (int) $user['id']]);
} catch (Throwable $e) {
    // must_change_password column missing until migrate_v1_4
    $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $upd->execute([$hash, (int) $user['id']]);
    echo "Note: run sql/migrate_v1_4.php to force a password change on next login.\n";
}

echo 'Password reset for ' . $user['name'] . ' (' . $user['role'] . ', @' . $username . ").\n";
echo 'New password: ' . $password . ($generated ? ' (temporary — change on next login)' : '') . "\n";
