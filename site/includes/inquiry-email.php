<?php

function inquiry_email_html(array $fields): string {
    $row = static function (string $label, string $value): string {
        $value = trim($value) !== '' ? $value : '—';
        return '<tr>'
            . '<td style="padding:11px 0;border-bottom:1px solid #e5e7eb;width:120px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#9ca3af;vertical-align:top;">'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
            . '</td>'
            . '<td style="padding:11px 0;border-bottom:1px solid #e5e7eb;font-size:15px;color:#1c2940;vertical-align:top;">'
            . htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
            . '</td>'
            . '</tr>';
    };

    $name = (string) ($fields['name'] ?? '');
    $company = (string) ($fields['company'] ?? '');
    $email = (string) ($fields['email'] ?? '');
    $phone = (string) ($fields['phone'] ?? '');
    $service = (string) ($fields['service'] ?? '');
    $message = (string) ($fields['message'] ?? '');
    $safeMessage = nl2br(htmlspecialchars($message !== '' ? $message : '—', ENT_QUOTES, 'UTF-8'), false);
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $emailCell = $email !== ''
        ? '<a href="mailto:' . $safeEmail . '" style="color:#e85d04;text-decoration:none;font-weight:600;">' . $safeEmail . '</a>'
        : '—';

    return '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Website inquiry</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:\'Source Sans 3\',Arial,Helvetica,sans-serif;color:#374151;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 8px 24px rgb(10 31 68 / 0.08);">
          <tr>
            <td style="height:6px;background:#e85d04;font-size:0;line-height:0;">&nbsp;</td>
          </tr>
          <tr>
            <td style="padding:18px 28px;background:#ffffff;border-bottom:1px solid #f3f4f6;">
              <table role="presentation" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="vertical-align:middle;padding-right:12px;">
                    <img src="cid:deka-mark" width="52" height="52" alt="Deka Sales" style="display:block;border:0;width:52px;height:52px;">
                  </td>
                  <td style="vertical-align:middle;border-left:2px solid #e5e7eb;padding-left:12px;">
                    <div style="font-family:Georgia,\'Merriweather\',serif;font-size:18px;font-weight:700;color:#0a1f44;line-height:1.2;">Deka Sales</div>
                    <div style="font-size:12px;color:#6b7280;margin-top:3px;">Warlen Industrial Sales</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:22px 28px;background:#0a1f44;">
              <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#e85d04;">Website inquiry</div>
              <div style="font-family:Georgia,\'Merriweather\',serif;font-size:22px;color:#ffffff;margin-top:6px;line-height:1.3;">New message from the contact form</div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                ' . $row('Name', $name) . '
                ' . $row('Company', $company) . '
                <tr>
                  <td style="padding:11px 0;border-bottom:1px solid #e5e7eb;width:120px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#9ca3af;vertical-align:top;">Email</td>
                  <td style="padding:11px 0;border-bottom:1px solid #e5e7eb;font-size:15px;color:#1c2940;vertical-align:top;">' . $emailCell . '</td>
                </tr>
                ' . $row('Phone', $phone) . '
                ' . $row('Service', $service) . '
              </table>
              <div style="margin-top:22px;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#9ca3af;">Message</div>
              <div style="margin-top:8px;padding:16px 18px;background:#f9fafb;border-left:3px solid #e85d04;border-radius:2px;font-size:15px;line-height:1.7;color:#374151;">
                ' . $safeMessage . '
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:18px 28px;background:#08172f;color:rgb(255 255 255 / 0.55);font-size:12px;line-height:1.6;">
              Warlen Industrial Sales Corporation<br>
              Bacolod · Iloilo · Palawan · Makati
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
}
