<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_login();
$id = (int) ($_GET['id'] ?? 0);

// Staff only see their own photo; HR and the Board can see everyone's.
if ($id <= 0 || (!can_monitor($viewer) && $id !== (int) $viewer['id'])) {
    http_response_code(404);
    exit;
}

$file = user_photo_file($id);
$path = $file !== null && preg_match('/^u\d+_[a-f0-9]{12}\.jpg$/', $file) ? user_photo_dir() . '/' . $file : null;
if ($path === null || !is_file($path)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=604800');
header('X-Content-Type-Options: nosniff');
readfile($path);
