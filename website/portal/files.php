<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_login();
$db = portal_db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM document_files WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || !erp_file_can((string) $row['entity_type'], $user)) {
        http_response_code(404);
        echo 'File not found.';
        exit;
    }
    $path = erp_file_dir() . DIRECTORY_SEPARATOR . $row['stored_name'];
    if (!is_file($path)) {
        http_response_code(404);
        echo 'File missing from disk.';
        exit;
    }
    header('Content-Type: ' . $row['mime']);
    header('Content-Length: ' . (string) filesize($path));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $row['original_name']) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

portal_verify_csrf();
$action = $_POST['action'] ?? '';
$return = erp_safe_return((string) ($_POST['return'] ?? 'erp.php'));

try {
    if ($action === 'upload') {
        $entity = (string) ($_POST['entity'] ?? '');
        $entityId = (int) ($_POST['entity_id'] ?? 0);
        if (!erp_file_can($entity, $user)) {
            throw new RuntimeException('You cannot attach files here.');
        }
        erp_file_upload($db, $entity, $entityId, (string) ($_POST['kind'] ?? 'other'), $_FILES['file'] ?? [], $user);
        portal_flash('File uploaded.');
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare('SELECT * FROM document_files WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || !erp_file_can((string) $row['entity_type'], $user)) {
            throw new RuntimeException('File not found.');
        }
        $canDelete = portal_is_admin_finance() || (int) $row['uploaded_by'] === (int) $user['id'];
        if (!$canDelete) {
            throw new RuntimeException('You cannot remove this file.');
        }
        $path = erp_file_dir() . DIRECTORY_SEPARATOR . $row['stored_name'];
        $db->prepare('DELETE FROM document_files WHERE id = ?')->execute([$id]);
        if (is_file($path)) {
            unlink($path);
        }
        portal_log('Removed document', $row['original_name']);
        portal_flash('File removed.');
    } else {
        throw new RuntimeException('Unknown file action.');
    }
} catch (Throwable $e) {
    portal_flash($e->getMessage(), 'bad');
}

header('Location: ' . $return);
exit;
