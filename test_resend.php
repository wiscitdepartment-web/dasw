<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/resend.php';

header('Content-Type: text/plain');

echo "=== Resend Email Setup Test ===\n\n";

// Check environment variables
$apiKey = getenv('RESEND_API_KEY');
$fromEmail = getenv('RESEND_FROM_EMAIL');

echo "RESEND_API_KEY: " . ($apiKey ? "SET" : "NOT SET") . "\n";
echo "RESEND_FROM_EMAIL: " . ($fromEmail ?: "NOT SET") . "\n\n";

// Test if we can send an email
if ($apiKey && isset($_GET['test_email'])) {
    $testEmail = $_GET['test_email'];
    echo "Sending test email to: $testEmail\n\n";

    try {
        $result = resend_send_email(
            $testEmail,
            'DASW - Resend Test Email',
            '<h1>Test Email</h1><p>This is a test email from DASW to verify Resend is working.</p>'
        );
        echo "SUCCESS: Email sent!\n";
        echo "Response: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
    } catch (Throwable $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
} else {
    echo "To send a test email, add ?test_email=your@email.com to this URL\n";
}

echo "\n=== End Test ===\n";
