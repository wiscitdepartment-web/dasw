# Gmail SMTP Setup for DASW

## Render Free limitation

Render Free blocks outbound SMTP ports `25`, `465`, and `587`. The diagnostic page does not attempt to send unless `GMAIL_SMTP_TEST_ENABLED=true`; leave it unset or `false` on Render Free to get an immediate explanation instead of a stalled SMTP request. Set it to `true` only on a host that permits outbound SMTP.

## Step 1: Generate a Gmail App Password

Gmail requires an **App Password** for SMTP authentication (not your regular password).

1. Go to: https://myaccount.google.com/security
2. Make sure **2-Step Verification** is enabled (required for App Passwords)
3. Scroll down to **"2-Step Verification"** and click it
4. Scroll down to **"App passwords"** and click it
5. Select:
   - **Mail** as the app
   - **Other (Custom name)** and enter "DASW" or "Render"
6. Click **Generate**
7. Copy the 16-character password (e.g., `abcd efgh ijkl mnop`)

## Step 2: Add Environment Variables in Render

Go to Render dashboard → **Environment** tab and add:

| Key | Value |
|-----|-------|
| `GMAIL_ADDRESS` | Your Gmail address (e.g., `wiscitdepartment@gmail.com`) |
| `GMAIL_APP_PASSWORD` | The 16-character App Password you generated (spaces are okay) |
| `GMAIL_FROM_EMAIL` | Sender email (e.g., `DASW <wiscitdepartment@gmail.com>`) |

## Step 3: Deploy

1. Click **Save Changes** in Render
2. Go to **Deploy** tab → **Manual Deploy** → **Deploy latest commit**

## Step 4: Test

Access:
```
https://dasw-k2e0.onrender.com/test_gmail_smtp.php?test_email=your-email@example.com
```

## Important Notes

- **Daily sending limit:** Free Gmail accounts have ~100-500 emails/day
- **App Password is required:** Regular Gmail password won't work for SMTP
- **Security:** Don't share your App Password
- **2FA required:** You must have 2-Step Verification enabled to generate App Passwords

## Troubleshooting

If emails don't send:
1. Check Render logs for errors
2. Verify the App Password is correct
3. Make sure 2-Step Verification is enabled
4. Check if you've exceeded Gmail's daily sending limit
