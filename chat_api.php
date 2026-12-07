<?php
declare(strict_types=1);

/**
 * Company-profile chatbot API.
 * POST JSON: { "message": "...", "csrf_token": "..." (required when logged in) }
 * Does not use includes/bootstrap.php so public landing POSTs are not redirected by CSRF.
 */

ob_start();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/chatbot.php';

// Drop any accidental notices/BOM before JSON.
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Suppress PHP warnings/notices for clean JSON output
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function chat_api_json(int $status, array $payload): void
{
    http_response_code($status);
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode($payload, $flags);
    if ($json === false) {
        $json = '{"ok":false,"error":"Failed to encode response."}';
        http_response_code(500);
    }
    echo $json;
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    chat_api_json(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

$raw = file_get_contents('php://input');
$body = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
if (!is_array($body)) {
    chat_api_json(400, ['ok' => false, 'error' => 'Expected JSON body.']);
}

$message = trim((string) ($body['message'] ?? ''));
if ($message === '') {
    chat_api_json(400, ['ok' => false, 'error' => 'Please enter a question.']);
}
if (mb_strlen($message) > 500) {
    chat_api_json(400, ['ok' => false, 'error' => 'Message is too long (max 500 characters).']);
}

$loggedIn = !empty($_SESSION['user']);
if ($loggedIn) {
    $sent = (string) ($body['csrf_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        chat_api_json(419, ['ok' => false, 'error' => 'Session expired. Refresh the page and try again.']);
    }
}

$ip = client_ip();
if (!chatbot_rate_limit_ok($ip)) {
    chat_api_json(429, ['ok' => false, 'error' => 'Too many questions. Please wait a few minutes and try again.']);
}

if (!chatbot_openai_configured()) {
    chat_api_json(503, ['ok' => false, 'error' => 'Chat unavailable. The assistant is not configured yet.']);
}

$chunks = chatbot_load_chunks();
if ($chunks === []) {
    chat_api_json(503, ['ok' => false, 'error' => 'Chat unavailable. Company profile knowledge is missing.']);
}

$top = chatbot_retrieve($message, $chunks, 5);
$contextParts = [];
foreach ($top as $i => $chunk) {
    $contextParts[] = '[Excerpt ' . ($i + 1) . "]\n" . $chunk['text'];
}
$context = implode("\n\n", $contextParts);

try {
    $reply = openai_chat([
        ['role' => 'system', 'content' => chatbot_system_prompt($context)],
        ['role' => 'user', 'content' => $message],
    ]);
    // Normalize exotic Unicode spaces/hyphens from some models.
    $reply = preg_replace('/[\x{00A0}\x{202F}\x{2007}\x{2060}]/u', ' ', $reply) ?? $reply;
    $reply = str_replace(["\u{2011}", "\u{2013}", "\u{2014}"], ['-', '-', '-'], $reply);
    $reply = trim(preg_replace('/[ \t]+/', ' ', $reply) ?? $reply);
} catch (Throwable $e) {
    $logDir = __DIR__ . '/storage';
    if (is_dir($logDir) || @mkdir($logDir, 0755, true)) {
        @file_put_contents(
            $logDir . '/chat_last_error.txt',
            date('c') . ' ' . $e->getMessage() . "\n",
            LOCK_EX
        );
    }
    $payload = ['ok' => false, 'error' => 'Chat is temporarily unavailable. Please try again later.'];
    if ((app_config()['resolved_env'] ?? '') === 'local') {
        $payload['detail'] = $e->getMessage();
    }
    chat_api_json(502, $payload);
}

chat_api_json(200, [
    'ok' => true,
    'reply' => $reply,
]);
