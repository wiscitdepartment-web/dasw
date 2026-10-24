<?php
header('Content-Type: application/json');

require __DIR__ . '/site/includes/mailer.php';
require __DIR__ . '/site/includes/inquiry-email.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$json = json_decode($raw, true);
$src = is_array($json) ? $json : $_POST;

$first = trim($src['first_name'] ?? '');
$last = trim($src['last_name'] ?? '');
$name = trim($src['name'] ?? trim($first . ' ' . $last));
$company = trim($src['company'] ?? '');
$email = trim($src['email'] ?? '');
$phone = preg_replace('/\D+/', '', (string) ($src['phone'] ?? ''));
$phone = substr($phone, 0, 11);
$service = trim($src['service'] ?? 'Website inquiry');
$message = trim($src['message'] ?? '');

if ($name === '' || $email === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please complete the required fields.']);
    exit;
}

$mail = mailer_config();
$to = mailer_clean((string) ($mail['to'] ?: $mail['user']));
$subject = 'Website inquiry: ' . $service;
$body = "Name: {$name}\nCompany: {$company}\nEmail: {$email}\nPhone: {$phone}\nService: {$service}\n\n{$message}\n";

$inbox = __DIR__ . '/site/inquiries';
if (!is_dir($inbox)) {
    mkdir($inbox, 0777, true);
}
$file = $inbox . '/' . date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '-', $name) . '.txt';
file_put_contents($file, $body);

$saved = false;
$dbError = '';
try {
    require_once __DIR__ . '/website/portal/bootstrap.php';
    portal_save_website_inquiry([
        'first_name' => $first,
        'last_name' => $last,
        'name' => $name,
        'company' => $company,
        'email' => $email,
        'phone' => $phone,
        'service' => $service,
        'message' => $message,
    ]);
    $saved = true;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

try {
    $html = inquiry_email_html([
        'name' => $name,
        'company' => $company,
        'email' => $email,
        'phone' => $phone,
        'service' => $service,
        'message' => $message,
    ]);
    mailer_send($to, $subject, $body, $email, $html, [
        'deka-mark' => __DIR__ . '/site/images/wisc-mark.png',
    ]);
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    if ($saved) {
        echo json_encode(['ok' => true]);
        exit;
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage() ?: $dbError]);
}
