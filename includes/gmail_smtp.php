<?php
declare(strict_types=1);

/**
 * Gmail SMTP email helper for sending employee credentials
 * Uses PHP's built-in mail() function with SMTP configured in php.ini
 */

function gmail_smtp_send_email(string $to, string $subject, string $htmlContent, array $options = []): array
{
    $from = $options['from'] ?? getenv('GMAIL_FROM_EMAIL') ?: getenv('GMAIL_ADDRESS') ?: '';
    $replyTo = $options['reply_to'] ?? $from;

    if ($from === '') {
        throw new RuntimeException('GMAIL_FROM_EMAIL or GMAIL_ADDRESS environment variable is not set');
    }

    // Set headers
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $from,
        'Reply-To: ' . $replyTo,
        'X-Mailer: PHP/' . phpversion(),
    ];

    // Add custom headers if provided
    if (!empty($options['headers'])) {
        foreach ($options['headers'] as $header) {
            $headers[] = $header;
        }
    }

    $headersString = implode("\r\n", $headers);

    // Send email
    $result = mail($to, $subject, $htmlContent, $headersString);

    if ($result === false) {
        // Check if sendmail is configured
        $sendmailPath = ini_get('sendmail_path');
        if (empty($sendmailPath)) {
            throw new RuntimeException('Sendmail is not configured. On localhost, configure sendmail in php.ini. On Render, the Dockerfile should have msmtp configured.');
        }
        throw new RuntimeException('Failed to send email via mail() function. Check sendmail configuration and SMTP credentials.');
    }

    return ['success' => true, 'to' => $to];
}

function send_employee_credentials_email(string $to, string $name, string $username, string $password, string $loginUrl): void
{
    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your DASW Account Credentials</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .container { background: #f5f5f5; padding: 30px; border-radius: 8px; }
        .header { background: #111418; color: #ffb300; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { background: #fff; padding: 30px; border-radius: 0 0 8px 8px; }
        .credential-box { background: #f9f9f9; border: 2px solid #ffb300; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .credential-box p { margin: 10px 0; font-size: 16px; }
        .credential-box strong { color: #111418; }
        .button { display: inline-block; background: #ffb300; color: #111418; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 20px; }
        .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>DASW - Employee Account</h1>
        </div>
        <div class="content">
            <p>Dear <strong>{$name}</strong>,</p>
            <p>Your DASW (Daily Attendance System Work) account has been created. You can now log in using the credentials below:</p>
            
            <div class="credential-box">
                <p><strong>Username (Employee ID):</strong> {$username}</p>
                <p><strong>Temporary Password:</strong> {$password}</p>
            </div>
            
            <p><strong>Important:</strong></p>
            <ul>
                <li>You must change your password on your first login</li>
                <li>Your username is your Employee ID (e.g. WISC-000123)</li>
                <li>Keep your credentials secure</li>
            </ul>
            
            <p style="text-align: center;">
                <a href="{$loginUrl}" class="button">Login to DASW</a>
            </p>
            
            <p>If you have any issues, please contact your HR or IT department.</p>
        </div>
        <div class="footer">
            <p>Warlen Industrial Sales Corporation<br>© 2026 DASW System</p>
        </div>
    </div>
</body>
</html>
HTML;

    $result = gmail_smtp_send_email($to, 'Your DASW Account Credentials', $html);
    error_log('Gmail SMTP email sent successfully to ' . $to . ': ' . json_encode($result));
}
