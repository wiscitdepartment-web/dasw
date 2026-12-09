<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/gmail_smtp.php';

header('Content-Type: text/plain');

echo "=== Gmail SMTP Setup Test ===\n\n";

// Check environment variables
$gmailAddress = getenv('GMAIL_ADDRESS');
$gmailAppPassword = getenv('GMAIL_APP_PASSWORD');
$fromEmail = getenv('GMAIL_FROM_EMAIL');

echo "GMAIL_ADDRESS: " . ($gmailAddress ?: "NOT SET") . "\n";
echo "GMAIL_APP_PASSWORD: " . ($gmailAppPassword ? "SET" : "NOT SET") . "\n";
echo "GMAIL_FROM_EMAIL: " . ($fromEmail ?: "NOT SET") . "\n\n";

// Check if sendmail is configured
$sendmailPath = ini_get('sendmail_path');
echo "Sendmail path: " . ($sendmailPath ?: "NOT CONFIGURED") . "\n";

// Check if msmtp config exists
if (file_exists('/etc/msmtprc')) {
    echo "msmtp config file exists: YES\n";
    // Show config (without password)
    $config = file_get_contents('/etc/msmtprc');
    $configSafe = preg_replace('/password .*/', 'password [HIDDEN]', $config);
    echo "msmtp config:\n" . str_replace("\n", " // ", $configSafe) . "\n";
} else {
    echo "msmtp config file exists: NO\n";
}
echo "\n";

// Test if we can send an email
if ($gmailAddress && $fromEmail && isset($_GET['test_email'])) {
    $testEmail = $_GET['test_email'];
    echo "Sending test email to: $testEmail\n\n";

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
} else {
    echo "To send a test email, add ?test_email=your@email.com to this URL\n";
    echo "Make sure GMAIL_ADDRESS, GMAIL_APP_PASSWORD, and GMAIL_FROM_EMAIL are set in Render environment.\n";
}

echo "\n=== End Test ===\n";
