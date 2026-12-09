<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/gmail_smtp.php';

header('Content-Type: text/plain; charset=UTF-8');
header('X-Accel-Buffering: no');
while (ob_get_level() > 0) {
    @ob_end_flush();
}
ob_implicit_flush(true);

// Check environment variables
$gmailAddress = getenv('GMAIL_ADDRESS');
$gmailAppPassword = getenv('GMAIL_APP_PASSWORD');
$fromEmail = getenv('GMAIL_FROM_EMAIL');
$gmailSmtpTestEnabled = filter_var(getenv('GMAIL_SMTP_TEST_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN);
if (isset($_GET['test_email']) && !$gmailSmtpTestEnabled) {
    http_response_code(503);
}

echo "=== Gmail SMTP Setup Test ===\n\n";
echo "GMAIL_ADDRESS: " . ($gmailAddress ?: "NOT SET") . "\n";
echo "GMAIL_APP_PASSWORD: " . ($gmailAppPassword ? "SET" : "NOT SET") . "\n";
echo "GMAIL_FROM_EMAIL: " . ($fromEmail ?: "NOT SET") . "\n\n";
echo "Gmail SMTP test sending: " . ($gmailSmtpTestEnabled ? "ENABLED" : "DISABLED") . "\n";

// Check if sendmail is configured
$sendmailPath = ini_get('sendmail_path');
echo "Sendmail path: " . ($sendmailPath ?: "NOT CONFIGURED") . "\n";

// Check config presence and readability without exposing its contents
$msmtpConfig = '/etc/msmtprc';
if (file_exists($msmtpConfig)) {
    echo "msmtp config file exists: YES\n";
    echo "msmtp config readable by PHP: " . (is_readable($msmtpConfig) ? "YES" : "NO") . "\n";
} else {
    echo "msmtp config file exists: NO\n";
    echo "msmtp config readable by PHP: NO\n";
}
echo "\nNOTE: Render Free blocks outbound SMTP ports 25, 465, and 587. Test sending is disabled unless GMAIL_SMTP_TEST_ENABLED=true; msmtp network operations time out after 10 seconds when enabled.\n\n";

// Test if we can send an email
if (isset($_GET['test_email']) && !$gmailSmtpTestEnabled) {
    echo "ERROR: No email was sent. SMTP testing is disabled; set GMAIL_SMTP_TEST_ENABLED=true only on a host that allows outbound SMTP. Render Free blocks outbound SMTP.\n";
} elseif ($gmailAddress && $gmailAppPassword && $fromEmail && isset($_GET['test_email'])) {
    $testEmail = is_string($_GET['test_email']) ? trim($_GET['test_email']) : '';
    if (!filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        echo "ERROR: test_email must be a valid email address.\n";
    } else {
        echo "Sending test email to: $testEmail\n\n";
        flush();

        try {
            $result = gmail_smtp_send_email(
                $testEmail,
                'DASW - Gmail SMTP Test Email',
                '<h1>Test Email</h1><p>This is a test email from DASW to verify Gmail SMTP is working.</p>'
            );
            echo "SUCCESS: Email sent!\n";
            echo "Response: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";
        } catch (Throwable $e) {
            echo "ERROR: " . $e->getMessage() . "\n";
        }
    }
} else {
    echo "To send a test email, add ?test_email=your@email.com to this URL\n";
    echo "Make sure GMAIL_ADDRESS, GMAIL_APP_PASSWORD, and GMAIL_FROM_EMAIL are set in Render environment.\n";
}

echo "\n=== End Test ===\n";
