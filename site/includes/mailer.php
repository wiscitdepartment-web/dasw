<?php

use Mailtrap\Config;
use Mailtrap\EmailHeader\CategoryHeader;
use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapClient;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

function mailer_load_env(): void {
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $file = dirname(__DIR__) . '/.env';
    if (!is_file($file)) {
        $file = dirname(__DIR__, 2) . '/website/.env';
    }
    if (!is_file($file)) {
        return;
    }

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '') {
            continue;
        }
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"'))
            || (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) !== false) {
            continue;
        }
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

function mailer_config(): array {
    mailer_load_env();
    $file = dirname(__DIR__) . '/data/mail.php';
    if (!is_file($file)) {
        $file = dirname(__DIR__, 2) . '/website/data/mail.php';
    }
    $config = is_file($file) ? require $file : [];
    return $config + [
        'driver' => 'smtp',
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'user' => '',
        'pass' => getenv('MAIL_SMTP_PASS') ?: '',
        'api_token' => getenv('MAILTRAP_API_KEY') ?: '',
        'from_email' => 'hello@dekasales.com',
        'from_name' => 'Deka Sales Website',
        'to' => '',
        'category' => 'contact-form',
    ];
}

function mailer_clean(string $value): string {
    return trim(str_replace(["\r", "\n", "\0"], '', $value));
}

function mailer_expect($fp, int $code): string {
    $line = '';
    while (($chunk = fgets($fp, 515)) !== false) {
        $line .= $chunk;
        if (isset($chunk[3]) && $chunk[3] === ' ') {
            break;
        }
    }
    if ((int) substr($line, 0, 3) !== $code) {
        throw new RuntimeException(trim($line) !== '' ? trim($line) : 'SMTP server closed the connection.');
    }
    return $line;
}

function mailer_cmd($fp, string $command, int $code): string {
    fwrite($fp, $command . "\r\n");
    return mailer_expect($fp, $code);
}

function mailer_crlf(string $value): string {
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = str_replace("\n", "\r\n", $value);
    return str_replace("\r\n.", "\r\n..", $value);
}

function mailer_send(string $to, string $subject, string $body, string $replyTo = '', ?string $htmlBody = null, array $inlineFiles = []): void {
    $cfg = mailer_config();
    $to = mailer_clean($to);
    $replyTo = mailer_clean($replyTo);
    if (($cfg['driver'] ?? 'smtp') === 'mailtrap') {
        mailer_send_mailtrap($cfg, $to, $subject, $body, $replyTo, $htmlBody, $inlineFiles);
        return;
    }
    mailer_send_smtp($cfg, $to, $subject, $body, $replyTo, $htmlBody, $inlineFiles);
}

function mailer_send_mailtrap(array $cfg, string $to, string $subject, string $body, string $replyTo, ?string $htmlBody, array $inlineFiles): void {
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        $autoload = dirname(__DIR__, 2) . '/website/vendor/autoload.php';
    }
    if (!is_file($autoload)) {
        throw new RuntimeException('Install the Mailtrap SDK first: composer require railsware/mailtrap-php symfony/http-client nyholm/psr7');
    }
    require_once $autoload;

    $token = trim((string) ($cfg['api_token'] ?? ''));
    if ($token === '') {
        $token = trim((string) (getenv('MAILTRAP_API_KEY') ?: ''));
    }
    $fromEmail = mailer_clean((string) ($cfg['from_email'] ?? ''));
    $fromName = mailer_clean((string) ($cfg['from_name'] ?? 'Deka Sales Website'));
    $category = mailer_clean((string) ($cfg['category'] ?? 'contact-form'));

    if ($token === '') {
        throw new RuntimeException('Set MAILTRAP_API_KEY in the project .env file.');
    }
    if ($fromEmail === '') {
        throw new RuntimeException('Set from_email in data/mail.php to an address on a verified Mailtrap sending domain.');
    }

    $email = (new Email())
        ->from(new Address($fromEmail, $fromName))
        ->to(new Address($to))
        ->subject($subject)
        ->text($body);

    if ($htmlBody) {
        $email->html($htmlBody);
    }
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $email->replyTo(new Address($replyTo));
    }
    foreach ($inlineFiles as $cid => $path) {
        if (!is_file($path)) {
            continue;
        }
        $cid = mailer_clean((string) $cid);
        $mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'image/png') : 'image/png';
        $email->embedFromPath($path, $cid, $mime);
    }
    if ($category !== '') {
        $email->getHeaders()->add(new CategoryHeader($category));
    }

    $mailtrap = new MailtrapClient(new Config($token));
    $response = $mailtrap->sending()->emails()->send($email);
    $data = ResponseHelper::toArray($response);
    if (!empty($data['success'])) {
        return;
    }

    $errors = [];
    if (is_array($data['errors'] ?? null)) {
        $errors = $data['errors'];
    } elseif (is_string($data['errors'] ?? null)) {
        $errors = [$data['errors']];
    } elseif (is_string($data['error'] ?? null)) {
        $errors = [$data['error']];
    }
    throw new RuntimeException($errors ? implode(' ', $errors) : 'Mailtrap rejected the email.');
}

function mailer_send_smtp(array $cfg, string $to, string $subject, string $body, string $replyTo, ?string $htmlBody, array $inlineFiles): void {
    $host = mailer_clean((string) $cfg['host']);
    $port = (int) $cfg['port'];
    $user = mailer_clean((string) $cfg['user']);
    $pass = preg_replace('/\s+/', '', (string) $cfg['pass']);
    $fromName = mailer_clean((string) $cfg['from_name']);

    if ($user === '' || $pass === '') {
        throw new RuntimeException('Set MAIL_SMTP_PASS in the project .env file.');
    }

    $fp = @stream_socket_client(
        'tcp://' . $host . ':' . $port,
        $errno,
        $errstr,
        20,
        STREAM_CLIENT_CONNECT
    );
    if (!$fp) {
        throw new RuntimeException('Could not connect to Gmail SMTP: ' . $errstr);
    }
    stream_set_timeout($fp, 20);

    try {
        mailer_expect($fp, 220);
        mailer_cmd($fp, 'EHLO localhost', 250);
        mailer_cmd($fp, 'STARTTLS', 220);
        $crypto = stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if (!$crypto) {
            throw new RuntimeException('Could not start TLS with Gmail.');
        }
        mailer_cmd($fp, 'EHLO localhost', 250);
        mailer_cmd($fp, 'AUTH LOGIN', 334);
        mailer_cmd($fp, base64_encode($user), 334);
        mailer_cmd($fp, base64_encode($pass), 235);
        mailer_cmd($fp, 'MAIL FROM:<' . $user . '>', 250);
        mailer_cmd($fp, 'RCPT TO:<' . $to . '>', 250);
        mailer_cmd($fp, 'DATA', 354);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'To: <' . $to . '>',
            'From: ' . $fromName . ' <' . $user . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
        ];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: <' . $replyTo . '>';
        }

        if ($htmlBody) {
            $rel = 'deka-rel-' . bin2hex(random_bytes(8));
            $alt = 'deka-alt-' . bin2hex(random_bytes(8));
            $headers[] = 'Content-Type: multipart/related; type="multipart/alternative"; boundary="' . $rel . '"';
            $parts = [
                '--' . $rel,
                'Content-Type: multipart/alternative; boundary="' . $alt . '"',
                '',
                '--' . $alt,
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                '',
                $body,
                '--' . $alt,
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                '',
                $htmlBody,
                '--' . $alt . '--',
            ];
            foreach ($inlineFiles as $cid => $path) {
                if (!is_file($path)) {
                    continue;
                }
                $cid = mailer_clean((string) $cid);
                $mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'image/png') : 'image/png';
                $parts[] = '--' . $rel;
                $parts[] = 'Content-Type: ' . $mime;
                $parts[] = 'Content-Transfer-Encoding: base64';
                $parts[] = 'Content-ID: <' . $cid . '>';
                $parts[] = 'Content-Disposition: inline; filename="' . basename($path) . '"';
                $parts[] = '';
                $parts[] = trim(chunk_split(base64_encode((string) file_get_contents($path)), 76, "\r\n"));
            }
            $parts[] = '--' . $rel . '--';
            $message = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $parts);
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: 8bit';
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        }

        fwrite($fp, mailer_crlf($message) . "\r\n.\r\n");
        mailer_expect($fp, 250);
        fwrite($fp, "QUIT\r\n");
    } finally {
        fclose($fp);
    }
}
