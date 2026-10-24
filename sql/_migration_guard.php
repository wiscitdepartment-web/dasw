<?php
declare(strict_types=1);

/**
 * Included at the top of every migration.
 * Command line: runs freely (retired migrations that delete data need --force).
 * Browser: only a signed-in HR account, and only after pressing "Run migration" (POST, CSRF-checked).
 * Retired migrations that delete data never run from a browser.
 */
function migration_guard(bool $destructive = false): void
{
    if (defined('DASW_MIGRATE_ALL') && !$destructive) {
        return;
    }
    if (PHP_SAPI === 'cli') {
        if ($destructive && !in_array('--force', $GLOBALS['argv'] ?? [], true)) {
            fwrite(STDERR, "This retired migration deletes data. Re-run with --force only if you are sure.\n");
            exit(1);
        }
        return;
    }

    require_once __DIR__ . '/../includes/bootstrap.php';
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex');
    $name = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'migration'));

    if ($destructive) {
        http_response_code(403);
        echo '<p>' . e($name) . ' is a retired migration that deletes data. It cannot run from a browser.</p>';
        exit;
    }
    $user = current_user();
    $user = $user ? refresh_session_user((int) $user['id']) : null;
    if (!$user || !is_manager($user)) {
        http_response_code(403);
        echo '<p>Sign in to DASW as HR first, then open this page again.</p>';
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Run ' . e($name) . '</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:3rem auto;padding:0 1rem">'
            . '<h1 style="font-size:1.25rem">Run database migration</h1>'
            . '<p>You are about to run <strong>' . e($name) . '</strong> on the DASW database. It is safe to run more than once.</p>'
            . '<form method="post">' . csrf_field()
            . '<button type="submit" style="padding:.6rem 1rem;font-weight:600">Run migration</button> '
            . '<a href="' . e(base_url('dashboard.php')) . '">Cancel</a></form></body></html>';
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
}
